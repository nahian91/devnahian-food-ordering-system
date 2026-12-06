<?php
/**
 * Food Items Module Loader
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$afd_item_files = array(
	'items/afd-items-delete.php',
	'items/afd-items-tabs.php',
	'items/afd-items-list.php',
	'items/afd-item-add-edit.php',
	'items/afd-item-view.php',
);

foreach ( $afd_item_files as $afd_item_file ) {
	$afd_item_filepath = plugin_dir_path( __FILE__ ) . $afd_item_file;
	if ( file_exists( $afd_item_filepath ) ) {
		require_once $afd_item_filepath;
	}
}