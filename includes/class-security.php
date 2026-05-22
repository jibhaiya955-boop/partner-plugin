<?php
/**
 * Security layer for Partner Portal Manager.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Security
 *
 * Implements security hardening: REST API restriction, direct CPT access blocking,
 * nonce verification, and output escaping helpers.
 */
class PPM_Security {

	/**
	 * PPM CPT slugs to protect.
	 *
	 * @var array
	 */
	private $protected_types = array(
		'partner_lead',
		'partner_customer',
		'partner_document',
		'partner_invoice',
		'partner_report',
		'partner_lms_request',
	);

	/**
	 * Fires on 'init'. Sets up security headers.
	 */
	public function init() {
		// Remove WordPress version from headers to reduce fingerprinting.
		remove_action( 'wp_head', 'wp_generator' );

		// Disable XML-RPC if not needed (filterable).
		if ( apply_filters( 'ppm_disable_xmlrpc', true ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
		}
	}

	/**
	 * Block direct frontend access to CPT singular/archive pages.
	 *
	 * Called on 'template_redirect'.
	 */
	public function block_direct_cpt_access() {
		if ( ! is_singular( $this->protected_types ) && ! is_post_type_archive( $this->protected_types ) ) {
			return;
		}

		// Admins can access freely.
		if ( current_user_can( 'manage_options' ) ) {
			return;
		}

		// Redirect unauthorized users to dashboard.
		$dashboard_url = ppm_dashboard_url();
		wp_safe_redirect( $dashboard_url );
		exit;
	}

	/**
	 * Restrict the WP REST API for PPM post types to authenticated partners only.
	 *
	 * Hooked to 'rest_authentication_errors'.
	 *
	 * @param WP_Error|null|true $result Current authentication result.
	 * @return WP_Error|null|true
	 */
	public function restrict_rest_api( $result ) {
		// Already authenticated or error — don't interfere.
		if ( ! empty( $result ) ) {
			return $result;
		}

		// Only act on our post type REST routes.
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

		foreach ( $this->protected_types as $type ) {
			$slug = str_replace( '_', '-', $type );
			if ( strpos( $request_uri, '/wp-json/wp/v2/' . $slug ) !== false ) {
				if ( ! is_user_logged_in() || ! ppm_is_partner_user() ) {
					return new WP_Error(
						'ppm_rest_forbidden',
						__( 'Access to this resource is restricted.', 'partner-portal-manager' ),
						array( 'status' => 401 )
					);
				}
			}
		}

		return $result;
	}

	/**
	 * Verify a nonce from POST data.
	 *
	 * @param string $action     Expected nonce action.
	 * @param string $field_name POST field name holding the nonce.
	 * @return bool
	 */
	public static function verify_nonce( $action, $field_name = 'ppm_nonce' ) {
		$nonce = isset( $_POST[ $field_name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field_name ] ) ) : '';
		return wp_verify_nonce( $nonce, $action );
	}

	/**
	 * Verify a nonce from GET data.
	 *
	 * @param string $action     Expected nonce action.
	 * @param string $field_name GET field name holding the nonce.
	 * @return bool
	 */
	public static function verify_get_nonce( $action, $field_name = 'ppm_nonce' ) {
		$nonce = isset( $_GET[ $field_name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $field_name ] ) ) : '';
		return wp_verify_nonce( $nonce, $action );
	}

	/**
	 * Die with an error if the request is not secure.
	 *
	 * @param string $action Nonce action.
	 * @param string $field  Nonce field name.
	 * @param string $cap    Required capability.
	 */
	public static function check_or_die( $action, $field = 'ppm_nonce', $cap = 'read_partner_dashboard' ) {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'You must be logged in to perform this action.', 'partner-portal-manager' ) );
		}
		check_admin_referer( $action, $field );
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'partner-portal-manager' ) );
		}
	}

	/**
	 * Sanitize an uploaded file and return safe info or WP_Error.
	 *
	 * @param array $file $_FILES element.
	 * @return array|WP_Error
	 */
	public static function validate_upload( $file ) {
		if ( ! isset( $file['name'], $file['tmp_name'], $file['size'], $file['error'] ) ) {
			return new WP_Error( 'invalid_file', __( 'Invalid file data.', 'partner-portal-manager' ) );
		}

		if ( UPLOAD_ERR_OK !== $file['error'] ) {
			return new WP_Error( 'upload_error', __( 'File upload error.', 'partner-portal-manager' ) );
		}

		// Check file size.
		$max_size_mb   = (int) get_option( 'ppm_max_upload_size', 5 );
		$max_size_bytes = $max_size_mb * 1024 * 1024;

		if ( $file['size'] > $max_size_bytes ) {
			return new WP_Error(
				'file_too_large',
				sprintf(
					/* translators: %d: max upload size in MB */
					__( 'File exceeds the maximum allowed size of %d MB.', 'partner-portal-manager' ),
					$max_size_mb
				)
			);
		}

		// Check MIME type.
		$allowed_types_raw = get_option( 'ppm_allowed_file_types', 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png' );
		$allowed_exts      = array_map( 'trim', explode( ',', $allowed_types_raw ) );

		$file_ext = strtolower( pathinfo( sanitize_file_name( $file['name'] ), PATHINFO_EXTENSION ) );

		if ( ! in_array( $file_ext, $allowed_exts, true ) ) {
			return new WP_Error(
				'invalid_file_type',
				sprintf(
					/* translators: %s: list of allowed file extensions */
					__( 'File type not allowed. Allowed types: %s', 'partner-portal-manager' ),
					implode( ', ', $allowed_exts )
				)
			);
		}

		// Use wp_check_filetype for additional MIME validation.
		$wp_filetype = wp_check_filetype( $file['name'] );
		if ( ! $wp_filetype['type'] ) {
			return new WP_Error( 'mime_type', __( 'Could not determine file type.', 'partner-portal-manager' ) );
		}

		return array(
			'name'      => sanitize_file_name( $file['name'] ),
			'tmp_name'  => $file['tmp_name'],
			'size'      => $file['size'],
			'ext'       => $file_ext,
			'mime_type' => $wp_filetype['type'],
		);
	}
}
