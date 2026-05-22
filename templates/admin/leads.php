<?php
/**
 * Admin Leads management template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! current_user_can( 'manage_options' ) ) return;

// phpcs:disable WordPress.Security.NonceVerification
$search    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$status_f  = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
$owner_f   = isset( $_GET['owner'] ) ? absint( $_GET['owner'] ) : 0;
$paged     = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
// phpcs:enable

$args = array(
	'post_type'      => 'partner_lead',
	'post_status'    => 'publish',
	'posts_per_page' => 20,
	'paged'          => $paged,
	's'              => $search,
	'meta_query'     => array(),
);
if ( $status_f ) { $args['meta_query'][] = array( 'key' => 'ppm_lead_status', 'value' => $status_f, 'compare' => '=' ); }
if ( $owner_f )  { $args['meta_query'][] = array( 'key' => 'partner_owner_id', 'value' => $owner_f, 'compare' => '=', 'type' => 'NUMERIC' ); }

$query    = new WP_Query( $args );
$partners = get_users( array( 'role__in' => array( 'gold', 'referral', 'silver' ) ) );
?>
<div class="wrap ppm-admin-wrap">
	<h1><?php esc_html_e( 'Manage Opportunities', 'partner-portal-manager' ); ?>
		<button id="ppm-export-leads" class="page-title-action ppm-js-export" data-type="partner_lead" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ppm_admin_nonce' ) ); ?>"><?php esc_html_e( 'Export CSV', 'partner-portal-manager' ); ?></button>
	</h1>

	<form method="GET" action="">
		<input type="hidden" name="page" value="ppm-leads">
		<div class="ppm-admin-filters">
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search…', 'partner-portal-manager' ); ?>" class="regular-text">
			<select name="status">
				<option value=""><?php esc_html_e( '— All Statuses —', 'partner-portal-manager' ); ?></option>
				<?php foreach ( array( 'new', 'converted_to_po' ) as $st ) : ?>
				<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $status_f, $st ); ?>><?php echo esc_html( ucwords( str_replace( '_', ' ', $st ) ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="owner">
				<option value=""><?php esc_html_e( '— All Partners —', 'partner-portal-manager' ); ?></option>
				<?php foreach ( $partners as $p ) : ?>
				<option value="<?php echo absint( $p->ID ); ?>" <?php selected( $owner_f, $p->ID ); ?>><?php echo esc_html( $p->display_name ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="submit" class="button" value="<?php esc_attr_e( 'Filter', 'partner-portal-manager' ); ?>">
		</div>
	</form>

	<?php if ( $query->have_posts() ) : ?>
	<table class="wp-list-table widefat fixed striped" style="margin-top:15px;">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Company', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Contact', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Email', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Deal Size', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Revenue Amount', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Status', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Payment Status', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Conversion Status', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Partner', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Date', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Assign', 'partner-portal-manager' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'partner-portal-manager' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php while ( $query->have_posts() ) : $query->the_post(); $pid = get_the_ID();
				$owner = get_post_meta( $pid, 'partner_owner_id', true );
				$owner_name = $owner ? get_the_author_meta( 'display_name', $owner ) : __( 'Unassigned', 'partner-portal-manager' );
			?>
			<tr>
				<td><strong><?php echo esc_html( get_the_title() ); ?></strong></td>
				<td><?php echo esc_html( get_post_meta( $pid, 'ppm_contact_name', true ) ); ?></td>
				<td><?php echo esc_html( get_post_meta( $pid, 'ppm_email', true ) ); ?></td>
				<td><?php echo esc_html( ppm_format_currency( (float) get_post_meta( $pid, 'ppm_deal_size', true ) ) ); ?></td>
				<td><?php echo esc_html( ppm_format_currency( (float) ( get_post_meta( $pid, 'ppm_revenue_amount', true ) ?: get_post_meta( $pid, 'ppm_deal_size', true ) ) ) ); ?></td>
				<td><?php echo ppm_status_badge( get_post_meta( $pid, 'ppm_lead_status', true ) ); ?></td>
				<td><?php echo ppm_status_badge( get_post_meta( $pid, 'ppm_payment_status', true ) ?: 'pending' ); ?></td>
				<td><?php echo ppm_status_badge( get_post_meta( $pid, 'ppm_conversion_status', true ) ?: 'not_converted' ); ?></td>

				<td><?php echo esc_html( $owner_name ); ?></td>
				<td><?php echo esc_html( get_the_date() ); ?></td>
				<td>
					<select class="ppm-js-assign-owner" data-post-id="<?php echo absint( $pid ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ppm_admin_nonce' ) ); ?>">
						<option value=""><?php esc_html_e( '— Assign —', 'partner-portal-manager' ); ?></option>
						<?php foreach ( $partners as $p ) : ?>
						<option value="<?php echo absint( $p->ID ); ?>" <?php selected( (int) $owner, $p->ID ); ?>><?php echo esc_html( $p->display_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
				<td>
					<a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $pid, '' ) ); ?>">
						<?php esc_html_e( 'Edit', 'partner-portal-manager' ); ?>
					</a>
					<?php if ( get_post_meta( $pid, 'ppm_conversion_status', true ) !== 'converted' ) : ?>
					<button class="button button-small ppm-js-convert-lead" data-lead-id="<?php echo absint( $pid ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ppm_convert_lead' ) ); ?>">
						<?php esc_html_e( 'Convert to PO', 'partner-portal-manager' ); ?>
					</button>
					<?php else: ?>
					<span class="ppm-badge ppm-badge--success"><?php esc_html_e( 'Converted', 'partner-portal-manager' ); ?></span>
					<button class="button button-small ppm-js-reopen-lead" style="margin-top:5px;" data-lead-id="<?php echo absint( $pid ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ppm_reopen_lead' ) ); ?>">
						<?php esc_html_e( 'Reopen', 'partner-portal-manager' ); ?>
					</button>
					<?php endif; ?>
				</td>
			</tr>
			<?php endwhile; wp_reset_postdata(); ?>
		</tbody>
	</table>
	<?php else : ?>
	<p><?php esc_html_e( 'No opportunities found.', 'partner-portal-manager' ); ?></p>
	<?php endif; ?>
</div>
