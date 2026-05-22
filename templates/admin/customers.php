<?php
/**
 * Admin Customers Template
 *
 * @package PartnerPortalManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

/**
 * =========================================================
 * SAVE CUSTOMER
 * =========================================================
 */
if (
	isset( $_POST['ppm_add_customer'] ) &&
	wp_verify_nonce( $_POST['ppm_customer_nonce'], 'ppm_save_customer' )
) {

	$company_name = sanitize_text_field( $_POST['company_name'] ?? '' );
	$contact_name = sanitize_text_field( $_POST['contact_name'] ?? '' );
	$email        = sanitize_email( $_POST['customer_email'] ?? '' );
	$status       = sanitize_text_field( $_POST['account_status'] ?? 'active' );
	$partner_id   = absint( $_POST['partner_owner_id'] ?? 0 );
	$phone    = sanitize_text_field( $_POST['customer_phone'] ?? '' );
$industry = sanitize_text_field( $_POST['customer_industry'] ?? '' );

	// Check duplicate email
	$exists = new WP_Query(
		array(
			'post_type'      => 'partner_customer',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_query'     => array(
				array(
					'key'   => 'ppm_email',
					'value' => $email,
				),
			),
		)
	);

	if ( $exists->have_posts() ) {

		echo '<div class="notice notice-error"><p>Customer email already exists.</p></div>';

	} else {

		$customer_id = wp_insert_post(
			array(
				'post_type'   => 'partner_customer',
				'post_status' => 'publish',
				'post_title'  => $company_name,
			)
		);

		if ( $customer_id ) {

			update_post_meta( $customer_id, 'ppm_contact_person', $contact_name );
			update_post_meta( $customer_id, 'ppm_email', $email );
			update_post_meta( $customer_id, 'ppm_account_status', $status );
			update_post_meta( $customer_id, 'ppm_phone', $phone );
update_post_meta( $customer_id, 'ppm_industry', $industry );

			// Assign partner
			update_post_meta( $customer_id, 'partner_owner_id', $partner_id );

			echo '<div class="notice notice-success is-dismissible"><p>Customer added successfully.</p></div>';
		}
	}
}

/**
 * =========================================================
 * FILTERS
 * =========================================================
 */

$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$owner_f  = isset( $_GET['owner'] ) ? absint( $_GET['owner'] ) : 0;
$paged    = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;

$args = array(
	'post_type'      => 'partner_customer',
	'post_status'    => 'publish',
	'posts_per_page' => 20,
	'paged'          => $paged,
	's'              => $search,
	'meta_query'     => array(),
);

if ( $owner_f ) {

	$args['meta_query'][] = array(
		'key'     => 'partner_owner_id',
		'value'   => $owner_f,
		'compare' => '=',
		'type'    => 'NUMERIC',
	);
}

$query = new WP_Query( $args );

$partners = get_users(
	array(
		'role__in' => array(
			'gold',
			'silver',
			'referral',
		),
	)
);
?>

<div class="wrap ppm-admin-wrap">

	<h1 class="wp-heading-inline">
		<?php esc_html_e( 'Manage Customers', 'partner-portal-manager' ); ?>
	</h1>

	<hr class="wp-header-end">

	<!-- ===================================================== -->
	<!-- ADD CUSTOMER FORM -->
	<!-- ===================================================== -->

	<div class="ppm-admin-card">

		<h2>Add New Customer</h2>

		<form method="post" class="ppm-admin-form">

			<?php wp_nonce_field( 'ppm_save_customer', 'ppm_customer_nonce' ); ?>

			<table class="form-table">

				<tr>
					<th>
						<label>Company Name</label>
					</th>

					<td>
						<input
							type="text"
							name="company_name"
							class="regular-text"
							required
						>
					</td>
				</tr>

				<tr>
					<th>
						<label>Contact Person</label>
					</th>

					<td>
						<input
							type="text"
							name="contact_name"
							class="regular-text"
						>
					</td>
				</tr>

				<tr>
					<th>
						<label>Email Address</label>
					</th>

					<td>
						<input
							type="email"
							name="customer_email"
							class="regular-text"
							required
						>
					</td>
				</tr>

				<tr>
					<th>
						<label>Status</label>
					</th>

					<td>
						<select name="account_status">

							<option value="active">
								Active
							</option>

							<option value="inactive">
								Inactive
							</option>

							<option value="pending">
								Pending
							</option>

						</select>
					</td>
				</tr>

				<tr>
					<th>
						<label>Assign Partner</label>
					</th>

					<td>

						<select name="partner_owner_id" required>

							<option value="">
								Select Partner
							</option>

							<?php foreach ( $partners as $partner ) : ?>

								<option value="<?php echo absint( $partner->ID ); ?>">

									<?php echo esc_html( $partner->display_name ); ?>

								</option>

							<?php endforeach; ?>

						</select>

					</td>
				</tr>


				<tr>
    <th>
        <label>Phone</label>
    </th>

    <td>
        <input
            type="text"
            name="customer_phone"
            class="regular-text"
        >
    </td>
