<?php
/**
 * Documents List template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! current_user_can( 'manage_own_documents' ) ) {
	echo PPM_Permissions::access_denied_html(); return;
}

// phpcs:disable WordPress.Security.NonceVerification
$paged  = isset( $_GET['ppm_page'] ) ? absint( $_GET['ppm_page'] ) : 1;
$search = isset( $_GET['ppm_search'] ) ? sanitize_text_field( wp_unslash( $_GET['ppm_search'] ) ) : '';
// phpcs:enable

$query = ppm_get_partner_posts( 'partner_document', array( 'paged' => $paged, 's' => $search ) );
?>
<div class="ppm-module ppm-documents">
	<div class="ppm-module__toolbar">
		<form method="GET" action="" class="ppm-toolbar-form">
			<input type="hidden" name="ppm_section" value="documents">
			<div class="ppm-toolbar-form__group">
				<input type="search" name="ppm_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search documents...', 'partner-portal-manager' ); ?>" class="ppm-input">
				<button type="submit" class="ppm-btn ppm-btn--primary"><i class="fa-solid fa-magnifying-glass"></i></button>
			</div>
		</form>
	</div>

	<?php if ( $query->have_posts() ) : ?>
	<div class="ppm-download-list">
		<?php while ( $query->have_posts() ) : $query->the_post(); $pid = get_the_ID();
			$dl_url      = PPM_Documents::get_download_url( $pid );
			$category    = get_post_meta( $pid, 'ppm_category', true );
			$upload_date = get_post_meta( $pid, 'ppm_upload_date', true );
			$exp_date    = get_post_meta( $pid, 'ppm_expiration_date', true );
			$file_path   = get_post_meta( $pid, 'ppm_file_path', true );
			$file_url    = get_post_meta( $pid, 'ppm_file_url', true );
			$extension   = $file_path ? strtolower( pathinfo( $file_path, PATHINFO_EXTENSION ) ) : ( $file_url ? strtolower( pathinfo( wp_parse_url( $file_url, PHP_URL_PATH ), PATHINFO_EXTENSION ) ) : 'file' );
			$is_expired  = $exp_date && strtotime( $exp_date ) < current_time( 'timestamp' );
		?>
		<article class="ppm-download-card">
			<div class="ppm-download-card__icon ppm-download-card__icon--<?php echo esc_attr( $extension ); ?>">
				<i class="<?php echo 'pdf' === $extension ? 'fa-solid fa-file-pdf' : 'fa-regular fa-file-lines'; ?>"></i>
			</div>
			<div class="ppm-download-card__main">
				<div class="ppm-download-card__title-row">
					<h3><?php echo esc_html( get_the_title() ); ?></h3>
					<span class="ppm-badge ppm-badge--<?php echo $is_expired ? 'overdue' : 'active'; ?>">
						<?php echo $is_expired ? esc_html__( 'Expired', 'partner-portal-manager' ) : esc_html__( 'Available', 'partner-portal-manager' ); ?>
					</span>
				</div>
				<div class="ppm-download-card__meta">
					<span><i class="fa-solid fa-tag"></i> <?php echo esc_html( $category ?: __( 'General', 'partner-portal-manager' ) ); ?></span>
					<span><i class="fa-regular fa-calendar"></i> <?php echo ppm_format_date( $upload_date ?: get_the_date() ); ?></span>
					<span><i class="fa-regular fa-clock"></i> <?php echo $exp_date ? ppm_format_date( $exp_date ) : esc_html__( 'No expiration', 'partner-portal-manager' ); ?></span>
				</div>
			</div>
			<div class="ppm-download-card__actions">
				<a href="<?php echo esc_url( $dl_url ); ?>" class="ppm-btn ppm-btn--primary">
					<i class="fa-solid fa-download"></i> <?php esc_html_e( 'Download', 'partner-portal-manager' ); ?>
				</a>
			</div>
		</article>
		<?php endwhile; wp_reset_postdata(); ?>
	</div>
	<?php ppm_pagination( $query, 'documents' ); ?>
	<?php else : ?>
	<div class="ppm-empty-state">
		<i class="fa-solid fa-folder-open ppm-empty-state__icon"></i>
		<p><?php esc_html_e( 'No documents assigned to you yet.', 'partner-portal-manager' ); ?></p>
	</div>
	<?php endif; ?>
</div>
