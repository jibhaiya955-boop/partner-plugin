<?php
/**
 * Dashboard wrapper template.
 *
 * Variables available: $section, $menu_items, $dashboard
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$portal_name = esc_html( get_option( 'ppm_branding_portal_name', __( 'Partner Portal', 'partner-portal-manager' ) ) );
$logo_url    = esc_url( get_option( 'ppm_branding_logo', '' ) );
$user        = wp_get_current_user();
$section_title = __( 'Dashboard', 'partner-portal-manager' );
$tier_label = ppm_get_partner_tier( $user->ID );

foreach ( $menu_items as $item ) {
	if ( $item['slug'] === $section ) {
		$section_title = $item['label'];
		break;
	}
}
?>
<div class="ppm-wrap" id="ppm-portal-wrap">

	<!-- Sidebar -->
	<aside class="ppm-sidebar" id="ppm-sidebar" role="navigation" aria-label="<?php esc_attr_e( 'Partner Portal Navigation', 'partner-portal-manager' ); ?>">
		<div class="ppm-sidebar__header">
			<a href="<?php echo esc_url( home_url('/') ); ?>" class="ppm-sidebar__home-link">
				<?php if ( $logo_url ) : ?>
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $portal_name ); ?>" class="ppm-sidebar__logo">
				<?php else : ?>
					<span class="ppm-sidebar__mark">OP</span>
					<span class="ppm-sidebar__title"><?php echo esc_html( $portal_name ); ?></span>
				<?php endif; ?>
			</a>
			<span class="ppm-sidebar__eyebrow"><?php esc_html_e( 'Partner Operations', 'partner-portal-manager' ); ?></span>
		</div>

		<nav class="ppm-sidebar__nav">
			<ul class="ppm-nav__list">
				<?php foreach ( $menu_items as $item ) :
					$is_active = ( $section === $item['slug'] ) ? 'ppm-nav__item--active' : '';
					$url       = ppm_dashboard_url( $item['slug'] );
				?>
				<li class="ppm-nav__item <?php echo esc_attr( $is_active ); ?>">
					<a href="<?php echo esc_url( $url ); ?>" class="ppm-nav__link">
						<i class="<?php echo esc_attr( $item['icon'] ); ?> ppm-nav__icon"></i>
						<span class="ppm-nav__label"><?php echo esc_html( $item['label'] ); ?></span>
					</a>
				</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<div class="ppm-sidebar__footer">
			<div class="ppm-user-card">
				<?php echo get_avatar( $user->ID, 36, '', '', array( 'class' => 'ppm-user-card__avatar' ) ); ?>
				<div class="ppm-user-card__info">
					<span class="ppm-user-card__name"><?php echo esc_html( $user->display_name ); ?></span>
					<span class="ppm-user-card__role"><?php echo esc_html( $tier_label ); ?></span>
				</div>
			</div>
			<a href="<?php echo esc_url( wp_logout_url( home_url() ) ); ?>" class="ppm-btn ppm-btn--ghost ppm-btn--sm ppm-sidebar__logout">
				<i class="fa-solid fa-right-from-bracket"></i> <?php esc_html_e( 'Log Out', 'partner-portal-manager' ); ?>
			</a>
		</div>
	</aside>

	<!-- Mobile toggle -->
	<button class="ppm-sidebar-toggle" id="ppm-sidebar-toggle" aria-label="<?php esc_attr_e( 'Toggle menu', 'partner-portal-manager' ); ?>">
		<i class="fa-solid fa-bars"></i>
	</button>
	<div class="ppm-sidebar-backdrop" id="ppm-sidebar-backdrop"></div>

	<!-- Main content -->
	<main class="ppm-main" id="ppm-main">
		<header class="ppm-topbar">
			<div class="ppm-topbar__heading">
				<span class="ppm-topbar__kicker"><?php esc_html_e( 'OptiPro Partner Portal', 'partner-portal-manager' ); ?></span>
				<h1 class="ppm-topbar__title"><?php echo esc_html( $section_title ); ?></h1>
			</div>
			<div class="ppm-topbar__actions">
				<span class="ppm-tier-badge"><i class="fa-solid fa-award"></i> <?php echo esc_html( $tier_label ); ?></span>
				<button type="button" class="ppm-icon-btn" aria-label="<?php esc_attr_e( 'Notifications', 'partner-portal-manager' ); ?>">
					<i class="fa-regular fa-bell"></i>
					<span class="ppm-notification-dot"></span>
				</button>
				<div class="ppm-profile-menu">
					<button type="button" class="ppm-profile-menu__toggle" id="ppm-profile-toggle" aria-expanded="false">
						<?php echo get_avatar( $user->ID, 34, '', '', array( 'class' => 'ppm-profile-menu__avatar' ) ); ?>
						<span class="ppm-profile-menu__name"><?php echo esc_html( $user->display_name ); ?></span>
						<i class="fa-solid fa-chevron-down"></i>
					</button>
					<div class="ppm-profile-menu__panel" id="ppm-profile-panel">
						<a href="<?php echo esc_url( ppm_dashboard_url( 'account' ) ); ?>"><i class="fa-regular fa-circle-user"></i> <?php esc_html_e( 'Account Settings', 'partner-portal-manager' ); ?></a>
						<a href="<?php echo esc_url( wp_logout_url( home_url() ) ); ?>"><i class="fa-solid fa-right-from-bracket"></i> <?php esc_html_e( 'Log Out', 'partner-portal-manager' ); ?></a>
					</div>
				</div>
			</div>
		</header>

		<div class="ppm-content" id="ppm-section-content">
			<?php
			// Flash messages (from redirects).
			if ( ! empty( $_GET['ppm_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$msg_type = sanitize_key( $_GET['ppm_type'] ?? 'success' ); // phpcs:ignore WordPress.Security.NonceVerification
				$msg_text = sanitize_text_field( wp_unslash( $_GET['ppm_msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
				echo '<div class="ppm-notice ppm-notice--' . esc_attr( $msg_type ) . '"><p>' . esc_html( $msg_text ) . '</p></div>';
			}

			// Render section.
			$dashboard->render_section( $section );
			?>
		</div>
	</main>
</div>
