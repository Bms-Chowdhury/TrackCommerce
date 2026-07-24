<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google Analytics 4 (gtag.js & Measurement Protocol) Class
 */
class GA4 {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Inject GA4 Gtag script in wp_head if enabled.
		add_action( 'wp_head', array( $this, 'inject_ga4_script' ), 2 );

		// Hook into purchase completion to trigger Measurement Protocol backup
		add_action( 'trackcommerce_pro_purchase_completed', array( $this, 'send_purchase_measurement_protocol' ), 10, 3 );
	}

	/**
	 * Inject GA4 gtag.js script if configured.
	 */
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

		// Determine domain loading and transport_url
		$domain = 'https://www.googletagmanager.com';
		$server_gtm_active = $loader->settings->get( 'enable_server_gtm' ) === '1' && ! empty( $loader->settings->get( 'server_gtm_url' ) );
		if ( $server_gtm_active ) {
			$domain = rtrim( $loader->settings->get( 'server_gtm_url' ), '/' );
		}
		?>
		<!-- Google Analytics 4 (TrackCommerce Pro gtag.js) -->
		<script async src="<?php echo esc_url( $domain ); ?>/gtag/js?id=<?php echo $measurement_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>"></script>
		<script id="trackcommerce-pro-ga4-gtag">
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('js', new Date());
			gtag('config', '<?php echo $measurement_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>', {
				'send_page_view': true,
				'cookie_flags': 'SameSite=None;Secure'<?php
				if ( $server_gtm_active ) {
					echo ", 'transport_url': '" . esc_url( $domain ) . "'";
				}
				?>
			});
		</script>
		<?php
	}

	/**
	 * Send backup purchase event to GA4 via Measurement Protocol (Server-to-Server).
	 */
	public function send_purchase_measurement_protocol( $order_id, $event_id, $payload ) {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_ga4', '1' ) ) {
			return;
		}

		$measurement_id = $loader->settings->get( 'ga4_measurement_id' );
		// Measurement Protocol also requires an API Secret (placeholder or option can be added).
		$api_secret = 'TC_PRO_GA4_MP_SECRET_PLACEHOLDER'; 

		if ( empty( $measurement_id ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Gather items.
		$items = array();
		foreach ( $payload['ecommerce']['items'] as $item ) {
			$items[] = array(
				'item_id'   => $item['item_id'],
				'item_name' => $item['item_name'],
				'price'     => $item['price'],
				'quantity'  => $item['quantity'],
			);
		}

		// Prepare Measurement Protocol payload.
		$mp_payload = array(
			'client_id' => $this->get_client_id_from_cookie(),
			'non_personalized_ads' => false,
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
						'engagement_time_msec' => 100,
						'session_id'     => $this->get_session_id_from_cookie()
					)
				)
			)
		);

		// Post to GA4 Measurement Protocol endpoint.
		$url = sprintf(
			'https://www.google-analytics.com/mp/collect?measurement_id=%s&api_secret=%s',
			urlencode( $measurement_id ),
			urlencode( $api_secret )
		);

		$response = wp_remote_post( $url, array(
			'method'    => 'POST',
			'body'      => wp_json_encode( $mp_payload ),
			'headers'   => array( 'Content-Type' => 'application/json' ),
			'timeout'   => 15,
			'blocking'  => false // Async so it doesn't block the thank you page load
		) );

		// Record GA4 server-side status in debugger log.
		do_action( 'trackcommerce_pro_server_event_logged', 'GA4 Measurement Protocol', 'purchase', $event_id, $response, $mp_payload );
	}

	/**
	 * Extract GA4 client ID from _ga cookie safely.
	 */
	private function get_client_id_from_cookie() {
		if ( isset( $_COOKIE['_ga'] ) ) {
			$ga = explode( '.', sanitize_text_field( wp_unslash( $_COOKIE['_ga'] ) ) );
			if ( count( $ga ) >= 4 ) {
				return $ga[2] . '.' . $ga[3];
			}
		}
		// Return UUID fallback if cookie is missing.
		return wp_generate_uuid4();
	}

	/**
	 * Extract GA4 session ID from _ga_XXX cookie safely.
	 */
	private function get_session_id_from_cookie() {
		$loader = Plugin_Loader::get_instance();
		$measurement_id = $loader->settings->get( 'ga4_measurement_id' );
		$clean_id = str_replace( 'G-', '', $measurement_id );
		$cookie_name = '_ga_' . $clean_id;

		if ( isset( $_COOKIE[ $cookie_name ] ) ) {
			$ga_sess = explode( '.', sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) ) );
			if ( count( $ga_sess ) >= 3 ) {
				return $ga_sess[2];
			}
		}
		return time(); // Fallback timestamp as session ID
	}
}
