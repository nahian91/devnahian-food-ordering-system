<?php
/**
 * Awesome Food Delivery functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package Awesome_Food_Delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( '_S_VERSION' ) ) {
	define( '_S_VERSION', '1.0.0' );
}

/**
 * Sets up theme defaults and registers support for various WordPress features.
 */
function awesome_food_delivery_setup() {
	load_theme_textdomain( 'awesome-food-delivery', get_template_directory() . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );

	register_nav_menus(
		array(
			'menu-1' => esc_html__( 'Primary', 'awesome-food-delivery' ),
			'menu-2' => esc_html__( 'Footer', 'awesome-food-delivery' ),
		)
	);

	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	add_theme_support(
		'custom-background',
		apply_filters(
			'awesome_food_delivery_custom_background_args',
			array(
				'default-color' => 'ffffff',
				'default-image' => '',
			)
		)
	);

	add_theme_support( 'customize-selective-refresh-widgets' );

	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
}
add_action( 'after_setup_theme', 'awesome_food_delivery_setup' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 *
 * @global int $content_width
 */
function awesome_food_delivery_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'awesome_food_delivery_content_width', 640 );
}
add_action( 'after_setup_theme', 'awesome_food_delivery_content_width', 0 );

/**
 * Enqueue frontend scripts and styles.
 */
function awesome_food_delivery_scripts() {
	$theme_uri = get_template_directory_uri();

	/* =====================
	 * Styles
	 * ===================== */
	wp_enqueue_style( 'bootstrap', $theme_uri . '/assets/css/bootstrap.min.css', array(), _S_VERSION );
	wp_enqueue_style( 'font-awesome', $theme_uri . '/assets/css/font-awesome.min.css', array(), _S_VERSION );
	wp_enqueue_style( 'swiper', $theme_uri . '/assets/css/swiper-bundle.min.css', array(), _S_VERSION );
	wp_enqueue_style( 'validnavs', $theme_uri . '/assets/css/validnavs.css', array(), _S_VERSION );
	wp_enqueue_style( 'helper', $theme_uri . '/assets/css/helper.css', array(), _S_VERSION );
	wp_enqueue_style( 'main-style', $theme_uri . '/assets/css/style.css', array(), _S_VERSION );
	wp_enqueue_style( 'responsive-style', $theme_uri . '/assets/css/responsive.css', array(), _S_VERSION );

	// Theme main style.css.
	wp_enqueue_style( 'awesome-food-delivery-style', get_stylesheet_uri(), array(), _S_VERSION );

	/* =====================
	 * Scripts
	 * ===================== */
	wp_enqueue_script( 'jquery' );

	wp_enqueue_script( 'bootstrap', $theme_uri . '/assets/js/bootstrap.bundle.min.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'appear', $theme_uri . '/assets/js/jquery.appear.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'swiper', $theme_uri . '/assets/js/swiper-bundle.min.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'progress-bar', $theme_uri . '/assets/js/progress-bar.min.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'wow', $theme_uri . '/assets/js/wow.min.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'isotope', $theme_uri . '/assets/js/isotope.pkgd.min.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'imagesloaded', $theme_uri . '/assets/js/imagesloaded.pkgd.min.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'magnific-popup', $theme_uri . '/assets/js/magnific-popup.min.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'count-to', $theme_uri . '/assets/js/count-to.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'nice-select', $theme_uri . '/assets/js/jquery.nice-select.min.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'ytplayer', $theme_uri . '/assets/js/YTPlayer.min.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'loopcounter', $theme_uri . '/assets/js/loopcounter.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'validnavs', $theme_uri . '/assets/js/validnavs.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'datepicker', $theme_uri . '/assets/js/bootstrap-datepicker.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'gsap', $theme_uri . '/assets/js/gsap.js', array(), _S_VERSION, true );
	wp_enqueue_script( 'items', $theme_uri . '/assets/js/items.js', array( 'jquery' ), _S_VERSION, true );
	wp_enqueue_script( 'scrolltrigger', $theme_uri . '/assets/js/ScrollTrigger.min.js', array( 'gsap' ), _S_VERSION, true );
	wp_enqueue_script( 'splittext', $theme_uri . '/assets/js/SplitText.min.js', array( 'gsap' ), _S_VERSION, true );

	// Main JS.
	wp_enqueue_script( 'awesome-food-delivery-main', $theme_uri . '/assets/js/main.js', array( 'jquery' ), _S_VERSION, true );

	// Comment reply.
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'awesome_food_delivery_scripts' );

