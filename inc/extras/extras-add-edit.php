<?php
/**
 * Add / Edit Extra - SaaS Configuration UI
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render and process the Add / Edit Extra form.
 */
function fd_add_extra_tab() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
	}

	$raw_edit_id = isset( $_GET['edit'] ) ? intval( $_GET['edit'] ) : 0;
	$afon_extras = get_option( 'fd_extras', array() );
	if ( ! is_array( $afon_extras ) ) {
		$afon_extras = array();
	}

	$has_valid_edit = ( $raw_edit_id > 0 && isset( $afon_extras[ $raw_edit_id ] ) ) || ( isset( $_GET['edit'] ) && '0' === sanitize_text_field( wp_unslash( $_GET['edit'] ) ) && isset( $afon_extras[0] ) );
	$afon_edit_id   = $has_valid_edit ? $raw_edit_id : null;
	$afon_edit_item = ( null !== $afon_edit_id ) ? $afon_extras[ $afon_edit_id ] : null;

	// Form Processing.
	if ( ! empty( $_POST ) && isset( $_POST['afon_extra_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['afon_extra_nonce'] ) ), 'afon_save_extra' ) ) {
		$afon_name    = isset( $_POST['afon_extra_name'] ) ? sanitize_text_field( wp_unslash( $_POST['afon_extra_name'] ) ) : '';
		$afon_file_id = isset( $_POST['afon_extra_file'] ) ? intval( $_POST['afon_extra_file'] ) : 0;
		$afon_price   = isset( $_POST['afon_extra_price'] ) ? floatval( $_POST['afon_extra_price'] ) : 0.0;

		if ( '' === $afon_name ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Extra name is required.', 'awesome-food-delivery' ) . '</p></div>';
		} else {
			$afon_new_entry = array(
				'name'    => $afon_name,
				'file_id' => ( $afon_file_id > 0 ) ? $afon_file_id : intval( $afon_edit_item['file_id'] ?? 0 ),
				'price'   => $afon_price,
			);

			if ( null !== $afon_edit_id ) {
				$afon_extras[ $afon_edit_id ] = $afon_new_entry;
				echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'Extra updated.', 'awesome-food-delivery' ) . '</p></div>';
			} else {
				$afon_extras[] = $afon_new_entry;
				echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'New extra created.', 'awesome-food-delivery' ) . '</p></div>';
			}

			update_option( 'fd_extras', $afon_extras );
			$afon_edit_item = $afon_new_entry; // Refresh for view.
		}
	}

	$afon_img_url = ( ! empty( $afon_edit_item['file_id'] ) ) ? wp_get_attachment_url( intval( $afon_edit_item['file_id'] ) ) : '';
	$back_url     = add_query_arg(
		array(
			'page' => 'awesome_food_delivery',
			'tab'  => 'extras',
		),
		admin_url( 'admin.php' )
	);
	?>

	<div class="wrap afon-wrap">
		<form method="post" id="afon-extra-config-form">
			<?php wp_nonce_field( 'afon_save_extra', 'afon_extra_nonce' ); ?>
			
			<div class="afon-extra-wrapper">
				
				<div class="afon-conf-card">
					<div class="afon-conf-header">
						<h2><?php echo null !== $afon_edit_id ? esc_html__( 'Edit Extra Settings', 'awesome-food-delivery' ) : esc_html__( 'Create New Extra', 'awesome-food-delivery' ); ?></h2>
					</div>
					
					<div class="afon-conf-body">
						<div class="afon-form-row">
							<label for="afon_extra_name"><?php esc_html_e( 'Extra Name', 'awesome-food-delivery' ); ?></label>
							<input type="text" id="afon_extra_name" name="afon_extra_name" class="afon-input-modern" placeholder="<?php esc_attr_e( 'e.g. Extra Cheese', 'awesome-food-delivery' ); ?>" required value="<?php echo esc_attr( $afon_edit_item['name'] ?? '' ); ?>">
						</div>

						<div class="afon-form-row">
							<label for="afon_extra_price"><?php esc_html_e( 'Price (£)', 'awesome-food-delivery' ); ?></label>
							<input type="number" step="0.01" min="0" id="afon_extra_price" name="afon_extra_price" class="afon-input-modern" required value="<?php echo esc_attr( $afon_edit_item['price'] ?? 0 ); ?>">
						</div>

						<div class="afon-form-row">
							<label><?php esc_html_e( 'Extra Image / Icon', 'awesome-food-delivery' ); ?></label>
							<input type="hidden" name="afon_extra_file" id="afon-extra-file-id" value="<?php echo esc_attr( $afon_edit_item['file_id'] ?? '' ); ?>">
							<div id="afon-extra-dropzone" class="afon-extra-upload">
								<div id="afon-extra-preview">
									<?php if ( $afon_img_url ) : ?>
										<img src="<?php echo esc_url( $afon_img_url ); ?>" alt="<?php esc_attr_e( 'Extra Icon', 'awesome-food-delivery' ); ?>">
										<p class="afon-upload-text"><?php esc_html_e( 'Click to change icon', 'awesome-food-delivery' ); ?></p>
									<?php else : ?>
										<span class="dashicons dashicons-cloud-upload" style="font-size: 40px; width: 40px; height: 40px; color: #ccd0d4;"></span>
										<p style="margin: 10px 0 0; color: #646970; font-weight: 500;"><?php esc_html_e( 'Click to upload extra image', 'awesome-food-delivery' ); ?></p>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="afon-sidebar">
					<div class="afon-summary-box">
						<h3 style="margin-top:0; font-size:14px; text-transform:uppercase; letter-spacing:1px;"><?php esc_html_e( 'Summary', 'awesome-food-delivery' ); ?></h3>
						
						<div class="afon-summary-item">
							<span><?php esc_html_e( 'Status', 'awesome-food-delivery' ); ?></span>
							<strong id="afon-live-status"><?php esc_html_e( 'Active', 'awesome-food-delivery' ); ?></strong>
						</div>
						
						<div class="afon-summary-item">
							<span><?php esc_html_e( 'Price Point', 'awesome-food-delivery' ); ?></span>
							<strong id="afon-live-price">£ <?php echo esc_html( number_format( (float) ( $afon_edit_item['price'] ?? 0 ), 2 ) ); ?></strong>
						</div>
						
						<hr style="border:none; border-top:1px solid #dcdcde; margin: 15px 0;">
						
						<button type="submit" class="afon-btn-save">
							<?php echo null !== $afon_edit_id ? esc_html__( 'Update Extra', 'awesome-food-delivery' ) : esc_html__( 'Save Extra', 'awesome-food-delivery' ); ?>
						</button>
						
						<a href="<?php echo esc_url( $back_url ); ?>" style="display:block; text-align:center; margin-top:15px; color:#646970; text-decoration:none; font-size:13px; font-weight: 500;">
							&larr; <?php esc_html_e( 'Cancel and go back', 'awesome-food-delivery' ); ?>
						</a>
					</div>
				</div>

			</div>
		</form>
	</div>
	<?php
}