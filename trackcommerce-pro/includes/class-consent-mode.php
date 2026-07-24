<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Consent Mode Class
 * Configures default and updated Google Consent Mode v2 variables (ad_storage, analytics_storage, etc.)
 */
class Consent_Mode {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'inject_consent_default_settings' ), 0 );
	}

	/**
	 * Outputs Consent Mode v2 initialization script at top of wp_head.
	 */
	public function inject_consent_default_settings() {
		$loader = Plugin_Loader::get_instance();
		if ( $loader->settings->get( 'enable_consent_mode' ) !== '1' ) {
			return;
		}

		$ad_storage       = $loader->settings->get( 'consent_ad_storage', 'granted' );
		$analytics_storage = $loader->settings->get( 'consent_analytics_storage', 'granted' );
		$ad_user_data     = $loader->settings->get( 'consent_ad_user_data', 'granted' );
		$ad_personalization = $loader->settings->get( 'consent_ad_personalization', 'granted' );

		?>
		<!-- Google Consent Mode v2 Default Settings (TrackCommerce Pro) -->
		<script id="trackcommerce-pro-consent-mode-init">
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('consent', 'default', {
				'ad_storage': '<?php echo esc_js($ad_storage); ?>',
				'analytics_storage': '<?php echo esc_js($analytics_storage); ?>',
				'ad_user_data': '<?php echo esc_js($ad_user_data); ?>',
				'ad_personalization': '<?php echo esc_js($ad_personalization); ?>',
				'wait_for_update': 500
			});
		</script>
		<?php
	}
}
