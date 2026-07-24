<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enterprise Pixel Quality Inspection Engine (v1.3)
 */
class Pixel_Quality_Inspector {

	/**
	 * Database Option Key for storing quality logs.
	 */
	const OPTION_KEY = 'tc_pro_pixel_quality_logs';

	/**
	 * Maximum logs to retain.
	 */
	const MAX_LOGS = 50;

	/**
	 * Constructor. Registers action hooks for event logging.
	 */
	public function __construct() {
		// Hook into both client-side and server-side events when they are successfully registered.
		add_action( 'trackcommerce_pro_event', array( $this, 'inspect_client_event' ), 10, 2 );
		add_action( 'trackcommerce_pro_server_event_logged', array( $this, 'inspect_server_event' ), 10, 5 );
	}

	/**
	 * Inspect client-side (dataLayer/Browser Tag) event.
	 */
	public function inspect_client_event( $event_name, $payload ) {
		$event_id = isset( $payload['event_id'] ) ? $payload['event_id'] : '';
		$this->analyze_and_log( $event_name, $payload, 'Browser Tag', $event_id );
	}

	/**
	 * Inspect server-side (Meta CAPI / GA4 MP) event.
	 */
	public function inspect_server_event( $channel, $event_name, $event_id, $response, $payload ) {
		$this->analyze_and_log( $event_name, $payload, $channel, $event_id );
	}

	/**
	 * Core Analysis & Scoring Engine.
	 * Returns 0-100 quality score and lists of errors, warnings, optimizations.
	 */
	public function analyze_event( $event_name, $payload, $source = 'Browser Tag' ) {
		$score = 100;
		$errors = array();
		$warnings = array();
		$optimizations = array();

		// Normalize payloads for easy checking.
		$normalized_event = strtolower( str_replace( array( '-', ' ' ), '_', $event_name ) );
		
		// 1. General validations (Source, Event ID, and overall sanity check)
		$event_id = '';
		if ( is_array( $payload ) ) {
			if ( isset( $payload['event_id'] ) ) {
				$event_id = $payload['event_id'];
			} elseif ( isset( $payload['eventID'] ) ) {
				$event_id = $payload['eventID'];
			} elseif ( isset( $payload['data'][0]['event_id'] ) ) {
				$event_id = $payload['data'][0]['event_id'];
			}
		}

		if ( empty( $event_id ) && strpos( $source, 'Browser' ) === false ) {
			$score -= 20;
			$errors[] = sprintf( __( 'Missing Event ID: Critical for deduplication across Browser and Server channels (%s).', 'trackcommerce-pro' ), $source );
		}

		// 2. Specific Validation Rules per Event type
		switch ( $normalized_event ) {
			case 'page_view':
				$this->validate_page_view( $payload, $source, $score, $errors, $warnings, $optimizations );
				break;

			case 'view_item':
			case 'viewitem':
				$this->validate_item_event( $payload, $source, $score, $errors, $warnings, $optimizations );
				break;

			case 'add_to_cart':
			case 'addtocart':
			case 'remove_from_cart':
			case 'removefromcart':
				$this->validate_cart_event( $payload, $source, $score, $errors, $warnings, $optimizations );
				break;

			case 'begin_checkout':
			case 'begincheckout':
				$this->validate_checkout_event( $payload, $source, $score, $errors, $warnings, $optimizations );
				break;

			case 'purchase':
				$this->validate_purchase_event( $payload, $source, $score, $errors, $warnings, $optimizations );
				break;

			case 'refund':
			case 'partial_refund':
				$this->validate_refund_event( $payload, $source, $score, $errors, $warnings, $optimizations );
				break;

			default:
				// Generic standard event fallback
				$optimizations[] = sprintf( __( 'Generic or Custom Event detected: Ensure parameters follow standard e-commerce schemas if applicable.', 'trackcommerce-pro' ) );
				break;
		}

		// 3. Meta Conversions API / Meta Pixel specific parameter validation
		if ( strpos( $source, 'Meta' ) !== false ) {
			$this->validate_meta_parameters( $payload, $source, $score, $errors, $warnings, $optimizations );
		}

		// Ensure score is clamped between 0 and 100
		$score = max( 0, min( 100, $score ) );

		return array(
			'score'         => $score,
			'errors'        => $errors,
			'warnings'      => $warnings,
			'optimizations' => $optimizations,
			'validated_at'  => current_time( 'mysql' ),
			'source'        => $source,
			'event_id'      => $event_id
		);
	}

