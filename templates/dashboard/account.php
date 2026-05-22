<?php
/**
 * Account Settings template.
 *
 * @package PartnerPortalManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user       = wp_get_current_user();
$tier_label = ppm_get_partner_tier( $user->ID );

/**
 * Save Profile
 */
if (
	isset( $_POST['ppm_save_account'] ) &&
	wp_verify_nonce( $_POST['ppm_nonce'], 'ppm_save_account_action' )
) {

	$first_name = sanitize_text_field( $_POST['first_name'] ?? '' );
	$last_name  = sanitize_text_field( $_POST['last_name'] ?? '' );
	$email      = sanitize_email( $_POST['user_email'] ?? '' );
	$display    = sanitize_text_field( $_POST['display_name'] ?? '' );

	wp_update_user(
		array(
			'ID'           => $user->ID,
			'display_name' => $display,
			'user_email'   => $email,
		)
	);

	update_user_meta( $user->ID, 'first_name', $first_name );
	update_user_meta( $user->ID, 'last_name', $last_name );

	// Prevent resubmit on refresh
	wp_safe_redirect(
		add_query_arg(
			array(
				'updated' => '1',
			),
			get_permalink()
		)
	);

	exit;
}
?>

<div class="ppm-account">

	<!-- Profile Card -->
	<div class="ppm-profile-card">

		<div class="ppm-profile-card__avatar">
			<?php
			echo get_avatar(
				$user->ID,
				88,
				'',
				'',
				array(
					'class' => 'ppm-account__avatar',
				)
			);
			?>
		</div>

		<div class="ppm-profile-card__body">
			<h2><?php echo esc_html( $user->display_name ); ?></h2>
			<p><?php echo esc_html( $user->user_email ); ?></p>

			<span class="ppm-tier-badge ppm-tier-badge--inline">
				<i class="fa-solid fa-award"></i>
				<?php echo esc_html( $tier_label ); ?>
			</span>
		</div>

		<div class="ppm-profile-card__actions">

			<button
				type="button"
				class="ppm-btn ppm-btn--primary"
				id="ppm-edit-profile-btn"
			>
				<i class="fa-solid fa-user-pen"></i>
				Edit Profile
			</button>

		</div>

	</div>

	<?php if ( isset( $_GET['updated'] ) ) : ?>

		<div class="ppm-notice ppm-notice--success">
			<i class="fa-solid fa-circle-check"></i>
			Profile updated successfully.
		</div>

	<?php endif; ?>

	<!-- Account Details -->
	<div class="ppm-card">

		<div class="ppm-card__header">
			<h2>Account Details</h2>
		</div>

		<div class="ppm-card__body">

			<table class="ppm-account__table">

				<tr>
					<th>First Name</th>
					<td><?php echo esc_html( get_user_meta( $user->ID, 'first_name', true ) ); ?></td>
				</tr>

				<tr>
					<th>Last Name</th>
					<td><?php echo esc_html( get_user_meta( $user->ID, 'last_name', true ) ); ?></td>
				</tr>

				<tr>
					<th>Display Name</th>
					<td><?php echo esc_html( $user->display_name ); ?></td>
				</tr>

				<tr>
					<th>Email</th>
					<td><?php echo esc_html( $user->user_email ); ?></td>
				</tr>

				<tr>
					<th>Partner Tier</th>
					<td><?php echo esc_html( $tier_label ); ?></td>
				</tr>

				<tr>
					<th>Member Since</th>
					<td>
						<?php
						echo esc_html(
							date_i18n(
								get_option( 'date_format' ),
								strtotime( $user->user_registered )
							)
						);
						?>
					</td>
				</tr>

			</table>

		</div>

	</div>

	<!-- Hidden Edit Form -->
	<div
		class="ppm-module ppm-profile-form-module"
		id="ppm-profile-edit-form"
		style="display:none;"
	>

		<div class="ppm-card">

			<div class="ppm-card__header">
				<h2>Edit Profile</h2>
			</div>

			<div class="ppm-card__body">

				<form
					method="post"
					class="ppm-form"
					novalidate
				>

					<?php wp_nonce_field( 'ppm_save_account_action', 'ppm_nonce' ); ?>

					<div class="ppm-form__grid">

						<div class="ppm-form-group">

							<label>First Name</label>

							<input
								type="text"
								name="first_name"
								value="<?php echo esc_attr( get_user_meta( $user->ID, 'first_name', true ) ); ?>"
							>

						</div>

						<div class="ppm-form-group">

							<label>Last Name</label>

							<input
								type="text"
								name="last_name"
								value="<?php echo esc_attr( get_user_meta( $user->ID, 'last_name', true ) ); ?>"
							>

						</div>

						<!-- <div class="ppm-form-group">

							<label>Display Name</label>

							<input
								type="text"
								name="display_name"
								value="<?php echo esc_attr( $user->display_name ); ?>"
							>

						</div> -->

						<div class="ppm-form-group">

							<label>Email Address</label>

							<input
								type="email"
								name="user_email"
								value="<?php echo esc_attr( $user->user_email ); ?>"
							>

						</div>

					</div>

					<div class="ppm-form__footer">

						<button
							type="submit"
							name="ppm_save_account"
							class="ppm-btn ppm-btn--primary"
						>
							<i class="fa-solid fa-floppy-disk"></i>
							Save Changes
						</button>

					</div>

				</form>

			</div>

		</div>

	</div>

</div>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const editBtn = document.getElementById('ppm-edit-profile-btn');
    const formBox = document.getElementById('ppm-profile-edit-form');

    if (editBtn && formBox) {

        editBtn.addEventListener('click', function () {

            if (formBox.style.display === 'none') {

                formBox.style.display = 'block';

                formBox.scrollIntoView({
                    behavior: 'smooth'
                });

            } else {

                formBox.style.display = 'none';
            }

        });

    }

});

</script>