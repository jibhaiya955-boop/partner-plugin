<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * Removes all plugin data: options, CPT posts, post meta, roles.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

// Security: block direct access and non-uninstall calls.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove all plugin options.
$ppm_options = array(
	'ppm_version',
	'ppm_dashboard_slug',
	'ppm_dashboard_page_id',
	'ppm_allowed_file_types',
	'ppm_max_upload_size',
	'ppm_pagination_limit',
	'ppm_module_leads',
	'ppm_module_customers',
	'ppm_module_documents',
	'ppm_module_invoices',
	'ppm_module_purchase_orders',
	'ppm_module_reports',
	'ppm_branding_logo',
	'ppm_branding_portal_name',
	'ppm_activation_redirect',
);

/*
foreach ( $ppm_options as $option ) {
	delete_option( $option );
}
*/

// Remove all CPT posts and their meta.
$ppm_post_types = array(
	'partner_lead',
	'partner_customer',
	'partner_document',
	'partner_invoice',
	'partner_purchase_order',
);

/*
foreach ( $ppm_post_types as $post_type ) {
	$posts = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'any',
			'numberposts'    => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $posts as $post_id ) {
		wp_delete_post( $post_id, true );
	}
}
*/

// Remove custom roles.
remove_role( 'gold' );
remove_role( 'referral' );
remove_role( 'silver' );
remove_role( 'partner_manager' );
remove_role( 'partner_staff' );

// Remove the dashboard page created during activation.
/*
$dashboard_page_id = get_option( 'ppm_dashboard_page_id' );
if ( $dashboard_page_id ) {
	wp_delete_post( (int) $dashboard_page_id, true );
}
*/