	/**
	 * Run validation and log the results asynchronously (via DB).
	 */
	public function analyze_and_log( $event_name, $payload, $source = 'Browser Tag', $event_id = '' ) {
		$analysis = $this->analyze_event( $event_name, $payload, $source );
		if ( ! empty( $event_id ) ) {
			$analysis['event_id'] = $event_id;
		}

		$this->save_log( $event_name, $analysis );
	}

	/**
	 * Save an analysis report to the WordPress options cache table.
	 */
	private function save_log( $event_name, $analysis ) {
		$logs = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $logs ) ) {
			$logs = array();
		}

		$new_entry = array(
			'id'            => uniqid( 'tc_pq_', true ),
			'event_name'    => $event_name,
			'score'         => $analysis['score'],
			'errors'        => $analysis['errors'],
			'warnings'      => $analysis['warnings'],
			'optimizations' => $analysis['optimizations'],
			'timestamp'     => $analysis['validated_at'],
			'source'        => $analysis['source'],
			'event_id'      => isset( $analysis['event_id'] ) ? $analysis['event_id'] : ''
		);

		// Prepends to array
		array_unshift( $logs, $new_entry );

		// Cap at MAX_LOGS
		if ( count( $logs ) > self::MAX_LOGS ) {
			$logs = array_slice( $logs, 0, self::MAX_LOGS );
		}

		update_option( self::OPTION_KEY, $logs );
	}

	/**
	 * Get all cached inspection records.
	 */
	public function get_recent_logs() {
		$logs = get_option( self::OPTION_KEY, array() );
		return is_array( $logs ) ? $logs : array();
	}

	/**
	 * Get average tracking quality score over the recent logs.
	 */
	public function get_average_quality_score() {
		$logs = $this->get_recent_logs();
		if ( empty( $logs ) ) {
			return 100; // Default to perfect if no events logged yet.
		}

		$total = 0;
		foreach ( $logs as $log ) {
			$total += intval( $log['score'] );
		}

		return round( $total / count( $logs ) );
	}

	/**
	 * Clear all logs.
	 */
	public function clear_logs() {
		return delete_option( self::OPTION_KEY );
	}

	/**
	 * Page View Validation Rules.
	 */
	private function validate_page_view( $payload, $source, &$score, &$errors, &$warnings, &$optimizations ) {
		// page title & location checks
		$page_title = $this->find_param( $payload, array( 'page_title', 'title' ) );
		$page_location = $this->find_param( $payload, array( 'page_location', 'location', 'url' ) );

		if ( empty( $page_location ) ) {
			$score -= 15;
			$errors[] = __( 'Page View location (URL) is missing.', 'trackcommerce-pro' );
		}
		if ( empty( $page_title ) ) {
			$score -= 10;
			$warnings[] = __( 'Page View title is missing or empty.', 'trackcommerce-pro' );
		}

		$user_id = $this->find_param( $payload, array( 'user_id', 'user_properties' ) );
		if ( empty( $user_id ) ) {
			$optimizations[] = __( 'Enable User ID mapping to track cross-device visitor journeys.', 'trackcommerce-pro' );
		}
	}

	/**
	 * Item View Validation Rules (view_item).
	 */
	private function validate_item_event( $payload, $source, &$score, &$errors, &$warnings, &$optimizations ) {
		$items = $this->find_items( $payload );
		$currency = $this->find_param( $payload, array( 'currency' ) );
		$value = $this->find_param( $payload, array( 'value' ) );

		if ( empty( $items ) ) {
			$score -= 30;
			$errors[] = __( 'Missing items array. Dynamic remarketing pixels require product data parameters.', 'trackcommerce-pro' );
		} else {
			$this->validate_items_details( $items, $score, $errors, $warnings, $optimizations );
		}

		if ( empty( $currency ) ) {
			$score -= 15;
			$errors[] = __( 'Missing currency code parameter (e.g. USD, EUR).', 'trackcommerce-pro' );
		} elseif ( strlen( $currency ) !== 3 ) {
			$score -= 5;
			$warnings[] = sprintf( __( 'Currency code "%s" should be standard 3-character ISO format.', 'trackcommerce-pro' ), esc_html( $currency ) );
		}

		if ( empty( $value ) && $value !== 0 && $value !== '0' ) {
			$score -= 15;
			$warnings[] = __( 'Missing value parameter. Financial reporting and return-on-ad-spend (ROAS) cannot be estimated without event value.', 'trackcommerce-pro' );
		}
	}

	/**
	 * Cart Action Validation Rules (add_to_cart, remove_from_cart).
	 */
	private function validate_cart_event( $payload, $source, &$score, &$errors, &$warnings, &$optimizations ) {
		$items = $this->find_items( $payload );
		$currency = $this->find_param( $payload, array( 'currency' ) );
		$value = $this->find_param( $payload, array( 'value' ) );

		if ( empty( $items ) ) {
			$score -= 30;
			$errors[] = __( 'Missing items array: Cart events must contain product objects.', 'trackcommerce-pro' );
		} else {
			$this->validate_items_details( $items, $score, $errors, $warnings, $optimizations );
		}

		if ( empty( $currency ) ) {
			$score -= 10;
			$warnings[] = __( 'Missing currency parameter in cart action.', 'trackcommerce-pro' );
		}

		if ( empty( $value ) && $value !== 0 ) {
			$score -= 10;
			$optimizations[] = __( 'Pass the cumulative value of added/removed products to calculate immediate shopping intent value.', 'trackcommerce-pro' );
		}
	}

	/**
	 * Checkout Validation Rules.
	 */
	private function validate_checkout_event( $payload, $source, &$score, &$errors, &$warnings, &$optimizations ) {
		$items = $this->find_items( $payload );
		$currency = $this->find_param( $payload, array( 'currency' ) );
		$value = $this->find_param( $payload, array( 'value' ) );

		if ( empty( $items ) ) {
			$score -= 25;
			$errors[] = __( 'Missing items list. Checkout pipelines require product payloads.', 'trackcommerce-pro' );
		} else {
			$this->validate_items_details( $items, $score, $errors, $warnings, $optimizations );
		}

		if ( empty( $currency ) ) {
			$score -= 15;
			$errors[] = __( 'Missing currency code in Checkout init.', 'trackcommerce-pro' );
		}

		if ( empty( $value ) ) {
			$score -= 15;
			$errors[] = __( 'Missing cart value: Crucial for funnel abandonment statistics.', 'trackcommerce-pro' );
		}
	}

	/**
	 * Purchase Validation Rules.
	 */
	private function validate_purchase_event( $payload, $source, &$score, &$errors, &$warnings, &$optimizations ) {
		$items = $this->find_items( $payload );
		$currency = $this->find_param( $payload, array( 'currency' ) );
		$value = $this->find_param( $payload, array( 'value' ) );
		$transaction_id = $this->find_param( $payload, array( 'transaction_id', 'transactionID', 'order_id' ) );

		if ( empty( $transaction_id ) ) {
			$score -= 35;
			$errors[] = __( 'CRITICAL: Missing unique transaction ID or order ID. This prevents transaction matching, deduplication, and fraud checks.', 'trackcommerce-pro' );
		}

		if ( empty( $items ) ) {
			$score -= 25;
			$errors[] = __( 'Missing items array in transaction data.', 'trackcommerce-pro' );
		} else {
			$this->validate_items_details( $items, $score, $errors, $warnings, $optimizations );
		}

		if ( empty( $currency ) ) {
			$score -= 15;
			$errors[] = __( 'Missing currency code in purchase data.', 'trackcommerce-pro' );
		}

		if ( empty( $value ) && $value !== 0 && $value !== '0' ) {
			$score -= 25;
			$errors[] = __( 'CRITICAL: Missing transaction value. Total conversion volume and ads ROAS calculations will break.', 'trackcommerce-pro' );
		}

		// Warn about missing tax or shipping
		$tax = $this->find_param( $payload, array( 'tax' ) );
		$shipping = $this->find_param( $payload, array( 'shipping' ) );

		if ( empty( $tax ) && $tax !== 0 && $tax !== '0' ) {
			$score -= 5;
			$warnings[] = __( 'Missing tax parameter. Financial auditing reports inside Google Analytics will exclude tax values.', 'trackcommerce-pro' );
		}
		if ( empty( $shipping ) && $shipping !== 0 && $shipping !== '0' ) {
			$score -= 5;
			$warnings[] = __( 'Missing shipping parameter. Shipping cost exclusions will not be factored.', 'trackcommerce-pro' );
		}
	}

	/**
	 * Refund Event Validation Rules.
	 */
	private function validate_refund_event( $payload, $source, &$score, &$errors, &$warnings, &$optimizations ) {
		$transaction_id = $this->find_param( $payload, array( 'transaction_id', 'order_id' ) );
		$value = $this->find_param( $payload, array( 'value' ) );
		$currency = $this->find_param( $payload, array( 'currency' ) );

		if ( empty( $transaction_id ) ) {
			$score -= 35;
			$errors[] = __( 'CRITICAL: Missing transaction ID. Refund matches cannot be attributed back to the original order.', 'trackcommerce-pro' );
		}

		if ( empty( $value ) && $value !== 0 && $value !== '0' ) {
			$score -= 25;
			$errors[] = __( 'CRITICAL: Missing refunded amount. Cannot adjust net analytics revenues.', 'trackcommerce-pro' );
		}

		if ( empty( $currency ) ) {
			$score -= 15;
			$errors[] = __( 'Missing currency code in refund data.', 'trackcommerce-pro' );
		}

		$items = $this->find_items( $payload );
		if ( empty( $items ) ) {
			$optimizations[] = __( 'Item list is empty. Supplying itemized arrays during refund allows product-level performance tracking.', 'trackcommerce-pro' );
		}
	}

	/**
	 * Helper validation for Items arrays.
	 */
	private function validate_items_details( $items, &$score, &$errors, &$warnings, &$optimizations ) {
		if ( ! is_array( $items ) ) {
			return;
		}

		$missing_id = false;
		$missing_name = false;
		$missing_price = false;

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			// check id/sku
			$id = $this->find_param( $item, array( 'item_id', 'id', 'sku' ) );
			if ( empty( $id ) ) {
				$missing_id = true;
			}

			// check name
			$name = $this->find_param( $item, array( 'item_name', 'name' ) );
			if ( empty( $name ) ) {
				$missing_name = true;
			}

			// check price
			$price = $this->find_param( $item, array( 'price' ) );
			if ( empty( $price ) && $price !== 0 && $price !== '0' ) {
				$missing_price = true;
			}
		}

		if ( $missing_id ) {
			$score -= 15;
			$errors[] = __( 'One or more items are missing a unique item_id (SKU).', 'trackcommerce-pro' );
		}
		if ( $missing_name ) {
			$score -= 15;
			$errors[] = __( 'One or more items are missing an item_name descriptor.', 'trackcommerce-pro' );
		}
		if ( $missing_price ) {
			$score -= 10;
			$warnings[] = __( 'One or more items are missing a unit price parameter.', 'trackcommerce-pro' );
		}
	}

	/**
	 * Meta Pixel/CAPI validation.
	 */
	private function validate_meta_parameters( $payload, $source, &$score, &$errors, &$warnings, &$optimizations ) {
		// Meta CAPI expects user_data
		$user_data = array();
		if ( isset( $payload['user_data'] ) ) {
			$user_data = $payload['user_data'];
		} elseif ( isset( $payload['data'][0]['user_data'] ) ) {
			$user_data = $payload['data'][0]['user_data'];
		}

		if ( empty( $user_data ) && $source === 'Meta CAPI' ) {
			$score -= 20;
			$errors[] = __( 'Meta CAPI: Missing user_data container. Server events are discarded without customer identifiers.', 'trackcommerce-pro' );
			return;
		}

		// Validate user matching parameters are SHA-256 strings if they exist
		$matching_params = array( 'em', 'ph', 'fn', 'ln', 'ge', 'db', 'ct', 'st', 'zp', 'country' );
		$has_matching = false;

		foreach ( $matching_params as $param ) {
			if ( isset( $user_data[$param] ) ) {
				$val = $user_data[$param];
				if ( ! empty( $val ) ) {
					$has_matching = true;
					// Standard Meta SHA-256 validation (except client_ip, client_user_agent, external_id)
					if ( is_string( $val ) && strlen( $val ) !== 64 ) {
						// Check if it's a raw format that is not hashed
						$score -= 10;
						$errors[] = sprintf( __( 'Meta CAPI: Identifier "%s" is not securely SHA-256 hashed (64 hex characters). Raw data leaked to endpoint.', 'trackcommerce-pro' ), esc_html( $param ) );
					}
				}
			}
		}

		if ( ! $has_matching && $source === 'Meta CAPI' ) {
			$score -= 15;
			$errors[] = __( 'Meta CAPI: No customer match parameters (em, ph, fn, etc.) are available. Match rate is 0%.', 'trackcommerce-pro' );
		}

		// Content type and IDs checks
		$custom_data = array();
		if ( isset( $payload['custom_data'] ) ) {
			$custom_data = $payload['custom_data'];
		} elseif ( isset( $payload['data'][0]['custom_data'] ) ) {
			$custom_data = $payload['data'][0]['custom_data'];
		}

		if ( ! empty( $custom_data ) ) {
			$content_type = isset( $custom_data['content_type'] ) ? $custom_data['content_type'] : '';
			$content_ids = isset( $custom_data['contents'] ) || isset( $custom_data['content_ids'] ) ? true : false;

			if ( empty( $content_type ) ) {
				$score -= 5;
				$warnings[] = __( 'Meta: content_type is missing. Should typically be "product" or "product_group".', 'trackcommerce-pro' );
			}
			if ( ! $content_ids ) {
				$score -= 10;
				$warnings[] = __( 'Meta: content_ids or contents array is missing. Dynamic ad targeting cannot match catalog.', 'trackcommerce-pro' );
			}
		}
	}

	/**
	 * Helper to find parameters in nested layers.
	 */
	private function find_param( $payload, $keys ) {
		if ( ! is_array( $payload ) ) {
			return '';
		}

		// Direct lookup
		foreach ( $keys as $key ) {
			if ( isset( $payload[$key] ) ) {
				return $payload[$key];
			}
		}

		// GA4 nested dynamic variables
		if ( isset( $payload['params'] ) && is_array( $payload['params'] ) ) {
			foreach ( $keys as $key ) {
				if ( isset( $payload['params'][$key] ) ) {
					return $payload['params'][$key];
				}
			}
		}

		// Meta custom_data nested check
		if ( isset( $payload['custom_data'] ) && is_array( $payload['custom_data'] ) ) {
			foreach ( $keys as $key ) {
				if ( isset( $payload['custom_data'][$key] ) ) {
					return $payload['custom_data'][$key];
				}
			}
		}

		// Meta CAPI direct data row check
		if ( isset( $payload['data'][0] ) && is_array( $payload['data'][0] ) ) {
			return $this->find_param( $payload['data'][0], $keys );
		}

		return '';
	}

	/**
	 * Find the items array inside the payload.
	 */
	private function find_items( $payload ) {
		if ( ! is_array( $payload ) ) {
			return array();
		}

		// dataLayer style
		if ( isset( $payload['items'] ) && is_array( $payload['items'] ) ) {
			return $payload['items'];
		}

		if ( isset( $payload['params']['items'] ) && is_array( $payload['params']['items'] ) ) {
			return $payload['params']['items'];
		}

		// Meta contents style
		if ( isset( $payload['custom_data']['contents'] ) && is_array( $payload['custom_data']['contents'] ) ) {
			return $payload['custom_data']['contents'];
		}
		if ( isset( $payload['custom_data']['content_ids'] ) && is_array( $payload['custom_data']['content_ids'] ) ) {
			return $payload['custom_data']['content_ids'];
		}

		// Meta CAPI array row fallback
		if ( isset( $payload['data'][0] ) && is_array( $payload['data'][0] ) ) {
			return $this->find_items( $payload['data'][0] );
		}

		return array();
	}
}
