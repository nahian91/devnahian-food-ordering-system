<?php
/**
 * Template Name: Login
 *
 * @package Awesome_Food_Delivery
 */

// 1. If already logged in, send to account (Must run before get_header()).
if ( is_user_logged_in() ) {
	wp_safe_redirect( home_url( '/account/' ) );
	exit;
}

// 2. Handle login submission (Must run before get_header() so cookies & redirect headers work properly).
$login_error = '';
if ( isset( $_POST['fd_login_submit'] ) ) {

	if ( ! isset( $_POST['fd_login_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fd_login_nonce'] ) ), 'fd_login_action' ) ) {
		$login_error = __( 'Session expired. Please refresh the page and try again.', 'awesome-food-delivery' );
	} else {
		// Capture the redirect URL safely.
		$redirect_to = isset( $_GET['redirect_to'] )
			? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) )
			: home_url( '/account/' );

		$creds = array(
			'user_login'    => isset( $_POST['fd_email'] ) ? sanitize_text_field( wp_unslash( $_POST['fd_email'] ) ) : '',
			'user_password' => isset( $_POST['fd_password'] ) ? wp_unslash( $_POST['fd_password'] ) : '',
			'remember'      => isset( $_POST['fd_remember'] ),
		);

		$user = wp_signon( $creds, is_ssl() );

		if ( is_wp_error( $user ) ) {
			$login_error = __( 'Invalid email or password. Please try again.', 'awesome-food-delivery' );
		} else {
			wp_safe_redirect( $redirect_to );
			exit;
		}
	}
}

get_header();
?>