</tr>

<tr>
    <th>
        <label>Industry</label>
    </th>

    <td>
        <input
            type="text"
            name="customer_industry"
            class="regular-text"
        >
    </td>
</tr>

			</table>

			<p>
				<button
					type="submit"
					name="ppm_add_customer"
					class="button button-primary"
				>
					Add Customer
				</button>
			</p>

		</form>

	</div>

	<!-- ===================================================== -->
	<!-- FILTER -->
	<!-- ===================================================== -->

	<form method="GET" style="margin-top:30px;">

		<input type="hidden" name="page" value="ppm-customers">

		<input
			type="search"
			name="s"
			value="<?php echo esc_attr( $search ); ?>"
			placeholder="Search..."
			class="regular-text"
		>

		<select name="owner">

			<option value="">
				— All Partners —
			</option>

			<?php foreach ( $partners as $p ) : ?>

				<option
					value="<?php echo absint( $p->ID ); ?>"
					<?php selected( $owner_f, $p->ID ); ?>
				>

					<?php echo esc_html( $p->display_name ); ?>

				</option>

			<?php endforeach; ?>

		</select>

		<input
			type="submit"
			class="button"
			value="Filter"
		>

	</form>

	<!-- ===================================================== -->
	<!-- TABLE -->
	<!-- ===================================================== -->

	<?php if ( $query->have_posts() ) : ?>

		<table class="wp-list-table widefat fixed striped" style="margin-top:20px;">

			<thead>

				<tr>

					<th>Company</th>
					<th>Contact</th>
					<th>Email</th>
					<th>Status</th>
					<th>Partner</th>
					<th>Phone</th>
<th>Industry</th>
					<th>Date</th>

				</tr>

			</thead>

			<tbody>

				<?php
				while ( $query->have_posts() ) :
					$query->the_post();

					$pid = get_the_ID();
					$oid = get_post_meta( $pid, 'partner_owner_id', true );
				?>

					<tr>

						<td>
							<strong>
								<?php echo esc_html( get_the_title() ); ?>
							</strong>
						</td>

						<td>
							<?php echo esc_html( get_post_meta( $pid, 'ppm_contact_person', true ) ); ?>
						</td>

						<td>
							<?php echo esc_html( get_post_meta( $pid, 'ppm_email', true ) ); ?>
						</td>

						<td>
							<?php echo ppm_status_badge( get_post_meta( $pid, 'ppm_account_status', true ) ); ?>
						</td>

						<td>
							<?php
							echo esc_html(
								$oid
								? get_the_author_meta( 'display_name', $oid )
								: '—'
							);
							?>
						</td>
						<td>
    <?php echo esc_html( get_post_meta( $pid, 'ppm_phone', true ) ); ?>
</td>

<td>
    <?php echo esc_html( get_post_meta( $pid, 'ppm_industry', true ) ); ?>
</td>

						<td>
							<?php echo esc_html( get_the_date() ); ?>
						</td>

					</tr>

				<?php endwhile; wp_reset_postdata(); ?>

			</tbody>

		</table>

	<?php else : ?>

		<p>No customers found.</p>

	<?php endif; ?>

</div>