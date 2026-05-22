<?php
/**
 * Document Upload Form template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Frontend uploads are admin-only now. Partners may only view/download assigned documents.
if ( ! current_user_can( 'manage_options' ) ) {
	echo '<div class="ppm-notice ppm-notice--info"><p>' . esc_html__( 'Document uploads are restricted to administrators. Please contact your administrator to upload or assign documents.', 'partner-portal-manager' ) . '</p></div>';
	return;
}

$allowed = get_option( 'ppm_allowed_file_types', 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png' );
$max_mb  = (int) get_option( 'ppm_max_upload_size', 5 );
?>
<div class="ppm-module ppm-document-form">
	<div class="ppm-card">
		<div class="ppm-card__header">
			<h2><?php esc_html_e( 'Upload Document', 'partner-portal-manager' ); ?></h2>
		</div>
		<div class="ppm-card__body">
			<div id="ppm-form-message" class="ppm-notice" style="display:none;"></div>

			<form id="ppm-document-form" class="ppm-form" enctype="multipart/form-data" novalidate>
				<?php wp_nonce_field( 'ppm_admin_nonce', 'ppm_nonce' ); ?>
				<input type="hidden" name="action" value="ppm_admin_upload_file">

				<div class="ppm-form__group ppm-form__group--required">
					<label for="ppm_document_title"><?php esc_html_e( 'Document Title', 'partner-portal-manager' ); ?></label>
					<input type="text" id="ppm_document_title" name="document_title" class="ppm-input" required placeholder="<?php esc_attr_e( 'Enter a descriptive title', 'partner-portal-manager' ); ?>">
				</div>

				<div class="ppm-form__group ppm-form__group--required">
					<label for="ppm_document_file"><?php esc_html_e( 'Choose File', 'partner-portal-manager' ); ?></label>
					<div class="ppm-upload-zone" id="ppm-upload-zone">
						<i class="fa-solid fa-cloud-arrow-up ppm-upload-zone__icon"></i>
						<p class="ppm-upload-zone__text"><?php esc_html_e( 'Drag & drop or click to browse', 'partner-portal-manager' ); ?></p>
						<p class="ppm-upload-zone__meta">
							<?php
							printf(
								/* translators: 1: allowed types, 2: max size */
								esc_html__( 'Allowed: %1$s &bull; Max size: %2$d MB', 'partner-portal-manager' ),
								esc_html( $allowed ),
								absint( $max_mb )
							);
							?>
						</p>
						<input type="file" id="ppm_document_file" name="file" class="ppm-upload-zone__input" required accept=".<?php echo esc_attr( str_replace( ',', ',.', $allowed ) ); ?>">
					</div>
					<div id="ppm-file-preview" class="ppm-file-preview" style="display:none;">
						<i class="fa-solid fa-file ppm-file-preview__icon"></i>
						<span class="ppm-file-preview__name"></span>
						<button type="button" class="ppm-file-preview__remove" id="ppm-file-remove"><i class="fa-solid fa-times"></i></button>
					</div>
				</div>

				<div class="ppm-form__footer">
					<button type="submit" class="ppm-btn ppm-btn--primary" id="ppm-upload-submit">
						<i class="fa-solid fa-cloud-arrow-up"></i> <?php esc_html_e( 'Upload Document', 'partner-portal-manager' ); ?>
					</button>
					<a href="<?php echo esc_url( ppm_dashboard_url( 'documents' ) ); ?>" class="ppm-btn ppm-btn--ghost"><?php esc_html_e( 'Cancel', 'partner-portal-manager' ); ?></a>
				</div>

				<div class="ppm-upload-progress" id="ppm-upload-progress" style="display:none;">
					<div class="ppm-upload-progress__bar" id="ppm-progress-bar"></div>
					<span class="ppm-upload-progress__label" id="ppm-progress-label">0%</span>
				</div>
			</form>
		</div>
	</div>
</div>
