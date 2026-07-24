<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta Pixel Browser Tracking Class
 */
class Meta_Pixel {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Inject Pixel base script in <head>
		add_action( 'wp_head', array( $this, 'inject_pixel_base' ), 3 );

		// Hook into single product view to track ViewContent
		add_action( 'woocommerce_before_single_product', array( $this, 'track_view_content' ) );

		// Hook into deferred session events to track AddToCart or Remove From Cart
		add_action( 'wp_footer', array( $this, 'print_pixel_session_events' ), 16 );

		// Hook into checkout page to track InitiateCheckout
		add_action( 'woocommerce_before_checkout_form', array( $this, 'track_initiate_checkout' ) );

		// Hook into order complete to track Purchase
		add_action( 'woocommerce_thankyou', array( $this, 'track_purchase' ), 11, 1 );
	}

	/**
	 * Inject Meta Pixel Base Script.
	 */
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
		<!-- Meta Pixel Code (TrackCommerce Pro) -->
		<script id="trackcommerce-pro-meta-pixel">
			!function(f,b,e,v,n,t,s)
			{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
			n.callMethod.apply(n,arguments):n.queue.push(arguments)};
			if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
			n.queue=[];t=b.createElement(e);t.async=!0;
			t.src=v;s=b.getElementsByTagName(e)[0];
			s.parentNode.insertBefore(t,s)}(window, document,'script',
			'https://connect.facebook.net/en_US/fbevents.js');
			fbq('init', '<?php echo $pixel_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>');
			fbq('track', 'PageView');
		</script>
		<noscript id="trackcommerce-pro-meta-pixel-noscript">
			<img height="1" width="1" style="display:none"
			src="https://www.facebook.com/tr?id=<?php echo esc_attr( $pixel_id ); ?>&ev=PageView&noscript=1" />
		</noscript>
		<!-- End Meta Pixel Code -->
		<?php
	}

	/**
	 * Track ViewContent (Product details).
	 */
	public function track_view_content() {
		global $product;
		if ( ! $product ) {
			return;
		}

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

	/**
	 * Track InitiateCheckout.
	 */
	public function track_initiate_checkout() {
		if ( ! WC()->cart ) {
			return;
		}

		$content_ids = array();
		$total_value = 0;

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product = $cart_item['data'];
			if ( $product ) {
				$content_ids[] = (string) $product->get_id();
				$total_value   += (float) $product->get_price() * $cart_item['quantity'];
			}
		}

		$event_id = 'begin_checkout_' . time(); // Align with dataLayer event ID format if needed.

		$params = array(
			'content_ids'  => $content_ids,
			'content_type' => 'product',
			'value'        => $total_value,
			'currency'     => get_woocommerce_currency(),
			'num_items'    => count( $content_ids )
		);

		$this->print_pixel_track( 'InitiateCheckout', $params, $event_id );
	}

	/**
	 * Track AddToCart from stored session events.
	 */
	public function print_pixel_session_events() {
		if ( ! WC()->session ) {
			return;
		}

		$events = WC()->session->get( 'tc_pro_datalayer_events', array() );
		if ( empty( $events ) ) {
			return;
		}

		foreach ( $events as $event ) {
			if ( 'add_to_cart' === $event['event'] ) {
				$items = $event['ecommerce']['items'];
				$item  = $items[0];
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

	/**
	 * Track Purchase.
	 */
	public function track_purchase( $order_id ) {
		if ( ! $order_id ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$content_ids = array();
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( $product ) {
				$content_ids[] = (string) $product->get_id();
			}
		}

		// Re-create the same Event ID generated in DataLayer for exact deduplication.
		$event_id = 'purchase_' . $order_id . '_' . time(); // Same as class-datalayer.php format.
		// Note: The datalayer class already marks order tracked and saves _tc_pro_tracked.
		
		$params = array(
			'content_ids'  => $content_ids,
			'content_type' => 'product',
			'value'        => (float) $order->get_total(),
			'currency'     => $order->get_currency(),
			'num_items'    => count( $content_ids )
		);

		$this->print_pixel_track( 'Purchase', $params, $event_id );
	}

	/**
	 * Write Pixel trigger javascript block.
	 */
	private function print_pixel_track( $event_name, $params, $event_id ) {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_pixel', '1' ) ) {
			return;
		}

		$pixel_id = $loader->settings->get( 'meta_pixel_id' );
		if ( empty( $pixel_id ) ) {
			return;
		}

		$json_params = wp_json_encode( $params );
		$clean_event_id = esc_js( $event_id );
		$clean_event_name = esc_js( $event_name );
		?>
		<!-- TrackCommerce Pro - Meta Pixel Event: <?php echo esc_html( $event_name ); ?> -->
		<script id="tc-pro-pixel-<?php echo esc_attr( strtolower( $event_name ) ); ?>">
			if (typeof fbq === 'function') {
				fbq('track', '<?php echo $clean_event_name; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>', <?php echo $json_params; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>, { eventID: '<?php echo $clean_event_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>' });
			}
		</script>
		<?php
	}
}
