<?php
/**
 * Opportunity PDF generator.
 *
 * @package PartnerPortalManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_PDF_Generator
 */
class PPM_PDF_Generator {

	/**
	 * Generate or return a secure download URL for an opportunity PDF.
	 *
	 * @param int $opportunity_id Opportunity post ID.
	 * @return string|false
	 */
	public static function get_opportunity_download_url( $opportunity_id ) {
		$opportunity_id = absint( $opportunity_id );
		if ( ! $opportunity_id ) {
			return false;
		}

		$file_path = get_post_meta( $opportunity_id, 'ppm_opportunity_pdf_path', true );
		if ( ! $file_path || ! file_exists( $file_path ) ) {
			if ( ! self::generate_opportunity_pdf( $opportunity_id ) ) {
				return false;
			}
		}

		return add_query_arg(
			array(
				'action'    => 'ppm_download_opportunity_pdf',
				'post_id'   => $opportunity_id,
				'ppm_nonce' => wp_create_nonce( 'ppm_download_opportunity_pdf_' . $opportunity_id ),
			),
			admin_url( 'admin-ajax.php' )
		);
	}

	/**
	 * Create a simple PDF and attach it to an opportunity.
	 *
	 * @param int $opportunity_id Opportunity post ID.
	 * @return bool
	 */
	public static function generate_opportunity_pdf( $opportunity_id ) {
		$opportunity_id = absint( $opportunity_id );
		$post           = get_post( $opportunity_id );

		if ( ! $post || 'partner_lead' !== $post->post_type ) {
			return false;
		}

		$data = self::get_opportunity_data( $opportunity_id );
		$pdf  = self::render_pdf( $data );

		if ( ! $pdf ) {
			return false;
		}

		$upload = wp_upload_dir();
		if ( ! empty( $upload['error'] ) ) {
			return false;
		}

		$dir = trailingslashit( $upload['basedir'] ) . 'partner-portal/';
		if ( ! file_exists( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		self::protect_directory( $dir );

		$filename = sanitize_file_name( 'opportunity-' . $opportunity_id . '.pdf' );
		$path     = $dir . $filename;

		if ( false === file_put_contents( $path, $pdf ) ) {
			return false;
		}

		update_post_meta( $opportunity_id, 'ppm_opportunity_pdf_path', $path );
		update_post_meta( $opportunity_id, 'ppm_opportunity_pdf_name', $filename );
		update_post_meta( $opportunity_id, 'ppm_opportunity_pdf_size', filesize( $path ) );
		update_post_meta( $opportunity_id, 'ppm_opportunity_pdf_generated_at', current_time( 'mysql' ) );

		return true;
	}

	/**
	 * Stream an opportunity PDF with nonce and ownership validation.
	 */
	public static function download_opportunity_pdf() {
		$post_id = absint( $_REQUEST['post_id'] ?? 0 );
		$nonce   = isset( $_REQUEST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['ppm_nonce'] ) ) : '';

		if ( ! $post_id || ! wp_verify_nonce( $nonce, 'ppm_download_opportunity_pdf_' . $post_id ) ) {
			wp_die( esc_html__( 'Security check failed.', 'partner-portal-manager' ) );
		}

		if ( ! is_user_logged_in() || ! ppm_user_can_access_post( $post_id ) ) {
			wp_die( esc_html__( 'Access denied.', 'partner-portal-manager' ) );
		}

		$file_path = get_post_meta( $post_id, 'ppm_opportunity_pdf_path', true );
		if ( ! $file_path || ! file_exists( $file_path ) ) {
			if ( ! self::generate_opportunity_pdf( $post_id ) ) {
				wp_die( esc_html__( 'File not found.', 'partner-portal-manager' ) );
			}
			$file_path = get_post_meta( $post_id, 'ppm_opportunity_pdf_path', true );
		}

		while ( ob_get_level() ) {
			ob_end_clean();
		}

		$filename = get_post_meta( $post_id, 'ppm_opportunity_pdf_name', true );
		$filename = $filename ? $filename : basename( $file_path );

		header( 'Content-Description: File Transfer' );
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'Content-Length: ' . filesize( $file_path ) );
		header( 'X-Content-Type-Options: nosniff' );

		readfile( $file_path );
		exit;
	}

