<?php
/**
 * Customers Tab - CRM SaaS Design
 * FILTERED: Only shows customers with order history + Revenue Stats
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Customers CRM directory and single customer profile view.
 */
function fd_customers_tab() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
	}

	global $wpdb;
	$afon_currency   = get_option( 'fd_currency', '£' );
	$afon_page_slug = 'awesome_food_delivery';
	$table_orders    = $wpdb->prefix . 'afd_food_orders';
	$table_users     = $wpdb->users;

	$directory_url = add_query_arg(
		array(
			'page' => $afon_page_slug,
			'tab'  => 'customers',
		),
		admin_url( 'admin.php' )
	);

	// ----- 1. SINGLE CUSTOMER VIEW (Detailed Profile) -----
	if ( isset( $_GET['view'] ) ) :
		$afon_user_id = intval( $_GET['view'] );
		$afon_user    = $afon_user_id > 0 ? get_userdata( $afon_user_id ) : null;

		if ( ! $afon_user ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'User not found.', 'awesome-food-delivery' ) . '</p></div>';
			return;
		}

		// Fetch individual address components.
		$u_phone    = get_user_meta( $afon_user_id, 'fd_user_phone', true );
		$u_flat     = get_user_meta( $afon_user_id, 'fd_flat_no', true );
		$u_building = get_user_meta( $afon_user_id, 'fd_building', true );
		$u_door     = get_user_meta( $afon_user_id, 'fd_door_no', true );
		$u_road     = get_user_meta( $afon_user_id, 'fd_road_name', true );
		$u_postcode = get_user_meta( $afon_user_id, 'fd_user_postcode', true );
		$u_extra    = get_user_meta( $afon_user_id, 'address', true );

		$afon_orders = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_orders} WHERE customer_id = %d ORDER BY order_date DESC",
				$afon_user_id
			)
		);

		$afon_total_spent = 0.0;
		if ( ! empty( $afon_orders ) ) {
			foreach ( $afon_orders as $o ) {
				$afon_total_spent += floatval( $o->total_price );
			}
		}
		?>
		<div class="wrap afon-wrap">
			<div class="afon-profile-header" style="display: flex; align-items: center; gap: 20px; background: #0f172a; color:#fff; padding: 30px; border-radius: 12px; margin-bottom:20px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);">
				<?php echo get_avatar( $afon_user_id, 80, '', '', array( 'style' => 'border-radius:15px; border:3px solid rgba(255,255,255,0.1);' ) ); ?>
				<div style="flex-grow:1;">
					<h1 style="margin:0; font-size:26px; font-weight:900; color:#fff;"><?php echo esc_html( $afon_user->display_name ); ?></h1>
					<p style="margin:5px 0; color:#94a3b8; font-size:14px;"><?php echo esc_html( $afon_user->user_email ); ?></p>
				</div>
				<div style="display:flex; gap:15px;">
					<div style="background:rgba(255,255,255,0.05); padding:12px 20px; border-radius:10px; text-align:center;">
						<span style="font-size:10px; color:#94a3b8; text-transform:uppercase; display:block; letter-spacing:1px;"><?php esc_html_e( 'Orders', 'awesome-food-delivery' ); ?></span>
						<strong style="font-size:20px;"><?php echo esc_html( is_array( $afon_orders ) ? count( $afon_orders ) : 0 ); ?></strong>
					</div>
					<div style="background:rgba(255,255,255,0.05); padding:12px 20px; border-radius:10px; text-align:center; border:1px solid rgba(74, 222, 128, 0.2);">
						<span style="font-size:10px; color:#94a3b8; text-transform:uppercase; display:block; letter-spacing:1px;"><?php esc_html_e( 'Revenue', 'awesome-food-delivery' ); ?></span>
						<strong style="font-size:20px; color:#4ade80;"><?php echo esc_html( $afon_currency . number_format( $afon_total_spent, 2 ) ); ?></strong>
					</div>
				</div>
			</div>

			<div class="afon-grid-layout" style="display: grid; grid-template-columns: 320px 1fr; gap: 20px;">
				<div style="background: #fff; border-radius: 12px; border: 1px solid #ccd0d4; padding: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
					<h3 style="margin:0 0 20px 0; font-size:15px; font-weight:700; border-bottom:1px solid #f1f5f9; padding-bottom:10px; color:#1e293b;"><?php esc_html_e( 'Contact & Location', 'awesome-food-delivery' ); ?></h3>
					
					<div style="margin-bottom:15px;">
						<label style="font-size:10px; font-weight:800; color:#94a3b8; text-transform:uppercase; display:block;"><?php esc_html_e( 'Phone Number', 'awesome-food-delivery' ); ?></label>
						<span style="font-weight:600; color:#1e293b;"><?php echo esc_html( $u_phone ? $u_phone : '-' ); ?></span>
					</div>

					<div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:15px;">
						<div>
							<label style="font-size:10px; font-weight:800; color:#94a3b8; text-transform:uppercase; display:block;"><?php esc_html_e( 'Flat No.', 'awesome-food-delivery' ); ?></label>
							<span style="font-weight:600; color:#1e293b;"><?php echo esc_html( $u_flat ? $u_flat : '-' ); ?></span>
						</div>
						<div>
							<label style="font-size:10px; font-weight:800; color:#94a3b8; text-transform:uppercase; display:block;"><?php esc_html_e( 'Door No.', 'awesome-food-delivery' ); ?></label>
							<span style="font-weight:600; color:#1e293b;"><?php echo esc_html( $u_door ? $u_door : '-' ); ?></span>
						</div>
					</div>

					<div style="margin-bottom:15px;">
						<label style="font-size:10px; font-weight:800; color:#94a3b8; text-transform:uppercase; display:block;"><?php esc_html_e( 'Road Name', 'awesome-food-delivery' ); ?></label>
						<span style="font-weight:600; color:#1e293b;"><?php echo esc_html( $u_road ? $u_road : '-' ); ?></span>
					</div>

					<div style="margin-bottom:15px;">
						<label style="font-size:10px; font-weight:800; color:#94a3b8; text-transform:uppercase; display:block;"><?php esc_html_e( 'Postcode', 'awesome-food-delivery' ); ?></label>
						<span style="font-weight:800; color:#d63638; font-size:18px;"><?php echo esc_html( $u_postcode ? $u_postcode : '-' ); ?></span>
					</div>

					<?php if ( $u_extra ) : ?>
						<div style="margin-top:20px; background: #fff1f2; padding:12px; border-radius:8px; border:1px solid #fecdd3;">
							<label style="font-size:9px; font-weight:900; color:#991b1b; text-transform:uppercase; display:block; margin-bottom:4px;"><?php esc_html_e( 'Delivery Notes', 'awesome-food-delivery' ); ?></label>
							<div style="font-size:12px; color:#991b1b; line-height:1.4;"><?php echo esc_html( $u_extra ); ?></div>
						</div>
					<?php endif; ?>
				</div>

				<div style="background: #fff; border-radius: 12px; border: 1px solid #ccd0d4; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
					<div style="padding: 15px 20px; background: #f8fafc; border-bottom: 1px solid #eee;">
						<h3 style="margin:0; font-size:14px; font-weight:700;"><?php esc_html_e( 'Recent Order History', 'awesome-food-delivery' ); ?></h3>
					</div>
					<table class="wp-list-table widefat fixed striped" style="border:none;">
						<thead>
							<tr>
								<th width="100"><?php esc_html_e( 'Order ID', 'awesome-food-delivery' ); ?></th>
								<th><?php esc_html_e( 'Items', 'awesome-food-delivery' ); ?></th>
								<th width="100"><?php esc_html_e( 'Total', 'awesome-food-delivery' ); ?></th>
								<th width="110"><?php esc_html_e( 'Status', 'awesome-food-delivery' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							if ( ! empty( $afon_orders ) ) :
								foreach ( $afon_orders as $order ) :
									$items = json_decode( $order->items_json, true );
									?>
									<tr>
										<td><strong>#<?php echo esc_html( $order->display_id ); ?></strong></td>
										<td>
											<div style="font-size:11px;">
												<?php
												if ( is_array( $items ) ) :
													foreach ( $items as $it ) :
														$it_qty  = isset( $it['qty'] ) ? intval( $it['qty'] ) : 1;
														$it_name = isset( $it['name'] ) ? $it['name'] : '';
														?>
														<div style="margin-bottom:2px;"><span style="color:#d63638; font-weight:700;"><?php echo esc_html( $it_qty ); ?>x</span> <?php echo esc_html( $it_name ); ?></div>
														<?php
													endforeach;
												endif;
												?>
											</div>
										</td>
										<td><strong><?php echo esc_html( $afon_currency . number_format( (float) $order->total_price, 2 ) ); ?></strong></td>
										<td>
											<?php
											$st    = strtolower( (string) $order->order_status );
											$color = ( 'completed' === $st || 'delivered' === $st ) ? '#22c55e' : ( ( 'cooking' === $st ) ? '#f59e0b' : '#d63638' );
											?>
											<span style="background:<?php echo esc_attr( $color ); ?>; color:#fff; padding:3px 10px; border-radius:20px; font-size:10px; font-weight:800; text-transform:uppercase;"><?php echo esc_html( $st ); ?></span>
										</td>
									</tr>
									<?php
								endforeach;
							else :
								?>
								<tr><td colspan="4" style="text-align:center; padding:30px;"><?php esc_html_e( 'No orders found.', 'awesome-food-delivery' ); ?></td></tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
			<p style="margin-top:20px;"><a href="<?php echo esc_url( $directory_url ); ?>" class="button">← <?php esc_html_e( 'Back to Directory', 'awesome-food-delivery' ); ?></a></p>
		</div>
		<?php
		return;
	endif;

	// ----- 2. DIRECTORY VIEW (Filtered by Orders) -----
	// Using INNER JOIN to only get users who exist in the orders table.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$order_customers = $wpdb->get_results(
		"SELECT 
			u.ID, u.display_name, u.user_email,
			COUNT(o.id) as order_count,
			SUM(o.total_price) as total_revenue
		FROM {$table_users} u
		INNER JOIN {$table_orders} o ON u.ID = o.customer_id
		GROUP BY u.ID
		ORDER BY total_revenue DESC"
	);
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	?>

	<div class="wrap afon-wrap">
		<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
			<h1 style="font-weight:900; font-size:24px;"><?php esc_html_e( 'Order-Based Customers', 'awesome-food-delivery' ); ?></h1>
		</div>

		<div style="background:#fff; border-radius:12px; border:1px solid #ccd0d4; padding:15px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
			<table id="afon-users-directory-table" class="wp-list-table widefat fixed striped" style="border:none;">
				<thead>
					<tr style="background:#f8fafc;">
						<th style="padding-left:10px;"><?php esc_html_e( 'Customer Name', 'awesome-food-delivery' ); ?></th>
						<th><?php esc_html_e( 'Email Address', 'awesome-food-delivery' ); ?></th>
						<th width="130"><?php esc_html_e( 'Phone', 'awesome-food-delivery' ); ?></th>
						<th><?php esc_html_e( 'Address', 'awesome-food-delivery' ); ?></th>
						<th width="80"><?php esc_html_e( 'Orders', 'awesome-food-delivery' ); ?></th>
						<th width="100"><?php esc_html_e( 'Revenue', 'awesome-food-delivery' ); ?></th>
						<th width="110" style="text-align:right; padding-right:10px;"><?php esc_html_e( 'Action', 'awesome-food-delivery' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					if ( ! empty( $order_customers ) ) :
						foreach ( $order_customers as $cust ) :
							$u_id     = intval( $cust->ID );
							$phone    = get_user_meta( $u_id, 'fd_user_phone', true );
							$phone    = $phone ? $phone : '-';
							$door     = get_user_meta( $u_id, 'fd_door_no', true );
							$road     = get_user_meta( $u_id, 'fd_road_name', true );
							$postcode = get_user_meta( $u_id, 'fd_user_postcode', true );

							$display_addr = trim( ( $door ? $door . ', ' : '' ) . ( $road ? $road : '' ) );
							if ( '' === $display_addr ) {
								$display_addr = '-';
							}

							$profile_url = add_query_arg(
								array(
									'page' => $afon_page_slug,
									'tab'  => 'customers',
									'view' => $u_id,
								),
								admin_url( 'admin.php' )
							);
							?>
							<tr>
								<td style="padding-left:10px;">
									<div style="display: flex; align-items: center; gap: 10px;">
										<?php echo get_avatar( $u_id, 32, '', '', array( 'style' => 'border-radius:8px;' ) ); ?>
										<strong style="color:#1e293b;"><?php echo esc_html( $cust->display_name ); ?></strong>
									</div>
								</td>
								<td style="color:#2271b1; font-weight:500;"><?php echo esc_html( $cust->user_email ); ?></td>
								<td><?php echo esc_html( $phone ); ?></td>
								<td style="font-size:12px; color:#64748b;">
									<?php echo esc_html( $display_addr ); ?> <span style="color:#d63638; font-weight:700; margin-left:5px;"><?php echo esc_html( $postcode ); ?></span>
								</td>
								<td>
									<span style="background:#f1f5f9; padding:4px 10px; border-radius:10px; font-weight:800; font-size:11px;">
										<?php echo esc_html( intval( $cust->order_count ) ); ?>
									</span>
								</td>
								<td style="color:#16a34a; font-weight:700;">
									<?php echo esc_html( $afon_currency . number_format( (float) $cust->total_revenue, 2 ) ); ?>
								</td>
								<td style="text-align:right; padding-right:10px;">
									<a href="<?php echo esc_url( $profile_url ); ?>" class="button button-primary" style="border-radius:6px; font-weight:600;"><?php esc_html_e( 'View Profile', 'awesome-food-delivery' ); ?></a>
								</td>
							</tr>
							<?php
						endforeach;
					endif;
					?>
				</tbody>
			</table>
		</div>
	</div>

	<script>
	jQuery(document).ready(function($) {
		if ($.fn.DataTable) {
			$('#afon-users-directory-table').DataTable({
				"pageLength": 20,
				"order": [[5, "desc"]], // Default sort by Revenue.
				"language": {
					"search": "_INPUT_",
					"searchPlaceholder": "<?php echo esc_js( __( 'Search customers...', 'awesome-food-delivery' ) ); ?>"
				}
			});
		}
	});
	</script>
	<?php
}