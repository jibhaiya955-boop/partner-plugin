<?php
/**
 * Reports Module.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Reports
 */
class PPM_Reports {

	/** Fires on 'init'. */
	public function init() {
		do_action( 'ppm_reports_init' );
	}

	/**
	 * Get full report data for the current user.
	 *
	 * @param int $user_id 0 = all (admin). Defaults to current user.
	 * @return array
	 */
	public static function get_report_data( $user_id = 0 ) {
		if ( ! $user_id && ! current_user_can( 'manage_options' ) ) {
			$user_id = get_current_user_id();
		}

		$leads_count     = self::count_posts( 'partner_lead', $user_id );
		$customers_count = self::count_posts( 'partner_customer', $user_id );
		$total_revenue   = PPM_Invoices::get_total_revenue( $user_id );
		$monthly_revenue = PPM_Invoices::get_monthly_revenue( $user_id );
		
		// New metrics
		$converted_leads    = self::count_posts_by_meta( 'partner_lead', 'ppm_conversion_status', 'converted', $user_id );
		$conversion_ratio   = $leads_count > 0 ? round( ( $converted_leads / $leads_count ) * 100, 1 ) : 0;
		$conversion_revenue = self::get_sum_by_meta( 'partner_lead', 'ppm_revenue_amount', 'ppm_conversion_status', 'converted', $user_id );
		$po_revenue         = self::get_sum_by_meta( 'partner_lead', 'ppm_revenue_amount', 'ppm_lead_status', 'converted_to_po', $user_id );
		
		$revenue_by_license = self::get_grouped_revenue( 'partner_lead', 'ppm_licenses', 'ppm_revenue_amount', $user_id );
		$revenue_by_tier    = self::get_revenue_by_partner_tier();

		return apply_filters( 'ppm_report_data', array(
			'total_leads'         => $leads_count,
			'total_customers'     => $customers_count,
			'total_revenue'       => $total_revenue,
			'monthly_revenue'     => $monthly_revenue,
			'converted_leads'     => $converted_leads,
			'conversion_ratio'    => $conversion_ratio,
			'conversion_revenue'  => $conversion_revenue,
			'po_revenue'          => $po_revenue,
			'revenue_by_license'  => $revenue_by_license,
			'revenue_by_tier'     => $revenue_by_tier,
		), $user_id );
	}

	/**
	 * Count published posts of a type for a user.
	 *
	 * @param string $post_type CPT slug.
	 * @param int    $user_id   0 = all.
	 * @return int
	 */
	private static function count_posts( $post_type, $user_id = 0 ) {
		$args = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		);
		if ( $user_id ) {
			$args['meta_query'] = array(
				array( 'key' => 'partner_owner_id', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' ),
			);
		}
		$q = new WP_Query( $args );
		wp_reset_postdata();
		return $q->found_posts;
	}

	/**
	 * Count posts filtered by a specific meta key/value.
	 *
	 * @param string $post_type CPT slug.
	 * @param string $meta_key  Meta key.
	 * @param string $meta_val  Meta value.
	 * @param int    $user_id   0 = all.
	 * @return int
	 */
	private static function count_posts_by_meta( $post_type, $meta_key, $meta_val, $user_id = 0 ) {
		$meta_query = array(
			array( 'key' => $meta_key, 'value' => $meta_val, 'compare' => '=' ),
		);
		if ( $user_id ) {
			$meta_query[] = array( 'key' => 'partner_owner_id', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' );
		}
		$args = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => $meta_query,
		);
		$q = new WP_Query( $args );
		wp_reset_postdata();
		return $q->found_posts;
	}

