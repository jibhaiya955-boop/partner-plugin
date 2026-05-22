<?php
/**
 * Frontend Dashboard Controller.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Dashboard
 *
 * Drives the frontend partner dashboard: enqueues assets, resolves
 * the active section, builds the navigation, and dispatches rendering.
 */
class PPM_Dashboard {

	/**
	 * Enqueue frontend styles and scripts on dashboard pages.
	 */
	public function enqueue_assets() {
		if ( ! $this->is_dashboard_page() ) {
			return;
		}

		wp_enqueue_style(
			'ppm-frontend',
			PPM_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			PPM_VERSION
		);

		wp_enqueue_style(
			'ppm-icons',
			'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
			array(),
			'6.4.0'
		);

		wp_enqueue_script(
			'ppm-frontend',
			PPM_PLUGIN_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			PPM_VERSION,
			true
		);

		wp_localize_script(
			'ppm-frontend',
			'ppmFrontend',
			array(
				'ajaxurl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'ppm_frontend_nonce' ),
				'current_user'  => get_current_user_id(),
				'dashboard_url' => ppm_dashboard_url(),
				'i18n'          => array(
					'confirm_delete'  => __( 'Are you sure you want to delete this item?', 'partner-portal-manager' ),
					'loading'         => __( 'Loading...', 'partner-portal-manager' ),
					'error'           => __( 'An error occurred. Please try again.', 'partner-portal-manager' ),
					'success'         => __( 'Saved successfully.', 'partner-portal-manager' ),
				),
			)
		);
	}

	/**
	 * Check if the current page is the partner dashboard.
	 *
	 * @return bool
	 */
	public function is_dashboard_page() {
		$page_id = (int) get_option( 'ppm_dashboard_page_id', 0 );
		if ( $page_id && is_page( $page_id ) ) {
			return true;
		}
		$slug = get_option( 'ppm_dashboard_slug', 'partner-dashboard' );
		return is_page( $slug );
	}

	/**
	 * Render the full dashboard wrapper.
	 *
	 * Called by the [partner_dashboard] shortcode.
	 *
	 * @return string HTML output.
	 */
	public function render() {
		if ( ! is_user_logged_in() ) {
			return $this->render_login_prompt();
		}

		if ( ! ppm_is_partner_user() ) {
			return PPM_Permissions::access_denied_html();
		}

		$section = $this->get_current_section();

		ob_start();
		ppm_get_template(
			'dashboard/wrapper.php',
			array(
				'section'    => $section,
				'menu_items' => $this->get_menu_items(),
				'dashboard'  => $this,
			)
		);
		return ob_get_clean();
	}

	/**
	 * Render the section content (used inside the wrapper template).
	 *
	 * @param string $section Current section slug.
	 */
	public function render_section( $section ) {
		$sections = $this->get_section_map();

		if ( isset( $sections[ $section ] ) ) {
			$template = $sections[ $section ]['template'];
			if ( ! ppm_module_enabled( $sections[ $section ]['module'] ?? $section ) ) {
				echo '<div class="ppm-notice ppm-notice--warning"><p>' . esc_html__( 'This module is currently disabled.', 'partner-portal-manager' ) . '</p></div>';
				return;
			}
			ppm_get_template( $template, array( 'dashboard' => $this ) );
		} else {
			ppm_get_template( 'dashboard/home.php', array( 'dashboard' => $this ) );
		}
	}

	/**
	 * Get the current dashboard section from request.
	 *
	 * @return string
	 */
	public function get_current_section() {
		$section = isset( $_GET['ppm_section'] ) ? sanitize_key( $_GET['ppm_section'] ) : 'home'; // phpcs:ignore WordPress.Security.NonceVerification
		$valid    = array_keys( $this->get_section_map() );
		$valid[]  = 'home';

		return in_array( $section, $valid, true ) ? $section : 'home';
	}

	/**
	 * Map of section slugs to template files.
	 *
	 * @return array
	 */
	public function get_section_map() {
		return apply_filters(
			'ppm_dashboard_section_map',
			array(
				'home'            => array( 'template' => 'dashboard/home.php',           'module' => 'home' ),
				'leads'           => array( 'template' => 'leads/list.php',               'module' => 'leads' ),
				'add-lead'        => array( 'template' => 'leads/form.php',               'module' => 'leads' ),
				'edit-lead'       => array( 'template' => 'leads/form.php',               'module' => 'leads' ),
				'customers'       => array( 'template' => 'customers/list.php',           'module' => 'customers' ),
				'documents'       => array( 'template' => 'documents/list.php',           'module' => 'documents' ),
				'invoices'        => array( 'template' => 'invoices/list.php',            'module' => 'invoices' ),
				'reports'         => array( 'template' => 'reports/view.php',             'module' => 'reports' ),
				'lms'             => array( 'template' => 'lms/view.php',                 'module' => 'lms' ),
				'account'         => array( 'template' => 'dashboard/account.php',        'module' => 'home' ),
			)
		);
	}

