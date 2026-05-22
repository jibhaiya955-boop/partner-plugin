<?php
/**
 * Shortcodes registration.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Shortcodes
 */
class PPM_Shortcodes {

	/** Register all shortcodes on 'init'. */
	public function register_shortcodes() {
		$map = array(
			'partner_dashboard'       => 'render_dashboard',
			'partner_leads'           => 'render_leads',
			'partner_customers'       => 'render_customers',
			'partner_documents'       => 'render_documents',
			'partner_invoices'        => 'render_invoices',
			'partner_sales_reports'   => 'render_sales_reports',
			'partner_lms'             => 'render_lms',
		);
		foreach ( $map as $tag => $method ) {
			add_shortcode( $tag, array( $this, $method ) );
		}
	}

	/**
	 * Auth / role guard. Returns error HTML or '' on pass.
	 */
	private function auth_check( $cap = 'read_partner_dashboard', $module = '' ) {
		if ( ! is_user_logged_in() ) {
			return '<div class="ppm-notice ppm-notice--warning"><p>'
				. sprintf(
					wp_kses_post( __( 'Please <a href="%s">log in</a> to access the partner portal.', 'partner-portal-manager' ) ),
					esc_url( wp_login_url( get_permalink() ) )
				)
				. '</p></div>';
		}
		if ( ! ppm_is_partner_user() ) {
			return PPM_Permissions::access_denied_html();
		}
		if ( ! current_user_can( $cap ) ) {
			return PPM_Permissions::access_denied_html();
		}
		if ( $module && ! ppm_module_enabled( $module ) ) {
			return '<div class="ppm-notice ppm-notice--info"><p>' . esc_html__( 'This module is currently disabled.', 'partner-portal-manager' ) . '</p></div>';
		}
		return '';
	}

	/** [partner_dashboard] */
	public function render_dashboard( $atts ) {
		$error = $this->auth_check( 'read_partner_dashboard' );
		if ( $error ) return $error;
		$dashboard = new PPM_Dashboard();
		return $dashboard->render();
	}

	/** [partner_leads] */
	public function render_leads( $atts ) {
		$error = $this->auth_check( 'manage_own_leads', 'leads' );
		if ( $error ) return $error;
		ob_start(); ppm_get_template( 'leads/list.php' ); return ob_get_clean();
	}

	/** [partner_customers] */
	public function render_customers( $atts ) {
		$error = $this->auth_check( 'manage_own_customers', 'customers' );
		if ( $error ) return $error;
		ob_start(); ppm_get_template( 'customers/list.php' ); return ob_get_clean();
	}

	/** [partner_documents] */
	public function render_documents( $atts ) {
		$error = $this->auth_check( 'manage_own_documents', 'documents' );
		if ( $error ) return $error;
		ob_start(); ppm_get_template( 'documents/list.php' ); return ob_get_clean();
	}

	/** [partner_invoices] */
	public function render_invoices( $atts ) {
		$error = $this->auth_check( 'manage_own_invoices', 'invoices' );
		if ( $error ) return $error;
		ob_start(); ppm_get_template( 'invoices/list.php' ); return ob_get_clean();
	}



	/** [partner_sales_reports] */
	public function render_sales_reports( $atts ) {
		$error = $this->auth_check( 'view_own_reports', 'reports' );
		if ( $error ) return $error;
		ob_start(); ppm_get_template( 'reports/view.php' ); return ob_get_clean();
	}

	/** [partner_lms] */
	public function render_lms( $atts ) {
		$error = $this->auth_check( 'request_lms_access', 'lms' );
		if ( $error ) return $error;
		ob_start(); ppm_get_template( 'lms/view.php' ); return ob_get_clean();
	}
}
