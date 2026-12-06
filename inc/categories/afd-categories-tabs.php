<?php
/**
 * Categories Sub-Tabs Navigation & Routing
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*-----------------------------------------
# Categories Tab Main - FIXED
-----------------------------------------*/
function fd_category_tab() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
	}

	wp_enqueue_media(); // Media uploader.

	// Define sub-tabs.
	$sub_tabs = array(
		'add'  => __( 'Add Category', 'awesome-food-delivery' ),
		'all'  => __( 'All Categories', 'awesome-food-delivery' ),
		'view' => __( 'View Category', 'awesome-food-delivery' ),
	);

	// Determine active sub-tab.
	$active_sub   = isset( $_GET['sub'] ) ? sanitize_key( wp_unslash( $_GET['sub'] ) ) : 'all';
	$current_page = 'awesome_food_delivery';

	echo '<h2 class="nav-tab-wrapper">';
	foreach ( $sub_tabs as $key => $label ) {
		// Skip 'view' tab in main nav bar (accessed via buttons only).
		if ( 'view' === $key ) {
			continue;
		}

		$url = add_query_arg(
			array(
				'page' => $current_page,
				'tab'  => 'categories',
				'sub'  => $key,
			),
			admin_url( 'admin.php' )
		);

		$active_class = ( $active_sub === $key ) ? ' nav-tab-active' : '';
		echo '<a class="nav-tab' . esc_attr( $active_class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</h2><div style="margin-top:20px;">';

	// Switch content based on sub-tab.
	switch ( $active_sub ) {
		case 'add':
			// Check if we are editing or adding.
			$edit_id = isset( $_GET['edit'] ) ? intval( $_GET['edit'] ) : 0;
			if ( function_exists( 'fd_category_add_edit' ) ) {
				fd_category_add_edit( $edit_id );
			}
			break;

		case 'all':
			if ( function_exists( 'fd_category_list' ) ) {
				fd_category_list();
			}
			break;

		case 'view':
			// Match button URL: &view=4.
			$cat_id = isset( $_GET['view'] ) ? intval( $_GET['view'] ) : 0;

			if ( $cat_id > 0 && function_exists( 'fd_category_view' ) ) {
				fd_category_view( $cat_id );
			} else {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'Invalid Category ID.', 'awesome-food-delivery' ) . '</p></div>';
				if ( function_exists( 'fd_category_list' ) ) {
					fd_category_list();
				}
			}
			break;

		default:
			if ( function_exists( 'fd_category_list' ) ) {
				fd_category_list();
			}
			break;
	}

	echo '</div>';
}