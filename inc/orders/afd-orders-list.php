<?php
/**
 * AWESOME FOOD DELIVERY - ULTIMATE MASTER DASHBOARD
 * Features: Accept Order triggers Print, Status Filters, & Date Range Search
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
}

global $wpdb;
$table_name = $wpdb->prefix . 'afd_food_orders';

// --- 0. PRINT BRIDGE HANDLER ---
if ( isset( $_GET['action'], $_GET['order_id'] ) && 'print' === sanitize_key( wp_unslash( $_GET['action'] ) ) ) {
	if ( isset( $_GET['type'] ) && 'kitchen' === sanitize_key( wp_unslash( $_GET['type'] ) ) ) {
		$print_file = plugin_dir_path( __FILE__ ) . 'afd-orders-print-kitchen.php';
		if ( ! file_exists( $print_file ) ) {
			$print_file = plugin_dir_path( __FILE__ ) . 'admin/afd-orders-print-kitchen.php';
		}
		if ( file_exists( $print_file ) ) {
			include $print_file;
			exit;
		}
	}
}

// --- DELETE ACTION HANDLER ---
if ( isset( $_GET['action'], $_GET['order_id'], $_GET['_wpnonce'] ) && 'delete' === sanitize_key( wp_unslash( $_GET['action'] ) ) ) {
	$order_id = intval( $_GET['order_id'] );
	if ( $order_id > 0 && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'afd_delete_order_' . $order_id ) ) {
		$wpdb->delete( $table_name, array( 'id' => $order_id ), array( '%d' ) );

		$redirect_url = add_query_arg(
			array(
				'page'    => 'awesome_food_delivery',
				'tab'     => 'orders',
				'deleted' => 1,
			),
			admin_url( 'admin.php' )
		);
		echo '<script>window.location.href=' . wp_json_encode( esc_url_raw( $redirect_url ) ) . ';</script>';
		exit;
	}
}

// --- 1. ACTION HANDLERS ---
if ( isset( $_GET['action'], $_GET['order_id'], $_GET['new_status'], $_GET['_wpnonce'] ) && 'update_status' === sanitize_key( wp_unslash( $_GET['action'] ) ) ) {
	$order_id        = intval( $_GET['order_id'] );
	$new_status      = sanitize_key( wp_unslash( $_GET['new_status'] ) );
	$allowed_statuses = array( 'preorder', 'pending', 'cooking', 'rider', 'completed' );

	if ( $order_id > 0 && in_array( $new_status, $allowed_statuses, true ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'afd_status_' . $order_id . '_' . $new_status ) ) {
		$update_data = array( 'order_status' => $new_status );

		if ( 'cooking' === $new_status ) {
			$update_data['order_date'] = current_time( 'mysql' );
		}

		$wpdb->update( $table_name, $update_data, array( 'id' => $order_id ), null, array( '%d' ) );

		$redirect_args = array(
			'page' => 'awesome_food_delivery',
			'tab'  => 'orders',
		);
		if ( 'cooking' === $new_status ) {
			$redirect_args['autoprint'] = $order_id;
		}
		$redirect_url = add_query_arg( $redirect_args, admin_url( 'admin.php' ) );

		echo '<script>window.location.href=' . wp_json_encode( esc_url_raw( $redirect_url ) ) . ';</script>';
		exit;
	}
}

if ( isset( $_POST['afd_save_order'], $_POST['afd_edit_order_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['afd_edit_order_nonce'] ) ), 'afd_save_order_action' ) ) {
	$order_id           = isset( $_POST['order_id'] ) ? intval( $_POST['order_id'] ) : 0;
	$old_order          = $wpdb->get_row( $wpdb->prepare( "SELECT scheduled_time, order_date FROM {$table_name} WHERE id = %d", $order_id ) );
	$new_scheduled_time = isset( $_POST['scheduled_time'] ) ? sanitize_text_field( wp_unslash( $_POST['scheduled_time'] ) ) : 'asap';
	$new_order_date     = $old_order ? $old_order->order_date : current_time( 'mysql' );

	if ( $old_order && $old_order->scheduled_time !== $new_scheduled_time ) {
		$old_ts = strtotime( $old_order->scheduled_time );
		$new_ts = strtotime( $new_scheduled_time );
		if ( $old_ts && $new_ts ) {
			$diff_seconds   = $new_ts - $old_ts;
			$new_order_date = gmdate( 'Y-m-d H:i:s', strtotime( $old_order->order_date ) + $diff_seconds );
		}
	}

	$wpdb->update(
		$table_name,
		array(
			'full_name'      => isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '',
			'phone'          => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
			'address'        => isset( $_POST['address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['address'] ) ) : '',
			'kitchen_notes'  => isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '',
			'scheduled_time' => $new_scheduled_time,
			'delay_message'  => isset( $_POST['delay_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['delay_message'] ) ) : '',
			'order_date'     => $new_order_date,
		),
		array( 'id' => $order_id ),
		null,
		array( '%d' )
	);

	echo '<div class="updated"><p>' . esc_html__( 'Order Details Updated Successfully.', 'awesome-food-delivery' ) . '</p></div>';
}

// --- 2. EDIT PAGE VIEW ---
if ( isset( $_GET['action'], $_GET['order_id'] ) && 'edit' === sanitize_key( wp_unslash( $_GET['action'] ) ) ) {
	$order = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_name} WHERE id = %d", intval( $_GET['order_id'] ) ) );
	if ( $order ) {
		$back_url = add_query_arg(
			array(
				'page' => 'awesome_food_delivery',
				'tab'  => 'orders',
			),
			admin_url( 'admin.php' )
		);
		?>
		<div class="wrap afd-dashboard">
			<h1><?php esc_html_e( 'Edit Order #', 'awesome-food-delivery' ); ?><?php echo esc_html( $order->display_id ); ?></h1>
			<a href="<?php echo esc_url( $back_url ); ?>" class="button">← <?php esc_html_e( 'Back', 'awesome-food-delivery' ); ?></a>
			<form method="post" action="">
				<?php wp_nonce_field( 'afd_save_order_action', 'afd_edit_order_nonce' ); ?>
				<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->id ); ?>">
				<div style="background:#fff; padding:25px; border:1px solid #ccd0d4; border-radius:8px; margin-top:20px; max-width:800px;">
					<table class="form-table">
						<tr><th><?php esc_html_e( 'Scheduled Time', 'awesome-food-delivery' ); ?></th><td><input type="text" name="scheduled_time" class="regular-text" style="font-weight:900; color:#d63638;" value="<?php echo esc_attr( $order->scheduled_time ); ?>"></td></tr>
						<tr><th><?php esc_html_e( 'Name', 'awesome-food-delivery' ); ?></th><td><input type="text" name="full_name" class="regular-text" value="<?php echo esc_attr( $order->full_name ); ?>"></td></tr>
						<tr><th><?php esc_html_e( 'Phone', 'awesome-food-delivery' ); ?></th><td><input type="text" name="phone" class="regular-text" value="<?php echo esc_attr( $order->phone ); ?>"></td></tr>
						<tr><th><?php esc_html_e( 'Address', 'awesome-food-delivery' ); ?></th><td><textarea name="address" rows="3" class="large-text"><?php echo esc_textarea( $order->address ); ?></textarea></td></tr>
						<tr><th><?php esc_html_e( 'Kitchen Notes', 'awesome-food-delivery' ); ?></th><td><textarea name="notes" rows="3" class="large-text"><?php echo esc_textarea( $order->kitchen_notes ); ?></textarea></td></tr>
						<tr><th><?php esc_html_e( 'Delay Message', 'awesome-food-delivery' ); ?></th><td><textarea name="delay_message" rows="2" class="large-text"><?php echo esc_textarea( $order->delay_message ); ?></textarea></td></tr>
					</table>
					<button type="submit" name="afd_save_order" class="button button-primary"><?php esc_html_e( 'SAVE CHANGES', 'awesome-food-delivery' ); ?></button>
				</div>
			</form>
		</div>
		<?php
		return;
	}
}

// --- 3. DASHBOARD MAIN LOGIC ---
$prep_time           = intval( get_option( 'afd_cooking_time', 20 ) );
$afon_orders         = $wpdb->get_results( "SELECT *, DATE(order_date) as date_only FROM {$table_name} ORDER BY id DESC LIMIT 1000" );
$server_now          = time();
$alarm_trigger_count = 0;
$today_local         = current_time( 'Y-m-d' );
?>

<style>
	:root { --clr-preorder: #8b5cf6; --clr-pending: #d63638; --clr-cooking: #f59e0b; --clr-rider: #3b82f6; --clr-completed: #46b450; }
	.afd-dashboard { margin-top: 20px; }
	#afd-alarm-unlock { background: #fffbeb; border: 1px solid #fef3c7; padding: 15px; margin-bottom: 20px; border-radius: 8px; text-align: center; cursor: pointer; font-weight: bold; color: #92400e; display: flex; align-items: center; justify-content: center; gap: 10px; }
	#afon-orders-table { width: 100% !important; background: #fff; border: 1px solid #ccd0d4; border-radius: 8px; border-collapse: collapse; }
	#afon-orders-table th { background: #f9f9f9; padding: 12px; border-bottom: 2px solid #ccd0d4; text-align: left; font-size: 11px; text-transform: uppercase; color: #666; }
	#afon-orders-table td { padding: 12px; border-bottom: 1px solid #f0f0f1; vertical-align: middle; font-size: 20px; }
	.st-badge { padding: 4px 10px; border-radius: 20px; font-size: 10px; font-weight: 800; color: #fff; text-transform: uppercase; }
	.status-preorder { background: var(--clr-preorder); }
	.status-pending { background: var(--clr-pending); animation: afd-pulse 2s infinite; }
	.status-cooking { background: var(--clr-cooking); }
	.status-rider { background: var(--clr-rider); }
	.status-completed { background: var(--clr-completed); }
	.timer-box { font-family: monospace; font-weight: 700; color: #c45100; background: #fff8e5; padding: 4px 8px; border: 1px solid #ffb900; border-radius: 4px; display: inline-flex; align-items: center; gap: 5px; }
	.timer-late { background: #fcf0f1; color: #d63638; border-color: #d63638; animation: afd-pulse 1s infinite; }
	.afd-filter-bar { display: flex; gap: 15px; margin-bottom: 20px; align-items: center; background:#fff; padding:15px; border:1px solid #ccd0d4; border-radius:8px; flex-wrap: wrap; }
	.afd-filter-bar select, .afd-filter-bar input { padding: 5px 10px; border-radius: 4px; border: 1px solid #ccc; height: 35px; }
	.fd-action-btn { text-decoration: none; padding: 5px 8px; border: 1px solid #ccc; border-radius: 4px; color: #333; font-size: 18px; font-weight: bold; background: #fff; display: inline-flex; align-items: center; gap: 4px; }
	@keyframes afd-pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.6; } }
	
	/* Ensure the date column is hidden but available for DataTables */
	.afd-hidden-date { display: none !important; }
