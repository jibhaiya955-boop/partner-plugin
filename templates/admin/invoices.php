<?php /* Admin Invoices */ if ( ! defined( 'ABSPATH' ) ) exit; if ( ! current_user_can( 'manage_options' ) ) return;
$status_f = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : ''; // phpcs:ignore
$args = array( 'post_type' => 'partner_invoice', 'post_status' => 'publish', 'posts_per_page' => 20 );
if ( $status_f ) { $args['meta_query'] = array( array( 'key' => 'ppm_status', 'value' => $status_f, 'compare' => '=' ) ); }
$query = new WP_Query( $args );
?>
<div class="wrap ppm-admin-wrap">
	<h1><?php esc_html_e( 'Manage Invoices', 'partner-portal-manager' ); ?>
		<button class="page-title-action ppm-js-export" data-type="partner_invoice" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ppm_admin_nonce' ) ); ?>"><?php esc_html_e( 'Export CSV', 'partner-portal-manager' ); ?></button>
	</h1>
	<?php 
	$file_type = 'partner_invoice';
	$partners = get_users( array( 'role__in' => array( 'gold', 'referral', 'silver' ) ) );
	include PPM_PLUGIN_DIR . 'templates/admin/upload-form.php'; 
	?>
	<form method="GET"><input type="hidden" name="page" value="ppm-invoices">
		<select name="status"><option value=""><?php esc_html_e( '— All Statuses —', 'partner-portal-manager' ); ?></option>
			<?php foreach ( PPM_Invoices::get_statuses() as $v => $l ) : ?><option value="<?php echo esc_attr( $v ); ?>" <?php selected( $status_f, $v ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
		</select>
		<input type="submit" class="button" value="<?php esc_attr_e( 'Filter', 'partner-portal-manager' ); ?>">
	</form>
	<?php if ( $query->have_posts() ) : ?>
	<table class="wp-list-table widefat fixed striped" style="margin-top:15px;">
		<thead><tr><th><?php esc_html_e( 'Title / File', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Invoice #', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Amount', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Due Date', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Status', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Assignment', 'partner-portal-manager' ); ?></th></tr></thead>
		<tbody>
		<?php while ( $query->have_posts() ) : $query->the_post(); $pid = get_the_ID(); $oid = get_post_meta( $pid, 'partner_owner_id', true ); ?>
		<tr>
			<td><strong><?php echo esc_html( get_the_title() ); ?></strong></td>
			<td><?php echo esc_html( get_post_meta( $pid, 'ppm_invoice_number', true ) ?: '#' . $pid ); ?></td>
			<td><?php echo esc_html( ppm_format_currency( (float) get_post_meta( $pid, 'ppm_amount', true ) ) ); ?></td>
			<td><?php echo ppm_format_date( get_post_meta( $pid, 'ppm_due_date', true ) ); ?></td>
			<td><?php echo ppm_status_badge( get_post_meta( $pid, 'ppm_payment_status', true ) ); ?></td>
			<td>
				<?php 
				$type = get_post_meta( $pid, 'ppm_assign_type', true );
				if ( $type === 'tier' ) {
					echo 'Tier: ' . esc_html( get_post_meta( $pid, 'ppm_assigned_tier', true ) );
				} elseif ( $type === 'multiple' ) {
					echo 'Multiple Partners';
				} else {
					echo esc_html( $oid ? get_the_author_meta( 'display_name', $oid ) : '—' );
				}
				?>
			</td>
		</tr>
		<?php endwhile; wp_reset_postdata(); ?>
		</tbody>
	</table>
	<?php else : ?><p><?php esc_html_e( 'No invoices found.', 'partner-portal-manager' ); ?></p><?php endif; ?>
</div>
