<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dashboard Tab - SaaS UI with Persistent Continuous Alarm
 * Features: Live Clock, Stats, Top Items, and Browser-Safe Audio Loop
 * Database: afd_food_orders
 */
function fd_dashboard_tab() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	global $wpdb;
	$table_name = $wpdb->prefix . 'afd_food_orders';

	// --- 1. DATA CALCULATIONS (Using WordPress local timezone to match order_date) ---
	$today_date = current_time( 'Y-m-d' );

	$todays_orders = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM {$table_name} WHERE DATE(order_date) = %s",
			$today_date
		)
	);

	$todays_count    = is_array( $todays_orders ) ? count( $todays_orders ) : 0;
	$todays_revenue  = 0.0;
	$product_stats   = array();
	$category_stats  = array();
	$item_cat_cache  = array();

	if ( ! empty( $todays_orders ) ) {
		foreach ( $todays_orders as $o ) {
			$todays_revenue += (float) $o->total_price;
			$items           = json_decode( $o->items_json, true );

			if ( is_array( $items ) ) {
				foreach ( $items as $item ) {
					$name = isset( $item['name'] ) ? (string) $item['name'] : '';
					$qty  = isset( $item['qty'] ) ? intval( $item['qty'] ) : 0;

					if ( '' === $name || $qty <= 0 ) {
						continue;
					}

					$product_stats[ $name ] = ( $product_stats[ $name ] ?? 0 ) + $qty;

					// Cache category lookup per item name to prevent repeated DB queries.
					if ( ! array_key_exists( $name, $item_cat_cache ) ) {
						$item_cat_cache[ $name ] = '';
						$matched_posts           = get_posts(
							array(
								'post_type'      => 'food_item',
								'title'          => $name,
								'posts_per_page' => 1,
								'post_status'    => 'any',
								'fields'         => 'ids',
								'no_found_rows'  => true,
							)
						);

						if ( ! empty( $matched_posts ) ) {
							$terms = wp_get_post_terms( $matched_posts[0], 'food_category' );
							if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
								$item_cat_cache[ $name ] = $terms[0]->name;
							}
						}
					}

					if ( '' !== $item_cat_cache[ $name ] ) {
						$cat_name                    = $item_cat_cache[ $name ];
						$category_stats[ $cat_name ] = ( $category_stats[ $cat_name ] ?? 0 ) + $qty;
					}
				}
			}
		}
	}

	arsort( $product_stats );
	arsort( $category_stats );

	$pending_orders_count = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$table_name} WHERE order_status = %s",
			'pending'
		)
	);

	$all_orders_url = add_query_arg(
		array(
			'page' => 'awesome_food_delivery',
			'tab'  => 'orders',
		),
		admin_url( 'admin.php' )
	);
	?>

	<meta http-equiv="refresh" content="30">

	<style>
		:root {
			--afd-bg: #f8fafc;
			--afd-card: #ffffff;
			--afd-accent: #6366f1;
			--afd-text: #0f172a;
			--afd-muted: #64748b;
			--afd-border: #e2e8f0;
			--afd-success: #22c55e;
			--afd-danger: #ef4444;
			--afd-warning: #f59e0b;
		}

		.afd-admin-summary { padding: 30px; background: var(--afd-bg); font-family: 'Inter', -apple-system, sans-serif; color: var(--afd-text); }
		
		/* Audio Unlocker Bar */
		#afd-audio-unlock {
			background: #fffbeb; border: 1px solid #fef3c7; padding: 15px;
			margin-bottom: 25px; border-radius: 14px; display: flex; align-items: center; justify-content: center; 
			gap: 12px; font-weight: 700; color: #92400e; cursor: pointer; transition: 0.3s;
			box-shadow: 0 2px 4px rgba(0,0,0,0.05);
		}
		#afd-audio-unlock:hover { background: #fef3c7; transform: translateY(-1px); }

		/* Header Area */
		.afd-summary-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 40px; }
		.afd-summary-header h1 { font-size: 32px; font-weight: 800; margin: 0; letter-spacing: -1px; }
		
		.afd-datetime-container {
			display: flex; align-items: center; background: #ffffff; padding: 10px 18px;
			border-radius: 14px; border: 1px solid var(--afd-border); box-shadow: 0 2px 4px rgba(0,0,0,0.02); gap: 15px;
		}
		.afd-time-part { 
			display: flex; align-items: center; gap: 8px; padding-left: 15px; border-left: 2px solid #f1f5f9; 
			color: var(--afd-accent); font-weight: 800; font-size: 16px; font-family: monospace; 
		}

		/* Status Banner */
		.afd-status-banner {
			padding: 20px 25px; border-radius: 20px; margin-bottom: 35px; display: flex; align-items: center; justify-content: space-between;
			background: #fff; border: 1px solid var(--afd-border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.03);
		}
		.afd-live-indicator {
			position: relative; width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center;
			background: <?php echo ( $pending_orders_count > 0 ) ? '#fff1f2' : '#f0fdf4'; ?>;
			color: <?php echo ( $pending_orders_count > 0 ) ? '#ef4444' : '#22c55e'; ?>;
		}
		.afd-pulse {
			position: absolute; top: -2px; right: -2px; width: 12px; height: 12px; 
			background: var(--afd-danger); border-radius: 50%; border: 2px solid #fff;
			animation: afd-pulse-red 2s infinite;
		}
		@keyframes afd-pulse-red {
			0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
			70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(239, 68, 68, 0); }
			100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
		}

		/* Stats Grid */
		.afd-stat-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 25px; margin-bottom: 40px; }
		.afd-stat-card { background: var(--afd-card); padding: 25px; border-radius: 20px; border: 1px solid var(--afd-border); }
		.afd-stat-value { font-size: 28px; font-weight: 800; color: var(--afd-text); }
		.afd-view-btn { background: var(--afd-accent); color: #fff !important; padding: 10px 20px; border-radius: 12px; text-decoration: none; font-weight: 700; display: flex; align-items: center; gap: 8px; }

		/* Split View Lists */
		.afd-split-view { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
		.afd-content-box { background: var(--afd-card); border-radius: 20px; padding: 30px; border: 1px solid var(--afd-border); }
		.afd-list-row { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
		.afd-qty-pill { background: #eef2ff; color: var(--afd-accent); font-weight: 700; padding: 4px 10px; border-radius: 10px; font-size: 12px; }
	</style>

	<div class="afd-admin-summary">
		<audio id="afdOrderAlarm" preload="auto" loop>
			<source src="https://assets.mixkit.co/active_storage/sfx/2041/2041-preview.mp3" type="audio/mpeg">
		</audio>

		<div id="afd-audio-unlock">
			<span class="dashicons dashicons-megaphone"></span> 
			<?php esc_html_e( 'CLICK HERE TO ENABLE LIVE AUDIO ALARMS', 'awesome-food-delivery' ); ?>
		</div>

		<div class="afd-summary-header">
			<div>
				<h1><?php esc_html_e( 'Daily Dashboard', 'awesome-food-delivery' ); ?></h1>
				<p><?php esc_html_e( 'Live performance tracking from order database.', 'awesome-food-delivery' ); ?></p>
			</div>
			<div class="afd-datetime-container">
				<div class="afd-date-part"><span class="dashicons dashicons-calendar-alt"></span> <?php echo esc_html( wp_date( 'l, jS F Y' ) ); ?></div>
				<div class="afd-time-part">
					<span class="dashicons dashicons-clock"></span>
					<span id="afdLiveClock">00:00:00</span>
				</div>
			</div>
		</div>

		<div class="afd-status-banner">
			<div style="display: flex; align-items: center; gap: 20px;">
				<div class="afd-live-indicator">
					<span class="dashicons dashicons-bell"></span>
					<?php if ( $pending_orders_count > 0 ) : ?><span class="afd-pulse"></span><?php endif; ?>
				</div>
				<div>
					<h2 style="margin:0; font-size:18px; font-weight:800;">
						<?php
						printf(
							/* translators: %d: Number of pending orders. */
							esc_html__( '%d Pending Orders', 'awesome-food-delivery' ),
							intval( $pending_orders_count )
						);
						?>
					</h2>
					<p style="margin:2px 0 0; color:var(--afd-muted);"><?php esc_html_e( 'Checks every 30s. Alarm loops until orders are managed.', 'awesome-food-delivery' ); ?></p>
				</div>
			</div>
			<a href="<?php echo esc_url( $all_orders_url ); ?>" class="afd-view-btn">
				<?php esc_html_e( 'Manage Orders', 'awesome-food-delivery' ); ?> <span class="dashicons dashicons-arrow-right-alt2"></span>
			</a>
		</div>

		<div class="afd-stat-grid">
			<div class="afd-stat-card">
				<div style="color:var(--afd-muted); font-size:12px; font-weight:700; text-transform:uppercase; margin-bottom:10px;"><?php esc_html_e( "Today's Orders", 'awesome-food-delivery' ); ?></div>
				<div class="afd-stat-value"><?php echo esc_html( $todays_count ); ?></div>
			</div>
			<div class="afd-stat-card">
				<div style="color:var(--afd-muted); font-size:12px; font-weight:700; text-transform:uppercase; margin-bottom:10px;"><?php esc_html_e( "Today's Revenue", 'awesome-food-delivery' ); ?></div>
				<div class="afd-stat-value">£<?php echo esc_html( number_format( $todays_revenue, 2 ) ); ?></div>
			</div>
		</div>

		<div class="afd-split-view">
			<div class="afd-content-box">
				<h3 style="margin-top:0; border-bottom:1px solid var(--afd-border); padding-bottom:15px;"><?php esc_html_e( 'Top Items (Today)', 'awesome-food-delivery' ); ?></h3>
				<?php
				if ( ! empty( $product_stats ) ) :
					foreach ( array_slice( $product_stats, 0, 5, true ) as $name => $qty ) :
						?>
						<div class="afd-list-row">
							<span style="font-weight:600;"><?php echo esc_html( $name ); ?></span>
							<span class="afd-qty-pill">
								<?php
								printf(
									/* translators: %d: Quantity sold. */
									esc_html__( '%d Sold', 'awesome-food-delivery' ),
									intval( $qty )
								);
								?>
							</span>
						</div>
						<?php
					endforeach;
				else :
					?>
					<p style="color:var(--afd-muted);"><?php esc_html_e( 'No sales data today.', 'awesome-food-delivery' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="afd-content-box">
				<h3 style="margin-top:0; border-bottom:1px solid var(--afd-border); padding-bottom:15px;"><?php esc_html_e( 'Categories', 'awesome-food-delivery' ); ?></h3>
				<?php
				if ( ! empty( $category_stats ) ) :
					foreach ( array_slice( $category_stats, 0, 5, true ) as $cat => $qty ) :
						?>
						<div class="afd-list-row">
							<span style="font-weight:600;"><?php echo esc_html( $cat ); ?></span>
							<span class="afd-qty-pill">
								<?php
								printf(
									/* translators: %d: Number of items sold. */
									esc_html__( '%d Items', 'awesome-food-delivery' ),
									intval( $qty )
								);
								?>
							</span>
						</div>
						<?php
					endforeach;
				else :
					?>
					<p style="color:var(--afd-muted);"><?php esc_html_e( 'No category data.', 'awesome-food-delivery' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<script>
	document.addEventListener('DOMContentLoaded', function() {
		// --- 1. LIVE CLOCK ---
		const clockEl = document.getElementById('afdLiveClock');
		function updateClock() {
			if (!clockEl) return;
			const now = new Date();
			const timeString = now.getHours().toString().padStart(2, '0') + ':' + 
							   now.getMinutes().toString().padStart(2, '0') + ':' + 
							   now.getSeconds().toString().padStart(2, '0');
			clockEl.textContent = timeString;
		}
		setInterval(updateClock, 1000);
		updateClock();

		// --- 2. PERSISTENT AUDIO LOGIC ---
		const audio = document.getElementById('afdOrderAlarm');
		const unlockBtn = document.getElementById('afd-audio-unlock');
		const pendingCount = <?php echo intval( $pending_orders_count ); ?>;

		// Check if user previously enabled audio in this session.
		if (sessionStorage.getItem('afd_audio_enabled') === 'true') {
			unlockBtn.style.display = 'none';
			if (pendingCount > 0 && audio) {
				audio.play().catch(function() {
					unlockBtn.style.display = 'flex';
				});
			}
		}

		// Unlock click handler.
		if (unlockBtn && audio) {
			unlockBtn.addEventListener('click', function() {
				sessionStorage.setItem('afd_audio_enabled', 'true');
				unlockBtn.style.display = 'none';
				
				if (pendingCount > 0) {
					audio.play();
				} else {
					audio.play().then(function() {
						audio.pause();
						audio.currentTime = 0;
						alert("<?php echo esc_js( __( 'Audio notifications active! I will loop when a new order arrives.', 'awesome-food-delivery' ) ); ?>");
					});
				}
			});
		}
	});
	</script>
	<?php
}