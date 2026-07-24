<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GTM Script Injector Class
 */
class GTM {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Inject GTM container code in <head>
		add_action( 'wp_head', array( $this, 'inject_gtm_head' ), 1 );

		// Inject GTM noscript code immediately after <body> opening tag
		add_action( 'wp_body_open', array( $this, 'inject_gtm_body' ), 1 );
	}

	/**
	 * Inject GTM tracking script in wp_head.
	 */
	public function inject_gtm_head() {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_gtm', '1' ) ) {
			return;
		}

		$gtm_id = $loader->settings->get( 'gtm_container_id' );
		if ( empty( $gtm_id ) ) {
			return;
		}

		// Clean the GTM ID
		$gtm_id = esc_js( trim( $gtm_id ) );

		// Determine loading domain
		$domain = 'https://www.googletagmanager.com';
		if ( $loader->settings->get( 'enable_server_gtm' ) === '1' && ! empty( $loader->settings->get( 'server_gtm_url' ) ) ) {
			$domain = rtrim( $loader->settings->get( 'server_gtm_url' ), '/' );
		}
		?>
		<!-- Google Tag Manager (TrackCommerce Pro) -->
		<script id="trackcommerce-pro-gtm-js">
			(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
			new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
			j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
			'<?php echo esc_js( $domain ); ?>/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
			})(window,document,'script','dataLayer','<?php echo $gtm_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>');
		</script>
		<!-- End Google Tag Manager -->
		<?php
	}

	/**
	 * Inject GTM noscript iframe in wp_body_open.
	 */
	public function inject_gtm_body() {
		$loader = Plugin_Loader::get_instance();
		if ( ! $loader->settings->get( 'enable_gtm', '1' ) ) {
			return;
		}

		$gtm_id = $loader->settings->get( 'gtm_container_id' );
		if ( empty( $gtm_id ) ) {
			return;
		}

		$gtm_id = esc_attr( trim( $gtm_id ) );

		// Determine loading domain
		$domain = 'https://www.googletagmanager.com';
		if ( $loader->settings->get( 'enable_server_gtm' ) === '1' && ! empty( $loader->settings->get( 'server_gtm_url' ) ) ) {
			$domain = rtrim( $loader->settings->get( 'server_gtm_url' ), '/' );
		}
		?>
		<!-- Google Tag Manager (noscript) (TrackCommerce Pro) -->
		<noscript id="trackcommerce-pro-gtm-noscript">
			<iframe src="<?php echo esc_url( $domain ); ?>/ns.html?id=<?php echo $gtm_id; ?>"
			height="0" width="0" style="display:none;visibility:hidden"></iframe>
		</noscript>
		<!-- End Google Tag Manager (noscript) -->
		<?php
	}
}
