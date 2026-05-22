<?php /* Admin Documents */ if ( ! defined( 'ABSPATH' ) ) exit; if ( ! current_user_can( 'manage_options' ) ) return;
$query = new WP_Query( array( 'post_type' => 'partner_document', 'post_status' => 'publish', 'posts_per_page' => 20 ) );
$partners = get_users( array( 'role__in' => array( 'gold', 'referral', 'silver' ) ) );
?>
<div class="wrap ppm-admin-wrap">
	<h1><?php esc_html_e( 'Manage Documents', 'partner-portal-manager' ); ?></h1>
	<?php 
	$file_type = 'partner_document';
	include PPM_PLUGIN_DIR . 'templates/admin/upload-form.php'; 
	?>
	<?php if ( $query->have_posts() ) : ?>
	<table class="wp-list-table widefat fixed striped">
		<thead><tr><th><?php esc_html_e( 'Title', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Category', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Type', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Size', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Assignment', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Uploaded', 'partner-portal-manager' ); ?></th><th><?php esc_html_e( 'Actions', 'partner-portal-manager' ); ?></th></tr></thead>
		<tbody>
		<?php while ( $query->have_posts() ) : $query->the_post(); $pid = get_the_ID();
			$oid  = get_post_meta( $pid, 'partner_owner_id', true );
			$mime = get_post_meta( $pid, 'ppm_file_type', true );
			$size = PPM_Documents::format_file_size( (int) get_post_meta( $pid, 'ppm_file_size', true ) );
		?>
		<tr>
			<td><strong><?php echo esc_html( get_the_title() ); ?></strong></td>
			<td><?php echo esc_html( get_post_meta( $pid, 'ppm_category', true ) ?: '—' ); ?></td>
			<td><?php echo esc_html( $mime ); ?></td>
			<td><?php echo esc_html( $size ); ?></td>
			<td>
				<?php 
				$type = get_post_meta( $pid, 'ppm_assign_type', true );
				if ( $type === 'tier' ) {
					echo 'Tier: ' . esc_html( get_post_meta( $pid, 'ppm_assigned_tier', true ) );
				} elseif ( $type === 'multiple' ) {
					echo 'Multiple Partners';
				} else {
					echo esc_html( $oid ? get_the_author_meta( 'display_name', $oid ) : '—' );
				}
				?>
			</td>
			<td><?php echo esc_html( get_post_meta( $pid, 'ppm_upload_date', true ) ?: get_the_date() ); ?></td>
			<td>
				<button class="button button-small ppm-js-delete-document" data-post-id="<?php echo absint( $pid ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ppm_admin_nonce' ) ); ?>"><?php esc_html_e( 'Delete', 'partner-portal-manager' ); ?></button>
			</td>
		</tr>
		<?php endwhile; wp_reset_postdata(); ?>
		</tbody>
	</table>
	<?php else : ?><p><?php esc_html_e( 'No documents found.', 'partner-portal-manager' ); ?></p><?php endif; ?>
</div>