	/**
	 * Collect opportunity data.
	 *
	 * @param int $opportunity_id Opportunity post ID.
	 * @return array
	 */
	private static function get_opportunity_data( $opportunity_id ) {
		$licenses       = get_post_meta( $opportunity_id, 'ppm_licenses', true );
		$license_nums   = get_post_meta( $opportunity_id, 'ppm_license_numbers', true );
		$amount         = (float) ( get_post_meta( $opportunity_id, 'ppm_revenue_amount', true ) ?: get_post_meta( $opportunity_id, 'ppm_deal_size', true ) );
		$converted_date = get_post_meta( $opportunity_id, 'ppm_opportunity_pdf_generated_at', true );

		return array(
			'opportunity_number' => 'OPP-' . str_pad( (string) $opportunity_id, 5, '0', STR_PAD_LEFT ),
			'company_name'       => get_the_title( $opportunity_id ),
			'contact_name'       => get_post_meta( $opportunity_id, 'ppm_contact_name', true ),
			'email'              => get_post_meta( $opportunity_id, 'ppm_email', true ),
			'phone'              => get_post_meta( $opportunity_id, 'ppm_phone', true ),
			'licenses'           => self::format_licenses( $licenses ),
			'license_numbers'    => self::format_license_numbers( $license_nums ),
			'amount'             => ppm_format_currency( $amount ),
			'notes'              => get_post_meta( $opportunity_id, 'ppm_notes', true ),
			'status'             => __( 'Converted to PO', 'partner-portal-manager' ),
			'date'               => ppm_format_date( $converted_date ?: current_time( 'Y-m-d' ) ),
		);
	}

	/**
	 * Render PDF binary using the bundled DOMPDF library.
	 *
	 * @param array $data Opportunity data.
	 * @return string
	 */
	private static function render_pdf( $data ) {
		self::load_dompdf();

		if ( class_exists( 'Dompdf\\Dompdf' ) ) {
			$dompdf = new \Dompdf\Dompdf();
			$dompdf->loadHtml( self::render_html( $data ) );
			$dompdf->setPaper( 'A4', 'portrait' );
			$dompdf->render();
			return $dompdf->output();
		}

		return self::render_basic_pdf( $data );
	}

	/**
	 * Load DOMPDF only when generating PDFs.
	 */
	private static function load_dompdf() {
		$autoloaders = array(
			PPM_PLUGIN_DIR . 'vendor/autoload.php',
			PPM_PLUGIN_DIR . 'vendor/dompdf/vendor/autoload.php',
			PPM_PLUGIN_DIR . 'vendor/dompdf/autoload.inc.php',
		);

		foreach ( $autoloaders as $file ) {
			if ( file_exists( $file ) ) {
				require_once $file;
				break;
			}
		}
	}

	/**
	 * Add basic direct-access protection files.
	 *
	 * @param string $dir Directory path.
	 */
	private static function protect_directory( $dir ) {
		$htaccess = trailingslashit( $dir ) . '.htaccess';
		$index    = trailingslashit( $dir ) . 'index.html';

		if ( ! file_exists( $htaccess ) ) {
			file_put_contents( $htaccess, "Deny from all\n" );
		}
		if ( ! file_exists( $index ) ) {
			file_put_contents( $index, '' );
		}
	}

