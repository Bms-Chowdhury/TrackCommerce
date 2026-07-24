<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce GA4-compliant DataLayer Generator Class
 */
class DataLayer {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Hook into frontend header to initialize dataLayer.
		add_action( 'wp_head', array( $this, 'initialize_datalayer' ), 5 );

		// Hook into Single Product View.
		add_action( 'woocommerce_before_single_product', array( $this, 'track_view_item' ) );

		// Hook into Cart actions (Add/Remove) using session flash data to persist over redirects.
		add_action( 'woocommerce_add_to_cart', array( $this, 'session_add_to_cart' ), 10, 6 );
		add_action( 'woocommerce_before_cart_item_quantity_zero', array( $this, 'session_remove_from_cart' ), 10, 1 );

		// Print any cart action events stored in the WooCommerce session.
		add_action( 'wp_footer', array( $this, 'print_session_events' ), 15 );

		// Hook into Checkout.
		add_action( 'woocommerce_before_checkout_form', array( $this, 'track_begin_checkout' ) );

		// Hook into Purchase (Thank you page).
		add_action( 'woocommerce_thankyou', array( $this, 'track_purchase' ), 10, 1 );
	}

	/**
	 * Initialize dataLayer array safely on the window object.
	 */
	public function initialize_datalayer() {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_gtm', '1' ) ) {
			return;
		}
		?>
		<!-- TrackCommerce Pro - Initialize DataLayer -->
		<script id="trackcommerce-pro-datalayer-init">
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push({ 'event': 'page_view' });
		</script>
		<?php
	}

	/**
	 * Get product category list.
	 */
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

	/**
	 * Track view_item (Single Product Page).
	 */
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

	/**
	 * Store add_to_cart event in WC Session because of immediate redirects.
	 */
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

		// Register event with debugger and Meta CAPI if applicable
		do_action( 'trackcommerce_pro_event', 'add_to_cart', $payload );
	}

	/**
	 * Store remove_from_cart in WC Session.
	 */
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

	/**
	 * Print deferred session events in footer.
	 */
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

		// Clear events from session.
		WC()->session->set( 'tc_pro_datalayer_events', array() );
	}

	/**
	 * Track begin_checkout.
	 */
	public function track_begin_checkout() {
		if ( ! WC()->cart ) {
			return;
		}

		$items = array();
		$total_value = 0;

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$product = $cart_item['data'];
			if ( ! $product ) {
				continue;
			}
			$price = (float) $product->get_price();
			$qty   = (int) $cart_item['quantity'];
			$item_total = $price * $qty;
			$total_value += $item_total;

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

	/**
	 * Track purchase.
	 */
	public function track_purchase( $order_id ) {
		if ( ! $order_id ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Prevent duplicate tracking if visitor refreshes checkout thank-you page.
		if ( $order->get_meta( '_tc_pro_tracked' ) === 'yes' ) {
			return;
		}

		$items = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			$items[] = array(
				'item_id'       => (string) $product->get_id(),
				'item_name'     => $product->get_name(),
				'item_category' => $this->get_product_categories( $product ),
				'price'         => (float) $order->get_item_subtotal( $item, false, false ),
				'quantity'      => (int) $item->get_quantity()
			);
		}

		// Generate Event ID for deduplication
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

		// Output client-side dataLayer push
		$this->print_datalayer_push( 'purchase', $payload );

		// Trigger hooks so server-side CAPI and Debugger can capture it.
		do_action( 'trackcommerce_pro_purchase_completed', $order_id, $event_id, $payload );

		// Mark order as tracked to prevent double-firing on reload.
		$order->update_meta_data( '_tc_pro_tracked', 'yes' );
		$order->save();
	}

	/**
	 * Output datalayer script safely.
	 */
	private function print_datalayer_push( $event_name, $payload ) {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_gtm', '1' ) ) {
			return;
		}

		$json_payload = wp_json_encode( $payload );
		?>
		<!-- TrackCommerce Pro - Ecommerce Event: <?php echo esc_html( $event_name ); ?> -->
		<script id="tc-pro-dl-<?php echo esc_attr( $event_name ); ?>">
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push(<?php echo $json_payload; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>);
		</script>
		<?php
	}
}
