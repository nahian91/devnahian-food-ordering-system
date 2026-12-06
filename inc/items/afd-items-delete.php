<?php
/**
 * Delete (Trash) Food Item Action Handler
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_fd_delete_item', 'fd_delete_item' );

/**
 * Trash a food item after verifying capability, nonce, and post type.
 */
function fd_delete_item() {
	if ( ! current_user_can( 'delete_posts' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to delete items.', 'awesome-food-delivery' ) );
	}

	$item_id = isset( $_GET['item'] ) ? intval( $_GET['item'] ) : 0;
	$nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

	if ( $item_id <= 0 || ! wp_verify_nonce( $nonce, 'fd_delete_item_' . $item_id ) ) {
		wp_die( esc_html__( 'Security check failed', 'awesome-food-delivery' ) );
	}

	$post = get_post( $item_id );
	if ( ! $post || 'food_item' !== $post->post_type ) {
		wp_die( esc_html__( 'Invalid food item.', 'awesome-food-delivery' ) );
	}

	wp_trash_post( $item_id );

	$redirect_url = add_query_arg(
		array(
			'page' => 'awesome_food_delivery',
			'tab'  => 'items',
			'sub'  => 'all',
		),
		admin_url( 'admin.php' )
	);

	wp_safe_redirect( $redirect_url );
	exit;
}