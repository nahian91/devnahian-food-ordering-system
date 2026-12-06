<?php
/**
 * Template Name: Reviews
 *
 * @package Awesome_Food_Delivery
 */

get_header();
?>

<div class="breadcrumb-area bg-cover text-center text-light" style="background-image: url(<?php echo esc_url( get_template_directory_uri() . '/assets/img/breadcumb.jpg' ); ?>);">
	<div class="container">
		<div class="row">
			<div class="col-lg-12 col-md-12">
				<h1><?php esc_html_e( 'Reviews', 'awesome-food-delivery' ); ?></h1>
				<ul class="breadcrumb">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><i class="fas fa-home"></i> <?php esc_html_e( 'Home', 'awesome-food-delivery' ); ?></a></li>
					<li><?php esc_html_e( 'Reviews', 'awesome-food-delivery' ); ?></li>
				</ul>
			</div>
		</div>
	</div>
</div>

<!-- Start Testimonial
	============================================= -->
	<div class="testimonial-style-one-area default-padding bg-gray bg-cover text-center" style="background-image: url(<?php echo esc_url( get_template_directory_uri() . '/assets/img/shape/4.jpg' ); ?>);">
		<div class="container">
			<div class="row">
				<?php
				$reviews = function_exists( 'get_field' ) ? get_field( 'reviews', 'option' ) : array();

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
						<div class="col-lg-6">
							<div class="testimonial-style-one-carousel">
								<!-- Additional required wrapper -->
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
												<p><?php echo esc_html( $review_description ); ?></p>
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
							<br><br><br>
							<!-- End Single item -->
						</div>
						<?php
					endforeach;
				endif;
				?>
			</div>
		</div>
	</div>
	<!-- End Testimonial Area -->

<?php
get_footer();