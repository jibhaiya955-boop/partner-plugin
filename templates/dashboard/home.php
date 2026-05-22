<?php
/**
 * Dashboard Home template - stat cards overview.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$dashboard = isset( $dashboard ) ? $dashboard : new PPM_Dashboard();
$counts    = $dashboard->get_summary_counts();
$ext_stats = $dashboard->get_extended_stats();
$user      = wp_get_current_user();
?>
<div class="ppm-home">

	<div class="ppm-welcome">
		<div>
			<span class="ppm-welcome__eyebrow"><?php esc_html_e( 'Partner Performance Center', 'partner-portal-manager' ); ?></span>
			<h2 class="ppm-welcome__heading">
				<?php
				printf(
					/* translators: %s: user's display name */
					esc_html__( 'Welcome back, %s', 'partner-portal-manager' ),
					esc_html( $user->display_name )
				);
				?>
			</h2>
			<p class="ppm-welcome__sub"><?php esc_html_e( "Here's what's happening with your partner account.", 'partner-portal-manager' ); ?></p>
		</div>
		<!-- <a href="<?php echo esc_url( ppm_dashboard_url( 'add-lead' ) ); ?>" class="ppm-btn ppm-btn--primary ppm-welcome__cta">
			<i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Register Opportunities', 'partner-portal-manager' ); ?>
		</a> -->
	</div>

	<div class="ppm-stats-grid">

		<?php if ( ppm_module_enabled( 'reports' ) ) : ?>
		<a href="<?php echo esc_url( ppm_dashboard_url( 'reports' ) ); ?>" class="ppm-stat-card ppm-stat-card--revenue">
			<div class="ppm-stat-card__icon"><i class="fa-solid fa-chart-line"></i></div>
			<div class="ppm-stat-card__body">
				<span class="ppm-stat-card__value"><?php echo esc_html( ppm_format_currency( $ext_stats['monthly_po_rev'] ) ); ?></span>
				<span class="ppm-stat-card__label"><?php esc_html_e( 'Monthly Revenue', 'partner-portal-manager' ); ?></span>
			</div>
		</a>
		<?php endif; ?>

		<?php if ( ppm_module_enabled( 'leads' ) ) : ?>
		<a href="<?php echo esc_url( ppm_dashboard_url( 'leads', array( 'ppm_status' => 'converted_to_po' ) ) ); ?>" class="ppm-stat-card ppm-stat-card--leads">
			<div class="ppm-stat-card__icon"><i class="fa-solid fa-handshake"></i></div>
			<div class="ppm-stat-card__body">
				<span class="ppm-stat-card__value"><?php echo absint( $ext_stats['converted_leads'] ); ?></span>
				<span class="ppm-stat-card__label"><?php esc_html_e( 'Converted Opportunities', 'partner-portal-manager' ); ?></span>
			</div>
		</a>
		<?php endif; ?>

		<?php if ( ppm_module_enabled( 'invoices' ) ) : ?>
		<a href="<?php echo esc_url( ppm_dashboard_url( 'invoices', array( 'ppm_status' => 'pending' ) ) ); ?>" class="ppm-stat-card ppm-stat-card--invoices">
			<div class="ppm-stat-card__icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
			<div class="ppm-stat-card__body">
				<span class="ppm-stat-card__value"><?php echo absint( $counts['pending_invoices'] ?? 0 ); ?></span>
				<span class="ppm-stat-card__label"><?php esc_html_e( 'Pending Invoices', 'partner-portal-manager' ); ?></span>
			</div>
		</a>
		<?php endif; ?>

		<?php if ( ppm_module_enabled( 'leads' ) ) : ?>
		<div class="ppm-stat-card ppm-stat-card--licenses">
			<div class="ppm-stat-card__icon"><i class="fa-solid fa-certificate"></i></div>
			<div class="ppm-stat-card__body">
				<span class="ppm-stat-card__value"><?php echo absint( $counts['active_licenses'] ?? 0 ); ?></span>
				<span class="ppm-stat-card__label"><?php esc_html_e( 'Active Licenses', 'partner-portal-manager' ); ?></span>
			</div>
		</div>
		<?php endif; ?>

		<?php if ( ppm_module_enabled( 'documents' ) ) : ?>
		<a href="<?php echo esc_url( ppm_dashboard_url( 'documents' ) ); ?>" class="ppm-stat-card ppm-stat-card--documents">
			<div class="ppm-stat-card__icon"><i class="fa-solid fa-folder-open"></i></div>
			<div class="ppm-stat-card__body">
				<span class="ppm-stat-card__value"><?php echo absint( $counts['documents'] ); ?></span>
				<span class="ppm-stat-card__label"><?php esc_html_e( 'Assigned Documents', 'partner-portal-manager' ); ?></span>
			</div>
		</a>
		<?php endif; ?>

	</div>

	<div class="ppm-home-grid">
		<div class="ppm-card">
			<div class="ppm-card__header">
				<h3><?php esc_html_e( 'Quick Actions', 'partner-portal-manager' ); ?></h3>
			</div>
			<div class="ppm-card__body">
				<div class="ppm-quick-actions__grid">
					<?php if ( ppm_module_enabled( 'leads' ) && current_user_can( 'manage_own_leads' ) ) : ?>
					<a href="<?php echo esc_url( ppm_dashboard_url( 'add-lead' ) ); ?>" class="ppm-quick-btn">
						<i class="fa-solid fa-user-plus"></i>
						<?php esc_html_e( 'Register Opportunities', 'partner-portal-manager' ); ?>
					</a>
					<?php endif; ?>
					<?php if ( ppm_module_enabled( 'customers' ) && current_user_can( 'manage_own_customers' ) ) : ?>
					<a href="<?php echo esc_url( ppm_dashboard_url( 'customers' ) ); ?>" class="ppm-quick-btn">
						<i class="fa-solid fa-user-tie"></i>
						<?php esc_html_e( 'View Customers', 'partner-portal-manager' ); ?>
					</a>
					<?php endif; ?>
					<?php if ( ppm_module_enabled( 'documents' ) && current_user_can( 'manage_own_documents' ) ) : ?>
					<a href="<?php echo esc_url( ppm_dashboard_url( 'documents' ) ); ?>" class="ppm-quick-btn">
						<i class="fa-solid fa-folder-open"></i>
						<?php esc_html_e( 'View Documents', 'partner-portal-manager' ); ?>
					</a>
					<?php endif; ?>
					<?php if ( ppm_module_enabled( 'reports' ) && current_user_can( 'view_own_reports' ) ) : ?>
					<a href="<?php echo esc_url( ppm_dashboard_url( 'reports' ) ); ?>" class="ppm-quick-btn">
						<i class="fa-solid fa-chart-bar"></i>
						<?php esc_html_e( 'View Reports', 'partner-portal-manager' ); ?>
					</a>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<div class="ppm-card">
			<div class="ppm-card__header">
				<h3><?php esc_html_e( 'Top License Demand', 'partner-portal-manager' ); ?></h3>
			</div>
			<div class="ppm-card__body">
				<?php if ( ! empty( $ext_stats['top_licenses'] ) ) : ?>
					<ul class="ppm-license-list">
					<?php foreach ( $ext_stats['top_licenses'] as $lic => $cnt ) : ?>
						<li><span><?php echo esc_html( $lic ); ?></span><strong><?php echo intval( $cnt ); ?></strong></li>
					<?php endforeach; ?>
					</ul>
				<?php else: ?>
					<div class="ppm-mini-empty"><?php esc_html_e( 'No converted opportunity data yet.', 'partner-portal-manager' ); ?></div>
				<?php endif; ?>
			</div>
		</div>
	</div>

</div>
