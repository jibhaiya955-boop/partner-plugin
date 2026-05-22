<?php
/**
 * Invoices List template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! current_user_can( 'manage_own_invoices' ) ) {
	echo PPM_Permissions::access_denied_html(); return;
}

// phpcs:disable WordPress.Security.NonceVerification
$status_f = isset( $_GET['ppm_status'] ) ? sanitize_key( $_GET['ppm_status'] ) : '';
$paged    = isset( $_GET['ppm_page'] ) ? absint( $_GET['ppm_page'] ) : 1;
// phpcs:enable

$args = array( 'paged' => $paged );
if ( $status_f ) {
	$args['meta_query'][] = array( 'key' => 'ppm_status', 'value' => $status_f, 'compare' => '=' );
}

$query    = ppm_get_partner_posts( 'partner_invoice', $args );
$statuses = PPM_Invoices::get_statuses();
$total_revenue = PPM_Invoices::get_total_revenue( current_user_can( 'manage_options' ) ? 0 : get_current_user_id() );
?>
<div class="ppm-module ppm-invoices">

	<div class="ppm-summary-bar">
		<div class="ppm-summary-bar__item">
			<span class="ppm-summary-bar__label"><?php esc_html_e( 'Total Revenue (Paid)', 'partner-portal-manager' ); ?></span>
			<span class="ppm-summary-bar__value"><?php echo esc_html( ppm_format_currency( $total_revenue ) ); ?></span>
		</div>
	</div>

	<div class="ppm-module__toolbar">
		<form method="GET" action="" class="ppm-toolbar-form">
			<input type="hidden" name="ppm_section" value="invoices">
			<div class="ppm-toolbar-form__group">
				<select name="ppm_status" class="ppm-select">
					<option value=""><?php esc_html_e( 'All Statuses', 'partner-portal-manager' ); ?></option>
					<?php foreach ( $statuses as $val => $label ) : ?>
					<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $status_f, $val ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="ppm-btn ppm-btn--primary"><i class="fa-solid fa-filter"></i> <?php esc_html_e( 'Filter', 'partner-portal-manager' ); ?></button>
			</div>
		</form>
	</div>

	<?php if ( $query->have_posts() ) : ?>
	<div class="ppm-table-wrap">
		<table class="ppm-table" id="ppm-invoices-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Invoice Number', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Invoice Date', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Amount', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Payment Status', 'partner-portal-manager' ); ?></th>
					<th><?php esc_html_e( 'Action', 'partner-portal-manager' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php while ( $query->have_posts() ) : $query->the_post(); $pid = get_the_ID(); 
					$dl_url = PPM_Documents::get_download_url( $pid ); // Invoices also use the document download handler, since they are files uploaded via media.
				?>
				<tr>
					<td data-label="Invoice Number"><strong><?php echo esc_html( get_post_meta( $pid, 'ppm_invoice_number', true ) ?: '#' . $pid ); ?></strong></td>
					<td data-label="<?php esc_attr_e( 'Invoice Date', 'partner-portal-manager' ); ?>"><?php echo ppm_format_date( get_post_meta( $pid, 'ppm_due_date', true ) ?: get_the_date() ); ?></td>
					<td data-label="Amount"><?php echo esc_html( ppm_format_currency( (float) get_post_meta( $pid, 'ppm_amount', true ) ) ); ?></td>
					<td data-label="Payment Status"><?php echo ppm_status_badge( get_post_meta( $pid, 'ppm_payment_status', true ) ?: get_post_meta( $pid, 'ppm_status', true ) ); ?></td>
					<td data-label="Action">
						<a href="<?php echo esc_url( $dl_url ); ?>" class="ppm-btn ppm-btn--small ppm-btn--primary" target="_blank">
							<i class="fa-solid fa-file-pdf"></i> <?php esc_html_e( 'View PDF', 'partner-portal-manager' ); ?>
						</a>
					</td>
				</tr>
				<?php endwhile; wp_reset_postdata(); ?>
			</tbody>
		</table>
	</div>
	<?php ppm_pagination( $query, 'invoices' ); ?>
	<?php else : ?>
	<div class="ppm-empty-state">
		<i class="fa-solid fa-file-invoice-dollar ppm-empty-state__icon"></i>
		<p><?php esc_html_e( 'No invoices found.', 'partner-portal-manager' ); ?></p>
	</div>
	<?php endif; ?>
</div>
