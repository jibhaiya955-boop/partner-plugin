<?php /* Admin Reports */ if ( ! defined( 'ABSPATH' ) ) exit; if ( ! current_user_can( 'manage_options' ) ) return;
$data    = PPM_Reports::get_report_data( 0 );
$monthly = $data['monthly_revenue'];
$months  = array( 1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' );
?>
<div class="wrap ppm-admin-wrap">
	<h1><?php esc_html_e( 'Sales Reports (All Partners)', 'partner-portal-manager' ); ?></h1>
	<div class="ppm-admin-stats">
		<div class="ppm-admin-stat-card"><span class="ppm-admin-stat-card__value"><?php echo absint( $data['total_leads'] ); ?></span><span class="ppm-admin-stat-card__label"><?php esc_html_e( 'Total Leads', 'partner-portal-manager' ); ?></span></div>
		<div class="ppm-admin-stat-card"><span class="ppm-admin-stat-card__value"><?php echo absint( $data['total_customers'] ); ?></span><span class="ppm-admin-stat-card__label"><?php esc_html_e( 'Total Customers', 'partner-portal-manager' ); ?></span></div>
		<div class="ppm-admin-stat-card"><span class="ppm-admin-stat-card__value"><?php echo esc_html( ppm_format_currency( $data['total_revenue'] ) ); ?></span><span class="ppm-admin-stat-card__label"><?php esc_html_e( 'Total Revenue', 'partner-portal-manager' ); ?></span></div>
		<div class="ppm-admin-stat-card"><span class="ppm-admin-stat-card__value"><?php echo esc_html( $data['conversion_rate'] . '%' ); ?></span><span class="ppm-admin-stat-card__label"><?php esc_html_e( 'Conversion Rate', 'partner-portal-manager' ); ?></span></div>
	</div>

	<h2><?php printf( esc_html__( 'Monthly Revenue — %d', 'partner-portal-manager' ), (int) date( 'Y' ) ); ?></h2>
	<table class="wp-list-table widefat fixed striped"><thead><tr><th><?php esc_html_e( 'Month', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Revenue', 'partner-portal-manager' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $monthly as $m => $val ) : ?>
			<tr><td><?php echo esc_html( $months[ $m ] ); ?></td><td><?php echo esc_html( ppm_format_currency( $val ) ); ?></td></tr>
			<?php endforeach; ?>
		</tbody>
		</tbody>
	</table>

	<hr style="margin: 40px 0;">

	<?php 
	$file_type = 'partner_report';
	$partners = get_users( array( 'role__in' => array( 'gold', 'referral', 'silver' ) ) );
	include PPM_PLUGIN_DIR . 'templates/admin/upload-form.php'; 
	
	$reports_query = new WP_Query( array( 'post_type' => 'partner_report', 'post_status' => 'publish', 'posts_per_page' => 20 ) );
	?>
	<h2><?php esc_html_e( 'Uploaded Reports', 'partner-portal-manager' ); ?></h2>
	<?php if ( $reports_query->have_posts() ) : ?>
	<table class="wp-list-table widefat fixed striped" style="margin-top:15px;">
		<thead><tr><th><?php esc_html_e( 'Title / File', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Category', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Assignment', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Uploaded', 'partner-portal-manager' ); ?></th></tr></thead>
		<tbody>
		<?php while ( $reports_query->have_posts() ) : $reports_query->the_post(); $pid = get_the_ID(); $oid = get_post_meta( $pid, 'partner_owner_id', true ); ?>
		<tr>
			<td><strong><?php echo esc_html( get_the_title() ); ?></strong></td>
			<td><?php echo esc_html( get_post_meta( $pid, 'ppm_category', true ) ?: '—' ); ?></td>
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
			<td><?php echo esc_html( get_post_meta( $pid, 'ppm_upload_date', true ) ?: get_the_date() ); ?></td>
		</tr>
		<?php endwhile; wp_reset_postdata(); ?>
		</tbody>
	</table>
	<?php else : ?><p><?php esc_html_e( 'No reports uploaded yet.', 'partner-portal-manager' ); ?></p><?php endif; ?>

</div>
