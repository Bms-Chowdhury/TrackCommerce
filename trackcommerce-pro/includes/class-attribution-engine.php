<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Advanced Ecommerce Attribution Engine
 * Tracks visitor referrers, UTM campaign parameters, click IDs (gclid, fbclid),
 * and attributes purchase conversions to respective traffic channels using First/Last touch models.
 */
class Attribution_Engine {

	/**
	 * Cookie keys for storage.
	 */
	private $first_touch_cookie = 'tc_pro_first_touch';
	private $last_touch_cookie  = 'tc_pro_last_touch';
	private $session_id_cookie  = 'tc_pro_session_id';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'track_visitor_source' ) );
		add_action( 'woocommerce_payment_complete', array( $this, 'attribute_purchase_conversion' ), 10, 1 );
		add_action( 'woocommerce_thankyou', array( $this, 'attribute_purchase_conversion' ), 10, 1 );
	}

	/**
	 * Evaluates incoming traffic headers, query strings and records first/last touch cookies.
	 */
	public function track_visitor_source() {
		if ( is_admin() || wp_doing_ajax() ) {
			return;
		}

		// Initialize session if not present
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

		// 1. Detect UTM / Click ID parameters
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
			// 2. Fallback to Referrer detection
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

		// Set First Touch cookie (only if not set yet)
		if ( ! isset( $_COOKIE[ $this->first_touch_cookie ] ) ) {
			setcookie( $this->first_touch_cookie, $serialized, time() + ( DAY_IN_SECONDS * 30 ), COOKIEPATH, COOKIE_DOMAIN );
			$_COOKIE[ $this->first_touch_cookie ] = $serialized;
		}

		// Always update Last Touch cookie
		setcookie( $this->last_touch_cookie, $serialized, time() + ( DAY_IN_SECONDS * 30 ), COOKIEPATH, COOKIE_DOMAIN );
		$_COOKIE[ $this->last_touch_cookie ] = $serialized;

		// Save visitor touch journey log
		$this->log_visitor_journey( $session_id, $touch_payload );
	}

	/**
	 * Appends current attribution snapshot to the visitor journey history.
	 */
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

		// Avoid spamming identical successive entries
		$last_step = end( $journeys[ $session_id ]['steps'] );
		if ( ! $last_step || $last_step['source'] !== $touch_payload['source'] ) {
			$journeys[ $session_id ]['steps'][] = array(
				'timestamp' => current_time( 'mysql' ),
				'source'    => $touch_payload['source'],
				'medium'    => $touch_payload['medium'],
				'campaign'  => $touch_payload['campaign']
			);
		}

		// Cap storage at 200 items to prevent option table overload
		if ( count( $journeys ) > 200 ) {
			array_shift( $journeys );
		}

		update_option( 'tc_pro_visitor_journeys', $journeys );
	}

	/**
	 * Attributes a completed WooCommerce purchase.
	 * Registers revenue mapping metrics to options table for reports.
	 */
	public function attribute_purchase_conversion( $order_id ) {
		if ( ! $order_id ) {
			return;
		}

		// Prevent double-recording
		if ( get_post_meta( $order_id, '_tc_pro_attributed', true ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$value = (float) $order->get_total();

		// Parse First Touch and Last Touch values
		$first_touch = isset( $_COOKIE[ $this->first_touch_cookie ] ) ? json_decode( wp_unslash( $_COOKIE[ $this->first_touch_cookie ] ), true ) : null;
		$last_touch  = isset( $_COOKIE[ $this->last_touch_cookie ] )  ? json_decode( wp_unslash( $_COOKIE[ $this->last_touch_cookie ] ), true ) : null;

		$first_source = $first_touch ? $first_touch['source'] : 'Direct';
		$last_source  = $last_touch  ? $last_touch['source']  : 'Direct';

		// Store order attribution metadata
		update_post_meta( $order_id, '_tc_pro_first_touch_source', $first_source );
		update_post_meta( $order_id, '_tc_pro_last_touch_source', $last_source );
		update_post_meta( $order_id, '_tc_pro_attributed', '1' );

		// Save revenue metrics
		$attribution_revenue = get_option( 'tc_pro_attribution_revenue', array() );
		if ( ! is_array( $attribution_revenue ) ) {
			$attribution_revenue = array();
		}

		// Update First Touch statistics
		if ( ! isset( $attribution_revenue['first_touch'][ $first_source ] ) ) {
			$attribution_revenue['first_touch'][ $first_source ] = 0;
		}
		$attribution_revenue['first_touch'][ $first_source ] += $value;

		// Update Last Touch statistics
		if ( ! isset( $attribution_revenue['last_touch'][ $last_source ] ) ) {
			$attribution_revenue['last_touch'][ $last_source ] = 0;
		}
		$attribution_revenue['last_touch'][ $last_source ] += $value;

		update_option( 'tc_pro_attribution_revenue', $attribution_revenue );

		// Push telemetry log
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
}
