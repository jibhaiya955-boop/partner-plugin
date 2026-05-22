<?php
/**
 * Generic Admin Upload Form for Documents, Invoices, Reports.
 *
 * Variables passed: $file_type, $partners
 */
if ( ! defined( 'ABSPATH' ) ) exit;
$nonce = wp_create_nonce( 'ppm_admin_nonce' );
?>
<div class="ppm-admin-upload-box" style="background:#fff; padding:20px; border:1px solid #ccd0d4; margin-bottom:20px;">
	<h2><?php esc_html_e( 'Upload New File', 'partner-portal-manager' ); ?></h2>
	<form class="ppm-js-admin-upload-form" enctype="multipart/form-data">
		<input type="hidden" name="action" value="ppm_admin_upload_file">
		<input type="hidden" name="file_type" value="<?php echo esc_attr( $file_type ); ?>">
		<input type="hidden" name="ppm_nonce" value="<?php echo esc_attr( $nonce ); ?>">
		
		<table class="form-table">
			<tr>
				<th><label><?php esc_html_e( 'Title / Name', 'partner-portal-manager' ); ?></label></th>
				<td><input type="text" name="title" class="regular-text" required></td>
			</tr>
			<tr>
				<th><label><?php esc_html_e( 'File', 'partner-portal-manager' ); ?></label></th>
				<td><input type="file" name="file" required></td>
			</tr>

			<?php if ( 'partner_invoice' === $file_type ) : ?>
			<tr>
				<th><label><?php esc_html_e( 'Invoice Number', 'partner-portal-manager' ); ?></label></th>
				<td><input type="text" name="invoice_number" class="regular-text"></td>
			</tr>
			<tr>
				<th><label><?php esc_html_e( 'Amount', 'partner-portal-manager' ); ?></label></th>
				<td><input type="number" step="0.01" name="amount" class="regular-text"></td>
			</tr>
			<tr>
				<th><label><?php esc_html_e( 'Payment Status', 'partner-portal-manager' ); ?></label></th>
				<td>
					<select name="payment_status">
						<option value="pending"><?php esc_html_e( 'Pending', 'partner-portal-manager' ); ?></option>
						<option value="paid"><?php esc_html_e( 'Paid', 'partner-portal-manager' ); ?></option>
						<option value="overdue"><?php esc_html_e( 'Overdue', 'partner-portal-manager' ); ?></option>
						<option value="cancelled"><?php esc_html_e( 'Cancelled', 'partner-portal-manager' ); ?></option>
					</select>
				</td>
			</tr>
			<?php else : ?>
			<tr>
				<th><label><?php esc_html_e( 'Category', 'partner-portal-manager' ); ?></label></th>
				<td><input type="text" name="category" class="regular-text"></td>
			</tr>
			<tr>
				<th><label><?php esc_html_e( 'Expiration Date', 'partner-portal-manager' ); ?></label></th>
				<td><input type="date" name="expiration_date" class="regular-text"></td>
			</tr>
			<?php endif; ?>

			<tr>
				<th><label><?php esc_html_e( 'Assign To', 'partner-portal-manager' ); ?></label></th>
				<td>
					<select name="assign_type" id="assign_type_<?php echo esc_attr($file_type); ?>">
						<option value="partner"><?php esc_html_e( 'Specific Partner', 'partner-portal-manager' ); ?></option>
						<option value="multiple"><?php esc_html_e( 'Multiple Partners', 'partner-portal-manager' ); ?></option>
						<option value="tier"><?php esc_html_e( 'Partner Tier', 'partner-portal-manager' ); ?></option>
					</select>
					
					<div class="assign-field assign-partner" style="margin-top:10px;">
						<select name="partner_id">
							<option value=""><?php esc_html_e( '— Select Partner —', 'partner-portal-manager' ); ?></option>
							<?php foreach ( $partners as $p ) : ?>
								<option value="<?php echo absint( $p->ID ); ?>"><?php echo esc_html( $p->display_name ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					
					<div class="assign-field assign-multiple" style="margin-top:10px; display:none;">
						<select name="multiple_partners[]" multiple style="min-width: 200px; height: 100px;">
							<?php foreach ( $partners as $p ) : ?>
								<option value="<?php echo absint( $p->ID ); ?>"><?php echo esc_html( $p->display_name ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e('Hold Ctrl/Cmd to select multiple.', 'partner-portal-manager'); ?></p>
					</div>
					
					<div class="assign-field assign-tier" style="margin-top:10px; display:none;">
						<select name="partner_tier">
							<option value="gold"><?php esc_html_e( 'Gold Partner', 'partner-portal-manager' ); ?></option>
							<option value="referral"><?php esc_html_e( 'Referral Partner', 'partner-portal-manager' ); ?></option>
							<option value="silver"><?php esc_html_e( 'Silver Partner', 'partner-portal-manager' ); ?></option>
						</select>
					</div>
				</td>
			</tr>
			<tr>
				<th><label><?php esc_html_e( 'Notes / Description', 'partner-portal-manager' ); ?></label></th>
				<td><textarea name="notes" rows="3" class="large-text"></textarea></td>
			</tr>
		</table>
		<p class="submit">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Upload File', 'partner-portal-manager' ); ?></button>
			<span class="spinner" style="float:none;"></span>
		</p>
	</form>
</div>
<script>
jQuery(document).ready(function($){
	$('#assign_type_<?php echo esc_attr($file_type); ?>').on('change', function(){
		var form = $(this).closest('form');
		form.find('.assign-field').hide();
		form.find('.assign-' + $(this).val()).show();
	});

	$('.ppm-js-admin-upload-form').on('submit', function(e){
		e.preventDefault();
		var $form = $(this);
		var $btn = $form.find('button[type="submit"]');
		var $spinner = $form.find('.spinner');
		var formData = new FormData(this);
		
		$btn.prop('disabled', true);
		$spinner.addClass('is-active');
		
		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: formData,
			processData: false,
			contentType: false,
			success: function(res) {
				if(res.success) {
					alert(res.data.message);
					location.reload();
				} else {
					alert(res.data.message);
				}
			},
			complete: function() {
				$btn.prop('disabled', false);
				$spinner.removeClass('is-active');
			}
		});
	});
});
</script>
