<?php
/**
 * Global helper functions for Partner Portal Manager.
 *
 * These are stateless utility functions available everywhere in the plugin.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ============================================================================
// User / Role Helpers
// ============================================================================

/**
 * Check if the current user is a partner user (gold, referral, silver)
 * OR an administrator.
 *
 * @return bool
 */
function ppm_is_partner_user() {
	if ( ! is_user_logged_in() ) {
		return false;
	}
	$user = wp_get_current_user();
	$partner_roles = array( 'gold', 'referral', 'silver', 'administrator' );
	return (bool) array_intersect( $partner_roles, (array) $user->roles );
}

/**
 * Check if the current user is strictly a partner (not an admin).
 *
 * @return bool
 */
function ppm_is_strict_partner() {
	if ( ! is_user_logged_in() ) {
		return false;
	}
	$user = wp_get_current_user();
	return in_array( 'gold', (array) $user->roles, true )
		|| in_array( 'referral', (array) $user->roles, true )
		|| in_array( 'silver', (array) $user->roles, true );
}

/**
 * Get a partner tier label for a user.
 *
 * @param int $user_id User ID.
 * @return string
 */
function ppm_get_partner_tier( $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	$tier    = sanitize_key( get_user_meta( $user_id, 'ppm_partner_tier', true ) );

	if ( ! in_array( $tier, array( 'referral', 'silver', 'gold' ), true ) ) {
		$tier = 'referral';
	}

	$labels = array(
		'referral' => __( 'Referral', 'partner-portal-manager' ),
		'silver'   => __( 'Silver', 'partner-portal-manager' ),
		'gold'     => __( 'Gold', 'partner-portal-manager' ),
	);

	return $labels[ $tier ];
}

/**
 * Return the normalized partner tier slug for a user.
 *
 * @param int $user_id User ID.
 * @return string
 */
function ppm_get_partner_tier_slug( $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	$tier    = sanitize_key( get_user_meta( $user_id, 'ppm_partner_tier', true ) );

	return in_array( $tier, array( 'referral', 'silver', 'gold' ), true ) ? $tier : 'referral';
}

/**
 * Return current user ID safely.
 *
 * @return int
 */
function ppm_current_user_id() {
	return get_current_user_id();
}

// ============================================================================
// Access Control Helpers
// ============================================================================

/**
 * Check if the current user can access a specific post.
 *
 * Admins can access all. Partners can only access their own (by partner_owner_id meta).
 *
 * @param int $post_id The post ID to check.
 * @return bool
 */