/**
 * Enqueue custom admin scripts and styles on Food Delivery page.
 *
 * @param string $hook Current admin page hook.
 */
function fd_admin_styles( $hook ) {
	if ( 'toplevel_page_awesome_food_delivery' !== $hook ) {
		return;
	}

	$theme_uri = get_template_directory_uri();

	wp_enqueue_style(
		'awesome-food-delivery-admin-style',
		$theme_uri . '/assets/css/admin-style.css',
		array(),
		_S_VERSION
	);

	wp_enqueue_script(
		'awesome-food-delivery-admin-script',
		$theme_uri . '/assets/js/admin-script.js',
		array( 'jquery' ),
		_S_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'fd_admin_styles' );

// Save ACF JSON.
add_filter(
	'acf/settings/save_json',
	function ( $path ) {
		return get_stylesheet_directory() . '/acf-json';
	}
);

// Load ACF JSON.
add_filter(
	'acf/settings/load_json',
	function ( $paths ) {
		$paths[] = get_stylesheet_directory() . '/acf-json';
		return $paths;
	}
);

/*--------------------------------------------------------------
# 1. Register CPTs and Taxonomy
--------------------------------------------------------------*/
add_action(
	'init',
	function () {
		// Food Items (Dishes).
		register_post_type(
			'food_item',
			array(
				'labels'   => array(
					'name'          => esc_html__( 'Food Items', 'awesome-food-delivery' ),
					'singular_name' => esc_html__( 'Food Item', 'awesome-food-delivery' ),
				),
				'public'   => false,
				'show_ui'  => false,
				'supports' => array( 'title', 'editor', 'thumbnail' ),
			)
		);

		// Customers (Optional Profile CPT).
		register_post_type(
			'food_customer',
			array(
				'labels'   => array(
					'name'          => esc_html__( 'Customers', 'awesome-food-delivery' ),
					'singular_name' => esc_html__( 'Customer', 'awesome-food-delivery' ),
				),
				'public'   => false,
				'show_ui'  => false,
				'supports' => array( 'title', 'editor' ),
			)
		);

		// Categories.
		register_taxonomy(
			'food_category',
			'food_item',
			array(
				'labels'       => array(
					'name'          => esc_html__( 'Food Categories', 'awesome-food-delivery' ),
					'singular_name' => esc_html__( 'Food Category', 'awesome-food-delivery' ),
				),
				'hierarchical' => true,
				'show_ui'      => false,
			)
		);
	}
);

/*--------------------------------------------------------------
# 2. Admin Menu
--------------------------------------------------------------*/
add_action(
	'admin_menu',
	function () {
		add_menu_page(
			esc_html__( 'Food Delivery', 'awesome-food-delivery' ),
			esc_html__( 'Food Delivery', 'awesome-food-delivery' ),
			'manage_options',
			'awesome_food_delivery',
			'fd_main_page',
			'dashicons-carrot',
			20
		);
	}
);

/*--------------------------------------------------------------
# 3. Database Table Creation (dbDelta Compliant & Version Checked)
--------------------------------------------------------------*/
function afd_create_orders_table() {
	$db_version = '1.0.1';
	if ( get_option( 'afd_orders_db_version' ) === $db_version ) {
		return;
	}

	global $wpdb;
	$table_name      = $wpdb->prefix . 'afd_food_orders';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        display_id varchar(20) NOT NULL,
        customer_id bigint(20) DEFAULT 0 NOT NULL,
        order_type varchar(50) DEFAULT '' NOT NULL,
        payment_method varchar(30) DEFAULT 'cash' NOT NULL,
        full_name varchar(255) DEFAULT '' NOT NULL,
        email varchar(255) DEFAULT '' NOT NULL,
        phone varchar(50) DEFAULT '' NOT NULL,
        flat_no varchar(100) DEFAULT '' NOT NULL,
        door_no varchar(100) DEFAULT '' NOT NULL,
        building_name varchar(255) DEFAULT '' NOT NULL,
        road_name varchar(255) DEFAULT '' NOT NULL,
        postcode varchar(20) DEFAULT '' NOT NULL,
        address text NOT NULL,
        kitchen_notes text NOT NULL,
        delivery_notes text NOT NULL,
        scheduled_time varchar(50) DEFAULT 'asap' NOT NULL,
        delay_message text NOT NULL,
        items_json longtext NOT NULL,
        subtotal decimal(10,2) DEFAULT '0.00' NOT NULL,
        total_price decimal(10,2) DEFAULT '0.00' NOT NULL,
        order_status varchar(20) DEFAULT 'pending' NOT NULL,
        payment_status varchar(20) DEFAULT 'Unpaid' NOT NULL,
        order_date datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
        service_fee decimal(10,2) DEFAULT '0.00' NOT NULL,
        bag_fee decimal(10,2) DEFAULT '0.00' NOT NULL,
        tip_amount decimal(10,2) DEFAULT '0.00' NOT NULL,
        delivery_charge decimal(10,2) DEFAULT '0.00' NOT NULL,
        collection_charge decimal(10,2) DEFAULT '0.00' NOT NULL,
        delivery_discount decimal(10,2) DEFAULT '0.00' NOT NULL,
        collection_discount decimal(10,2) DEFAULT '0.00' NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY display_id (display_id)
    ) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	update_option( 'afd_orders_db_version', $db_version );
}
add_action( 'admin_init', 'afd_create_orders_table' );

