<?php
/**
 * MASTER POS TERMINAL - TOUCH BUTTON-DRIVEN ULTRA-SMOOTH UI/UX EDITION
 * Flow: Top Mode (Delivery/Collection) -> Dynamic Client Info -> Category Buttons -> Pop-Down Item Buttons
 *       -> Right Live Receipt with Inline Variant/Extras Editor, Inline Discount %, and Cash/Card Selector.
 * Prefix: afd-
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'fd_manual_order_tab' ) ) {
	/**
	 * Render the Button-Driven Touch POS Terminal dashboard.
	 */
	function fd_manual_order_tab() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
		}

		$currency = get_option( 'fd_currency', '£' );

		// 1. SETTINGS SYNC.
		$config = array(
			'srv_fee'       => floatval( get_option( 'afd_service_charge', '0.50' ) ),
			'del_fee'       => floatval( get_option( 'afd_delivery_charge', '1.00' ) ),
			'bag_fee'       => floatval( get_option( 'afd_bag_charge', '0.10' ) ),
			'del_disc_pct'  => floatval( get_option( 'afd_delivery_discount_percent', '0' ) ),
			'coll_disc_pct' => floatval( get_option( 'afd_collection_discount_percent', '0' ) ),
		);

		// 2. CATEGORIES VAULT (Sorted by fd_category_order).
		$categories_vault = array();
		$terms            = get_terms(
			array(
				'taxonomy'   => 'food_category',
				'hide_empty' => false,
			)
		);

		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			usort(
				$terms,
				function ( $a, $b ) {
					$order_a = intval( get_term_meta( $a->term_id, 'fd_category_order', true ) );
					$order_b = intval( get_term_meta( $b->term_id, 'fd_category_order', true ) );
					return ( $order_a === $order_b ) ? strcmp( $a->name, $b->name ) : ( $order_a - $order_b );
				}
			);

			foreach ( $terms as $term ) {
				$categories_vault[] = array(
					'id'   => intval( $term->term_id ),
					'name' => (string) $term->name,
				);
			}
		}

		// 3. PRODUCTS & VARIANTS VAULT.
		$items_vault = array();
		$posts       = get_posts(
			array(
				'post_type'      => 'food_item',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		if ( ! empty( $posts ) && ! is_wp_error( $posts ) ) {
			foreach ( $posts as $p ) {
				$cat_ids      = wp_get_post_terms( $p->ID, 'food_category', array( 'fields' => 'ids' ) );
				$cat_ids      = ( ! is_wp_error( $cat_ids ) && is_array( $cat_ids ) ) ? array_map( 'intval', $cat_ids ) : array();
				$raw_variants = get_post_meta( $p->ID, 'item_variants', true );
				$variants     = array();

				if ( ! empty( $raw_variants ) && is_array( $raw_variants ) ) {
					foreach ( $raw_variants as $v ) {
						if ( empty( $v['name'] ) ) {
							continue;
						}
						$variants[] = array(
							'name'  => (string) $v['name'],
							'price' => isset( $v['price'] ) ? floatval( $v['price'] ) : 0.0,
						);
					}
				}

				$base_price = floatval( get_post_meta( $p->ID, 'price', true ) ?: 0 );
				if ( 0.0 === $base_price && ! empty( $variants ) ) {
					$base_price = $variants[0]['price'];
				}

				$items_vault[] = array(
					'id'       => intval( $p->ID ),
					'name'     => (string) $p->post_title,
					'price'    => $base_price,
					'cats'     => $cat_ids,
					'variants' => $variants,
				);
			}
		}

		// 4. EXTRAS VAULT.
		$extras_vault = array();
		$raw_extras   = get_option( 'fd_extras', array() );
		if ( is_array( $raw_extras ) && ! empty( $raw_extras ) ) {
			foreach ( $raw_extras as $ext_id => $ext_item ) {
				if ( ! is_array( $ext_item ) || empty( $ext_item['name'] ) ) {
					continue;
				}
				$extras_vault[] = array(
					'id'    => (string) $ext_id,
					'name'  => (string) $ext_item['name'],
					'price' => isset( $ext_item['price'] ) ? floatval( $ext_item['price'] ) : 0.0,
				);
			}
		}

		$cats_json   = wp_json_encode( $categories_vault, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		$vault_json  = wp_json_encode( $items_vault, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		$extras_json = wp_json_encode( $extras_vault, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		$config_json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		?>

		<div class="afd-pos-wrapper" id="afd-pos-app">
			<form id="afd-master-pos-form">
				<?php wp_nonce_field( 'afd_pos_action', 'afd_pos_nonce' ); ?>
				<input type="hidden" id="afd-mode-toggle" name="o_type" value="delivery">
				<input type="hidden" id="afd-pay-toggle" name="pay_method" value="cash">

				<div class="afd-layout-grid">
					<!-- LEFT WORKSPACE: MODE & CUSTOMER + CATEGORY & POP-DOWN ITEM BUTTONS -->
					<div class="afd-entry-zone">

						<!-- TOP MODE BAR + CUSTOMER DETAILS -->
						<div class="afd-card-bento">
							<div class="afd-top-mode-bar">
								<div class="afd-segment-group" role="group" aria-label="<?php esc_attr_e( 'Mode', 'awesome-food-delivery' ); ?>">
									<button type="button" class="afd-seg-btn is-active" data-mode="delivery">🚀 <?php esc_html_e( 'Delivery', 'awesome-food-delivery' ); ?></button>
									<button type="button" class="afd-seg-btn" data-mode="collection">🛍️ <?php esc_html_e( 'Collection', 'awesome-food-delivery' ); ?></button>
								</div>
								<div class="afd-step-pill" id="afd-client-heading"><?php esc_html_e( 'Delivery', 'awesome-food-delivery' ); ?></div>
							</div>

							<div class="afd-row-3 mt-12">
								<div class="afd-group">
									<label><?php esc_html_e( 'Phone', 'awesome-food-delivery' ); ?></label>
									<input type="text" name="c_phone" placeholder="<?php esc_attr_e( 'Phone', 'awesome-food-delivery' ); ?>" required>
								</div>
								<div class="afd-group">
									<label><?php esc_html_e( 'Name', 'awesome-food-delivery' ); ?></label>
									<input type="text" name="c_name" placeholder="<?php esc_attr_e( 'Name', 'awesome-food-delivery' ); ?>" required>
								</div>
								<div class="afd-group">
									<label><?php esc_html_e( 'Email', 'awesome-food-delivery' ); ?></label>
									<input type="email" name="c_email" placeholder="<?php esc_attr_e( 'Email', 'awesome-food-delivery' ); ?>">
								</div>
							</div>

							<!-- DELIVERY ADDRESS (HIDDEN AUTOMATICALLY IN COLLECTION MODE) -->
							<div id="afd-delivery-address-block">
								<div class="afd-sub-divider"><?php esc_html_e( 'Address', 'awesome-food-delivery' ); ?></div>
								<div class="afd-row-5">
									<div class="afd-group"><label><?php esc_html_e( 'Flat', 'awesome-food-delivery' ); ?></label><input type="text" name="a_flat"></div>
									<div class="afd-group"><label><?php esc_html_e( 'Building', 'awesome-food-delivery' ); ?></label><input type="text" name="a_build"></div>
									<div class="afd-group"><label><?php esc_html_e( 'Door', 'awesome-food-delivery' ); ?></label><input type="text" name="a_door"></div>
									<div class="afd-group"><label><?php esc_html_e( 'Road', 'awesome-food-delivery' ); ?></label><input type="text" name="a_road"></div>
									<div class="afd-group"><label><?php esc_html_e( 'Postcode', 'awesome-food-delivery' ); ?></label><input type="text" name="a_zip" style="text-transform:uppercase; font-weight:800;"></div>
								</div>
							</div>
						</div>

						<!-- CATEGORY BUTTONS -> POP-DOWN ITEM BUTTONS -->
						<div class="afd-card-bento mt-14">
							<div class="afd-cat-header">
								<div class="afd-card-label" style="margin-bottom:0;"><?php esc_html_e( 'Categories', 'awesome-food-delivery' ); ?></div>
								<input type="text" id="afd-quick-filter" class="afd-quick-filter" placeholder="<?php esc_attr_e( 'Filter...', 'awesome-food-delivery' ); ?>" autocomplete="off">
							</div>

							<div id="afd-category-grid" class="afd-category-grid mt-10"></div>

							<!-- POP-DOWN ITEMS PANEL (UNVEILS WHEN CATEGORY IS CLICKED) -->
							<div id="afd-popdown-panel" class="afd-popdown-panel">
								<div class="afd-popdown-bar">
									<span class="afd-popdown-title" id="afd-active-cat-title"><?php esc_html_e( 'Items', 'awesome-food-delivery' ); ?></span>
									<span class="afd-popdown-count" id="afd-active-cat-count">0</span>
								</div>
								<div id="afd-items-button-grid" class="afd-items-button-grid"></div>
							</div>
						</div>

						<!-- NOTES -->
						<div class="afd-card-bento mt-14">
							<div class="afd-row-2" id="afd-notes-grid">
								<div class="afd-group">
									<label><?php esc_html_e( 'Kitchen', 'awesome-food-delivery' ); ?></label>
									<textarea id="afd-note-kit" name="n_kit" rows="1" placeholder="<?php esc_attr_e( 'Kitchen', 'awesome-food-delivery' ); ?>"></textarea>
									<div class="afd-note-chips" data-target="afd-note-kit">
										<button type="button" class="afd-chip-btn" data-note="<?php esc_attr_e( 'Spicy', 'awesome-food-delivery' ); ?>"><?php esc_html_e( 'Spicy', 'awesome-food-delivery' ); ?></button>
										<button type="button" class="afd-chip-btn" data-note="<?php esc_attr_e( 'Mild', 'awesome-food-delivery' ); ?>"><?php esc_html_e( 'Mild', 'awesome-food-delivery' ); ?></button>
										<button type="button" class="afd-chip-btn" data-note="<?php esc_attr_e( 'No-salad', 'awesome-food-delivery' ); ?>"><?php esc_html_e( 'No-salad', 'awesome-food-delivery' ); ?></button>
									</div>
								</div>
								<div class="afd-group" id="afd-delivery-note-group">
									<label><?php esc_html_e( 'Delivery', 'awesome-food-delivery' ); ?></label>
									<textarea id="afd-note-del" name="n_del" rows="1" placeholder="<?php esc_attr_e( 'Delivery', 'awesome-food-delivery' ); ?>"></textarea>
									<div class="afd-note-chips" data-target="afd-note-del">
										<button type="button" class="afd-chip-btn" data-note="<?php esc_attr_e( 'Ring', 'awesome-food-delivery' ); ?>"><?php esc_html_e( 'Ring', 'awesome-food-delivery' ); ?></button>
										<button type="button" class="afd-chip-btn" data-note="<?php esc_attr_e( 'Door', 'awesome-food-delivery' ); ?>"><?php esc_html_e( 'Door', 'awesome-food-delivery' ); ?></button>
										<button type="button" class="afd-chip-btn" data-note="<?php esc_attr_e( 'Call', 'awesome-food-delivery' ); ?>"><?php esc_html_e( 'Call', 'awesome-food-delivery' ); ?></button>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- RIGHT SIDEBAR: LIVE RECEIPT + INLINE ITEM EDITOR + INLINE DISCOUNT + PAYMENT -->
					<div class="afd-receipt-zone">
						<div class="afd-sticky-receipt">
							<div class="afd-summary-topbar">
								<div class="afd-summary-tags">
									<span class="afd-tag-pill afd-tag-mode" id="s-mode-badge"><?php esc_html_e( 'Delivery', 'awesome-food-delivery' ); ?></span>
									<span class="afd-tag-pill afd-tag-pay" id="s-pay-badge"><?php esc_html_e( 'Cash', 'awesome-food-delivery' ); ?></span>
								</div>
								<button type="button" id="afd-reset-pos" class="afd-btn-reset">
									<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Reset', 'awesome-food-delivery' ); ?>
								</button>
							</div>

							<!-- SELECTED ITEMS LIST WITH INLINE EDITOR -->
							<div id="afd-receipt-list" class="afd-receipt-list mt-10">
								<div class="afd-empty-state"><?php esc_html_e( 'Tap a category & item', 'awesome-food-delivery' ); ?></div>
							</div>

							<!-- INLINE DISCOUNT CONTROL (NO POPUP) -->
							<div class="afd-inline-discount-bar mt-10">
								<span class="afd-disc-label"><?php esc_html_e( 'Discount', 'awesome-food-delivery' ); ?> (%)</span>
								<div class="afd-disc-controls">
									<button type="button" class="afd-disc-step" id="afd-disc-minus">−</button>
									<input type="number" id="afd-disc-input" name="discount_percent" value="0" min="0" max="100" step="1">
									<button type="button" class="afd-disc-step" id="afd-disc-plus">+</button>
								</div>
							</div>

							<!-- BREAKDOWN -->
							<div class="afd-math-stack mt-10">
								<div class="math-line">
									<span><?php esc_html_e( 'Subtotal', 'awesome-food-delivery' ); ?></span>
									<strong><?php echo esc_html( $currency ); ?><span id="m-sub">0.00</span></strong>
								</div>
								<div class="math-line text-discount">
									<span><?php esc_html_e( 'Discount', 'awesome-food-delivery' ); ?> <small id="m-disc-pct">(0%)</small></span>
									<strong>-<?php echo esc_html( $currency ); ?><span id="m-disc">0.00</span></strong>
								</div>
								<div class="math-line">
									<span><?php esc_html_e( 'Service', 'awesome-food-delivery' ); ?></span>
									<strong><?php echo esc_html( $currency ); ?><span id="m-srv"><?php echo esc_html( number_format( $config['srv_fee'], 2 ) ); ?></span></strong>
								</div>
								<div class="math-line" id="del-fee-row">
									<span><?php esc_html_e( 'Delivery', 'awesome-food-delivery' ); ?></span>
									<strong><?php echo esc_html( $currency ); ?><span id="m-del"><?php echo esc_html( number_format( $config['del_fee'], 2 ) ); ?></span></strong>
								</div>
								<div class="math-line">
									<span><?php esc_html_e( 'Bag', 'awesome-food-delivery' ); ?></span>
									<strong><?php echo esc_html( $currency ); ?><span id="m-bag"><?php echo esc_html( number_format( $config['bag_fee'], 2 ) ); ?></span></strong>
								</div>
							</div>

							<!-- PAYMENT METHOD BUTTONS (CASH / CARD) -->
							<div class="afd-pay-selector mt-10" role="group" aria-label="<?php esc_attr_e( 'Payment', 'awesome-food-delivery' ); ?>">
								<button type="button" class="afd-pay-btn is-active" data-pay="cash">💵 <?php esc_html_e( 'Cash', 'awesome-food-delivery' ); ?></button>
								<button type="button" class="afd-pay-btn" data-pay="card">💳 <?php esc_html_e( 'Card', 'awesome-food-delivery' ); ?></button>
							</div>

							<!-- CASH TENDERED & CHANGE -->
							<div id="afd-cash-box" class="afd-cash-box mt-8">
								<div class="afd-cash-row">
									<label for="afd-cash-tendered"><?php esc_html_e( 'Cash', 'awesome-food-delivery' ); ?></label>
									<input type="number" id="afd-cash-tendered" name="cash_tendered" step="0.01" min="0" placeholder="0.00">
								</div>
								<div class="afd-change-line">
									<span><?php esc_html_e( 'Change', 'awesome-food-delivery' ); ?></span>
									<strong><?php echo esc_html( $currency ); ?><span id="m-change">0.00</span></strong>
								</div>
							</div>

							<!-- GRAND TOTAL -->
							<div class="afd-total-card mt-10">
								<div class="afd-total-meta">
									<span><?php esc_html_e( 'Total', 'awesome-food-delivery' ); ?></span>
									<span class="afd-total-count" id="m-qty-badge">0x</span>
								</div>
								<h3><?php echo esc_html( $currency ); ?><span id="m-grand">0.00</span></h3>
							</div>

							<button type="submit" class="afd-btn-finalize"><?php esc_html_e( 'Order', 'awesome-food-delivery' ); ?></button>
						</div>
					</div>
				</div>
			</form>
		</div>

		<style>
			:root {
				--afd-ease: cubic-bezier(0.22, 1, 0.36, 1);
				--afd-spring: cubic-bezier(0.34, 1.56, 0.64, 1);
			}

			@keyframes afdFadeUp {
				from { opacity: 0; transform: translateY(8px); }
				to { opacity: 1; transform: translateY(0); }
			}

			@keyframes afdPopDown {
				from { opacity: 0; transform: translateY(-10px) scale(0.99); }
				to { opacity: 1; transform: translateY(0) scale(1); }
			}

			@keyframes afdCardIn {
				from { opacity: 0; transform: translateX(8px); }
				to { opacity: 1; transform: translateX(0); }
			}

			.afd-pos-wrapper { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; background: radial-gradient(circle at top left, #eef2ff 0%, #f1f5f9 45%, #f8fafc 100%); padding: 14px 16px 20px; color: #0f172a; font-size: 16px; border-radius: 22px; min-height: calc(100vh - 105px); box-sizing: border-box; }
			.afd-layout-grid { display: grid; grid-template-columns: 1fr 385px; gap: 16px; align-items: start; }
			.afd-card-bento { background: rgba(255, 255, 255, 0.98); border-radius: 20px; padding: 16px 18px; border: 1.5px solid #e2e8f0; box-shadow: 0 8px 22px -12px rgba(15, 23, 42, 0.09); transition: border-color 0.22s var(--afd-ease), box-shadow 0.22s var(--afd-ease); }
			.afd-card-bento:hover { border-color: #cbd5e1; box-shadow: 0 12px 26px -12px rgba(15, 23, 42, 0.12); }
			.afd-card-label { font-size: 13px; font-weight: 900; text-transform: uppercase; color: #334155; letter-spacing: 0.7px; }
			.afd-sub-divider { font-size: 11px; font-weight: 900; color: #64748b; text-transform: uppercase; letter-spacing: 0.8px; margin: 14px 0 8px; display: flex; align-items: center; gap: 10px; }
			.afd-sub-divider::after { content: ""; flex: 1; height: 1px; background: linear-gradient(90deg, #e2e8f0 0%, transparent 100%); }

			/* Top Mode Bar */
			.afd-top-mode-bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
			.afd-segment-group { display: inline-grid; grid-template-columns: 1fr 1fr; gap: 6px; background: #f1f5f9; padding: 5px; border-radius: 15px; border: 1px solid #cbd5e1; min-width: 310px; }
			.afd-seg-btn { border: none; background: transparent; padding: 11px 18px; border-radius: 11px; font-size: 17px; font-weight: 800; color: #334155; cursor: pointer; transition: background-color 0.22s var(--afd-ease), color 0.22s var(--afd-ease), transform 0.18s var(--afd-spring), box-shadow 0.22s var(--afd-ease); }
			.afd-seg-btn:hover { background: rgba(255,255,255,0.85); color: #0f172a; }
			.afd-seg-btn:active { transform: scale(0.97); }
			.afd-seg-btn.is-active { background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); color: #fff; box-shadow: 0 8px 16px -4px rgba(79, 70, 229, 0.42); }
			.afd-step-pill { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; padding: 6px 14px; border-radius: 999px; font-size: 13px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.6px; transition: all 0.2s var(--afd-ease); }

			/* Customer Grid */
			.afd-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
			.afd-row-2.is-single { grid-template-columns: 1fr; }
			.afd-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
			.afd-row-5 { display: grid; grid-template-columns: 0.7fr 1fr 0.7fr 1.5fr 1.1fr; gap: 8px; }
			.afd-group label { display: block; font-size: 13px; font-weight: 800; margin-bottom: 4px; color: #334155; text-transform: uppercase; letter-spacing: 0.4px; }
			.afd-group input, .afd-group textarea { width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 11px; font-size: 15px; font-weight: 600; color: #0f172a; background: #f8fafc; box-sizing: border-box; transition: border-color 0.2s var(--afd-ease), background-color 0.2s var(--afd-ease), box-shadow 0.2s var(--afd-ease); }
			.afd-group input:hover, .afd-group textarea:hover { border-color: #94a3b8; background: #fff; }
			.afd-group input:focus, .afd-group textarea:focus { outline: none; border-color: #4f46e5; background: #fff; box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.14); }

			/* Category Touch Buttons */
			.afd-cat-header { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
			.afd-quick-filter { width: 195px; padding: 8px 12px; border: 1.5px solid #cbd5e1; border-radius: 11px; font-size: 14px; font-weight: 700; color: #0f172a; background: #f8fafc; transition: all 0.2s var(--afd-ease); }
			.afd-quick-filter:focus { outline: none; border-color: #4f46e5; background: #fff; box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12); }
			.afd-category-grid { display: flex; flex-wrap: wrap; gap: 9px; }
			.afd-cat-btn { background: #f1f5f9; color: #1e293b; border: 1.5px solid #cbd5e1; padding: 12px 18px; border-radius: 14px; font-size: 16px; font-weight: 800; cursor: pointer; transition: background-color 0.2s var(--afd-ease), color 0.2s var(--afd-ease), border-color 0.2s var(--afd-ease), transform 0.18s var(--afd-spring), box-shadow 0.2s var(--afd-ease); }
			.afd-cat-btn:hover { background: #e2e8f0; border-color: #94a3b8; transform: translateY(-1px); }
			.afd-cat-btn:active { transform: scale(0.97); }
			.afd-cat-btn.is-active { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #fff; border-color: #0f172a; box-shadow: 0 8px 18px -5px rgba(15, 23, 42, 0.36); }

			/* Pop-Down Items Panel */
			.afd-popdown-panel { margin-top: 14px; background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 17px; padding: 14px; animation: afdPopDown 0.24s var(--afd-ease); }
			.afd-popdown-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0; }
			.afd-popdown-title { font-size: 13px; font-weight: 900; text-transform: uppercase; color: #4f46e5; letter-spacing: 0.6px; }
			.afd-popdown-count { background: #eef2ff; color: #4338ca; font-size: 12px; font-weight: 800; padding: 2px 10px; border-radius: 999px; }
			.afd-items-button-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(175px, 1fr)); gap: 10px; max-height: 310px; overflow-y: auto; padding-right: 4px; }
			.afd-items-button-grid::-webkit-scrollbar, .afd-receipt-list::-webkit-scrollbar { width: 5px; }
			.afd-items-button-grid::-webkit-scrollbar-thumb, .afd-receipt-list::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }

			.afd-item-tile { display: flex; flex-direction: column; justify-content: space-between; align-items: flex-start; gap: 7px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 15px; padding: 12px 14px; text-align: left; cursor: pointer; animation: afdFadeUp 0.24s var(--afd-ease) backwards; transition: border-color 0.2s var(--afd-ease), background-color 0.2s var(--afd-ease), transform 0.18s var(--afd-spring), box-shadow 0.2s var(--afd-ease); }
			.afd-item-tile:hover { border-color: #4f46e5; background: #eef2ff; transform: translateY(-2px); box-shadow: 0 10px 18px -6px rgba(79, 70, 229, 0.28); }
			.afd-item-tile:active { transform: scale(0.96); }
			.afd-item-tile-name { font-size: 15px; font-weight: 800; color: #0f172a; line-height: 1.25; }
			.afd-item-tile-meta { display: flex; justify-content: space-between; align-items: center; width: 100%; }
			.afd-item-tile-price { font-size: 15px; font-weight: 900; color: #059669; }
			.afd-item-tile-var { font-size: 11px; font-weight: 800; background: #f1f5f9; color: #475569; padding: 2px 7px; border-radius: 6px; text-transform: uppercase; }

			/* Quick Note Chips */
			.afd-note-chips { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 7px; }
			.afd-chip-btn { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 999px; padding: 4px 11px; font-size: 12px; font-weight: 700; cursor: pointer; transition: all 0.16s var(--afd-ease); }
			.afd-chip-btn:hover { background: #eef2ff; border-color: #4f46e5; color: #3730a3; transform: translateY(-1px); }
			.afd-chip-btn:active { transform: scale(0.95); }

			/* Right Sidebar Receipt & Inline Editor */
			.afd-sticky-receipt { background: #fff; border-radius: 22px; padding: 18px; border: 1.5px solid #cbd5e1; position: sticky; top: 34px; box-shadow: 0 16px 34px -12px rgba(15, 23, 42, 0.15); }
			.afd-summary-topbar { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding-bottom: 10px; border-bottom: 1.5px solid #f1f5f9; }
			.afd-summary-tags { display: flex; gap: 5px; align-items: center; }
			.afd-tag-pill { padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; text-transform: uppercase; transition: all 0.2s var(--afd-ease); }
			.afd-tag-mode { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; }
			.afd-tag-pay { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
			.afd-btn-reset { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 6px 11px; border-radius: 9px; font-size: 12px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; transition: all 0.18s var(--afd-ease); }
			.afd-btn-reset:hover { background: #e2e8f0; color: #0f172a; transform: translateY(-1px); }
			.afd-btn-reset:active { transform: scale(0.96); }

			.afd-receipt-list { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 10px; min-height: 110px; max-height: 290px; overflow-y: auto; }
			.afd-empty-state { text-align: center; color: #94a3b8; padding: 32px 0; font-style: italic; font-size: 14px; font-weight: 600; }

			.afd-cart-card { background: #fff; border: 1.5px solid #e2e8f0; border-radius: 13px; padding: 10px 11px; margin-bottom: 8px; animation: afdCardIn 0.2s var(--afd-ease); transition: border-color 0.2s var(--afd-ease), box-shadow 0.2s var(--afd-ease); }
			.afd-cart-card:last-child { margin-bottom: 0; }
			.afd-cart-card.is-editing { border-color: #4f46e5; box-shadow: 0 6px 14px -4px rgba(79, 70, 229, 0.16); }
			.afd-cart-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
			.afd-cart-title { font-size: 15px; font-weight: 800; color: #0f172a; line-height: 1.25; }
			.afd-cart-sub { font-size: 12px; font-weight: 700; color: #4f46e5; margin-top: 2px; }
			.afd-cart-actions { display: flex; align-items: center; justify-content: space-between; margin-top: 8px; padding-top: 7px; border-top: 1px dashed #e2e8f0; }
			.afd-mini-qty { display: inline-flex; align-items: center; gap: 6px; background: #f1f5f9; padding: 2px 6px; border-radius: 9px; }
			.afd-mini-qty button { border: none; background: #fff; width: 24px; height: 24px; border-radius: 6px; font-weight: 900; font-size: 15px; cursor: pointer; color: #0f172a; transition: all 0.15s var(--afd-spring); }
			.afd-mini-qty button:hover { background: #4f46e5; color: #fff; }
			.afd-mini-qty button:active { transform: scale(0.9); }
			.afd-mini-qty span { font-size: 14px; font-weight: 900; min-width: 18px; text-align: center; }
			.afd-cart-tools { display: flex; align-items: center; gap: 6px; }
			.afd-edit-toggle { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; border-radius: 7px; padding: 4px 9px; font-size: 11px; font-weight: 800; cursor: pointer; text-transform: uppercase; transition: all 0.15s var(--afd-ease); }
			.afd-edit-toggle:hover { background: #4f46e5; color: #fff; }
			.afd-del-item { background: #fee2e2; color: #dc2626; border: none; border-radius: 7px; width: 24px; height: 24px; font-weight: 900; cursor: pointer; transition: all 0.15s var(--afd-spring); }
			.afd-del-item:hover { background: #dc2626; color: #fff; }
			.afd-del-item:active { transform: scale(0.9); }

			/* Inline Item Editor Drawer (Variants + Extras) */
			.afd-inline-editor { margin-top: 9px; padding-top: 9px; border-top: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 8px; animation: afdPopDown 0.18s var(--afd-ease); }
			.afd-ed-label { font-size: 11px; font-weight: 900; text-transform: uppercase; color: #64748b; margin-bottom: 4px; display: block; }
			.afd-pill-wrap { display: flex; flex-wrap: wrap; gap: 5px; }
			.afd-var-pill, .afd-ext-pill { border: 1px solid #cbd5e1; background: #f8fafc; color: #1e293b; border-radius: 8px; padding: 5px 9px; font-size: 12px; font-weight: 700; cursor: pointer; transition: all 0.15s var(--afd-ease); }
			.afd-var-pill:hover, .afd-ext-pill:hover { border-color: #94a3b8; background: #f1f5f9; }
			.afd-var-pill.is-on { background: #0f172a; color: #fff; border-color: #0f172a; }
			.afd-ext-pill.is-on { background: #4f46e5; color: #fff; border-color: #4f46e5; }

			/* Inline Discount Bar */
			.afd-inline-discount-bar { display: flex; justify-content: space-between; align-items: center; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 13px; padding: 8px 12px; }
			.afd-disc-label { font-size: 13px; font-weight: 900; color: #065f46; text-transform: uppercase; }
			.afd-disc-controls { display: flex; align-items: center; gap: 5px; }
			.afd-disc-step { width: 28px; height: 28px; border: none; border-radius: 8px; background: #059669; color: #fff; font-size: 17px; font-weight: 900; cursor: pointer; transition: all 0.15s var(--afd-spring); }
			.afd-disc-step:hover { background: #047857; }
			.afd-disc-step:active { transform: scale(0.92); }
			#afd-disc-input { width: 56px; padding: 4px 6px; border: 1.5px solid #6ee7b7; border-radius: 8px; text-align: center; font-size: 15px; font-weight: 900; color: #065f46; background: #fff; }

			/* Math Stack & Payment */
			.afd-math-stack { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 10px 12px; }
			.math-line { display: flex; justify-content: space-between; align-items: center; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155; transition: opacity 0.2s var(--afd-ease); }
			.math-line:last-child { margin-bottom: 0; }
			.math-line strong { font-weight: 800; color: #0f172a; }
			.text-discount, .text-discount strong { color: #059669; font-weight: 800; }

			.afd-pay-selector { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; background: #f1f5f9; padding: 5px; border-radius: 14px; border: 1px solid #cbd5e1; }
			.afd-pay-btn { border: none; background: transparent; padding: 10px; border-radius: 10px; font-size: 16px; font-weight: 800; color: #334155; cursor: pointer; transition: all 0.2s var(--afd-ease); }
			.afd-pay-btn:hover { background: rgba(255,255,255,0.75); }
			.afd-pay-btn:active { transform: scale(0.97); }
			.afd-pay-btn.is-active { background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #fff; box-shadow: 0 6px 14px -3px rgba(5, 150, 105, 0.42); }

			.afd-cash-box { background: #fff; border: 1.5px solid #cbd5e1; border-radius: 13px; padding: 9px 11px; animation: afdPopDown 0.18s var(--afd-ease); }
			.afd-cash-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
			.afd-cash-row label { font-size: 13px; font-weight: 800; color: #1e293b; margin: 0; }
			.afd-cash-row input { width: 115px; padding: 6px 9px; border: 1.5px solid #94a3b8; border-radius: 8px; font-size: 15px; font-weight: 800; text-align: right; background: #f8fafc; transition: all 0.18s var(--afd-ease); }
			.afd-cash-row input:focus { outline: none; border-color: #059669; background: #fff; }
			.afd-change-line { display: flex; justify-content: space-between; align-items: center; font-size: 15px; font-weight: 900; color: #047857; padding-top: 5px; border-top: 1px dashed #e2e8f0; }

			.afd-total-card { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #fff; padding: 14px 16px; border-radius: 16px; box-shadow: 0 12px 22px -8px rgba(15, 23, 42, 0.35); transition: transform 0.2s var(--afd-spring); }
			.afd-total-meta { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px; }
			.afd-total-meta span:first-child { font-size: 12px; font-weight: 900; text-transform: uppercase; color: #cbd5e1; letter-spacing: 0.8px; }
			.afd-total-count { background: rgba(74, 222, 128, 0.16); color: #4ade80; border: 1px solid rgba(74, 222, 128, 0.35); font-size: 12px; font-weight: 800; padding: 2px 8px; border-radius: 999px; }
			.afd-total-card h3 { font-size: 34px; font-weight: 900; margin: 0; color: #4ade80; text-align: right; }

			.afd-btn-finalize { width: 100%; background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); color: #fff; border: none; padding: 16px; border-radius: 15px; font-weight: 900; font-size: 19px; cursor: pointer; margin-top: 10px; box-shadow: 0 14px 24px -6px rgba(79, 70, 229, 0.48); transition: transform 0.2s var(--afd-spring), box-shadow 0.2s var(--afd-ease), filter 0.2s var(--afd-ease); }
			.afd-btn-finalize:hover { transform: translateY(-2px); box-shadow: 0 18px 28px -6px rgba(79, 70, 229, 0.58); filter: brightness(1.04); }
			.afd-btn-finalize:active { transform: scale(0.98); }
			.mt-14 { margin-top: 14px; } .mt-12 { margin-top: 12px; } .mt-10 { margin-top: 10px; } .mt-8 { margin-top: 8px; }

			@media (max-width: 1150px) {
				.afd-layout-grid { grid-template-columns: 1fr; }
				.afd-row-5, .afd-row-3 { grid-template-columns: 1fr 1fr; }
				.afd-sticky-receipt { position: static; }
			}
		</style>

		<script>
		(function() {
			function initAfdPos() {
				var app = document.getElementById('afd-pos-app');
				if (!app || app.dataset.afdInitialized === '1') {
					return;
				}
				app.dataset.afdInitialized = '1';

				var categories = <?php echo $cats_json ? $cats_json : '[]'; ?>;
				var itemsVault = <?php echo $vault_json ? $vault_json : '[]'; ?>;
				var extrasVault = <?php echo $extras_json ? $extras_json : '[]'; ?>;
				var config = <?php echo $config_json ? $config_json : '{}'; ?>;
				var currency = <?php echo wp_json_encode( $currency ); ?>;

				var allLabel = <?php echo wp_json_encode( __( 'All', 'awesome-food-delivery' ) ); ?>;
				var emptyCartText = <?php echo wp_json_encode( __( 'Tap a category & item', 'awesome-food-delivery' ) ); ?>;
				var noItemsText = <?php echo wp_json_encode( __( 'No items found', 'awesome-food-delivery' ) ); ?>;
				var editText = <?php echo wp_json_encode( __( 'Edit', 'awesome-food-delivery' ) ); ?>;
				var doneText = <?php echo wp_json_encode( __( 'Done', 'awesome-food-delivery' ) ); ?>;
				var sizeLabel = <?php echo wp_json_encode( __( 'Size / Variant', 'awesome-food-delivery' ) ); ?>;
				var extrasLabel = <?php echo wp_json_encode( __( 'Extras', 'awesome-food-delivery' ) ); ?>;
				var deliveryHeading = <?php echo wp_json_encode( __( 'Delivery', 'awesome-food-delivery' ) ); ?>;
				var collectionHeading = <?php echo wp_json_encode( __( 'Collection', 'awesome-food-delivery' ) ); ?>;
				var cashLabel = <?php echo wp_json_encode( __( 'Cash', 'awesome-food-delivery' ) ); ?>;
				var cardLabel = <?php echo wp_json_encode( __( 'Card', 'awesome-food-delivery' ) ); ?>;

				var modeInput = document.getElementById('afd-mode-toggle');
				var payInput = document.getElementById('afd-pay-toggle');
				var catGrid = document.getElementById('afd-category-grid');
				var itemsGrid = document.getElementById('afd-items-button-grid');
				var popPanel = document.getElementById('afd-popdown-panel');
				var activeCatTitle = document.getElementById('afd-active-cat-title');
				var activeCatCount = document.getElementById('afd-active-cat-count');
				var filterInput = document.getElementById('afd-quick-filter');
				var receiptList = document.getElementById('afd-receipt-list');
				var discInput = document.getElementById('afd-disc-input');
				var cashInput = document.getElementById('afd-cash-tendered');
				var resetBtn = document.getElementById('afd-reset-pos');
				var formEl = document.getElementById('afd-master-pos-form');

				var activeCatId = categories.length ? categories[0].id : 0;
				var cart = [];
				var editingUid = null;
				var currentGrand = 0;

				function getDefaultDiscount(mode) {
					return (mode === 'delivery') ? (parseFloat(config.del_disc_pct) || 0) : (parseFloat(config.coll_disc_pct) || 0);
				}

				if (discInput) {
					discInput.value = getDefaultDiscount('delivery');
				}

				function renderCategories() {
					if (!catGrid) return;
					catGrid.innerHTML = '';

					var list = [{ id: 0, name: allLabel }].concat(categories);
					for (var i = 0; i < list.length; i++) {
						var c = list[i];
						var btn = document.createElement('button');
						btn.type = 'button';
						btn.className = 'afd-cat-btn' + (activeCatId === c.id ? ' is-active' : '');
						btn.setAttribute('data-cat-id', String(c.id));
						btn.textContent = c.name;
						catGrid.appendChild(btn);
					}
				}

				function renderItemsButtons(animatePanel) {
					if (!itemsGrid) return;
					if (animatePanel && popPanel) {
						popPanel.style.animation = 'none';
						void popPanel.offsetWidth;
						popPanel.style.animation = 'afdPopDown 0.24s var(--afd-ease)';
					}
					itemsGrid.innerHTML = '';
					var q = filterInput ? filterInput.value.toLowerCase().trim() : '';

					var activeCatName = allLabel;
					for (var c = 0; c < categories.length; c++) {
						if (categories[c].id === activeCatId) {
							activeCatName = categories[c].name;
							break;
						}
					}
					if (activeCatTitle) {
						activeCatTitle.textContent = q ? (activeCatName + ' • "' + q + '"') : activeCatName;
					}

					var filtered = [];
					for (var i = 0; i < itemsVault.length; i++) {
						var it = itemsVault[i];
						var inCat = (activeCatId === 0) || (Array.isArray(it.cats) && it.cats.indexOf(activeCatId) !== -1);
						var matchQ = !q || String(it.name || '').toLowerCase().indexOf(q) !== -1;
						if (inCat && matchQ) {
							filtered.push(it);
						}
					}

					if (activeCatCount) {
						activeCatCount.textContent = String(filtered.length);
					}

					if (!filtered.length) {
						var emptyMsg = document.createElement('div');
						emptyMsg.className = 'afd-empty-state';
						emptyMsg.style.gridColumn = '1 / -1';
						emptyMsg.textContent = noItemsText;
						itemsGrid.appendChild(emptyMsg);
						return;
					}

					for (var j = 0; j < filtered.length; j++) {
						var item = filtered[j];
						var tile = document.createElement('button');
						tile.type = 'button';
						tile.className = 'afd-item-tile';
						tile.style.animationDelay = Math.min(j * 18, 180) + 'ms';
						tile.setAttribute('data-item-id', String(item.id));

						var nameDiv = document.createElement('div');
						nameDiv.className = 'afd-item-tile-name';
						nameDiv.textContent = item.name;

						var metaDiv = document.createElement('div');
						metaDiv.className = 'afd-item-tile-meta';

						var priceSpan = document.createElement('span');
						priceSpan.className = 'afd-item-tile-price';
						priceSpan.textContent = currency + (parseFloat(item.price) || 0).toFixed(2);
						metaDiv.appendChild(priceSpan);

						if (item.variants && item.variants.length) {
							var varSpan = document.createElement('span');
							varSpan.className = 'afd-item-tile-var';
							varSpan.textContent = item.variants[0].name;
							metaDiv.appendChild(varSpan);
						}

						tile.appendChild(nameDiv);
						tile.appendChild(metaDiv);
						itemsGrid.appendChild(tile);
					}
				}

				function findProductById(prodId) {
					for (var i = 0; i < itemsVault.length; i++) {
						if (itemsVault[i].id === prodId) {
							return itemsVault[i];
						}
					}
					return null;
				}

				function addItemToCart(prodId) {
					var prod = findProductById(prodId);
					if (!prod) return;

					var defaultVar = (prod.variants && prod.variants.length) ? prod.variants[0] : null;
					var unitPrice = defaultVar ? (parseFloat(defaultVar.price) || 0) : (parseFloat(prod.price) || 0);
					var varName = defaultVar ? defaultVar.name : '';

					for (var i = 0; i < cart.length; i++) {
						if (cart[i].prodId === prod.id && cart[i].variantName === varName && cart[i].extras.length === 0) {
							cart[i].qty += 1;
							renderCartAndMath();
							return;
						}
					}

					cart.push({
						uid: 'row_' + Date.now() + '_' + Math.floor(Math.random() * 10000),
						prodId: prod.id,
						name: prod.name,
						variantName: varName,
						basePrice: unitPrice,
						extras: [],
						qty: 1
					});
					renderCartAndMath();
				}

				function getCartLineTotal(entry) {
					var extraSum = 0;
					for (var i = 0; i < entry.extras.length; i++) {
						extraSum += (parseFloat(entry.extras[i].price) || 0);
					}
					return (entry.basePrice + extraSum) * entry.qty;
				}

				function updateCashChange() {
					var pay = payInput ? payInput.value : 'cash';
					var cashBox = document.getElementById('afd-cash-box');
					var changeSpan = document.getElementById('m-change');
					if (cashBox) {
						cashBox.style.display = (pay === 'cash') ? 'block' : 'none';
					}
					if (!changeSpan) return;
					var tendered = cashInput ? (parseFloat(cashInput.value) || 0) : 0;
					var diff = tendered - currentGrand;
					changeSpan.textContent = (diff > 0 ? diff : 0).toFixed(2);
				}

				function renderCartAndMath() {
					if (!receiptList) return;
					receiptList.innerHTML = '';

					var sub = 0;
					var totalQty = 0;

					if (!cart.length) {
						var emptyDiv = document.createElement('div');
						emptyDiv.className = 'afd-empty-state';
						emptyDiv.textContent = emptyCartText;
						receiptList.appendChild(emptyDiv);
					} else {
						for (var i = 0; i < cart.length; i++) {
							var entry = cart[i];
							var prod = findProductById(entry.prodId);
							var lineTotal = getCartLineTotal(entry);
							sub += lineTotal;
							totalQty += entry.qty;

							var isEditing = (editingUid === entry.uid);
							var card = document.createElement('div');
							card.className = 'afd-cart-card' + (isEditing ? ' is-editing' : '');
							card.setAttribute('data-uid', entry.uid);

							var topRow = document.createElement('div');
							topRow.className = 'afd-cart-top';

							var infoCol = document.createElement('div');
							var titleDiv = document.createElement('div');
							titleDiv.className = 'afd-cart-title';
							titleDiv.textContent = entry.name + (entry.variantName ? ' (' + entry.variantName + ')' : '');
							infoCol.appendChild(titleDiv);

							if (entry.extras.length) {
								var extNames = [];
								for (var e = 0; e < entry.extras.length; e++) {
									extNames.push('+ ' + entry.extras[e].name);
								}
								var subDiv = document.createElement('div');
								subDiv.className = 'afd-cart-sub';
								subDiv.textContent = extNames.join(', ');
								infoCol.appendChild(subDiv);
							}

							var priceStrong = document.createElement('strong');
							priceStrong.style.fontSize = '15px';
							priceStrong.textContent = currency + lineTotal.toFixed(2);

							topRow.appendChild(infoCol);
							topRow.appendChild(priceStrong);
							card.appendChild(topRow);

							var actRow = document.createElement('div');
							actRow.className = 'afd-cart-actions';

							var qtyBox = document.createElement('div');
							qtyBox.className = 'afd-mini-qty';
							qtyBox.innerHTML =
								'<button type="button" class="afd-c-minus">−</button>' +
								'<span>' + entry.qty + '</span>' +
								'<button type="button" class="afd-c-plus">+</button>';

							var toolsBox = document.createElement('div');
							toolsBox.className = 'afd-cart-tools';

							var hasOptions = (prod && prod.variants && prod.variants.length > 0) || (extrasVault && extrasVault.length > 0);
							if (hasOptions) {
								var editBtn = document.createElement('button');
								editBtn.type = 'button';
								editBtn.className = 'afd-edit-toggle';
								editBtn.textContent = isEditing ? doneText : editText;
								toolsBox.appendChild(editBtn);
							}

							var delBtn = document.createElement('button');
							delBtn.type = 'button';
							delBtn.className = 'afd-del-item';
							delBtn.textContent = '×';
							toolsBox.appendChild(delBtn);

							actRow.appendChild(qtyBox);
							actRow.appendChild(toolsBox);
							card.appendChild(actRow);

							if (isEditing && hasOptions) {
								var drawer = document.createElement('div');
								drawer.className = 'afd-inline-editor';

								if (prod && prod.variants && prod.variants.length) {
									var vLbl = document.createElement('span');
									vLbl.className = 'afd-ed-label';
									vLbl.textContent = sizeLabel;
									drawer.appendChild(vLbl);

									var vWrap = document.createElement('div');
									vWrap.className = 'afd-pill-wrap';
									for (var v = 0; v < prod.variants.length; v++) {
										var vr = prod.variants[v];
										var vBtn = document.createElement('button');
										vBtn.type = 'button';
										vBtn.className = 'afd-var-pill' + (entry.variantName === vr.name ? ' is-on' : '');
										vBtn.setAttribute('data-vname', vr.name);
										vBtn.setAttribute('data-vprice', String(vr.price));
										vBtn.textContent = vr.name + ' (' + currency + (parseFloat(vr.price) || 0).toFixed(2) + ')';
										vWrap.appendChild(vBtn);
									}
									drawer.appendChild(vWrap);
								}

								if (extrasVault && extrasVault.length) {
									var eLbl = document.createElement('span');
									eLbl.className = 'afd-ed-label';
									eLbl.textContent = extrasLabel;
									drawer.appendChild(eLbl);

									var eWrap = document.createElement('div');
									eWrap.className = 'afd-pill-wrap';
									for (var x = 0; x < extrasVault.length; x++) {
										var ex = extrasVault[x];
										var isExOn = false;
										for (var k = 0; k < entry.extras.length; k++) {
											if (entry.extras[k].id === ex.id) {
												isExOn = true;
												break;
											}
										}
										var eBtn = document.createElement('button');
										eBtn.type = 'button';
										eBtn.className = 'afd-ext-pill' + (isExOn ? ' is-on' : '');
										eBtn.setAttribute('data-eid', ex.id);
										eBtn.textContent = ex.name + ' (+' + currency + (parseFloat(ex.price) || 0).toFixed(2) + ')';
										eWrap.appendChild(eBtn);
									}
									drawer.appendChild(eWrap);
								}

								card.appendChild(drawer);
							}

							receiptList.appendChild(card);
						}
					}

					var mode = modeInput ? modeInput.value : 'delivery';
					var pct = discInput ? Math.min(100, Math.max(0, parseFloat(discInput.value) || 0)) : 0;
					var discountVal = (sub * pct) / 100;
					var afterDisc = sub - discountVal;

					var srvFee = parseFloat(config.srv_fee) || 0;
					var bagFee = parseFloat(config.bag_fee) || 0;
					var activeDelFee = (mode === 'delivery') ? (parseFloat(config.del_fee) || 0) : 0;

					var delRow = document.getElementById('del-fee-row');
					if (delRow) {
						delRow.style.opacity = (mode === 'collection') ? '0.35' : '1';
					}

					var grand = afterDisc + srvFee + activeDelFee + bagFee;
					currentGrand = grand;

					var mSub = document.getElementById('m-sub');
					var mDisc = document.getElementById('m-disc');
					var mDiscPct = document.getElementById('m-disc-pct');
					var mDel = document.getElementById('m-del');
					var mGrand = document.getElementById('m-grand');
					var mQtyBadge = document.getElementById('m-qty-badge');

					if (mSub) mSub.textContent = sub.toFixed(2);
					if (mDisc) mDisc.textContent = discountVal.toFixed(2);
					if (mDiscPct) mDiscPct.textContent = '(' + pct + '%)';
					if (mDel) mDel.textContent = activeDelFee.toFixed(2);
					if (mGrand) mGrand.textContent = grand.toFixed(2);
					if (mQtyBadge) mQtyBadge.textContent = totalQty + 'x';

					updateCashChange();
				}

				function syncModeUI(resetDiscount) {
					var mode = modeInput ? modeInput.value : 'delivery';
					var pay = payInput ? payInput.value : 'cash';
					var isCollection = (mode === 'collection');

					var headingEl = document.getElementById('afd-client-heading');
					var addrBlock = document.getElementById('afd-delivery-address-block');
					var delNoteGroup = document.getElementById('afd-delivery-note-group');
					var notesGrid = document.getElementById('afd-notes-grid');
					var modeBadge = document.getElementById('s-mode-badge');
					var payBadge = document.getElementById('s-pay-badge');

					if (headingEl) headingEl.textContent = isCollection ? collectionHeading : deliveryHeading;
					if (addrBlock) addrBlock.style.display = isCollection ? 'none' : 'block';
					if (delNoteGroup) delNoteGroup.style.display = isCollection ? 'none' : 'block';
					if (notesGrid) notesGrid.classList.toggle('is-single', isCollection);
					if (modeBadge) modeBadge.textContent = isCollection ? collectionHeading : deliveryHeading;
					if (payBadge) payBadge.textContent = (pay === 'card') ? cardLabel : cashLabel;

					if (resetDiscount && discInput) {
						discInput.value = getDefaultDiscount(mode);
					}
					renderCartAndMath();
				}

				app.addEventListener('click', function(e) {
					var target = e.target;

					var segBtn = target.closest ? target.closest('.afd-seg-btn') : null;
					if (segBtn) {
						var mode = segBtn.getAttribute('data-mode');
						var segBtns = app.querySelectorAll('.afd-seg-btn');
						for (var s = 0; s < segBtns.length; s++) segBtns[s].classList.remove('is-active');
						segBtn.classList.add('is-active');
						if (modeInput) modeInput.value = mode;
						syncModeUI(true);
						return;
					}

					var catBtn = target.closest ? target.closest('.afd-cat-btn') : null;
					if (catBtn) {
						activeCatId = parseInt(catBtn.getAttribute('data-cat-id'), 10) || 0;
						renderCategories();
						renderItemsButtons(true);
						return;
					}

					var itemTile = target.closest ? target.closest('.afd-item-tile') : null;
					if (itemTile) {
						var prodId = parseInt(itemTile.getAttribute('data-item-id'), 10) || 0;
						addItemToCart(prodId);
						return;
					}

					var cartCard = target.closest ? target.closest('.afd-cart-card') : null;
					if (cartCard) {
						var uid = cartCard.getAttribute('data-uid');
						var entryIdx = -1;
						for (var c = 0; c < cart.length; c++) {
							if (cart[c].uid === uid) {
								entryIdx = c;
								break;
							}
						}
						if (entryIdx === -1) return;

						if (target.closest('.afd-c-plus')) {
							cart[entryIdx].qty += 1;
							renderCartAndMath();
							return;
						}
						if (target.closest('.afd-c-minus')) {
							if (cart[entryIdx].qty > 1) {
								cart[entryIdx].qty -= 1;
							} else {
								cart.splice(entryIdx, 1);
								if (editingUid === uid) editingUid = null;
							}
							renderCartAndMath();
							return;
						}
						if (target.closest('.afd-del-item')) {
							cart.splice(entryIdx, 1);
							if (editingUid === uid) editingUid = null;
							renderCartAndMath();
							return;
						}
						if (target.closest('.afd-edit-toggle')) {
							editingUid = (editingUid === uid) ? null : uid;
							renderCartAndMath();
							return;
						}
						var varPill = target.closest('.afd-var-pill');
						if (varPill) {
							cart[entryIdx].variantName = varPill.getAttribute('data-vname') || '';
							cart[entryIdx].basePrice = parseFloat(varPill.getAttribute('data-vprice')) || 0;
							renderCartAndMath();
							return;
						}
						var extPill = target.closest('.afd-ext-pill');
						if (extPill) {
							var eid = extPill.getAttribute('data-eid');
							var foundAt = -1;
							for (var k = 0; k < cart[entryIdx].extras.length; k++) {
								if (cart[entryIdx].extras[k].id === eid) {
									foundAt = k;
									break;
								}
							}
							if (foundAt !== -1) {
								cart[entryIdx].extras.splice(foundAt, 1);
							} else {
								for (var x = 0; x < extrasVault.length; x++) {
									if (extrasVault[x].id === eid) {
										cart[entryIdx].extras.push(extrasVault[x]);
										break;
									}
								}
							}
							renderCartAndMath();
							return;
						}
					}

					if (target.id === 'afd-disc-plus' && discInput) {
						discInput.value = Math.min(100, (parseFloat(discInput.value) || 0) + 5);
						renderCartAndMath();
						return;
					}
					if (target.id === 'afd-disc-minus' && discInput) {
						discInput.value = Math.max(0, (parseFloat(discInput.value) || 0) - 5);
						renderCartAndMath();
						return;
					}

					var payBtn = target.closest ? target.closest('.afd-pay-btn') : null;
					if (payBtn) {
						var pay = payBtn.getAttribute('data-pay');
						var payBtns = app.querySelectorAll('.afd-pay-btn');
						for (var p = 0; p < payBtns.length; p++) payBtns[p].classList.remove('is-active');
						payBtn.classList.add('is-active');
						if (payInput) payInput.value = pay;
						syncModeUI(false);
						return;
					}

					var chipBtn = target.closest ? target.closest('.afd-chip-btn') : null;
					if (chipBtn) {
						var chipWrap = chipBtn.closest('.afd-note-chips');
						var noteText = chipBtn.getAttribute('data-note') || '';
						if (chipWrap && noteText) {
							var noteArea = document.getElementById(chipWrap.getAttribute('data-target'));
							if (noteArea) {
								var curText = noteArea.value.trim();
								noteArea.value = curText ? (curText + ', ' + noteText) : noteText;
							}
						}
					}
				});

				if (filterInput) {
					filterInput.addEventListener('input', function() { renderItemsButtons(false); });
				}
				if (discInput) {
					discInput.addEventListener('input', renderCartAndMath);
				}
				if (cashInput) {
					cashInput.addEventListener('input', updateCashChange);
				}

				if (resetBtn && formEl) {
					resetBtn.addEventListener('click', function() {
						formEl.reset();
						cart = [];
						editingUid = null;
						if (modeInput) modeInput.value = 'delivery';
						if (payInput) payInput.value = 'cash';

						var segBtns = app.querySelectorAll('.afd-seg-btn');
						for (var s = 0; s < segBtns.length; s++) {
							segBtns[s].classList.toggle('is-active', segBtns[s].getAttribute('data-mode') === 'delivery');
						}
						var payBtns = app.querySelectorAll('.afd-pay-btn');
						for (var p = 0; p < payBtns.length; p++) {
							payBtns[p].classList.toggle('is-active', payBtns[p].getAttribute('data-pay') === 'cash');
						}
						syncModeUI(true);
					});
				}

				renderCategories();
				renderItemsButtons(false);
				syncModeUI(true);
			}

			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', initAfdPos);
			} else {
				initAfdPos();
			}
		})();
		</script>
		<?php
	}
}