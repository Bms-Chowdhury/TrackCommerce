<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enterprise-Grade WooCommerce Refund Tracking Module
 */
class Refund_Tracking {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Hook into official WooCommerce order refunded action
		add_action( 'woocommerce_order_refunded', array( $this, 'track_order_refund' ), 10, 2 );
	}

	/**
	 * Helper to get product category list.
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
	 * Intercept WooCommerce refunds and dispatch tracking events.
	 *
	 * @param int $order_id  Parent Order ID.
	 * @param int $refund_id Specific Refund ID.
	 */
	public function track_order_refund( $order_id, $refund_id ) {
		$loader = Plugin_Loader::get_instance();
		if ( $loader->settings->get( 'enable_refund_tracking', '1' ) !== '1' ) {
			return;
		}

		$order = wc_get_order( $order_id );
		$refund = wc_get_order( $refund_id );

		if ( ! $order || ! $refund ) {
			return;
		}

		// Prevent duplicate processing of the same refund object
		if ( $refund->get_meta( '_tc_pro_refund_tracked' ) === 'yes' ) {
			return;
		}

		// Determine Refund Type (Full vs Partial)
		$refund_value = (float) $refund->get_amount();
		$total_order_value = (float) $order->get_total();
		$total_refunded_so_far = (float) $order->get_total_refunded();

		// Decide event name
		$is_full_refund = ( $total_refunded_so_far >= $total_order_value || $order->get_status() === 'refunded' );
		$event_name = $is_full_refund ? 'full_refund' : 'partial_refund';

		// Gather refunded products
		$products = array();
		$total_qty = 0;
		$main_sku = '';
		$main_cat = 'Uncategorized';

		foreach ( $refund->get_items() as $item_id => $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			$qty = abs( $item->get_quantity() );
			$subtotal = abs( $item->get_subtotal() );
			$total_qty += $qty;

			$sku = $product->get_sku() ? $product->get_sku() : '';
			$cat = $this->get_product_categories( $product );

			if ( empty( $main_sku ) ) {
				$main_sku = $sku;
				$main_cat = $cat;
			}

			$products[] = array(
				'item_id'       => (string) $product->get_id(),
				'item_name'     => $product->get_name(),
				'item_category' => $cat,
				'price'         => $qty > 0 ? ( $subtotal / $qty ) : (float) $product->get_price(),
				'quantity'      => (int) $qty,
				'sku'           => $sku,
				'category'      => $cat,
			);
		}

		// Fallback to parent order items if refund contains no separate line items (e.g. manual bulk refund)
		if ( empty( $products ) ) {
			foreach ( $order->get_items() as $item_id => $item ) {
				$product = $item->get_product();
				if ( ! $product ) {
					continue;
				}
				$qty = (int) $item->get_quantity();
				$sku = $product->get_sku() ? $product->get_sku() : '';
				$cat = $this->get_product_categories( $product );

				if ( empty( $main_sku ) ) {
					$main_sku = $sku;
					$main_cat = $cat;
				}

				$products[] = array(
					'item_id'       => (string) $product->get_id(),
					'item_name'     => $product->get_name(),
					'item_category' => $cat,
					'price'         => (float) $order->get_item_subtotal( $item, false, false ),
					'quantity'      => $qty,
					'sku'           => $sku,
					'category'      => $cat,
				);
				$total_qty += $qty;
			}
		}

		$currency  = $order->get_currency();
		$tax_refunded = (float) $refund->get_refund_tax_total();
		$shipping_refunded = (float) $refund->get_refund_shipping_total();
		$coupons_used = implode( ', ', $order->get_coupon_codes() );

		// Compile Complete Refund Payload
		$payload = array(
			'event'          => $event_name,
			'event_id'       => 'refund_' . $refund_id . '_' . time(),
			'transaction_id' => (string) $order_id,
			'refund_id'      => (string) $refund_id,
			'order_id'       => (string) $order_id,
			'currency'       => $currency,
			'refund_value'   => $refund_value,
			'tax'            => $tax_refunded,
			'shipping'       => $shipping_refunded,
			'coupon'         => $coupons_used,
			'products'       => $products,
			'quantity'      => $total_qty,
			'SKU'            => $main_sku,
			'Category'       => $main_cat,
			'Timestamp'      => current_time( 'mysql' ),
			'Reason'         => $refund->get_reason() ? $refund->get_reason() : __( 'No reason specified', 'trackcommerce-pro' ),
			'Payment Method' => $order->get_payment_method_title(),
			'Customer ID'    => (string) $order->get_customer_id(),
			'ecommerce'      => array(
				'transaction_id' => (string) $order_id,
				'value'          => $refund_value,
				'currency'       => $currency,
				'tax'            => $tax_refunded,
				'shipping'       => $shipping_refunded,
				'items'          => $products
			)
		);

		// Store in session if available for possible DataLayer output or local logs
		if ( WC()->session ) {
			$events = WC()->session->get( 'tc_pro_datalayer_events', array() );
			$events[] = array(
				'event'     => 'refund',
				'ecommerce' => $payload['ecommerce']
			);
			WC()->session->set( 'tc_pro_datalayer_events', $events );
		}

		// 1. Dispatch to GA4 Measurement Protocol
		$ga4_status = $this->send_refund_to_ga4_mp( $payload );

		// 2. Dispatch to Meta Conversions API (CAPI)
		$capi_status = $this->send_refund_to_meta_capi( $order, $payload );

		// 3. Dispatch to Server-Side GTM
		$ss_status = $this->send_refund_to_server_gtm( $payload );

		// 4. Log in internal Event Monitor for real-time validation UI
		if ( $loader->event_monitor ) {
			$loader->event_monitor->register_event( 'refund', 'Server Refund Manager', $payload['event_id'], $payload );
		}

		// Mark refund as completed and tracked
		$refund->update_meta_data( '_tc_pro_refund_tracked', 'yes' );
		$refund->save();

		// Clear transient cache for statistics
		delete_transient( 'tc_pro_refund_stats_cache' );
	}

	/**
	 * Send Refund to GA4 via Measurement Protocol.
	 */
	private function send_refund_to_ga4_mp( $payload ) {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_ga4', '1' ) ) {
			return 'disabled';
		}

		$measurement_id = $loader->settings->get( 'ga4_measurement_id' );
		$api_secret = 'TC_PRO_GA4_MP_SECRET_PLACEHOLDER';

		if ( empty( $measurement_id ) ) {
			return 'missing_config';
		}

		// Format items for GA4 standard format
		$items = array();
		foreach ( $payload['products'] as $item ) {
			$items[] = array(
				'item_id'   => $item['item_id'],
				'item_name' => $item['item_name'],
				'price'     => $item['price'],
				'quantity'  => $item['quantity'],
			);
		}

		// Build cookies extractor helper
		$client_id = wp_generate_uuid4();
		if ( isset( $_COOKIE['_ga'] ) ) {
			$ga = explode( '.', sanitize_text_field( wp_unslash( $_COOKIE['_ga'] ) ) );
			if ( count( $ga ) >= 4 ) {
				$client_id = $ga[2] . '.' . $ga[3];
			}
		}

		$session_id = time();
		$clean_id = str_replace( 'G-', '', $measurement_id );
		$cookie_name = '_ga_' . $clean_id;
		if ( isset( $_COOKIE[ $cookie_name ] ) ) {
			$ga_sess = explode( '.', sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) ) );
			if ( count( $ga_sess ) >= 3 ) {
				$session_id = $ga_sess[2];
			}
		}

		$mp_payload = array(
			'client_id' => $client_id,
			'non_personalized_ads' => false,
			'events' => array(
				array(
					'name' => 'refund',
					'params' => array(
						'transaction_id' => $payload['transaction_id'],
						'value'          => $payload['refund_value'],
						'tax'            => $payload['tax'],
						'shipping'       => $payload['shipping'],
						'currency'       => $payload['currency'],
						'items'          => $items,
						'engagement_time_msec' => 100,
						'session_id'     => $session_id
					)
				)
			)
		);

		$url = sprintf(
			'https://www.google-analytics.com/mp/collect?measurement_id=%s&api_secret=%s',
			urlencode( $measurement_id ),
			urlencode( $api_secret )
		);

		$start_time = microtime( true );
		$response = wp_remote_post( $url, array(
			'method'    => 'POST',
			'body'      => wp_json_encode( $mp_payload ),
			'headers'   => array( 'Content-Type' => 'application/json' ),
			'timeout'   => 15,
		) );
		$end_time = microtime( true );
		$latency = round( ( $end_time - $start_time ) * 1000, 2 );

		$status = 'Success';
		$error_msg = 'GA4 Measurement Protocol Refund event dispatched successfully.';

		if ( is_wp_error( $response ) ) {
			$status = 'Failed';
			$error_msg = $response->get_error_message();
		} else {
			$code = wp_remote_retrieve_response_code( $response );
			if ( $code && ( $code < 200 || $code >= 300 ) ) {
				$status = 'Failed';
				$error_msg = 'GA4 MP returned HTTP code ' . $code;
			}
		}

		// Log into local debugger
		$loader->debugger->log( array(
			'timestamp' => current_time( 'mysql' ),
			'event'     => 'refund_completed',
			'event_id'  => $payload['event_id'] . '_ga4',
			'source'    => 'GA4 Measurement Protocol',
			'product'   => sprintf( 'Refund Order #%s (%s items)', $payload['order_id'], $payload['quantity'] ),
			'value'     => $payload['refund_value'],
			'status'    => $status,
			'details'   => sprintf( 'Refund dispatched server-to-server. Latency: %s ms. Response: %s', $latency, $error_msg )
		) );

		return $status;
	}

	/**
	 * Send Refund to Meta CAPI.
	 */
	private function send_refund_to_meta_capi( $order, $payload ) {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_capi', '1' ) ) {
			return 'disabled';
		}

		$pixel_id = $loader->settings->get( 'meta_pixel_id' );
		$token    = $loader->settings->get( 'meta_capi_token' );

		if ( empty( $pixel_id ) || empty( $token ) ) {
			return 'missing_config';
		}

		// Prepare hashed customer data
		$user_data = array(
			'em' => array( hash( 'sha256', trim( strtolower( $order->get_billing_email() ) ) ) ),
			'ph' => array( hash( 'sha256', trim( strtolower( $order->get_billing_phone() ) ) ) ),
			'fn' => array( hash( 'sha256', trim( strtolower( $order->get_billing_first_name() ) ) ) ),
			'ln' => array( hash( 'sha256', trim( strtolower( $order->get_billing_last_name() ) ) ) ),
			'client_ip_address' => $order->get_customer_ip_address() ? $order->get_customer_ip_address() : '127.0.0.1',
			'client_user_agent' => $order->get_customer_user_agent() ? $order->get_customer_user_agent() : 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
		);

		$content_ids = array();
		$contents = array();
		foreach ( $payload['products'] as $item ) {
			$content_ids[] = (string) $item['item_id'];
			$contents[]    = array(
				'id'       => $item['item_id'],
				'quantity' => $item['quantity'],
				'price'    => $item['price']
			);
		}

		$custom_data = array(
			'value'        => $payload['refund_value'],
			'currency'     => $payload['currency'],
			'content_type' => 'product',
			'contents'     => $contents,
			'content_ids'  => $content_ids
		);

		$event = array(
			'event_name' => 'Refund',
			'event_time' => time(),
			'event_id'   => $payload['event_id'] . '_capi',
			'user_data'  => $user_data,
			'custom_data'=> $custom_data,
			'action_source' => 'website',
			'event_source_url' => get_permalink( get_option( 'woocommerce_checkout_page_id' ) )
		);

		$capi_payload = array(
			'data' => array( $event )
		);

		$url = sprintf( 'https://graph.facebook.com/v17.0/%s/events?access_token=%s', urlencode( $pixel_id ), urlencode( $token ) );

		$start_time = microtime( true );
		$response = wp_remote_post( $url, array(
			'method'    => 'POST',
			'body'      => wp_json_encode( $capi_payload ),
			'headers'   => array( 'Content-Type' => 'application/json' ),
			'timeout'   => 15,
		) );
		$end_time = microtime( true );
		$latency = round( ( $end_time - $start_time ) * 1000, 2 );

		$status = 'Success';
		$error_msg = 'Meta CAPI Refund event dispatched successfully.';

		if ( is_wp_error( $response ) ) {
			$status = 'Failed';
			$error_msg = $response->get_error_message();
		} else {
			$code = wp_remote_retrieve_response_code( $response );
			if ( $code && ( $code < 200 || $code >= 300 ) ) {
				$status = 'Failed';
				$error_msg = 'Meta CAPI returned HTTP code ' . $code . ' - ' . wp_remote_retrieve_body( $response );
			}
		}

		// Log in debugger
		$loader->debugger->log( array(
			'timestamp' => current_time( 'mysql' ),
			'event'     => 'refund_completed',
			'event_id'  => $payload['event_id'] . '_capi',
			'source'    => 'Meta Conversions API',
			'product'   => sprintf( 'Refund Order #%s (%s items)', $payload['order_id'], $payload['quantity'] ),
			'value'     => $payload['refund_value'],
			'status'    => $status,
			'details'   => sprintf( 'Refund dispatched server-to-server. Latency: %s ms. Response: %s', $latency, $error_msg )
		) );

		return $status;
	}

	/**
	 * Send Refund to Server-Side GTM container.
	 */
	private function send_refund_to_server_gtm( $payload ) {
		$loader = Plugin_Loader::get_instance();
		if ( $loader->settings->get( 'enable_server_gtm' ) !== '1' ) {
			return 'disabled';
		}

		$server_url = $loader->settings->get( 'server_gtm_url' );
		if ( empty( $server_url ) ) {
			return 'missing_config';
		}

		// Proxy refund event directly to GTM Server Container endpoint
		$endpoint = rtrim( $server_url, '/' ) . '/mp/collect';

		$start_time = microtime( true );
		$response = wp_remote_post( $endpoint, array(
			'method'    => 'POST',
			'body'      => wp_json_encode( $payload ),
			'headers'   => array( 'Content-Type' => 'application/json' ),
			'timeout'   => 15,
		) );
		$end_time = microtime( true );
		$latency = round( ( $end_time - $start_time ) * 1000, 2 );

		$status = 'Success';
		$error_msg = 'Server-Side GTM proxy refund complete.';

		if ( is_wp_error( $response ) ) {
			$status = 'Failed';
			$error_msg = $response->get_error_message();
		} else {
			$code = wp_remote_retrieve_response_code( $response );
			if ( $code && ( $code < 200 || $code >= 300 ) ) {
				$status = 'Failed';
				$error_msg = 'Server GTM Container returned HTTP code ' . $code;
			}
		}

		// Log into local debugger
		$loader->debugger->log( array(
			'timestamp' => current_time( 'mysql' ),
			'event'     => 'refund_completed',
			'event_id'  => $payload['event_id'] . '_ss_gtm',
			'source'    => 'GTM Server Side',
			'product'   => sprintf( 'Refund Order #%s Proxy', $payload['order_id'] ),
			'value'     => $payload['refund_value'],
			'status'    => $status,
			'details'   => sprintf( 'Refund proxied to GTM Server. Latency: %s ms. Response: %s', $latency, $error_msg )
		) );

		return $status;
	}

	/**
	 * Get WooCommerce refund statistics for Dashboard widgets.
	 *
	 * @return array Calculated stats metrics with transients caching.
	 */
	public function get_refund_stats() {
		$cached = get_transient( 'tc_pro_refund_stats_cache' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		// Use wc_get_orders to fetch refund posts securely
		$all_refunds = wc_get_orders( array(
			'type'   => 'shop_order_refund',
			'limit'  => -1,
			'return' => 'ids',
		) );

		$today_start = strtotime( 'today' );
		$week_start  = strtotime( '-7 days' );
		$month_start = strtotime( '-30 days' );

		$stats = array(
			'today_count'   => 0,
			'today_value'   => 0.0,
			'weekly_count'  => 0,
			'weekly_value'  => 0.0,
			'monthly_count' => 0,
			'monthly_value' => 0.0,
			'total_count'   => 0,
			'total_value'   => 0.0,
			'refund_rate'   => 0.0,
		);

		foreach ( $all_refunds as $refund_id ) {
			$refund = wc_get_order( $refund_id );
			if ( ! $refund ) {
				continue;
			}

			$amount = (float) $refund->get_amount();
			$date   = $refund->get_date_created();
			if ( ! $date ) {
				continue;
			}
			$timestamp = $date->getTimestamp();

			$stats['total_count']++;
			$stats['total_value'] += $amount;

			if ( $timestamp >= $today_start ) {
				$stats['today_count']++;
				$stats['today_value'] += $amount;
			}
			if ( $timestamp >= $week_start ) {
				$stats['weekly_count']++;
				$stats['weekly_value'] += $amount;
			}
			if ( $timestamp >= $month_start ) {
				$stats['monthly_count']++;
				$stats['monthly_value'] += $amount;
			}
		}

		// Calculate Refund Rate compared to total purchase orders
		$total_orders_count = count( wc_get_orders( array(
			'type'   => 'shop_order',
			'limit'  => -1,
			'return' => 'ids',
		) ) );

		if ( $total_orders_count > 0 ) {
			$stats['refund_rate'] = round( ( $stats['total_count'] / $total_orders_count ) * 100, 2 );
		}

		// Cache stats for 10 minutes
		set_transient( 'tc_pro_refund_stats_cache', $stats, 10 * MINUTE_IN_SECONDS );

		return $stats;
	}
}
