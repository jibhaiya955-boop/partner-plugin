<?php
/**
 * Zoho CRM API integration helpers.
 *
 * @package PartnerPortalManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

/**
 * Get the Zoho API key from plugin settings.
 *
 * @return string
 */
function ppm_zoho_get_api_key() {
	return trim( get_option( 'ppm_zoho_api_key', '' ) );
}

/**
 * Build the Zoho multipart payload for lead submission.
 *
 * @param array $data Lead fields.
 * @return array
 */
function ppm_zoho_build_lead_payload( $data = array() ) {
	return array(
		'First_Name'        => isset( $data['First_Name'] ) ? $data['First_Name'] : '',
		'Last_Name'         => isset( $data['Last_Name'] ) ? $data['Last_Name'] : '',
		'Company_Name'      => isset( $data['Company_Name'] ) ? $data['Company_Name'] : '',
		'Industry'          => isset( $data['Industry'] ) ? $data['Industry'] : '',
		'Phone'             => isset( $data['Phone'] ) ? $data['Phone'] : '',
		'Annual_Revenue'    => isset( $data['Annual_Revenue'] ) ? $data['Annual_Revenue'] : '',
		'Missing_Lead_Type' => isset( $data['Missing_Lead_Type'] ) ? $data['Missing_Lead_Type'] : '',
		'Lead_Source'       => isset( $data['Lead_Source'] ) ? $data['Lead_Source'] : '',
		'Business_Unit'     => isset( $data['Business_Unit'] ) ? $data['Business_Unit'] : '',
		'Countries'         => isset( $data['Countries'] ) ? $data['Countries'] : '',
		'currency'          => isset( $data['currency'] ) ? $data['currency'] : '',
		'Lead_Status'       => isset( $data['Lead_Status'] ) ? $data['Lead_Status'] : '',
		'Email'             => isset( $data['Email'] ) ? $data['Email'] : '',
	);
}

/**
 * Send a lead to Zoho CRM.
 *
 * @param array $data Lead fields.
 * @return array
 */
function ppm_zoho_send_lead( $data = array() ) {
	$api_key = ppm_zoho_get_api_key();
	if ( empty( $api_key ) ) {
		return array(
			'success' => false,
			'message' => __( 'Zoho API key is not configured.', 'partner-portal-manager' ),
			'skip'    => true,
		);
	}

	$url = 'https://www.zohoapis.com/crm/v7/functions/thirdpartyresource/actions/execute?auth_type=apikey&zapikey=' . rawurlencode( $api_key );
	$boundary = wp_generate_password( 24, false );
	$headers = array(
		'Content-Type' => 'multipart/form-data; boundary=' . $boundary,
	);

	$fields = ppm_zoho_build_lead_payload( $data );
	$body = '';

	foreach ( $fields as $name => $value ) {
		$body .= '--' . $boundary . "\r\n";
		$body .= 'Content-Disposition: form-data; name="' . $name . '"' . "\r\n\r\n";
		$body .= is_scalar( $value ) ? (string) $value : '';
		$body .= "\r\n";
	}

	$body .= '--' . $boundary . '--';

	$response = wp_remote_post( $url, array(
		'method'  => 'POST',
		'headers' => $headers,
		'body'    => $body,
		'timeout' => 30,
	) );

	if ( is_wp_error( $response ) ) {
		return array(
			'success' => false,
			'message' => $response->get_error_message(),
		);
	}

	$raw = wp_remote_retrieve_body( $response );
	$json = json_decode( $raw, true );

	return array(
		'success'     => true,
		'status_code' => wp_remote_retrieve_response_code( $response ),
		'response'    => $json,
		'raw'         => $raw,
	);
}

?>