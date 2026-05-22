<?php
/**
 * Invoices Module.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Invoices
 */
class PPM_Invoices {

	/** Fires on 'init'. Hook point for future invoice-specific init logic. */
	public function init() {
		// Future: register invoice-specific taxonomies or hooks.
		do_action( 'ppm_invoices_init' );
	}

	/**
	 * Get invoices for the current user.
	 *
	 * @param array $args Extra WP_Query args.
	 * @return WP_Query
	 */
	public static function get_invoices( $args = array() ) {
		return ppm_get_partner_posts( 'partner_invoice', $args );
	}

	/**
	 * Valid invoice statuses.
	 *
	 * @return array
	 */
	public static function get_statuses() {
		return apply_filters( 'ppm_invoice_statuses', array(
			'pending'   => __( 'Pending', 'partner-portal-manager' ),
			'paid'      => __( 'Paid', 'partner-portal-manager' ),
			'overdue'   => __( 'Overdue', 'partner-portal-manager' ),
			'cancelled' => __( 'Cancelled', 'partner-portal-manager' ),
		) );
	}

	/**
	 * Get total revenue for a user from paid invoices and active/approved purchase orders.
	 *
	 * @param int $user_id User ID (0 = all for admin).
	 * @return float
	 */
	public static function get_total_revenue( $user_id = 0 ) {
		// 1. Invoice Revenue (Paid)
		$args = array(
			'post_type'      => 'partner_invoice',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array(
				array( 'key' => 'ppm_status', 'value' => 'paid', 'compare' => '=' ),
			),
		);

		if ( $user_id ) {
			$args['meta_query'][] = array(
				'key'     => 'partner_owner_id',
				'value'   => $user_id,
				'compare' => '=',
				'type'    => 'NUMERIC',
			);
		}

		$query  = new WP_Query( $args );
		$total  = 0.0;

		foreach ( $query->posts as $post ) {
			$total += (float) get_post_meta( $post->ID, 'ppm_amount', true );
		}
		return $total;
	}

	/**
	 * Get monthly revenue array for the current year.
	 *
	 * @param int $user_id User ID (0 = all).
	 * @return array Keys: month number (1-12), values: float totals.
	 */
	public static function get_monthly_revenue( $user_id = 0 ) {
		$year    = (int) date( 'Y' );
		$monthly = array_fill( 1, 12, 0.0 );

		// 1. Invoices
		$args = array(
			'post_type'      => 'partner_invoice',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'date_query'     => array( array( 'year' => $year ) ),
			'meta_query'     => array(
				array( 'key' => 'ppm_status', 'value' => 'paid', 'compare' => '=' ),
			),
		);

		if ( $user_id ) {
			$args['meta_query'][] = array(
				'key'     => 'partner_owner_id',
				'value'   => $user_id,
				'compare' => '=',
				'type'    => 'NUMERIC',
			);
		}

		$query = new WP_Query( $args );
		foreach ( $query->posts as $post ) {
			$month              = (int) date( 'n', strtotime( $post->post_date ) );
			$monthly[ $month ] += (float) get_post_meta( $post->ID, 'ppm_amount', true );
		}
		return $monthly;
	}
}
