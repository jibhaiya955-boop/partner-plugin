<?php
/**
 * Plugin Activator class.
 *
 * Fires on plugin activation. Sets up roles, options, and flush rewrite rules.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Activator
 */
class PPM_Activator {

	/**
	 * Run activation routines.
	 *
	 * Called via register_activation_hook().
	 *
	 * @since 1.0.0
	 */
	public static function activate() {
		// Check WordPress version.
		if ( version_compare( get_bloginfo( 'version' ), PPM_MIN_WP, '<' ) ) {
			deactivate_plugins( PPM_PLUGIN_BASENAME );
			wp_die(
				sprintf(
					/* translators: 1: Required WP version, 2: Current WP version */
					esc_html__( 'Partner Portal Manager requires WordPress %1$s or higher. You are running %2$s.', 'partner-portal-manager' ),
					PPM_MIN_WP,
					get_bloginfo( 'version' )
				)
			);
		}

		// Load and register custom roles immediately (before flush).
		require_once PPM_PLUGIN_DIR . 'includes/class-roles.php';
		$roles = new PPM_Roles();
		$roles->register_roles();

		// Load and register CPTs so rewrite rules are valid.
		require_once PPM_PLUGIN_DIR . 'includes/class-post-types.php';
		$post_types = new PPM_Post_Types();
		$post_types->register_post_types();

		// Set default plugin options.
		self::set_default_options();

		// Store activation version for upgrade routines.
		update_option( 'ppm_version', PPM_VERSION );

		// Flag that we need to create the dashboard page.
		update_option( 'ppm_activation_redirect', true );

		// Flush rewrite rules LAST so CPT slugs are registered.
		flush_rewrite_rules();
	}

	/**
	 * Set default plugin options on first activation.
	 */
	private static function set_default_options() {
		$defaults = array(
			'ppm_dashboard_slug'          => 'partner-dashboard',
			'ppm_allowed_file_types'      => 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
			'ppm_max_upload_size'         => 5, // MB.
			'ppm_pagination_limit'        => 20,
			'ppm_module_leads'            => 1,
			'ppm_module_customers'        => 1,
			'ppm_module_documents'        => 1,
			'ppm_module_invoices'         => 1,
			'ppm_module_reports'          => 1,
			'ppm_module_lms'              => 1,
			'ppm_branding_logo'           => '',
			'ppm_branding_portal_name'    => 'Partner Portal',
			'ppm_lms_portal_url'          => '',
		);

		foreach ( $defaults as $option => $value ) {
			if ( false === get_option( $option ) ) {
				add_option( $option, $value );
			}
		}

		// Create the dashboard page if it does not exist.
		self::create_dashboard_page();
	}

	/**
	 * Automatically create a WordPress page with the [partner_dashboard] shortcode.
	 */
	private static function create_dashboard_page() {
		$slug = get_option( 'ppm_dashboard_slug', 'partner-dashboard' );

		// Check if page already exists.
		$page = get_page_by_path( $slug );
		if ( $page ) {
			return;
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => __( 'Partner Dashboard', 'partner-portal-manager' ),
				'post_name'    => sanitize_title( $slug ),
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '[partner_dashboard]',
				'post_author'  => get_current_user_id(),
			)
		);

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( 'ppm_dashboard_page_id', $page_id );
		}
	}
}
