<?php
/**
 * Template Name: Gallery
 *
 * @package Awesome_Food_Delivery
 */

get_header();
?>

<div class="breadcrumb-area bg-cover text-center text-light" style="background-image: url(<?php echo esc_url( get_template_directory_uri() . '/assets/img/breadcumb.jpg' ); ?>);">
	<div class="container">
		<div class="row">
			<div class="col-lg-12 col-md-12">
				<h1><?php esc_html_e( 'Gallery', 'awesome-food-delivery' ); ?></h1>
				<ul class="breadcrumb">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><i class="fas fa-home"></i> <?php esc_html_e( 'Home', 'awesome-food-delivery' ); ?></a></li>
					<li><?php esc_html_e( 'Gallery', 'awesome-food-delivery' ); ?></li>
				</ul>
			</div>
		</div>
	</div>
</div>

<!-- Start Food Gallery
	============================================= -->
	<div class="gallery-style-two-area default-padding">
		<div class="container">
			<div class="row">
				<div class="gallery-content-items">
					<div id="portfolio-grid" class="gallery-items colums-3">
						<?php
						$gallery = function_exists( 'get_field' ) ? get_field( 'gallery', 'option' ) : array();

						if ( ! empty( $gallery ) && is_array( $gallery ) ) :
							foreach ( $gallery as $gal ) :
								$raw_img = isset( $gal['gallery_image'] ) ? $gal['gallery_image'] : '';
								$img_url = '';
								$img_alt = __( 'Gallery Image', 'awesome-food-delivery' );

								if ( is_array( $raw_img ) && ! empty( $raw_img['url'] ) ) {
									$img_url = $raw_img['url'];
									if ( ! empty( $raw_img['alt'] ) ) {
										$img_alt = $raw_img['alt'];
									}
								} elseif ( is_numeric( $raw_img ) ) {
									$img_url = wp_get_attachment_image_url( (int) $raw_img, 'full' );
								} elseif ( is_string( $raw_img ) ) {
									$img_url = $raw_img;
								}

								if ( empty( $img_url ) ) {
									continue;
								}
								?>
								<!-- Single Item -->
								<div class="pf-item wow fadeInUp">
									<div class="gallery-style-one">
										<div class="item">
											<a href="<?php echo esc_url( $img_url ); ?>" class="popup-gallery">
												<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $img_alt ); ?>">
											</a>
										</div>
									</div>
								</div>
								<!-- End Single Item -->
								<?php
							endforeach;
						endif;
						?>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- End Food Gallery -->

<?php
get_footer();