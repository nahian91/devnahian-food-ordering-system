<?php
/**
 * Extras Sub-Tabs Navigation & Media/DataTable Enqueue
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*--------------------------------------------------------------
# Enqueue Media + DataTable Scripts (Extras tab only)
--------------------------------------------------------------*/
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'toplevel_page_awesome_food_delivery' !== $hook ) {
			return;
		}

		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( 'extras' !== $tab ) {
			return;
		}

		// Media uploader.
		wp_enqueue_media();

		// DataTable.
		wp_enqueue_style(
			'fd-datatable-css',
			'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
			array(),
			'1.13.8'
		);
		wp_enqueue_script(
			'fd-datatable-js',
			'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
			array( 'jquery' ),
			'1.13.8',
			true
		);

		// Media JS.
		add_action(
			'admin_footer',
			function () {
				?>
				<script>
				jQuery(document).ready(function($){
					var file_frame;
					$('#fd_extra_file_button').on('click', function(e){
						e.preventDefault();
						if (file_frame) {
							file_frame.open();
							return;
						}
						file_frame = wp.media({
							title: "<?php echo esc_js( __( 'Select or Upload File', 'awesome-food-delivery' ) ); ?>",
							button: { text: "<?php echo esc_js( __( 'Use this file', 'awesome-food-delivery' ) ); ?>" },
							multiple: false
						});
						file_frame.on('select', function(){
							var attachment = file_frame.state().get('selection').first().toJSON();
							$('#fd_extra_file').val(attachment.id);
							var thumb = (attachment.sizes && attachment.sizes.thumbnail && attachment.sizes.thumbnail.url) ? attachment.sizes.thumbnail.url : attachment.url;
							var $preview = $('#fd_extra_file_preview').empty();
							$('<img>', {
								src: thumb,
								style: 'max-width:80px;'
							}).appendTo($preview);
						});
						file_frame.open();
					});
				});
				</script>
				<?php
			}
		);
	}
);

/*--------------------------------------------------------------
# Extras Tab Navigation
--------------------------------------------------------------*/
function fd_extras_tab() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
	}

	$sub_tabs   = array(
		'add' => __( 'Add Extra', 'awesome-food-delivery' ),
		'all' => __( 'All Extras', 'awesome-food-delivery' ),
	);
	$active_sub = isset( $_GET['sub'] ) ? sanitize_key( wp_unslash( $_GET['sub'] ) ) : 'add';
	?>
	<h2 class="nav-tab-wrapper">
		<?php
		foreach ( $sub_tabs as $k => $label ) :
			$tab_url = add_query_arg(
				array(
					'page' => 'awesome_food_delivery',
					'tab'  => 'extras',
					'sub'  => $k,
				),
				admin_url( 'admin.php' )
			);
			?>
			<a class="nav-tab <?php echo ( $active_sub === $k ? 'nav-tab-active' : '' ); ?>"
			   href="<?php echo esc_url( $tab_url ); ?>">
				<?php echo esc_html( $label ); ?>
			</a>
		<?php endforeach; ?>
	</h2>

	<div style="margin-top:20px;">
		<?php
		switch ( $active_sub ) {
			case 'add':
				if ( function_exists( 'fd_add_extra_tab' ) ) {
					fd_add_extra_tab();
				}
				break;
			case 'all':
				if ( function_exists( 'fd_all_extras_tab' ) ) {
					fd_all_extras_tab();
				}
				break;
			case 'view':
				$item_id = isset( $_GET['item'] ) ? intval( $_GET['item'] ) : 0;
				if ( function_exists( 'fd_view_extra_tab' ) ) {
					fd_view_extra_tab( $item_id );
				}
				break;
		}
		?>
	</div>
	<?php
}