</style>

<div class="wrap afd-dashboard">
	<audio id="afdOrderAlarm" loop preload="auto"><source src="https://assets.mixkit.co/active_storage/sfx/2041/2041-preview.mp3" type="audio/mpeg"></audio>

	<div id="afd-alarm-unlock"><span class="dashicons dashicons-megaphone"></span> <?php esc_html_e( 'CLICK TO ENABLE SOUND NOTIFICATIONS', 'awesome-food-delivery' ); ?></div>

	<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
		<h1 style="font-weight: 900;"><?php esc_html_e( 'Order Master Dashboard', 'awesome-food-delivery' ); ?></h1>
		<div style="background: #fff; padding: 5px 15px; border-radius: 20px; border: 1px solid #ccc; font-weight: bold;">
			<?php esc_html_e( 'Auto-Refresh:', 'awesome-food-delivery' ); ?> <span id="timer-count" style="color:red;">30</span>s
		</div>
	</div>

	<div class="afd-filter-bar">
		<div>
			<strong><?php esc_html_e( 'Status:', 'awesome-food-delivery' ); ?></strong>
			<select id="status-dropdown">
				<option value=""><?php esc_html_e( 'All Orders', 'awesome-food-delivery' ); ?></option>
				<option value="preorder"><?php esc_html_e( 'Pre-orders', 'awesome-food-delivery' ); ?></option>
				<option value="pending"><?php esc_html_e( 'Pending', 'awesome-food-delivery' ); ?></option>
				<option value="cooking"><?php esc_html_e( 'Kitchen', 'awesome-food-delivery' ); ?></option>
				<option value="rider"><?php esc_html_e( 'Ready for Collection', 'awesome-food-delivery' ); ?></option>
				<option value="completed"><?php esc_html_e( 'Done (Completed)', 'awesome-food-delivery' ); ?></option>
			</select>
		</div>
		<div id="date-filter-wrap" style="display: flex; gap: 10px; align-items: center;">
			<strong><?php esc_html_e( 'Date From:', 'awesome-food-delivery' ); ?></strong>
			<input type="date" id="date-from" value="<?php echo esc_attr( $today_local ); ?>">
			<strong><?php esc_html_e( 'End Date:', 'awesome-food-delivery' ); ?></strong>
			<input type="date" id="date-to" value="<?php echo esc_attr( $today_local ); ?>">
		</div>
	</div>

	<table id="afon-orders-table">
		<thead>
			<tr>
				<th width="80"><?php esc_html_e( 'ID', 'awesome-food-delivery' ); ?></th>
				<th><?php esc_html_e( 'Customer', 'awesome-food-delivery' ); ?></th>
				<th width="100"><?php esc_html_e( 'Status', 'awesome-food-delivery' ); ?></th>
				<th width="130"><?php esc_html_e( 'Kitchen Timer', 'awesome-food-delivery' ); ?></th>
				<th class="afd-hidden-date"><?php esc_html_e( 'Date', 'awesome-food-delivery' ); ?></th>
				<th style="text-align: right;"><?php esc_html_e( 'Actions', 'awesome-food-delivery' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php
			if ( ! empty( $afon_orders ) ) :
				foreach ( $afon_orders as $order ) :
					$raw_st = strtolower( trim( (string) $order->order_status ) );
					$sched  = strtolower( trim( (string) $order->scheduled_time ) );
					if ( empty( $raw_st ) || 'pending' === $raw_st || 'preorder' === $raw_st ) {
						$st = ( 'asap' !== $sched && ! empty( $sched ) ) ? 'preorder' : 'pending';
						$alarm_trigger_count++;
					} else {
						$st = $raw_st;
					}
					$expiry   = strtotime( $order->order_date ) + ( $prep_time * 60 );
					$base_url = add_query_arg(
						array(
							'page'     => 'awesome_food_delivery',
							'tab'      => 'orders',
							'order_id' => $order->id,
						),
						admin_url( 'admin.php' )
					);

					$cooking_url   = wp_nonce_url( add_query_arg( array( 'action' => 'update_status', 'new_status' => 'cooking' ), $base_url ), 'afd_status_' . $order->id . '_cooking' );
					$rider_url     = wp_nonce_url( add_query_arg( array( 'action' => 'update_status', 'new_status' => 'rider' ), $base_url ), 'afd_status_' . $order->id . '_rider' );
					$completed_url = wp_nonce_url( add_query_arg( array( 'action' => 'update_status', 'new_status' => 'completed' ), $base_url ), 'afd_status_' . $order->id . '_completed' );
					$edit_url      = add_query_arg( array( 'action' => 'edit' ), $base_url );
					$print_url     = add_query_arg( array( 'action' => 'print', 'type' => 'kitchen' ), $base_url );
					$delete_url    = wp_nonce_url( add_query_arg( array( 'action' => 'delete' ), $base_url ), 'afd_delete_order_' . $order->id );
					?>
					<tr>
						<td><strong>#<?php echo esc_html( $order->display_id ); ?></strong></td>
						<td>
							<strong><?php echo esc_html( $order->full_name ); ?></strong><br>
							<span style="color:#d63638; font-weight:bold; font-size:11px;">⏰ <?php echo esc_html( strtoupper( $order->scheduled_time ) ); ?></span>
						</td>
						<td><span class="st-badge status-<?php echo esc_attr( $st ); ?>"><?php echo esc_html( $st ); ?></span></td>
						<td>
							<?php if ( 'cooking' === $st ) : ?>
								<div class="timer-box live-timer-js" data-expiry="<?php echo esc_attr( $expiry ); ?>">
									<span class="dashicons dashicons-clock"></span> <span class="time-string">--:--</span>
								</div>
							<?php else : ?>
								--:--
							<?php endif; ?>
						</td>
						<td class="afd-hidden-date"><?php echo esc_html( $order->date_only ); ?></td>
						<td align="right">
							<div style="display: flex; gap: 5px; justify-content: flex-end;">
								<?php if ( 'pending' === $st || 'preorder' === $st ) : ?>
									<a class="fd-action-btn" style="color:#d63638; border-color:#d63638;" href="<?php echo esc_url( $cooking_url ); ?>"><span class="dashicons dashicons-carrot"></span> <?php esc_html_e( 'Accept Order', 'awesome-food-delivery' ); ?></a>
								<?php elseif ( 'cooking' === $st ) : ?>
									<a class="fd-action-btn" style="color:#3b82f6; border-color:#3b82f6;" href="<?php echo esc_url( $rider_url ); ?>"><span class="dashicons dashicons-external"></span> <?php esc_html_e( 'READY', 'awesome-food-delivery' ); ?></a>
								<?php elseif ( 'rider' === $st ) : ?>
									<a class="fd-action-btn" style="color:#46b450; border-color:#46b450;" href="<?php echo esc_url( $completed_url ); ?>"><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'DONE', 'awesome-food-delivery' ); ?></a>
								<?php endif; ?>
								
								<a class="fd-action-btn" href="<?php echo esc_url( $edit_url ); ?>"><span class="dashicons dashicons-edit"></span></a>
								<a class="fd-action-btn" href="<?php echo esc_url( $print_url ); ?>"><span class="dashicons dashicons-media-text"></span> <?php esc_html_e( 'Receipt', 'awesome-food-delivery' ); ?></a>
								<a class="fd-action-btn fd-delete-btn" 
								   href="<?php echo esc_url( $delete_url ); ?>" 
								   onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to delete this order?', 'awesome-food-delivery' ) ); ?>');" 
								   style="color:#d63638; border-color:#f8d7da;">
									<span class="dashicons dashicons-trash"></span>
								</a>
							</div>
						</td>
					</tr>
					<?php
				endforeach;
			endif;
			?>
		</tbody>
	</table>
