<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin Settings Manager Class
 */
class Settings {

	/**
	 * Settings key in wp_options.
	 */
	private $option_name = 'trackcommerce_pro_settings';

	/**
	 * Cached settings array.
	 */
	private $settings_cache = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Register setting in WordPress.
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register settings field mapping in WordPress options.
	 */
	public function register_settings() {
		register_setting( 
			'trackcommerce_pro_options_group', 
			$this->option_name, 
			array( $this, 'sanitize_settings' ) 
		);
	}

	/**
	 * Retrieve all options safely.
	 */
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
				'enable_capi'        => '1',
				'enable_gads'        => '0',
				'gads_conversion_id' => '',
				'gads_conversion_label' => '',
				'enable_consent_mode' => '0',
				'consent_ad_storage' => 'granted',
				'consent_analytics_storage' => 'granted',
				'consent_ad_user_data' => 'granted',
				'consent_ad_personalization' => 'granted',
				'enable_server_gtm'  => '0',
				'server_gtm_url'     => '',
				'server_gtm_status'  => 'unknown',
				'enable_refund_tracking' => '1',
			);
			$saved = get_option( $this->option_name, array() );
			$this->settings_cache = wp_parse_args( $saved, $defaults );
		}
		return $this->settings_cache;
	}

	/**
	 * Get an individual setting value.
	 */
	public function get( $key, $default = '' ) {
		$all = $this->get_all();
		return isset( $all[ $key ] ) ? $all[ $key ] : $default;
	}

	/**
	 * Sanitize options before saving.
	 */
	public function sanitize_settings( $input ) {
		$output = array();

		// Sanitize GTM ID (usually formatted like GTM-XXXXXX or GTM-XXXXXXX).
		if ( isset( $input['gtm_container_id'] ) ) {
			$output['gtm_container_id'] = sanitize_text_field( trim( $input['gtm_container_id'] ) );
		}

		// Sanitize GA4 Measurement ID (usually formatted like G-XXXXXXXXXX).
		if ( isset( $input['ga4_measurement_id'] ) ) {
			$output['ga4_measurement_id'] = sanitize_text_field( trim( $input['ga4_measurement_id'] ) );
		}

		// Sanitize Meta Pixel ID (usually a 15-16 digit numeric string).
		if ( isset( $input['meta_pixel_id'] ) ) {
			$output['meta_pixel_id'] = sanitize_text_field( trim( $input['meta_pixel_id'] ) );
		}

		// Sanitize Meta Conversions API Access Token.
		if ( isset( $input['meta_capi_token'] ) ) {
			$output['meta_capi_token'] = sanitize_text_field( trim( $input['meta_capi_token'] ) );
		}

		// Google Ads Conversion ID and Label
		if ( isset( $input['gads_conversion_id'] ) ) {
			$output['gads_conversion_id'] = sanitize_text_field( trim( $input['gads_conversion_id'] ) );
		}
		if ( isset( $input['gads_conversion_label'] ) ) {
			$output['gads_conversion_label'] = sanitize_text_field( trim( $input['gads_conversion_label'] ) );
		}

		// Server-Side GTM URL and Status
		if ( isset( $input['server_gtm_url'] ) ) {
			$output['server_gtm_url'] = esc_url_raw( trim( $input['server_gtm_url'] ) );
		}
		if ( isset( $input['server_gtm_status'] ) ) {
			$output['server_gtm_status'] = sanitize_text_field( $input['server_gtm_status'] );
		} else {
			// Persist old status if not explicitly passed
			$current = get_option( $this->option_name, array() );
			$output['server_gtm_status'] = isset( $current['server_gtm_status'] ) ? $current['server_gtm_status'] : 'unknown';
		}

		// Consent settings values
		if ( isset( $input['consent_ad_storage'] ) ) {
			$output['consent_ad_storage'] = sanitize_text_field( $input['consent_ad_storage'] ) === 'denied' ? 'denied' : 'granted';
		}
		if ( isset( $input['consent_analytics_storage'] ) ) {
			$output['consent_analytics_storage'] = sanitize_text_field( $input['consent_analytics_storage'] ) === 'denied' ? 'denied' : 'granted';
		}
		if ( isset( $input['consent_ad_user_data'] ) ) {
			$output['consent_ad_user_data'] = sanitize_text_field( $input['consent_ad_user_data'] ) === 'denied' ? 'denied' : 'granted';
		}
		if ( isset( $input['consent_ad_personalization'] ) ) {
			$output['consent_ad_personalization'] = sanitize_text_field( $input['consent_ad_personalization'] ) === 'denied' ? 'denied' : 'granted';
		}

		// Sanitize checkboxes.
		$output['enable_gtm']   = isset( $input['enable_gtm'] ) ? '1' : '0';
		$output['enable_ga4']   = isset( $input['enable_ga4'] ) ? '1' : '0';
		$output['enable_pixel'] = isset( $input['enable_pixel'] ) ? '1' : '0';
		$output['enable_capi']  = isset( $input['enable_capi'] ) ? '1' : '0';
		$output['enable_gads']   = isset( $input['enable_gads'] ) ? '1' : '0';
		$output['enable_consent_mode'] = isset( $input['enable_consent_mode'] ) ? '1' : '0';
		$output['enable_server_gtm']  = isset( $input['enable_server_gtm'] ) ? '1' : '0';
		$output['enable_refund_tracking'] = isset( $input['enable_refund_tracking'] ) ? '1' : '0';

		return $output;
	}

	/**
	 * Securely update settings directly (useful for API or dashboard workflows).
	 */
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

	/**
	 * Set a single setting value in runtime pending array.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Setting value.
	 */
	public function set( $key, $value ) {
		if ( null === $this->settings_cache ) {
			$this->get_all();
		}
		$this->settings_cache[ $key ] = $value;
	}

	/**
	 * Persist all runtime-cached settings to wp_options.
	 *
	 * @return bool True if options were updated, false otherwise.
	 */
	public function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( null !== $this->settings_cache ) {
			return update_option( $this->option_name, $this->settings_cache );
		}
		return false;
	}
}
