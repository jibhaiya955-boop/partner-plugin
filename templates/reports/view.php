<?php
/**
 * Sales Reports template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! current_user_can( 'view_own_reports' ) ) {
	echo PPM_Permissions::access_denied_html(); return;
}

$user_id = current_user_can( 'manage_options' ) ? 0 : get_current_user_id();
$data    = PPM_Reports::get_report_data( $user_id );
$monthly = $data['monthly_revenue'];
$months  = array( 1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' );
?>
<div class="ppm-module ppm-reports">

	<!-- KPI Cards -->
	<div class="ppm-stats-grid ppm-stats-grid--reports">
		<div class="ppm-stat-card ppm-stat-card--leads">
			<div class="ppm-stat-card__icon"><i class="fa-solid fa-handshake"></i></div>
			<div class="ppm-stat-card__body">
				<span class="ppm-stat-card__value"><?php echo absint( $data['total_leads'] ); ?></span>
				<span class="ppm-stat-card__label"><?php esc_html_e( 'Total Leads', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
		<div class="ppm-stat-card ppm-stat-card--customers">
			<div class="ppm-stat-card__icon"><i class="fa-solid fa-users"></i></div>
			<div class="ppm-stat-card__body">
				<span class="ppm-stat-card__value"><?php echo absint( $data['total_customers'] ); ?></span>
				<span class="ppm-stat-card__label"><?php esc_html_e( 'Total Customers', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
		<div class="ppm-stat-card ppm-stat-card--invoices">
			<div class="ppm-stat-card__icon"><i class="fa-solid fa-circle-dollar-to-slot"></i></div>
			<div class="ppm-stat-card__body">
				<span class="ppm-stat-card__value"><?php echo esc_html( ppm_format_currency( $data['total_revenue'] ) ); ?></span>
				<span class="ppm-stat-card__label"><?php esc_html_e( 'Total Revenue', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
		<div class="ppm-stat-card ppm-stat-card--reports">
			<div class="ppm-stat-card__icon"><i class="fa-solid fa-percent"></i></div>
			<div class="ppm-stat-card__body">
				<span class="ppm-stat-card__value"><?php echo esc_html( $data['conversion_ratio'] . '%' ); ?></span>
				<span class="ppm-stat-card__label"><?php esc_html_e( 'Conversion Ratio', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
		<div class="ppm-stat-card">
			<div class="ppm-stat-card__icon" style="color:#10b981;"><i class="fa-solid fa-check-double"></i></div>
			<div class="ppm-stat-card__body">
				<span class="ppm-stat-card__value"><?php echo absint( $data['converted_leads'] ); ?></span>
				<span class="ppm-stat-card__label"><?php esc_html_e( 'Converted Leads', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
		<div class="ppm-stat-card">
			<div class="ppm-stat-card__icon" style="color:#8b5cf6;"><i class="fa-solid fa-sack-dollar"></i></div>
			<div class="ppm-stat-card__body">
				<span class="ppm-stat-card__value"><?php echo esc_html( ppm_format_currency( $data['po_revenue'] ) ); ?></span>
				<span class="ppm-stat-card__label"><?php esc_html_e( 'Opportunities Revenue', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
	</div>

	<!-- Monthly Revenue Chart -->
	<div class="ppm-card ppm-chart-card">
		<div class="ppm-card__header">
				<h3><?php printf( esc_html__( 'Monthly Revenue — %d', 'partner-portal-manager' ), (int) date( 'Y' ) ); ?></h3>
				<div style="float:right;">
					<?php $export_nonce = current_user_can( 'manage_options' ) ? wp_create_nonce( 'ppm_admin_nonce' ) : wp_create_nonce( 'ppm_report_nonce' ); ?>
					<button class="ppm-btn ppm-btn--small" id="ppm-export-license-csv"><?php esc_html_e( 'Export Revenue by License (CSV)', 'partner-portal-manager' ); ?></button>
					<button class="ppm-btn ppm-btn--small" id="ppm-export-license-json"><?php esc_html_e( 'Export Revenue by License (JSON)', 'partner-portal-manager' ); ?></button>
				</div>
		</div>
		<div class="ppm-card__body">
			<div class="ppm-bar-chart" id="ppm-monthly-chart"
				data-labels="<?php echo esc_attr( implode( ',', array_values( $months ) ) ); ?>"
				data-values="<?php echo esc_attr( implode( ',', array_values( $monthly ) ) ); ?>">

				<?php
				$max = max( array_values( $monthly ) );
				$max = $max > 0 ? $max : 1;
				foreach ( $monthly as $m => $val ) :
					$height = round( ( $val / $max ) * 100, 1 );
				?>
				<div class="ppm-bar-chart__col">
					<div class="ppm-bar-chart__bar-wrap">
						<div class="ppm-bar-chart__bar" style="height: <?php echo esc_attr( $height ); ?>%;" title="<?php echo esc_attr( ppm_format_currency( $val ) ); ?>">
							<span class="ppm-bar-chart__tooltip"><?php echo esc_html( ppm_format_currency( $val ) ); ?></span>
						</div>
					</div>
					<span class="ppm-bar-chart__label"><?php echo esc_html( $months[ $m ] ); ?></span>
				</div>
				<?php endforeach; ?>

			</div><!-- .ppm-bar-chart -->
		</div>
	</div>

			<script>
			jQuery(function($){
				var ajaxurl = ppmFrontend.ajaxurl;
				$('#ppm-export-license-csv').on('click', function(){
					var $btn = $(this); $btn.prop('disabled', true);
					$.post( ajaxurl, { action: 'ppm_export_report', report_type: 'revenue_by_license', format: 'csv', ppm_nonce: '<?php echo esc_js( $export_nonce ); ?>' }, function(res){
						$btn.prop('disabled', false);
						if ( res.success ) {
							var csv = res.data.csv; var fname = res.data.filename || 'export.csv';
							var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
							if (navigator.msSaveBlob) { navigator.msSaveBlob(blob, fname); } else {
								var link = document.createElement('a');
								link.href = URL.createObjectURL(blob);
								link.download = fname; document.body.appendChild(link); link.click(); link.remove();
							}
						} else { alert( res.data ? res.data.message : 'Export failed.' ); }
					});
				});

				$('#ppm-export-license-json').on('click', function(){
					var $btn = $(this); $btn.prop('disabled', true);
					$.post( ajaxurl, { action: 'ppm_export_report', report_type: 'revenue_by_license', format: 'json', ppm_nonce: '<?php echo esc_js( $export_nonce ); ?>' }, function(res){
						$btn.prop('disabled', false);
						if ( res.success ) {
							var data = res.data.data; console.log('Report JSON:', data); alert('Report JSON is logged to console.');
						} else { alert( res.data ? res.data.message : 'Export failed.' ); }
					});
				});
			});
			</script>

	<!-- Lead Status Breakdown -->
	<div class="ppm-card">
		<div class="ppm-card__header">
			<h3><?php esc_html_e( 'Lead Breakdown', 'partner-portal-manager' ); ?></h3>
		</div>
		<div class="ppm-card__body">
			<table class="ppm-table ppm-table--compact">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Status', 'partner-portal-manager' ); ?></th>
						<th><?php esc_html_e( 'Count', 'partner-portal-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$lead_statuses = array( 'new', 'converted_to_po' );
					foreach ( $lead_statuses as $st ) :
						$args_st = array(
							'post_type'      => 'partner_lead',
							'post_status'    => 'publish',
							'posts_per_page' => 1,
							'fields'         => 'ids',
							'meta_query'     => array(
								array( 'key' => 'ppm_lead_status', 'value' => $st, 'compare' => '=' ),
							),
						);
						if ( $user_id ) {
							$args_st['meta_query'][] = array( 'key' => 'partner_owner_id', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' );
						}
						$q_st = new WP_Query( $args_st );
						$count_st = $q_st->found_posts;
						wp_reset_postdata();
					?>
					<tr>
						<td><?php echo ppm_status_badge( $st ); ?></td>
						<td><?php echo absint( $count_st ); ?></td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>

	<div style="display: flex; gap: 20px; flex-wrap: wrap;">
		<!-- Revenue by License -->
		<div class="ppm-card" style="flex: 1; min-width: 300px;">
			<div class="ppm-card__header">
				<h3><?php esc_html_e( 'Revenue by License', 'partner-portal-manager' ); ?></h3>
			</div>
			<div class="ppm-card__body">
				<table class="ppm-table ppm-table--compact">
					<thead>
						<tr>
							<th><?php esc_html_e( 'License Type', 'partner-portal-manager' ); ?></th>
							<th><?php esc_html_e( 'Revenue', 'partner-portal-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $data['revenue_by_license'] as $lic => $rev ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $lic ); ?></strong></td>
							<td><?php echo esc_html( ppm_format_currency( $rev ) ); ?></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		
		<!-- Revenue by Partner Tier (Admins Only) -->
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<div class="ppm-card" style="flex: 1; min-width: 300px;">
			<div class="ppm-card__header">
				<h3><?php esc_html_e( 'Revenue by Partner Tier', 'partner-portal-manager' ); ?></h3>
			</div>
			<div class="ppm-card__body">
				<table class="ppm-table ppm-table--compact">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Partner Tier', 'partner-portal-manager' ); ?></th>
							<th><?php esc_html_e( 'Revenue', 'partner-portal-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $data['revenue_by_tier'] as $tier => $rev ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $tier ); ?></strong></td>
							<td><?php echo esc_html( ppm_format_currency( $rev ) ); ?></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php endif; ?>
	</div>
	
	<!-- Assigned Reports -->
	<div class="ppm-card" style="margin-top: 40px;">
		<div class="ppm-card__header">
			<h3><?php esc_html_e( 'Assigned Reports', 'partner-portal-manager' ); ?></h3>
		</div>
		<div class="ppm-card__body">
			<?php 
			$reports_query = ppm_get_partner_posts( 'partner_report', array( 'posts_per_page' => 20 ) );
			if ( $reports_query->have_posts() ) : 
			?>
			<table class="ppm-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Report Name', 'partner-portal-manager' ); ?></th>
						<th><?php esc_html_e( 'Category', 'partner-portal-manager' ); ?></th>
						<th><?php esc_html_e( 'Upload Date', 'partner-portal-manager' ); ?></th>
						<th><?php esc_html_e( 'Action', 'partner-portal-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php while ( $reports_query->have_posts() ) : $reports_query->the_post(); $pid = get_the_ID(); 
						$dl_url = PPM_Documents::get_download_url( $pid ); // Uses document download handler
						$category = get_post_meta( $pid, 'ppm_category', true );
						$upload_date = get_post_meta( $pid, 'ppm_upload_date', true );
					?>
					<tr>
						<td><strong><?php echo esc_html( get_the_title() ); ?></strong></td>
						<td><?php echo esc_html( $category ?: '—' ); ?></td>
						<td><?php echo ppm_format_date( $upload_date ?: get_the_date() ); ?></td>
						<td>
							<a href="<?php echo esc_url( $dl_url ); ?>" class="ppm-btn ppm-btn--small ppm-btn--primary">
								<i class="fa-solid fa-download"></i> <?php esc_html_e( 'Download', 'partner-portal-manager' ); ?>
							</a>
						</td>
					</tr>
					<?php endwhile; wp_reset_postdata(); ?>
				</tbody>
			</table>
			<?php else : ?>
			<p><?php esc_html_e( 'No reports assigned to you.', 'partner-portal-manager' ); ?></p>
			<?php endif; ?>
		</div>
	</div>

</div><!-- .ppm-reports -->
