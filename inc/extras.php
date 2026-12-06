<?php
/**
 * Extras Module Loader
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*--------------------------------------------------------------
# EXTRAS - Include Files
--------------------------------------------------------------*/
$afd_extra_files = array(
	'extras/extras-tabs.php',     // Enqueue scripts + tabs.
	'extras/extras-add-edit.php',  // Add/Edit extra.
	'extras/extras-list.php',      // All extras + DataTable.
	'extras/extras-view.php',      // View single extra.
);

foreach ( $afd_extra_files as $afd_extra_file ) {
	$afd_extra_filepath = plugin_dir_path( __FILE__ ) . $afd_extra_file;
	if ( file_exists( $afd_extra_filepath ) ) {
		require_once $afd_extra_filepath;
	}
}