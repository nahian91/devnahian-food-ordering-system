<?php
/**
 * Template Name: Contact
 *
 * @package Awesome_Food_Delivery
 */

get_header();
?>

<div class="breadcrumb-area bg-cover text-center text-light" style="background-image: url(<?php echo esc_url( get_template_directory_uri() . '/assets/img/breadcumb.jpg' ); ?>);">
	<div class="container">
		<div class="row">
			<div class="col-lg-12 col-md-12">
				<h1><?php esc_html_e( 'Contact Us', 'awesome-food-delivery' ); ?></h1>
				<ul class="breadcrumb">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><i class="fas fa-home"></i> <?php esc_html_e( 'Home', 'awesome-food-delivery' ); ?></a></li>
					<li><?php esc_html_e( 'Contact Us', 'awesome-food-delivery' ); ?></li>
				</ul>
			</div>
		</div>
	</div>
</div>

<div class="contact-style-one-area default-padding overflow-hidden">
	<div class="container">
		<div class="row align-center">
			<div class="col-lg-6">
				<div class="contact-style-one-info">
					<h2><?php esc_html_e( 'Find Food Lounge', 'awesome-food-delivery' ); ?></h2>
					<p>
						<?php esc_html_e( 'Plan upon yet way get cold spot its week. Almost do am or limits hearts. Resolve parties but why she shewing.', 'awesome-food-delivery' ); ?>
					</p>
					<ul>
						<?php
						$contact_info = function_exists( 'get_field' ) ? get_field( 'contact_info', 'option' ) : array();
						if ( ! empty( $contact_info ) && is_array( $contact_info ) ) :
							foreach ( $contact_info as $info ) :
								$icon_raw   = isset( $info['contact_info_icon'] ) ? $info['contact_info_icon'] : '';
								$icon_class = is_array( $icon_raw ) && ! empty( $icon_raw['value'] ) ? $icon_raw['value'] : ( is_string( $icon_raw ) ? $icon_raw : '' );
								$title      = isset( $info['contact_info_title'] ) ? $info['contact_info_title'] : '';
								$desc       = isset( $info['contact_info_description'] ) ? $info['contact_info_description'] : '';
								?>
								<li class="wow fadeInUp" style="visibility: visible; animation-name: fadeInUp;">
									<div class="icon">
										<i class="<?php echo esc_attr( $icon_class ); ?>"></i>
									</div>
									<div class="content">
										<?php if ( ! empty( $title ) ) : ?>
											<h5 class="title"><?php echo esc_html( $title ); ?></h5>
										<?php endif; ?>
										<?php if ( ! empty( $desc ) ) : ?>
											<a href="#"><?php echo esc_html( $desc ); ?></a>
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
			<div class="col-lg-6">
				<div class="contact-form-style-one">
					<div class="heading text-center">
						<h5 class="sub-title"><?php esc_html_e( 'Keep in touch', 'awesome-food-delivery' ); ?></h5>
						<h2 class="heading"><?php esc_html_e( 'Send us a Message', 'awesome-food-delivery' ); ?></h2>
					</div>
					<form action="<?php echo esc_url( get_template_directory_uri() . '/assets/mail/contact.php' ); ?>" method="POST" class="contact-form">
						<div class="row">
							<div class="col-lg-12">
								<div class="form-group">
									<input class="form-control" id="name" name="name" placeholder="<?php esc_attr_e( 'Name', 'awesome-food-delivery' ); ?>" type="text" required>
									<span class="alert-error"></span>
								</div>
							</div>
						</div>
						<div class="row">
							<div class="col-lg-6">
								<div class="form-group">
									<input class="form-control" id="email" name="email" placeholder="<?php esc_attr_e( 'Email*', 'awesome-food-delivery' ); ?>" type="email" required>
									<span class="alert-error"></span>
								</div>
							</div>
							<div class="col-lg-6">
								<div class="form-group">
									<input class="form-control" id="phone" name="phone" placeholder="<?php esc_attr_e( 'Phone', 'awesome-food-delivery' ); ?>" type="text">
									<span class="alert-error"></span>
								</div>
							</div>
						</div>
						<div class="row">
							<div class="col-lg-12">
								<div class="form-group comments">
									<textarea class="form-control" id="comments" name="comments" placeholder="<?php esc_attr_e( 'Your Message *', 'awesome-food-delivery' ); ?>" required></textarea>
								</div>
							</div>
						</div>
						<div class="row">
							<div class="col-lg-12">
								<button type="submit" name="submit" id="submit">
									<i class="fa fa-paper-plane"></i> <?php esc_html_e( 'Get in Touch', 'awesome-food-delivery' ); ?>
								</button>
							</div>
						</div>
						<!-- Alert Message -->
						<div class="col-lg-12 alert-notification">
							<div id="message" class="alert-msg"></div>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

<?php
get_footer();