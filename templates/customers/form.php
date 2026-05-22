<?php
/**
 * Customer Add/Edit Form template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! current_user_can( 'manage_own_customers' ) ) {
	echo PPM_Permissions::access_denied_html(); return;
}

// phpcs:disable WordPress.Security.NonceVerification
$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
$is_edit = $post_id > 0;

if ( $is_edit && ! ppm_user_can_access_post( $post_id ) ) {
	echo PPM_Permissions::access_denied_html(); return;
}

$f = $is_edit ? array(
	'company'        => get_the_title( $post_id ),
	'contact_person' => get_post_meta( $post_id, 'ppm_contact_person', true ),
	'email'          => get_post_meta( $post_id, 'ppm_email', true ),
	'phone'          => get_post_meta( $post_id, 'ppm_phone', true ),
	'address'        => get_post_meta( $post_id, 'ppm_address', true ),
	'industry'       => get_post_meta( $post_id, 'ppm_industry', true ),
	'account_status' => get_post_meta( $post_id, 'ppm_account_status', true ),
	'notes'          => get_post_meta( $post_id, 'ppm_notes', true ),
) : array(
	'company' => '', 'contact_person' => '', 'email' => '', 'phone' => '',
	'address' => '', 'industry' => '', 'account_status' => 'active', 'notes' => '',
);
// phpcs:enable
?>
<div class="ppm-module ppm-customer-form">
	<div class="ppm-card">
		<div class="ppm-card__header">
			<h2><?php echo $is_edit ? esc_html__( 'Edit Customer', 'partner-portal-manager' ) : esc_html__( 'Add New Customer', 'partner-portal-manager' ); ?></h2>
		</div>
		<div class="ppm-card__body">
			<div id="ppm-form-message" class="ppm-notice" style="display:none;"></div>
			<form id="ppm-customer-form" class="ppm-form" novalidate>
				<?php wp_nonce_field( 'ppm_save_customer', 'ppm_nonce' ); ?>
				<input type="hidden" name="action" value="ppm_save_customer">
				<input type="hidden" name="post_id" value="<?php echo absint( $post_id ); ?>">
				<div class="ppm-form__grid">
					<div class="ppm-form__group ppm-form__group--required">
						<label for="ppm_company"><?php esc_html_e( 'Company Name', 'partner-portal-manager' ); ?></label>
						<input type="text" id="ppm_company" name="company" value="<?php echo esc_attr( $f['company'] ); ?>" class="ppm-input" required>
					</div>
					<div class="ppm-form__group">
						<label for="ppm_contact_person"><?php esc_html_e( 'Contact Person', 'partner-portal-manager' ); ?></label>
						<input type="text" id="ppm_contact_person" name="contact_person" value="<?php echo esc_attr( $f['contact_person'] ); ?>" class="ppm-input">
					</div>
					<div class="ppm-form__group">
						<label for="ppm_email"><?php esc_html_e( 'Email', 'partner-portal-manager' ); ?></label>
						<input type="email" id="ppm_email" name="email" value="<?php echo esc_attr( $f['email'] ); ?>" class="ppm-input">
					</div>
					<div class="ppm-form__group">
						<label for="ppm_phone"><?php esc_html_e( 'Phone', 'partner-portal-manager' ); ?></label>
						<input type="tel" id="ppm_phone" name="phone" value="<?php echo esc_attr( $f['phone'] ); ?>" class="ppm-input">
					</div>
					<div class="ppm-form__group">
						<label for="ppm_industry"><?php esc_html_e( 'Industry', 'partner-portal-manager' ); ?></label>
						<input type="text" id="ppm_industry" name="industry" value="<?php echo esc_attr( $f['industry'] ); ?>" class="ppm-input">
					</div>
					<div class="ppm-form__group">
						<label for="ppm_account_status"><?php esc_html_e( 'Account Status', 'partner-portal-manager' ); ?></label>
						<select id="ppm_account_status" name="account_status" class="ppm-select">
							<option value="active" <?php selected( $f['account_status'], 'active' ); ?>><?php esc_html_e( 'Active', 'partner-portal-manager' ); ?></option>
							<option value="inactive" <?php selected( $f['account_status'], 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'partner-portal-manager' ); ?></option>
						</select>
					</div>
					<div class="ppm-form__group ppm-form__group--full">
						<label for="ppm_address"><?php esc_html_e( 'Address', 'partner-portal-manager' ); ?></label>
						<textarea id="ppm_address" name="address" rows="3" class="ppm-textarea"><?php echo esc_textarea( $f['address'] ); ?></textarea>
					</div>
					<div class="ppm-form__group ppm-form__group--full">
						<label for="ppm_notes"><?php esc_html_e( 'Notes', 'partner-portal-manager' ); ?></label>
						<textarea id="ppm_notes" name="notes" rows="4" class="ppm-textarea"><?php echo esc_textarea( $f['notes'] ); ?></textarea>
					</div>
				</div>
				<div class="ppm-form__footer">
					<button type="submit" class="ppm-btn ppm-btn--primary ppm-js-submit-customer">
						<i class="fa-solid fa-floppy-disk"></i>
						<?php echo $is_edit ? esc_html__( 'Update Customer', 'partner-portal-manager' ) : esc_html__( 'Add Customer', 'partner-portal-manager' ); ?>
					</button>
					<a href="<?php echo esc_url( ppm_dashboard_url( 'customers' ) ); ?>" class="ppm-btn ppm-btn--ghost"><?php esc_html_e( 'Cancel', 'partner-portal-manager' ); ?></a>
				</div>
			</form>
		</div>
	</div>
</div>
