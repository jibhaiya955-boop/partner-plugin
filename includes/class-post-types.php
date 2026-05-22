<?php
/**
 * Custom Post Types registration.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Post_Types
 *
 * Registers all PPM custom post types with secure capability mappings.
 */
class PPM_Post_Types {

	/**
	 * Register all custom post types.
	 */
	public function register_post_types() {
		$this->register_lead();
		$this->register_customer();
		$this->register_document();
		$this->register_invoice();
		$this->register_report();
		$this->register_lms_request();
	}

	/**
	 * Common CPT arguments shared across all types.
	 *
	 * @return array
	 */
	private function common_args() {
		return array(
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => false, // Managed by PPM_Admin_Menu.
			'show_in_rest'        => false, // REST is restricted via PPM_Security.
			'show_in_nav_menus'   => false,
			'has_archive'         => false,
			'map_meta_cap'        => true,
			'rewrite'             => false,
			'query_var'           => false,
		);
	}

	/**
	 * Register 'partner_lead' CPT.
	 */
	private function register_lead() {
		$labels = array(
			'name'               => _x( 'My Opportunity', 'Post type general name', 'partner-portal-manager' ),
			'singular_name'      => _x( 'Opportunity', 'Post type singular name', 'partner-portal-manager' ),
			'add_new'            => __( 'Add New Opportunity', 'partner-portal-manager' ),
			'add_new_item'       => __( 'Add New Opportunity', 'partner-portal-manager' ),
			'edit_item'          => __( 'Edit Opportunity', 'partner-portal-manager' ),
			'new_item'           => __( 'New Opportunity', 'partner-portal-manager' ),
			'view_item'          => __( 'View Opportunity', 'partner-portal-manager' ),
			'search_items'       => __( 'Search Opportunities', 'partner-portal-manager' ),
			'not_found'          => __( 'No opportunities found.', 'partner-portal-manager' ),
			'not_found_in_trash' => __( 'No opportunities found in Trash.', 'partner-portal-manager' ),
			'menu_name'          => __( 'My Opportunity', 'partner-portal-manager' ),
		);

		$args = array_merge(
			$this->common_args(),
			array(
				'labels'          => $labels,
				'description'     => __( 'Partner opportunities.', 'partner-portal-manager' ),
				'supports'        => array( 'title', 'editor', 'custom-fields', 'author' ),
				'capability_type' => array( 'partner_lead', 'partner_leads' ),
				'menu_icon'       => 'dashicons-businessman',
			)
		);

		register_post_type( 'partner_lead', apply_filters( 'ppm_lead_post_type_args', $args ) );
	}

	/**
	 * Register 'partner_customer' CPT.
	 */
	private function register_customer() {
		$labels = array(
			'name'               => _x( 'Customers', 'Post type general name', 'partner-portal-manager' ),
			'singular_name'      => _x( 'Customer', 'Post type singular name', 'partner-portal-manager' ),
			'add_new'            => __( 'Add New Customer', 'partner-portal-manager' ),
			'add_new_item'       => __( 'Add New Customer', 'partner-portal-manager' ),
			'edit_item'          => __( 'Edit Customer', 'partner-portal-manager' ),
			'new_item'           => __( 'New Customer', 'partner-portal-manager' ),
			'view_item'          => __( 'View Customer', 'partner-portal-manager' ),
			'search_items'       => __( 'Search Customers', 'partner-portal-manager' ),
			'not_found'          => __( 'No customers found.', 'partner-portal-manager' ),
			'not_found_in_trash' => __( 'No customers found in Trash.', 'partner-portal-manager' ),
			'menu_name'          => __( 'Customers', 'partner-portal-manager' ),
		);

		$args = array_merge(
			$this->common_args(),
			array(
				'labels'          => $labels,
				'description'     => __( 'Partner customers.', 'partner-portal-manager' ),
				'supports'        => array( 'title', 'editor', 'custom-fields', 'author' ),
				'capability_type' => array( 'partner_customer', 'partner_customers' ),
				'menu_icon'       => 'dashicons-groups',
			)
		);

		register_post_type( 'partner_customer', apply_filters( 'ppm_customer_post_type_args', $args ) );
	}

	/**
	 * Register 'partner_document' CPT.
	 */
	private function register_document() {
		$labels = array(
			'name'               => _x( 'Documents', 'Post type general name', 'partner-portal-manager' ),
			'singular_name'      => _x( 'Document', 'Post type singular name', 'partner-portal-manager' ),
			'add_new'            => __( 'Add New Document', 'partner-portal-manager' ),
			'add_new_item'       => __( 'Add New Document', 'partner-portal-manager' ),
			'edit_item'          => __( 'Edit Document', 'partner-portal-manager' ),
			'new_item'           => __( 'New Document', 'partner-portal-manager' ),
			'view_item'          => __( 'View Document', 'partner-portal-manager' ),
			'search_items'       => __( 'Search Documents', 'partner-portal-manager' ),
			'not_found'          => __( 'No documents found.', 'partner-portal-manager' ),
			'not_found_in_trash' => __( 'No documents found in Trash.', 'partner-portal-manager' ),
			'menu_name'          => __( 'Documents', 'partner-portal-manager' ),
		);

		$args = array_merge(
			$this->common_args(),
			array(
				'labels'          => $labels,
				'description'     => __( 'Partner documents.', 'partner-portal-manager' ),
				'supports'        => array( 'title', 'custom-fields', 'author' ),
				'capability_type' => array( 'partner_document', 'partner_documents' ),
				'menu_icon'       => 'dashicons-media-document',
			)
		);

		register_post_type( 'partner_document', apply_filters( 'ppm_document_post_type_args', $args ) );
	}

