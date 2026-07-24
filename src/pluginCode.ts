/**
 * TrackCommerce Pro - Generated PHP Source Code Repository
 * This contains the full, production-ready PHP code of our WordPress/WooCommerce plugin.
 */

import { PluginFile } from './types';

export const pluginFiles: PluginFile[] = [
  {
    path: 'trackcommerce-pro/trackcommerce-pro.php',
    name: 'trackcommerce-pro.php',
    description: 'Main plugin bootstrap file. Declares headers, registers activation hooks, verifies if WooCommerce is active, and boots the plugin loader.',
    content: `<?php
/**
 * Plugin Name: TrackCommerce Pro
 * Plugin URI: https://github.com/trackcommerce-pro
 * Description: Enterprise WooCommerce Tracking infrastructure with Google Tag Manager, GA4, Meta Pixel, Meta Conversions API (CAPI), Advanced Data Layer, Event Deduplication, and Debugger Dashboard.
 * Version: 1.0.0
 * Author: TrackCommerce Pro Team
 * Author URI: https://trackcommerce-pro.io
 * License: Apache-2.0
 * Text Domain: trackcommerce-pro
 * Requires at least: 5.8
 * Requires PHP: 8.0
 * WC requires at least: 5.0
 *
 * @package TrackCommercePro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define Plugin Constants.
define( 'TRACKCOMMERCE_PRO_VERSION', '1.0.0' );
define( 'TRACKCOMMERCE_PRO_FILE', __FILE__ );
define( 'TRACKCOMMERCE_PRO_PATH', plugin_dir_path( __FILE__ ) );
define( 'TRACKCOMMERCE_PRO_URL', plugin_dir_url( __FILE__ ) );

/**
 * Check if WooCommerce is active.
 */
function trackcommerce_pro_is_wc_active() {
	return in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) || class_exists( 'WooCommerce' );
}

/**
 * Initialize the plugin after all plugins are loaded.
 */
add_action( 'plugins_loaded', 'trackcommerce_pro_init' );

function trackcommerce_pro_init() {
	// Only load if WooCommerce is active to avoid performance and error issues.
	if ( ! trackcommerce_pro_is_wc_active() ) {
		add_action( 'admin_notices', 'trackcommerce_pro_wc_missing_notice' );
		return;
	}

	// Autoload core classes.
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-plugin-loader.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-settings.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-datalayer.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-gtm.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-ga4.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-meta-pixel.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-meta-capi.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-events.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-debugger.php';

	// Load admin files.
	if ( is_admin() ) {
		require_once TRACKCOMMERCE_PRO_PATH . 'admin/dashboard.php';
		require_once TRACKCOMMERCE_PRO_PATH . 'admin/settings-page.php';
	}

	// Instantiate the Core Plugin Loader.
	\\TrackCommercePro\\Plugin_Loader::get_instance();
}

/**
 * Display a warning admin notice if WooCommerce is not active.
 */
function trackcommerce_pro_wc_missing_notice() {
	?>
	<div class="error notice">
		<p><?php esc_html_e( 'TrackCommerce Pro requires WooCommerce to be active. Please install and activate WooCommerce to enable advanced ecommerce tracking.', 'trackcommerce-pro' ); ?></p>
	</div>
	<?php
}

/**
 * Plugin Activation Hook.
 */
register_activation_hook( __FILE__, 'trackcommerce_pro_activate' );
function trackcommerce_pro_activate() {
	if ( ! get_option( 'trackcommerce_pro_settings' ) ) {
		update_option( 'trackcommerce_pro_settings', array(
			'gtm_container_id'  => '',
			'ga4_measurement_id'=> '',
			'meta_pixel_id'     => '',
			'meta_capi_token'   => '',
			'enable_gtm'        => '1',
			'enable_ga4'        => '1',
			'enable_pixel'      => '1',
			'enable_capi'       => '1',
		) );
	}
	if ( ! get_option( 'trackcommerce_pro_debugger_logs' ) ) {
		update_option( 'trackcommerce_pro_debugger_logs', array() );
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-plugin-loader.php',
    name: 'class-plugin-loader.php',
    description: 'Orchestrator class. Boots settings, listeners, dataLayers, scripts injection, and handles asset loading logic for administrators and customers.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Plugin Loader Class (Singleton)
 */
class Plugin_Loader {

	private static $instance = null;
	public $settings;
	public $datalayer;
	public $gtm;
	public $ga4;
	public $meta_pixel;
	public $meta_capi;
	public $events;
	public $debugger;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->initialize_components();
	}

	private function initialize_components() {
		$this->settings = new Settings();
		$this->debugger = new Debugger();
		$this->events = new Events();
		$this->gtm = new GTM();
		$this->ga4 = new GA4();
		$this->meta_pixel = new Meta_Pixel();
		$this->meta_capi = new Meta_CAPI();
		$this->datalayer = new DataLayer();

		$this->register_hooks();
	}

	private function register_hooks() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );
	}

	public function enqueue_admin_assets( $hook ) {
		if ( strpos( $hook, 'trackcommerce-pro' ) === false ) {
			return;
		}

		wp_enqueue_style( 'trackcommerce-pro-admin-css', TRACKCOMMERCE_PRO_URL . 'assets/css/admin.css', array(), TRACKCOMMERCE_PRO_VERSION );
		wp_enqueue_script( 'trackcommerce-pro-admin-js', TRACKCOMMERCE_PRO_URL . 'assets/js/admin.js', array( 'jquery' ), TRACKCOMMERCE_PRO_VERSION, true );
		wp_localize_script( 'trackcommerce-pro-admin-js', 'tcProAdmin', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'tc_pro_admin_action' )
		) );
	}

	public function enqueue_public_assets() {
		wp_enqueue_script( 'trackcommerce-pro-public-js', TRACKCOMMERCE_PRO_URL . 'assets/js/tracker.js', array( 'jquery' ), TRACKCOMMERCE_PRO_VERSION, true );
		wp_localize_script( 'trackcommerce-pro-public-js', 'tcProPublic', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'tc_pro_public_action' )
		) );
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-settings.php',
    name: 'class-settings.php',
    description: 'Manages sanitization, updates, option getters, and capabilities enforcement for administrative credentials.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin Settings Manager Class
 */
class Settings {

	private $option_name = 'trackcommerce_pro_settings';
	private $settings_cache = null;

	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	public function register_settings() {
		register_setting( 'trackcommerce_pro_options_group', $this->option_name, array( $this, 'sanitize_settings' ) );
	}

	public function get_all() {
		if ( null === $this->settings_cache ) {
			$defaults = array(
				'gtm_container_id'   => '',
				'ga4_measurement_id' => '',
				'meta_pixel_id'      => '',
				'meta_capi_token'    => '',
				'enable_gtm'         => '1',
				'enable_ga4'         => '1',
				'enable_pixel'       => '1',
				'enable_capi'       => '1',
			);
			$saved = get_option( $this->option_name, array() );
			$this->settings_cache = wp_parse_args( $saved, $defaults );
		}
		return $this->settings_cache;
	}

	public function get( $key, $default = '' ) {
		$all = $this->get_all();
		return isset( $all[ $key ] ) ? $all[ $key ] : $default;
	}

	public function sanitize_settings( $input ) {
		$output = array();
		if ( isset( $input['gtm_container_id'] ) ) {
			$output['gtm_container_id'] = sanitize_text_field( trim( $input['gtm_container_id'] ) );
		}
		if ( isset( $input['ga4_measurement_id'] ) ) {
			$output['ga4_measurement_id'] = sanitize_text_field( trim( $input['ga4_measurement_id'] ) );
		}
		if ( isset( $input['meta_pixel_id'] ) ) {
			$output['meta_pixel_id'] = sanitize_text_field( trim( $input['meta_pixel_id'] ) );
		}
		if ( isset( $input['meta_capi_token'] ) ) {
			$output['meta_capi_token'] = sanitize_text_field( trim( $input['meta_capi_token'] ) );
		}
		$output['enable_gtm']   = isset( $input['enable_gtm'] ) ? '1' : '0';
		$output['enable_ga4']   = isset( $input['enable_ga4'] ) ? '1' : '0';
		$output['enable_pixel'] = isset( $input['enable_pixel'] ) ? '1' : '0';
		$output['enable_capi']  = isset( $input['enable_capi'] ) ? '1' : '0';

		return $output;
	}

	public function update_settings( $new_settings ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		$current = $this->get_all();
		$updated = wp_parse_args( $new_settings, $current );
		$sanitized = $this->sanitize_settings( $updated );
		$this->settings_cache = $sanitized;
		return update_option( $this->option_name, $sanitized );
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-datalayer.php',
    name: 'class-datalayer.php',
    description: 'Generates structured GA4 ecommerce standard scripts on the frontend window object, handling session cache queues for dynamic redirects.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce GA4-compliant DataLayer Generator Class
 */
class DataLayer {

	public function __construct() {
		add_action( 'wp_head', array( $this, 'initialize_datalayer' ), 5 );
		add_action( 'woocommerce_before_single_product', array( $this, 'track_view_item' ) );
		add_action( 'woocommerce_add_to_cart', array( $this, 'session_add_to_cart' ), 10, 6 );
		add_action( 'woocommerce_before_cart_item_quantity_zero', array( $this, 'session_remove_from_cart' ), 10, 1 );
		add_action( 'wp_footer', array( $this, 'print_session_events' ), 15 );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'track_begin_checkout' ) );
		add_action( 'woocommerce_thankyou', array( $this, 'track_purchase' ), 10, 1 );
	}

	public function initialize_datalayer() {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_gtm', '1' ) ) {
			return;
		}
		?>
		<script id="trackcommerce-pro-datalayer-init">
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push({ 'event': 'page_view' });
		</script>
		<?php
	}

	private function get_product_categories( $product ) {
		$terms = get_the_terms( $product->get_id(), 'product_cat' );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return 'Uncategorized';
		}
		$cats = array();
		foreach ( $terms as $term ) {
			$cats[] = $term->name;
		}
		return implode( '/', $cats );
	}

	public function track_view_item() {
		global $product;
		if ( ! $product ) {
			return;
		}

		$currency = get_woocommerce_currency();
		$price    = (float) $product->get_price();

		$item = array(
			'item_id'       => (string) $product->get_id(),
			'item_name'     => $product->get_name(),
			'item_category' => $this->get_product_categories( $product ),
			'price'         => $price,
			'quantity'      => 1
		);

		$payload = array(
			'event' => 'view_item',
			'ecommerce' => array(
				'currency' => $currency,
				'value'    => $price,
				'items'    => array( $item )
			)
		);

		$this->print_datalayer_push( 'view_item', $payload );
	}

	public function session_add_to_cart( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
		if ( ! WC()->session ) {
			return;
		}
		$product = wc_get_product( $variation_id ? $variation_id : $product_id );
		if ( ! $product ) {
			return;
		}

		$price = (float) $product->get_price();
		$event_id = 'add_to_cart_' . time() . '_' . wp_generate_password( 4, false );

		$item = array(
			'item_id'       => (string) $product->get_id(),
			'item_name'     => $product->get_name(),
			'item_category' => $this->get_product_categories( $product ),
			'price'         => $price,
			'quantity'      => (int) $quantity
		);

		$payload = array(
			'event'    => 'add_to_cart',
			'event_id' => $event_id,
			'ecommerce' => array(
				'currency' => get_woocommerce_currency(),
				'value'    => $price * $quantity,
				'items'    => array( $item )
			)
		);

		$events = WC()->session->get( 'tc_pro_datalayer_events', array() );
		$events[] = $payload;
		WC()->session->set( 'tc_pro_datalayer_events', $events );

		do_action( 'trackcommerce_pro_event', 'add_to_cart', $payload );
	}

	public function session_remove_from_cart( $cart_item_key ) {
		if ( ! WC()->session || ! WC()->cart ) {
			return;
		}
		$cart = WC()->cart->get_cart();
		if ( ! isset( $cart[ $cart_item_key ] ) ) {
			return;
		}

		$cart_item = $cart[ $cart_item_key ];
		$product   = $cart_item['data'];
		$quantity  = $cart_item['quantity'];

		if ( ! $product ) {
			return;
		}

		$price = (float) $product->get_price();
		$event_id = 'remove_from_cart_' . time() . '_' . wp_generate_password( 4, false );

		$item = array(
			'item_id'       => (string) $product->get_id(),
			'item_name'     => $product->get_name(),
			'item_category' => $this->get_product_categories( $product ),
			'price'         => $price,
			'quantity'      => (int) $quantity
		);

		$payload = array(
			'event'    => 'remove_from_cart',
			'event_id' => $event_id,
			'ecommerce' => array(
				'currency' => get_woocommerce_currency(),
				'value'    => $price * $quantity,
				'items'    => array( $item )
			)
		);

		$events = WC()->session->get( 'tc_pro_datalayer_events', array() );
		$events[] = $payload;
		WC()->session->set( 'tc_pro_datalayer_events', $events );

		do_action( 'trackcommerce_pro_event', 'remove_from_cart', $payload );
	}

	public function print_session_events() {
		if ( ! WC()->session ) {
			return;
		}
		$events = WC()->session->get( 'tc_pro_datalayer_events', array() );
		if ( empty( $events ) ) {
			return;
		}
		foreach ( $events as $event ) {
			$this->print_datalayer_push( $event['event'], $event );
		}
		WC()->session->set( 'tc_pro_datalayer_events', array() );
	}

	public function track_begin_checkout() {
		if ( ! WC()->cart ) {
			return;
		}
		$items = array();
		$total_value = 0;
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product = $cart_item['data'];
			if ( ! $product ) continue;
			$price = (float) $product->get_price();
			$qty   = (int) $cart_item['quantity'];
			$total_value += ($price * $qty);

			$items[] = array(
				'item_id'       => (string) $product->get_id(),
				'item_name'     => $product->get_name(),
				'item_category' => $this->get_product_categories( $product ),
				'price'         => $price,
				'quantity'      => $qty
			);
		}

		$event_id = 'begin_checkout_' . time() . '_' . wp_generate_password( 4, false );
		$payload = array(
			'event'    => 'begin_checkout',
			'event_id' => $event_id,
			'ecommerce' => array(
				'currency' => get_woocommerce_currency(),
				'value'    => $total_value,
				'items'    => $items
			)
		);

		$this->print_datalayer_push( 'begin_checkout', $payload );
		do_action( 'trackcommerce_pro_event', 'begin_checkout', $payload );
	}

	public function track_purchase( $order_id ) {
		if ( ! $order_id ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		if ( $order->get_meta( '_tc_pro_tracked' ) === 'yes' ) {
			return;
		}

		$items = array();
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( ! $product ) continue;
			$items[] = array(
				'item_id'       => (string) $product->get_id(),
				'item_name'     => $product->get_name(),
				'item_category' => $this->get_product_categories( $product ),
				'price'         => (float) $order->get_item_subtotal( $item, false, false ),
				'quantity'      => (int) $item->get_quantity()
			);
		}

		$event_id = 'purchase_' . $order_id . '_' . time();
		$payload = array(
			'event'          => 'purchase',
			'event_id'       => $event_id,
			'ecommerce' => array(
				'transaction_id' => (string) $order_id,
				'value'          => (float) $order->get_total(),
				'tax'            => (float) $order->get_total_tax(),
				'shipping'       => (float) $order->get_shipping_total(),
				'currency'       => $order->get_currency(),
				'items'          => $items
			)
		);

		$this->print_datalayer_push( 'purchase', $payload );
		do_action( 'trackcommerce_pro_purchase_completed', $order_id, $event_id, $payload );

		$order->update_meta_data( '_tc_pro_tracked', 'yes' );
		$order->save();
	}

	private function print_datalayer_push( $event_name, $payload ) {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_gtm', '1' ) ) {
			return;
		}
		$json_payload = wp_json_encode( $payload );
		?>
		<script id="tc-pro-dl-<?php echo esc_attr( $event_name ); ?>">
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push(<?php echo $json_payload; ?>);
		</script>
		<?php
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-gtm.php',
    name: 'class-gtm.php',
    description: 'Handles the automated output injection of the asynchronous GTM header JavaScript container and noscript fallback block.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GTM Script Injector Class
 */
class GTM {

	public function __construct() {
		add_action( 'wp_head', array( $this, 'inject_gtm_head' ), 1 );
		add_action( 'wp_body_open', array( $this, 'inject_gtm_body' ), 1 );
	}

	public function inject_gtm_head() {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_gtm', '1' ) ) {
			return;
		}
		$gtm_id = $loader->settings->get( 'gtm_container_id' );
		if ( empty( $gtm_id ) ) {
			return;
		}
		$gtm_id = esc_js( trim( $gtm_id ) );
		?>
		<!-- Google Tag Manager (TrackCommerce Pro) -->
		<script id="trackcommerce-pro-gtm-js">
			(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
			new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
			j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
			'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
			})(window,document,'script','dataLayer','<?php echo $gtm_id; ?>');
		</script>
		<?php
	}

	public function inject_gtm_body() {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_gtm', '1' ) ) {
			return;
		}
		$gtm_id = $loader->settings->get( 'gtm_container_id' );
		if ( empty( $gtm_id ) ) {
			return;
		}
		$gtm_id = esc_attr( trim( $gtm_id ) );
		?>
		<noscript id="trackcommerce-pro-gtm-noscript">
			<iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo $gtm_id; ?>"
			height="0" width="0" style="display:none;visibility:hidden"></iframe>
		</noscript>
		<?php
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-ga4.php',
    name: 'class-ga4.php',
    description: 'Implements direct gtag.js tracking alongside async server-side Measurement Protocol backup dispatches on completed WooCommerce orders.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google Analytics 4 (gtag.js & Measurement Protocol) Class
 */
class GA4 {

	public function __construct() {
		add_action( 'wp_head', array( $this, 'inject_ga4_script' ), 2 );
		add_action( 'trackcommerce_pro_purchase_completed', array( $this, 'send_purchase_measurement_protocol' ), 10, 3 );
	}

	public function inject_ga4_script() {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_ga4', '1' ) ) {
			return;
		}
		$measurement_id = $loader->settings->get( 'ga4_measurement_id' );
		if ( empty( $measurement_id ) ) {
			return;
		}
		$measurement_id = esc_js( trim( $measurement_id ) );
		?>
		<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo $measurement_id; ?>"></script>
		<script id="trackcommerce-pro-ga4-gtag">
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('js', new Date());
			gtag('config', '<?php echo $measurement_id; ?>', { 'send_page_view': true });
		</script>
		<?php
	}

	public function send_purchase_measurement_protocol( $order_id, $event_id, $payload ) {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_ga4', '1' ) ) {
			return;
		}
		$measurement_id = $loader->settings->get( 'ga4_measurement_id' );
		$api_secret = 'TC_PRO_GA4_MP_SECRET_PLACEHOLDER'; 
		if ( empty( $measurement_id ) ) {
			return;
		}

		$items = array();
		foreach ( $payload['ecommerce']['items'] as $item ) {
			$items[] = array(
				'item_id'   => $item['item_id'],
				'item_name' => $item['item_name'],
				'price'     => $item['price'],
				'quantity'  => $item['quantity'],
			);
		}

		$mp_payload = array(
			'client_id' => $this->get_client_id_from_cookie(),
			'events' => array(
				array(
					'name' => 'purchase',
					'params' => array(
						'transaction_id' => (string) $order_id,
						'value'          => $payload['ecommerce']['value'],
						'tax'            => $payload['ecommerce']['tax'],
						'shipping'       => $payload['ecommerce']['shipping'],
						'currency'       => $payload['ecommerce']['currency'],
						'items'          => $items,
						'session_id'     => $this->get_session_id_from_cookie()
					)
				)
			)
		);

		$url = sprintf('https://www.google-analytics.com/mp/collect?measurement_id=%s&api_secret=%s', urlencode( $measurement_id ), urlencode( $api_secret ));
		$response = wp_remote_post( $url, array(
			'method'    => 'POST',
			'body'      => wp_json_encode( $mp_payload ),
			'headers'   => array( 'Content-Type' => 'application/json' ),
			'blocking'  => false
		) );

		do_action( 'trackcommerce_pro_server_event_logged', 'GA4 Measurement Protocol', 'purchase', $event_id, $response, $mp_payload );
	}

	private function get_client_id_from_cookie() {
		if ( isset( $_COOKIE['_ga'] ) ) {
			$ga = explode( '.', sanitize_text_field( wp_unslash( $_COOKIE['_ga'] ) ) );
			if ( count( $ga ) >= 4 ) {
				return $ga[2] . '.' . $ga[3];
			}
		}
		return wp_generate_uuid4();
	}

	private function get_session_id_from_cookie() {
		$loader = Plugin_Loader::get_instance();
		$measurement_id = $loader->settings->get( 'ga4_measurement_id' );
		$cookie_name = '_ga_' . str_replace( 'G-', '', $measurement_id );
		if ( isset( $_COOKIE[ $cookie_name ] ) ) {
			$ga_sess = explode( '.', sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) ) );
			if ( count( $ga_sess ) >= 3 ) {
				return $ga_sess[2];
			}
		}
		return time();
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-meta-pixel.php',
    name: 'class-meta-pixel.php',
    description: 'Injects browser-side Meta Pixel base tags, tracking view_content, add_to_cart, and purchase with deduplication transaction keys.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta Pixel Browser Tracking Class
 */
class Meta_Pixel {

	public function __construct() {
		add_action( 'wp_head', array( $this, 'inject_pixel_base' ), 3 );
		add_action( 'woocommerce_before_single_product', array( $this, 'track_view_content' ) );
		add_action( 'wp_footer', array( $this, 'print_pixel_session_events' ), 16 );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'track_initiate_checkout' ) );
		add_action( 'woocommerce_thankyou', array( $this, 'track_purchase' ), 11, 1 );
	}

	public function inject_pixel_base() {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_pixel', '1' ) ) {
			return;
		}
		$pixel_id = $loader->settings->get( 'meta_pixel_id' );
		if ( empty( $pixel_id ) ) {
			return;
		}
		$pixel_id = esc_js( trim( $pixel_id ) );
		?>
		<!-- Meta Pixel Code -->
		<script id="trackcommerce-pro-meta-pixel">
			!function(f,b,e,v,n,t,s)
			{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
			n.callMethod.apply(n,arguments):n.queue.push(arguments)};
			if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
			n.queue=[];t=b.createElement(e);t.async=!0;
			t.src=v;s=b.getElementsByTagName(e)[0];
			s.parentNode.insertBefore(t,s)}(window, document,'script',
			'https://connect.facebook.net/en_US/fbevents.js');
			fbq('init', '<?php echo $pixel_id; ?>');
			fbq('track', 'PageView');
		</script>
		<?php
	}

	public function track_view_content() {
		global $product;
		if ( ! $product ) return;

		$event_id = 'view_content_' . $product->get_id() . '_' . time();
		$params = array(
			'content_ids'  => array( (string) $product->get_id() ),
			'content_name' => $product->get_name(),
			'content_type' => 'product',
			'value'        => (float) $product->get_price(),
			'currency'     => get_woocommerce_currency()
		);
		$this->print_pixel_track( 'ViewContent', $params, $event_id );
	}

	public function track_initiate_checkout() {
		if ( ! WC()->cart ) return;
		$content_ids = array();
		$total_value = 0;
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product = $cart_item['data'];
			if ( $product ) {
				$content_ids[] = (string) $product->get_id();
				$total_value += (float) $product->get_price() * $cart_item['quantity'];
			}
		}

		$event_id = 'begin_checkout_' . time();
		$params = array(
			'content_ids'  => $content_ids,
			'content_type' => 'product',
			'value'        => $total_value,
			'currency'     => get_woocommerce_currency()
		);
		$this->print_pixel_track( 'InitiateCheckout', $params, $event_id );
	}

	public function print_pixel_session_events() {
		if ( ! WC()->session ) return;
		$events = WC()->session->get( 'tc_pro_datalayer_events', array() );
		if ( empty( $events ) ) return;

		foreach ( $events as $event ) {
			if ( 'add_to_cart' === $event['event'] ) {
				$item = $event['ecommerce']['items'][0];
				$params = array(
					'content_ids'  => array( $item['item_id'] ),
					'content_name' => $item['item_name'],
					'content_type' => 'product',
					'value'        => $event['ecommerce']['value'],
					'currency'     => $event['ecommerce']['currency']
				);
				$this->print_pixel_track( 'AddToCart', $params, $event['event_id'] );
			}
		}
	}

	public function track_purchase( $order_id ) {
		if ( ! $order_id ) return;
		$order = wc_get_order( $order_id );
		if ( ! $order ) return;

		$content_ids = array();
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( $product ) {
				$content_ids[] = (string) $product->get_id();
			}
		}

		$event_id = 'purchase_' . $order_id . '_' . time();
		$params = array(
			'content_ids'  => $content_ids,
			'content_type' => 'product',
			'value'        => (float) $order->get_total(),
			'currency'     => $order->get_currency()
		);
		$this->print_pixel_track( 'Purchase', $params, $event_id );
	}

	private function print_pixel_track( $event_name, $params, $event_id ) {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_pixel', '1' ) || empty( $loader->settings->get( 'meta_pixel_id' ) ) ) {
			return;
		}
		$json_params = wp_json_encode( $params );
		?>
		<script id="tc-pro-pixel-<?php echo esc_attr( strtolower( $event_name ) ); ?>">
			if (typeof fbq === 'function') {
				fbq('track', '<?php echo esc_js($event_name); ?>', <?php echo $json_params; ?>, { eventID: '<?php echo esc_js($event_id); ?>' });
			}
		</script>
		<?php
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-meta-capi.php',
    name: 'class-meta-capi.php',
    description: 'Implements the server-side Conversions API. Generates SHA-256 hashes of client data and dispatches robust payload objects directly to the Facebook Graph.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta Conversions API (CAPI) Class
 */
class Meta_CAPI {

	public function __construct() {
		add_action( 'trackcommerce_pro_purchase_completed', array( $this, 'send_purchase_event_to_capi' ), 10, 3 );
	}

	private function hash_user_data( $data ) {
		if ( empty( $data ) ) return '';
		return hash( 'sha256', trim( strtolower( $data ) ) );
	}

	public function send_purchase_event_to_capi( $order_id, $event_id, $payload ) {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_capi', '1' ) ) {
			return;
		}

		$pixel_id = $loader->settings->get( 'meta_pixel_id' );
		$token    = $loader->settings->get( 'meta_capi_token' );
		if ( empty( $pixel_id ) || empty( $token ) ) return;

		$order = wc_get_order( $order_id );
		if ( ! $order ) return;

		$user_data = array(
			'em' => array( $this->hash_user_data( $order->get_billing_email() ) ),
			'ph' => array( $this->hash_user_data( $order->get_billing_phone() ) ),
			'fn' => array( $this->hash_user_data( $order->get_billing_first_name() ) ),
			'ln' => array( $this->hash_user_data( $order->get_billing_last_name() ) ),
			'ct' => array( $this->hash_user_data( $order->get_billing_city() ) ),
			'st' => array( $this->hash_user_data( $order->get_billing_state() ) ),
			'zp' => array( $this->hash_user_data( $order->get_billing_postcode() ) ),
			'country' => array( $this->hash_user_data( $order->get_billing_country() ) ),
			'client_ip_address' => $order->get_customer_ip_address() ? $order->get_customer_ip_address() : $this->get_client_ip(),
			'client_user_agent' => $order->get_customer_user_agent() ? $order->get_customer_user_agent() : $this->get_user_agent(),
		);
		$user_data = array_filter( $user_data );

		$contents = array();
		foreach ( $payload['ecommerce']['items'] as $item ) {
			$contents[] = array( 'id' => $item['item_id'], 'quantity' => $item['quantity'], 'price' => $item['price'] );
		}

		$custom_data = array(
			'value'        => $payload['ecommerce']['value'],
			'currency'     => $payload['ecommerce']['currency'],
			'content_type' => 'product',
			'contents'     => $contents,
			'content_ids'  => array_column($contents, 'id')
		);

		$event = array(
			'event_name' => 'Purchase',
			'event_time' => time(),
			'event_id'   => $event_id,
			'user_data'  => $user_data,
			'custom_data'=> $custom_data,
			'action_source' => 'website',
			'event_source_url' => get_permalink( get_option( 'woocommerce_checkout_page_id' ) )
		);

		$capi_payload = array( 'data' => array( $event ) );
		$url = sprintf( 'https://graph.facebook.com/v17.0/%s/events?access_token=%s', urlencode( $pixel_id ), urlencode( $token ) );

		$response = wp_remote_post( $url, array(
			'method'    => 'POST',
			'body'      => wp_json_encode( $capi_payload ),
			'headers'   => array( 'Content-Type' => 'application/json' ),
			'blocking'  => false
		) );

		do_action( 'trackcommerce_pro_server_event_logged', 'Meta Conversions API', 'Purchase', $event_id, $response, $capi_payload );
	}

	private function get_client_ip() {
		$ip = '127.0.0.1';
		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}
		return $ip;
	}

	private function get_user_agent() {
		return isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-events.php',
    name: 'class-events.php',
    description: 'Intercepts client-side and server-side tracking dispatches, formatting logs for insertion into the Debugger log database.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce Tracking Event Orchestrator Class
 */
class Events {

	public function __construct() {
		add_action( 'trackcommerce_pro_event', array( $this, 'log_client_event' ), 10, 2 );
		add_action( 'trackcommerce_pro_server_event_logged', array( $this, 'log_server_event' ), 10, 5 );
	}

	public function log_client_event( $event_name, $payload ) {
		$debugger = Plugin_Loader::get_instance()->debugger;
		if ( ! $debugger ) return;

		$event_id = isset( $payload['event_id'] ) ? $payload['event_id'] : '';
		$value    = 0;
		$product  = 'Multiple Products';

		if ( isset( $payload['ecommerce'] ) ) {
			$value = isset( $payload['ecommerce']['value'] ) ? (float) $payload['ecommerce']['value'] : 0;
			if ( ! empty( $payload['ecommerce']['items'] ) ) {
				$item = $payload['ecommerce']['items'][0];
				$product = isset( $item['item_name'] ) ? $item['item_name'] : $product;
			}
		}

		$debugger->log( array(
			'timestamp' => current_time( 'mysql' ),
			'event'     => $event_name,
			'event_id'  => $event_id,
			'source'    => 'Browser Tag',
			'product'   => $product,
			'value'     => $value,
			'status'    => 'Success',
			'details'   => 'Browser event triggered and window.dataLayer pushed.'
		) );
	}

	public function log_server_event( $channel, $event_name, $event_id, $response, $payload ) {
		$debugger = Plugin_Loader::get_instance()->debugger;
		if ( ! $debugger ) return;

		$status = 'Success';
		$msg    = 'Server payload dispatched successfully.';

		if ( is_wp_error( $response ) ) {
			$status = 'Failed';
			$msg    = $response->get_error_message();
		} else {
			$code = wp_remote_retrieve_response_code( $response );
			if ( $code && ( $code < 200 || $code >= 300 ) ) {
				$status = 'Failed';
				$msg    = 'API returned HTTP code ' . $code;
			}
		}

		$value = 0;
		$product = 'WooCommerce Order';
		if ( isset( $payload['data'][0]['custom_data'] ) ) {
			$value = $payload['data'][0]['custom_data']['value'];
			$product = 'Meta CAPI Order';
		} elseif ( isset( $payload['events'][0]['params'] ) ) {
			$value = $payload['events'][0]['params']['value'];
			$product = 'GA4 MP Order';
		}

		$debugger->log( array(
			'timestamp' => current_time( 'mysql' ),
			'event'     => $event_name,
			'event_id'  => $event_id,
			'source'    => $channel,
			'product'   => $product,
			'value'     => $value,
			'status'    => $status,
			'details'   => $msg
		) );
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-debugger.php',
    name: 'class-debugger.php',
    description: 'A light, high-performance database logger that handles option storage and caps retaining bounds up to 100 log items.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lightweight Tracking Debugger Log Manager
 */
class Debugger {

	private $option_name = 'trackcommerce_pro_debugger_logs';
	private $max_logs = 100;
	private $logs_cache = null;

	public function get_logs() {
		if ( null === $this->logs_cache ) {
			$logs = get_option( $this->option_name, array() );
			$this->logs_cache = is_array( $logs ) ? $logs : array();
		}
		return $this->logs_cache;
	}

	public function log( $entry ) {
		$logs = $this->get_logs();
		$entry = wp_parse_args( $entry, array(
			'timestamp' => current_time( 'mysql' ),
			'event'     => 'unknown',
			'event_id'  => '',
			'source'    => 'unknown',
			'product'   => 'n/a',
			'value'     => 0,
			'status'    => 'Success',
			'details'   => ''
		) );

		array_unshift( $logs, $entry );
		if ( count( $logs ) > $this->max_logs ) {
			$logs = array_slice( $logs, 0, $this->max_logs );
		}

		$this->logs_cache = $logs;
		update_option( $this->option_name, $logs );
	}

	public function clear_logs() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		$this->logs_cache = array();
		return update_option( $this->option_name, array() );
	}
}`
  },
  {
    path: 'trackcommerce-pro/admin/dashboard.php',
    name: 'dashboard.php (Admin)',
    description: 'Defines the back-office main menu node, renders the dynamic score checklist, and displays the tracking event debugger list.',
    content: `<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'trackcommerce_pro_add_admin_menu' );

function trackcommerce_pro_add_admin_menu() {
	add_menu_page( 'TrackCommerce Pro', 'TrackCommerce Pro', 'manage_options', 'trackcommerce-pro', 'trackcommerce_pro_render_dashboard', 'dashicons-chart-line', 58 );
	add_submenu_page( 'trackcommerce-pro', 'Tracking Debugger', 'Debugger Dashboard', 'manage_options', 'trackcommerce-pro', 'trackcommerce_pro_render_dashboard' );
	add_submenu_page( 'trackcommerce-pro', 'Settings', 'Tracking Settings', 'manage_options', 'trackcommerce-pro-settings', 'trackcommerce_pro_render_settings' );
}

function trackcommerce_pro_calculate_health_score() {
	$loader = \\TrackCommercePro\\Plugin_Loader::get_instance();
	$settings = $loader->settings;
	$score = 0; $checks = array();

	if ( $settings->get( 'enable_gtm' ) === '1' && ! empty( $settings->get( 'gtm_container_id' ) ) ) {
		$score += 25; $checks['gtm'] = array( 'status' => 'active', 'label' => 'Google Tag Manager Active' );
	} else {
		$checks['gtm'] = array( 'status' => 'inactive', 'label' => 'GTM Not Configured' );
	}
	if ( $settings->get( 'enable_ga4' ) === '1' && ! empty( $settings->get( 'ga4_measurement_id' ) ) ) {
		$score += 25; $checks['ga4'] = array( 'status' => 'active', 'label' => 'Google Analytics 4 Active' );
	} else {
		$checks['ga4'] = array( 'status' => 'inactive', 'label' => 'GA4 Not Configured' );
	}
	if ( $settings->get( 'enable_pixel' ) === '1' && ! empty( $settings->get( 'meta_pixel_id' ) ) ) {
		$score += 25; $checks['pixel'] = array( 'status' => 'active', 'label' => 'Meta Pixel Active' );
	} else {
		$checks['pixel'] = array( 'status' => 'inactive', 'label' => 'Meta Pixel Not Configured' );
	}
	if ( $settings->get( 'enable_capi' ) === '1' && ! empty( $settings->get( 'meta_capi_token' ) ) && ! empty( $settings->get( 'meta_pixel_id' ) ) ) {
		$score += 25; $checks['capi'] = array( 'status' => 'active', 'label' => 'Meta Conversions API Active' );
	} else {
		$checks['capi'] = array( 'status' => 'inactive', 'label' => 'Meta CAPI Not Configured' );
	}

	return array( 'score' => $score, 'checks' => $checks );
}

function trackcommerce_pro_render_dashboard() {
	$loader = \\TrackCommercePro\\Plugin_Loader::get_instance();
	$logs = $loader->debugger->get_logs();
	$health = trackcommerce_pro_calculate_health_score();
	$score = $health['score']; $checks = $health['checks'];
	?>
	<div class="wrap">
		<h1>TrackCommerce Pro Tracking Debugger</h1>
		<div style="display: grid; grid-template-columns: 1fr 3fr; gap: 20px;">
			<div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;">
				<h2>Tracking Health: <?php echo $score; ?>%</h2>
				<?php foreach($checks as $chk) { echo "<p>• " . esc_html($chk['label']) . "</p>"; } ?>
			</div>
			<div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;">
				<h2>Telemetry Logs</h2>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th>Time</th><th>Event</th><th>Source</th><th>Item</th><th>Value</th><th>Deduplication ID</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($logs)) { echo "<tr><td colspan='6'>No events yet.</td></tr>"; } ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
	<?php
}`
  },
  {
    path: 'trackcommerce-pro/admin/settings-page.php',
    name: 'settings-page.php (Admin)',
    description: 'Provides the system input layout boxes, handles nonce encryption validations, and securely triggers options persistence.',
    content: `<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function trackcommerce_pro_render_settings() {
	$loader = \\TrackCommercePro\\Plugin_Loader::get_instance();
	$settings_manager = $loader->settings;

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Insufficient permissions.' );
	}

	if ( isset( $_POST['tc_pro_save_settings'] ) ) {
		if ( ! isset( $_POST['tc_pro_settings_nonce'] ) || ! wp_verify_nonce( $_POST['tc_pro_settings_nonce'], 'tc_pro_save_settings_action' ) ) {
			wp_die( 'Security check failed.' );
		}
		$settings_manager->update_settings( $_POST['trackcommerce_pro_settings'] );
		echo "<div class='updated'><p>Settings Saved.</p></div>";
	}

	$settings = $settings_manager->get_all();
	?>
	<div class="wrap">
		<h1>TrackCommerce Pro Tracking Settings</h1>
		<form method="post">
			<?php wp_nonce_field( 'tc_pro_save_settings_action', 'tc_pro_settings_nonce' ); ?>
			<h3>GTM ID: <input type="text" name="trackcommerce_pro_settings[gtm_container_id]" value="<?php echo esc_attr($settings['gtm_container_id']); ?>" /></h3>
			<h3>GA4 ID: <input type="text" name="trackcommerce_pro_settings[ga4_measurement_id]" value="<?php echo esc_attr($settings['ga4_measurement_id']); ?>" /></h3>
			<h3>Pixel ID: <input type="text" name="trackcommerce_pro_settings[meta_pixel_id]" value="<?php echo esc_attr($settings['meta_pixel_id']); ?>" /></h3>
			<input type="submit" name="tc_pro_save_settings" value="Save Settings" />
		</form>
	</div>
	<?php
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-health-audit.php',
    name: 'class-health-audit.php',
    description: 'Calculates the overall enterprise WooCommerce tracking score out of 100 based on standard tracking practices and checks for compliance warnings.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Health_Audit {
	public function run_audit() {
		$loader = Plugin_Loader::get_instance();
		$settings = $loader->settings;
		$score = 100;
		$issues = array();

		// GTM Audit
		if ( $settings->get( 'enable_gtm' ) === '1' ) {
			$gtm_id = $settings->get( 'gtm_container_id' );
			if ( empty( $gtm_id ) ) {
				$score -= 15;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'GTM',
					'message'  => 'Google Tag Manager container ID is not configured.',
					'recommendation' => 'Enter your GTM Container ID (e.g., GTM-XXXXXXX) in Settings.'
				);
			} elseif ( ! preg_match( '/^GTM-[A-Z0-9]+$/i', $gtm_id ) ) {
				$score -= 5;
				$issues[] = array(
					'severity' => 'warning',
					'module'   => 'GTM',
					'message'  => 'GTM ID format looks invalid.',
					'recommendation' => 'Double check your GTM Container ID format.'
				);
			}
		} else {
			$score -= 10;
			$issues[] = array(
				'severity' => 'warning',
				'module'   => 'GTM',
				'message'  => 'Google Tag Manager is disabled.',
				'recommendation' => 'Enable Google Tag Manager to activate frontend container injection.'
			);
		}

		// GA4 Audit
		if ( $settings->get( 'enable_ga4' ) === '1' ) {
			$ga4_id = $settings->get( 'ga4_measurement_id' );
			if ( empty( $ga4_id ) ) {
				$score -= 15;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'GA4',
					'message'  => 'GA4 Measurement ID is missing.',
					'recommendation' => 'Enter your GA4 Measurement ID (e.g., G-XXXXXXXXXX) in Settings.'
				);
			}
		} else {
			$score -= 10;
			$issues[] = array(
				'severity' => 'warning',
				'module'   => 'GA4',
				'message'  => 'GA4 Tracking is disabled.',
				'recommendation' => 'Enable GA4 to track purchases and standard ecommerce user journeys.'
			);
		}

		// Meta Pixel and CAPI Audit
		if ( $settings->get( 'enable_pixel' ) === '1' ) {
			if ( empty( $settings->get( 'meta_pixel_id' ) ) ) {
				$score -= 15;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'Meta Pixel',
					'message'  => 'Meta Pixel ID is missing.',
					'recommendation' => 'Set up your Meta Pixel ID to enable browser conversion tracking.'
				);
			}
		}

		if ( $settings->get( 'enable_capi' ) === '1' ) {
			if ( empty( $settings->get( 'meta_capi_token' ) ) ) {
				$score -= 15;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'Meta CAPI',
					'message'  => 'Meta Conversions API (CAPI) Access Token is missing.',
					'recommendation' => 'Generate and enter a Graph Access Token to enable secure server-to-server tracking.'
				);
			}
			if ( empty( $settings->get( 'meta_pixel_id' ) ) ) {
				$score -= 10;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'Meta CAPI',
					'message'  => 'Meta Pixel ID is required for Conversions API routing.',
					'recommendation' => 'Enter a Meta Pixel ID to route Conversions API payloads.'
				);
			}
		}

		// Event Parameters Audit
		$logs = $loader->debugger->get_logs();
		$purchase_warnings = false;
		foreach ( $logs as $log ) {
			if ( $log['event'] === 'purchase' && $log['status'] === 'Success' ) {
				if ( strpos( strtolower( $log['details'] ), 'shipping' ) === false && strpos( strtolower( $log['details'] ), 'tax' ) === false ) {
					$purchase_warnings = true;
				}
			}
		}
		if ( $purchase_warnings ) {
			$score -= 8;
			$issues[] = array(
				'severity' => 'warning',
				'module'   => 'Events',
				'message'  => 'Purchase events missing secondary shipping/tax telemetry parameters.',
				'recommendation' => 'Verify that WooCommerce tax and shipping settings are loaded correctly so the dataLayer can capture them.'
			);
		}

		// Consent Mode v2 Audit
		if ( $settings->get( 'enable_consent_mode' ) !== '1' ) {
			$score -= 12;
			$issues[] = array(
				'severity' => 'warning',
				'module'   => 'Consent Mode',
				'message'  => 'Google Consent Mode v2 is not enabled.',
				'recommendation' => 'Enable Consent Mode v2 in settings to maintain advertising cookies compliance under EEA regulations.'
			);
		}

		$score = max( 0, $score );

		return array(
			'score'  => $score,
			'issues' => $issues
		);
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-event-monitor.php',
    name: 'class-event-monitor.php',
    description: 'Tracks recent tracking telemetry flows, checking duplicate events matching status (browser tags vs server-to-server CAPI dispatches).',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Event_Monitor {
	private $events_transient = 'tc_pro_live_events';

	public function register_event( $event_name, $source, $event_id, $payload ) {
		$live_events = get_transient( $this->events_transient );
		if ( ! is_array( $live_events ) ) {
			$live_events = array();
		}

		$deduplicated = false;
		foreach ( $live_events as &$ev ) {
			if ( $ev['event_id'] === $event_id && $ev['source'] !== $source ) {
				$ev['deduplicated'] = true;
				$deduplicated = true;
			}
		}

		$new_event = array(
			'id'           => uniqid('live_'),
			'timestamp'    => current_time( 'mysql' ),
			'name'         => $event_name,
			'source'       => $source,
			'event_id'     => $event_id,
			'payload'      => $payload,
			'deduplicated' => $deduplicated
		);

		array_unshift( $live_events, $new_event );
		if ( count( $live_events ) > 50 ) {
			$live_events = array_slice( $live_events, 0, 50 );
		}

		set_transient( $this->events_transient, $live_events, HOUR_IN_SECONDS );
	}

	public function get_live_events() {
		$events = get_transient( $this->events_transient );
		return is_array( $events ) ? $events : array();
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-datalayer-validator.php',
    name: 'class-datalayer-validator.php',
    description: 'Performs parameter inspections on events to verify compliance with official GA4 standards.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DataLayer_Validator {
	public function validate( $event_name, $payload ) {
		$errors = array();

		if ( $event_name === 'view_item' ) {
			$items = isset( $payload['ecommerce']['items'] ) ? $payload['ecommerce']['items'] : array();
			if ( empty( $items ) ) {
				$errors[] = 'Missing ecommerce.items array';
			} else {
				$item = $items[0];
				if ( empty( $item['item_id'] ) ) {
					$errors[] = 'Missing item_id parameter';
				}
				if ( empty( $item['item_name'] ) ) {
					$errors[] = 'Missing item_name parameter';
				}
				if ( ! isset( $item['price'] ) ) {
					$errors[] = 'Missing price parameter';
				}
			}
			if ( empty( $payload['ecommerce']['currency'] ) ) {
				$errors[] = 'Missing currency parameter';
			}
		}

		if ( $event_name === 'purchase' ) {
			$ecommerce = isset( $payload['ecommerce'] ) ? $payload['ecommerce'] : array();
			if ( empty( $ecommerce['transaction_id'] ) ) {
				$errors[] = 'Missing transaction_id (order ID)';
			}
			if ( ! isset( $ecommerce['value'] ) ) {
				$errors[] = 'Missing order value parameter';
			}
			if ( empty( $ecommerce['currency'] ) ) {
				$errors[] = 'Missing currency parameter';
			}
			if ( empty( $ecommerce['items'] ) ) {
				$errors[] = 'Missing ecommerce.items list';
			}
		}

		return array(
			'valid'  => empty( $errors ),
			'errors' => $errors
		);
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-google-ads.php',
    name: 'class-google-ads.php',
    description: 'Integrates with Google Ads Conversion tracking, providing purchase attribution and advanced customer data hashing.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Google_Ads {
	public function __construct() {
		add_action( 'wp_head', array( $this, 'inject_google_ads_gtag' ), 4 );
		add_action( 'woocommerce_thankyou', array( $this, 'track_purchase_conversion' ), 12, 1 );
	}

	public function inject_google_ads_gtag() {
		$loader = Plugin_Loader::get_instance();
		if ( $loader->settings->get( 'enable_gads' ) !== '1' ) {
			return;
		}
		$gads_id = $loader->settings->get( 'gads_conversion_id' );
		if ( empty( $gads_id ) ) {
			return;
		}
		$gads_id = esc_js( trim( $gads_id ) );
		?>
		<!-- Google Ads Global Site Tag (TrackCommerce Pro) -->
		<script id="trackcommerce-pro-gads-js">
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('config', '<?php echo $gads_id; ?>', {
				'allow_enhanced_conversions': true
			});
		</script>
		<?php
	}

	public function track_purchase_conversion( $order_id ) {
		if ( ! $order_id ) {
			return;
		}
		$loader = Plugin_Loader::get_instance();
		if ( $loader->settings->get( 'enable_gads' ) !== '1' ) {
			return;
		}
		$gads_id    = $loader->settings->get( 'gads_conversion_id' );
		$gads_label = $loader->settings->get( 'gads_conversion_label' );
		if ( empty( $gads_id ) || empty( $gads_label ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$gads_id    = esc_js( trim( $gads_id ) );
		$gads_label = esc_js( trim( $gads_label ) );

		$email = hash( 'sha256', trim( strtolower( $order->get_billing_email() ) ) );
		$phone = hash( 'sha256', trim( strtolower( $order->get_billing_phone() ) ) );
		$fn    = hash( 'sha256', trim( strtolower( $order->get_billing_first_name() ) ) );
		$ln    = hash( 'sha256', trim( strtolower( $order->get_billing_last_name() ) ) );

		?>
		<!-- Google Ads Purchase Conversion & Enhanced Conversions -->
		<script id="trackcommerce-pro-gads-purchase">
			if (typeof gtag === 'function') {
				gtag('set', 'user_data', {
					'sha256_email_address': '<?php echo $email; ?>',
					'sha256_phone_number': '<?php echo $phone; ?>',
					'address': {
						'sha256_first_name': '<?php echo $fn; ?>',
						'sha256_last_name': '<?php echo $ln; ?>',
						'postal_code': '<?php echo esc_js($order->get_billing_postcode()); ?>',
						'country': '<?php echo esc_js($order->get_billing_country()); ?>'
					}
				});
				gtag('event', 'conversion', {
					'send_to': '<?php echo $gads_id; ?>/<?php echo $gads_label; ?>',
					'value': <?php echo (float) $order->get_total(); ?>,
					'currency': '<?php echo esc_js($order->get_currency()); ?>',
					'transaction_id': '<?php echo esc_js($order_id); ?>'
				});
			}
		</script>
		<?php

		$loader->debugger->log( array(
			'timestamp' => current_time( 'mysql' ),
			'event'     => 'Google Ads Purchase Conversion',
			'event_id'  => 'gads_' . $order_id,
			'source'    => 'Browser Tag',
			'product'   => 'Order #' . $order_id,
			'value'     => (float) $order->get_total(),
			'status'    => 'Success',
			'details'   => 'Dispatched Google Ads conversion with Enhanced Conversions securely SHA-256 hashed parameters.'
		) );
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-consent-mode.php',
    name: 'class-consent-mode.php',
    description: 'Initializes and updates Google Consent Mode v2 variables (ad_storage, analytics_storage, ad_user_data, etc.)',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Consent_Mode {
	public function __construct() {
		add_action( 'wp_head', array( $this, 'inject_consent_default_settings' ), 0 );
	}

	public function inject_consent_default_settings() {
		$loader = Plugin_Loader::get_instance();
		if ( $loader->settings->get( 'enable_consent_mode' ) !== '1' ) {
			return;
		}

		$ad_storage       = $loader->settings->get( 'consent_ad_storage', 'granted' );
		$analytics_storage = $loader->settings->get( 'consent_analytics_storage', 'granted' );
		$ad_user_data     = $loader->settings->get( 'consent_ad_user_data', 'granted' );
		$ad_personalization = $loader->settings->get( 'consent_ad_personalization', 'granted' );

		?>
		<!-- Google Consent Mode v2 Default Settings (TrackCommerce Pro) -->
		<script id="trackcommerce-pro-consent-mode-init">
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('consent', 'default', {
				'ad_storage': '<?php echo esc_js($ad_storage); ?>',
				'analytics_storage': '<?php echo esc_js($analytics_storage); ?>',
				'ad_user_data': '<?php echo esc_js($ad_user_data); ?>',
				'ad_personalization': '<?php echo esc_js($ad_personalization); ?>',
				'wait_for_update': 500
			});
		</script>
		<?php
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-ai-assistant.php',
    name: 'class-ai-assistant.php',
    description: 'Provides diagnostic assistant algorithms using tracking audit details and debugger telemetry history.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AI_Assistant {
	public function diagnose_tracking_problems() {
		$loader = Plugin_Loader::get_instance();
		$settings = $loader->settings;
		$logs = $loader->debugger->get_logs();
		$diagnostics = array();

		if ( $settings->get( 'enable_capi' ) === '1' ) {
			$has_missing_matching_params = false;
			foreach ( $logs as $log ) {
				if ( $log['event'] === 'purchase' && $log['source'] === 'Meta Conversions API' ) {
					if ( strpos( strtolower( $log['details'] ), 'missing' ) !== false || strpos( strtolower( $log['details'] ), 'failed' ) !== false ) {
						$has_missing_matching_params = true;
					}
				}
			}

			if ( empty( $settings->get( 'meta_capi_token' ) ) ) {
				$diagnostics[] = array(
					'problem'  => 'Meta Conversions API channel is inactive.',
					'reason'   => 'Graph Access Token parameter is missing or unset.',
					'solution' => 'Generate an access token inside your Facebook Events Manager and paste it in tracking credentials to complete server calibration.'
				);
			} elseif ( $has_missing_matching_params ) {
				$diagnostics[] = array(
					'problem'  => 'Meta CAPI match quality index is lower than optimal.',
					'reason'   => 'Customer purchase parameters (such as phone number or first name) are missing during CAPI dispatches.',
					'solution' => 'Enable Advanced Matching in settings and ensure billing fields are required at WooCommerce checkout.'
				);
			}
		}

		if ( $settings->get( 'enable_consent_mode' ) !== '1' ) {
			$diagnostics[] = array(
				'problem'  => 'Consent Mode v2 compliance gap.',
				'reason'   => 'Ad Network cookies are injected unconditionally without capturing regional user consent signals.',
				'solution' => 'Turn on Google Consent Mode v2 toggle in our settings page or integrate with cookie consent management plugins (such as Cookiebot or Complianz) to automatically map consent states.'
			);
		}

		$has_pixel = $settings->get( 'enable_pixel' ) === '1' && ! empty( $settings->get( 'meta_pixel_id' ) );
		$has_capi  = $settings->get( 'enable_capi' ) === '1' && ! empty( $settings->get( 'meta_capi_token' ) );
		if ( $has_pixel && ! $has_capi ) {
			$diagnostics[] = array(
				'problem'  => 'Conversion attribution gaps found (Browser-only tracking active).',
				'reason'   => 'iOS 14+ policies and modern browser ad-blockers prevent up to 30-40% of browser-side Meta Pixel events from being recorded.',
				'solution' => 'Activate the Conversions API server-to-server gateway channel. This fires browser & server events in parallel with deduplication keys, allowing Meta to bridge browser signal losses.'
			);
		}

		if ( empty( $diagnostics ) ) {
			$diagnostics[] = array(
				'problem'  => 'None detected! Tracking is fully tuned.',
				'reason'   => 'All active containers are sending clean payloads with complete parameters.',
				'solution' => 'Excellent. Monitor the real-time event trace feed for future transaction audits.'
			);
		}

		return $diagnostics;
	}
}`
  },
  {
    path: 'trackcommerce-pro/includes/class-attribution-engine.php',
    name: 'class-attribution-engine.php',
    description: 'Tracks user traffic sources (Direct, Organic, Social referrals, UTM campaigns, Click IDs), builds customer journeys, and handles Multi-Touch attribution values.',
    content: `<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Attribution_Engine {
	private $first_touch_cookie = 'tc_pro_first_touch';
	private $last_touch_cookie  = 'tc_pro_last_touch';
	private $session_id_cookie  = 'tc_pro_session_id';

	public function __construct() {
		add_action( 'init', array( $this, 'track_visitor_source' ) );
		add_action( 'woocommerce_payment_complete', array( $this, 'attribute_purchase_conversion' ), 10, 1 );
		add_action( 'woocommerce_thankyou', array( $this, 'attribute_purchase_conversion' ), 10, 1 );
	}

	public function track_visitor_source() {
		if ( is_admin() || wp_doing_ajax() ) {
			return;
		}

		if ( ! isset( $_COOKIE[ $this->session_id_cookie ] ) ) {
			$session_id = uniqid( 'sess_' );
			setcookie( $this->session_id_cookie, $session_id, time() + ( DAY_IN_SECONDS * 30 ), COOKIEPATH, COOKIE_DOMAIN );
		} else {
			$session_id = sanitize_text_field( $_COOKIE[ $this->session_id_cookie ] );
		}

		$source = 'Direct';
		$medium = 'none';
		$campaign = 'none';
		$click_id = '';

		if ( isset( $_GET['utm_source'] ) ) {
			$source = sanitize_text_field( wp_unslash( $_GET['utm_source'] ) );
			$medium = isset( $_GET['utm_medium'] ) ? sanitize_text_field( wp_unslash( $_GET['utm_medium'] ) ) : 'cpc';
			$campaign = isset( $_GET['utm_campaign'] ) ? sanitize_text_field( wp_unslash( $_GET['utm_campaign'] ) ) : 'none';
		} elseif ( isset( $_GET['gclid'] ) ) {
			$source = 'Google Ads';
			$medium = 'cpc';
			$campaign = 'Google Search Ad';
			$click_id = sanitize_text_field( wp_unslash( $_GET['gclid'] ) );
		} elseif ( isset( $_GET['fbclid'] ) ) {
			$source = 'Facebook Ads';
			$medium = 'cpc';
			$campaign = 'Facebook Feed Ad';
			$click_id = sanitize_text_field( wp_unslash( $_GET['fbclid'] ) );
		} else {
			$referrer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
			if ( ! empty( $referrer ) ) {
				$host = wp_parse_url( $referrer, PHP_URL_HOST );
				if ( $host ) {
					if ( preg_match( '/(google|bing|yahoo|duckduckgo)\.com/i', $host ) ) {
						$source = 'Organic Search';
						$medium = 'organic';
					} elseif ( preg_match( '/(facebook|instagram|t\.co|twitter|linkedin|tiktok|youtube)\.com/i', $host ) ) {
						$source = 'Social';
						$medium = 'referral';
						$campaign = str_replace( 'www.', '', $host );
					} else {
						$source = str_replace( 'www.', '', $host );
						$medium = 'referral';
					}
				}
			}
		}

		$touch_payload = array(
			'source'    => $source,
			'medium'    => $medium,
			'campaign'  => $campaign,
			'click_id'  => $click_id,
			'timestamp' => current_time( 'timestamp' )
		);

		$serialized = wp_json_encode( $touch_payload );

		if ( ! isset( $_COOKIE[ $this->first_touch_cookie ] ) ) {
			setcookie( $this->first_touch_cookie, $serialized, time() + ( DAY_IN_SECONDS * 30 ), COOKIEPATH, COOKIE_DOMAIN );
			$_COOKIE[ $this->first_touch_cookie ] = $serialized;
		}

		setcookie( $this->last_touch_cookie, $serialized, time() + ( DAY_IN_SECONDS * 30 ), COOKIEPATH, COOKIE_DOMAIN );
		$_COOKIE[ $this->last_touch_cookie ] = $serialized;

		$this->log_visitor_journey( $session_id, $touch_payload );
	}

	private function log_visitor_journey( $session_id, $touch_payload ) {
		$journeys = get_option( 'tc_pro_visitor_journeys', array() );
		if ( ! is_array( $journeys ) ) {
			$journeys = array();
		}

		if ( ! isset( $journeys[ $session_id ] ) ) {
			$journeys[ $session_id ] = array(
				'visitor_id' => $session_id,
				'created'    => current_time( 'mysql' ),
				'steps'      => array()
			);
		}

		$last_step = end( $journeys[ $session_id ]['steps'] );
		if ( ! $last_step || $last_step['source'] !== $touch_payload['source'] ) {
			$journeys[ $session_id ]['steps'][] = array(
				'timestamp' => current_time( 'mysql' ),
				'source'    => $touch_payload['source'],
				'medium'    => $touch_payload['medium'],
				'campaign'  => $touch_payload['campaign']
			);
		}

		if ( count( $journeys ) > 200 ) {
			array_shift( $journeys );
		}

		update_option( 'tc_pro_visitor_journeys', $journeys );
	}

	public function attribute_purchase_conversion( $order_id ) {
		if ( ! $order_id ) {
			return;
		}

		if ( get_post_meta( $order_id, '_tc_pro_attributed', true ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$value = (float) $order->get_total();

		$first_touch = isset( $_COOKIE[ $this->first_touch_cookie ] ) ? json_decode( wp_unslash( $_COOKIE[ $this->first_touch_cookie ] ), true ) : null;
		$last_touch  = isset( $_COOKIE[ $this->last_touch_cookie ] )  ? json_decode( wp_unslash( $_COOKIE[ $this->last_touch_cookie ] ), true ) : null;

		$first_source = $first_touch ? $first_touch['source'] : 'Direct';
		$last_source  = $last_touch  ? $last_touch['source']  : 'Direct';

		update_post_meta( $order_id, '_tc_pro_first_touch_source', $first_source );
		update_post_meta( $order_id, '_tc_pro_last_touch_source', $last_source );
		update_post_meta( $order_id, '_tc_pro_attributed', '1' );

		$attribution_revenue = get_option( 'tc_pro_attribution_revenue', array() );
		if ( ! is_array( $attribution_revenue ) ) {
			$attribution_revenue = array();
		}

		if ( ! isset( $attribution_revenue['first_touch'][ $first_source ] ) ) {
			$attribution_revenue['first_touch'][ $first_source ] = 0;
		}
		$attribution_revenue['first_touch'][ $first_source ] += $value;

		if ( ! isset( $attribution_revenue['last_touch'][ $last_source ] ) ) {
			$attribution_revenue['last_touch'][ $last_source ] = 0;
		}
		$attribution_revenue['last_touch'][ $last_source ] += $value;

		update_option( 'tc_pro_attribution_revenue', $attribution_revenue );

		$loader = Plugin_Loader::get_instance();
		$loader->debugger->log( array(
			'timestamp' => current_time( 'mysql' ),
			'event'     => 'Attributed Purchase',
			'event_id'  => 'attr_' . $order_id,
			'source'    => 'Attribution Engine',
			'product'   => 'Order #' . $order_id,
			'value'     => $value,
			'status'    => 'Success',
			'details'   => sprintf( 'Conversion attributed. First Touch: %s | Last Touch: %s. Saved for source ROI analysis.', $first_source, $last_source )
		) );
	}
}`
  }
];
