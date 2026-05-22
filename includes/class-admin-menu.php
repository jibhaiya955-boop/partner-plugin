<?php
/**
 * Admin Menu and Settings Page.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Admin_Menu
 *
 * Registers WordPress admin menus, sub-menus, and the Settings API.
 */
class PPM_Admin_Menu {

	/**
	 * Register top-level and sub-menus.
	 */
	public function register_menus() {
		// Top-level "Partner Portal" menu (only for admins).
		add_menu_page(
			__( 'Partner Portal', 'partner-portal-manager' ),
			__( 'Partner Portal', 'partner-portal-manager' ),
			'manage_options',
			'partner-portal-manager',
			array( $this, 'render_dashboard_page' ),
			'dashicons-store',
			30
		);

		// Partners submenu.
		add_submenu_page(
			'partner-portal-manager',
			__( 'Partners', 'partner-portal-manager' ),
			__( 'Partners', 'partner-portal-manager' ),
			'manage_options',
			'ppm-partners',
			array( $this, 'render_partners_page' )
		);

		// Opportunities submenu.
		add_submenu_page(
			'partner-portal-manager',
			__( 'My Opportunity', 'partner-portal-manager' ),
			__( 'My Opportunity', 'partner-portal-manager' ),
			'manage_options',
			'ppm-leads',
			array( $this, 'render_leads_page' )
		);

		// Customers submenu.
		add_submenu_page(
			'partner-portal-manager',
			__( 'Customers', 'partner-portal-manager' ),
			__( 'Customers', 'partner-portal-manager' ),
			'manage_options',
			'ppm-customers',
			array( $this, 'render_customers_page' )
		);

		// Documents submenu.
		add_submenu_page(
			'partner-portal-manager',
			__( 'Documents', 'partner-portal-manager' ),
			__( 'Documents', 'partner-portal-manager' ),
			'manage_options',
			'ppm-documents',
			array( $this, 'render_documents_page' )
		);

		// Invoices submenu.
		add_submenu_page(
			'partner-portal-manager',
			__( 'Invoices', 'partner-portal-manager' ),
			__( 'Invoices', 'partner-portal-manager' ),
			'manage_options',
			'ppm-invoices',
			array( $this, 'render_invoices_page' )
		);

		// Reports submenu.
		add_submenu_page(
			'partner-portal-manager',
			__( 'Reports', 'partner-portal-manager' ),
			__( 'Reports', 'partner-portal-manager' ),
			'manage_options',
			'ppm-reports',
			array( $this, 'render_reports_page' )
		);

		add_submenu_page(
			'partner-portal-manager',
			__( 'LMS Requests', 'partner-portal-manager' ),
			__( 'LMS Requests', 'partner-portal-manager' ),
			'manage_options',
			'ppm-lms-requests',
			array( $this, 'render_lms_requests_page' )
		);

		// Settings submenu.
		add_submenu_page(
			'partner-portal-manager',
			__( 'Settings', 'partner-portal-manager' ),
			__( 'Settings', 'partner-portal-manager' ),
			'manage_options',
			'ppm-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register Settings API fields.
	 */
	public function register_settings() {
		// ---- General section ----
		add_settings_section( 'ppm_general', __( 'General Settings', 'partner-portal-manager' ), '__return_false', 'ppm-settings' );

		register_setting( 'ppm_settings', 'ppm_dashboard_slug', array( 'sanitize_callback' => 'sanitize_title' ) );
		register_setting( 'ppm_settings', 'ppm_branding_portal_name', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'ppm_settings', 'ppm_branding_logo', array( 'sanitize_callback' => 'esc_url_raw' ) );
		register_setting( 'ppm_settings', 'ppm_pagination_limit', array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'ppm_settings', 'ppm_lms_portal_url', array( 'sanitize_callback' => 'esc_url_raw' ) );
		register_setting( 'ppm_settings', 'ppm_zoho_api_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );

		add_settings_field( 'ppm_dashboard_slug', __( 'Dashboard Page Slug', 'partner-portal-manager' ), array( $this, 'field_text' ), 'ppm-settings', 'ppm_general', array( 'option' => 'ppm_dashboard_slug' ) );
		add_settings_field( 'ppm_branding_portal_name', __( 'Portal Name', 'partner-portal-manager' ), array( $this, 'field_text' ), 'ppm-settings', 'ppm_general', array( 'option' => 'ppm_branding_portal_name' ) );
		add_settings_field( 'ppm_branding_logo', __( 'Branding Logo URL', 'partner-portal-manager' ), array( $this, 'field_text' ), 'ppm-settings', 'ppm_general', array( 'option' => 'ppm_branding_logo' ) );
		add_settings_field( 'ppm_pagination_limit', __( 'Records Per Page', 'partner-portal-manager' ), array( $this, 'field_number' ), 'ppm-settings', 'ppm_general', array( 'option' => 'ppm_pagination_limit' ) );
		add_settings_field( 'ppm_lms_portal_url', __( 'LMS Portal URL', 'partner-portal-manager' ), array( $this, 'field_text' ), 'ppm-settings', 'ppm_general', array( 'option' => 'ppm_lms_portal_url', 'desc' => __( 'External LMS portal URL. Leave blank until the third-party LMS is ready.', 'partner-portal-manager' ) ) );
		add_settings_field( 'ppm_zoho_api_key', __( 'Zoho API Key', 'partner-portal-manager' ), array( $this, 'field_text' ), 'ppm-settings', 'ppm_general', array( 'option' => 'ppm_zoho_api_key', 'desc' => __( 'Enter the Zoho API key used for lead sync. Leave blank to disable Zoho integration.', 'partner-portal-manager' ) ) );

		// ---- Upload section ----
		add_settings_section( 'ppm_uploads', __( 'File Upload Settings', 'partner-portal-manager' ), '__return_false', 'ppm-settings' );

		register_setting( 'ppm_settings', 'ppm_allowed_file_types', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'ppm_settings', 'ppm_max_upload_size', array( 'sanitize_callback' => 'absint' ) );

		add_settings_field( 'ppm_allowed_file_types', __( 'Allowed File Types', 'partner-portal-manager' ), array( $this, 'field_text' ), 'ppm-settings', 'ppm_uploads', array( 'option' => 'ppm_allowed_file_types', 'desc' => __( 'Comma-separated extensions, e.g. pdf,doc,xlsx', 'partner-portal-manager' ) ) );
		add_settings_field( 'ppm_max_upload_size', __( 'Max Upload Size (MB)', 'partner-portal-manager' ), array( $this, 'field_number' ), 'ppm-settings', 'ppm_uploads', array( 'option' => 'ppm_max_upload_size' ) );

		// ---- Conversion section ----
		add_settings_section( 'ppm_conversion', __( 'Opportunity Conversion Settings', 'partner-portal-manager' ), '__return_false', 'ppm-settings' );

		register_setting( 'ppm_settings', 'ppm_enable_auto_convert', array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'ppm_settings', 'ppm_enable_invoice_workflow', array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'ppm_settings', 'ppm_conversion_notification_emails', array( 'sanitize_callback' => 'sanitize_text_field' ) );

		add_settings_field( 'ppm_enable_auto_convert', __( 'Enable Opportunity PDF Generation', 'partner-portal-manager' ), array( $this, 'field_checkbox' ), 'ppm-settings', 'ppm_conversion', array( 'option' => 'ppm_enable_auto_convert' ) );
		add_settings_field( 'ppm_enable_invoice_workflow', __( 'Enable Invoice Workflow', 'partner-portal-manager' ), array( $this, 'field_checkbox' ), 'ppm-settings', 'ppm_conversion', array( 'option' => 'ppm_enable_invoice_workflow' ) );
		add_settings_field( 'ppm_conversion_notification_emails', __( 'Conversion Notification Emails', 'partner-portal-manager' ), array( $this, 'field_text' ), 'ppm-settings', 'ppm_conversion', array( 'option' => 'ppm_conversion_notification_emails', 'desc' => 'Comma-separated email addresses' ) );

		// ---- Modules section ----
		add_settings_section( 'ppm_modules', __( 'Module Enable/Disable', 'partner-portal-manager' ), '__return_false', 'ppm-settings' );

		$modules = array( 'leads', 'customers', 'documents', 'invoices', 'reports', 'lms' );
		foreach ( $modules as $module ) {
			$option = 'ppm_module_' . $module;
			register_setting( 'ppm_settings', $option, array( 'sanitize_callback' => 'absint' ) );
			add_settings_field(
				$option,
				/* translators: %s: module name */
				sprintf( __( 'Enable %s', 'partner-portal-manager' ), ucwords( str_replace( '_', ' ', $module ) ) ),
				array( $this, 'field_checkbox' ),
				'ppm-settings',
				'ppm_modules',
				array( 'option' => $option )
			);
		}
	}

	// -----------------------------------------------------------------------
	// Settings field renderers
	// -----------------------------------------------------------------------

	/** @param array $args Field arguments. */
	public function field_text( $args ) {
		$option = esc_attr( $args['option'] );
		$value  = esc_attr( get_option( $option, '' ) );
		$desc   = isset( $args['desc'] ) ? esc_html( $args['desc'] ) : '';
		echo "<input type='text' id='" . esc_attr( $option ) . "' name='" . esc_attr( $option ) . "' value='" . $value . "' class='regular-text'>";
		if ( $desc ) {
			echo "<p class='description'>" . esc_html( $desc ) . '</p>';
		}
	}

	/** @param array $args Field arguments. */
	public function field_number( $args ) {
		$option = esc_attr( $args['option'] );
		$value  = absint( get_option( $option, 0 ) );
		echo "<input type='number' id='" . esc_attr( $option ) . "' name='" . esc_attr( $option ) . "' value='" . absint( $value ) . "' class='small-text' min='1'>";
	}

	/** @param array $args Field arguments. */
	public function field_checkbox( $args ) {
		$option  = esc_attr( $args['option'] );
		$checked = checked( get_option( $option, 1 ), 1, false );
		echo "<input type='checkbox' id='" . esc_attr( $option ) . "' name='" . esc_attr( $option ) . "' value='1' " . $checked . ">";
	}

	/** @param array $args Field arguments. */
	public function field_select( $args ) {
		$option  = esc_attr( $args['option'] );
		$value   = get_option( $option, '' );
		$options = $args['options'] ?? array();
		
		echo "<select id='" . esc_attr( $option ) . "' name='" . esc_attr( $option ) . "'>";
		foreach ( $options as $val => $label ) {
			echo "<option value='" . esc_attr( $val ) . "' " . selected( $value, $val, false ) . ">" . esc_html( $label ) . "</option>";
		}
		echo "</select>";
	}

	// -----------------------------------------------------------------------
	// Admin page renderers
	// -----------------------------------------------------------------------

	/** Render the main admin dashboard overview. */
	public function render_dashboard_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		ppm_get_template( 'admin/dashboard.php' );
	}

	/** Render the Partners admin page. */
	public function render_partners_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		ppm_get_template( 'admin/partners.php' );
	}

	/** Render the Opportunities admin page. */
	public function render_leads_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		ppm_get_template( 'admin/leads.php' );
	}