/*--------------------------------------------------------------
# 4. Core Logic: Insert Custom Order
--------------------------------------------------------------*/
function fd_insert_custom_order( $data ) {
	global $wpdb;
	$table_name = $wpdb->prefix . 'afd_food_orders';

	$permanent_id = function_exists( 'afd_generate_unique_display_id' )
		? afd_generate_unique_display_id()
		: current_time( 'Ymd' ) . '-' . wp_rand( 100, 999 );

	$time_val   = ! empty( $data['scheduledTime'] ) ? sanitize_text_field( $data['scheduledTime'] ) : 'asap';
	$status_val = ( 'asap' === $time_val ) ? 'pending' : 'preorder';

	// Process the Cart (Capturing Modal Variants).
	$processed_cart = array();
	if ( ! empty( $data['cart'] ) && is_array( $data['cart'] ) ) {
		foreach ( $data['cart'] as $item ) {
			$processed_cart[] = array(
				'name'   => isset( $item['name'] ) ? sanitize_text_field( $item['name'] ) : '',
				'price'  => isset( $item['price'] ) ? floatval( $item['price'] ) : 0,
				'qty'    => isset( $item['qty'] ) ? intval( $item['qty'] ) : 0,
				'vName'  => isset( $item['vName'] ) ? sanitize_text_field( $item['vName'] ) : '',
				'vPrice' => isset( $item['vPrice'] ) ? floatval( $item['vPrice'] ) : 0,
			);
		}
	}

	// Mapping Incoming Data to Database Columns.
	$insert_data = array(
		'display_id'          => sanitize_text_field( $permanent_id ),
		'customer_id'         => get_current_user_id() ? get_current_user_id() : 0,
		'order_type'          => sanitize_text_field( $data['orderType'] ?? 'delivery' ),
		'payment_method'      => sanitize_text_field( $data['paymentMethod'] ?? 'cash' ),
		'full_name'           => sanitize_text_field( $data['fullName'] ?? '' ),
		'email'               => sanitize_email( $data['email'] ?? '' ),
		'phone'               => sanitize_text_field( $data['phone'] ?? '' ),
		'flat_no'             => sanitize_text_field( $data['flat_no'] ?? '' ),
		'door_no'             => sanitize_text_field( $data['door_no'] ?? '' ),
		'building_name'       => sanitize_text_field( $data['building'] ?? '' ),
		'road_name'           => sanitize_text_field( $data['road_name'] ?? '' ),
		'postcode'            => strtoupper( sanitize_text_field( $data['postcode'] ?? '' ) ),
		'address'             => sanitize_textarea_field( $data['address'] ?? '' ),
		'kitchen_notes'       => sanitize_textarea_field( $data['kitchen_notes'] ?? '' ),
		'delivery_notes'      => sanitize_textarea_field( $data['delivery_notes'] ?? '' ),
		'scheduled_time'      => $time_val,
		'delay_message'       => sanitize_textarea_field( $data['delay_message'] ?? '' ),
		'items_json'          => wp_json_encode( $processed_cart ),

		// FINANCIAL MAPPING (Individual Columns for clean reporting).
		'subtotal'            => floatval( $data['subtotal'] ?? 0 ),
		'service_fee'         => floatval( $data['service_fee'] ?? 0 ),
		'bag_fee'             => floatval( $data['bag_fee'] ?? 0 ),
		'tip_amount'          => floatval( $data['tip'] ?? 0 ),
		'delivery_charge'     => floatval( $data['delivery_charge'] ?? 0 ),
		'collection_charge'   => floatval( $data['collection_charge'] ?? 0 ),
		'delivery_discount'   => floatval( $data['delivery_discount'] ?? 0 ),
		'collection_discount' => floatval( $data['collection_discount'] ?? 0 ),
		'total_price'         => floatval( $data['total'] ?? 0 ),

		'order_status'        => $status_val,
		'payment_status'      => sanitize_text_field( $data['payment_status'] ?? 'Unpaid' ),
		'order_date'          => current_time( 'mysql' ),
	);

	$result = $wpdb->insert( $table_name, $insert_data );

	if ( false === $result ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'AFD DB Error: ' . $wpdb->last_error );
		}
		return false;
	}

	return $permanent_id;
}

