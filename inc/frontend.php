<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SHORTCODE: Main Food Ordering System (Menu + Cart)
 * Features: Variant Modal, Quantity Validation, Dynamic Charges.
 */
function fd_food_items_shortcode() {
	wp_enqueue_style( 'dashicons' );

	// 1. SETTINGS & LIVE STATUS.
	$store_status     = function_exists( 'get_afd_restaurant_status' ) ? get_afd_restaurant_status() : array( 'status' => 'open', 'is_open' => true );
	$is_actually_open = ( isset( $store_status['status'] ) && ( 'open' === $store_status['status'] || 'warning' === $store_status['status'] ) );

	$is_logged_in         = is_user_logged_in() ? 'true' : 'false';
	$custom_login_url     = home_url( '/login/' );
	$redirect_after_login = add_query_arg( 'redirect_to', rawurlencode( home_url( '/checkout/' ) ), $custom_login_url );

	$currency = '£';

	$minimum_order       = get_option( 'afd_minimum_order', '0.00' );
	$delivery_charge     = get_option( 'afd_delivery_charge', '0.00' );
	$collection_fee      = get_option( 'afd_pickup_charge', '0.00' );
	$service_fee         = get_option( 'afd_service_charge', '0.00' );
	$bag_fee             = get_option( 'afd_bag_charge', '0.00' );
	$delivery_discount   = get_option( 'afd_delivery_discount_percent', '0' );
	$collection_discount = get_option( 'afd_pickup_discount_percent', '0' );

	// DYNAMIC TIME CALCULATION (30 Mins Intervals + Tomorrow Support).
	$now         = current_datetime();
	$current_day = $now->format( 'D' );
	$current_ts  = $now->getTimestamp();

	// Get today's and tomorrow's schedule.
	$schedule    = get_option( 'afd_schedule', array() );
	$today_sched = ( is_array( $schedule ) && ! empty( $schedule[ $current_day ] ) ) ? $schedule[ $current_day ] : null;

	$target_day   = $current_day;
	$target_sched = $today_sched;

	// Logic: If today is disabled OR current time > closing time, look at tomorrow.
	if ( $target_sched ) {
		$closing_time = ! empty( $target_sched['close'] ) ? strtotime( $target_sched['close'] ) : 0;
		if ( empty( $target_sched['enabled'] ) || $current_ts > $closing_time ) {
			$tomorrow_dt  = $now->modify( '+1 day' );
			$target_day   = $tomorrow_dt->format( 'D' );
			$target_sched = ( is_array( $schedule ) && ! empty( $schedule[ $target_day ] ) ) ? $schedule[ $target_day ] : null;
		}
	}

	$time_options = array();
	if ( $target_sched && ! empty( $target_sched['enabled'] ) && ! empty( $target_sched['open'] ) && ! empty( $target_sched['close'] ) ) {
		$start_ts = strtotime( $target_sched['open'] );
		$end_ts   = strtotime( $target_sched['close'] );

		// Handle overnight shifts (e.g., 6PM to 2AM).
		if ( $end_ts <= $start_ts ) {
			$end_ts += 86400;
		}

		// Start from opening time OR current time (if today), whichever is later.
		$loop_start = ( $target_day === $current_day ) ? max( $start_ts, $current_ts ) : $start_ts;

		// Round to next 30 min interval.
		$loop_start = ceil( $loop_start / 1800 ) * 1800;

		for ( $t = $loop_start; $t <= $end_ts; $t += 1800 ) { // 1800s = 30 mins.
			$prefix                                 = ( $target_day !== $current_day ) ? __( 'Tomorrow ', 'awesome-food-delivery' ) : '';
			$time_options[ wp_date( 'H:i', $t ) ] = $prefix . wp_date( 'h:i A', $t );
		}
	}

	$items = get_posts(
		array(
			'post_type'      => 'food_item',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		)
	);

	if ( ! $items ) {
		return '<p>' . esc_html__( 'No food items found.', 'awesome-food-delivery' ) . '</p>';
	}

	// 1. Fetch all categories first to establish sorting order.
	$ordered_terms = get_terms(
		array(
			'taxonomy'   => 'food_category',
			'hide_empty' => false,
		)
	);

	// 2. Sort the terms handling missing/unset orders gracefully (missing drops to 9999).
	if ( ! is_wp_error( $ordered_terms ) && ! empty( $ordered_terms ) ) {
		usort(
			$ordered_terms,
			function ( $a, $b ) {
				$order_a = get_term_meta( $a->term_id, 'fd_category_order', true );
				$order_b = get_term_meta( $b->term_id, 'fd_category_order', true );

				$val_a = ( '' !== $order_a && false !== $order_a ) ? intval( $order_a ) : 9999;
				$val_b = ( '' !== $order_b && false !== $order_b ) ? intval( $order_b ) : 9999;

				return $val_a <=> $val_b;
			}
		);
	}

	// 3. Initialize the array with the sorted categories as keys.
	$items_by_cat = array();
	if ( ! is_wp_error( $ordered_terms ) && ! empty( $ordered_terms ) ) {
		foreach ( $ordered_terms as $term ) {
			$img_id    = get_term_meta( $term->term_id, 'fd_category_image', true );
			$image_url = $img_id ? wp_get_attachment_image_url( $img_id, 'medium' ) : 'https://ui-avatars.com/api/?name=' . rawurlencode( $term->name ) . '&background=fef2f2&color=d63638&bold=true';

			$items_by_cat[ $term->slug ] = array(
				'name'  => $term->name,
				'img'   => $image_url,
				'items' => array(),
			);
		}
	}

	// 4. Group items inside their respective sorted categories.
	foreach ( $items as $item ) {
		$terms    = wp_get_post_terms( $item->ID, 'food_category' );
		$cat_slug = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0]->slug : 'other';

		// Fallback if category was somehow skipped during term retrieval.
		if ( ! isset( $items_by_cat[ $cat_slug ] ) ) {
			$cat_name  = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0]->name : __( 'Other', 'awesome-food-delivery' );
			$cat_id    = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0]->term_id : 0;
			$img_id    = $cat_id ? get_term_meta( $cat_id, 'fd_category_image', true ) : '';
			$image_url = $img_id ? wp_get_attachment_image_url( $img_id, 'medium' ) : 'https://ui-avatars.com/api/?name=' . rawurlencode( $cat_name ) . '&background=fef2f2&color=d63638&bold=true';

			$items_by_cat[ $cat_slug ] = array(
				'name'  => $cat_name,
				'img'   => $image_url,
				'items' => array(),
			);
		}
		$items_by_cat[ $cat_slug ]['items'][] = $item;
	}

	// 5. Filter out completely empty categories to keep the layout clean.
	$items_by_cat = array_filter(
		$items_by_cat,
		function ( $cat_data ) {
			return ! empty( $cat_data['items'] );
		}
	);

	ob_start();
	?>

