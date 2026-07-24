<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Plugin Loader Class (Singleton)
 */
class Plugin_Loader {

	/**
	 * Singleton Instance.
	 */
	private static $instance = null;

	/**
	 * Subsystem instances.
	 */
	public $settings;
	public $datalayer;
	public $gtm;
	public $ga4;
	public $meta_pixel;
	public $meta_capi;
	public $events;
	public $debugger;
	public $health_audit;
	public $event_monitor;
	public $datalayer_validator;
	public $google_ads;
	public $consent_mode;
	public $ai_assistant;
	public $attribution_engine;
	public $gtm_server_side;
	public $refund_tracking;
	public $pixel_quality_inspector;
	public $auto_diagnostics;
	public $tracking_verification;
	public $agency_dashboard;
	public $funnel_engine;

	/**
	 * Get Class Instance.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->initialize_components();
	}

	/**
	 * Instantiate and initialize all modular components.
	 */
	private function initialize_components() {
		// Instantiate Settings.
		$this->settings = new Settings();

		// Instantiate Debugger.
		$this->debugger = new Debugger();

		// Instantiate WooCommerce Event Listener.
		$this->events = new Events();

		// Instantiate GTM Tracker.
		$this->gtm = new GTM();

		// Instantiate GA4 Tracker.
		$this->ga4 = new GA4();

		// Instantiate Meta Pixel.
		$this->meta_pixel = new Meta_Pixel();

		// Instantiate Meta Conversions API.
		$this->meta_capi = new Meta_CAPI();

		// Instantiate DataLayer Generator.
		$this->datalayer = new DataLayer();

		// Instantiate Health Audit
		$this->health_audit = new Health_Audit();

		// Instantiate Event Monitor
		$this->event_monitor = new Event_Monitor();

		// Instantiate DataLayer Validator
		$this->datalayer_validator = new DataLayer_Validator();

		// Instantiate Google Ads Conversion Tracker
		$this->google_ads = new Google_Ads();

		// Instantiate Consent Mode Manager
		$this->consent_mode = new Consent_Mode();

		// Instantiate AI Assistant Analyzer
		$this->ai_assistant = new AI_Assistant();

		// Instantiate Attribution Engine
		$this->attribution_engine = new Attribution_Engine();

		// Instantiate GTM Server-Side Support
		$this->gtm_server_side = new GTM_Server_Side();

		// Instantiate Refund Tracking
		$this->refund_tracking = new Refund_Tracking();

		// Instantiate Pixel Quality Inspector
		$this->pixel_quality_inspector = new Pixel_Quality_Inspector();

		// Instantiate Auto Diagnostics Engine
		$this->auto_diagnostics = new Auto_Diagnostics();

		// Instantiate Tracking Verification Engine
		$this->tracking_verification = new Tracking_Verification();

		// Instantiate Agency Dashboard
		$this->agency_dashboard = new Agency_Dashboard();

		// Instantiate Ecommerce Funnel Engine
		$this->funnel_engine = new Funnel_Engine();

		// Register unified action and filter hooks.
		$this->register_hooks();
	}

	/**
	 * Register general plugin hooks.
	 */
	private function register_hooks() {
		// Load textdomain for internationalization
		add_action( 'init', array( $this, 'load_textdomain' ) );
		// Enqueue admin assets.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		// Enqueue public frontend assets (GTM, Pixel, custom JavaScript).
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );
	}

	/**
	 * Load the plugin textdomain for translation.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'trackcommerce-pro', false, dirname( plugin_basename( TRACKCOMMERCE_PRO_FILE ) ) . '/languages' );
	}

	/**
	 * Enqueue admin stylesheets and javascript.
	 */
	public function enqueue_admin_assets( $hook ) {
		// Only load assets on our tracking dashboard and settings pages to prevent collision and preserve performance.
		if ( strpos( $hook, 'trackcommerce-pro' ) === false ) {
			return;
		}

		wp_enqueue_style( 
			'trackcommerce-pro-admin-css', 
			TRACKCOMMERCE_PRO_URL . 'assets/css/admin.css', 
			array(), 
			TRACKCOMMERCE_PRO_VERSION 
		);

		wp_enqueue_script( 
			'trackcommerce-pro-admin-js', 
			TRACKCOMMERCE_PRO_URL . 'assets/js/admin.js', 
			array( 'jquery' ), 
			TRACKCOMMERCE_PRO_VERSION, 
			true 
		);

		wp_localize_script( 'trackcommerce-pro-admin-js', 'tcProAdmin', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'tc_pro_admin_action' )
		) );
	}

	/**
	 * Enqueue public tracking helper scripts if needed.
	 */
	public function enqueue_public_assets() {
		wp_enqueue_script( 
			'trackcommerce-pro-public-js', 
			TRACKCOMMERCE_PRO_URL . 'assets/js/tracker.js', 
			array( 'jquery' ), 
			TRACKCOMMERCE_PRO_VERSION, 
			true 
		);

		wp_localize_script( 'trackcommerce-pro-public-js', 'tcProPublic', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'tc_pro_public_action' )
		) );
	}
}
