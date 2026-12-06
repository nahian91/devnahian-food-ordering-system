<?php
/**
 * Categories List Table & Featured Status Toggle
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*--------------------------------------------------------------
# Enqueue DataTable & Media Scripts
--------------------------------------------------------------*/
add_action(
	'admin_enqueue_scripts',
	function () {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'awesome_food_delivery' !== $page ) {
			return;
		}

		wp_enqueue_style( 'fd-datatable-css', 'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css', array(), '1.13.8' );
		wp_enqueue_script( 'fd-datatable-js', 'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js', array( 'jquery' ), '1.13.8', true );
		wp_enqueue_media();
	}
);

/*--------------------------------------------------------------
# AJAX Handler for Toggle
--------------------------------------------------------------*/
add_action(
	'wp_ajax_fd_toggle_featured',
	function () {
		check_ajax_referer( 'fd_featured_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( esc_html__( 'Unauthorized', 'awesome-food-delivery' ) );
		}

		$term_id  = isset( $_POST['term_id'] ) ? intval( $_POST['term_id'] ) : 0;
		$featured = isset( $_POST['featured'] ) ? sanitize_text_field( wp_unslash( $_POST['featured'] ) ) : 'false';
		$val      = ( 'true' === $featured ) ? '1' : '0';

		if ( $term_id > 0 ) {
			update_term_meta( $term_id, 'fd_is_featured', $val );
			wp_send_json_success();
		}

		wp_send_json_error( esc_html__( 'Invalid category', 'awesome-food-delivery' ) );
	}
);

