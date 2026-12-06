<?php
/**
 * AWESOME FOOD DELIVERY - PRO AUDIT v9.0
 * Features: High-precision accounting, automatic zero-filling, and Pro Print Engine.
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the financial audit report tab.
 */
function fd_reports_tab() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
	}

	global $wpdb;
	$table_name    = $wpdb->prefix . 'afd_food_orders';
	$afon_currency = '£';

	// 1. DATE SELECTION & INPUT SANITIZATION.
	$filter_from = isset( $_GET['fd_from'] ) ? sanitize_text_field( wp_unslash( $_GET['fd_from'] ) ) : current_time( 'Y-m-d' );
	$filter_to   = isset( $_GET['fd_to'] ) ? sanitize_text_field( wp_unslash( $_GET['fd_to'] ) ) : current_time( 'Y-m-d' );

	// Validate date format YYYY-MM-DD, fallback to local today if invalid.
	$dt_from = \DateTime::createFromFormat( 'Y-m-d', $filter_from );
	if ( ! $dt_from || $dt_from->format( 'Y-m-d' ) !== $filter_from ) {
		$filter_from = current_time( 'Y-m-d' );
	}

	$dt_to = \DateTime::createFromFormat( 'Y-m-d', $filter_to );
	if ( ! $dt_to || $dt_to->format( 'Y-m-d' ) !== $filter_to ) {
		$filter_to = current_time( 'Y-m-d' );
	}

	// Swap if "From" date is after "To" date.
	if ( $filter_from > $filter_to ) {
		$temp        = $filter_from;
		$filter_from = $filter_to;
		$filter_to   = $temp;
	}

	$orders = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM {$table_name} WHERE DATE(order_date) BETWEEN %s AND %s ORDER BY order_date DESC",
			$filter_from,
			$filter_to
		)
	);

	// 2. ANALYTICS ENGINE (Strict Defaults to 0).
	$data = array(
		'del' => array(
			'cash_qty' => 0,
			'card_qty' => 0,
			'cash_rev' => 0.0,
			'card_rev' => 0.0,
			'fee'      => 0.0,
			'srv'      => 0.0,
			'bag'      => 0.0,
			'disc'     => 0.0,
		),
		'col' => array(
			'cash_qty' => 0,
			'card_qty' => 0,
			'cash_rev' => 0.0,
			'card_rev' => 0.0,
			'fee'      => 0.0,
			'srv'      => 0.0,
			'bag'      => 0.0,
			'disc'     => 0.0,
		),
	);

	if ( ! empty( $orders ) ) {
		foreach ( $orders as $o ) {
			$is_del = ( isset( $o->order_type ) && 'delivery' === strtolower( trim( (string) $o->order_type ) ) );
			$method = isset( $o->payment_method ) ? strtolower( trim( (string) $o->payment_method ) ) : 'card';
			$price  = (float) ( $o->total_price ?? 0 );
			$type   = $is_del ? 'del' : 'col';

			if ( 'cash' === $method ) {
				$data[ $type ]['cash_qty']++;
				$data[ $type ]['cash_rev'] += $price;
			} else {
				$data[ $type ]['card_qty']++;
				$data[ $type ]['card_rev'] += $price;
			}

			if ( $is_del ) {
				$data['del']['fee']  += (float) ( $o->delivery_charge ?? 0 );
				$data['del']['disc'] += (float) ( $o->delivery_discount ?? 0 );
			} else {
				$data['col']['fee']  += (float) ( $o->collection_charge ?? 0 );
				$data['col']['disc'] += (float) ( $o->collection_discount ?? 0 );
			}

			$data[ $type ]['srv'] += (float) ( $o->service_fee ?? 0 );
			$data[ $type ]['bag'] += (float) ( $o->bag_fee ?? 0 );
		}
	}

	$total_cash  = $data['del']['cash_rev'] + $data['col']['cash_rev'];
	$total_card  = $data['del']['card_rev'] + $data['col']['card_rev'];
	$grand_total = $total_cash + $total_card;
	$order_count = is_array( $orders ) ? count( $orders ) : 0;
	?>

	<style>
		/* DASHBOARD DESIGN */
		:root { 
			--primary: #2563eb; --success: #059669; --danger: #dc2626; 
			--bg: #f1f5f9; --text-main: #0f172a; --text-muted: #64748b; --border-clr: #cbd5e1;
		}
		.afd-report-wrap { padding: 40px; background: var(--bg); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; max-width: 1050px; margin: 20px auto; border-radius: 12px; }
		
		.afd-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 2px solid var(--text-main); padding-bottom: 20px; }
		.afd-header h1 { margin: 0; font-size: 28px; font-weight: 900; letter-spacing: -1px; text-transform: uppercase; }

		.filter-card { background: #fff; padding: 20px; border-radius: 10px; border: 1px solid var(--border-clr); display: flex; gap: 15px; align-items: flex-end; margin-bottom: 30px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
		.filter-group label { display: block; font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; margin-bottom: 5px; }
		.filter-card input { padding: 10px; border: 1px solid var(--border-clr); border-radius: 6px; font-weight: 600; }
		
		.kpi-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
		.kpi-item { background: #fff; padding: 20px; border-radius: 10px; border: 1px solid var(--border-clr); text-align: center; }
		.kpi-title { font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; }
		.kpi-value { font-size: 26px; font-weight: 900; color: var(--text-main); display: block; margin-top: 8px; }

		/* TABLE STYLING */
		.table-holder { background: #fff; border-radius: 10px; border: 1px solid var(--text-main); overflow: hidden; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
		.report-table { width: 100%; border-collapse: collapse; }
		.report-table th { background: var(--text-main); color: #fff; padding: 15px 20px; font-size: 12px; text-transform: uppercase; text-align: left; letter-spacing: 1px; }
		.report-table td { padding: 14px 20px; border-bottom: 1px solid #eef2f6; font-size: 15px; color: var(--text-main); }
		
		.section-label { background: #f8fafc; font-weight: 900; color: var(--primary); font-size: 13px; }
		.t-center { text-align: left; }
		.t-right { text-align: left; }
		.text-bold { font-weight: 800; color: #000; }
		.font-num { font-family: 'SFMono-Regular', Consolas, monospace; font-weight: 600; }
		
		.grand-total-row { background: #f1f5f9; border-top: 2px solid var(--text-main); }
		.grand-total-row td { padding: 20px; font-size: 18px; font-weight: 900; }

		.btn-action { background: var(--text-main); color: #fff; border: none; padding: 12px 25px; border-radius: 6px; font-weight: 800; cursor: pointer; text-transform: uppercase; font-size: 12px; }

		/* PRINT LOGIC */
		@media print {
			body { background: white !important; }
			#adminmenumain, #wpadminbar, .filter-card, .btn-action, .afd-header button { display: none !important; }
			.afd-report-wrap { padding: 0; margin: 0; max-width: 100%; width: 100%; background: white; }
			.table-holder { box-shadow: none; border: 1px solid #000; }
			.report-table th { background: #000 !important; color: #fff !important; print-color-adjust: exact; }
			.section-label { background: #eee !important; print-color-adjust: exact; }
			@page { margin: 1.5cm; }
		}
	</style>

	<div class="afd-report-wrap">
		<div class="afd-header">
			<div>
				<h1><?php esc_html_e( 'Report', 'awesome-food-delivery' ); ?></h1>
				<p style="color:var(--text-muted); font-weight: 700; margin: 5px 0 0;">
					<?php
					printf(
						/* translators: 1: Start date, 2: End date. */
						esc_html__( 'Period: %1$s – %2$s', 'awesome-food-delivery' ),
						esc_html( wp_date( 'M d, Y', strtotime( $filter_from ) ) ),
						esc_html( wp_date( 'M d, Y', strtotime( $filter_to ) ) )
					);
					?>
				</p>
			</div>
		</div>

		<form method="get" class="filter-card">
			<input type="hidden" name="page" value="awesome_food_delivery">
			<input type="hidden" name="tab" value="reports">
			<div class="filter-group"><label for="fd_from"><?php esc_html_e( 'From', 'awesome-food-delivery' ); ?></label><input type="date" id="fd_from" name="fd_from" value="<?php echo esc_attr( $filter_from ); ?>"></div>
			<div class="filter-group"><label for="fd_to"><?php esc_html_e( 'To', 'awesome-food-delivery' ); ?></label><input type="date" id="fd_to" name="fd_to" value="<?php echo esc_attr( $filter_to ); ?>"></div>
			<button type="submit" class="btn-action" style="background:var(--primary);"><?php esc_html_e( 'Apply Filter', 'awesome-food-delivery' ); ?></button>
		</form>

		<div class="kpi-grid">
			<div class="kpi-item"><span class="kpi-title"><?php esc_html_e( 'Orders', 'awesome-food-delivery' ); ?></span><span class="kpi-value"><?php echo esc_html( $order_count ); ?></span></div>
			<div class="kpi-item"><span class="kpi-title"><?php esc_html_e( 'Gross Revenue', 'awesome-food-delivery' ); ?></span><span class="kpi-value" style="color:var(--success);"><?php echo esc_html( $afon_currency . number_format( $grand_total, 2 ) ); ?></span></div>
			<div class="kpi-item"><span class="kpi-title"><?php esc_html_e( 'Avg. Value', 'awesome-food-delivery' ); ?></span><span class="kpi-value"><?php echo esc_html( $afon_currency . number_format( $order_count > 0 ? $grand_total / $order_count : 0, 2 ) ); ?></span></div>
		</div>

		<div class="table-holder">
			<table class="report-table">
				<thead>
					<tr>
						<th style="width:40%"><?php esc_html_e( 'Description', 'awesome-food-delivery' ); ?></th>
						<th style="width:20%" class="t-center"><?php esc_html_e( 'Cash', 'awesome-food-delivery' ); ?></th>
						<th style="width:20%" class="t-center"><?php esc_html_e( 'Card', 'awesome-food-delivery' ); ?></th>
						<th style="width:20%" class="t-right"><?php esc_html_e( 'Total', 'awesome-food-delivery' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr class="section-label"><td colspan="4"><?php esc_html_e( 'Delivery Logistics', 'awesome-food-delivery' ); ?></td></tr>
					<tr>
						<td><?php esc_html_e( 'Order Quantity', 'awesome-food-delivery' ); ?></td>
						<td class="t-center font-num"><?php echo esc_html( $data['del']['cash_qty'] ); ?></td>
						<td class="t-center font-num"><?php echo esc_html( $data['del']['card_qty'] ); ?></td>
						<td class="t-right text-bold font-num"><?php echo esc_html( $data['del']['cash_qty'] + $data['del']['card_qty'] ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Revenue Subtotal', 'awesome-food-delivery' ); ?></td>
						<td class="t-center font-num"><?php echo esc_html( $afon_currency . number_format( $data['del']['cash_rev'], 2 ) ); ?></td>
						<td class="t-center font-num"><?php echo esc_html( $afon_currency . number_format( $data['del']['card_rev'], 2 ) ); ?></td>
						<td class="t-right text-bold font-num"><?php echo esc_html( $afon_currency . number_format( $data['del']['cash_rev'] + $data['del']['card_rev'], 2 ) ); ?></td>
					</tr>
					<tr><td><?php esc_html_e( 'Delivery Surcharge', 'awesome-food-delivery' ); ?></td><td colspan="2"></td><td class="t-right font-num"><?php echo esc_html( $afon_currency . number_format( $data['del']['fee'], 2 ) ); ?></td></tr>
					<tr><td><?php esc_html_e( 'Service Fees', 'awesome-food-delivery' ); ?></td><td colspan="2"></td><td class="t-right font-num"><?php echo esc_html( $afon_currency . number_format( $data['del']['srv'], 2 ) ); ?></td></tr>
					<tr><td><?php esc_html_e( 'Bag Fees', 'awesome-food-delivery' ); ?></td><td colspan="2"></td><td class="t-right font-num"><?php echo esc_html( $afon_currency . number_format( $data['del']['bag'], 2 ) ); ?></td></tr>
					<tr><td><?php esc_html_e( 'Discounts', 'awesome-food-delivery' ); ?></td><td colspan="2"></td><td class="t-right font-num" style="color:var(--danger);">-<?php echo esc_html( $afon_currency . number_format( $data['del']['disc'], 2 ) ); ?></td></tr>

					<tr class="section-label"><td colspan="4"><?php esc_html_e( 'Collection Summary', 'awesome-food-delivery' ); ?></td></tr>
					<tr>
						<td><?php esc_html_e( 'Order Quantity', 'awesome-food-delivery' ); ?></td>
						<td class="t-center font-num"><?php echo esc_html( $data['col']['cash_qty'] ); ?></td>
						<td class="t-center font-num"><?php echo esc_html( $data['col']['card_qty'] ); ?></td>
						<td class="t-right text-bold font-num"><?php echo esc_html( $data['col']['cash_qty'] + $data['col']['card_qty'] ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Revenue Subtotal', 'awesome-food-delivery' ); ?></td>
						<td class="t-center font-num"><?php echo esc_html( $afon_currency . number_format( $data['col']['cash_rev'], 2 ) ); ?></td>
						<td class="t-center font-num"><?php echo esc_html( $afon_currency . number_format( $data['col']['card_rev'], 2 ) ); ?></td>
						<td class="t-right text-bold font-num"><?php echo esc_html( $afon_currency . number_format( $data['col']['cash_rev'] + $data['col']['card_rev'], 2 ) ); ?></td>
					</tr>
					<tr><td><?php esc_html_e( 'Service Fees', 'awesome-food-delivery' ); ?></td><td colspan="2"></td><td class="t-right font-num"><?php echo esc_html( $afon_currency . number_format( $data['col']['srv'], 2 ) ); ?></td></tr>
					<tr><td><?php esc_html_e( 'Bag Fees', 'awesome-food-delivery' ); ?></td><td colspan="2"></td><td class="t-right font-num"><?php echo esc_html( $afon_currency . number_format( $data['col']['bag'], 2 ) ); ?></td></tr>
					<tr><td><?php esc_html_e( 'Discounts', 'awesome-food-delivery' ); ?></td><td colspan="2"></td><td class="t-right font-num" style="color:var(--danger);">-<?php echo esc_html( $afon_currency . number_format( $data['col']['disc'], 2 ) ); ?></td></tr>

					<tr class="grand-total-row">
						<td class="text-bold"><?php esc_html_e( 'TOTAL REVENUE (NET)', 'awesome-food-delivery' ); ?></td>
						<td class="t-center text-bold font-num"><?php echo esc_html( $afon_currency . number_format( $total_cash, 2 ) ); ?></td>
						<td class="t-center text-bold font-num"><?php echo esc_html( $afon_currency . number_format( $total_card, 2 ) ); ?></td>
						<td class="t-right text-bold font-num" style="color:var(--success); font-size:22px;"><?php echo esc_html( $afon_currency . number_format( $grand_total, 2 ) ); ?></td>
					</tr>
				</tbody>
			</table>
		</div>
		
		<div style="margin-top:30px; border-top: 1px solid var(--border-clr); padding-top:15px; display:flex; justify-content: space-between; color:var(--text-muted); font-size:11px; font-weight:700;">
			<span><?php esc_html_e( 'SYSTEM LOG:', 'awesome-food-delivery' ); ?> <?php echo esc_html( wp_date( 'Y-m-d H:i:s' ) ); ?></span>
			<span><?php esc_html_e( 'VERIFIED FINANCIAL AUDIT', 'awesome-food-delivery' ); ?></span>
		</div>
	</div>
	<?php
}