	/**
	 * Get dashboard navigation menu items.
	 *
	 * @return array
	 */
	public function get_menu_items() {
		$items = array(
			array(
				'slug'    => 'home',
				'label'   => __( 'Dashboard', 'partner-portal-manager' ),
				'icon'    => 'fa-solid fa-gauge',
				'cap'     => 'read_partner_dashboard',
				'module'  => 'home',
			),
			array(
				'slug'    => 'add-lead',
				'label'   => __( 'Register Opportunities', 'partner-portal-manager' ),
				'icon'    => 'fa-solid fa-user-plus',
				'cap'     => 'manage_own_leads',
				'module'  => 'leads',
			),
			array(
				'slug'    => 'leads',
				'label'   => __( 'My Opportunities', 'partner-portal-manager' ),
				'icon'    => 'fa-solid fa-handshake',
				'cap'     => 'manage_own_leads',
				'module'  => 'leads',
			),

			array(
				'slug'    => 'customers',
				'label'   => __( 'Customers', 'partner-portal-manager' ),
				'icon'    => 'fa-solid fa-users',
				'cap'     => 'manage_own_customers',
				'module'  => 'customers',
			),
			array(
				'slug'    => 'documents',
				'label'   => __( 'Documents', 'partner-portal-manager' ),
				'icon'    => 'fa-solid fa-folder-open',
				'cap'     => 'manage_own_documents',
				'module'  => 'documents',
			),
			array(
				'slug'    => 'invoices',
				'label'   => __( 'Invoices', 'partner-portal-manager' ),
				'icon'    => 'fa-solid fa-file-invoice-dollar',
				'cap'     => 'manage_own_invoices',
				'module'  => 'invoices',
			),
			array(
				'slug'    => 'reports',
				'label'   => __( 'Sales Reports', 'partner-portal-manager' ),
				'icon'    => 'fa-solid fa-chart-line',
				'cap'     => 'view_own_reports',
				'module'  => 'reports',
			),
			array(
				'slug'    => 'lms',
				'label'   => __( 'LMS', 'partner-portal-manager' ),
				'icon'    => 'fa-solid fa-graduation-cap',
				'cap'     => 'request_lms_access',
				'module'  => 'lms',
			),
			array(
				'slug'    => 'account',
				'label'   => __( 'Account Settings', 'partner-portal-manager' ),
				'icon'    => 'fa-solid fa-circle-user',
				'cap'     => 'read_partner_dashboard',
				'module'  => 'home',
			),
		);

		// Allow future modules to inject items.
		$items = apply_filters( 'ppm_dashboard_menu_items', $items );

		// Filter by capability and module enabled status.
		return array_filter(
			$items,
			function ( $item ) {
				if ( ! current_user_can( $item['cap'] ) ) {
					return false;
				}
				if ( 'home' !== $item['module'] && ! ppm_module_enabled( $item['module'] ) ) {
					return false;
				}
				return true;
			}
		);
	}

