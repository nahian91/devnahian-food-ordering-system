<?php
/**
 * List All Extras - Restaurant Red SaaS UI
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Extras directory table and handle item deletion.
 */
function fd_all_extras_tab() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
	}

	$afon_extras = get_option( 'fd_extras', array() );
	if ( ! is_array( $afon_extras ) ) {
		$afon_extras = array();
	}

	// Handle deletion logic.
	if ( isset( $_GET['delete'] ) ) {
		$afon_delete_id = intval( $_GET['delete'] );
		$afon_nonce     = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( isset( $afon_extras[ $afon_delete_id ] ) && wp_verify_nonce( $afon_nonce, 'fd_delete_extra_' . $afon_delete_id ) ) {
			unset( $afon_extras[ $afon_delete_id ] );
			update_option( 'fd_extras', $afon_extras );
			echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'Extra topping removed successfully.', 'awesome-food-delivery' ) . '</p></div>';
		}
	}
	?>

	<div class="wrap afon-wrap">
		<table id="afon-extras-directory-table" class="widefat afon-extras-table">
			<thead>
				<tr>
					<th width="70"><?php esc_html_e( 'Photo', 'awesome-food-delivery' ); ?></th>
					<th><?php esc_html_e( 'Topping Name', 'awesome-food-delivery' ); ?></th>
					<th><?php esc_html_e( 'Price', 'awesome-food-delivery' ); ?></th>
					<th><?php esc_html_e( 'Stock Status', 'awesome-food-delivery' ); ?></th>
					<th width="280" class="afon-text-right"><?php esc_html_e( 'Management', 'awesome-food-delivery' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( ! empty( $afon_extras ) ) : ?>
				<?php
				foreach ( $afon_extras as $afon_id => $afon_item ) :
					if ( ! is_array( $afon_item ) ) {
						continue;
					}
					$afon_name    = isset( $afon_item['name'] ) ? (string) $afon_item['name'] : '';
					$afon_img_url = ! empty( $afon_item['file_id'] ) ? wp_get_attachment_thumb_url( intval( $afon_item['file_id'] ) ) : '';

					// Route Links.
					$afon_view_url   = add_query_arg(
						array(
							'page' => 'awesome_food_delivery',
							'tab'  => 'extras',
							'sub'  => 'view',
							'item' => $afon_id,
						),
						admin_url( 'admin.php' )
					);
					$afon_edit_url   = add_query_arg(
						array(
							'page' => 'awesome_food_delivery',
							'tab'  => 'extras',
							'sub'  => 'add',
							'edit' => $afon_id,
						),
						admin_url( 'admin.php' )
					);
					$afon_delete_url = wp_nonce_url(
						add_query_arg(
							array(
								'page'   => 'awesome_food_delivery',
								'tab'    => 'extras',
								'sub'    => 'all',
								'delete' => $afon_id,
							),
							admin_url( 'admin.php' )
						),
						'fd_delete_extra_' . $afon_id
					);
					?>
					<tr>
						<td>
							<?php if ( $afon_img_url ) : ?>
								<img src="<?php echo esc_url( $afon_img_url ); ?>" class="afon-extra-img" alt="<?php echo esc_attr( $afon_name ); ?>">
							<?php else : ?>
								<div class="afon-extra-no-img"><span class="dashicons dashicons-plus-alt2"></span></div>
							<?php endif; ?>
						</td>
						
						<td>
							<strong class="afon-user-name"><?php echo esc_html( $afon_name ); ?></strong><br>
							<code class="afon-id-code"><?php esc_html_e( '#ID:', 'awesome-food-delivery' ); ?> <?php echo esc_html( $afon_id ); ?></code>
						</td>

						<td>
							<span class="afon-price-text">
								<?php echo esc_html( isset( $afon_item['price'] ) ? number_format( (float) $afon_item['price'], 2, '.', '' ) . ' £' : '0.00 £' ); ?>
							</span>
						</td>

						<td>
							<?php if ( isset( $afon_item['quantity'] ) && intval( $afon_item['quantity'] ) > 0 ) : ?>
								<span class="afon-badge-qty">
									<?php
									printf(
										/* translators: %d: Stock quantity of the extra item. */
										esc_html__( '%d in stock', 'awesome-food-delivery' ),
										intval( $afon_item['quantity'] )
									);
									?>
								</span>
							<?php else : ?>
								<span class="afon-badge-qty afon-badge-out"><?php esc_html_e( 'Out of stock', 'awesome-food-delivery' ); ?></span>
							<?php endif; ?>
						</td>

						<td class="afon-text-right">
							<a class="afon-btn-action" href="<?php echo esc_url( $afon_view_url ); ?>">
								<span class="dashicons dashicons-visibility"></span> <?php esc_html_e( 'View', 'awesome-food-delivery' ); ?>
							</a>

							<a class="afon-btn-action" href="<?php echo esc_url( $afon_edit_url ); ?>">
								<span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Edit', 'awesome-food-delivery' ); ?>
							</a>

							<a class="afon-btn-action afon-btn-danger" href="<?php echo esc_url( $afon_delete_url ); ?>" 
							   onclick="return confirm('<?php echo esc_js( sprintf( __( 'Remove %s?', 'awesome-food-delivery' ), $afon_name ) ); ?>')">
								<span class="dashicons dashicons-trash"></span> <?php esc_html_e( 'Delete', 'awesome-food-delivery' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php else : ?>
				<tr>
					<td colspan="5" class="afon-empty-state">
						<?php esc_html_e( 'No extras found. Click "Add New" to create your first topping.', 'awesome-food-delivery' ); ?>
					</td>
				</tr>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}