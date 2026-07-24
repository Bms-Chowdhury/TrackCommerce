<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce Tracking Event Orchestrator Class
 */
class Events {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Listen to generic client-side telemetry events to log to Debugger
		add_action( 'trackcommerce_pro_event', array( $this, 'log_client_event' ), 10, 2 );

		// Listen to server-side event responses to log to Debugger
		add_action( 'trackcommerce_pro_server_event_logged', array( $this, 'log_server_event' ), 10, 5 );
	}

	/**
	 * Log general client-side events in the debugger log.
	 */
	public function log_client_event( $event_name, $payload ) {
		$debugger = Plugin_Loader::get_instance()->debugger;
		if ( ! $debugger ) {
			return;
		}

		$event_id = isset( $payload['event_id'] ) ? $payload['event_id'] : '';
		$value    = 0;
		$product  = 'Multiple Products';

		if ( isset( $payload['ecommerce'] ) ) {
			$value = isset( $payload['ecommerce']['value'] ) ? (float) $payload['ecommerce']['value'] : 0;
			if ( ! empty( $payload['ecommerce']['items'] ) ) {
				$item = $payload['ecommerce']['items'][0];
				$product = isset( $item['item_name'] ) ? $item['item_name'] : $product;
				if ( count( $payload['ecommerce']['items'] ) > 1 ) {
					$product .= ' (+ ' . ( count( $payload['ecommerce']['items'] ) - 1 ) . ' items)';
				}
			}
		}

		// Log browser pixel or dataLayer push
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

	/**
	 * Log server-to-server CAPI or Measurement Protocol calls.
	 */
	public function log_server_event( $channel, $event_name, $event_id, $response, $payload ) {
		$debugger = Plugin_Loader::get_instance()->debugger;
		if ( ! $debugger ) {
			return;
		}

		$status = 'Success';
		$msg    = 'Server payload dispatched successfully.';

		if ( is_wp_error( $response ) ) {
			$status = 'Failed';
			$msg    = $response->get_error_message();
		} else {
			$code = wp_remote_retrieve_response_code( $response );
			if ( $code && ( $code < 200 || $code >= 300 ) ) {
				$status = 'Failed';
				$body = wp_remote_retrieve_body( $response );
				$msg    = 'API returned HTTP code ' . $code . ' - ' . substr( $body, 0, 100 );
			}
		}

		// Determine values
		$value = 0;
		$product = 'WooCommerce Order';
		if ( isset( $payload['data'][0]['custom_data'] ) ) {
			// Meta CAPI format
			$custom = $payload['data'][0]['custom_data'];
			$value = isset( $custom['value'] ) ? $custom['value'] : 0;
			$product = 'Meta CAPI Order';
		} elseif ( isset( $payload['events'][0]['params'] ) ) {
			// GA4 MP format
			$params = $payload['events'][0]['params'];
			$value = isset( $params['value'] ) ? $params['value'] : 0;
			$product = 'GA4 MP Order';
		}

		$debugger->log( array(
			'timestamp' => current_time( 'mysql' ),
			'event'     => $event_name,
			'event_id'  => $event_id,
			'source'    => $channel, // 'Meta Conversions API' or 'GA4 Measurement Protocol'
			'product'   => $product,
			'value'     => $value,
			'status'    => $status,
			'details'   => $msg
		) );
	}
}
