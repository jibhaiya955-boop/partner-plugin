<?php
/**
 * Admin LMS requests management template.
 *
 * Supports a complete list view and an interactive detailed edit view.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! current_user_can( 'manage_options' ) ) return;

$action     = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : 'list';
$request_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

$allowed_statuses = array(
	'pending'   => __( 'Pending', 'partner-portal-manager' ),
	'approved'  => __( 'Approved', 'partner-portal-manager' ),
	'rejected'  => __( 'Rejected', 'partner-portal-manager' ),
	'completed' => __( 'Completed', 'partner-portal-manager' ),
);

if ( 'edit' === $action && $request_id ) {
	$post = get_post( $request_id );
	if ( ! $post || 'partner_lms_request' !== $post->post_type ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'LMS request not found.', 'partner-portal-manager' ) . '</p></div>';
		return;
	}

	$partner_name    = get_post_meta( $request_id, 'ppm_partner_name', true );
	$company_name    = get_post_meta( $request_id, 'ppm_company_name', true );
	$primary_email   = get_post_meta( $request_id, 'ppm_primary_email', true );
	$customer_emails = get_post_meta( $request_id, 'ppm_customer_emails', true ) ?: array();
	$notes           = get_post_meta( $request_id, 'ppm_notes', true );
	$admin_notes     = get_post_meta( $request_id, 'ppm_admin_notes', true );
	$status          = get_post_meta( $request_id, 'ppm_status', true ) ?: 'pending';
	?>
	<div class="wrap ppm-admin-wrap">
		<h1><?php esc_html_e( 'Edit LMS Request', 'partner-portal-manager' ); ?></h1>
		
		<div id="ppm-admin-lms-message" class="notice notice-success is-dismissible" style="display:none;"><p></p></div>
		
		<div class="card" style="max-width: 800px; margin-top: 20px; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.1);">
			<form id="ppm-admin-lms-edit-form">
				<?php wp_nonce_field( 'ppm_admin_nonce', 'ppm_nonce' ); ?>
				<input type="hidden" name="action" value="ppm_save_lms_request">
				<input type="hidden" name="post_id" value="<?php echo absint( $request_id ); ?>">

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="ppm_partner_name"><?php esc_html_e( 'Partner Name', 'partner-portal-manager' ); ?></label></th>
							<td>
								<input type="text" name="partner_name" id="ppm_partner_name" value="<?php echo esc_attr( $partner_name ); ?>" class="regular-text" required>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ppm_company_name"><?php esc_html_e( 'Company Name', 'partner-portal-manager' ); ?></label></th>
							<td>
								<input type="text" name="company_name" id="ppm_company_name" value="<?php echo esc_attr( $company_name ); ?>" class="regular-text" required>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ppm_primary_email"><?php esc_html_e( 'Primary Email', 'partner-portal-manager' ); ?></label></th>
							<td>
								<input type="email" name="primary_email" id="ppm_primary_email" value="<?php echo esc_attr( $primary_email ); ?>" class="regular-text" required>
							</td>
						</tr>
						<tr>
							<th scope="row"><label><?php esc_html_e( 'Customer Emails', 'partner-portal-manager' ); ?></label></th>
							<td>
								<div id="ppm-admin-email-list" style="display:flex; flex-direction:column; gap:8px; margin-bottom:10px;">
									<?php 
									if ( ! empty( $customer_emails ) && is_array( $customer_emails ) ) :
										foreach ( $customer_emails as $email ) : 
									?>
										<div class="ppm-admin-email-row" style="display:flex; gap:8px; align-items:center;">
											<input type="email" name="customer_emails[]" value="<?php echo esc_attr( $email ); ?>" class="regular-text" placeholder="customer@example.com">
											<button type="button" class="button ppm-admin-remove-email-row" style="color:#ef4444;"><i class="fa-solid fa-xmark"></i></button>
										</div>
									<?php 
										endforeach;
									else :
									?>
										<div class="ppm-admin-email-row" style="display:flex; gap:8px; align-items:center;">
											<input type="email" name="customer_emails[]" value="" class="regular-text" placeholder="customer@example.com">
											<button type="button" class="button ppm-admin-remove-email-row" style="color:#ef4444;"><i class="fa-solid fa-xmark"></i></button>
										</div>
									<?php endif; ?>
								</div>
								<button type="button" class="button ppm-admin-add-email-row"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Another Email', 'partner-portal-manager' ); ?></button>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ppm_notes"><?php esc_html_e( 'Partner Notes', 'partner-portal-manager' ); ?></label></th>
							<td>
								<textarea name="notes" id="ppm_notes" rows="4" class="large-text" readonly style="background:#f1f5f9; cursor:not-allowed;"><?php echo esc_textarea( $notes ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Submitted by partner. Read-only.', 'partner-portal-manager' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ppm_status"><?php esc_html_e( 'Request Status', 'partner-portal-manager' ); ?></label></th>
							<td>
								<select name="status" id="ppm_status" class="postform">
									<?php foreach ( $allowed_statuses as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ppm_admin_notes"><?php esc_html_e( 'Admin Notes / Access Details', 'partner-portal-manager' ); ?></label></th>
							<td>
								<textarea name="admin_notes" id="ppm_admin_notes" rows="6" class="large-text"><?php echo esc_textarea( $admin_notes ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Add internal notes or enter specific credentials/instructions to share back with the partner on their portal.', 'partner-portal-manager' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>

				<p class="submit" style="display:flex; gap:10px; align-items:center; margin-top:20px;">
					<button type="submit" class="button button-primary"><i class="fa-solid fa-floppy-disk"></i> <?php esc_html_e( 'Save Changes', 'partner-portal-manager' ); ?></button>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=ppm-lms-requests' ) ); ?>" class="button button-secondary"><?php esc_html_e( 'Back to List', 'partner-portal-manager' ); ?></a>
					<button type="button" class="button ppm-js-admin-delete-lms" style="margin-left:auto; color:#ef4444; border-color:#fca5a5;" data-post-id="<?php echo absint( $request_id ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ppm_admin_nonce' ) ); ?>"><i class="fa-solid fa-trash"></i> <?php esc_html_e( 'Delete Request', 'partner-portal-manager' ); ?></button>
				</p>
			</form>
		</div>
	</div>
	<?php
} else {
	// List View
	$paged = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
	$query = new WP_Query(
		array(
			'post_type'      => 'partner_lms_request',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	?>
	<div class="wrap ppm-admin-wrap">
		<h1><?php esc_html_e( 'LMS Requests Management', 'partner-portal-manager' ); ?></h1>
		
		<?php if ( $query->have_posts() ) : ?>
			<table class="wp-list-table widefat fixed striped" style="margin-top:15px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,.05);">
				<thead>
					<tr>
						<th style="width: 80px;"><?php esc_html_e( 'Request ID', 'partner-portal-manager' ); ?></th>
						<th><?php esc_html_e( 'Partner Name', 'partner-portal-manager' ); ?></th>
						<th><?php esc_html_e( 'Company Name', 'partner-portal-manager' ); ?></th>
						<th><?php esc_html_e( 'Primary Email', 'partner-portal-manager' ); ?></th>
						<th><?php esc_html_e( 'Customer Emails', 'partner-portal-manager' ); ?></th>
						<th style="width: 130px;"><?php esc_html_e( 'Status', 'partner-portal-manager' ); ?></th>
						<th style="width: 140px;"><?php esc_html_e( 'Submitted Date', 'partner-portal-manager' ); ?></th>
						<th style="width: 250px; text-align: right;"><?php esc_html_e( 'Actions', 'partner-portal-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php 
					while ( $query->have_posts() ) : 
						$query->the_post(); 
						$pid    = get_the_ID(); 
						$emails = get_post_meta( $pid, 'ppm_customer_emails', true ) ?: array(); 
						$status = get_post_meta( $pid, 'ppm_status', true ) ?: 'pending';
						$nonce  = esc_attr( wp_create_nonce( 'ppm_admin_nonce' ) );
					?>
						<tr id="lms-request-row-<?php echo absint( $pid ); ?>">
							<td><strong>#<?php echo absint( $pid ); ?></strong></td>
							<td><?php echo esc_html( get_post_meta( $pid, 'ppm_partner_name', true ) ); ?></td>
							<td><strong><?php echo esc_html( get_post_meta( $pid, 'ppm_company_name', true ) ); ?></strong></td>
							<td><a href="mailto:<?php echo esc_attr( get_post_meta( $pid, 'ppm_primary_email', true ) ); ?>"><?php echo esc_html( get_post_meta( $pid, 'ppm_primary_email', true ) ); ?></a></td>
							<td>
								<?php 
								if ( ! empty( $emails ) && is_array( $emails ) ) {
									echo esc_html( implode( ', ', $emails ) );
								} else {
									echo '<em>' . esc_html__( 'None', 'partner-portal-manager' ) . '</em>';
								}
								?>
							</td>
							<td>
								<select class="ppm-js-lms-status" data-post-id="<?php echo absint( $pid ); ?>" data-nonce="<?php echo $nonce; ?>" style="font-size:12px; border-radius:4px; padding:3px 6px;">
									<?php foreach ( $allowed_statuses as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><?php echo esc_html( get_the_date( 'Y-m-d H:i' ) ); ?></td>
							<td style="text-align: right; display:flex; gap:6px; justify-content:flex-end; align-items:center;">
								<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=ppm-lms-requests&action=edit&id=' . $pid ) ); ?>">
									<i class="fa-solid fa-pen-to-square"></i> <?php esc_html_e( 'Edit', 'partner-portal-manager' ); ?>
								</a>
								
								<?php if ( 'approved' !== $status ) : ?>
									<button class="button button-small ppm-js-quick-status" data-post-id="<?php echo absint( $pid ); ?>" data-status="approved" data-nonce="<?php echo $nonce; ?>" style="background:#10b981; color:#fff; border-color:#059669;" title="<?php esc_attr_e( 'Approve Request', 'partner-portal-manager' ); ?>">
										<i class="fa-solid fa-check"></i>
									</button>
								<?php endif; ?>

								<?php if ( 'rejected' !== $status ) : ?>
									<button class="button button-small ppm-js-quick-status" data-post-id="<?php echo absint( $pid ); ?>" data-status="rejected" data-nonce="<?php echo $nonce; ?>" style="background:#ef4444; color:#fff; border-color:#dc2626;" title="<?php esc_attr_e( 'Reject Request', 'partner-portal-manager' ); ?>">
										<i class="fa-solid fa-ban"></i>
									</button>
								<?php endif; ?>

								<?php if ( 'completed' !== $status ) : ?>
									<button class="button button-small ppm-js-quick-status" data-post-id="<?php echo absint( $pid ); ?>" data-status="completed" data-nonce="<?php echo $nonce; ?>" style="background:#3b82f6; color:#fff; border-color:#2563eb;" title="<?php esc_attr_e( 'Mark Completed', 'partner-portal-manager' ); ?>">
										<i class="fa-solid fa-circle-check"></i>
									</button>
								<?php endif; ?>

								<button class="button button-small ppm-js-admin-delete-lms" style="color:#ef4444; border-color:#fca5a5;" data-post-id="<?php echo absint( $pid ); ?>" data-nonce="<?php echo $nonce; ?>" title="<?php esc_attr_e( 'Delete Request', 'partner-portal-manager' ); ?>">
									<i class="fa-solid fa-trash"></i>
								</button>
							</td>
						</tr>
					<?php endwhile; wp_reset_postdata(); ?>
				</tbody>
			</table>
			
			<div class="tablenav bottom">
				<div class="tablenav-pages">
					<?php
					echo paginate_links( array(
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => '',
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
						'total'     => $query->max_num_pages,
						'current'   => $paged,
					) );
					?>
				</div>
			</div>
		<?php else : ?>
			<div class="notice notice-info" style="margin-top:20px;">
				<p><?php esc_html_e( 'No LMS access requests found.', 'partner-portal-manager' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
