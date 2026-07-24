<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google Ads Integration Class
 * Handles Purchase conversion, Enhanced Conversions with hashing, and Remarketing support.
 */
class Google_Ads {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'inject_google_ads_gtag' ), 4 );
		add_action( 'woocommerce_thankyou', array( $this, 'track_purchase_conversion' ), 12, 1 );
	}

	/**
	 * Inject Google Ads Site tag initialization.
	 */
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

	/**
	 * Injects purchase conversions using secure Enhanced Matching.
	 */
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

		// Secure customer parameter hashing (Enhanced Matching compliance)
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

		// Log Google Ads Conversion telemetry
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
}
