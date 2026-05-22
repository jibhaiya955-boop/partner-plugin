<?php
/**
 * Lead Add/Edit Form template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! current_user_can( 'manage_own_leads' ) ) {
	echo PPM_Permissions::access_denied_html(); return;
}

// phpcs:disable WordPress.Security.NonceVerification
$post_id  = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
$is_edit  = $post_id > 0;

if ( $is_edit ) {
	if ( ! ppm_user_can_access_post( $post_id ) ) {
		echo PPM_Permissions::access_denied_html(); return;
	}
	$f = array(
		'company_name'        => get_the_title( $post_id ),
		'contact_name'        => get_post_meta( $post_id, 'ppm_contact_name', true ),
		'email'               => get_post_meta( $post_id, 'ppm_email', true ),
		'phone'               => get_post_meta( $post_id, 'ppm_phone', true ),
		'industry'            => get_post_meta( $post_id, 'ppm_industry', true ),
		'deal_size'           => get_post_meta( $post_id, 'ppm_deal_size', true ),
		'revenue_amount'      => get_post_meta( $post_id, 'ppm_revenue_amount', true ),
		'notes'               => get_post_meta( $post_id, 'ppm_notes', true ),
		'lead_status'         => get_post_meta( $post_id, 'ppm_lead_status', true ),
		'payment_status'      => get_post_meta( $post_id, 'ppm_payment_status', true ) ?: 'pending',
		'conversion_status'   => get_post_meta( $post_id, 'ppm_conversion_status', true ) ?: 'not_converted',
		'licenses'            => get_post_meta( $post_id, 'ppm_licenses', true ),
		'license_numbers'     => get_post_meta( $post_id, 'ppm_license_numbers', true ),
		'expected_close_date' => get_post_meta( $post_id, 'ppm_expected_close_date', true ),
	);
} else {
	$f = array(
		'company_name' => '', 'contact_name' => '', 'email' => '', 'phone' => '',
		'industry' => '', 'deal_size' => '', 'revenue_amount' => '', 'notes' => '', 'lead_status' => 'new', 'payment_status' => 'pending', 'conversion_status' => 'not_converted', 'expected_close_date' => '', 'licenses' => '', 'license_numbers' => ''
	);
}
// phpcs:enable

$statuses = array(
	'new'              => __( 'New', 'partner-portal-manager' ),
	'converted_to_po'  => __( 'Converted to PO', 'partner-portal-manager' ),
);

$payment_statuses = array(
	'pending'   => __( 'Pending', 'partner-portal-manager' ),
	'paid'      => __( 'Paid', 'partner-portal-manager' ),
	'overdue'   => __( 'Overdue', 'partner-portal-manager' ),
	'cancelled' => __( 'Cancelled', 'partner-portal-manager' ),
);
?>
<div class="ppm-module ppm-lead-form">
	<div class="ppm-card">
		<div class="ppm-card__header">
			<h2><?php echo $is_edit ? esc_html__( 'Edit Opportunity', 'partner-portal-manager' ) : esc_html__( 'Register New Opportunities', 'partner-portal-manager' ); ?></h2>
		</div>
		<div class="ppm-card__body">

			<div id="ppm-form-message" class="ppm-notice" style="display:none;"></div>

			<form id="ppm-lead-form" class="ppm-form" novalidate>
				<?php wp_nonce_field( 'ppm_save_lead', 'ppm_nonce' ); ?>
				<input type="hidden" name="action" value="ppm_save_lead">
				<input type="hidden" name="post_id" value="<?php echo absint( $post_id ); ?>">

				<div class="ppm-form__grid">
					<div class="ppm-form__group ppm-form__group--required">
						<label for="ppm_company_name"><?php esc_html_e( 'Company Name', 'partner-portal-manager' ); ?></label>
						<input type="text" id="ppm_company_name" name="company_name" value="<?php echo esc_attr( $f['company_name'] ); ?>" class="ppm-input" required>
					</div>

					<div class="ppm-form__group">
						<label for="ppm_contact_name"><?php esc_html_e( 'Contact Name', 'partner-portal-manager' ); ?></label>
						<input type="text" id="ppm_contact_name" name="contact_name" value="<?php echo esc_attr( $f['contact_name'] ); ?>" class="ppm-input">
					</div>

					<div class="ppm-form__group">
						<label for="ppm_email"><?php esc_html_e( 'Email Address', 'partner-portal-manager' ); ?></label>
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

					<!-- <div class="ppm-form__group">
						<label for="ppm_deal_size"><?php esc_html_e( 'Deal Size ($)', 'partner-portal-manager' ); ?></label>
						<input type="number" id="ppm_deal_size" name="deal_size" value="<?php echo esc_attr( $f['deal_size'] ); ?>" class="ppm-input" min="0" step="0.01">
					</div> -->
<?php if ( $is_edit ) : ?>
					<div class="ppm-form__group">
						<label for="ppm_lead_status"><?php esc_html_e( 'Opportunity Status', 'partner-portal-manager' ); ?></label>
						<select id="ppm_lead_status" name="lead_status" class="ppm-select">
							<?php foreach ( $statuses as $val => $label ) : ?>
							<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $f['lead_status'], $val ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ppm-form__group">
						<label for="ppm_payment_status"><?php esc_html_e( 'Payment Status', 'partner-portal-manager' ); ?></label>
						<select id="ppm_payment_status" name="payment_status" class="ppm-select">
							<?php foreach ( $payment_statuses as $val => $label ) : ?>
							<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $f['payment_status'], $val ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					
					<div class="ppm-form__group">
						<label><?php esc_html_e( 'Conversion Status', 'partner-portal-manager' ); ?></label>
						<div><?php echo ppm_status_badge( $f['conversion_status'] ); ?></div>
					</div>

					<?php if ( 'converted_to_po' === $f['lead_status'] ) :
						$pdf_url = PPM_PDF_Generator::get_opportunity_download_url( $post_id );
						if ( $pdf_url ) :
					?>
					<div class="ppm-form__group">
						<label><?php esc_html_e( 'Opportunity PDF', 'partner-portal-manager' ); ?></label>
						<a href="<?php echo esc_url( $pdf_url ); ?>" class="ppm-btn ppm-btn--secondary">
							<i class="fa-solid fa-file-pdf"></i> <?php esc_html_e( 'Download PDF', 'partner-portal-manager' ); ?>
						</a>
					</div>
					<?php endif; endif; ?>


					<?php endif; ?>

					<div class="ppm-form__group">
						<label for="ppm_expected_close_date"><?php esc_html_e( 'Expected Close Date', 'partner-portal-manager' ); ?></label>
						<input type="date" id="ppm_expected_close_date" name="expected_close_date" value="<?php echo esc_attr( $f['expected_close_date'] ); ?>" class="ppm-input">
					</div>

					<div class="ppm-form__group">
						<label for="ppm_revenue_amount"><?php esc_html_e( 'Revenue Amount ($)', 'partner-portal-manager' ); ?></label>
						<input type="number" id="ppm_revenue_amount" name="revenue_amount" value="<?php echo esc_attr( $f['revenue_amount'] ); ?>" class="ppm-input" min="0" step="0.01">
					</div>

					<div class="ppm-form__group ppm-form__group--full">
						<label><?php esc_html_e( 'Licenses', 'partner-portal-manager' ); ?></label>
						<p class="description"><?php esc_html_e( 'Select one or more license categories. Child licenses will load dynamically.', 'partner-portal-manager' ); ?></p>
						<div id="ppm-licenses-root">
							<?php
							// Load top-level parent licenses for selection (admin-managed CPT).
							$parents = get_posts( array( 'post_type' => 'partner_license', 'post_parent' => 0, 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
							$selected = is_array( $f['licenses'] ) ? array_map( 'absint', $f['licenses'] ) : ( $f['licenses'] ? array_map( 'absint', explode( ',', $f['licenses'] ) ) : array() );

							// Ensure top-level parents are checked when any descendant is selected.
							$selected_top_parents = array();
							foreach ( $selected as $sid ) {
								$cur = $sid;
								while ( $cur ) {
									$parent = wp_get_post_parent_id( $cur );
									if ( ! $parent || $parent === 0 ) {
										$selected_top_parents[] = $cur;
										break;
									}
									$cur = $parent;
								}
							}
							$selected_top_parents = array_unique( array_filter( $selected_top_parents ) );
							foreach ( $parents as $p ) :
								$pid = $p->ID;
								$checked = in_array( $pid, $selected_top_parents, true );
								?>
								<div class="ppm-license-parent">
									<label>
										<input type="checkbox" class="ppm-license-parent-checkbox" data-parent-id="<?php echo esc_attr( $pid ); ?>" name="licenses[]" value="<?php echo esc_attr( $pid ); ?>" <?php checked( $checked ); ?>> <?php echo esc_html( get_the_title( $pid ) ); ?>
									</label>
									<div class="ppm-license-children" data-parent-id="<?php echo esc_attr( $pid ); ?>"></div>
								</div>
							<?php endforeach; ?>
						</div>
						<div id="ppm-selected-license-numbers" style="margin-top:12px;">
							<?php
							// Render existing license number inputs if present (array expected keyed by license ID)
							$ln = $f['license_numbers'];
							if ( is_array( $ln ) ) {
								foreach ( $ln as $lid => $num ) {
									?><div class="ppm-license-number-row" data-license-id="<?php echo esc_attr( $lid ); ?>">
										<label><?php echo esc_html( get_the_title( $lid ) ?: $lid ); ?>: <input type="text" name="license_numbers[<?php echo esc_attr( $lid ); ?>]" value="<?php echo esc_attr( $num ); ?>" class="ppm-input"></label>
									</div><?php
								}
							}
							?>
						</div>
						<?php $load_nonce = wp_create_nonce( 'ppm_load_child_licenses' ); ?>
						<script>
						jQuery(function($){
							var ajaxurl = ppmFrontend.ajaxurl;
							var selectedLicenses = <?php echo wp_json_encode( array_values( $selected ) ); ?>;
							var licenseNumbers = <?php echo wp_json_encode( is_array( $f['license_numbers'] ) ? $f['license_numbers'] : array() ); ?>;

							function ensureLicenseNumberRow( id, label, value ) {
								if ( ! $('#ppm-selected-license-numbers').find('.ppm-license-number-row[data-license-id="'+id+'"]').length ) {
									var v = value ? value : '';
									$('#ppm-selected-license-numbers').append('<div class="ppm-license-number-row" data-license-id="'+id+'"><label>'+ label +': <input type="text" name="license_numbers['+id+']" value="'+v+'" class="ppm-input"></label></div>');
								}
							}

							$(document).on('change', '.ppm-license-parent-checkbox', function(){
								var $cb = $(this);
								var parent = $cb.data('parent-id');
								var $children = $('.ppm-license-children[data-parent-id="' + parent + '"]');
								if ( $cb.is(':checked') ) {
									// Load children via AJAX if not loaded yet
									if ( !$children.data('loaded') ) {
										$.post( ajaxurl, { action: 'ppm_load_child_licenses', parent_id: parent, ppm_nonce: '<?php echo esc_js( $load_nonce ); ?>' }, function(res){
											if ( res.success && res.data.children ) {
												var html = '';
												$.each(res.data.children, function(i, c){
													var checked = selectedLicenses.indexOf( parseInt(c.id,10) ) !== -1 ? ' checked' : '';
													html += '<div class="ppm-license-child">';
													html += '<label><input type="checkbox" class="ppm-license-child-checkbox" name="licenses[]" value="'+c.id+'"'+checked+'> '+c.title+'</label>';
													html += '</div>';
													if ( checked ) {
														ensureLicenseNumberRow(c.id, c.title, licenseNumbers[c.id] || '');
													}
												});
												$children.html(html).data('loaded', true);
											}
										});
									}
									// Add license number input for the parent if needed
									ensureLicenseNumberRow(parent, $cb.closest('label').text(), licenseNumbers[parent] || '');
								} else {
									// Remove any license-number input and child selections when unchecked
									$('#ppm-selected-license-numbers').find('.ppm-license-number-row[data-license-id="'+parent+'"]').remove();
									$children.find('input[type="checkbox"]').each(function(){ $(this).prop('checked', false).trigger('change'); });
								}
							});

							// When a child checkbox is checked, add its license number input; when unchecked remove it.
							$(document).on('change', '.ppm-license-children input[type="checkbox"], .ppm-license-child-checkbox', function(){
								var $c = $(this);
								var lid = $c.val();
								var label = $c.closest('label').text();
								if ( $c.is(':checked') ) {
									ensureLicenseNumberRow(lid, label, licenseNumbers[lid] || '');
								} else {
									$('#ppm-selected-license-numbers').find('.ppm-license-number-row[data-license-id="'+lid+'"]').remove();
								}
							});

							// On page load, trigger change for any top-level parents that should be preloaded (checked)
							$('.ppm-license-parent-checkbox:checked').each(function(){
								$(this).trigger('change');
							});
						});
						</script>
					</div>

					<div class="ppm-form__group ppm-form__group--full">
						<label for="ppm_notes"><?php esc_html_e( 'Notes', 'partner-portal-manager' ); ?></label>
						<textarea id="ppm_notes" name="notes" rows="5" class="ppm-textarea"><?php echo esc_textarea( $f['notes'] ); ?></textarea>
					</div>
				</div>

				<div class="ppm-form__footer">
					<button type="submit" class="ppm-btn ppm-btn--primary ppm-js-submit-lead">
						<!-- <i class="fa-solid fa-floppy-disk"></i> -->
						<?php echo $is_edit ? esc_html__( 'Update', 'partner-portal-manager' ) : esc_html__( 'Submit', 'partner-portal-manager' ); ?>
					</button>
					<a href="<?php echo esc_url( ppm_dashboard_url( 'leads' ) ); ?>" class="ppm-btn ppm-btn--ghost">
						<?php esc_html_e( 'Cancel', 'partner-portal-manager' ); ?>
					</a>
				</div>
			</form>

		</div>
	</div>
</div>