<style>
	/* MODAL STYLES */
	.fd-variant-modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 99999; display: none; align-items: center; justify-content: center; backdrop-filter: blur(4px); }
	.fd-variant-modal.active { display: flex; }
	.fd-vmodal-content { background: #fff; width: 90%; max-width: 420px; border-radius: 24px; overflow: hidden; animation: fd-slide-up 0.3s ease-out; box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
	.fd-vmodal-header { padding: 20px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: #fff; }
	.fd-vmodal-header h3 { margin: 0; font-size: 18px; font-weight: 800; color: #0f172a; }
	#close-vmodal { cursor: pointer; color: #64748b; font-size: 24px; }
	.fd-vmodal-body { padding: 20px; max-height: 50vh; overflow-y: auto; background: #fff; }
	.fd-vmodal-footer { padding: 20px; background: #f8fafc; border-top: 1px solid #f1f5f9; }
	.fd-v-row { display: flex; justify-content: space-between; align-items: center; padding: 16px; border: 2px solid #e2e8f0; border-radius: 16px; margin-bottom: 12px; cursor: pointer; transition: all 0.2s ease; }
	.fd-v-row:hover { border-color: #d63638; background: #fff5f5; }
	.fd-v-row.selected { border-color: #d63638; background: #fff5f5; }
	.fd-v-name { font-weight: 700; color: #1e293b; display: block; }
	.fd-v-price { font-size: 13px; color: #d63638; font-weight: 700; }
	.v-check { width: 20px; height: 20px; border-radius: 50%; border: 2px solid #cbd5e1; display: flex; align-items: center; justify-content: center; }
	.fd-v-row.selected .v-check { background: #d63638; border-color: #d63638; }
	.fd-v-row.selected .v-check:after { content: ''; width: 6px; height: 6px; background: #fff; border-radius: 50%; }
	
	/* ADD TO CART OVERRIDE */
	.fd-confirm-add-btn { width: 100%; padding: 16px; background: #d63638; color: #fff; border: none; border-radius: 14px; font-weight: 800; font-size: 16px; cursor: pointer; display: flex; justify-content: space-between; }
	
	@keyframes fd-slide-up { from { transform: translateY(30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
	/* STICKY LAYOUT ADAPTATION */
	.fd-container {
		display: flex;
		align-items: flex-start;
		gap: 20px;
		position: relative;
	}

	/* 1. STICKY CATEGORY GRID */
	.fd-category-grid {
		position: sticky;
		top: 80px;
		height: fit-content;
		max-height: calc(100vh - 100px);
		overflow-y: auto;
		z-index: 10;
	}

	/* 2. STICKY CART SIDEBAR */
	.fd-cart-sidebar {
		position: sticky;
		top: 80px;
		height: fit-content;
		max-height: calc(100vh - 120px);
		overflow-y: auto;
		display: block;
	}

	/* 3. MENU SECTION (The scrollable area) */
	.fd-menu-section {
		flex: 1;
	}

	/* MOBILE FIX: Disable sticky on small screens where they become drawers */
	@media (max-width: 991px) {
		.fd-category-grid, .fd-cart-sidebar {
			position: static;
			height: auto;
			max-height: none;
		}
		
		.fd-cart-sidebar {
			position: fixed;
			top: 0;
			right: -100%;
			height: 100%;
			z-index: 999999;
			transition: 0.3s;
		}
		
		.fd-cart-sidebar.active {
			right: 0;
		}
	}

	/* Custom Scrollbar for sticky areas */
	.fd-category-grid::-webkit-scrollbar, 
	.fd-cart-sidebar::-webkit-scrollbar {
		width: 4px;
	}
	.fd-category-grid::-webkit-scrollbar-thumb, 
	.fd-cart-sidebar::-webkit-scrollbar-thumb {
		background: #e2e8f0;
		border-radius: 10px;
	}

	/* STICKY MOBILE CATEGORY HEADER */
	.fd-mobile-cat-header {
		position: sticky;
		top: 0;
		z-index: 30;
		background: #ffffff;
		padding: 15px 20px;
		border-bottom: 1px solid #f1f5f9;
		box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
		display: flex;
		justify-content: space-between;
		align-items: center;
	}

	body:not(.admin-bar) .fd-mobile-cat-header {
		top: 0;
	}

	@media (max-width: 991px) {
		.fd-container {
			padding-top: 10px;
		}
		
		.fd-category-grid {
			display: none;
		}
	}

	/* Highlight for the sticky sidebar category */
	.fd-cat-grid-item.active-cat {
		border-color: #d63638 !important;
		background: #fff5f5 !important;
	}
	.fd-cat-grid-item.active-cat span {
		color: #d63638 !important;
		font-weight: 800 !important;
	}
</style>

<div class="fd-main-wrapper">
	<div class="fd-mobile-cat-header">
		<div class="fd-cat-trigger" id="fd-open-cats">
			<span class="dashicons dashicons-menu"></span>
			<span><?php esc_html_e( 'Menu Categories', 'awesome-food-delivery' ); ?></span>
		</div>

		<div id="fd-current-cat-name" style="font-size: 12px; font-weight: 700; color: #d63638;"><?php esc_html_e( 'Select a section', 'awesome-food-delivery' ); ?></div>
	</div>

	<div class="fd-container">
		<div class="fd-category-grid">
			<div class="fd-search-container">
				<span class="fd-search-icon">🔍</span>
				<input type="text" id="fd-menu-search" class="fd-menu-search" placeholder="<?php esc_attr_e( 'Search for your favorite food...', 'awesome-food-delivery' ); ?>">
			</div>
			<?php foreach ( $items_by_cat as $slug => $cat ) : ?>
				<a href="#cat-<?php echo esc_attr( $slug ); ?>" class="fd-cat-grid-item">
					<div class="fd-cat-grid-thumb"><img src="<?php echo esc_url( $cat['img'] ); ?>" alt="<?php echo esc_attr( $cat['name'] ); ?>"></div>
					<span><?php echo esc_html( $cat['name'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>

		<div class="fd-menu-section">
			<?php
			foreach ( $items_by_cat as $slug => $cat_data ) :
				usort(
					$cat_data['items'],
					function ( $a, $b ) {
						$code_a = (int) get_post_meta( $a->ID, 'fd_item_code', true );
						$code_b = (int) get_post_meta( $b->ID, 'fd_item_code', true );
						return $code_a - $code_b;
					}
				);
				?>
				<div id="cat-<?php echo esc_attr( $slug ); ?>" class="food-menu">
					<h4 class="sub-heading"><?php echo esc_html( $cat_data['name'] ); ?></h4>
					<ul class="meal-items">
						<?php
						foreach ( $cat_data['items'] as $item ) :
							$price        = get_post_meta( $item->ID, 'price', true ) ? get_post_meta( $item->ID, 'price', true ) : '0.00';
							$img          = get_the_post_thumbnail_url( $item->ID, 'medium' ) ? get_the_post_thumbnail_url( $item->ID, 'medium' ) : 'https://via.placeholder.com/130';
							$variants     = get_post_meta( $item->ID, 'fd_item_extras_repeater', true );
							$has_variants = ( ! empty( $variants ) && is_array( $variants ) ) ? 'true' : 'false';
							$item_code    = get_post_meta( $item->ID, 'fd_item_code', true );
							?>
							<li class="fd-food-card" 
								data-id="<?php echo esc_attr( $item->ID ); ?>"
								data-title="<?php echo esc_attr( strtolower( $item->post_title ) ); ?>" 
								data-base-price="<?php echo esc_attr( $price ); ?>"
								data-has-variants="<?php echo esc_attr( $has_variants ); ?>">
								<?php if ( ! empty( $item_code ) ) : ?>
									<span class="fd-item-code-badge" style="position: absolute; top: 0; left: 0; background: #d63638; color: #fff; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;">
										<?php echo esc_html( $item_code ); ?>
									</span>
								<?php endif; ?>
								<div class="thumbnail" style="position: relative;">
									<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $item->post_title ); ?>">
								</div>

								<div class="content">
									<div class="top">
										<div class="title"><h4><?php echo esc_html( $item->post_title ); ?></h4></div>
										<div class="price"><span><?php echo esc_html( $currency . number_format( (float) $price, 2 ) ); ?></span></div>
									</div>
									<div class="bottom"><p><?php echo wp_kses_post( $item->post_content ); ?></p></div>

									<?php if ( 'true' === $has_variants ) : ?>
										<div class="fd-hidden-variants" style="display:none;">
											<?php foreach ( $variants as $v ) : ?>
												<div class="v-data" data-vname="<?php echo esc_attr( $v['name'] ?? '' ); ?>" data-vprice="<?php echo esc_attr( $v['price'] ?? '0' ); ?>"></div>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>

									<div class="order-btn-align">
										<div class="fd-qty-selector">
											<button type="button" class="fd-item-minus"><span class="dashicons dashicons-minus"></span></button>
											<span class="fd-item-qty">0</span> 
											<button type="button" class="fd-item-plus"><span class="dashicons dashicons-plus"></span></button>
										</div>
										<button type="button" class="order-btn" 
												data-name="<?php echo esc_attr( $item->post_title ); ?>" 
												data-price="<?php echo esc_attr( $price ); ?>">
											<?php esc_html_e( 'Add +', 'awesome-food-delivery' ); ?>
										</button>
									</div>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="fd-cart-sidebar" id="fd-cart-sidebar">
			<div class="fd-mobile-cart-header">
				<span class="fd-close-cart dashicons dashicons-arrow-left-alt2"></span>
				<span style="font-weight:800; font-size:18px;"><?php esc_html_e( 'Review Order', 'awesome-food-delivery' ); ?></span>
			</div>
			<div class="fd-sticky-panel">
				<?php if ( ! $is_actually_open ) : ?>
					<div class="preorder-badge" style="background:#fffbeb; border:1px solid #fef3c7; color:#92400e; padding:12px; border-radius:12px; font-size:13px; font-weight:700; margin-bottom:20px; text-align:center;">
						<strong><?php esc_html_e( 'We are currently closed.', 'awesome-food-delivery' ); ?></strong><br><?php esc_html_e( 'Accepting Pre-Orders.', 'awesome-food-delivery' ); ?>
					</div>
				<?php endif; ?>

				<div class="fd-order-type">
					<input type="radio" name="order_type" id="delivery" value="delivery" checked>
					<label for="delivery" class="fd-type-label"><?php esc_html_e( 'Delivery', 'awesome-food-delivery' ); ?></label>
					<input type="radio" name="order_type" id="pickup" value="collection">
					<label for="pickup" class="fd-type-label"><?php esc_html_e( 'Collection', 'awesome-food-delivery' ); ?></label>
				</div>

				<div class="fd-schedule-wrap" style="margin-bottom:20px;">
					<label style="display:block; font-size:11px; font-weight:800; text-transform:uppercase; color:#666; margin-bottom:5px;"><?php esc_html_e( 'Select Time', 'awesome-food-delivery' ); ?></label>
					<select id="fd-scheduled-time" class="fd-schedule-select" style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd; font-weight:600; background:#fff;">
						<?php if ( $is_actually_open ) : ?>
							<option value="asap"><?php esc_html_e( 'ASAP (Fastest)', 'awesome-food-delivery' ); ?></option>
						<?php else : ?>
							<option value="" disabled selected><?php esc_html_e( 'Select Pre-Order Time', 'awesome-food-delivery' ); ?></option>
						<?php endif; ?>
						<?php foreach ( $time_options as $val => $lbl ) : ?>
							<option value="<?php echo esc_attr( $val ); ?>"><?php echo esc_html( $lbl ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<h4 style="margin:0 0 15px 0; font-weight:800; font-size:20px;"><?php esc_html_e( 'Your Order', 'awesome-food-delivery' ); ?></h4>
				<div id="fd-cart-list"></div>

				<div class="fd-summary-container">
					<div class="fd-summary-row"><span><?php esc_html_e( 'Subtotal', 'awesome-food-delivery' ); ?></span><span><?php echo esc_html( $currency ); ?><span id="br-subtotal">0.00</span></span></div>
					<div class="fd-summary-row"><span id="lbl-discount-text"><?php esc_html_e( 'Discount', 'awesome-food-delivery' ); ?></span><span>-<?php echo esc_html( $currency ); ?><span id="br-discount-value">0.00</span></span></div>
					<div class="fd-summary-row" style="font-weight:700; color:#1a1a1a; border-top: 1px dashed #ddd; padding-top: 10px; margin-top: 5px;"><span><?php esc_html_e( 'Order Total', 'awesome-food-delivery' ); ?></span><span><?php echo esc_html( $currency ); ?><span id="br-order-total">0.00</span></span></div>
					<div class="fd-summary-row"><span><?php esc_html_e( 'Service Charge', 'awesome-food-delivery' ); ?></span><span><?php echo esc_html( $currency . number_format( (float) $service_fee, 2 ) ); ?></span></div>
					<div class="fd-summary-row"><span><span id="lbl-fee-name"><?php esc_html_e( 'Delivery', 'awesome-food-delivery' ); ?></span> <?php esc_html_e( 'Fee', 'awesome-food-delivery' ); ?></span><span><?php echo esc_html( $currency ); ?><span id="lbl-fee-val">0.00</span></span></div>
					<div class="fd-summary-row"><span><?php esc_html_e( 'Bag Charge', 'awesome-food-delivery' ); ?></span><span><?php echo esc_html( $currency . number_format( (float) $bag_fee, 2 ) ); ?></span></div>
					<div class="fd-summary-row"><span><?php esc_html_e( 'Driver Tip', 'awesome-food-delivery' ); ?></span><span style="display:flex; align-items:center; gap:5px;"><?php echo esc_html( $currency ); ?><input type="number" id="fd-tip-amount" class="fd-tip-input" value="0.00" step="0.50" min="0" style="width:60px; text-align:right; border:1px solid #eee; border-radius:5px; padding:2px 5px;"></span></div>
					<div class="fd-summary-row total-row" style="background: #fef2f2; padding: 15px; border-radius: 12px; margin-top: 15px;">
						<span style="font-weight:800;"><?php esc_html_e( 'Total Due', 'awesome-food-delivery' ); ?></span>
						<span style="color:#d63638; font-size: 22px; font-weight: 900;">
							<?php echo esc_html( $currency ); ?><span id="fd-total-due">0.00</span>
						</span>
					</div>

					<div id="afd-min-order-msg" style="display:none; color: #d63638; background: #fff1f2; border: 1px solid #fecdd3; padding: 10px; border-radius: 8px; margin-top: 10px; font-weight: 800; text-align: center; font-size: 13px;">
						<span class="dashicons dashicons-warning" style="font-size:16px; vertical-align:middle;"></span>
						<?php
						printf(
							/* translators: %s: Minimum order amount with currency. */
							esc_html__( 'Minimum order amount is %s', 'awesome-food-delivery' ),
							esc_html( $currency . number_format( (float) $minimum_order, 2 ) )
						);
						?>
					</div>
					<textarea id="fd-kitchen-notes" class="fd-kitchen-notes" rows="2" placeholder="<?php esc_attr_e( 'Any allergies or special requests?', 'awesome-food-delivery' ); ?>" style="width:100%; padding:10px; border-radius:10px; border:1px solid #ddd; margin-top:15px; font-size:13px;"></textarea>
				</div>
				<a href="#" class="fd-checkout-btn" id="fd-checkout-trigger" style="display:block; text-align:center; text-decoration:none;">
					<?php echo $is_actually_open ? esc_html__( 'Confirm Order', 'awesome-food-delivery' ) : esc_html__( 'Place Pre-Order', 'awesome-food-delivery' ); ?>
				</a>
			</div>
		</div>
	</div>
</div>

<div class="fd-variant-modal" id="fd-variant-modal">
	<div class="fd-vmodal-content">
		<div class="fd-vmodal-header">
			<h3><?php esc_html_e( 'Customise Item', 'awesome-food-delivery' ); ?></h3>
			<span class="dashicons dashicons-no-alt" id="close-vmodal"></span>
		</div>
		<div class="fd-vmodal-body">
			<p id="vmodal-item-info" style="font-size:13px; color:#64748b; margin-bottom:15px; font-weight:600;"></p>
			<div id="vmodal-options-list"></div>
		</div>
		<div class="fd-vmodal-footer">
			<button type="button" id="vmodal-confirm-btn" class="fd-confirm-add-btn">
				<span class="vmodal-btn-label"><?php esc_html_e( 'Add to Order', 'awesome-food-delivery' ); ?></span>
				<span id="vmodal-total-price">0.00</span>
			</button>
		</div>
	</div>
</div>

<div class="fd-cat-drawer" id="fd-cat-drawer">
	<div class="fd-cat-drawer-header">
		<span style="font-weight:800; font-size:18px;"><?php esc_html_e( 'Menu Sections', 'awesome-food-delivery' ); ?></span>
		<span class="dashicons dashicons-no-alt" id="fd-close-cats" style="cursor:pointer; font-size:24px;"></span>
	</div>
	<div class="fd-cat-drawer-list">
		<?php foreach ( $items_by_cat as $slug => $cat ) : ?>
			<a href="#cat-<?php echo esc_attr( $slug ); ?>" class="fd-drawer-cat-link">
				<img src="<?php echo esc_url( $cat['img'] ); ?>" alt="<?php echo esc_attr( $cat['name'] ); ?>">
				<span><?php echo esc_html( $cat['name'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</div>

<div class="fd-overlay" id="fd-overlay"></div>

<div class="fd-bottom-cart-bar" id="fd-mobile-trigger">
	<div class="info"><span id="m-count">0</span> <?php esc_html_e( 'Items', 'awesome-food-delivery' ); ?> • <?php echo esc_html( $currency ); ?><span id="m-total">0.00</span></div>
	<div style="font-weight:800;"><?php esc_html_e( 'View Cart →', 'awesome-food-delivery' ); ?></div>
</div>

<script>
jQuery(document).ready(function($){
	let cart = [];
	try {
		cart = JSON.parse(localStorage.getItem('fd_cart_save')) || [];
	} catch (e) {
		cart = [];
	}
	let pendingItem = null;
	
	const config = {
		deliveryFee: parseFloat("<?php echo esc_js( $delivery_charge ); ?>") || 0,
		collectionFee: parseFloat("<?php echo esc_js( $collection_fee ); ?>") || 0,
		serviceFee: parseFloat("<?php echo esc_js( $service_fee ); ?>") || 0,
		bagFee: parseFloat("<?php echo esc_js( $bag_fee ); ?>") || 0,
		deliveryDiscount: parseFloat("<?php echo esc_js( $delivery_discount ); ?>") || 0,
		collectionDiscount: parseFloat("<?php echo esc_js( $collection_discount ); ?>") || 0,
		minOrder: parseFloat("<?php echo esc_js( $minimum_order ); ?>") || 0,
		currency: "<?php echo esc_js( $currency ); ?>"
	};

	function escapeHtml(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	// Restore Pre-Order Time on Load (only if option still exists).
	const savedTime = localStorage.getItem('fd_scheduled_time');
	if (savedTime && $('#fd-scheduled-time option[value="' + savedTime + '"]').length > 0) {
		$('#fd-scheduled-time').val(savedTime);
	}

	function updateCart() {
		const container = $('#fd-cart-list');
		container.empty();
		let subtotal = 0, count = 0;

		if (!Array.isArray(cart) || cart.length === 0) {
			container.html('<div style="color:#bbb; text-align:center; padding: 40px 0;"><?php echo esc_js( __( 'Your cart is empty', 'awesome-food-delivery' ) ); ?></div>');
			$('#fd-checkout-trigger').css({'opacity': '0.5', 'pointer-events': 'none'});
			$('#fd-mobile-trigger').fadeOut();
		} else {
			$('#fd-checkout-trigger').css({'opacity': '1', 'pointer-events': 'auto'});
			$('#fd-mobile-trigger').css('display', 'flex').fadeIn();
		}

		cart.forEach((item, index) => {
			const qty = parseInt(item.qty, 10) || 1;
			const itemUnitPrice = (parseFloat(item.price) || 0) + (parseFloat(item.vPrice) || 0);
			const rowTotal = itemUnitPrice * qty;
			subtotal += rowTotal; 
			count += qty;

			container.append(`
				<div class="fd-cart-item" style="padding:12px 0; border-bottom:1px solid #eee;">
					<div style="display:flex; justify-content:space-between; align-items:flex-start;">
						<div>
							<div style="font-weight:700; font-size:15px;">${escapeHtml(item.name)}</div>
							${item.vName ? `<div style="font-size:11px; color:#d63638; font-weight:700;">${escapeHtml(item.vName)}</div>` : ''}
						</div>
						<button type="button" class="fd-delete" data-index="${index}" style="color:#ccc; background:none; border:none; cursor:pointer;"><span class="dashicons dashicons-trash"></span></button>
					</div>
					<div style="display:flex; align-items:center; justify-content:space-between; margin-top:10px;">
						<div style="display:flex; align-items:center; gap:10px; background:#f5f5f5; padding:3px 10px; border-radius:8px;">
							<button type="button" class="fd-minus" data-index="${index}" style="border:none; background:none; cursor:pointer; font-weight:bold;">-</button>
							<span style="font-weight:800; font-size:14px;">${qty}</span>
							<button type="button" class="fd-plus" data-index="${index}" style="border:none; background:none; cursor:pointer; font-weight:bold;">+</button>
						</div>
						<div style="font-weight:700; color:#1a1a1a;">${config.currency}${rowTotal.toFixed(2)}</div>
					</div>
				</div>
			`);
		});

		let isDel = $('input[name="order_type"]:checked').val() === 'delivery';
		let activeFee = isDel ? config.deliveryFee : config.collectionFee;
		let activeDiscPercent = isDel ? config.deliveryDiscount : config.collectionDiscount;
		let tip = Math.max(0, parseFloat($('#fd-tip-amount').val()) || 0);
		let discountVal = (subtotal * activeDiscPercent) / 100;
		let orderTotal = Math.max(0, subtotal - discountVal);
		
		$('#br-subtotal').text(subtotal.toFixed(2));
		$('#lbl-discount-text').text(isDel ? `<?php echo esc_js( __( 'Delivery Discount', 'awesome-food-delivery' ) ); ?> (${activeDiscPercent}%)` : `<?php echo esc_js( __( 'Collection Discount', 'awesome-food-delivery' ) ); ?> (${activeDiscPercent}%)`);
		$('#br-discount-value').text(discountVal.toFixed(2));
		$('#br-order-total').text(orderTotal.toFixed(2));
		$('#lbl-fee-name').text(isDel ? '<?php echo esc_js( __( 'Delivery', 'awesome-food-delivery' ) ); ?>' : '<?php echo esc_js( __( 'Collection', 'awesome-food-delivery' ) ); ?>');
		$('#lbl-fee-val').text(activeFee.toFixed(2));

		let totalDue = subtotal > 0 ? (orderTotal + config.serviceFee + activeFee + config.bagFee + tip) : 0;
		$('#fd-total-due, #m-total').text(totalDue.toFixed(2));

		const checkoutBtn = $('#fd-checkout-trigger');
		const minMsg = $('#afd-min-order-msg');
		const currentTotal = parseFloat($('#fd-total-due').text()) || 0;

		if (cart.length > 0 && isDel) {
			if (currentTotal < config.minOrder) {
				checkoutBtn.css({'opacity': '0.5', 'pointer-events': 'none', 'filter': 'grayscale(1)'});
				minMsg.fadeIn(); 
			} else {
				checkoutBtn.css({'opacity': '1', 'pointer-events': 'auto', 'filter': 'grayscale(0)'});
				minMsg.fadeOut();
			}
		} else if (cart.length > 0) {
			checkoutBtn.css({'opacity': '1', 'pointer-events': 'auto', 'filter': 'grayscale(0)'});
			minMsg.hide();
		} else {
			minMsg.hide();
		}
		$('#m-count').text(count);
		localStorage.setItem('fd_cart_save', JSON.stringify(cart));
	}

	function calculateModalTotal() {
		if (!pendingItem) return;
		
		const $selectedRow = $('.fd-v-row.selected');
		let displayPrice;

		if ($selectedRow.length > 0) {
			displayPrice = parseFloat($selectedRow.data('vprice')) || 0;
		} else {
			displayPrice = parseFloat(pendingItem.price) || 0;
		}

		const total = displayPrice * pendingItem.qty;
		$('#vmodal-total-price').text(config.currency + total.toFixed(2));
	}

	function openVModal(itemData, variants) {
		pendingItem = itemData;
		$('#vmodal-item-info').text(`${itemData.name} (Qty: ${itemData.qty})`);
		
		// Disable Confirm Button initially until selection is made (keeps total price span intact).
		$('#vmodal-confirm-btn')
			.prop('disabled', true)
			.css({'opacity': '0.5', 'cursor': 'not-allowed'})
			.find('.vmodal-btn-label').text('<?php echo esc_js( __( 'Please Select an Option', 'awesome-food-delivery' ) ); ?>');

		let list = $('#vmodal-options-list').empty();
		variants.forEach((v) => {
			list.append(`
				<div class="fd-v-row" data-vname="${escapeHtml(v.name)}" data-vprice="${parseFloat(v.price) || 0}">
					<div class="fd-v-info">
						<span class="fd-v-name">${escapeHtml(v.name)}</span>
						<span class="fd-v-price">${config.currency}${(parseFloat(v.price) || 0).toFixed(2)}</span>
					</div>
					<div class="v-check"></div>
				</div>
			`);
		});

		$('.fd-v-row').removeClass('selected');
		calculateModalTotal(); 
		$('#fd-variant-modal').addClass('active');
	}

	// Row selection logic.
	$(document).on('click', '.fd-v-row', function() {
		$('.fd-v-row').removeClass('selected');
		$(this).addClass('selected');
		
		// Re-enable the confirm button while preserving price span.
		$('#vmodal-confirm-btn')
			.prop('disabled', false)
			.css({'opacity': '1', 'cursor': 'pointer'})
			.find('.vmodal-btn-label').text('<?php echo esc_js( __( 'Confirm Selection', 'awesome-food-delivery' ) ); ?>');

		calculateModalTotal();
	});

	$('#close-vmodal').on('click', function() { $('#fd-variant-modal').removeClass('active'); });

	// Main Item Logic.
	$(document).on('click', '.order-btn', function() {
		const $card = $(this).closest('.fd-food-card');
		const qty = parseInt($card.find('.fd-item-qty').text(), 10) || 0;
		if (qty <= 0) {
			alert("<?php echo esc_js( __( 'Please select a quantity first!', 'awesome-food-delivery' ) ); ?>");
			return;
		}

		const itemData = {
			id: $card.data('id'),
			name: $(this).data('name'),
			price: parseFloat($card.data('base-price')) || 0,
			qty: qty
		};

		if ($card.data('has-variants') === true || $card.data('has-variants') === 'true') {
			let variants = [];
			$card.find('.fd-hidden-variants .v-data').each(function() {
				variants.push({ name: $(this).data('vname'), price: $(this).data('vprice') });
			});
			openVModal(itemData, variants);
		} else {
			addToCart(itemData, '', 0);
			resetCard($card);
		}
	});

	$('#vmodal-confirm-btn').off('click').on('click', function() {
		const $selected = $('.fd-v-row.selected');
		if ($selected.length === 0) return;
		
		const vName = $selected.data('vname');
		const vPrice = parseFloat($selected.data('vprice')) || 0;

		addToCart(pendingItem, vName, vPrice);
		
		$('#fd-variant-modal').removeClass('active');
		resetCard($(`.fd-food-card[data-id="${pendingItem.id}"]`));
	});

	function addToCart(item, vName, vPrice) {
		const exist = cart.find(i => i.name === item.name && i.vName === vName);
		let finalUnitPrice = vPrice > 0 ? vPrice : item.price;

		if (exist) {
			exist.qty += item.qty; 
		} else {
			cart.push({ 
				name: item.name, 
				price: finalUnitPrice, 
				qty: item.qty, 
				vName: vName, 
				vPrice: 0 
			});
		}
		updateCart();
	}

	function resetCard($card) {
		const $btn = $card.find('.order-btn');
		const oldHtml = $btn.html();
		$btn.html('<?php echo esc_js( __( 'Added!', 'awesome-food-delivery' ) ); ?>').prop('disabled', true).css('background', '#10b981');
		setTimeout(() => {
			$card.find('.fd-item-qty').text(0);
			$btn.html(oldHtml).prop('disabled', false).css('background', '');
		}, 800);
	}

	// Helper UI Events.
	$(document).on('click', '.fd-item-plus', function() {
		let s = $(this).siblings('.fd-item-qty');
		s.text((parseInt(s.text(), 10) || 0) + 1);
	});
	$(document).on('click', '.fd-item-minus', function() {
		let s = $(this).siblings('.fd-item-qty');
		let val = parseInt(s.text(), 10) || 0;
		if (val > 0) s.text(val - 1);
	});
	
	$(document).on('click', '.fd-plus', function() {
		cart[$(this).data('index')].qty += 1;
		updateCart();
	});
	$(document).on('click', '.fd-minus', function() { 
		const idx = $(this).data('index'); 
		if (cart[idx].qty > 1) {
			cart[idx].qty -= 1;
		} else {
			cart.splice(idx, 1);
		} 
		updateCart(); 
	});
	$(document).on('click', '.fd-delete', function() {
		cart.splice($(this).data('index'), 1);
		updateCart();
	});

	$('#fd-open-cats').on('click', function() { $('#fd-cat-drawer, #fd-overlay').addClass('active'); });
	$('#fd-mobile-trigger').on('click', function() { $('#fd-cart-sidebar, #fd-overlay').addClass('active'); });
	$('#fd-close-cats, .fd-close-cart, #fd-overlay').on('click', function() { $('.fd-cat-drawer, .fd-cart-sidebar, #fd-overlay').removeClass('active'); });

	$('#fd-menu-search').on('keyup', function() {
		let val = $(this).val().toLowerCase();
		$('.fd-food-card').each(function() {
			$(this).toggle(String($(this).data('title')).indexOf(val) > -1);
		});
	});

	$('input[name="order_type"], #fd-tip-amount, #fd-scheduled-time').on('change input', function() {
		if ($(this).attr('id') === 'fd-scheduled-time') {
			localStorage.setItem('fd_scheduled_time', $(this).val());
		}
		updateCart();
	});

	$(document).on('click', '#fd-checkout-trigger', function(e) {
		e.preventDefault();
		if (cart.length === 0) return;

		const selectedTime = $('#fd-scheduled-time').val();
		if (!selectedTime) {
			alert("<?php echo esc_js( __( 'Please select a pre-order time first.', 'awesome-food-delivery' ) ); ?>");
			$('#fd-scheduled-time').focus();
			return;
		}

		localStorage.setItem('fd_scheduled_time', selectedTime);
		localStorage.setItem('fd_kitchen_notes', $('#fd-kitchen-notes').val());
		localStorage.setItem('fd_order_type', $('input[name="order_type"]:checked').val());
		localStorage.setItem('fd_tip_amount', Math.max(0, parseFloat($('#fd-tip-amount').val()) || 0));
		
		const isLoggedIn = <?php echo $is_logged_in; ?>;
		if (isLoggedIn) { 
			window.location.href = "<?php echo esc_url( home_url( '/checkout/' ) ); ?>"; 
		} else { 
			window.location.href = "<?php echo esc_url_raw( $redirect_after_login ); ?>"; 
		}
	});

	// Observer for category navigation.
	const observerOptions = { root: null, rootMargin: '-20% 0px -70% 0px', threshold: 0 };
	const observer = new IntersectionObserver((entries) => {
		entries.forEach(entry => {
			if (entry.isIntersecting) {
				const id = entry.target.getAttribute('id');
				const activeLink = $(`.fd-cat-grid-item[href="#${id}"]`);
				const catName = activeLink.find('span').text(); 

				$('.fd-cat-grid-item').removeClass('active-cat'); 
				activeLink.addClass('active-cat');
				
				if (catName) {
					$('#fd-current-cat-name').text(catName);
				}

				if (activeLink.length > 0) {
					activeLink[0].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'start' });
				}
			}
		});
	}, observerOptions);

	document.querySelectorAll('.food-menu').forEach((section) => {
		observer.observe(section);
	});

	updateCart();
});
</script>

<?php
return ob_get_clean();
}
add_shortcode( 'fd_food_items', 'fd_food_items_shortcode' );