</div>

<script>
jQuery(document).ready(function($){
	// 1. DataTable Initialization
	var table = $('#afon-orders-table').DataTable({ 
		"order": [[0, "desc"]], 
		"pageLength": 100, 
		"dom": 'lfrtip' 
	});

	// 2. Custom Date Range Filtering for DataTable (Global)
	$.fn.dataTable.ext.search.push(
		function(settings, data, dataIndex) {
			var min = $('#date-from').val();
			var max = $('#date-to').val();
			var dateVal = data[4]; // The 'Date' column index

			if (
				(min === "" && max === "") ||
				(min === "" && dateVal <= max) ||
				(min <= dateVal && max === "") ||
				(min <= dateVal && dateVal <= max)
			) {
				return true;
			}
			return false;
		}
	);

	// Filter Logic Triggers
	$('#status-dropdown').on('change', function(){
		table.column(2).search($(this).val()).draw();
	});

	$('#date-from, #date-to').on('change', function(){
		table.draw();
	});

	// --- 3. UPDATED AUTO-PRINT LOGIC (Direct Print, No New Tab) ---
	const urlParams = new URLSearchParams(window.location.search);
	const autoPrintID = urlParams.get('autoprint');

	if (autoPrintID) {
		const printUrl = "<?php echo esc_js( admin_url( 'admin.php?page=awesome_food_delivery&tab=orders' ) ); ?>&order_id=" + encodeURIComponent(autoPrintID) + "&action=print&type=kitchen";
		
		var printFrame = document.createElement('iframe');
		printFrame.style.position = 'fixed';
		printFrame.style.right = '0';
		printFrame.style.bottom = '0';
		printFrame.style.width = '0';
		printFrame.style.height = '0';
		printFrame.style.border = '0';
		printFrame.src = printUrl;
		
		document.body.appendChild(printFrame);

		printFrame.onload = function() {
			printFrame.contentWindow.focus();
			printFrame.contentWindow.print();
			
			const cleanUrl = window.location.href.split('&autoprint=')[0];
			window.history.replaceState({}, document.title, cleanUrl);
			
			setTimeout(() => { 
				if (printFrame.parentNode) {
					document.body.removeChild(printFrame); 
				}
			}, 1000);
		};
	}

	// 4. Kitchen Timer Sync Engine
	var sT = <?php echo intval( $server_now ); ?>, bT = Math.floor(Date.now() / 1000), gap = sT - bT;
	function updateClocks() {
		var now = Math.floor(Date.now() / 1000) + gap;
		$('.live-timer-js').each(function() {
			var diff = parseInt($(this).data('expiry'), 10) - now;
			if (diff <= 0) { $(this).addClass('timer-late').find('.time-string').text("<?php echo esc_js( __( 'LATE', 'awesome-food-delivery' ) ); ?>"); }
			else { 
				var m = Math.floor(diff / 60), s = diff % 60; 
				$(this).find('.time-string').text((m < 10 ? "0"+m : m) + ":" + (s < 10 ? "0"+s : s)); 
			}
		});
	}
	setInterval(updateClocks, 1000); updateClocks();

	// 5. Audio Alarm System
	const audio = document.getElementById('afdOrderAlarm');
	const unlockBtn = document.getElementById('afd-alarm-unlock');
	const newOrders = <?php echo intval( $alarm_trigger_count ); ?>;
	if (sessionStorage.getItem('afd_audio_active') === 'true') {
		unlockBtn.style.display = 'none';
		if (newOrders > 0 && audio) { audio.play().catch(function() { unlockBtn.style.display = 'flex'; }); }
	}
	if (unlockBtn && audio) {
		unlockBtn.addEventListener('click', function() {
			sessionStorage.setItem('afd_audio_active', 'true');
			unlockBtn.style.display = 'none';
			if (newOrders > 0) { audio.play(); }
		});
	}

	// 6. Global Auto-Refresh (30s)
	var refresh = 30;
	setInterval(function(){ 
		refresh--; 
		$('#timer-count').text(refresh); 
		if(refresh <= 0) location.reload(); 
	}, 1000);
});
</script>