function ppm_user_can_access_post( $post_id ) {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	// Admins can access everything.
	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}

	// Must be a partner user.
	if ( ! ppm_is_partner_user() ) {
		return false;
	}

	// Check the owner meta field.
	$owner_id = (int) get_post_meta( $post_id, 'partner_owner_id', true );
	if ( $owner_id === ppm_current_user_id() ) return true;

	$user_id = ppm_current_user_id();
	$assigned = get_post_meta( $post_id, 'ppm_assigned_partner', false );
	if ( is_array( $assigned ) && ( in_array( (string)$user_id, $assigned, true ) || in_array( $user_id, $assigned, true ) ) ) {
		return true;
	}

	$tier = get_post_meta( $post_id, 'ppm_assigned_tier', true );
	if ( $tier ) {
		$user = wp_get_current_user();
		if ( in_array( $tier, (array) $user->roles, true ) || $tier === ppm_get_partner_tier_slug( $user->ID ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Get all posts for a given CPT scoped to the current user.
 *
 * Admins receive all posts; partners receive only their own.
 *
 * @param string $post_type The CPT slug.
 * @param array  $args      Additional WP_Query args.
 * @return WP_Query
 */
function ppm_get_partner_posts( $post_type, $args = array() ) {
	$defaults = array(
		'post_type'      => sanitize_key( $post_type ),
		'post_status'    => 'publish',
		'posts_per_page' => (int) get_option( 'ppm_pagination_limit', 20 ),
		'orderby'        => 'date',
		'order'          => 'DESC',
	);

	// Scope to current user unless admin.
	if ( ! current_user_can( 'manage_options' ) ) {
		$user = wp_get_current_user();
		$user_id = $user->ID;
		
		$mq = array( 'relation' => 'OR' );
		$mq[] = array( 'key' => 'partner_owner_id', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' );
		$mq[] = array( 'key' => 'ppm_assigned_partner', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' );
		
		if ( ! empty( $user->roles ) ) {
			$mq[] = array( 'key' => 'ppm_assigned_tier', 'value' => (array) $user->roles, 'compare' => 'IN' );
		}
		$mq[] = array( 'key' => 'ppm_assigned_tier', 'value' => ppm_get_partner_tier_slug( $user_id ), 'compare' => '=' );

		$defaults['meta_query'] = $mq;
	}

	$query_args = wp_parse_args( $args, $defaults );
	return new WP_Query( $query_args );
}

/**
 * Check whether a company/email is already owned by another partner.
 *
 * @param string $company_name Company name.
 * @param string $email Email address.
 * @param int    $exclude_post_id Post ID to exclude while editing.
 * @return bool
 */
function ppm_customer_duplicate_exists_for_other_partner( $company_name, $email = '', $exclude_post_id = 0 ) {
	if ( current_user_can( 'manage_options' ) ) {
		return false;
	}

	$current_user_id = get_current_user_id();
	$company_key     = strtolower( trim( wp_strip_all_tags( $company_name ) ) );
	$email_key       = strtolower( trim( sanitize_email( $email ) ) );

	if ( '' === $company_key && '' === $email_key ) {
		return false;
	}

	$query = new WP_Query(
		array(
			'post_type'      => array( 'partner_lead', 'partner_customer' ),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'post__not_in'   => $exclude_post_id ? array( absint( $exclude_post_id ) ) : array(),
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => 'ppm_email',
					'value'   => $email_key,
					'compare' => '=',
				),
				array(
					'key'     => 'partner_owner_id',
					'compare' => 'EXISTS',
				),
			),
		)
	);

	foreach ( $query->posts as $post_id ) {
		$owner_id = (int) get_post_meta( $post_id, 'partner_owner_id', true );
		if ( $owner_id === $current_user_id ) {
			continue;
		}

		$existing_email = strtolower( trim( get_post_meta( $post_id, 'ppm_email', true ) ) );
		$existing_title = strtolower( trim( get_the_title( $post_id ) ) );

		if ( $email_key && $existing_email === $email_key ) {
			return true;
		}

		if ( $company_key && $existing_title === $company_key ) {
			return true;
		}
	}

	return false;
}

// ============================================================================
// Template Loader
// ============================================================================

/**
 * Load a frontend template with theme override support.
 *
 * Theme templates override plugin templates if placed in:
 *   {theme}/partner-portal-manager/{template-name}.php
 *
 * @param string $template_name Template file name (e.g. 'dashboard/home.php').
 * @param array  $args          Variables to extract into the template scope.
 * @param string $template_path Optional custom path within plugin templates dir.
 * @param string $default_path  Override the base path entirely.
 */
function ppm_get_template( $template_name, $args = array(), $template_path = '', $default_path = '' ) {
	if ( ! empty( $args ) && is_array( $args ) ) {
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		extract( $args, EXTR_SKIP );
	}

	$located = ppm_locate_template( $template_name, $template_path, $default_path );

	if ( ! file_exists( $located ) ) {
		/* translators: %s template file name */
		_doing_it_wrong( __FUNCTION__, sprintf( esc_html__( 'Template %s not found.', 'partner-portal-manager' ), '<code>' . esc_html( $template_name ) . '</code>' ), '1.0.0' );
		return;
	}

	include $located;
}

/**
 * Locate a template file, checking the theme first then falling back to the plugin.
 *
 * @param string $template_name Template file name.
 * @param string $template_path Path within plugin templates dir.
 * @param string $default_path  Full override path.
 * @return string Absolute path to the template.
 */
function ppm_locate_template( $template_name, $template_path = '', $default_path = '' ) {
	if ( ! $template_path ) {
		$template_path = 'partner-portal-manager/';
	}
	if ( ! $default_path ) {
		$default_path = PPM_PLUGIN_DIR . 'templates/';
	}

	// Check theme directory first.
	$theme_template = locate_template(
		array(
			trailingslashit( $template_path ) . $template_name,
			$template_name,
		)
	);

	if ( $theme_template ) {
		return $theme_template;
	}

	return $default_path . $template_name;
}

// ============================================================================
// Sanitization / Formatting Helpers
// ============================================================================

/**
 * Sanitize and validate a post status against an allowed list.
 *
 * @param string $status   The raw status value.
 * @param array  $allowed  Allowed status slugs.
 * @param string $fallback Default fallback value.
 * @return string
 */
function ppm_sanitize_status( $status, $allowed = array(), $fallback = 'pending' ) {
	$status = sanitize_key( $status );
	if ( ! empty( $allowed ) && ! in_array( $status, $allowed, true ) ) {
		return $fallback;
	}
	return $status;
}

/**
 * Format a money value for display.
 *
 * @param float  $amount   The amount.
 * @param string $currency Currency symbol (default: '$').
 * @return string
 */
function ppm_format_currency( $amount, $currency = '$' ) {
	return esc_html( $currency . number_format( (float) $amount, 2 ) );
}

/**
 * Format a date for display.
 *
 * @param string $date   Date string (MySQL format or human-readable).
 * @param string $format PHP date format string.
 * @return string
 */
function ppm_format_date( $date, $format = '' ) {
	if ( empty( $format ) ) {
		$format = get_option( 'date_format', 'Y-m-d' );
	}
	$timestamp = strtotime( $date );
	if ( ! $timestamp ) {
		return esc_html( $date );
	}
	return esc_html( date_i18n( $format, $timestamp ) );
}

/**
 * Build a nonce-secured URL for a partner dashboard section.
 *
 * @param string $section Dashboard section slug.
 * @param array  $args    Additional query args.
 * @return string
 */
function ppm_dashboard_url( $section = '', $args = array() ) {
	$page_id = (int) get_option( 'ppm_dashboard_page_id', 0 );
	$base    = $page_id ? get_permalink( $page_id ) : home_url( '/' . get_option( 'ppm_dashboard_slug', 'partner-dashboard' ) . '/' );

	$query = array_merge(
		array( 'ppm_section' => sanitize_key( $section ) ),
		$args
	);

	return esc_url( add_query_arg( $query, $base ) );
}

/**
 * Return a status badge HTML (escaped).
 *
 * @param string $status The status slug.
 * @return string Safe HTML for a status badge.
 */
function ppm_status_badge( $status ) {
	$labels = array(
		'new'              => __( 'New', 'partner-portal-manager' ),
		'contacted'        => __( 'Contacted', 'partner-portal-manager' ),
		'qualified'        => __( 'Qualified', 'partner-portal-manager' ),
		'proposal_sent'    => __( 'Proposal Sent', 'partner-portal-manager' ),
		'pending_payment'  => __( 'Pending Payment', 'partner-portal-manager' ),
		'payment_received' => __( 'Payment Received', 'partner-portal-manager' ),
		'converted_to_po'  => __( 'Converted to PO', 'partner-portal-manager' ),
		'closed_won'       => __( 'Closed Won', 'partner-portal-manager' ),
		'closed_lost'      => __( 'Closed Lost', 'partner-portal-manager' ),
		'won'              => __( 'Won', 'partner-portal-manager' ),
		'lost'             => __( 'Lost', 'partner-portal-manager' ),
		'paid'             => __( 'Paid', 'partner-portal-manager' ),
		'pending'          => __( 'Pending', 'partner-portal-manager' ),
		'overdue'          => __( 'Overdue', 'partner-portal-manager' ),
		'cancelled'        => __( 'Cancelled', 'partner-portal-manager' ),
		'active'           => __( 'Active', 'partner-portal-manager' ),
		'inactive'         => __( 'Inactive', 'partner-portal-manager' ),
		'approved'         => __( 'Approved', 'partner-portal-manager' ),
		'rejected'         => __( 'Rejected', 'partner-portal-manager' ),
		'completed'        => __( 'Completed', 'partner-portal-manager' ),
		'not_converted'   => __( 'Not Converted', 'partner-portal-manager' ),
	);

	$label = isset( $labels[ $status ] ) ? $labels[ $status ] : ucfirst( $status );

	return '<span class="ppm-badge ppm-badge--' . esc_attr( sanitize_key( $status ) ) . '">' . esc_html( $label ) . '</span>';
}

/**
 * Output pagination links for a WP_Query result.
 *
 * @param WP_Query $query   The WP_Query object.
 * @param string   $section The current dashboard section slug.
 */
function ppm_pagination( $query, $section = '' ) {
	if ( $query->max_num_pages <= 1 ) {
		return;
	}

	$current = max( 1, get_query_var( 'paged', isset( $_GET['ppm_page'] ) ? absint( $_GET['ppm_page'] ) : 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification

	echo '<div class="ppm-pagination">';
	for ( $i = 1; $i <= $query->max_num_pages; $i++ ) {
		$url     = ppm_dashboard_url( $section, array( 'ppm_page' => $i ) );
		$active  = ( $i === $current ) ? ' ppm-pagination__item--active' : '';
		echo '<a href="' . esc_url( $url ) . '" class="ppm-pagination__item' . esc_attr( $active ) . '">' . absint( $i ) . '</a>';
	}
	echo '</div>';
}

/**
 * Get the module enabled status.
 *
 * @param string $module Module key (e.g. 'leads', 'invoices').
 * @return bool
 */
function ppm_module_enabled( $module ) {
	return (bool) get_option( 'ppm_module_' . sanitize_key( $module ), 1 );
}

/**
 * Render an admin notice.
 *
 * @param string $message Message text.
 * @param string $type    Notice type: 'success', 'error', 'warning', 'info'.
 */
function ppm_admin_notice( $message, $type = 'info' ) {
	$allowed_types = array( 'success', 'error', 'warning', 'info' );
	$type          = in_array( $type, $allowed_types, true ) ? $type : 'info';
	printf(
		'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
		esc_attr( $type ),
		esc_html( $message )
	);
}
