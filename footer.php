<?php
/**
 * The template for displaying the footer
 *
 * Contains the closing of the #content div and all content after.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package Awesome_Food_Delivery
 */

?>
<!-- Start Footer
	============================================= -->
	<footer class="bg-dark footer-style-one text-light">
		<div class="container">
			<div class="row">
				<div class="col-lg-3 col-md-6 footer-item mt-50">
					<div class="f-item about">
						<p>
							<?php esc_html_e( 'Welcome to Spice of India, where every dish tells a story of tradition, passion, and the vibrant culture of the East.', 'awesome-food-delivery' ); ?>
						</p>
					</div>
				</div>

				<div class="col-lg-2 col-md-6 mt-50 footer-item">
					<div class="f-item link">
						<h4 class="widget-title"><?php esc_html_e( 'Quick Links', 'awesome-food-delivery' ); ?></h4>
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'menu-2',
								'container'      => false,
								'fallback_cb'    => false,
							)
						);
						?>
					</div>
				</div>

				<div class="col-lg-3 col-md-6 mt-50 footer-item">
					<div class="f-item opening-hours">
						<h4 class="widget-title"><?php esc_html_e( 'Opening Hours', 'awesome-food-delivery' ); ?></h4>
						<ul style="list-style: none; padding: 0; margin: 0; color: #fff;">
							<?php
							$schedule = get_option( 'afd_schedule', array() );
							$days     = array( 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' );

							foreach ( $days as $day ) :
								$data    = ( is_array( $schedule ) && isset( $schedule[ $day ] ) ) ? $schedule[ $day ] : null;
								$is_open = ( $data && ! empty( $data['enabled'] ) );
								$open    = isset( $data['open'] ) ? $data['open'] : '';
								$close   = isset( $data['close'] ) ? $data['close'] : '';
								?>
								<li style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 5px;">
									<span style="font-weight: 600;"><?php echo esc_html( $day ); ?></span>
									<span>
										<?php if ( $is_open ) : ?>
											<?php echo esc_html( $open . ' - ' . $close ); ?>
										<?php else : ?>
											<span style="color: #ef4444;"><?php esc_html_e( 'Closed', 'awesome-food-delivery' ); ?></span>
										<?php endif; ?>
									</span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>

				<div class="col-lg-3 col-md-6 footer-item mt-50 ml-50">
					<div class="f-item contact">
						<h4 class="widget-title"><?php esc_html_e( 'Contact Info', 'awesome-food-delivery' ); ?></h4>
						<ul>
							<?php
							$contact_info = function_exists( 'get_field' ) ? get_field( 'contact_info', 'option' ) : array();
							if ( ! empty( $contact_info ) && is_array( $contact_info ) ) :
								foreach ( $contact_info as $info ) :
									$title       = isset( $info['contact_info_title'] ) ? $info['contact_info_title'] : '';
									$description = isset( $info['contact_info_description'] ) ? $info['contact_info_description'] : '';
									?>
									<li class="wow fadeInUp" style="margin-bottom:15px">
										<div class="content">
											<?php if ( ! empty( $title ) ) : ?>
												<h5 style="margin-bottom: 0; font-size: 15px;"><?php echo esc_html( $title ); ?></h5>
											<?php endif; ?>
											<?php if ( ! empty( $description ) ) : ?>
												<small><?php echo esc_html( $description ); ?></small>
											<?php endif; ?>
										</div>
									</li>
									<?php
								endforeach;
							endif;
							?>
						</ul>
					</div>
				</div>
			</div>

			<!-- Footer Bottom -->
			<div class="footer-bottom">
				<div class="row align-center">
					<div class="col-lg-6">
						<p>
							<?php
							printf(
								/* translators: %s: Current year. */
								esc_html__( '© Copyright %s. All Rights Reserved', 'awesome-food-delivery' ),
								esc_html( gmdate( 'Y' ) )
							);
							?>
						</p>
					</div>
				</div>
			</div>
			<!-- End Footer Bottom -->
		</div>
	</footer>
	<!-- End Footer -->

<?php wp_footer(); ?>

</body>
</html>