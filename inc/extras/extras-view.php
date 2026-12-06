<?php
/**
 * View Extra Details - Restaurant Red SaaS UI
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the details view for a single extra item.
 *
 * @param int|string $afon_item_id Extra item index/ID in `fd_extras` option.
 */
function fd_view_extra_tab( $afon_item_id ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
	}

	$afon_extras = get_option( 'fd_extras', array() );
	if ( ! is_array( $afon_extras ) || ! isset( $afon_extras[ $afon_item_id ] ) || ! is_array( $afon_extras[ $afon_item_id ] ) ) {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Topping resource not found.', 'awesome-food-delivery' ) . '</p></div>';
		return;
	}

	$afon_item    = $afon_extras[ $afon_item_id ];
	$afon_name    = isset( $afon_item['name'] ) ? (string) $afon_item['name'] : '';
	$afon_img_id  = ! empty( $afon_item['file_id'] ) ? intval( $afon_item['file_id'] ) : 0;
	$afon_img_url = $afon_img_id > 0 ? wp_get_attachment_url( $afon_img_id ) : '';

	$edit_url = add_query_arg(
		array(
			'page' => 'awesome_food_delivery',
			'tab'  => 'extras',
			'sub'  => 'add',
			'edit' => $afon_item_id,
		),
		admin_url( 'admin.php' )
	);

	$back_url = add_query_arg(
		array(
			'page' => 'awesome_food_delivery',
			'tab'  => 'extras',
			'sub'  => 'all',
		),
		admin_url( 'admin.php' )
	);
	?>

	<div class="wrap afon-wrap">
		<div class="afon-extra-wrapper">
			
			<div class="afon-conf-card">
				<div class="afon-view-header">
					<h2>
						<?php
						printf(
							/* translators: %s: Extra item display name. */
							esc_html__( 'Resource Details: %s', 'awesome-food-delivery' ),
							esc_html( $afon_name )
						);
						?>
					</h2>
					<span class="afon-id-badge"><?php esc_html_e( 'ID:', 'awesome-food-delivery' ); ?> #<?php echo esc_html( $afon_item_id ); ?></span>
				</div>
				
				<div class="afon-conf-body">
					<div class="afon-view-grid">
						
						<div class="afon-view-asset-col">
							<?php if ( $afon_img_url ) : ?>
								<div class="afon-view-image-container">
									<?php echo wp_get_attachment_image( $afon_img_id, 'medium', false, array( 'class' => 'afon-view-main-img' ) ); ?>
								</div>
								<a href="<?php echo esc_url( $afon_img_url ); ?>" target="_blank" rel="noopener noreferrer" class="afon-btn-action afon-btn-full">
									<span class="dashicons dashicons-external"></span> <?php esc_html_e( 'View Full Size', 'awesome-food-delivery' ); ?>
								</a>
							<?php else : ?>
								<div class="afon-view-no-image">
									<span class="dashicons dashicons-format-image"></span>
									<p><?php esc_html_e( 'No Image Assigned', 'awesome-food-delivery' ); ?></p>
								</div>
							<?php endif; ?>
						</div>

						<div class="afon-view-data-col">
							<div class="afon-data-group">
								<label class="afon-label-muted"><?php esc_html_e( 'Topping Display Name', 'awesome-food-delivery' ); ?></label>
								<div class="afon-data-value-large"><?php echo esc_html( $afon_name ); ?></div>
							</div>

							<div class="afon-data-divider"></div>

							<div class="afon-data-stats-row">
								<div class="afon-data-group">
									<label class="afon-label-muted"><?php esc_html_e( 'Unit Price', 'awesome-food-delivery' ); ?></label>
									<div class="afon-price-display">
										<?php echo esc_html( number_format( (float) ( $afon_item['price'] ?? 0 ), 2 ) ); ?> £
									</div>
								</div>
								
								<div class="afon-data-group">
									<label class="afon-label-muted"><?php esc_html_e( 'Current Inventory', 'awesome-food-delivery' ); ?></label>
									<?php if ( isset( $afon_item['quantity'] ) && intval( $afon_item['quantity'] ) > 0 ) : ?>
										<div class="afon-badge-qty afon-view-badge">
											<?php
											printf(
												/* translators: %d: Inventory stock quantity. */
												esc_html__( '%d In Stock', 'awesome-food-delivery' ),
												intval( $afon_item['quantity'] )
											);
											?>
										</div>
									<?php else : ?>
										<div class="afon-badge-qty afon-badge-out afon-view-badge">
											<?php esc_html_e( 'Out of Stock', 'awesome-food-delivery' ); ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div class="afon-sidebar">
				<div class="afon-summary-box">
					<h3 class="afon-sidebar-title"><?php esc_html_e( 'Quick Actions', 'awesome-food-delivery' ); ?></h3>
					
					<a href="<?php echo esc_url( $edit_url ); ?>" class="afon-btn-save afon-btn-block">
						<?php esc_html_e( 'Edit Settings', 'awesome-food-delivery' ); ?>
					</a>
					
					<a href="<?php echo esc_url( $back_url ); ?>" class="afon-btn-action afon-btn-block">
						&larr; <?php esc_html_e( 'Back to Directory', 'awesome-food-delivery' ); ?>
					</a>
					
					<div class="afon-sidebar-info">
						<p><?php esc_html_e( 'Stock and price updates on this resource affect all active restaurant menus instantly.', 'awesome-food-delivery' ); ?></p>
					</div>
				</div>
			</div>

		</div>
	</div>
	<?php
}