<style>
	.auth-wrapper { background: #f4f7f6; padding: 60px 0; min-height: 80vh; }
	.auth-card { background: #fff; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); overflow: hidden; }
	.auth-info-side { background: #d63638; color: #fff; padding: 40px; display: flex; flex-direction: column; justify-content: center; }
	.auth-form-side { padding: 50px; }
	
	.form-label { font-weight: 600; color: #444; font-size: 14px; margin-bottom: 8px; display: block; }
	.form-control { height: 50px; border-radius: 10px; border: 1px solid #ddd; padding: 10px 15px; width: 100%; transition: 0.3s; }
	.form-control:focus { border-color: #d63638; box-shadow: 0 0 0 3px rgba(214, 54, 56, 0.1); outline: none; }
	
	.auth-btn { background: #d63638; color: #fff; border: none; width: 100%; padding: 15px; border-radius: 10px; font-weight: 700; font-size: 17px; margin-top: 10px; transition: 0.3s; cursor: pointer; }
	.auth-btn:hover { background: #b52a2c; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(214, 54, 56, 0.3); }
	
	/* Guest Checkout Button */
	.guest-btn { background: #fff; color: #333; border: 2px solid #ddd; width: 100%; padding: 12px; border-radius: 10px; font-weight: 700; font-size: 15px; margin-top: 15px; transition: 0.3s; cursor: pointer; text-decoration: none; display: inline-block; text-align: center; }
	.guest-btn:hover { background: #f9f9f9; border-color: #bbb; }

	.alert-custom { border-left: 4px solid #d63638; background: #fff5f5; color: #d63638; padding: 15px; border-radius: 8px; font-size: 14px; }
	.hr-text { display: flex; align-items: center; text-align: center; color: #aaa; margin: 30px 0; font-size: 13px; }
	.hr-text::before, .hr-text::after { content: ''; flex: 1; border-bottom: 1px solid #eee; }
	.hr-text:not(:empty)::before { margin-right: .5em; }
	.hr-text:not(:empty)::after { margin-left: .5em; }
</style>

<div class="auth-wrapper">
	<div class="container">
		<div class="row justify-content-center">
			<div class="col-lg-10">
				<div class="auth-card">
					<div class="row g-0">
						
						<div class="col-md-5 auth-info-side d-none d-md-flex">
							<div class="text-center w-100">
								<i class="fas fa-utensils mb-4" style="font-size: 60px; opacity: 0.8;"></i>
							</div>
							<h3 class="text-white"><?php esc_html_e( 'Welcome Back!', 'awesome-food-delivery' ); ?></h3>
							<p class="text-white"><?php esc_html_e( 'Log in to access your saved addresses, track live orders, and enjoy your favorite meals.', 'awesome-food-delivery' ); ?></p>
							<ul class="mt-4 list-unstyled">
								<li class="mb-2"><i class="fas fa-history me-2"></i> <?php esc_html_e( 'View Order History', 'awesome-food-delivery' ); ?></li>
								<li class="mb-2"><i class="fas fa-heart me-2"></i> <?php esc_html_e( 'Fast Checkout', 'awesome-food-delivery' ); ?></li>
								<li class="mb-2"><i class="fas fa-percentage me-2"></i> <?php esc_html_e( 'Member-only Deals', 'awesome-food-delivery' ); ?></li>
							</ul>
						</div>
						
						<div class="col-md-7 auth-form-side">
							<h2 class="mb-2" style="font-weight: 800; color: #333;"><?php esc_html_e( 'Login', 'awesome-food-delivery' ); ?></h2>
							<p class="text-muted mb-4"><?php esc_html_e( 'Good to see you again! Please enter your details.', 'awesome-food-delivery' ); ?></p>
							
							<?php if ( ! empty( $login_error ) ) : ?>
								<div class="alert-custom mb-4">
									<i class="fas fa-exclamation-circle me-2"></i> <?php echo esc_html( $login_error ); ?>
								</div>
							<?php endif; ?>

							<form method="post">
								<?php wp_nonce_field( 'fd_login_action', 'fd_login_nonce' ); ?>
								<div class="mb-3">
									<label class="form-label"><?php esc_html_e( 'Username or Email', 'awesome-food-delivery' ); ?></label>
									<input type="text" name="fd_email" class="form-control" placeholder="<?php esc_attr_e( 'Enter your email', 'awesome-food-delivery' ); ?>" value="<?php echo isset( $_POST['fd_email'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['fd_email'] ) ) ) : ''; ?>" required>
								</div>

								<div class="mb-3">
									<div class="d-flex justify-content-between">
										<label class="form-label"><?php esc_html_e( 'Password', 'awesome-food-delivery' ); ?></label>
										<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" style="font-size: 13px; color: #d63638; text-decoration: none;"><?php esc_html_e( 'Forgot?', 'awesome-food-delivery' ); ?></a>
									</div>
									<input type="password" name="fd_password" class="form-control" placeholder="••••••••" required>
								</div>

								<div class="mb-4">
									<div class="form-check">
										<input class="form-check-input" type="checkbox" name="fd_remember" id="fd_remember" <?php checked( isset( $_POST['fd_remember'] ) ); ?>>
										<label class="form-check-label text-muted" for="fd_remember" style="font-size: 14px; cursor: pointer;">
											<?php esc_html_e( 'Keep me logged in', 'awesome-food-delivery' ); ?>
										</label>
									</div>
								</div>

								<button type="submit" name="fd_login_submit" class="auth-btn"><?php esc_html_e( 'Sign In', 'awesome-food-delivery' ); ?></button>
							</form>

							<div class="hr-text"><?php esc_html_e( 'OR', 'awesome-food-delivery' ); ?></div>
							
							<div class="text-center">
								<a href="<?php echo esc_url( home_url( '/checkout/' ) ); ?>" class="guest-btn">
									<i class="fas fa-shopping-basket me-2"></i> <?php esc_html_e( 'Continue as Guest', 'awesome-food-delivery' ); ?>
								</a>
								<p class="text-muted mt-3" style="font-size: 13px;"><?php esc_html_e( 'No account needed to place an order.', 'awesome-food-delivery' ); ?></p>
							</div>

							<div class="text-center mt-5" style="border-top: 1px solid #eee; padding-top: 20px;">
								<p class="text-muted mb-0"><?php esc_html_e( "Don't have an account yet?", 'awesome-food-delivery' ); ?></p> 
								<a href="<?php echo esc_url( home_url( '/registration/' ) ); ?>" style="color: #d63638; font-weight: 700; text-decoration: none; font-size: 16px;"><?php esc_html_e( 'Create Account Now', 'awesome-food-delivery' ); ?></a>
							</div>
						</div>

					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<?php
get_footer();