/*--------------------------------------------------------------
# 5. Helper: Generate Sequential Display ID
--------------------------------------------------------------*/
function afd_generate_unique_display_id() {
	global $wpdb;
	$table_name  = $wpdb->prefix . 'afd_food_orders';
	$date_string = current_time( 'Ymd' );

	$last_id = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT display_id FROM {$table_name}
			WHERE display_id LIKE %s
			ORDER BY id DESC LIMIT 1",
			$wpdb->esc_like( $date_string ) . '-%'
		)
	);

	if ( $last_id ) {
		$parts         = explode( '-', $last_id );
		$last_sequence = isset( $parts[1] ) ? intval( $parts[1] ) : 0;
		$new_sequence  = $last_sequence + 1;
	} else {
		$new_sequence = 1;
	}

	return $date_string . '-' . str_pad( (string) $new_sequence, 3, '0', STR_PAD_LEFT );
}

/*--------------------------------------------------------------
# Main Page with LEFT Tabs + Right Content + Text Toggle
--------------------------------------------------------------*/
function fd_main_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'awesome-food-delivery' ) );
	}

	$tabs = array(
		'dashboard'    => 'Dashboard',
		'orders'       => 'Orders',
		'items'        => 'Items',
		'categories'   => 'Categories',
		'extras'       => 'Extras',
		'reports'      => 'Reports',
		'customers'    => 'Customers',
		'settings'     => 'Settings',
		'manual_order' => 'Add Manual Order',
	);

	$active   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'orders';
	$is_print = ( isset( $_GET['action'] ) && 'print' === sanitize_key( wp_unslash( $_GET['action'] ) ) );

	// Detect if sidebar should be hidden from cookie.
	$is_hidden     = isset( $_COOKIE['afd_sidebar_state'] ) && 'hidden' === sanitize_key( wp_unslash( $_COOKIE['afd_sidebar_state'] ) );
	$sidebar_class = $is_hidden ? 'afd-sidebar-hidden' : '';
	?>

	<div id="afd-wrapper" class="awesome-food-delivery <?php echo esc_attr( $is_print ? 'afd-print' : $sidebar_class ); ?>">
		
		<?php if ( ! $is_print ) : ?>
			<button type="button" id="afd-toggle-sidebar" class="afd-text-toggle">
				<?php echo $is_hidden ? esc_html__( 'Show Menu', 'awesome-food-delivery' ) : esc_html__( 'Hide Menu', 'awesome-food-delivery' ); ?>
			</button>

			<ul class="afd-left-tabs">
				<?php
				foreach ( $tabs as $slug => $label ) :
					if ( 'extras' === $slug ) {
						continue;
					}
					$tab_url = add_query_arg(
						array(
							'page' => 'awesome_food_delivery',
							'tab'  => $slug,
						),
						admin_url( 'admin.php' )
					);
					?>
					<li>
						<a class="<?php echo ( $active === $slug ) ? 'active' : ''; ?>" 
						   href="<?php echo esc_url( $tab_url ); ?>">
							<?php echo esc_html( $label ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<div class="afd-right-box">
			<?php
			switch ( $active ) {
				case 'dashboard':
					if ( function_exists( 'fd_dashboard_tab' ) ) {
						fd_dashboard_tab();
					}
					break;
				case 'items':
					if ( function_exists( 'fd_items_tab' ) ) {
						fd_items_tab();
					}
					break;
				case 'categories':
					if ( function_exists( 'fd_category_tab' ) ) {
						fd_category_tab();
					}
					break;
				case 'reports':
					if ( function_exists( 'fd_reports_tab' ) ) {
						fd_reports_tab();
					}
					break;
				case 'customers':
					if ( function_exists( 'fd_customers_tab' ) ) {
						fd_customers_tab();
					}
					break;
				case 'settings':
					if ( function_exists( 'fd_settings_tab' ) ) {
						fd_settings_tab();
					}
					break;
				case 'manual_order':
					if ( function_exists( 'fd_manual_order_tab' ) ) {
						fd_manual_order_tab();
					}
					break;
				case 'orders':
				default:
					if ( function_exists( 'fd_orders_tab' ) ) {
						fd_orders_tab();
					}
					break;
			}
			?>
		</div>
	</div>

	<script>
	jQuery(document).ready(function($) {
		$('#afd-toggle-sidebar').on('click', function() {
			const wrapper = $('#afd-wrapper');
			const btn = $(this);
			
			wrapper.toggleClass('afd-sidebar-hidden');
			
			if (wrapper.hasClass('afd-sidebar-hidden')) {
				btn.text('<?php echo esc_js( __( 'Show Menu', 'awesome-food-delivery' ) ); ?>');
				document.cookie = "afd_sidebar_state=hidden;path=/;max-age=" + (60*60*24*30) + ";SameSite=Lax";
			} else {
				btn.text('<?php echo esc_js( __( 'Hide Menu', 'awesome-food-delivery' ) ); ?>');
				document.cookie = "afd_sidebar_state=visible;path=/;max-age=" + (60*60*24*30) + ";SameSite=Lax";
			}
		});
	});
	</script>
	<?php
}