	/**
	 * Register 'partner_invoice' CPT.
	 */
	private function register_invoice() {
		$labels = array(
			'name'               => _x( 'Invoices', 'Post type general name', 'partner-portal-manager' ),
			'singular_name'      => _x( 'Invoice', 'Post type singular name', 'partner-portal-manager' ),
			'add_new'            => __( 'Add New Invoice', 'partner-portal-manager' ),
			'add_new_item'       => __( 'Add New Invoice', 'partner-portal-manager' ),
			'edit_item'          => __( 'Edit Invoice', 'partner-portal-manager' ),
			'new_item'           => __( 'New Invoice', 'partner-portal-manager' ),
			'view_item'          => __( 'View Invoice', 'partner-portal-manager' ),
			'search_items'       => __( 'Search Invoices', 'partner-portal-manager' ),
			'not_found'          => __( 'No invoices found.', 'partner-portal-manager' ),
			'not_found_in_trash' => __( 'No invoices found in Trash.', 'partner-portal-manager' ),
			'menu_name'          => __( 'Invoices', 'partner-portal-manager' ),
		);

		$args = array_merge(
			$this->common_args(),
			array(
				'labels'          => $labels,
				'description'     => __( 'Partner invoices.', 'partner-portal-manager' ),
				'supports'        => array( 'title', 'custom-fields', 'author' ),
				'capability_type' => array( 'partner_invoice', 'partner_invoices' ),
				'menu_icon'       => 'dashicons-media-spreadsheet',
			)
		);

		register_post_type( 'partner_invoice', apply_filters( 'ppm_invoice_post_type_args', $args ) );
	}



	/**
	 * Register 'partner_report' CPT.
	 */
	private function register_report() {
		$labels = array(
			'name'               => _x( 'Reports', 'Post type general name', 'partner-portal-manager' ),
			'singular_name'      => _x( 'Report', 'Post type singular name', 'partner-portal-manager' ),
			'add_new'            => __( 'Add New Report', 'partner-portal-manager' ),
			'add_new_item'       => __( 'Add New Report', 'partner-portal-manager' ),
			'edit_item'          => __( 'Edit Report', 'partner-portal-manager' ),
			'new_item'           => __( 'New Report', 'partner-portal-manager' ),
			'view_item'          => __( 'View Report', 'partner-portal-manager' ),
			'search_items'       => __( 'Search Reports', 'partner-portal-manager' ),
			'not_found'          => __( 'No reports found.', 'partner-portal-manager' ),
			'not_found_in_trash' => __( 'No reports found in Trash.', 'partner-portal-manager' ),
			'menu_name'          => __( 'Reports', 'partner-portal-manager' ),
		);

		$args = array_merge(
			$this->common_args(),
			array(
				'labels'          => $labels,
				'description'     => __( 'Partner reports.', 'partner-portal-manager' ),
				'supports'        => array( 'title', 'custom-fields', 'author' ),
				'capability_type' => array( 'partner_report', 'partner_reports' ),
				'menu_icon'       => 'dashicons-chart-pie',
			)
		);

		register_post_type( 'partner_report', apply_filters( 'ppm_report_post_type_args', $args ) );
	}

	/**
	 * Register 'partner_lms_request' CPT.
	 */
	private function register_lms_request() {
		$labels = array(
			'name'               => _x( 'LMS Requests', 'Post type general name', 'partner-portal-manager' ),
			'singular_name'      => _x( 'LMS Request', 'Post type singular name', 'partner-portal-manager' ),
			'add_new'            => __( 'Add New LMS Request', 'partner-portal-manager' ),
			'add_new_item'       => __( 'Add New LMS Request', 'partner-portal-manager' ),
			'edit_item'          => __( 'Edit LMS Request', 'partner-portal-manager' ),
			'new_item'           => __( 'New LMS Request', 'partner-portal-manager' ),
			'view_item'          => __( 'View LMS Request', 'partner-portal-manager' ),
			'search_items'       => __( 'Search LMS Requests', 'partner-portal-manager' ),
			'not_found'          => __( 'No LMS requests found.', 'partner-portal-manager' ),
			'not_found_in_trash' => __( 'No LMS requests found in Trash.', 'partner-portal-manager' ),
			'menu_name'          => __( 'LMS Requests', 'partner-portal-manager' ),
		);

		$args = array_merge(
			$this->common_args(),
			array(
				'labels'          => $labels,
				'description'     => __( 'Partner LMS access requests.', 'partner-portal-manager' ),
				'supports'        => array( 'title', 'custom-fields', 'author' ),
				'capability_type' => array( 'partner_lms_request', 'partner_lms_requests' ),
				'menu_icon'       => 'dashicons-welcome-learn-more',
			)
		);

		register_post_type( 'partner_lms_request', apply_filters( 'ppm_lms_request_post_type_args', $args ) );
	}
}
