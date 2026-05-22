<?php
/**
 * Admin Partners management template.
 *
 * @package PartnerPortalManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! current_user_can( 'manage_options' ) ) return;

$partners = get_users( array( 'role__in' => array( 'gold', 'referral', 'silver' ) ) );
?>
<div class="wrap ppm-admin-wrap">
	<h1><?php esc_html_e( 'Partner Users', 'partner-portal-manager' ); ?></h1>
	<p><?php esc_html_e( 'Users with the "Gold Partner", "Referral Partner", or "Silver Partner" role have access to the partner portal. Assign these roles from the WordPress User profile page.', 'partner-portal-manager' ); ?></p>
	<a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Add New User', 'partner-portal-manager' ); ?></a>
	<a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>" class="button"><?php esc_html_e( 'Manage All Users', 'partner-portal-manager' ); ?></a>

	<?php if ( $partners ) : ?>
	<table class="wp-list-table widefat fixed striped" style="margin-top:20px;">
		<thead><tr>
			<th><?php esc_html_e( 'Name', 'partner-portal-manager' ); ?></th>
			<th><?php esc_html_e( 'Email', 'partner-portal-manager' ); ?></th>
			<th><?php esc_html_e( 'Role', 'partner-portal-manager' ); ?></th>
			<th><?php esc_html_e( 'Tier', 'partner-portal-manager' ); ?></th>
			<th><?php esc_html_e( 'Opportunities', 'partner-portal-manager' ); ?></th>
			<th><?php esc_html_e( 'Customers', 'partner-portal-manager' ); ?></th>
			<th><?php esc_html_e( 'Actions', 'partner-portal-manager' ); ?></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $partners as $u ) :
			$u_obj  = new WP_User( $u->ID );
			$role   = implode( ', ', array_map( function( $r ) { return ucwords( str_replace( '_', ' ', $r ) ); }, $u_obj->roles ) );
			$leads  = new WP_Query( array( 'post_type' => 'partner_lead', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => 'partner_owner_id', 'value' => $u->ID, 'compare' => '=', 'type' => 'NUMERIC' ) ) ) );
			$custs  = new WP_Query( array( 'post_type' => 'partner_customer', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => 'partner_owner_id', 'value' => $u->ID, 'compare' => '=', 'type' => 'NUMERIC' ) ) ) );
		?>
		<tr>
			<td><strong><?php echo esc_html( $u->display_name ); ?></strong></td>
			<td><?php echo esc_html( $u->user_email ); ?></td>
			<td><?php echo esc_html( $role ); ?></td>
			<td><?php echo esc_html( ppm_get_partner_tier( $u->ID ) ); ?></td>
			<td><?php echo absint( $leads->found_posts ); ?></td>
			<td><?php echo absint( $custs->found_posts ); ?></td>
			<td>
				<a href="<?php echo esc_url( get_edit_user_link( $u->ID ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit User', 'partner-portal-manager' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=ppm-leads&owner=' . $u->ID ) ); ?>" class="button button-small"><?php esc_html_e( 'View Opportunities', 'partner-portal-manager' ); ?></a>
			</td>
		</tr>
		<?php wp_reset_postdata(); endforeach; ?>
		</tbody>
	</table>
	<?php else : ?>
	<div class="notice notice-info" style="margin-top:20px;"><p><?php esc_html_e( 'No partner users yet. Create a user and assign a partner role (Gold, Referral, or Silver Partner).', 'partner-portal-manager' ); ?></p></div>
	<?php endif; ?>
</div>