$afd_includes = array(
	'/inc/dashboard.php',
	'/inc/orders.php',
	'/inc/items.php',
	'/inc/categories.php',
	'/inc/report.php',
	'/inc/customers.php',
	'/inc/settings.php',
	'/inc/frontend.php',
	'/inc/manual.php',
);

foreach ( $afd_includes as $afd_file ) {
	$afd_filepath = get_template_directory() . $afd_file;
	if ( file_exists( $afd_filepath ) ) {
		require_once $afd_filepath;
	}
}

add_filter(
	'login_redirect',
	function ( $redirect_to, $requested_redirect_to, $user ) {
		if ( isset( $user->roles ) && is_array( $user->roles ) ) {
			if ( in_array( 'administrator', $user->roles, true ) || in_array( 'editor', $user->roles, true ) ) {
				return admin_url( 'admin.php?page=awesome_food_delivery' );
			}
		}
		return $redirect_to;
	},
	10,
	3
);

/*--------------------------------------------------------------
# 6. Integrated Admin Styles (Original Layout Preserved)
--------------------------------------------------------------*/
add_action(
	'admin_head',
	function () {
		$screen = get_current_screen();

		if ( $screen && 'toplevel_page_awesome_food_delivery' === $screen->id ) {
			?>
			<style>
				/* Reset & WP Hide - Making it a true SaaS interface */
				#wpadminbar, 
				#adminmenu, 
				#adminmenuback, 
				#adminmenuwrap, 
				#wpfooter { 
					display: none !important; 
				}
				
				#wpcontent, #wpbody-content { 
					margin-left: 0 !important; 
					padding: 0 !important; 
					width: 100% !important; 
				}
				
				body.wp-admin { 
					background: #f1f1f1; 
					overflow-x: hidden;
				}

				.awesome-food-delivery {
					display: flex;
					position: relative;
					transition: all 0.3s ease;
					min-height: 100vh;
				}

				/* Sidebar */
				.afd-left-tabs {
					width: 200px;
					margin: 0;
					padding: 60px 0 0 0;
					list-style: none;
					transition: all 0.3s ease;
					flex-shrink: 0;
				}

				.afd-left-tabs li a {
					display: block;
					padding: 20px;
					color: #111;
					text-decoration: none;
				}

				.afd-left-tabs li a.active {
					background: #e53935;
					color: #fff;
				}

				/* Right Content Box */
				.afd-right-box {
					flex-grow: 1;
					transition: all 0.3s ease;
					background: #fff;
					padding: 40px 20px 20px 20px;
				}

				/* Text Toggle Styling */
				.afd-text-toggle {
					position: absolute;
					left: 10px;
					top: 10px;
					z-index: 999;
					cursor: pointer;
					background: #f1f1f1;
					border: 1px solid #ccc;
					padding: 4px 12px;
					font-size: 12px;
					font-weight: 600;
					text-transform: uppercase;
					border-radius: 3px;
					color: #444;
				}

				.afd-text-toggle:hover {
					background: #e5e5e5;
					color: #000;
				}

				/* HIDDEN STATE */
				.afd-sidebar-hidden .afd-left-tabs {
					margin-left: -200px;
					opacity: 0;
					visibility: hidden;
				}

				.afd-sidebar-hidden .afd-right-box {
					width: 100%;
				}

				/* Print Page Fix */
				.afd-print .afd-left-tabs, 
				.afd-print #afd-toggle-sidebar {
					display: none !important;
				}
			</style>
			<?php
		}
	}
);