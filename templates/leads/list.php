<?php
/**
 * Opportunities List template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! current_user_can( 'manage_own_leads' ) ) {
	echo PPM_Permissions::access_denied_html(); return;
}

// phpcs:disable WordPress.Security.NonceVerification
$search   = isset( $_GET['ppm_search'] ) ? sanitize_text_field( wp_unslash( $_GET['ppm_search'] ) ) : '';
$status_f = isset( $_GET['ppm_status'] ) ? sanitize_key( $_GET['ppm_status'] ) : '';
$paged    = isset( $_GET['ppm_page'] ) ? absint( $_GET['ppm_page'] ) : 1;
// phpcs:enable

$args = array(
	'paged' => $paged,
	's'     => $search,
);

if ( $status_f ) {
	$args['meta_query'][] = array( 'key' => 'ppm_lead_status', 'value' => $status_f, 'compare' => '=' );
}

$query    = ppm_get_partner_posts( 'partner_lead', $args );
$statuses = array( 'new', 'converted_to_po' );
?>
<div class="ppm-module ppm-leads">

	<div class="ppm-module__toolbar">
		<form method="GET" action="" class="ppm-toolbar-form">
			<input type="hidden" name="ppm_section" value="leads">
			<div class="ppm-toolbar-form__group">
				<input type="search" name="ppm_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search opportunities...', 'partner-portal-manager' ); ?>" class="ppm-input">
				<select name="ppm_status" class="ppm-select">
					<option value=""><?php esc_html_e( 'All Statuses', 'partner-portal-manager' ); ?></option>
					<?php foreach ( $statuses as $s ) : ?>
					<option value="<?php echo esc_attr( $s ); ?>" <?php selected( $status_f, $s ); ?>><?php echo esc_html( 'converted_to_po' === $s ? __( 'Converted to PO', 'partner-portal-manager' ) : __( 'New', 'partner-portal-manager' ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="ppm-btn ppm-btn--primary"><i class="fa-solid fa-magnifying-glass"></i> <?php esc_html_e( 'Filter', 'partner-portal-manager' ); ?></button>
			</div>
		</form>

		<!-- <a href="<?php echo esc_url( ppm_dashboard_url( 'add-lead' ) ); ?>" class="ppm-btn ppm-btn--success">
			<i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Register Opportunity', 'partner-portal-manager' ); ?>
		</a> -->
	</div>

	<?php if ( $query->have_posts() ) : ?>
	<div class="ppm-table-wrap">
		<table class="ppm-table" id="ppm-leads-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Company', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Contact', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Email', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Phone', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Revenue', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Status', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Payment Status', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Conversion', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'PDF', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'partner-portal-manager' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php while ( $query->have_posts() ) : $query->the_post(); $pid = get_the_ID(); ?>
				<tr data-post-id="<?php echo absint( $pid ); ?>">
					<td data-label="<?php esc_attr_e( 'Company', 'partner-portal-manager' ); ?>"><strong><?php echo esc_html( get_the_title() ); ?></strong></td>
					<td data-label="<?php esc_attr_e( 'Contact', 'partner-portal-manager' ); ?>"><?php echo esc_html( get_post_meta( $pid, 'ppm_contact_name', true ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Email', 'partner-portal-manager' ); ?>"><?php echo esc_html( get_post_meta( $pid, 'ppm_email', true ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Phone', 'partner-portal-manager' ); ?>"><?php echo esc_html( get_post_meta( $pid, 'ppm_phone', true ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Revenue', 'partner-portal-manager' ); ?>"><?php echo ppm_format_currency( (float) get_post_meta( $pid, 'ppm_revenue_amount', true ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Status', 'partner-portal-manager' ); ?>"><?php echo ppm_status_badge( get_post_meta( $pid, 'ppm_lead_status', true ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Payment Status', 'partner-portal-manager' ); ?>"><?php echo ppm_status_badge( get_post_meta( $pid, 'ppm_payment_status', true ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Conversion', 'partner-portal-manager' ); ?>"><?php echo ppm_status_badge( get_post_meta( $pid, 'ppm_conversion_status', true ) ?: 'not_converted' ); ?></td>
					<td data-label="<?php esc_attr_e( 'PDF', 'partner-portal-manager' ); ?>">
						<?php if ( 'converted_to_po' === get_post_meta( $pid, 'ppm_lead_status', true ) ) :
							$pdf_url = PPM_PDF_Generator::get_opportunity_download_url( $pid );
							if ( $pdf_url ) :
						?>
							<a href="<?php echo esc_url( $pdf_url ); ?>" class="ppm-btn ppm-btn--small ppm-btn--secondary">
								<i class="fa-solid fa-file-pdf"></i> <?php esc_html_e( 'Download', 'partner-portal-manager' ); ?>
							</a>
						<?php endif; endif; ?>
					</td>
					<td data-label="<?php esc_attr_e( 'Actions', 'partner-portal-manager' ); ?>" class="ppm-table__actions">
						<a href="<?php echo esc_url( ppm_dashboard_url( 'edit-lead', array( 'post_id' => $pid ) ) ); ?>" class="ppm-action-btn ppm-action-btn--edit" title="<?php esc_attr_e( 'Edit', 'partner-portal-manager' ); ?>">
							<i class="fa-solid fa-pen-to-square"></i>
						</a>
						<?php if ( current_user_can( 'delete_partner_leads' ) ) : ?>
						<button class="ppm-action-btn ppm-action-btn--delete ppm-js-delete-lead" data-post-id="<?php echo absint( $pid ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ppm_delete_lead' ) ); ?>" title="<?php esc_attr_e( 'Delete', 'partner-portal-manager' ); ?>">
							<i class="fa-solid fa-trash"></i>
						</button>
						<?php endif; ?>
					</td>
				</tr>
				<?php endwhile; wp_reset_postdata(); ?>
			</tbody>
		</table>
	</div>

	<?php ppm_pagination( $query, 'leads' ); ?>

	<?php else : ?>
	<div class="ppm-empty-state">
		<i class="fa-solid fa-handshake ppm-empty-state__icon"></i>
		<p><?php esc_html_e( 'No opportunities found. Register your first Opportunities.', 'partner-portal-manager' ); ?></p>
		<a href="<?php echo esc_url( ppm_dashboard_url( 'add-lead' ) ); ?>" class="ppm-btn ppm-btn--primary">
			<i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Register Opportunities', 'partner-portal-manager' ); ?>
		</a>
	</div>
	<?php endif; ?>

</div>