	/**
	 * Render a prompt to log in.
	 *
	 * @return string
	 */
	private function render_login_prompt() {
		ob_start();
		?>
		<div class="ppm-login-prompt">
			<div class="ppm-login-prompt__inner">
				<i class="fa-solid fa-lock ppm-login-prompt__icon"></i>
				<h2><?php esc_html_e( 'Access Partner Portal', 'partner-portal-manager' ); ?></h2>
				<p><?php esc_html_e( 'Please log in to access your partner dashboard.', 'partner-portal-manager' ); ?></p>
				<a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>" class="ppm-btn ppm-btn--primary">
					<?php esc_html_e( 'Log In', 'partner-portal-manager' ); ?>
				</a>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get summary counts for the dashboard home cards.
	 *
	 * @return array
	 */
	public function get_summary_counts() {
		$user_id = get_current_user_id();
		$is_admin = current_user_can( 'manage_options' );

		$types = array(
			'leads'           => 'partner_lead',
			'customers'       => 'partner_customer',
			'documents'       => 'partner_document',
			'invoices'        => 'partner_invoice',
		);

		$counts = array();
		foreach ( $types as $key => $post_type ) {
			$args = array(
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			);
			if ( ! $is_admin ) {
				$args['meta_query'] = array(
					array(
						'key'     => 'partner_owner_id',
						'value'   => $user_id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
				);
			}
			$q              = new WP_Query( $args );
			$counts[ $key ] = $q->found_posts;
			wp_reset_postdata();
		}

		$invoice_args = array(
			'post_type'      => 'partner_invoice',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'relation' => 'OR',
					array(
						'key'     => 'ppm_payment_status',
						'value'   => 'pending',
						'compare' => '=',
					),
					array(
						'key'     => 'ppm_status',
						'value'   => 'pending',
						'compare' => '=',
					),
				),
			),
		);

		if ( ! $is_admin ) {
			$invoice_args['meta_query'][] = array(
				'key'     => 'partner_owner_id',
				'value'   => $user_id,
				'compare' => '=',
				'type'    => 'NUMERIC',
			);
		}

		$pending_invoice_query       = new WP_Query( $invoice_args );
		$counts['pending_invoices'] = $pending_invoice_query->found_posts;
		wp_reset_postdata();

		// Active licenses: unique license IDs referenced by converted opportunities.
		$license_args = array(
			'post_type'      => 'partner_lead',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array(
				array(
					'key'     => 'ppm_lead_status',
					'value'   => 'converted_to_po',
					'compare' => '=',
				),
			),
		);
		if ( ! $is_admin ) {
			$license_args['meta_query'][] = array( 'key' => 'partner_owner_id', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' );
		}
		$poq = new WP_Query( $license_args );
		$license_ids = array();
		foreach ( $poq->posts as $p ) {
			$lic = get_post_meta( $p->ID, 'ppm_licenses', true );
			if ( is_array( $lic ) ) {
				foreach ( $lic as $id ) { $license_ids[] = absint( $id ); }
			} elseif ( is_string( $lic ) && $lic !== '' ) {
				foreach ( array_map( 'trim', explode( ',', $lic ) ) as $id ) { $license_ids[] = absint( $id ); }
			}
		}
		$counts['active_licenses'] = count( array_filter( array_unique( $license_ids ) ) );

		return $counts;
	}

	/**
	 * Get extended stats for new dashboard widgets.
	 *
	 * @return array
	 */
	public function get_extended_stats() {
		$user_id = get_current_user_id();
		$is_admin = current_user_can( 'manage_options' );

		$stats = array(
			'pending_payments' => 0,
			'converted_leads'  => 0,
			'active_pos'       => 0,
			'monthly_po_rev'   => 0,
			'top_licenses'     => array(),
		);

		// Helper to build meta query for ownership
		$owner_meta = $is_admin ? array() : array(
			array(
				'key'     => 'partner_owner_id',
				'value'   => $user_id,
				'compare' => '=',
				'type'    => 'NUMERIC',
			),
		);

		// Converted opportunities.
		$mq_converted = $owner_meta;
		$mq_converted[] = array( 'key' => 'ppm_conversion_status', 'value' => 'converted', 'compare' => '=' );
		$stats['converted_leads'] = (new WP_Query( array(
			'post_type' => 'partner_lead', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => $mq_converted
		) ))->found_posts;

		// Pending payments.
		$mq_pending = $owner_meta;
		$mq_pending[] = array( 'key' => 'ppm_lead_status', 'value' => 'pending_payment', 'compare' => '=' );
		$stats['pending_payments'] = (new WP_Query( array(
			'post_type' => 'partner_lead', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => $mq_pending
		) ))->found_posts;

		// Active POs (now 0)
		$stats['active_pos'] = 0;

		// Monthly revenue and top licenses from converted opportunities.
		$monthly_rev = 0;
		$licenses_count = array();
		
		$lead_mq = array(
			array( 'key' => 'ppm_lead_status', 'value' => 'converted_to_po', 'compare' => '=' )
		);
		if ( ! $is_admin ) {
			$lead_mq[] = array( 'key' => 'partner_owner_id', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' );
		}
		
		$all_leads = new WP_Query( array(
			'post_type' => 'partner_lead',
			'post_status' => 'publish',
			'posts_per_page' => -1,
			'meta_query' => $lead_mq,
		) );
		
		$current_month = current_time( 'Y-m' );
		
		foreach ( $all_leads->posts as $lead ) {
			if ( strpos( $lead->post_date, $current_month ) === 0 ) {
				$monthly_rev += (float) ( get_post_meta( $lead->ID, 'ppm_revenue_amount', true ) ?: get_post_meta( $lead->ID, 'ppm_deal_size', true ) );
			}
			
			$lic = get_post_meta( $lead->ID, 'ppm_licenses', true );
			$lics_array = array();
			if ( is_array( $lic ) ) {
				$lics_array = $lic;
			} elseif ( is_string( $lic ) && $lic !== '' ) {
				$lics_array = array_map( 'trim', explode( ',', $lic ) );
			}
			foreach ( $lics_array as $item ) {
				if ( is_numeric( $item ) ) {
					$title = get_the_title( absint( $item ) ) ?: $item;
				} else {
					$title = $item;
				}
				if ( ! empty( $title ) ) {
					$licenses_count[ $title ] = isset( $licenses_count[ $title ] ) ? $licenses_count[ $title ] + 1 : 1;
				}
			}
		}
		
		arsort( $licenses_count );
		$stats['monthly_po_rev'] = $monthly_rev;
		$stats['top_licenses']   = array_slice( $licenses_count, 0, 5, true );
		
		return $stats;
	}
}
