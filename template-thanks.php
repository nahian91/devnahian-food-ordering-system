<?php
/**
 * Template Name: Thanks
 *
 * @package Awesome_Food_Delivery
 */

get_header();

global $wpdb;
$table_name = $wpdb->prefix . 'afd_food_orders';

/**
 * 1. FETCH THE SPECIFIC ORDER
 */
$url_order_id = isset( $_GET['order_id'] ) ? sanitize_text_field( wp_unslash( $_GET['order_id'] ) ) : '';
$order        = null;

if ( ! empty( $url_order_id ) ) {
	$order = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$table_name} WHERE display_id = %s",
			$url_order_id
		)
	);
} else {
	$user_id = get_current_user_id();
	if ( $user_id > 0 ) {
		$order = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} WHERE customer_id = %d ORDER BY order_date DESC LIMIT 1",
				$user_id
			)
		);
	}
}

$currency = '£';
?>

<style>
	:root { --primary-red: #d63638; --bg-light: #f9fafb; --text-dark: #111827; --text-muted: #6b7280; }
	.success-page-wrapper { background: var(--bg-light); padding: 60px 0; min-height: 90vh; font-family: 'Inter', sans-serif; }
	.success-card { border-radius: 24px; border: none; box-shadow: 0 20px 40px rgba(0,0,0,0.06); overflow: hidden; background: #fff; }
	.success-header { background: var(--primary-red); color: white; padding: 50px 20px; text-align: center; position: relative; }
	.order-id-badge { background: rgba(255,255,255,0.15); padding: 8px 20px; border-radius: 50px; font-size: 14px; display: inline-block; margin-top: 15px; font-weight: 700; letter-spacing: 0.5px; }
	
	.detail-label { color: #9ca3af; font-size: 11px; text-transform: uppercase; letter-spacing: 1.2px; margin-bottom: 4px; font-weight: 800; }
	.detail-value { font-weight: 600; color: var(--text-dark); margin-bottom: 20px; font-size: 15px; line-height: 1.5; }
	
	.receipt-table { margin-top: 20px; }
	.receipt-table th { border: none; color: var(--text-muted); font-weight: 600; text-transform: uppercase; font-size: 11px; padding-bottom: 15px; border-bottom: 2px solid #f3f4f6; }
	.receipt-table td { vertical-align: middle; padding: 15px 0; border-bottom: 1px solid #f3f4f6; color: #374151; }
	
	.instruction-box { margin-top: 20px; padding: 20px; background: #fff5f5; border-radius: 16px; border-left: 5px solid var(--primary-red); }
	.delivery-box { margin-top: 20px; padding: 20px; background: #f0fdf4; border-radius: 16px; border-left: 5px solid #22c55e; }
	
	.schedule-box { background: #fffbeb; border: 1px solid #fef3c7; border-radius: 16px; padding: 20px; margin-bottom: 30px; display: flex; align-items: center; gap: 18px; }
	.btn-home { background: var(--primary-red); color: white !important; border-radius: 14px; font-weight: 800; padding: 18px 45px; text-decoration: none; display: inline-block; transition: all 0.3s ease; border: none; box-shadow: 0 10px 20px rgba(214, 54, 56, 0.2); }
	.btn-home:hover { transform: translateY(-2px); opacity: 0.9; }
	
	.status-badge { padding: 6px 14px; border-radius: 10px; font-size: 11px; font-weight: 800; text-transform: uppercase; display: inline-block; }
	.fee-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; }
	.discount-text { color: #16a34a; font-weight: 700; }
</style>

<div class="success-page-wrapper">
	<div class="container">
		<div class="row justify-content-center">
			<div class="col-lg-8">
				
				<?php
				if ( $order ) :
					$display_id = $order->display_id;
					$items      = json_decode( $order->items_json, true );
					$order_type = strtolower( $order->order_type );
					$first_name = explode( ' ', trim( (string) $order->full_name ) )[0];

					// Construct formatted address.
					$address_parts = array_filter(
						array(
							$order->flat_no ? 'Flat ' . $order->flat_no : '',
							$order->door_no ? 'Door ' . $order->door_no : '',
							$order->building_name,
							$order->road_name,
							$order->postcode,
						)
					);
					$formatted_address = ( 'pickup' === $order_type || 'collection' === $order_type )
						? __( 'Collection at Store', 'awesome-food-delivery' )
						: ( ! empty( $address_parts ) ? implode( ', ', $address_parts ) : __( 'Address not specified', 'awesome-food-delivery' ) );
					?>

				<div class="card success-card">
					<div class="success-header">
						<div class="mb-3" style="font-size: 60px;">✅</div>
						<h2 class="text-white fw-bold mb-2">
							<?php
							printf(
								/* translators: %s: Customer first name. */
								esc_html__( 'Order Confirmed, %s!', 'awesome-food-delivery' ),
								esc_html( $first_name )
							);
							?>
						</h2>
						<p class="mb-0 text-white opacity-75">
							<?php
							printf(
								/* translators: %s: Customer email address. */
								esc_html__( 'Confirmation sent to %s', 'awesome-food-delivery' ),
								esc_html( $order->email )
							);
							?>
						</p>
						<span class="order-id-badge">
							<?php
							printf(
								/* translators: %s: Order display ID. */
								esc_html__( 'Order Reference: #%s', 'awesome-food-delivery' ),
								esc_html( $display_id )
							);
							?>
						</span>
					</div>

					<div class="card-body p-4 p-md-5">
						
						<div class="schedule-box">
							<div style="font-size: 28px;">🕒</div>
							<div>
								<div class="detail-label" style="margin:0"><?php esc_html_e( 'Estimated Fulfillment Time', 'awesome-food-delivery' ); ?></div>
								<div class="fw-bold text-dark" style="font-size: 1.2rem;">
									<?php
									if ( empty( $order->scheduled_time ) || 'null' === $order->scheduled_time || 'asap' === $order->scheduled_time ) {
										esc_html_e( 'Preparing Now (ASAP)', 'awesome-food-delivery' );
									} else {
										printf(
											/* translators: %s: Scheduled time string. */
											esc_html__( 'Scheduled: %s', 'awesome-food-delivery' ),
											esc_html( $order->scheduled_time )
										);
									}
									?>
								</div>
							</div>
						</div>

						<div class="row mb-5">
							<div class="col-md-6 border-end">
								<div class="detail-label"><?php esc_html_e( 'Service Type', 'awesome-food-delivery' ); ?></div>
								<div class="detail-value text-capitalize">
									<i class="fas <?php echo ( 'pickup' === $order_type || 'collection' === $order_type ) ? 'fa-store' : 'fa-truck'; ?> me-1"></i> <?php echo esc_html( $order->order_type ); ?>
								</div>

								<div class="detail-label"><?php esc_html_e( 'Location / Address', 'awesome-food-delivery' ); ?></div>
								<div class="detail-value"><?php echo nl2br( esc_html( $formatted_address ) ); ?></div>
								
								<div class="detail-label"><?php esc_html_e( 'Payment Information', 'awesome-food-delivery' ); ?></div>
								<div class="detail-value text-capitalize">
									<?php echo esc_html( str_replace( '_', ' ', $order->payment_method ) ); ?> 
									<span class="status-badge <?php echo ( 'Paid' === $order->payment_status ) ? 'bg-success text-white' : 'bg-danger text-white'; ?> ms-2">
										<?php echo esc_html( $order->payment_status ); ?>
									</span>
								</div>
							</div>
							
							<div class="col-md-6 ps-md-4">
								<div class="detail-label"><?php esc_html_e( 'Placement Date', 'awesome-food-delivery' ); ?></div>
								<div class="detail-value"><?php echo esc_html( wp_date( 'D, M j, Y @ g:i a', strtotime( $order->order_date ) ) ); ?></div>
								
								<div class="detail-label"><?php esc_html_e( 'Order Status', 'awesome-food-delivery' ); ?></div>
								<div class="detail-value">
									<span class="status-badge bg-info text-white"><?php echo esc_html( $order->order_status ); ?></span>
								</div>

								<div class="detail-label"><?php esc_html_e( 'Contact Number', 'awesome-food-delivery' ); ?></div>
								<div class="detail-value"><?php echo esc_html( $order->phone ); ?></div>
							</div>
						</div>

						<h6 class="fw-bold text-dark mb-3"><?php esc_html_e( 'Order Receipt', 'awesome-food-delivery' ); ?></h6>
						<div class="table-responsive">
							<table class="table receipt-table mb-4">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Item Description', 'awesome-food-delivery' ); ?></th>
										<th class="text-center"><?php esc_html_e( 'Qty', 'awesome-food-delivery' ); ?></th>
										<th class="text-end"><?php esc_html_e( 'Price', 'awesome-food-delivery' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php
									$fresh_subtotal = 0;
									if ( ! empty( $items ) && is_array( $items ) ) :
										foreach ( $items as $item ) :
											$base_p         = isset( $item['price'] ) ? (float) $item['price'] : 0;
											$var_p          = isset( $item['vPrice'] ) ? (float) $item['vPrice'] : 0;
											$qty            = isset( $item['qty'] ) ? (int) $item['qty'] : 1;
											$item_name      = isset( $item['name'] ) ? $item['name'] : '';
											$line_total     = ( $base_p + $var_p ) * $qty;
											$fresh_subtotal += $line_total;
											?>
											<tr>
												<td>
													<div class="fw-bold text-dark"><?php echo esc_html( $item_name ); ?></div>
													<?php if ( ! empty( $item['vName'] ) ) : ?>
														<small class="text-muted">
															<?php
															printf(
																/* translators: %s: Variation name. */
																esc_html__( 'Variation: %s', 'awesome-food-delivery' ),
																esc_html( $item['vName'] )
															);
															?>
														</small>
													<?php endif; ?>
												</td>
												<td class="text-center">x<?php echo esc_html( $qty ); ?></td>
												<td class="text-end"><?php echo esc_html( $currency . number_format( $line_total, 2 ) ); ?></td>
											</tr>
											<?php
										endforeach;
									endif;
									?>
								</tbody>
							</table>
						</div>

						<div class="row justify-content-end">
							<div class="col-md-6 col-lg-5">
								<?php
								$is_collection   = ( 'pickup' === $order_type || 'collection' === $order_type );
								$shipping_charge = $is_collection ? (float) $order->collection_charge : (float) $order->delivery_charge;
								$service_charge  = (float) $order->service_fee;
								$bag_fee         = (float) $order->bag_fee;
								$tip_amount      = (float) $order->tip_amount;
								$discount_val    = $is_collection ? (float) $order->collection_discount : (float) $order->delivery_discount;
								$grand_total     = ( $fresh_subtotal - $discount_val ) + $shipping_charge + $service_charge + $bag_fee + $tip_amount;
								?>

								<div class="fee-row">
									<span class="text-muted"><?php esc_html_e( 'Subtotal', 'awesome-food-delivery' ); ?></span>
									<span class="fw-bold"><?php echo esc_html( $currency . number_format( $fresh_subtotal, 2 ) ); ?></span>
								</div>

								<?php if ( $discount_val > 0 ) : ?>
								<div class="fee-row">
									<span class="discount-text"><?php esc_html_e( 'Discount Applied', 'awesome-food-delivery' ); ?></span>
									<span class="discount-text">-<?php echo esc_html( $currency . number_format( $discount_val, 2 ) ); ?></span>
								</div>
								<?php endif; ?>

								<div class="fee-row">
									<span class="text-muted"><?php esc_html_e( 'Service Charge', 'awesome-food-delivery' ); ?></span>
									<span><?php echo esc_html( $currency . number_format( $service_charge, 2 ) ); ?></span>
								</div>

								<div class="fee-row">
									<span class="text-muted"><?php echo $is_collection ? esc_html__( 'Collection Fee', 'awesome-food-delivery' ) : esc_html__( 'Delivery Fee', 'awesome-food-delivery' ); ?></span>
									<span><?php echo esc_html( $currency . number_format( $shipping_charge, 2 ) ); ?></span>
								</div>

								<?php if ( $bag_fee > 0 ) : ?>
								<div class="fee-row">
									<span class="text-muted"><?php esc_html_e( 'Bag Fee', 'awesome-food-delivery' ); ?></span>
									<span><?php echo esc_html( $currency . number_format( $bag_fee, 2 ) ); ?></span>
								</div>
								<?php endif; ?>

								<?php if ( $tip_amount > 0 ) : ?>
								<div class="fee-row">
									<span class="text-muted"><?php esc_html_e( 'Driver Tip', 'awesome-food-delivery' ); ?></span>
									<span><?php echo esc_html( $currency . number_format( $tip_amount, 2 ) ); ?></span>
								</div>
								<?php endif; ?>

								<hr>
								<div class="d-flex justify-content-between align-items-center">
									<span class="h5 fw-bold mb-0"><?php esc_html_e( 'TOTAL', 'awesome-food-delivery' ); ?></span>
									<span class="h4 fw-bold text-danger mb-0"><?php echo esc_html( $currency . number_format( $grand_total, 2 ) ); ?></span>
								</div>
							</div>
						</div>

						<div class="row mt-4">
							<?php if ( ! empty( $order->kitchen_notes ) ) : ?>
							<div class="col-12 mb-3">
								<div class="instruction-box">
									<div class="detail-label"><?php esc_html_e( 'Kitchen Instructions:', 'awesome-food-delivery' ); ?></div>
									<p class="text-dark mb-0">"<?php echo esc_html( $order->kitchen_notes ); ?>"</p>
								</div>
							</div>
							<?php endif; ?>
							
							<?php if ( ! empty( $order->delivery_notes ) ) : ?>
							<div class="col-12">
								<div class="delivery-box">
									<div class="detail-label" style="color:#166534"><?php esc_html_e( 'Delivery Instructions:', 'awesome-food-delivery' ); ?></div>
									<p class="text-dark mb-0">"<?php echo esc_html( $order->delivery_notes ); ?>"</p>
								</div>
							</div>
							<?php endif; ?>
						</div>

						<div class="text-center mt-5">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn-home"><?php esc_html_e( 'Back to Menu', 'awesome-food-delivery' ); ?></a>
						</div>
					</div>
				</div>

				<?php else : ?>
					<div class="text-center py-5">
						<div style="font-size: 80px; margin-bottom: 20px;">🕵️‍♂️</div>
						<h2 class="fw-bold"><?php esc_html_e( 'Order not found.', 'awesome-food-delivery' ); ?></h2>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn-home"><?php esc_html_e( 'Return to Home', 'awesome-food-delivery' ); ?></a>
					</div>
				<?php endif; ?>

			</div>
		</div>
	</div>
</div>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		// Clear all cart related storage once the order is viewed.
		localStorage.removeItem('fd_cart_save');
		localStorage.removeItem('fd_kitchen_notes');
		localStorage.removeItem('fd_scheduled_time');
	});
</script>

<?php
get_footer();