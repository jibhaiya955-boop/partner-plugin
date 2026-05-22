<?php
/**
 * Documents Module.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Documents
 */
class PPM_Documents {

	/** Called on 'init'. Registers the secure download endpoint. */
	public function init() {
		// Register the download query var.
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'handle_download_request' ) );
	}

	/** @param array $vars Existing query vars. @return array */
	public function add_query_vars( $vars ) {
		$vars[] = 'ppm_download';
		return $vars;
	}

	/**
	 * Intercept download requests on the frontend.
	 * Uses the ppm_download query var with the post ID.
	 */
	public function handle_download_request() {
		$post_id = (int) get_query_var( 'ppm_download', 0 );
		if ( ! $post_id ) {
			return;
		}

		// Verify either legacy nonce OR temporary token
		$token = isset( $_GET['ppm_dl_token'] ) ? sanitize_text_field( wp_unslash( $_GET['ppm_dl_token'] ) ) : '';
		$legacy_nonce = isset( $_GET['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['ppm_nonce'] ) ) : '';

		$token_valid = false;
		if ( $token ) {
			$payload = get_transient( 'ppm_dl_' . $token );
			if ( $payload && isset( $payload['post_id'] ) && absint( $payload['post_id'] ) === $post_id ) {
				// If transient exists and matches post, validate user (matching user or admin)
				if ( ! empty( $payload['user_id'] ) && get_current_user_id() === (int) $payload['user_id'] ) {
					$token_valid = true;
				}
				// Allow admins to use tokens as well.
				if ( current_user_can( 'manage_options' ) ) {
					$token_valid = true;
				}
			}
		}

		if ( ! $token_valid ) {
			// Fallback to legacy nonce check for compatibility
			if ( ! $legacy_nonce || ! wp_verify_nonce( $legacy_nonce, 'ppm_download_' . $post_id ) ) {
				wp_die( esc_html__( 'Security check failed.', 'partner-portal-manager' ) );
			}
		}

		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Please log in to download documents.', 'partner-portal-manager' ) );
		}

		if ( ! ppm_user_can_access_post( $post_id ) ) {
			wp_die( esc_html__( 'Access denied.', 'partner-portal-manager' ) );
		}

		$post = get_post( $post_id );
		$allowed_types = array( 'partner_document', 'partner_invoice', 'partner_report' );
		if ( ! $post || ! in_array( $post->post_type, $allowed_types, true ) ) {
			wp_die( esc_html__( 'Document not found.', 'partner-portal-manager' ) );
		}

		$file_path = get_post_meta( $post_id, 'ppm_file_path', true );
		if ( ! $file_path || ! file_exists( $file_path ) ) {
			wp_die( esc_html__( 'File not found on server.', 'partner-portal-manager' ) );
		}

		$mime = get_post_meta( $post_id, 'ppm_file_type', true );
		$name = basename( $file_path );

		$this->stream_file_range( $file_path, $mime, $name );
		exit;
	}

	/**
	 * Generate a secure one-time download URL for a document.
	 *
	 * @param int $post_id Document post ID.
	 * @return string
	 */
	public static function get_download_url( $post_id ) {
		// Create a temporary token valid for a short time and bound to the current user.
		$token = wp_generate_password( 24, false );
		$payload = array( 'post_id' => absint( $post_id ), 'user_id' => get_current_user_id() );
		set_transient( 'ppm_dl_' . $token, $payload, 5 * MINUTE_IN_SECONDS );
		return esc_url( add_query_arg( array( 'ppm_download' => absint( $post_id ), 'ppm_dl_token' => $token ), home_url( '/' ) ) );
	}

	/**
	 * Stream a file with support for HTTP Range headers (partial requests).
	 *
	 * @param string $file_path Absolute path.
	 * @param string $mime Mime type.
	 * @param string $name Filename for Content-Disposition.
	 */
	private function stream_file_range( $file_path, $mime, $name ) {
		// Clean output buffers
		while ( ob_get_level() ) { ob_end_clean(); }

		$filesize = filesize( $file_path );
		$start = 0;
		$length = $filesize;
		header( 'Content-Description: File Transfer' );
		header( 'Content-Type: ' . sanitize_mime_type( $mime ) );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $name ) . '"' );
		header( 'Accept-Ranges: bytes' );
		
		if ( isset( $_SERVER['HTTP_RANGE'] ) ) {
			if ( preg_match( '/bytes=(\d+)-(\d*)/', $_SERVER['HTTP_RANGE'], $matches ) ) {
				$start = intval( $matches[1] );
				$end   = $matches[2] !== '' ? intval( $matches[2] ) : $filesize - 1;
				if ( $end > $filesize - 1 ) $end = $filesize - 1;
				$length = $end - $start + 1;
				header( 'HTTP/1.1 206 Partial Content' );
				header( 'Content-Range: bytes ' . $start . '-' . $end . '/' . $filesize );
				header( 'Content-Length: ' . $length );
			} else {
				// Bad range header
				header( 'HTTP/1.1 416 Requested Range Not Satisfiable' );
				exit;
			}
		} else {
			header( 'Content-Length: ' . $filesize );
		}

		$fp = fopen( $file_path, 'rb' );
		if ( ! $fp ) {
			header( 'HTTP/1.1 500 Internal Server Error' );
			exit;
		}

		fseek( $fp, $start );
		$buffer_size = 8192;
		$bytes_sent = 0;
		while ( $bytes_sent < $length && ! feof( $fp ) ) {
			$read = min( $buffer_size, $length - $bytes_sent );
			$data = fread( $fp, $read );
			echo $data;
			flush();
			$bytes_sent += strlen( $data );
		}
		fclose( $fp );
	}

	/**
	 * Get documents for the current user (or all for admins).
	 *
	 * @param array $args Extra WP_Query args.
	 * @return WP_Query
	 */
	public static function get_documents( $args = array() ) {
		return ppm_get_partner_posts( 'partner_document', $args );
	}

	/**
	 * Format file size for display.
	 *
	 * @param int $bytes File size in bytes.
	 * @return string
	 */
	public static function format_file_size( $bytes ) {
		$bytes = (int) $bytes;
		if ( $bytes >= 1048576 ) {
			return round( $bytes / 1048576, 2 ) . ' MB';
		} elseif ( $bytes >= 1024 ) {
			return round( $bytes / 1024, 2 ) . ' KB';
		}
		return $bytes . ' B';
	}
}
