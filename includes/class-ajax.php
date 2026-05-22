<?php
/**
 * Secure AJAX handler registration and processing.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Ajax
 */
class PPM_Ajax {

	/**
	 * Register all AJAX action hooks via the loader.
	 *
	 * @param PPM_Loader $loader The plugin loader instance.
	 */
	public function register_handlers( $loader ) {
		$actions = array(
			// Lead actions.
			'ppm_save_lead'      => 'handle_save_lead',
			'ppm_delete_lead'    => 'handle_delete_lead',
			// Document actions.
			'ppm_delete_document'=> 'handle_delete_document',
			'ppm_download_document'=> 'handle_download_document',
			// LMS actions.
			'ppm_submit_lms_request' => 'handle_submit_lms_request',
			// Admin uploads
			'ppm_admin_upload_file' => 'handle_admin_upload_file',
			// Invoice actions.
			'ppm_save_invoice'   => 'handle_save_invoice',
			// License loader for dynamic child loading
			'ppm_load_child_licenses' => 'handle_load_child_licenses',
			'ppm_export_report' => 'handle_export_report',
			// Admin export.
			'ppm_export_csv'     => 'handle_export_csv',
			// Admin assign.
			'ppm_admin_assign'   => 'handle_admin_assign',
			'ppm_update_lms_status' => 'handle_update_lms_status',
			'ppm_delete_lms_request' => 'handle_delete_lms_request',
			'ppm_save_lms_request'   => 'handle_save_lms_request',
		);

		foreach ( $actions as $action => $method ) {
			$loader->add_action( 'wp_ajax_' . $action, $this, $method );
		}
	}

	// -----------------------------------------------------------------------
	// Lead Handlers
	// -----------------------------------------------------------------------

