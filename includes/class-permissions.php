<?php
/**
 * Permissions and data-isolation enforcement.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Permissions
 *
 * Centralises all capability and access checks.
 * Hooks into pre_get_posts to enforce strict data isolation.
 */
class PPM_Permissions {

	/**
	 * List of PPM post types.
	 *
	 * @var array
	 */
	private $ppm_post_types = array(
		'partner_lead',
		'partner_customer',
		'partner_document',
		'partner_invoice',
		'partner_report',
		'partner_lms_request',
	);

	/**
	 * Enforce data isolation on WP_Query.
	 *
	 * Partners can only query their own records.
	 * Admins bypass this restriction.
	 *
	 * @param WP_Query $query The current query object.
	 */
	public function enforce_data_isolation( $query ) {
		// Skip admin queries, REST queries, and non-partner post types.
		if ( is_admin() && ! ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			return;
		}

		if ( current_user_can( 'manage_options' ) ) {
			return;
		}

		$queried_type = $query->get( 'post_type' );

		// Handle array or string post type.
		if ( is_array( $queried_type ) ) {
			$intersection = array_intersect( $queried_type, $this->ppm_post_types );
			if ( empty( $intersection ) ) {
				return;
			}
		} elseif ( ! in_array( $queried_type, $this->ppm_post_types, true ) ) {
			return;
		}

		// Inject meta_query to scope results to owner or assigned partner/tier.
		$existing_mq = $query->get( 'meta_query' );
		$existing_mq = is_array( $existing_mq ) ? $existing_mq : array();

		$user = wp_get_current_user();
		$user_id = $user->ID;

		$acl_mq = array( 'relation' => 'OR' );
		$acl_mq[] = array( 'key' => 'partner_owner_id', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' );
		$acl_mq[] = array( 'key' => 'ppm_assigned_partner', 'value' => $user_id, 'compare' => '=', 'type' => 'NUMERIC' );
		if ( ! empty( $user->roles ) ) {
			$acl_mq[] = array( 'key' => 'ppm_assigned_tier', 'value' => (array) $user->roles, 'compare' => 'IN' );
		}
		$acl_mq[] = array( 'key' => 'ppm_assigned_tier', 'value' => ppm_get_partner_tier_slug( $user_id ), 'compare' => '=' );

		if ( empty( $existing_mq ) ) {
			$meta_query = $acl_mq;
		} else {
			$meta_query = array(
				'relation' => 'AND',
				$existing_mq,
				$acl_mq,
			);
		}
		
		$query->set( 'meta_query', $meta_query );
	}

	/**
	 * Map meta capabilities for PPM CPTs.
	 *
	 * Checks partner_owner_id to allow/deny edit/delete on individual posts.
	 *
	 * @param array  $caps    Array of required capabilities.
	 * @param string $cap     The meta capability being checked.
	 * @param int    $user_id The user ID.
	 * @param array  $args    Additional arguments (usually the post ID).
	 * @return array
	 */
	public function map_meta_caps( $caps, $cap, $user_id, $args ) {
		$mapped_caps = array(
			'edit_partner_lead',
			'delete_partner_lead',
			'read_partner_lead',
			'edit_partner_customer',
			'delete_partner_customer',
			'read_partner_customer',
			'edit_partner_document',
			'delete_partner_document',
			'read_partner_document',
			'edit_partner_invoice',
			'delete_partner_invoice',
			'read_partner_invoice',
			'read_partner_report',
			'read_partner_lms_request',
		);

		if ( ! in_array( $cap, $mapped_caps, true ) ) {
			return $caps;
		}

		if ( empty( $args[0] ) ) {
			return $caps;
		}

		$post_id = (int) $args[0];
		$post    = get_post( $post_id );

		if ( ! $post ) {
			return $caps;
		}

		// Admins bypass.
		if ( user_can( $user_id, 'manage_options' ) ) {
			return array( 'read' );
		}

		// Check ownership via helper.
		if ( ! ppm_user_can_access_post( $post_id ) ) {
			// Deny access.
			$caps[] = 'do_not_allow';
		} else {
			// Grant access.
			$caps = array( 'read' );
		}

		return $caps;
	}

	/**
	 * Verify nonce and capability for AJAX / form submissions.
	 *
	 * Dies with error message if checks fail.
	 *
	 * @param string $nonce_action The nonce action string.
	 * @param string $nonce_field  The nonce POST/GET field name.
	 * @param string $capability   The required capability.
	 */
	public static function verify_request( $nonce_action, $nonce_field = 'ppm_nonce', $capability = 'read_partner_dashboard' ) {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'partner-portal-manager' ) ), 401 );
		}

		$nonce = isset( $_REQUEST[ $nonce_field ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $nonce_field ] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, $nonce_action ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'partner-portal-manager' ) ), 403 );
		}

		if ( ! current_user_can( $capability ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission.', 'partner-portal-manager' ) ), 403 );
		}
	}

	/**
	 * Render an access denied message for frontend templates.
	 *
	 * @return string Safe HTML.
	 */
	public static function access_denied_html() {
		ob_start();
		?>
		<div class="ppm-notice ppm-notice--error">
			<p><?php esc_html_e( 'Access denied. You do not have permission to view this content.', 'partner-portal-manager' ); ?></p>
		</div>
		<?php
		return ob_get_clean();
	}
}
