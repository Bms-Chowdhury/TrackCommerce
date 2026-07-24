<?php
/**
 * Plugin Name: TrackCommerce Pro
 * Plugin URI: https://github.com/trackcommerce-pro
 * Description: Enterprise WooCommerce Tracking infrastructure with Google Tag Manager, GA4, Meta Pixel, Meta Conversions API (CAPI), Advanced Data Layer, Event Deduplication, and Debugger Dashboard.
 * Version: 2.1.0
 * Author: TrackCommerce Pro Team
 * Author URI: https://trackcommerce-pro.io
 * License: Apache-2.0
 * Text Domain: trackcommerce-pro
 * Requires at least: 5.8
 * Requires PHP: 8.0
 * WC requires at least: 5.0
 *
 * @package TrackCommercePro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define Plugin Constants.
define( 'TRACKCOMMERCE_PRO_VERSION', '2.1.0' );
define( 'TRACKCOMMERCE_PRO_FILE', __FILE__ );
define( 'TRACKCOMMERCE_PRO_PATH', plugin_dir_path( __FILE__ ) );
define( 'TRACKCOMMERCE_PRO_URL', plugin_dir_url( __FILE__ ) );

/**
 * Check if WooCommerce is active.
 */
function trackcommerce_pro_is_wc_active() {
	return in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) || class_exists( 'WooCommerce' );
}

/**
 * Initialize the plugin after all plugins are loaded.
 */
add_action( 'plugins_loaded', 'trackcommerce_pro_init' );

function trackcommerce_pro_init() {
	// Only load if WooCommerce is active to avoid performance and error issues.
	if ( ! trackcommerce_pro_is_wc_active() ) {
		add_action( 'admin_notices', 'trackcommerce_pro_wc_missing_notice' );
		return;
	}

	// Autoload core classes.
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-plugin-loader.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-settings.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-datalayer.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-gtm.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-ga4.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-meta-pixel.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-meta-capi.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-events.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-debugger.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-health-audit.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-event-monitor.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-datalayer-validator.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-google-ads.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-consent-mode.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-ai-assistant.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-attribution-engine.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-gtm-server-side.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-refund-tracking.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-pixel-quality-inspector.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-auto-diagnostics.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-tracking-verification.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-agency-dashboard.php';
	require_once TRACKCOMMERCE_PRO_PATH . 'includes/class-funnel-engine.php';

	// Load admin files.
	if ( is_admin() ) {
		require_once TRACKCOMMERCE_PRO_PATH . 'admin/dashboard.php';
		require_once TRACKCOMMERCE_PRO_PATH . 'admin/settings-page.php';
		require_once TRACKCOMMERCE_PRO_PATH . 'admin/agency-page.php';
	}

	// Instantiate the Core Plugin Loader.
	\TrackCommercePro\Plugin_Loader::get_instance();

	// Upgrade routine check.
	$installed_version = get_option( 'trackcommerce_pro_db_version', '1.0.0' );
	if ( version_compare( $installed_version, TRACKCOMMERCE_PRO_VERSION, '<' ) ) {
		trackcommerce_pro_upgrade( $installed_version );
		update_option( 'trackcommerce_pro_db_version', TRACKCOMMERCE_PRO_VERSION );
	}
}

/**
 * Display a warning admin notice if WooCommerce is not active.
 */
function trackcommerce_pro_wc_missing_notice() {
	?>
	<div class="error notice">
		<p><?php esc_html_e( 'TrackCommerce Pro requires WooCommerce to be active. Please install and activate WooCommerce to enable advanced ecommerce tracking.', 'trackcommerce-pro' ); ?></p>
	</div>
	<?php
}

/**
 * Plugin Activation Hook.
 */
register_activation_hook( __FILE__, 'trackcommerce_pro_activate' );
function trackcommerce_pro_activate() {
	// Setup default options if not already present.
	if ( ! get_option( 'trackcommerce_pro_settings' ) ) {
		update_option( 'trackcommerce_pro_settings', array(
			'gtm_container_id'  => '',
			'ga4_measurement_id'=> '',
			'meta_pixel_id'     => '',
			'meta_capi_token'   => '',
			'enable_gtm'        => '1',
			'enable_ga4'        => '1',
			'enable_pixel'      => '1',
			'enable_capi'       => '1',
			'enable_gads'        => '0',
			'gads_conversion_id' => '',
			'gads_conversion_label' => '',
			'enable_consent_mode' => '0',
			'consent_ad_storage' => 'granted',
			'consent_analytics_storage' => 'granted',
			'consent_ad_user_data' => 'granted',
			'consent_ad_personalization' => 'granted',
			'enable_server_gtm' => '0',
			'server_gtm_url'    => '',
			'server_gtm_status' => 'unknown',
			'enable_refund_tracking' => '1',
		) );
	}
	
	// Pre-populate initial dummy debugger logs on activation for testing.
	if ( ! get_option( 'trackcommerce_pro_debugger_logs' ) ) {
		update_option( 'trackcommerce_pro_debugger_logs', array() );
	}

	// Store current DB version
	update_option( 'trackcommerce_pro_db_version', '2.1.0' );
}

/**
 * Handle database or setting upgrades for different versions.
 */
function trackcommerce_pro_upgrade( $installed_version ) {
	if ( version_compare( $installed_version, '2.1.0', '<' ) ) {
		$settings = get_option( 'trackcommerce_pro_settings', array() );
		// Ensure default values are merged in for newer keys
		$defaults = array(
			'gtm_container_id'  => '',
			'ga4_measurement_id'=> '',
			'meta_pixel_id'     => '',
			'meta_capi_token'   => '',
			'enable_gtm'        => '1',
			'enable_ga4'        => '1',
			'enable_pixel'      => '1',
			'enable_capi'       => '1',
			'enable_gads'        => '0',
			'gads_conversion_id' => '',
			'gads_conversion_label' => '',
			'enable_consent_mode' => '0',
			'consent_ad_storage' => 'granted',
			'consent_analytics_storage' => 'granted',
			'consent_ad_user_data' => 'granted',
			'consent_ad_personalization' => 'granted',
			'enable_server_gtm' => '0',
			'server_gtm_url'    => '',
			'server_gtm_status' => 'unknown',
			'enable_refund_tracking' => '1',
		);
		$updated_settings = array_merge( $defaults, $settings );
		update_option( 'trackcommerce_pro_settings', $updated_settings );
	}
}