function fd_category_list() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
	}

	$page_slug = 'awesome_food_delivery';

	// Single Delete Logic.
	if ( isset( $_GET['delete'] ) ) {
		$term_id = intval( $_GET['delete'] );
		$nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( $term_id > 0 && wp_verify_nonce( $nonce, 'fd_delete_cat_' . $term_id ) ) {
			wp_delete_term( $term_id, 'food_category' );
			echo '<div class="notice notice-success is-dismissible" style="border-left-color: #d63638;"><p>' . esc_html__( 'Category removed successfully.', 'awesome-food-delivery' ) . '</p></div>';
		}
	}

	// Fetch all categories.
	$terms = get_terms(
		array(
			'taxonomy'   => 'food_category',
			'hide_empty' => false,
		)
	);

	// Apply sorting in PHP to ensure stable order (1, 2, 3...).
	if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
		usort(
			$terms,
			function ( $a, $b ) {
				$order_a = intval( get_term_meta( $a->term_id, 'fd_category_order', true ) );
				$order_b = intval( get_term_meta( $b->term_id, 'fd_category_order', true ) );
				return ( $order_a === $order_b ) ? strcmp( $a->name, $b->name ) : ( $order_a - $order_b );
			}
		);
	}

	$add_cat_url = add_query_arg(
		array(
			'page' => $page_slug,
			'tab'  => 'categories',
			'sub'  => 'add',
		),
		admin_url( 'admin.php' )
	);
	?>

	<style>
		:root { --res-primary: #d63638; --res-dark: #1d2327; --res-border: #ccd0d4; }
		.fd-switch { position: relative; display: inline-block; width: 40px; height: 22px; }
		.fd-switch input { opacity: 0; width: 0; height: 0; }
		.fd-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 34px; }
		.fd-slider:before { position: absolute; content: ""; height: 16px; width: 16px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
		input:checked + .fd-slider { background-color: var(--res-primary); }
		input:checked + .fd-slider:before { transform: translateX(18px); }
		#fd-category-table { border: 1px solid var(--res-border); border-radius: 8px; overflow: hidden; background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,.05); }
		#fd-category-table thead th { background: #fafafa; padding: 15px; font-weight: 700; color: #50575e; border-bottom: 2px solid #f0f0f1; text-transform: uppercase; font-size: 11px; }
		#fd-category-table td { padding: 15px; vertical-align: middle; border-bottom: 1px solid #f0f0f1; }
		.fd-cat-thumb { width: 54px; height: 54px; border-radius: 8px; object-fit: cover; border: 1px solid #eee; }
		.fd-btn { padding: 6px 14px; border-radius: 4px; text-decoration: none; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; border: 1px solid #dcdcde; background: #fff; color: #2c3338; }
		.fd-btn:hover { border-color: var(--res-primary); color: var(--res-primary); background: #fff9f9; }
		.fd-btn-danger:hover { color: #fff; border-color: var(--res-primary); background: var(--res-primary); }
		.fd-count-badge { background: #f0f0f1; color: #3c434a; font-weight: 700; font-size: 11px; padding: 3px 10px; border-radius: 12px; border: 1px solid #dcdcde; }
		.fd-order-badge { background: #fff; color: var(--res-primary); border: 1px solid var(--res-primary); padding: 2px 8px; border-radius: 6px; font-weight: 700; }
	</style>

	<div class="wrap" style="margin-top: 20px;">
		<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
			<h1 style="margin:0; font-weight: 700;"><?php esc_html_e( 'Food Categories', 'awesome-food-delivery' ); ?></h1>
			<a href="<?php echo esc_url( $add_cat_url ); ?>" class="button button-primary" style="background:var(--res-primary); border-color:var(--res-primary); font-weight:600; padding: 0 20px;"><?php esc_html_e( '+ Add New Category', 'awesome-food-delivery' ); ?></a>
		</div>

		<table id="fd-category-table" class="widefat">
			<thead>
				<tr>
					<th width="60"><?php esc_html_e( 'Order', 'awesome-food-delivery' ); ?></th>
					<th width="80"><?php esc_html_e( 'Thumbnail', 'awesome-food-delivery' ); ?></th>
					<th><?php esc_html_e( 'Category Name', 'awesome-food-delivery' ); ?></th>
					<th><?php esc_html_e( 'Featured', 'awesome-food-delivery' ); ?></th>
					<th><?php esc_html_e( 'Items', 'awesome-food-delivery' ); ?></th>
					<th width="250" style="text-align: right;"><?php esc_html_e( 'Actions', 'awesome-food-delivery' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) : ?>
					<?php
					foreach ( $terms as $term ) :
						$img_id      = get_term_meta( $term->term_id, 'fd_category_image', true );
						$is_featured = get_term_meta( $term->term_id, 'fd_is_featured', true );
						$order_raw   = get_term_meta( $term->term_id, 'fd_category_order', true );
						$order       = ( '' !== $order_raw && false !== $order_raw ) ? $order_raw : '0';
						$edit_url    = add_query_arg(
							array(
								'page' => $page_slug,
								'tab'  => 'categories',
								'sub'  => 'add',
								'edit' => $term->term_id,
							),
							admin_url( 'admin.php' )
						);
						$delete_url  = wp_nonce_url(
							add_query_arg(
								array(
									'page'   => $page_slug,
									'tab'    => 'categories',
									'sub'    => 'all',
									'delete' => $term->term_id,
								),
								admin_url( 'admin.php' )
							),
							'fd_delete_cat_' . $term->term_id
						);
						?>
					<tr>
						<td><span class="fd-order-badge"><?php echo esc_html( $order ); ?></span></td>
						<td>
							<?php
							if ( $img_id ) :
								echo wp_get_attachment_image( $img_id, array( 60, 60 ), false, array( 'class' => 'fd-cat-thumb' ) );
							else :
								?>
								<div class="fd-cat-no-img" style="width:54px;height:54px;background:#f6f7f7;display:flex;align-items:center;justify-content:center;border-radius:8px;"><span class="dashicons dashicons-format-image"></span></div>
							<?php endif; ?>
						</td>
						<td>
							<strong style="font-size:15px; color: var(--res-dark);"><?php echo esc_html( $term->name ); ?></strong><br>
							<code style="background:none; padding:0; color: #a7aaad;"><?php esc_html_e( 'slug:', 'awesome-food-delivery' ); ?> <?php echo esc_html( $term->slug ); ?></code>
						</td>
						<td>
							<label class="fd-switch">
								<input type="checkbox" class="fd-featured-toggle" data-id="<?php echo esc_attr( $term->term_id ); ?>" <?php checked( $is_featured, '1' ); ?>>
								<span class="fd-slider"></span>
							</label>
						</td>
						<td><span class="fd-count-badge"><?php echo esc_html( $term->count ); ?></span></td>
						<td style="text-align: right;">
							<a class="fd-btn" href="<?php echo esc_url( $edit_url ); ?>"><span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Edit', 'awesome-food-delivery' ); ?></a>
							<a class="fd-btn fd-btn-danger" href="<?php echo esc_url( $delete_url ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this category?', 'awesome-food-delivery' ) ); ?>')"><span class="dashicons dashicons-trash" style="color: var(--res-primary);"></span> <?php esc_html_e( 'Delete', 'awesome-food-delivery' ); ?></a>
						</td>
					</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<script>
	jQuery(document).ready(function ($) {
		$('#fd-category-table').DataTable({
			pageLength: 10,
			order: [[0, 'asc']],
			columnDefs: [
				{ orderable: false, targets: [1, 3, 5] },
				{ type: 'num', targets: 0 }
			],
			dom: '<"top"f>rt<"bottom"ip><"clear">'
		});

		$(document).on('change', '.fd-featured-toggle', function() {
			const termId = $(this).data('id');
			$.post(ajaxurl, {
				action: 'fd_toggle_featured',
				term_id: termId,
				featured: $(this).is(':checked'),
				nonce: '<?php echo esc_js( wp_create_nonce( 'fd_featured_nonce' ) ); ?>'
			}, function(response) {
				if (!response.success) {
					alert("<?php echo esc_js( __( 'Failed to update status', 'awesome-food-delivery' ) ); ?>");
				}
			});
		});
	});
	</script>
	<?php
}