<?php
/**
 * Opportunity conversion service.
 *
 * @package PartnerPortalManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Lead_Conversion
 */
class PPM_Lead_Conversion {

	/**
	 * Initialize the conversion service.
	 */
	public function init() {
		add_action( 'ppm_lead_saved', array( $this, 'maybe_convert_lead' ), 10, 2 );
		add_action( 'wp_ajax_ppm_convert_lead', array( $this, 'handle_manual_conversion' ) );
		add_action( 'wp_ajax_ppm_reopen_lead', array( $this, 'handle_reopen_lead' ) );
		add_action( 'save_post_partner_lead', array( $this, 'on_save_post_lead' ), 10, 3 );
	}

	/**
	 * Convert and generate PDF when marked Converted to PO.
	 *
	 * @param int  $lead_id Opportunity post ID.
	 * @param bool $is_edit Whether this was an edit.
	 */
	public function maybe_convert_lead( $lead_id, $is_edit ) {
		$status = get_post_meta( $lead_id, 'ppm_lead_status', true );

		if ( 'converted_to_po' === $status ) {
			$this->convert_lead_to_po( $lead_id );
		}
	}

	/**
	 * Mark an opportunity converted and attach a PDF.
	 *
	 * @param int $lead_id Opportunity post ID.
	 * @return bool
	 */
	public function convert_lead_to_po( $lead_id ) {
		$lead = get_post( $lead_id );
		if ( ! $lead || 'partner_lead' !== $lead->post_type ) {
			return false;
		}

		do_action( 'ppm_before_lead_conversion', $lead_id );

		update_post_meta( $lead_id, 'ppm_lead_status', 'converted_to_po' );
		update_post_meta( $lead_id, 'ppm_conversion_status', 'converted' );

		if ( class_exists( 'PPM_PDF_Generator' ) ) {
			PPM_PDF_Generator::generate_opportunity_pdf( $lead_id );
		}

		do_action( 'ppm_after_lead_conversion', $lead_id, 0 );

		return true;
	}

	/**
	 * Handle manual AJAX conversion.
	 */
	public function handle_manual_conversion() {
		$is_admin = current_user_can( 'manage_options' );
		if ( ! $is_admin ) {
			PPM_Permissions::verify_request( 'ppm_convert_lead', 'ppm_nonce', 'manage_own_leads' );
		} else {
			$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'ppm_convert_lead' ) ) {
				wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
			}
		}

		$lead_id = absint( $_POST['lead_id'] ?? 0 );

		if ( ! $lead_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid opportunity ID.', 'partner-portal-manager' ) ) );
		}

		if ( ! $is_admin && ! ppm_user_can_access_post( $lead_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}

		if ( ! $this->convert_lead_to_po( $lead_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Conversion failed.', 'partner-portal-manager' ) ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Opportunity converted successfully.', 'partner-portal-manager' ),
				'pdf_url' => PPM_PDF_Generator::get_opportunity_download_url( $lead_id ),
			)
		);
	}

	/**
	 * Handle admin reopen.
	 */
	public function handle_reopen_lead() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'partner-portal-manager' ) ), 403 );
		}

		$nonce = isset( $_POST['ppm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ppm_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ppm_reopen_lead' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
		}

		$lead_id = absint( $_POST['lead_id'] ?? 0 );
		if ( ! $lead_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid opportunity ID.', 'partner-portal-manager' ) ) );
		}

		delete_post_meta( $lead_id, 'ppm_generated_po_id' );
		delete_post_meta( $lead_id, 'generated_po_id' );
		delete_post_meta( $lead_id, 'ppm_conversion_status' );
		update_post_meta( $lead_id, 'ppm_lead_status', 'new' );

		wp_send_json_success( array( 'message' => __( 'Opportunity reopened successfully.', 'partner-portal-manager' ) ) );
	}

	/**
	 * Catch admin edits where status may change.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @param bool    $update  Whether this is an update.
	 */
	public function on_save_post_lead( $post_id, $post, $update ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || 'partner_lead' !== $post->post_type ) {
			return;
		}
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) && ! ppm_user_can_access_post( $post_id ) ) {
			return;
		}

		$status = isset( $_POST['lead_status'] ) ? sanitize_key( wp_unslash( $_POST['lead_status'] ) ) : get_post_meta( $post_id, 'ppm_lead_status', true );
		if ( 'converted_to_po' === $status ) {
			$this->convert_lead_to_po( $post_id );
		}
	}
}