	/** Render the Customers admin page. */
	public function render_customers_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		ppm_get_template( 'admin/customers.php' );
	}

	/** Render the Documents admin page. */
	public function render_documents_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		ppm_get_template( 'admin/documents.php' );
	}

	/** Render the Invoices admin page. */
	public function render_invoices_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		ppm_get_template( 'admin/invoices.php' );
	}



	/** Render the Reports admin page. */
	public function render_reports_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		ppm_get_template( 'admin/reports.php' );
	}

	/** Render the LMS Requests admin page. */
	public function render_lms_requests_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		ppm_get_template( 'admin/lms-requests.php' );
	}

	/** Render the Settings admin page. */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		?>
		<div class="wrap ppm-admin-settings">
			<h1><?php esc_html_e( 'Partner Portal Manager – Settings', 'partner-portal-manager' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'ppm_settings' );
				do_settings_sections( 'ppm-settings' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render partner tier field on user profile screens.
	 *
	 * @param WP_User $user User object.
	 */
	public function render_user_tier_field( $user ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tier = ppm_get_partner_tier_slug( $user->ID );
		?>
		<h2><?php esc_html_e( 'Partner Portal', 'partner-portal-manager' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="ppm_partner_tier"><?php esc_html_e( 'Partner Tier', 'partner-portal-manager' ); ?></label></th>
				<td>
					<select name="ppm_partner_tier" id="ppm_partner_tier">
						<option value="referral" <?php selected( $tier, 'referral' ); ?>><?php esc_html_e( 'Referral', 'partner-portal-manager' ); ?></option>
						<option value="silver" <?php selected( $tier, 'silver' ); ?>><?php esc_html_e( 'Silver', 'partner-portal-manager' ); ?></option>
						<option value="gold" <?php selected( $tier, 'gold' ); ?>><?php esc_html_e( 'Gold', 'partner-portal-manager' ); ?></option>
					</select>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save partner tier from user profile screens.
	 *
	 * @param int $user_id User ID.
	 */
	public function save_user_tier_field( $user_id ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tier = sanitize_key( $_POST['ppm_partner_tier'] ?? 'referral' );
		if ( ! in_array( $tier, array( 'referral', 'silver', 'gold' ), true ) ) {
			$tier = 'referral';
		}

		update_user_meta( $user_id, 'ppm_partner_tier', $tier );
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public function enqueue_assets( $hook ) {
		if ( strpos( $hook, 'partner-portal' ) === false && strpos( $hook, 'ppm-' ) === false ) {
			return;
		}
		wp_enqueue_style(
			'ppm-admin',
			PPM_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			PPM_VERSION
		);
		wp_enqueue_script(
			'ppm-admin',
			PPM_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			PPM_VERSION . '-' . filemtime( PPM_PLUGIN_DIR . 'assets/js/admin.js' ),
			true
		);
		wp_localize_script(
			'ppm-admin',
			'ppmAdmin',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'ppm_admin_nonce' ),
				'i18n'    => array(
					'confirm_delete' => __( 'Are you sure you want to delete this item?', 'partner-portal-manager' ),
					'exporting'      => __( 'Exporting...', 'partner-portal-manager' ),
				),
			)
		);
	}
}
