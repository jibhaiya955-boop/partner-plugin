<?php
/**
 * LMS info and access request template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! current_user_can( 'request_lms_access' ) ) {
	echo PPM_Permissions::access_denied_html(); return;
}

$user        = wp_get_current_user();
$portal_url  = esc_url( get_option( 'ppm_lms_portal_url', '' ) );
$partner_name = $user->display_name;

// Handle standard HTTP POST form submission
$message = '';
$message_type = '';

if ( isset( $_POST['action'] ) && $_POST['action'] === 'ppm_submit_lms_request' ) {
	$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'ppm_submit_lms_request' ) ) {
		$message = __( 'Security check failed. Please try again.', 'partner-portal-manager' );
		$message_type = 'error';
	} else {
		$submitted_partner_name = sanitize_text_field( wp_unslash( $_POST['partner_name'] ?? '' ) );
		$company_name = sanitize_text_field( wp_unslash( $_POST['company_name'] ?? '' ) );
		$primary_email = sanitize_email( wp_unslash( $_POST['primary_email'] ?? '' ) );
		$notes = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );
		$customer_emails_raw = $_POST['customer_emails'] ?? array();
		$customer_emails = array();

		if ( is_array( $customer_emails_raw ) ) {
			foreach ( $customer_emails_raw as $email ) {
				$email = sanitize_email( wp_unslash( $email ) );
				if ( $email && is_email( $email ) ) {
					$customer_emails[] = $email;
				}
			}
		}

		$customer_emails = array_values( array_unique( $customer_emails ) );

		if ( empty( $submitted_partner_name ) || empty( $company_name ) || empty( $primary_email ) || ! is_email( $primary_email ) ) {
			$message = __( 'Partner name, company name, and a valid primary email are required.', 'partner-portal-manager' );
			$message_type = 'error';
		} else {
			$user_id = get_current_user_id();
			$request_id = wp_insert_post(
				array(
					'post_type'   => 'partner_lms_request',
					'post_status' => 'publish',
					'post_title'  => sprintf( '%s - %s', $company_name, current_time( 'Y-m-d H:i' ) ),
					'post_author' => $user_id,
				),
				true
			);

			if ( is_wp_error( $request_id ) ) {
				$message = $request_id->get_error_message();
				$message_type = 'error';
			} else {
				update_post_meta( $request_id, 'partner_owner_id', $user_id );
				update_post_meta( $request_id, 'ppm_partner_name', $submitted_partner_name );
				update_post_meta( $request_id, 'ppm_company_name', $company_name );
				update_post_meta( $request_id, 'ppm_primary_email', $primary_email );
				update_post_meta( $request_id, 'ppm_customer_emails', $customer_emails );
				update_post_meta( $request_id, 'ppm_notes', $notes );
				update_post_meta( $request_id, 'ppm_status', 'pending' );

				$admin_email = get_option( 'admin_email' );
				if ( $admin_email ) {
					wp_mail(
						$admin_email,
						__( 'New LMS Access Request', 'partner-portal-manager' ),
						sprintf(
							"Partner: %s\nCompany: %s\nPrimary Email: %s\nCustomer Emails: %s\n\nNotes:\n%s",
							$submitted_partner_name,
							$company_name,
							$primary_email,
							implode( ', ', $customer_emails ),
							$notes
						)
					);
				}

				// PRG Pattern: Redirect back to prevent duplicate submission on refresh
				$redirect_url = ppm_dashboard_url( 'lms', array(
					'ppm_msg'  => __( 'LMS access request submitted successfully.', 'partner-portal-manager' ),
					'ppm_type' => 'success',
				) );

				wp_safe_redirect( $redirect_url );
				exit;
			}
		}
	}
}

// Check for redirected status message
if ( isset( $_GET['ppm_msg'] ) ) {
	$message = sanitize_text_field( wp_unslash( $_GET['ppm_msg'] ) );
	$message_type = isset( $_GET['ppm_type'] ) ? sanitize_key( $_GET['ppm_type'] ) : 'success';
}

// Prepare form data if there was an error (repopulate form)
$form_partner_name = isset( $_POST['partner_name'] ) ? sanitize_text_field( wp_unslash( $_POST['partner_name'] ) ) : $partner_name;
$form_company_name = isset( $_POST['company_name'] ) ? sanitize_text_field( wp_unslash( $_POST['company_name'] ) ) : '';
$form_primary_email = isset( $_POST['primary_email'] ) ? sanitize_email( wp_unslash( $_POST['primary_email'] ) ) : $user->user_email;
$form_notes = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';
$form_customer_emails = array();

if ( isset( $_POST['customer_emails'] ) && is_array( $_POST['customer_emails'] ) ) {
	foreach ( $_POST['customer_emails'] as $email ) {
		$email = sanitize_email( wp_unslash( $email ) );
		if ( $email && is_email( $email ) ) {
			$form_customer_emails[] = $email;
		}
	}
}
?>
<div class="ppm-module ppm-lms">
	<div class="ppm-lms-grid">
		<section class="ppm-card ppm-lms-info">
			<div class="ppm-card__header">
				<h2><?php esc_html_e( 'LMS Training Portal Access', 'partner-portal-manager' ); ?></h2>
			</div>
			<div class="ppm-card__body">
				<div class="ppm-lms-info__icon"><i class="fa-solid fa-graduation-cap"></i></div>
				<h3><?php esc_html_e( 'LMS training portal access', 'partner-portal-manager' ); ?></h3>
				<p><?php esc_html_e( 'Request access for partner and customer training users. Approved accounts are managed in the external LMS project.', 'partner-portal-manager' ); ?></p>
				<a href="<?php echo $portal_url ? esc_url( $portal_url ) : 'https://optiproerp.moodlecloud.com/'; ?>" class="ppm-btn ppm-btn--primary" target="_blank" rel="noopener">
					<i class="fa-solid fa-arrow-up-right-from-square"></i>
					<?php esc_html_e( 'Open LMS Portal', 'partner-portal-manager' ); ?>
				</a>
			</div>
		</section>

		<section class="ppm-card">
			<div class="ppm-card__header">
				<h2><?php esc_html_e( 'LMS Access Request', 'partner-portal-manager' ); ?></h2>
			</div>
			<div class="ppm-card__body">
				<?php if ( ! empty( $message ) ) : ?>
					<div id="ppm-lms-form-message" class="ppm-notice ppm-notice--<?php echo esc_attr( $message_type ); ?>">
						<p><?php echo esc_html( $message ); ?></p>
					</div>
				<?php else : ?>
					<div id="ppm-lms-form-message" class="ppm-notice" style="display:none;"></div>
				<?php endif; ?>
				<form id="ppm-lms-request-form" method="POST" action="" class="ppm-form" novalidate>
					<?php wp_nonce_field( 'ppm_submit_lms_request', 'ppm_nonce' ); ?>
					<input type="hidden" name="action" value="ppm_submit_lms_request">

					<div class="ppm-form__grid">
						<div class="ppm-form__group ppm-form__group--required">
							<label for="ppm_lms_partner_name"><?php esc_html_e( 'Partner Name', 'partner-portal-manager' ); ?></label>
							<input type="text" id="ppm_lms_partner_name" name="partner_name" value="<?php echo esc_attr( $form_partner_name ); ?>" class="ppm-input" required>
						</div>
						<div class="ppm-form__group ppm-form__group--required">
							<label for="ppm_lms_company_name"><?php esc_html_e( 'Company Name', 'partner-portal-manager' ); ?></label>
							<input type="text" id="ppm_lms_company_name" name="company_name" value="<?php echo esc_attr( $form_company_name ); ?>" class="ppm-input" required>
						</div>
						<div class="ppm-form__group ppm-form__group--required ppm-form__group--full">
							<label for="ppm_lms_primary_email"><?php esc_html_e( 'Primary Email', 'partner-portal-manager' ); ?></label>
							<input type="email" id="ppm_lms_primary_email" name="primary_email" value="<?php echo esc_attr( $form_primary_email ); ?>" class="ppm-input" required>
						</div>
						<div class="ppm-form__group ppm-form__group--full">
							<label><?php esc_html_e( 'Customer Emails', 'partner-portal-manager' ); ?></label>
							<p class="description"><?php esc_html_e( 'Provide customer email addresses for training access (e.g. email01@example.com, email02@example.com).', 'partner-portal-manager' ); ?></p>
							<div id="ppm-lms-email-list" class="ppm-repeatable-list">
								<?php 
								if ( ! empty( $form_customer_emails ) ) {
									foreach ( $form_customer_emails as $email ) :
									?>
									<div class="ppm-repeatable-row">
										<input type="email" name="customer_emails[]" class="ppm-input" value="<?php echo esc_attr( $email ); ?>" placeholder="<?php esc_attr_e( 'email@example.com', 'partner-portal-manager' ); ?>">
										<button type="button" class="ppm-action-btn ppm-action-btn--delete ppm-lms-remove-email" aria-label="<?php esc_attr_e( 'Remove email', 'partner-portal-manager' ); ?>"><i class="fa-solid fa-xmark"></i></button>
									</div>
									<?php
									endforeach;
								} else {
								?>
								<div class="ppm-repeatable-row">
									<input type="email" name="customer_emails[]" class="ppm-input" placeholder="<?php esc_attr_e( 'email01@example.com', 'partner-portal-manager' ); ?>">
									<button type="button" class="ppm-action-btn ppm-action-btn--delete ppm-lms-remove-email" aria-label="<?php esc_attr_e( 'Remove email', 'partner-portal-manager' ); ?>"><i class="fa-solid fa-xmark"></i></button>
								</div>
								<?php
								}
								?>
							</div>
							<button type="button" class="ppm-btn ppm-btn--secondary ppm-lms-add-email"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Another Email', 'partner-portal-manager' ); ?></button>
						</div>
						<div class="ppm-form__group ppm-form__group--full">
							<label for="ppm_lms_notes"><?php esc_html_e( 'Notes', 'partner-portal-manager' ); ?></label>
							<textarea id="ppm_lms_notes" name="notes" rows="5" class="ppm-textarea"><?php echo esc_textarea( $form_notes ); ?></textarea>
						</div>
					</div>

					<div class="ppm-form__footer">
						<button type="submit" class="ppm-btn ppm-btn--primary"><i class="fa-solid fa-paper-plane"></i> <?php esc_html_e( 'Submit Request', 'partner-portal-manager' ); ?></button>
					</div>
				</form>
			</div>
		</section>
	</div>

	<section class="ppm-card" style="margin-top: 30px;">
		<div class="ppm-card__header">
			<h2><?php esc_html_e( 'Your LMS Access Requests', 'partner-portal-manager' ); ?></h2>
		</div>
		<div class="ppm-card__body">
			<?php
			$requests_query = ppm_get_partner_posts( 'partner_lms_request', array( 'posts_per_page' => -1 ) );
			if ( $requests_query->have_posts() ) :
			?>
			<div class="ppm-table-wrap">
				<table class="ppm-table">
					<thead>
						<tr>
							<th style="width: 80px;"><?php esc_html_e( 'Request ID', 'partner-portal-manager' ); ?></th>
							<th><?php esc_html_e( 'Company Name', 'partner-portal-manager' ); ?></th>
							<th><?php esc_html_e( 'Primary Email', 'partner-portal-manager' ); ?></th>
							<th><?php esc_html_e( 'Customer Emails', 'partner-portal-manager' ); ?></th>
							<th style="width: 130px;"><?php esc_html_e( 'Status', 'partner-portal-manager' ); ?></th>
							<th style="width: 140px;"><?php esc_html_e( 'Submitted Date', 'partner-portal-manager' ); ?></th>
							<th><?php esc_html_e( 'Notes', 'partner-portal-manager' ); ?></th>
							<th><?php esc_html_e( 'Admin Feedback / Notes', 'partner-portal-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php 
						while ( $requests_query->have_posts() ) : 
							$requests_query->the_post(); 
							$pid             = get_the_ID(); 
							$emails          = get_post_meta( $pid, 'ppm_customer_emails', true ) ?: array(); 
							$status          = get_post_meta( $pid, 'ppm_status', true ) ?: 'pending';
							$primary_email   = get_post_meta( $pid, 'ppm_primary_email', true );
							$company_name    = get_post_meta( $pid, 'ppm_company_name', true );
							$notes           = get_post_meta( $pid, 'ppm_notes', true );
							$admin_notes     = get_post_meta( $pid, 'ppm_admin_notes', true );
						?>
							<tr>
								<td data-label="<?php esc_attr_e( 'Request ID', 'partner-portal-manager' ); ?>"><strong>#<?php echo absint( $pid ); ?></strong></td>
								<td data-label="<?php esc_attr_e( 'Company Name', 'partner-portal-manager' ); ?>"><strong><?php echo esc_html( $company_name ); ?></strong></td>
								<td data-label="<?php esc_attr_e( 'Primary Email', 'partner-portal-manager' ); ?>"><a href="mailto:<?php echo esc_attr( $primary_email ); ?>"><?php echo esc_html( $primary_email ); ?></a></td>
								<td data-label="<?php esc_attr_e( 'Customer Emails', 'partner-portal-manager' ); ?>">
									<?php 
									if ( ! empty( $emails ) && is_array( $emails ) ) {
										echo esc_html( implode( ', ', $emails ) );
									} else {
										echo '<em>' . esc_html__( 'None', 'partner-portal-manager' ) . '</em>';
									}
									?>
								</td>
								<td data-label="<?php esc_attr_e( 'Status', 'partner-portal-manager' ); ?>"><?php echo ppm_status_badge( $status ); ?></td>
								<td data-label="<?php esc_attr_e( 'Submitted Date', 'partner-portal-manager' ); ?>"><?php echo esc_html( get_the_date( 'Y-m-d H:i' ) ); ?></td>
								<td data-label="<?php esc_attr_e( 'Notes', 'partner-portal-manager' ); ?>">
									<?php if ( $notes ) : ?>
										<span title="<?php echo esc_attr( $notes ); ?>"><?php echo esc_html( wp_trim_words( $notes, 8, '...' ) ); ?></span>
									<?php else : ?>
										<span class="ppm-text-muted">-</span>
									<?php endif; ?>
								</td>
								<td data-label="<?php esc_attr_e( 'Admin Feedback / Notes', 'partner-portal-manager' ); ?>">
									<?php if ( $admin_notes ) : ?>
										<span class="ppm-admin-notes-display" style="white-space: pre-wrap; font-weight: 500; color: var(--ppm-primary-dark);"><?php echo esc_html( $admin_notes ); ?></span>
									<?php else : ?>
										<span class="ppm-text-muted"><em><?php esc_html_e( 'No feedback yet', 'partner-portal-manager' ); ?></em></span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endwhile; wp_reset_postdata(); ?>
					</tbody>
				</table>
			</div>
			<?php else : ?>
				<div class="ppm-mini-empty">
					<p style="margin:0;"><?php esc_html_e( 'You have not submitted any LMS access requests yet.', 'partner-portal-manager' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>
</div>