	/**
	 * Clean HTML layout for DOMPDF.
	 *
	 * @param array $data Opportunity data.
	 * @return string
	 */
	private static function render_html( $data ) {
		$rows = array(
			__( 'Opportunity Number', 'partner-portal-manager' ) => $data['opportunity_number'],
			__( 'Company Name', 'partner-portal-manager' )       => $data['company_name'],
			__( 'Contact Name', 'partner-portal-manager' )       => $data['contact_name'],
			__( 'Email', 'partner-portal-manager' )              => $data['email'],
			__( 'Phone', 'partner-portal-manager' )              => $data['phone'],
			__( 'License', 'partner-portal-manager' )            => $data['licenses'],
			__( 'License Number', 'partner-portal-manager' )     => $data['license_numbers'],
			__( 'Amount', 'partner-portal-manager' )             => $data['amount'],
			__( 'Notes', 'partner-portal-manager' )              => $data['notes'],
			__( 'Status', 'partner-portal-manager' )             => $data['status'],
			__( 'Date', 'partner-portal-manager' )               => $data['date'],
		);

		$html = '<html><head><style>
			body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; color: #172033; font-size: 12px; }
			.header { background: #0f172a; color: #fff; padding: 22px; border-bottom: 5px solid #f4a300; }
			.header h1 { margin: 0; font-size: 22px; }
			.header p { margin: 6px 0 0; color: #cbd5e1; }
			table { border-collapse: collapse; width: 100%; margin-top: 22px; }
			th, td { border: 1px solid #dce3ea; padding: 10px 11px; text-align: left; vertical-align: top; }
			th { background: #f5f7fa; width: 32%; color: #0f172a; font-weight: bold; }
		</style></head><body>';
		$html .= '<div class="header"><h1>' . esc_html__( 'Converted Opportunity', 'partner-portal-manager' ) . '</h1><p>' . esc_html__( 'Partner Portal Manager', 'partner-portal-manager' ) . '</p></div><table>';

		foreach ( $rows as $label => $value ) {
			$value = '' !== (string) $value ? $value : '-';
			$html .= '<tr><th>' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( $value ) ) . '</td></tr>';
		}

		$html .= '</table></body></html>';

		return $html;
	}

	/**
	 * Minimal fallback PDF writer for environments where DOMPDF cannot load.
	 *
	 * @param array $data Opportunity data.
	 * @return string
	 */
	private static function render_basic_pdf( $data ) {
		$lines = array(
			'Converted Opportunity',
			'Opportunity Number: ' . $data['opportunity_number'],
			'Company Name: ' . $data['company_name'],
			'Contact Name: ' . $data['contact_name'],
			'Email: ' . $data['email'],
			'Phone: ' . $data['phone'],
			'License: ' . $data['licenses'],
			'License Number: ' . $data['license_numbers'],
			'Amount: ' . wp_strip_all_tags( $data['amount'] ),
			'Notes: ' . $data['notes'],
			'Status: ' . $data['status'],
			'Date: ' . $data['date'],
		);

		$content = 'BT /F1 11 Tf 50 760 Td ';
		foreach ( $lines as $index => $line ) {
			$line     = self::escape_pdf_text( wp_strip_all_tags( (string) $line ) );
			$content .= ( 0 === $index ? '' : '0 -18 Td ' ) . '(' . $line . ') Tj ';
		}
		$content .= 'ET';

		$objects = array(
			"1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
			"2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
			"3 0 obj\n<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 612 792] /Contents 5 0 R >>\nendobj\n",
			"4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
			"5 0 obj\n<< /Length " . strlen( $content ) . " >>\nstream\n" . $content . "\nendstream\nendobj\n",
		);

		$pdf     = "%PDF-1.4\n";
		$offsets = array();
		foreach ( $objects as $object ) {
			$offsets[] = strlen( $pdf );
			$pdf      .= $object;
		}

		$xref_start = strlen( $pdf );
		$pdf       .= "xref\n0 " . ( count( $objects ) + 1 ) . "\n";
		$pdf       .= "0000000000 65535 f \n";
		foreach ( $offsets as $offset ) {
			$pdf .= sprintf( "%010d 00000 n \n", $offset );
		}

		$pdf .= "trailer\n<< /Size " . ( count( $objects ) + 1 ) . " /Root 1 0 R >>\n";
		$pdf .= "startxref\n" . $xref_start . "\n%%EOF";

		return $pdf;
	}

	/**
	 * Format license IDs or text into readable lines.
	 *
	 * @param mixed $licenses License metadata.
	 * @return string
	 */
	private static function format_licenses( $licenses ) {
		if ( is_array( $licenses ) ) {
			$names = array();
			foreach ( $licenses as $license_id ) {
				$license_id = absint( $license_id );
				$names[]    = $license_id ? get_the_title( $license_id ) : '';
			}
			return implode( "\n", array_filter( $names ) );
		}

		return is_string( $licenses ) ? $licenses : '';
	}

	/**
	 * Format license numbers.
	 *
	 * @param mixed $license_numbers License number metadata.
	 * @return string
	 */
	private static function format_license_numbers( $license_numbers ) {
		if ( is_array( $license_numbers ) ) {
			$numbers = array();
			foreach ( $license_numbers as $license_id => $number ) {
				$license_id = absint( $license_id );
				$label      = $license_id ? get_the_title( $license_id ) : '';
				$numbers[]  = $label ? $label . ': ' . $number : $number;
			}
			return implode( "\n", array_filter( $numbers ) );
		}

		return is_string( $license_numbers ) ? $license_numbers : '';
	}

	/**
	 * Escape text for PDF string literals.
	 *
	 * @param string $text Raw text.
	 * @return string
	 */
	private static function escape_pdf_text( $text ) {
		return str_replace( array( '\\', '(', ')', "\r", "\n" ), array( '\\\\', '\(', '\)', ' ', ' ' ), $text );
	}
}