	/** Helper to get sum of a meta key */
	private static function get_sum_by_meta( $post_type, $sum_key, $filter_key = '', $filter_val = '', $user_id = 0 ) {
		$args = array(
			'post_type' => $post_type,
			'post_status' => 'publish',
			'posts_per_page' => -1,
		);
		$mq = array();
		if ( $user_id ) {
			$mq[] = array( 'key' => 'partner_owner_id', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' );
		}
		if ( $filter_key && $filter_val ) {
			$mq[] = array( 'key' => $filter_key, 'value' => $filter_val, 'compare' => '=' );
		}
		if ( ! empty( $mq ) ) {
			$args['meta_query'] = $mq;
		}

		$q = new WP_Query( $args );
		$total = 0;
		foreach ( $q->posts as $p ) {
			$total += (float) get_post_meta( $p->ID, $sum_key, true );
		}
		return $total;
	}

	/** Helper to get grouped revenue */
	private static function get_grouped_revenue( $post_type, $group_key, $sum_key, $user_id = 0 ) {
		$args = array(
			'post_type' => $post_type,
			'post_status' => 'publish',
			'posts_per_page' => -1,
		);
		if ( $user_id ) {
			$args['meta_query'] = array( array( 'key' => 'partner_owner_id', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' ) );
		}
		$q = new WP_Query( $args );
		$grouped = array();
		foreach ( $q->posts as $p ) {
			$group_meta = get_post_meta( $p->ID, $group_key, true );
			$val = (float) get_post_meta( $p->ID, $sum_key, true );
			if ( is_array( $group_meta ) ) {
				foreach ( $group_meta as $id ) {
					$id = absint( $id );
					$title = $id ? get_the_title( $id ) : 'Unknown';
					if ( ! isset( $grouped[ $title ] ) ) $grouped[ $title ] = 0;
					$grouped[ $title ] += $val;
				}
			} elseif ( is_string( $group_meta ) && $group_meta !== '' ) {
				// May be comma-separated list
				$parts = array_map( 'trim', explode( ',', $group_meta ) );
				foreach ( $parts as $part ) {
					$pid = absint( $part );
					$title = $pid ? get_the_title( $pid ) : $part;
					if ( ! isset( $grouped[ $title ] ) ) $grouped[ $title ] = 0;
					$grouped[ $title ] += $val;
				}
			} else {
				$group = $group_meta ?: 'Unknown';
				if ( ! isset( $grouped[ $group ] ) ) $grouped[ $group ] = 0;
				$grouped[ $group ] += $val;
			}
		}
		arsort( $grouped );
		return $grouped;
	}

	/**
	 * Monthly revenue grouped by license for a given year.
	 *
	 * @param int $year Year or 0 for current year.
	 * @param int $user_id 0 = all (admin).
	 * @return array Array: license_title => array(1=>float, ..., 12=>float)
	 */
	public static function get_monthly_revenue_by_license( $year = 0, $user_id = 0 ) {
		if ( ! $year ) {
			$year = (int) date( 'Y' );
		}
		if ( ! $user_id && ! current_user_can( 'manage_options' ) ) {
			$user_id = get_current_user_id();
		}

		$args = array(
			'post_type'      => 'partner_lead',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array(
				array( 'key' => 'ppm_lead_status', 'value' => 'converted_to_po', 'compare' => '=' )
			)
		);
		if ( $user_id ) {
			$args['meta_query'][] = array( 'key' => 'partner_owner_id', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' );
		}
		$q = new WP_Query( $args );
		$results = array();
		foreach ( $q->posts as $p ) {
			$date = $p->post_date;
			$ts = strtotime( $date );
			if ( ! $ts ) continue;
			$y = (int) date( 'Y', $ts );
			if ( $y !== (int) $year ) continue;
			$month = (int) date( 'n', $ts );
			$amount = (float) ( get_post_meta( $p->ID, 'ppm_revenue_amount', true ) ?: get_post_meta( $p->ID, 'ppm_deal_size', true ) );
			$licenses = get_post_meta( $p->ID, 'ppm_licenses', true );
			if ( empty( $licenses ) ) {
				$results['Unknown'][ $month ] = ( $results['Unknown'][ $month ] ?? 0 ) + $amount;
				continue;
			}
			// licenses may be array or comma-separated
			if ( is_string( $licenses ) ) {
				$licenses = array_map( 'trim', explode( ',', $licenses ) );
			}
			foreach ( (array) $licenses as $lid ) {
				if ( is_numeric( $lid ) ) {
					$pid = absint( $lid );
					$title = $pid ? get_the_title( $pid ) : $lid;
				} else {
					$title = $lid;
				}
				if ( empty( $title ) ) {
					$title = 'Unknown';
				}
				if ( ! isset( $results[ $title ] ) ) {
					$results[ $title ] = array_fill( 1, 12, 0.0 );
				}
				$results[ $title ][ $month ] += $amount;
			}
		}
		// Ensure months exist for all licenses.
		foreach ( $results as &$r ) {
			for ( $m = 1; $m <= 12; $m++ ) {
				if ( ! isset( $r[ $m ] ) ) $r[ $m ] = 0.0;
			}
			ksort( $r );
		}
		return $results;
	}

	/**
	 * Export report data in CSV or JSON for admin (or partner-scoped) consumption.
	 *
	 * @param string $type Report type (revenue_by_license|monthly_po|po_list)
	 * @param string $format csv|json
	 * @param int $year Optional year
	 * @param int $user_id Optional user scope
	 * @return array|false Returns array with keys 'filename' and 'data' for CSV, or data for JSON, or false on error.
	 */
	public static function export_report( $type = 'revenue_by_license', $format = 'csv', $year = 0, $user_id = 0 ) {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'view_own_reports' ) ) {
			return false;
		}
		$format = in_array( $format, array( 'csv', 'json' ), true ) ? $format : 'csv';
		if ( $type === 'revenue_by_license' ) {
			$data = self::get_monthly_revenue_by_license( $year, $user_id );
			if ( $format === 'json' ) return $data;
			// CSV: header row Months then license rows
			$rows = array();
			$header = array_merge( array( 'License' ), range( 1, 12 ) );
			$rows[] = $header;
			foreach ( $data as $lic => $months ) {
				$row = array( $lic );
				for ( $m = 1; $m <= 12; $m++ ) $row[] = number_format( (float) ( $months[ $m ] ?? 0 ), 2, '.', '' );
				$rows[] = $row;
			}
			$csv = '';
			foreach ( $rows as $r ) { $csv .= implode( ',', array_map( function( $v ) { return '"' . str_replace('"','""',(string)$v) . '"'; }, $r ) ) . "\n"; }
			return array( 'filename' => 'revenue_by_license_' . ( $year ?: date( 'Y' ) ) . '.csv', 'data' => $csv );
		}
		if ( $type === 'po_list' ) {
			$args = array(
				'post_type'      => 'partner_lead',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'meta_query'     => array(
					array( 'key' => 'ppm_lead_status', 'value' => 'converted_to_po', 'compare' => '=' )
				)
			);
			if ( $user_id ) $args['meta_query'][] = array( 'key' => 'partner_owner_id', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' );
			$q = new WP_Query( $args );
			$rows = array();
			$rows[] = array( 'Opportunities ID', 'Company Name', 'Partner Owner', 'Revenue Amount', 'Status', 'Date', 'Licenses' );
			foreach ( $q->posts as $p ) {
				$owner = get_post_meta( $p->ID, 'partner_owner_id', true );
				$owner_name = $owner ? ( get_userdata( $owner )->display_name ?? $owner ) : '—';
				$licenses = get_post_meta( $p->ID, 'ppm_licenses', true );
				if ( is_array( $licenses ) ) {
					$lstr = implode( '|', array_map( function( $id ){ return get_the_title( $id ); }, $licenses ) );
				} else {
					$lstr = (string) $licenses;
				}
				$rows[] = array( $p->ID, $p->post_title, $owner_name, number_format( (float) get_post_meta( $p->ID, 'ppm_revenue_amount', true ), 2, '.', '' ), get_post_meta( $p->ID, 'ppm_lead_status', true ), $p->post_date, $lstr );
			}
			if ( $format === 'json' ) return $rows;
			$csv = '';
			foreach ( $rows as $r ) { $csv .= implode( ',', array_map( function( $v ) { return '"' . str_replace('"','""',(string)$v) . '"'; }, $r ) ) . "\n"; }
			return array( 'filename' => 'Opportunities_list_' . date( 'Y-m-d' ) . '.csv', 'data' => $csv );
		}
		return false;
	}

	/** Helper to get revenue by partner tier (roles) */
	private static function get_revenue_by_partner_tier() {
		// Only relevant globally (admin). If we wanted per user, tier makes no sense.
		if ( ! current_user_can( 'manage_options' ) ) {
			return array();
		}
		
		$args = array(
			'post_type'      => 'partner_lead',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array(
				array( 'key' => 'ppm_lead_status', 'value' => 'converted_to_po', 'compare' => '=' )
			)
		);
		$q = new WP_Query( $args );
		$tiers = array();
		
		foreach ( $q->posts as $p ) {
			$owner_id = get_post_meta( $p->ID, 'partner_owner_id', true );
			if ( ! $owner_id ) continue;
			
			$user_meta = get_userdata( $owner_id );
			$roles = $user_meta ? $user_meta->roles : array();
			$tier = ! empty( $roles ) ? $roles[0] : 'Unknown';
			$tier = ucwords( str_replace( '_', ' ', $tier ) );
			
			$val = (float) ( get_post_meta( $p->ID, 'ppm_revenue_amount', true ) ?: get_post_meta( $p->ID, 'ppm_deal_size', true ) );
			if ( ! isset( $tiers[ $tier ] ) ) {
				$tiers[ $tier ] = 0;
			}
			$tiers[ $tier ] += $val;
		}
		arsort( $tiers );
		return $tiers;
	}
}
