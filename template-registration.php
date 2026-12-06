<?php
/**
 * Template Name: Advanced Registration
 *
 * @package Awesome_Food_Delivery
 */

if ( is_user_logged_in() ) {
	wp_safe_redirect( home_url( '/checkout/' ) );
	exit;
}

$errors = array();

if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['fd_register_nonce'] ) ) {
	if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fd_register_nonce'] ) ), 'fd_user_register' ) ) {

		$username    = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ), true ) : '';
		$email       = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$password    = isset( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
		$full_name   = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';

		// UK Phone Validation Logic.
		$phone_raw   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$phone       = preg_replace( '/[^0-9]/', '', $phone_raw );

		// New Address Fields.
		$flat_no     = isset( $_POST['flat_no'] ) ? sanitize_text_field( wp_unslash( $_POST['flat_no'] ) ) : '';
		$building    = isset( $_POST['building'] ) ? sanitize_text_field( wp_unslash( $_POST['building'] ) ) : '';
		$door_no     = isset( $_POST['door_no'] ) ? sanitize_text_field( wp_unslash( $_POST['door_no'] ) ) : '';
		$road_name   = isset( $_POST['road_name'] ) ? sanitize_text_field( wp_unslash( $_POST['road_name'] ) ) : '';
		$address_gen = isset( $_POST['address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['address'] ) ) : '';

		// Postcode Logic - Normalize (Upper case, no spaces).
		$postcode_raw  = isset( $_POST['postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) : '';
		$postcode      = strtoupper( str_replace( ' ', '', $postcode_raw ) );
		$allowed_zones = array( 'EN3', 'EN1', 'EN2', 'EN8', 'N9', 'EN7' );

		// Validation.
		if ( empty( $username ) ) {
			$errors[] = __( 'Username is required.', 'awesome-food-delivery' );
		} elseif ( username_exists( $username ) ) {
			$errors[] = __( 'Username already taken.', 'awesome-food-delivery' );
		}

		if ( ! is_email( $email ) ) {
			$errors[] = __( 'Please enter a valid email.', 'awesome-food-delivery' );
		} elseif ( email_exists( $email ) ) {
			$errors[] = __( 'This email is already registered.', 'awesome-food-delivery' );
		}

		if ( strlen( $password ) < 6 ) {
			$errors[] = __( 'Password must be at least 6 characters.', 'awesome-food-delivery' );
		}

		// Phone Validation.
		if ( empty( $phone ) ) {
			$errors[] = __( 'Phone number is required.', 'awesome-food-delivery' );
		} elseif ( 11 !== strlen( $phone ) ) {
			$errors[] = __( 'UK Phone number must be exactly 11 digits.', 'awesome-food-delivery' );
		} elseif ( '0' !== substr( $phone, 0, 1 ) ) {
			$errors[] = __( 'UK Phone number must start with 0.', 'awesome-food-delivery' );
		}

		// Postcode Validation Logic.
		$is_allowed = false;
		foreach ( $allowed_zones as $zone ) {
			if ( 0 === strpos( $postcode, $zone ) ) {
				$is_allowed = true;
				break;
			}
		}

		if ( empty( $postcode ) ) {
			$errors[] = __( 'Postcode is required.', 'awesome-food-delivery' );
		} elseif ( ! $is_allowed ) {
			$errors[] = __( 'Sorry, we do not deliver to this postcode area.', 'awesome-food-delivery' );
		} elseif ( strlen( $postcode ) < 5 || strlen( $postcode ) > 7 ) {
			$errors[] = __( 'Please enter a valid UK postcode (e.g., EN3 1AA).', 'awesome-food-delivery' );
		}

		if ( empty( $errors ) ) {
			$user_id = wp_create_user( $username, $password, $email );

			if ( ! is_wp_error( $user_id ) ) {
				wp_update_user(
					array(
						'ID'           => $user_id,
						'display_name' => $full_name,
						'first_name'   => $full_name,
					)
				);

				update_user_meta( $user_id, 'billing_phone', $phone );
				update_user_meta( $user_id, 'billing_postcode', $postcode );

				$full_address_string = "Flat $flat_no, $building, Door $door_no, $road_name. $address_gen";
				update_user_meta( $user_id, 'billing_address_1', $full_address_string );

				update_user_meta( $user_id, 'fd_flat_no', $flat_no );
				update_user_meta( $user_id, 'fd_building', $building );
				update_user_meta( $user_id, 'fd_door_no', $door_no );
				update_user_meta( $user_id, 'fd_road_name', $road_name );
				update_user_meta( $user_id, 'fd_user_phone', $phone );
				update_user_meta( $user_id, 'fd_user_postcode', $postcode );

				wp_set_current_user( $user_id );
				wp_set_auth_cookie( $user_id, false, is_ssl() );

				wp_safe_redirect( home_url( '/checkout/' ) );
				exit;
			} else {
				$errors[] = $user_id->get_error_message();
			}
		}
	} else {
		$errors[] = __( 'Session expired. Please refresh the page and try again.', 'awesome-food-delivery' );
	}
}

get_header();
?>

<style>
	.reg-wrapper { background: #f4f7f6; padding: 60px 0; min-height: 80vh; }
	.reg-card { background: #fff; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); overflow: hidden; }
	.reg-info-side { background: #d63638; color: #fff; padding: 40px; display: flex; flex-direction: column; justify-content: center; }
	.reg-form-side { padding: 40px; }
	.form-label { font-weight: 600; color: #444; font-size: 13px; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.5px; }
	.form-control { height: 45px; border-radius: 8px; border: 1px solid #ddd; padding: 10px 15px; width: 100%; transition: 0.3s; font-size: 15px; }
	.form-control:focus { border-color: #d63638; box-shadow: 0 0 0 3px rgba(214, 54, 56, 0.1); outline: none; }
	.reg-btn { background: #d63638; color: #fff; border: none; width: 100%; padding: 15px; border-radius: 10px; font-weight: 700; font-size: 16px; margin-top: 20px; transition: 0.3s; cursor: pointer; }
	.reg-btn:hover { background: #b52a2c; transform: translateY(-2px); }
	.reg-btn:disabled { background: #ccc; cursor: not-allowed; transform: none; }
	textarea.form-control { height: auto; }
	#pc-live-error { color: #d63638; font-size: 11px; font-weight: 700; margin-top: 5px; display: none; }
</style>

<div class="reg-wrapper">
	<div class="container">
		<div class="row justify-content-center">
			<div class="col-lg-11">
				<div class="reg-card">
					<div class="row g-0">
						<div class="col-md-4 reg-info-side d-none d-md-flex">
							<h3 class="text-white"><?php esc_html_e( 'Join Us!', 'awesome-food-delivery' ); ?></h3>
							<p class="text-white"><?php esc_html_e( 'Get your UK food delivery faster by saving your details with us.', 'awesome-food-delivery' ); ?></p>
							<ul class="mt-4 list-unstyled">
								<li class="mb-2"><i class="fas fa-check-circle me-2"></i> <?php esc_html_e( 'Standard 11-digit UK Security', 'awesome-food-delivery' ); ?></li>
								<li class="mb-2"><i class="fas fa-check-circle me-2"></i> <?php esc_html_e( 'Postcode Validated Delivery', 'awesome-food-delivery' ); ?></li>
								<li class="mb-2"><i class="fas fa-check-circle me-2"></i> <?php esc_html_e( 'Door-to-Door Tracking', 'awesome-food-delivery' ); ?></li>
							</ul>
						</div>
						
						<div class="col-md-8 reg-form-side">
							<h2 class="mb-4" style="font-weight: 800;"><?php esc_html_e( 'Register Account', 'awesome-food-delivery' ); ?></h2>
							
							<?php if ( ! empty( $errors ) ) : ?>
								<div class="alert alert-danger mb-4" style="border-left: 4px solid #d63638; background: #fff5f5;">
									<?php foreach ( $errors as $error ) : ?>
										<p class="m-0 mb-1" style="color:#d63638; font-size:13px;">• <?php echo wp_kses_post( $error ); ?></p>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>

							<form method="post" id="registrationForm">
								<?php wp_nonce_field( 'fd_user_register', 'fd_register_nonce' ); ?>
								
								<div class="row">
									<div class="col-md-6 mb-3">
										<label class="form-label"><?php esc_html_e( 'Full Name', 'awesome-food-delivery' ); ?></label>
										<input type="text" name="full_name" class="form-control" placeholder="<?php esc_attr_e( 'e.g. John Smith', 'awesome-food-delivery' ); ?>" value="<?php echo isset( $_POST['full_name'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) ) : ''; ?>" required>
									</div>
									<div class="col-md-6 mb-3">
										<label class="form-label"><?php esc_html_e( 'Phone Number', 'awesome-food-delivery' ); ?></label>
										<input 
											type="tel" 
											name="phone" 
											class="form-control" 
											placeholder="07123456789" 
											maxlength="11"
											pattern="^0[0-9]{10}$"
											oninput="this.value = this.value.replace(/[^0-9]/g, '');"
											value="<?php echo isset( $_POST['phone'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['phone'] ) ) ) : ''; ?>"
											required
										>
									</div>
								</div>

								<div class="row">
									<div class="col-md-6 mb-3">
										<label class="form-label"><?php esc_html_e( 'Username', 'awesome-food-delivery' ); ?></label>
										<input type="text" name="username" class="form-control" placeholder="johndoe123" value="<?php echo isset( $_POST['username'] ) ? esc_attr( sanitize_user( wp_unslash( $_POST['username'] ), true ) ) : ''; ?>" required>
									</div>
									<div class="col-md-6 mb-3">
										<label class="form-label"><?php esc_html_e( 'Email Address', 'awesome-food-delivery' ); ?></label>
										<input type="email" name="email" class="form-control" placeholder="john@example.com" value="<?php echo isset( $_POST['email'] ) ? esc_attr( sanitize_email( wp_unslash( $_POST['email'] ) ) ) : ''; ?>" required>
									</div>
								</div>

								<hr class="my-4">
								<h6 class="mb-3"><?php esc_html_e( 'Delivery Address', 'awesome-food-delivery' ); ?></h6>

								<div class="row">
									<div class="col-md-4 mb-3">
										<label class="form-label"><?php esc_html_e( 'Flat No.', 'awesome-food-delivery' ); ?></label>
										<input type="text" name="flat_no" class="form-control" placeholder="4B" value="<?php echo isset( $_POST['flat_no'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['flat_no'] ) ) ) : ''; ?>" required>
									</div>
									<div class="col-md-4 mb-3">
										<label class="form-label"><?php esc_html_e( 'Building Name', 'awesome-food-delivery' ); ?></label>
										<input type="text" name="building" class="form-control" placeholder="Skyline Tower" value="<?php echo isset( $_POST['building'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['building'] ) ) ) : ''; ?>" required>
									</div>
									<div class="col-md-4 mb-3">
										<label class="form-label"><?php esc_html_e( 'Door / House No.', 'awesome-food-delivery' ); ?></label>
										<input type="text" name="door_no" class="form-control" placeholder="10" value="<?php echo isset( $_POST['door_no'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['door_no'] ) ) ) : ''; ?>" required>
									</div>
								</div>

								<div class="row">
									<div class="col-md-8 mb-3">
										<label class="form-label"><?php esc_html_e( 'Road Name', 'awesome-food-delivery' ); ?></label>
										<input type="text" name="road_name" class="form-control" placeholder="High Street" value="<?php echo isset( $_POST['road_name'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['road_name'] ) ) ) : ''; ?>" required>
									</div>
									<div class="col-md-4 mb-3">
										<label class="form-label"><?php esc_html_e( 'UK Postcode', 'awesome-food-delivery' ); ?></label>
										<input type="text" id="regPostcode" name="postcode" class="form-control" placeholder="EN3 1AA" style="text-transform:uppercase" value="<?php echo isset( $_POST['postcode'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) ) : ''; ?>" required>
										<div id="pc-live-error"></div>
									</div>
								</div>

								<div class="mb-3">
									<label class="form-label"><?php esc_html_e( 'Delivery Instructions', 'awesome-food-delivery' ); ?></label>
									<textarea name="address" class="form-control" rows="2" placeholder="<?php esc_attr_e( 'e.g. Leave by the red gate...', 'awesome-food-delivery' ); ?>"><?php echo isset( $_POST['address'] ) ? esc_textarea( wp_unslash( $_POST['address'] ) ) : ''; ?></textarea>
								</div>

								<div class="mb-3">
									<label class="form-label"><?php esc_html_e( 'Password', 'awesome-food-delivery' ); ?></label>
									<input type="password" name="password" class="form-control" placeholder="••••••••" required>
								</div>

								<button type="submit" id="regSubmitBtn" class="reg-btn"><?php esc_html_e( 'Create My Account', 'awesome-food-delivery' ); ?></button>
							</form>

							<div class="text-center mt-4">
								<span class="text-muted"><?php esc_html_e( 'Already have an account?', 'awesome-food-delivery' ); ?></span> 
								<a href="<?php echo esc_url( home_url( '/login/' ) ); ?>" style="color: #d63638; font-weight: 700; text-decoration: none;"><?php esc_html_e( 'Login here', 'awesome-food-delivery' ); ?></a>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
jQuery(document).ready(function($) {
	$('#regPostcode').on('input', function() {
		const $el = $(this);
		const $err = $('#pc-live-error');
		const $btn = $('#regSubmitBtn');
		
		// Normalize: Uppercase and remove all spaces.
		const val = $el.val().trim().toUpperCase().replace(/\s+/g, '');
		const allowed = ['EN3', 'EN1', 'EN2', 'EN8', 'N9', 'EN7'];
		
		if (val === "") {
			$el.css('border-color', ''); 
			$err.hide(); 
			$btn.prop('disabled', false);
			return;
		}

		const startMatch = allowed.some(p => val.startsWith(p));
		
		if (!startMatch) {
			$el.css('border-color', '#d63638');
			$err.text('<?php echo esc_js( __( 'We do not deliver to this area.', 'awesome-food-delivery' ) ); ?>').show();
			$btn.prop('disabled', true);
		} else if (val.length < 5 || val.length > 7) {
			$el.css('border-color', '#d63638');
			$err.text('<?php echo esc_js( __( 'Must be a valid UK postcode (e.g. EN3 1AA).', 'awesome-food-delivery' ) ); ?>').show();
			$btn.prop('disabled', true);
		} else {
			$el.css('border-color', '#10b981'); 
			$err.hide();
			$btn.prop('disabled', false);
		}
	});
});
</script>

<?php
get_footer();