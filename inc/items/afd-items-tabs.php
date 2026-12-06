<?php
/**
 * Food Items Sub-Tabs Navigation & Routing
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Food Items sub-tabs and active view.
 */
function fd_items_tab() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
	}

	$sub     = isset( $_GET['sub'] ) ? sanitize_key( wp_unslash( $_GET['sub'] ) ) : 'add';
	$item_id = isset( $_GET['item'] ) ? intval( $_GET['item'] ) : 0;

	$tabs = array(
		'add' => __( 'Add Item', 'awesome-food-delivery' ),
		'all' => __( 'All Items', 'awesome-food-delivery' ),
	);

	echo '<h2 class="nav-tab-wrapper">';
	foreach ( $tabs as $k => $label ) {
		$tab_url = add_query_arg(
			array(
				'page' => 'awesome_food_delivery',
				'tab'  => 'items',
				'sub'  => $k,
			),
			admin_url( 'admin.php' )
		);
		$active_class = ( $sub === $k ) ? 'nav-tab-active' : '';
		echo '<a class="nav-tab ' . esc_attr( $active_class ) . '" href="' . esc_url( $tab_url ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</h2><div style="margin-top:20px;">';

	if ( 'add' === $sub ) {
		if ( function_exists( 'fd_add_edit_item_tab' ) ) {
			fd_add_edit_item_tab();
		}
	} elseif ( 'edit' === $sub ) {
		if ( $item_id > 0 && function_exists( 'fd_add_edit_item_tab' ) ) {
			fd_add_edit_item_tab( $item_id );
		} elseif ( function_exists( 'fd_items_list' ) ) {
			fd_items_list();
		}
	} elseif ( 'view' === $sub ) {
		if ( $item_id > 0 && function_exists( 'fd_view_item_tab' ) ) {
			fd_view_item_tab( $item_id );
		} elseif ( function_exists( 'fd_items_list' ) ) {
			fd_items_list();
		}
	} elseif ( function_exists( 'fd_items_list' ) ) {
		fd_items_list();
	}

	echo '</div>';
}