<?php
/**
 * Food Categories Module Loader
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$afd_category_files = array(
	'categories/afd-categories-tabs.php',
	'categories/afd-categories-add-edit.php',
	'categories/afd-categories-list-table.php',
	'categories/afd-categories-view.php',
);

foreach ( $afd_category_files as $afd_category_file ) {
	$afd_category_filepath = plugin_dir_path( __FILE__ ) . $afd_category_file;
	if ( file_exists( $afd_category_filepath ) ) {
		require_once $afd_category_filepath;
	}
}