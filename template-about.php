<?php
/**
 * Template Name: About
 *
 * @package Awesome_Food_Delivery
 */

get_header();
?>

<div class="breadcrumb-area bg-cover text-center text-light" style="background-image: url(<?php echo esc_url( get_template_directory_uri() . '/assets/img/breadcumb.jpg' ); ?>);">
	<div class="container">
		<div class="row">
			<div class="col-lg-12 col-md-12">
				<h1><?php esc_html_e( 'About Us', 'awesome-food-delivery' ); ?></h1>
				<ul class="breadcrumb">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><i class="fas fa-home"></i> <?php esc_html_e( 'Home', 'awesome-food-delivery' ); ?></a></li>
					<li><?php esc_html_e( 'About Us', 'awesome-food-delivery' ); ?></li>
				</ul>
			</div>
		</div>
	</div>
</div>

<?php
$has_acf            = function_exists( 'get_field' );
$about_subtitle     = $has_acf ? get_field( 'about_subtitle', 'option' ) : '';
$about_title        = $has_acf ? get_field( 'about_title', 'option' ) : '';
$about_image        = $has_acf ? get_field( 'about_image', 'option' ) : array();
$about_description  = $has_acf ? get_field( 'about_description', 'option' ) : '';
$about_button_title = $has_acf ? get_field( 'about_button_title', 'option' ) : '';
$about_button_text  = $has_acf ? get_field( 'about_button_text', 'option' ) : '';

$about_image_url = '';
if ( is_array( $about_image ) && ! empty( $about_image['url'] ) ) {
	$about_image_url = $about_image['url'];
} elseif ( is_string( $about_image ) ) {
	$about_image_url = $about_image;
}

$clean_phone = $about_button_text ? preg_replace( '/[^0-9+]/', '', $about_button_text ) : '';
?>

	<!-- Start About
	============================================= -->
	<div class="about-style-one-area default-padding">
		<div class="container">
			<div class="row align-center">
				<div class="col-lg-6">
					<div class="thumb-style-one">
						<?php if ( ! empty( $about_image_url ) ) : ?>
							<img class="wow fadeInUp" src="<?php echo esc_url( $about_image_url ); ?>" alt="<?php echo esc_attr( $about_title ); ?>">
						<?php endif; ?>
						<?php if ( ! empty( $about_button_title ) || ! empty( $about_button_text ) ) : ?>
							<div class="contact-card-one wow fadeInLeft" data-wow-delay="200ms">
								<a href="tel:<?php echo esc_attr( $clean_phone ); ?>">
									<div class="icon">
										<i class="fa fa-phone"></i>
									</div>
									<div class="info">
										<span><?php echo esc_html( $about_button_title ); ?></span>
										<h4><?php echo esc_html( $about_button_text ); ?></h4>
									</div>
								</a>
							</div>
						<?php endif; ?>
					</div>
				</div>
				<div class="col-lg-5 offset-lg-1">
					<div class="about-style-one-info">
						<?php if ( ! empty( $about_subtitle ) ) : ?>
							<h4 class="sub-heading"><?php echo esc_html( $about_subtitle ); ?></h4>
						<?php endif; ?>
						<?php if ( ! empty( $about_title ) ) : ?>
							<h2 class="title split-text"><?php echo esc_html( $about_title ); ?></h2>
						<?php endif; ?>
						<?php if ( ! empty( $about_description ) ) : ?>
							<div class="content mt-50">
								<p class="split-text">
									<?php echo nl2br( esc_html( $about_description ) ); ?>
								</p>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- End About -->

<?php
get_footer();