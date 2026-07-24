<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta Conversions API (CAPI) Class
 */
class Meta_CAPI {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Listen for purchase completion to send to Meta CAPI
		add_action( 'trackcommerce_pro_purchase_completed', array( $this, 'send_purchase_event_to_capi' ), 10, 3 );
	}

	/**
	 * Hash user data safely using SHA-256 according to Meta's developer standards.
	 */
	private function hash_user_data( $data ) {
		if ( empty( $data ) ) {
			return '';
		}
		// Normalize: lowercase, remove whitespaces
		$clean = trim( strtolower( $data ) );
		return hash( 'sha256', $clean );
	}

	/**
	 * Send Purchase event server-to-server.
	 */
	public function send_purchase_event_to_capi( $order_id, $event_id, $payload ) {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_capi', '1' ) ) {
			return;
		}

		$pixel_id = $loader->settings->get( 'meta_pixel_id' );
		$token    = $loader->settings->get( 'meta_capi_token' );

		if ( empty( $pixel_id ) || empty( $token ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Prepare User Data (Hashed for security)
		$user_data = array(
			'em' => array( $this->hash_user_data( $order->get_billing_email() ) ),
			'ph' => array( $this->hash_user_data( $order->get_billing_phone() ) ),
			'fn' => array( $this->hash_user_data( $order->get_billing_first_name() ) ),
			'ln' => array( $this->hash_user_data( $order->get_billing_last_name() ) ),
			'ct' => array( $this->hash_user_data( $order->get_billing_city() ) ),
			'st' => array( $this->hash_user_data( $order->get_billing_state() ) ),
			'zp' => array( $this->hash_user_data( $order->get_billing_postcode() ) ),
			'country' => array( $this->hash_user_data( $order->get_billing_country() ) ),
			// Standard non-hashed client parameters
			'client_ip_address' => $order->get_customer_ip_address() ? $order->get_customer_ip_address() : $this->get_client_ip(),
			'client_user_agent' => $order->get_customer_user_agent() ? $order->get_customer_user_agent() : $this->get_user_agent(),
		);

		// Remove empty values from user_data array
		$user_data = array_filter( $user_data );

		// Prepare Custom Data
		$content_ids = array();
		$contents    = array();
		
		foreach ( $payload['ecommerce']['items'] as $item ) {
			$content_ids[] = (string) $item['item_id'];
			$contents[]    = array(
				'id'       => $item['item_id'],
				'quantity' => $item['quantity'],
				'price'    => $item['price']
			);
		}

		$custom_data = array(
			'value'        => $payload['ecommerce']['value'],
			'currency'     => $payload['ecommerce']['currency'],
			'content_type' => 'product',
			'contents'     => $contents,
			'content_ids'  => $content_ids
		);

		// Prepare single event payload
		$event = array(
			'event_name' => 'Purchase',
			'event_time' => time(),
			'event_id'   => $event_id,
			'user_data'  => $user_data,
			'custom_data'=> $custom_data,
			'action_source' => 'website',
			'event_source_url' => get_permalink( get_option( 'woocommerce_checkout_page_id' ) )
		);

		$capi_payload = array(
			'data' => array( $event )
		);

		// Post CAPI event to Facebook Graph API
		$url = sprintf( 'https://graph.facebook.com/v17.0/%s/events?access_token=%s', urlencode( $pixel_id ), urlencode( $token ) );

		$response = wp_remote_post( $url, array(
			'method'    => 'POST',
			'body'      => wp_json_encode( $capi_payload ),
			'headers'   => array( 'Content-Type' => 'application/json' ),
			'timeout'   => 15,
			'blocking'  => false // Async call so customer doesn't wait
		) );

		// Hook to log the CAPI event into our debugger
		do_action( 'trackcommerce_pro_server_event_logged', 'Meta Conversions API', 'Purchase', $event_id, $response, $capi_payload );
	}

	/**
	 * Get server-side fallback Client IP.
	 */
	private function get_client_ip() {
		$ip = '127.0.0.1';
		if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
		} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
		} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}
		return $ip;
	}

	/**
	 * Get server-side Client User Agent.
	 */
	private function get_user_agent() {
		return isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	}
}
