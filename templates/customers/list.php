<?php
/**
 * Customers List template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! current_user_can( 'manage_own_customers' ) ) {
	echo PPM_Permissions::access_denied_html(); return;
}

// phpcs:disable WordPress.Security.NonceVerification
$search   = isset( $_GET['ppm_search'] ) ? sanitize_text_field( wp_unslash( $_GET['ppm_search'] ) ) : '';
$status_f = isset( $_GET['ppm_status'] ) ? sanitize_key( $_GET['ppm_status'] ) : '';
$paged    = isset( $_GET['ppm_page'] ) ? absint( $_GET['ppm_page'] ) : 1;
// phpcs:enable

$args = array( 'paged' => $paged, 's' => $search );
if ( $status_f ) {
	$args['meta_query'][] = array( 'key' => 'ppm_account_status', 'value' => $status_f, 'compare' => '=' );
}
$query = ppm_get_partner_posts( 'partner_customer', $args );
?>
<div class="ppm-module ppm-customers">
	<div class="ppm-module__toolbar">
		<form method="GET" action="" class="ppm-toolbar-form">
			<input type="hidden" name="ppm_section" value="customers">
			<div class="ppm-toolbar-form__group">
				<input type="search" name="ppm_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search customers...', 'partner-portal-manager' ); ?>" class="ppm-input">
				<select name="ppm_status" class="ppm-select">
					<option value=""><?php esc_html_e( 'All Statuses', 'partner-portal-manager' ); ?></option>
					<option value="active" <?php selected( $status_f, 'active' ); ?>><?php esc_html_e( 'Active', 'partner-portal-manager' ); ?></option>
					<option value="inactive" <?php selected( $status_f, 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'partner-portal-manager' ); ?></option>
				</select>
				<button type="submit" class="ppm-btn ppm-btn--primary"><i class="fa-solid fa-magnifying-glass"></i> <?php esc_html_e( 'Filter', 'partner-portal-manager' ); ?></button>
			</div>
		</form>
	</div>

	<?php if ( $query->have_posts() ) : ?>
	<div class="ppm-table-wrap">
		<table class="ppm-table" id="ppm-customers-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Company', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Contact Person', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Email', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Phone', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Industry', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Status', 'partner-portal-manager' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php while ( $query->have_posts() ) : $query->the_post(); $pid = get_the_ID(); ?>
				<tr data-post-id="<?php echo absint( $pid ); ?>">
					<td data-label="<?php esc_attr_e( 'Company', 'partner-portal-manager' ); ?>"><strong><?php echo esc_html( get_the_title() ); ?></strong></td>
					<td data-label="<?php esc_attr_e( 'Contact Person', 'partner-portal-manager' ); ?>"><?php echo esc_html( get_post_meta( $pid, 'ppm_contact_person', true ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Email', 'partner-portal-manager' ); ?>"><?php echo esc_html( get_post_meta( $pid, 'ppm_email', true ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Phone', 'partner-portal-manager' ); ?>"><?php echo esc_html( get_post_meta( $pid, 'ppm_phone', true ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Industry', 'partner-portal-manager' ); ?>"><?php echo esc_html( get_post_meta( $pid, 'ppm_industry', true ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Status', 'partner-portal-manager' ); ?>"><?php echo ppm_status_badge( get_post_meta( $pid, 'ppm_account_status', true ) ); ?></td>
				</tr>
				<?php endwhile; wp_reset_postdata(); ?>
			</tbody>
		</table>
	</div>
	<?php ppm_pagination( $query, 'customers' ); ?>
	<?php else : ?>
	<div class="ppm-empty-state">
		<i class="fa-solid fa-users ppm-empty-state__icon"></i>
		<p><?php esc_html_e( 'No customers assigned to you yet.', 'partner-portal-manager' ); ?></p>
	</div>
	<?php endif; ?>
</div>