	/** Handle save (create/update) lead. */
	public function handle_save_lead() {
		PPM_Permissions::verify_request( 'ppm_save_lead', 'ppm_nonce', 'manage_own_leads' );

		$post_id  = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$is_edit  = $post_id > 0;

		// If editing, verify ownership.
		if ( $is_edit && ! ppm_user_can_access_post( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}

		// Sanitize fields.
		$first_name      = sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) );
		$last_name       = sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) );
		$title           = sanitize_text_field( wp_unslash( $_POST['company_name'] ?? '' ) );
		$email           = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$phone           = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$industry        = sanitize_text_field( wp_unslash( $_POST['industry'] ?? '' ) );
		$annual_revenue  = floatval( wp_unslash( $_POST['annual_revenue'] ?? 0 ) );
		$missing_lead_type = sanitize_text_field( wp_unslash( $_POST['missing_lead_type'] ?? '' ) );
		$lead_source     = sanitize_text_field( wp_unslash( $_POST['lead_source'] ?? '' ) );
		$business_unit   = sanitize_text_field( wp_unslash( $_POST['business_unit'] ?? '' ) );
		$countries       = sanitize_text_field( wp_unslash( $_POST['countries'] ?? '' ) );
		$currency        = sanitize_text_field( wp_unslash( $_POST['currency'] ?? '' ) );
		$payment_status  = ppm_sanitize_status( $_POST['payment_status'] ?? 'pending', array( 'pending', 'paid', 'overdue', 'cancelled' ), 'pending' );
		$notes           = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );
		$allowed_statuses = array( 'new', 'converted_to_po' );
		$status          = ppm_sanitize_status( $_POST['lead_status'] ?? 'new', $allowed_statuses, 'new' );
		$close_date      = sanitize_text_field( wp_unslash( $_POST['expected_close_date'] ?? '' ) );

		$licenses_raw = $_POST['licenses'] ?? '';
		$licenses = array();
		if ( is_array( $licenses_raw ) ) {
			foreach ( $licenses_raw as $lid ) {
				$lid = absint( $lid );
				if ( $lid ) {
					$licenses[] = $lid;
				}
			}
		} elseif ( is_string( $licenses_raw ) && $licenses_raw !== '' ) {
			$parts = explode( ',', sanitize_text_field( wp_unslash( $licenses_raw ) ) );
			foreach ( $parts as $p ) {
				$lid = absint( $p );
				if ( $lid ) {
					$licenses[] = $lid;
				}
			}
		}

		$license_numbers_raw = $_POST['license_numbers'] ?? '';
		$license_numbers = array();
		if ( is_array( $license_numbers_raw ) ) {
			foreach ( $license_numbers_raw as $key => $val ) {
				$key = absint( $key );
				if ( $key ) {
					$license_numbers[ $key ] = sanitize_text_field( wp_unslash( $val ) );
				}
			}
		} elseif ( is_string( $license_numbers_raw ) && $license_numbers_raw !== '' ) {
			$parts = array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $license_numbers_raw ) ) ) );
			foreach ( $parts as $i => $p ) {
				$lid = isset( $licenses[ $i ] ) ? $licenses[ $i ] : 0;
				if ( $lid ) {
					$license_numbers[ $lid ] = sanitize_text_field( $p );
				}
			}
		}

		if ( empty( $title ) ) {
			wp_send_json_error( array( 'message' => __( 'Company name is required.', 'partner-portal-manager' ) ) );
		}

		if ( ppm_customer_duplicate_exists_for_other_partner( $title, $email, $post_id ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'This customer is already assigned to another partner. Please contact administrator.', 'partner-portal-manager' ),
				),
				409
			);
		}

		// Insert or update.
		$data = array(
			'post_title'  => $title,
			'post_type'   => 'partner_lead',
			'post_status' => 'publish',
		);
		if ( $is_edit ) {
			$data['ID'] = $post_id;
			$result     = wp_update_post( $data, true );
		} else {
			$result = wp_insert_post( $data, true );
		}

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$saved_id = $result;

		// Save meta fields.
		$meta = array(
			'partner_owner_id'        => $is_edit ? (int) get_post_meta( $saved_id, 'partner_owner_id', true ) : get_current_user_id(),
			'ppm_first_name'          => $first_name,
			'ppm_last_name'           => $last_name,
			'ppm_contact_name'        => trim( $first_name . ' ' . $last_name ),
			'ppm_email'               => $email,
			'ppm_phone'               => $phone,
			'ppm_industry'            => $industry,
			'ppm_revenue_amount'      => $annual_revenue,
			'ppm_missing_lead_type'   => $missing_lead_type,
			'ppm_lead_source'         => $lead_source,
			'ppm_business_unit'       => $business_unit,
			'ppm_countries'           => $countries,
			'ppm_currency'            => $currency,
			'ppm_notes'               => $notes,
			'ppm_lead_status'         => $status,
			'ppm_payment_status'      => $payment_status,
			'ppm_expected_close_date' => $close_date,
			'ppm_licenses'            => $licenses,
			'ppm_license_numbers'     => $license_numbers,
		);

		foreach ( $meta as $key => $value ) {
			if ( 'ppm_licenses' === $key ) {
				update_post_meta( $saved_id, $key, $licenses );
				continue;
			}
			if ( 'ppm_license_numbers' === $key ) {
				update_post_meta( $saved_id, $key, $license_numbers );
				continue;
			}
			update_post_meta( $saved_id, $key, $value );
		}

        // Zoho sync is handled on save_post_partner_lead via save_lead_meta(), to avoid duplicate syncs.
	public function handle_delete_lead() {
		PPM_Permissions::verify_request( 'ppm_delete_lead', 'ppm_nonce', 'manage_own_leads' );

		$post_id = absint( $_POST['post_id'] ?? 0 );
		if ( ! $post_id || ! ppm_user_can_access_post( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}

		$deleted = wp_delete_post( $post_id, true );
		if ( ! $deleted ) {
			wp_send_json_error( array( 'message' => __( 'Could not delete opportunity.', 'partner-portal-manager' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Opportunity deleted.', 'partner-portal-manager' ) ) );
	}

	// -----------------------------------------------------------------------
	// Customer Handlers
	// -----------------------------------------------------------------------

	/** Handle save customer. */
	public function handle_save_customer() {
		PPM_Permissions::verify_request( 'ppm_save_customer', 'ppm_nonce', 'manage_own_customers' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$is_edit = $post_id > 0;

		if ( $is_edit && ! ppm_user_can_access_post( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}

		$title        = sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) );
		$contact      = sanitize_text_field( wp_unslash( $_POST['contact_person'] ?? '' ) );
		$email        = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$phone        = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$address      = sanitize_textarea_field( wp_unslash( $_POST['address'] ?? '' ) );
		$industry     = sanitize_text_field( wp_unslash( $_POST['industry'] ?? '' ) );
		$status       = ppm_sanitize_status( $_POST['account_status'] ?? 'active', array( 'active', 'inactive' ), 'active' );
		$notes        = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );

		if ( empty( $title ) ) {
			wp_send_json_error( array( 'message' => __( 'Company name is required.', 'partner-portal-manager' ) ) );
		}

		$data = array( 'post_title' => $title, 'post_type' => 'partner_customer', 'post_status' => 'publish' );
		if ( $is_edit ) { $data['ID'] = $post_id; $result = wp_update_post( $data, true ); }
		else { $result = wp_insert_post( $data, true ); }

		if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ) ); }

		$saved_id = $result;
		$meta = array(
			'partner_owner_id'    => $is_edit ? (int) get_post_meta( $saved_id, 'partner_owner_id', true ) : get_current_user_id(),
			'ppm_contact_person'  => $contact,
			'ppm_email'           => $email,
			'ppm_phone'           => $phone,
			'ppm_address'         => $address,
			'ppm_industry'        => $industry,
			'ppm_account_status'  => $status,
			'ppm_notes'           => $notes,
		);
		foreach ( $meta as $key => $value ) { update_post_meta( $saved_id, $key, $value ); }

		wp_send_json_success( array( 'message' => __( 'Customer saved.', 'partner-portal-manager' ), 'post_id' => $saved_id ) );
	}

	/** Handle delete customer. */
	public function handle_delete_customer() {
		PPM_Permissions::verify_request( 'ppm_delete_customer', 'ppm_nonce', 'manage_own_customers' );
		$post_id = absint( $_POST['post_id'] ?? 0 );
		if ( ! $post_id || ! ppm_user_can_access_post( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}
		wp_delete_post( $post_id, true );
		wp_send_json_success( array( 'message' => __( 'Customer deleted.', 'partner-portal-manager' ) ) );
	}

	// -----------------------------------------------------------------------
	// Document Handlers
	// -----------------------------------------------------------------------

	/** Handle admin file upload (Documents, Invoices, Reports). */
	public function handle_admin_upload_file() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}

		$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ppm_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
		}

		$type = sanitize_key( $_POST['file_type'] ?? 'partner_document' );
		$allowed_types = array( 'partner_document', 'partner_invoice', 'partner_report' );
		if ( ! in_array( $type, $allowed_types, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid file type.', 'partner-portal-manager' ) ) );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$title = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
		
		$upload_data = null;
		if ( ! empty( $_FILES['file']['name'] ) ) {
			$validated = PPM_Security::validate_upload( $_FILES['file'] );
			if ( is_wp_error( $validated ) ) {
				wp_send_json_error( array( 'message' => $validated->get_error_message() ) );
			}
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';

			$upload = wp_handle_upload( $_FILES['file'], array( 'test_form' => false, 'mimes' => array( $validated['ext'] => $validated['mime_type'] ) ) );
			if ( isset( $upload['error'] ) ) {
				wp_send_json_error( array( 'message' => $upload['error'] ) );
			}
			$upload_data = $upload;
			if ( empty( $title ) ) {
				$title = $validated['name'];
			}
		}

		if ( empty( $title ) && ! $post_id ) {
			wp_send_json_error( array( 'message' => __( 'Title is required.', 'partner-portal-manager' ) ) );
		}
        
		$post_data = array( 'post_title' => $title, 'post_type' => $type, 'post_status' => 'publish' );
		if ( $post_id ) {
			$post_data['ID'] = $post_id;
			$saved_id = wp_update_post( $post_data, true );
		} else {
			if ( ! $upload_data ) { wp_send_json_error( array( 'message' => __( 'File is required for new entries.', 'partner-portal-manager' ) ) ); }
			$saved_id = wp_insert_post( $post_data, true );
		}

		if ( is_wp_error( $saved_id ) ) { wp_send_json_error( array( 'message' => $saved_id->get_error_message() ) ); }

		if ( $upload_data ) {
			$old_file = get_post_meta( $saved_id, 'ppm_file_path', true );
			if ( $old_file && file_exists( $old_file ) ) { wp_delete_file( $old_file ); }
			update_post_meta( $saved_id, 'ppm_file_url', esc_url_raw( $upload_data['url'] ) );
			update_post_meta( $saved_id, 'ppm_file_path', $upload_data['file'] );
			update_post_meta( $saved_id, 'ppm_file_type', sanitize_text_field( $validated['mime_type'] ) );
			update_post_meta( $saved_id, 'ppm_file_size', $validated['size'] );
		}

		$assign_type = sanitize_key( $_POST['assign_type'] ?? 'partner' ); // partner, multiple, tier
		update_post_meta( $saved_id, 'ppm_assign_type', $assign_type );
		
		if ( $assign_type === 'partner' ) {
			update_post_meta( $saved_id, 'partner_owner_id', absint( $_POST['partner_id'] ?? 0 ) );
			delete_post_meta( $saved_id, 'ppm_assigned_partner' );
			update_post_meta( $saved_id, 'ppm_assigned_tier', '' );
		} elseif ( $assign_type === 'multiple' ) {
			update_post_meta( $saved_id, 'partner_owner_id', 0 );
			update_post_meta( $saved_id, 'ppm_assigned_tier', '' );
			delete_post_meta( $saved_id, 'ppm_assigned_partner' );
			$raw_partners = $_POST['multiple_partners'] ?? array();
			if ( is_string( $raw_partners ) ) { $raw_partners = explode( ',', $raw_partners ); }
			foreach ( $raw_partners as $p ) {
				if ( absint( $p ) > 0 ) add_post_meta( $saved_id, 'ppm_assigned_partner', absint( $p ) );
			}
		} elseif ( $assign_type === 'tier' ) {
			update_post_meta( $saved_id, 'ppm_assigned_tier', sanitize_text_field( $_POST['partner_tier'] ?? '' ) );
			update_post_meta( $saved_id, 'partner_owner_id', 0 );
			delete_post_meta( $saved_id, 'ppm_assigned_partner' );
		}
		
		update_post_meta( $saved_id, 'ppm_notes', sanitize_textarea_field( $_POST['notes'] ?? '' ) );
		
		if ( $type === 'partner_invoice' ) {
			update_post_meta( $saved_id, 'ppm_invoice_number', sanitize_text_field( $_POST['invoice_number'] ?? '' ) );
			update_post_meta( $saved_id, 'ppm_amount', floatval( $_POST['amount'] ?? 0 ) );
			update_post_meta( $saved_id, 'ppm_due_date', sanitize_text_field( $_POST['due_date'] ?? '' ) );
			update_post_meta( $saved_id, 'ppm_payment_status', sanitize_key( $_POST['payment_status'] ?? 'pending' ) );
		} else {
			update_post_meta( $saved_id, 'ppm_category', sanitize_text_field( $_POST['category'] ?? '' ) );
			update_post_meta( $saved_id, 'ppm_upload_date', sanitize_text_field( $_POST['upload_date'] ?? current_time( 'Y-m-d' ) ) );
			update_post_meta( $saved_id, 'ppm_expiration_date', sanitize_text_field( $_POST['expiration_date'] ?? '' ) );
		}

		wp_send_json_success( array( 'message' => __( 'Saved successfully.', 'partner-portal-manager' ) ) );
	}

	/** Handle document delete. */
	public function handle_delete_document() {
		// Only admins may delete documents.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}

		$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ppm_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
		}

		$post_id = absint( $_POST['post_id'] ?? 0 );
		if ( ! $post_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid document ID.', 'partner-portal-manager' ) ) );
		}

		// Delete physical file.
		$file_path = get_post_meta( $post_id, 'ppm_file_path', true );
		if ( $file_path && file_exists( $file_path ) ) {
			wp_delete_file( $file_path );
		}
		wp_delete_post( $post_id, true );
		wp_send_json_success( array( 'message' => __( 'Document deleted.', 'partner-portal-manager' ) ) );
	}

	/** Handle secure document download. */
	public function handle_download_document() {
		// Support token-based temporary downloads or legacy nonce.
		$token   = isset( $_REQUEST['ppm_dl_token'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['ppm_dl_token'] ) ) : '';
		$post_id = absint( $_REQUEST['post_id'] ?? 0 );

		$token_valid = false;
		if ( $token ) {
			$payload = get_transient( 'ppm_dl_' . $token );
			if ( $payload && isset( $payload['post_id'] ) && absint( $payload['post_id'] ) === $post_id ) {
				if ( ! empty( $payload['user_id'] ) && get_current_user_id() === (int) $payload['user_id'] ) {
					$token_valid = true;
				}
				if ( current_user_can( 'manage_options' ) ) {
					$token_valid = true;
				}
			}
		}

		if ( ! $token_valid ) {
			$nonce = isset( $_REQUEST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['ppm_nonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'ppm_download_' . $post_id ) ) {
				wp_die( esc_html__( 'Security check failed.', 'partner-portal-manager' ) );
			}
			if ( ! is_user_logged_in() || ! ppm_user_can_access_post( $post_id ) ) {
				wp_die( esc_html__( 'Access denied.', 'partner-portal-manager' ) );
			}
		}

		$file_path = get_post_meta( $post_id, 'ppm_file_path', true );
		if ( ! $file_path || ! file_exists( $file_path ) ) {
			wp_die( esc_html__( 'File not found.', 'partner-portal-manager' ) );
		}

		$mime = get_post_meta( $post_id, 'ppm_file_type', true );
		$name = basename( $file_path );

		// Stream file with range support
		while ( ob_get_level() ) { ob_end_clean(); }
		$filesize = filesize( $file_path );
		$start = 0;
		$length = $filesize;
		header( 'Content-Description: File Transfer' );
		header( 'Content-Type: ' . sanitize_mime_type( $mime ) );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $name ) . '"' );
		header( 'Accept-Ranges: bytes' );

		if ( isset( $_SERVER['HTTP_RANGE'] ) ) {
			if ( preg_match( '/bytes=(\d+)-(\d*)/', $_SERVER['HTTP_RANGE'], $matches ) ) {
				$start = intval( $matches[1] );
				$end   = $matches[2] !== '' ? intval( $matches[2] ) : $filesize - 1;
				if ( $end > $filesize - 1 ) $end = $filesize - 1;
				$length = $end - $start + 1;
				header( 'HTTP/1.1 206 Partial Content' );
				header( 'Content-Range: bytes ' . $start . '-' . $end . '/' . $filesize );
				header( 'Content-Length: ' . $length );
			} else {
				header( 'HTTP/1.1 416 Requested Range Not Satisfiable' );
				exit;
			}
		} else {
			header( 'Content-Length: ' . $filesize );
		}

		$fp = fopen( $file_path, 'rb' );
		if ( ! $fp ) { wp_die( esc_html__( 'Could not open file.', 'partner-portal-manager' ) ); }
		fseek( $fp, $start );
		$buffer_size = 8192;
		$bytes_sent = 0;
		while ( $bytes_sent < $length && ! feof( $fp ) ) {
			$read = min( $buffer_size, $length - $bytes_sent );
			$data = fread( $fp, $read );
			echo $data;
			flush();
			$bytes_sent += strlen( $data );
		}
		fclose( $fp );
		exit;
	}

	/** Handle AJAX request to load child licenses for a parent license. */
	public function handle_load_child_licenses() {
		PPM_Permissions::verify_request( 'ppm_load_child_licenses', 'ppm_nonce', 'manage_own_leads' );

		$parent_id = absint( $_POST['parent_id'] ?? 0 );
		$children = PPM_License_Manager::get_child_licenses( $parent_id );
		wp_send_json_success( array( 'children' => $children ) );
	}

	/**
	 * Handle LMS access request submission.
	 */
	public function handle_submit_lms_request() {
		PPM_Permissions::verify_request( 'ppm_submit_lms_request', 'ppm_nonce', 'request_lms_access' );

		$partner_name = sanitize_text_field( wp_unslash( $_POST['partner_name'] ?? '' ) );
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

		if ( empty( $partner_name ) || empty( $company_name ) || empty( $primary_email ) || ! is_email( $primary_email ) ) {
			wp_send_json_error( array( 'message' => __( 'Partner name, company name, and a valid primary email are required.', 'partner-portal-manager' ) ) );
		}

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
			wp_send_json_error( array( 'message' => $request_id->get_error_message() ) );
		}

		update_post_meta( $request_id, 'partner_owner_id', $user_id );
		update_post_meta( $request_id, 'ppm_partner_name', $partner_name );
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
					$partner_name,
					$company_name,
					$primary_email,
					implode( ', ', $customer_emails ),
					$notes
				)
			);
		}

		wp_send_json_success(
			array(
				'message'    => __( 'LMS access request submitted successfully.', 'partner-portal-manager' ),
				'request_id' => $request_id,
			)
		);
	}

	/** Handle report export (CSV/JSON) */
	public function handle_export_report() {
		// Admins or users with report capability can export.
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'view_own_reports' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ) , 403 );
		}

		$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ppm_admin_nonce' ) && ! wp_verify_nonce( $nonce, 'ppm_report_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
		}

		$type = sanitize_key( $_POST['report_type'] ?? 'revenue_by_license' );
		$format = sanitize_key( $_POST['format'] ?? 'csv' );
		$year = absint( $_POST['year'] ?? 0 );
		$user_id = 0;
		if ( ! current_user_can( 'manage_options' ) ) {
			$user_id = get_current_user_id();
		}

		$result = PPM_Reports::export_report( $type, $format, $year, $user_id );
		if ( ! $result ) {
			wp_send_json_error( array( 'message' => __( 'Export failed or no permission.', 'partner-portal-manager' ) ) );
		}

		if ( $format === 'json' ) {
			wp_send_json_success( array( 'data' => $result ) );
		} else {
			wp_send_json_success( array( 'filename' => $result['filename'], 'csv' => $result['data'] ) );
		}
	}

	// -----------------------------------------------------------------------
	// Invoice Handler
	// -----------------------------------------------------------------------

	/** Handle save invoice (admin-created). */
	public function handle_save_invoice() {
		// Invoice creation/modification restricted to admins only.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}
		$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ppm_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
		}

		$post_id       = absint( $_POST['post_id'] ?? 0 );
		$is_edit       = $post_id > 0;
		$invoice_num   = sanitize_text_field( wp_unslash( $_POST['invoice_number'] ?? '' ) );
		$customer      = sanitize_text_field( wp_unslash( $_POST['customer'] ?? '' ) );
		$amount        = floatval( $_POST['amount'] ?? 0 );
		$due_date      = sanitize_text_field( wp_unslash( $_POST['due_date'] ?? '' ) );
		$status        = ppm_sanitize_status( $_POST['status'] ?? 'pending', array( 'paid', 'pending', 'overdue', 'cancelled' ), 'pending' );
		$owner_id      = absint( $_POST['owner_id'] ?? get_current_user_id() );

		if ( ! current_user_can( 'manage_options' ) ) {
			$owner_id = get_current_user_id();
		}

		$title = $invoice_num ?: sprintf( __( 'Invoice #%s', 'partner-portal-manager' ), uniqid() );
		$data  = array( 'post_title' => $title, 'post_type' => 'partner_invoice', 'post_status' => 'publish' );
		if ( $is_edit ) { $data['ID'] = $post_id; $result = wp_update_post( $data, true ); }
		else { $result = wp_insert_post( $data, true ); }

		if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ) ); }

		$saved_id = $result;
		$meta = array(
			'partner_owner_id'  => $owner_id,
			'ppm_invoice_number'=> $invoice_num,
			'ppm_customer'      => $customer,
			'ppm_amount'        => $amount,
			'ppm_due_date'      => $due_date,
			'ppm_status'        => $status,
		);
		foreach ( $meta as $key => $value ) { update_post_meta( $saved_id, $key, $value ); }

		wp_send_json_success( array( 'message' => __( 'Invoice saved.', 'partner-portal-manager' ), 'post_id' => $saved_id ) );
	}

	// -----------------------------------------------------------------------
	// Admin Handlers
	// -----------------------------------------------------------------------

	/** Handle CSV export (admin). */
	public function handle_export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}
		$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ppm_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
		}

		$type    = sanitize_key( $_POST['export_type'] ?? 'partner_lead' );
		$allowed = array( 'partner_lead', 'partner_customer', 'partner_invoice' );
		if ( ! in_array( $type, $allowed, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid export type.', 'partner-portal-manager' ) ) );
		}

		$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1 ) );
		$rows  = array();

		foreach ( $posts as $post ) {
			$meta  = get_post_meta( $post->ID );
			$clean = array( 'ID' => $post->ID, 'Title' => $post->post_title, 'Date' => $post->post_date );
			foreach ( $meta as $k => $v ) {
				if ( strpos( $k, 'ppm_' ) === 0 || $k === 'partner_owner_id' ) {
					$clean[ $k ] = is_array( $v ) ? implode( ',', $v ) : $v;
				}
			}
			$rows[] = $clean;
		}

		if ( empty( $rows ) ) {
			wp_send_json_success( array( 'message' => __( 'No data to export.', 'partner-portal-manager' ), 'data' => array() ) );
		}

		// Build CSV string.
		ob_start();
		$headers = array_keys( $rows[0] );
		echo implode( ',', array_map( 'esc_html', $headers ) ) . "\n";
		foreach ( $rows as $row ) {
			echo implode( ',', array_map( function( $v ) {
				return '"' . str_replace( '"', '""', (string) $v ) . '"';
			}, $row ) ) . "\n";
		}
		$csv = ob_get_clean();

		wp_send_json_success( array( 'csv' => $csv, 'filename' => $type . '_export_' . date( 'Y-m-d' ) . '.csv' ) );
	}

	/** Handle admin record assignment to a partner. */
	public function handle_admin_assign() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}
		$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ppm_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
		}
		$post_id  = absint( $_POST['post_id'] ?? 0 );
		$user_id  = absint( $_POST['user_id'] ?? 0 );

		if ( ! $post_id || ! $user_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid data.', 'partner-portal-manager' ) ) );
		}

		update_post_meta( $post_id, 'partner_owner_id', $user_id );
		wp_send_json_success( array( 'message' => __( 'Record assigned.', 'partner-portal-manager' ) ) );
	}

	/**
	 * Handle admin LMS request status updates.
	 */
	public function handle_update_lms_status() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}

		$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ppm_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
		}

		$post_id = absint( $_POST['post_id'] ?? 0 );
		$status  = ppm_sanitize_status( $_POST['status'] ?? 'pending', array( 'pending', 'approved', 'rejected', 'completed' ), 'pending' );
		$post    = get_post( $post_id );

		if ( ! $post || 'partner_lms_request' !== $post->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Invalid LMS request.', 'partner-portal-manager' ) ), 404 );
		}

		update_post_meta( $post_id, 'ppm_status', $status );
		wp_send_json_success( array( 'message' => __( 'LMS request status updated.', 'partner-portal-manager' ) ) );
	}

	/**
	 * Handle admin LMS request deletion.
	 */
	public function handle_delete_lms_request() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}

		$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ppm_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
		}

		$post_id = absint( $_POST['post_id'] ?? 0 );
		if ( ! $post_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request ID.', 'partner-portal-manager' ) ) );
		}

		$deleted = wp_delete_post( $post_id, true );
		if ( ! $deleted ) {
			wp_send_json_error( array( 'message' => __( 'Could not delete LMS request.', 'partner-portal-manager' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'LMS request deleted successfully.', 'partner-portal-manager' ) ) );
	}

	/**
	 * Handle admin saving LMS request edits.
	 */
	public function handle_save_lms_request() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}

		$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ppm_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
		}

		$post_id = absint( $_POST['post_id'] ?? 0 );
		if ( ! $post_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request ID.', 'partner-portal-manager' ) ) );
		}

		$partner_name = sanitize_text_field( wp_unslash( $_POST['partner_name'] ?? '' ) );
		$company_name = sanitize_text_field( wp_unslash( $_POST['company_name'] ?? '' ) );
		$primary_email = sanitize_email( wp_unslash( $_POST['primary_email'] ?? '' ) );
		$notes = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );
		$admin_notes = sanitize_textarea_field( wp_unslash( $_POST['admin_notes'] ?? '' ) );
		$status = ppm_sanitize_status( $_POST['status'] ?? 'pending', array( 'pending', 'approved', 'rejected', 'completed' ), 'pending' );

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

		if ( empty( $partner_name ) || empty( $company_name ) || empty( $primary_email ) || ! is_email( $primary_email ) ) {
			wp_send_json_error( array( 'message' => __( 'Partner name, company name, and a valid primary email are required.', 'partner-portal-manager' ) ) );
		}

		// Update post title
		wp_update_post( array(
			'ID'         => $post_id,
			'post_title' => sprintf( '%s - %s', $company_name, get_the_date( 'Y-m-d H:i', $post_id ) ),
		) );

		update_post_meta( $post_id, 'ppm_partner_name', $partner_name );
		update_post_meta( $post_id, 'ppm_company_name', $company_name );
		update_post_meta( $post_id, 'ppm_primary_email', $primary_email );
		update_post_meta( $post_id, 'ppm_customer_emails', $customer_emails );
		update_post_meta( $post_id, 'ppm_notes', $notes );
		update_post_meta( $post_id, 'ppm_admin_notes', $admin_notes );
		update_post_meta( $post_id, 'ppm_status', $status );

		wp_send_json_success( array( 'message' => __( 'LMS request updated successfully.', 'partner-portal-manager' ) ) );
	}
}


