<?php
/**
 * All Orders Tab (shows list + handles routing to Edit/View/Print)
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Orders tab and route sub-actions safely.
 */
function fd_orders_tab() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
	}

	$action   = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	$order_id = isset( $_GET['order_id'] ) ? intval( $_GET['order_id'] ) : 0;
	$base_dir = plugin_dir_path( __FILE__ ) . 'orders/';

	// Include specific files based on action.
	switch ( $action ) {
		case 'edit':
			if ( $order_id > 0 && file_exists( $base_dir . 'afd-orders-edit.php' ) ) {
				require $base_dir . 'afd-orders-edit.php';
				return;
			}
			break;

		case 'view':
			if ( $order_id > 0 && file_exists( $base_dir . 'afd-orders-view.php' ) ) {
				require $base_dir . 'afd-orders-view.php';
				return;
			}
			break;

		case 'print':
			if ( $order_id > 0 ) {
				$type       = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : 'customer';
				$print_file = ( 'kitchen' === $type ) ? 'afd-orders-print-kitchen.php' : 'afd-orders-print-customer.php';
				if ( file_exists( $base_dir . $print_file ) ) {
					require $base_dir . $print_file;
					return;
				}
			}
			break;
	}

	if ( file_exists( $base_dir . 'afd-orders-list.php' ) ) {
		require $base_dir . 'afd-orders-list.php';
	}
}