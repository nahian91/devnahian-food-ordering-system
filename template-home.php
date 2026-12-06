<?php
/**
 * Template Name: Home
 *
 * @package Awesome_Food_Delivery
 */

get_header();
?>

<div class="banner-area banner-style-two navigation-circle navigation-dark overflow-hidden">
	<div class="banner-fade swiper">
		<div class="swiper-wrapper">

			<?php
			$has_acf      = function_exists( 'get_field' );
			$home_banners = $has_acf ? get_field( 'home_banner', 'option' ) : array();

			if ( ! empty( $home_banners ) && is_array( $home_banners ) ) :
				foreach ( $home_banners as $banner ) :
					$title       = isset( $banner['home_banner_title'] ) ? $banner['home_banner_title'] : '';
					$subtitle    = isset( $banner['home_banner_subtitle'] ) ? $banner['home_banner_subtitle'] : '';
					$description = isset( $banner['home_banner_description'] ) ? $banner['home_banner_description'] : '';
					$button_text = isset( $banner['home_banner_button_text'] ) ? $banner['home_banner_button_text'] : '';
					$button_url  = isset( $banner['home_banner_button_url'] ) ? $banner['home_banner_button_url'] : '';
					$raw_img     = isset( $banner['home_banner_image'] ) ? $banner['home_banner_image'] : '';

					$image_url = '';
					if ( is_array( $raw_img ) && ! empty( $raw_img['url'] ) ) {
						$image_url = $raw_img['url'];
					} elseif ( is_numeric( $raw_img ) ) {
						$image_url = wp_get_attachment_image_url( (int) $raw_img, 'full' );
					} elseif ( is_string( $raw_img ) ) {
						$image_url = $raw_img;
					}
					?>

					<div class="swiper-slide">
						<div class="container">
							<div class="content">
								<div class="row align-center">
									<div class="col-lg-6">
										<?php if ( ! empty( $title ) ) : ?>
											<h2><?php echo esc_html( $title ); ?></h2>
										<?php endif; ?>
										<?php if ( ! empty( $subtitle ) ) : ?>
											<h4><?php echo wp_kses_post( $subtitle ); ?></h4>
										<?php endif; ?>
										<?php if ( ! empty( $description ) ) : ?>
											<p><?php echo esc_html( $description ); ?></p>
										<?php endif; ?>
										
										<?php if ( ! empty( $button_url ) ) : ?>
											<div class="button mt-40">
												<a class="btn btn-theme btn-md animation" href="<?php echo esc_url( $button_url ); ?>">
													<?php echo esc_html( ! empty( $button_text ) ? $button_text : __( 'Order Now', 'awesome-food-delivery' ) ); ?>
												</a>
											</div>
										<?php endif; ?>
									</div>
									<div class="col-lg-6">
										<div class="thumb">
											<?php if ( ! empty( $image_url ) ) : ?>
												<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $title ); ?>">
											<?php endif; ?>
											<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/shape/1.png' ); ?>" alt="<?php esc_attr_e( 'Shape', 'awesome-food-delivery' ); ?>">
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
					<?php
				endforeach;
			endif;
			?>

		</div>

		<div class="swiper-nav-left">
			<div class="swiper-button-prev"></div>
			<div class="swiper-button-next"></div>
		</div>

	</div>
</div>

<?php echo do_shortcode( '[fd_food_items]' ); ?>

<?php // echo do_shortcode( '[food_categories]' ); ?>

<div class="testimonial-style-one-area default-padding bg-gray bg-cover text-center" style="background-image: url(<?php echo esc_url( get_template_directory_uri() . '/assets/img/shape/4.jpg' ); ?>);">
	<div class="container">
		<div class="row">
			<div class="col-lg-8 offset-lg-2">
				<div class="testimonial-style-one-carousel swiper">
					<div class="swiper-wrapper">
						
						<?php
						$reviews = $has_acf ? get_field( 'reviews', 'option' ) : array();
						if ( ! empty( $reviews ) && is_array( $reviews ) ) :
							foreach ( $reviews as $review ) :
								$review_title       = isset( $review['review_title'] ) ? $review['review_title'] : '';
								$review_description = isset( $review['review_description'] ) ? $review['review_description'] : '';
								$raw_rev_img        = isset( $review['review_image'] ) ? $review['review_image'] : '';

								$review_image = '';
								if ( is_array( $raw_rev_img ) && ! empty( $raw_rev_img['url'] ) ) {
									$review_image = $raw_rev_img['url'];
								} elseif ( is_numeric( $raw_rev_img ) ) {
									$review_image = wp_get_attachment_image_url( (int) $raw_rev_img, 'thumbnail' );
								} elseif ( is_string( $raw_rev_img ) ) {
									$review_image = $raw_rev_img;
								}
								?>
								<div class="swiper-slide">
									<div class="testimonial-style-one">
										<div class="item">
											<div class="content">
												<div class="tm-review">
													<i class="fas fa-star"></i>
													<i class="fas fa-star"></i>
													<i class="fas fa-star"></i>
													<i class="fas fa-star"></i>
													<i class="fas fa-star"></i>
												</div>
												<?php if ( ! empty( $review_title ) ) : ?>
													<div class="provider">
														<h4><?php echo esc_html( $review_title ); ?></h4>
													</div>
												<?php endif; ?>
												<?php if ( ! empty( $review_description ) ) : ?>
													<p>
														"<?php echo esc_html( $review_description ); ?>"
													</p>
												<?php endif; ?>
												<?php if ( ! empty( $review_image ) ) : ?>
													<div class="tm-proivder-thumb">
														<img src="<?php echo esc_url( $review_image ); ?>" alt="<?php echo esc_attr( $review_title ); ?>">
														<img src="<?php echo esc_url( $review_image ); ?>" alt="<?php echo esc_attr( $review_title ); ?>">
													</div>
												<?php endif; ?>
											</div>
										</div>
									</div>
								</div>
								<?php
							endforeach;
						endif;
						?>

					</div>

					<div class="testimonial-pagination">
						<div class="swiper-pagination"></div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<?php
get_footer();