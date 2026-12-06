<?php
/**
 * The header for our theme
 *
 * @package Awesome_Food_Delivery
 */
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

	<?php
	// Only execute on the home page.
	if ( is_front_page() && function_exists( 'get_afd_restaurant_status' ) ) {
		$store_status = get_afd_restaurant_status();

		// Show modal if the store is strictly CLOSED.
		if ( isset( $store_status['status'] ) && 'closed' === $store_status['status'] ) :
			$schedule     = get_option( 'afd_schedule', array() );
			$current_day  = current_datetime()->format( 'D' );
			$day_settings = isset( $schedule[ $current_day ] ) ? $schedule[ $current_day ] : null;
			$is_off_day   = ( ! $day_settings || empty( $day_settings['enabled'] ) );
			$menu_url     = home_url( '/menu/' );
			?>
			<div id="afd-closed-modal" class="afd-modal-overlay">
				<div class="afd-modal-box">
					<div class="afd-modal-header">
						<div class="closed-icon" style="background: #f59e0b;">🕒</div>
						<h2><?php esc_html_e( "We're Currently Closed", 'awesome-food-delivery' ); ?></h2>
					</div>
					<div class="afd-modal-body">
						<?php if ( ! empty( $store_status['message'] ) ) : ?>
							<p class="main-msg"><?php echo nl2br( esc_html( $store_status['message'] ) ); ?></p>
						<?php endif; ?>
						
						<div class="time-info">
							<?php if ( $is_off_day ) : ?>
								<span><?php esc_html_e( 'Status', 'awesome-food-delivery' ); ?></span>
								<p class="off-day-text"><?php esc_html_e( 'Today is our Day Off', 'awesome-food-delivery' ); ?></p>
							<?php else : ?>
								<span><?php esc_html_e( "Today's Operating Hours", 'awesome-food-delivery' ); ?></span>
								<p><?php echo esc_html( $day_settings['open'] ?? '' ); ?> — <?php echo esc_html( $day_settings['close'] ?? '' ); ?></p>
							<?php endif; ?>
						</div>
						
						<p style="font-size: 13px; color: #64748b; margin-top: 15px;">
							<?php echo wp_kses_post( __( 'You can still place a <strong>Pre-Order</strong> for our next opening time!', 'awesome-food-delivery' ) ); ?>
						</p>
					</div>
					<div class="afd-modal-footer" style="display: flex; gap: 10px;">
						<button type="button" onclick="document.getElementById('afd-closed-modal').remove()" class="afd-btn-close" style="background: #e2e8f0; color: #475569; border: none; padding: 10px 15px; border-radius: 8px; cursor: pointer; font-weight: 600;">
							<?php esc_html_e( 'Close', 'awesome-food-delivery' ); ?>
						</button>
						
						<a href="<?php echo esc_url( $menu_url ); ?>" class="afd-btn-preorder" style="background: #ef4444; color: #fff; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: 700; flex-grow: 1; text-align: center;">
							<?php esc_html_e( 'Pre-Order Now', 'awesome-food-delivery' ); ?>
						</a>
					</div>
				</div>
			</div>
			<?php
		endif;
	}
	?>

	<div class="top-bar-area top-bar-style-one bg-theme text-light">
		<div class="container">
			<div class="row align-center">
				<div class="col-lg-7">
					<?php
					$header_phone = function_exists( 'get_field' ) ? get_field( 'header_phone', 'option' ) : '';
					$header_email = function_exists( 'get_field' ) ? get_field( 'header_email', 'option' ) : '';
					$clean_phone  = $header_phone ? preg_replace( '/[^0-9+]/', '', $header_phone ) : '';
					?>
					<ul class="item-flex">
						<?php if ( ! empty( $header_phone ) ) : ?>
							<li>
								<a href="tel:<?php echo esc_attr( $clean_phone ); ?>">
									<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/icon/10.png' ); ?>" alt="<?php esc_attr_e( 'Phone Icon', 'awesome-food-delivery' ); ?>">
									<?php esc_html_e( 'Phone:', 'awesome-food-delivery' ); ?> <?php echo esc_html( $header_phone ); ?>
								</a>
							</li>
						<?php endif; ?>
						<?php if ( ! empty( $header_email ) ) : ?>
							<li>
								<a href="mailto:<?php echo esc_attr( sanitize_email( $header_email ) ); ?>">
									<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/icon/11.png' ); ?>" alt="<?php esc_attr_e( 'Email Icon', 'awesome-food-delivery' ); ?>">
									<?php esc_html_e( 'Email:', 'awesome-food-delivery' ); ?> <?php echo esc_html( $header_email ); ?>
								</a>
							</li>
						<?php endif; ?>
					</ul>
				</div>
				<div class="col-lg-5 text-end">
					<div class="social">
						<?php
						$header_socials = function_exists( 'get_field' ) ? get_field( 'header_socials', 'option' ) : array();
						if ( ! empty( $header_socials ) && is_array( $header_socials ) ) :
							?>
							<ul>
								<?php
								foreach ( $header_socials as $social ) :
									$icon_data  = isset( $social['header_social_icon'] ) ? $social['header_social_icon'] : array();
									$icon_class = is_array( $icon_data ) && ! empty( $icon_data['value'] ) ? $icon_data['value'] : ( is_string( $icon_data ) ? $icon_data : '' );
									$url        = isset( $social['header_social_icon_url'] ) ? $social['header_social_icon_url'] : '';
									if ( empty( $url ) ) {
										continue;
									}
									?>
									<li>
										<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer">
											<span class="dashicons <?php echo esc_attr( $icon_class ); ?>"></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>

	<header>
		<nav class="navbar mobile-sidenav navbar-sticky navbar-default validnavs dark on no-full">
			<div class="container d-flex justify-content-between align-items-center">
				<div class="navbar-header">
					<button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navbar-menu" aria-label="<?php esc_attr_e( 'Toggle navigation', 'awesome-food-delivery' ); ?>">
						<i class="fa fa-bars"></i>
					</button>
					<a class="navbar-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
						<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo.png' ); ?>" class="regular-img logo" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					</a>
				</div>

				<div class="collapse navbar-collapse" id="navbar-menu">
					<div class="navbar-mobile-header d-lg-none">
						<button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navbar-menu" aria-label="<?php esc_attr_e( 'Close navigation', 'awesome-food-delivery' ); ?>">
							<i class="fa fa-times"></i>
						</button>
					</div>

					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'menu-1',
							'menu_class'     => 'nav navbar-nav navbar-right',
							'container'      => false,
							'fallback_cb'    => false,
						)
					);
					?>
				</div>

				<div class="attr-right">
					<ul class="attr-nav-flex">
						<li class="cart-icon-wrapper">
							<a href="<?php echo esc_url( home_url( '/checkout/' ) ); ?>">
								<i class="fas fa-shopping-basket"></i>
								<span id="header-cart-count">0</span>
							</a>
						</li>
						<li>
							<?php if ( is_user_logged_in() ) : ?>
								<a href="<?php echo esc_url( home_url( '/account/' ) ); ?>">
									<i class="fas fa-user-circle"></i>
									<span class="user-welcome-text d-none d-lg-inline">
										<?php
										printf(
											/* translators: %s: Current user's display name. */
											esc_html__( 'Hi, %s', 'awesome-food-delivery' ),
											esc_html( wp_get_current_user()->display_name )
										);
										?>
									</span>
								</a>
							<?php else : ?>
								<a href="<?php echo esc_url( home_url( '/login/' ) ); ?>">
									<i class="fas fa-user-lock"></i> <span class="d-none d-lg-inline"><?php esc_html_e( 'Sign In', 'awesome-food-delivery' ); ?></span>
								</a>
							<?php endif; ?>
						</li>
					</ul>
				</div>
			</div>
		</nav>
	</header>

	<script>
	function syncHeaderCart() {
		try {
			const cart = JSON.parse(localStorage.getItem('fd_cart_save')) || [];
			const count = Array.isArray(cart) ? cart.reduce((total, item) => total + (Number(item.qty) || 0), 0) : 0;
			const badge = document.getElementById('header-cart-count');
			if (badge) {
				badge.innerText = count;
				badge.style.display = count > 0 ? 'block' : 'none';
			}
		} catch (e) {
			console.error("Cart sync error", e);
		}
	}
	document.addEventListener('DOMContentLoaded', syncHeaderCart);
	window.addEventListener('storage', syncHeaderCart);
	</script>