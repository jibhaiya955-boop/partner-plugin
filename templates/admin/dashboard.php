<?php
/**
 * Admin Dashboard Overview template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! current_user_can( 'manage_options' ) ) return;

// Aggregate stats across all partners.
$all_leads     = wp_count_posts( 'partner_lead' );
$all_customers = wp_count_posts( 'partner_customer' );
$all_docs      = wp_count_posts( 'partner_document' );
$all_invoices  = wp_count_posts( 'partner_invoice' );
$total_revenue = PPM_Invoices::get_total_revenue( 0 );

// Partner users.
$partners = get_users( array( 'role__in' => array( 'gold', 'referral', 'silver' ), 'fields' => array( 'ID', 'display_name', 'user_email' ) ) );
?>
<div class="wrap ppm-admin-wrap">
	<h1><?php esc_html_e( 'Partner Portal Manager — Overview', 'partner-portal-manager' ); ?></h1>

	<div class="ppm-admin-stats">
		<div class="ppm-admin-stat-card">
			<span class="ppm-admin-stat-card__icon dashicons dashicons-businessman"></span>
			<div class="ppm-admin-stat-card__body">
				<span class="ppm-admin-stat-card__value"><?php echo absint( count( $partners ) ); ?></span>
				<span class="ppm-admin-stat-card__label"><?php esc_html_e( 'Active Partners', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
		<div class="ppm-admin-stat-card">
			<span class="ppm-admin-stat-card__icon dashicons dashicons-groups"></span>
			<div class="ppm-admin-stat-card__body">
				<span class="ppm-admin-stat-card__value"><?php echo absint( $all_leads->publish ); ?></span>
				<span class="ppm-admin-stat-card__label"><?php esc_html_e( 'Total Leads', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
		<div class="ppm-admin-stat-card">
			<span class="ppm-admin-stat-card__icon dashicons dashicons-cart"></span>
			<div class="ppm-admin-stat-card__body">
				<span class="ppm-admin-stat-card__value"><?php echo absint( $all_customers->publish ); ?></span>
				<span class="ppm-admin-stat-card__label"><?php esc_html_e( 'Total Customers', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
		<div class="ppm-admin-stat-card">
			<span class="ppm-admin-stat-card__icon dashicons dashicons-money-alt"></span>
			<div class="ppm-admin-stat-card__body">
				<span class="ppm-admin-stat-card__value"><?php echo esc_html( ppm_format_currency( $total_revenue ) ); ?></span>
				<span class="ppm-admin-stat-card__label"><?php esc_html_e( 'Total Revenue', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
		<div class="ppm-admin-stat-card">
			<span class="ppm-admin-stat-card__icon dashicons dashicons-media-document"></span>
			<div class="ppm-admin-stat-card__body">
				<span class="ppm-admin-stat-card__value"><?php echo absint( $all_docs->publish ); ?></span>
				<span class="ppm-admin-stat-card__label"><?php esc_html_e( 'Documents', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
		<div class="ppm-admin-stat-card">
			<span class="ppm-admin-stat-card__icon dashicons dashicons-media-spreadsheet"></span>
			<div class="ppm-admin-stat-card__body">
				<span class="ppm-admin-stat-card__value"><?php echo absint( $all_invoices->publish ); ?></span>
				<span class="ppm-admin-stat-card__label"><?php esc_html_e( 'Invoices', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
	</div>

	<h2><?php esc_html_e( 'Partner Users', 'partner-portal-manager' ); ?></h2>
	<?php if ( $partners ) : ?>
	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Name', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Email', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Leads', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Customers', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Revenue', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'partner-portal-manager' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $partners as $p ) :
				$p_leads = new WP_Query( array( 'post_type' => 'partner_lead', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => 'partner_owner_id', 'value' => $p->ID, 'compare' => '=', 'type' => 'NUMERIC' ) ) ) );
				$p_custs = new WP_Query( array( 'post_type' => 'partner_customer', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => 'partner_owner_id', 'value' => $p->ID, 'compare' => '=', 'type' => 'NUMERIC' ) ) ) );
				$p_rev   = PPM_Invoices::get_total_revenue( $p->ID );
			?>
			<tr>
				<td><strong><?php echo esc_html( $p->display_name ); ?></strong></td>
				<td><?php echo esc_html( $p->user_email ); ?></td>
				<td><?php echo absint( $p_leads->found_posts ); ?></td>
				<td><?php echo absint( $p_custs->found_posts ); ?></td>
				<td><?php echo esc_html( ppm_format_currency( $p_rev ) ); ?></td>
				<td><a href="<?php echo esc_url( get_edit_user_link( $p->ID ) ); ?>" class="button button-small"><?php esc_html_e( 'View', 'partner-portal-manager' ); ?></a></td>
			</tr>
			<?php wp_reset_postdata(); endforeach; ?>
		</tbody>
	</table>
	<?php else : ?>
	<p><?php esc_html_e( 'No partner users found. Assign the "Gold Partner", "Referral Partner", or "Silver Partner" role to users.', 'partner-portal-manager' ); ?></p>
	<?php endif; ?>

	<p style="margin-top:20px;">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=ppm-settings' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Go to Settings', 'partner-portal-manager' ); ?></a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=ppm-leads' ) ); ?>" class="button"><?php esc_html_e( 'Manage My Opportunities', 'partner-portal-manager' ); ?></a>
	</p>
</div>
