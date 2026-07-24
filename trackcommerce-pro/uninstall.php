<?php
/**
 * TrackCommerce Pro Uninstall
 *
 * This file is called when the plugin is uninstalled/deleted from WordPress.
 * It deletes all stored configuration options, cache, transients, and logs
 * to ensure a clean database and absolute GDPR/privacy compliance.
 *
 * @package TrackCommercePro
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit; // Exit if accessed directly if not called by WordPress.
}

// 1. Delete Option Keys
$options_to_delete = array(
	'trackcommerce_pro_settings',
	'trackcommerce_pro_db_version',
	'trackcommerce_pro_debugger_logs',
	'trackcommerce_pro_auto_diagnostics_report',
	'trackcommerce_pro_verification_report',
	'trackcommerce_pro_pixel_quality_logs',
	'tc_pro_visitor_journeys',
	'tc_pro_attribution_revenue',
	'trackcommerce_pro_agency_rbac_role',
	'trackcommerce_pro_agency_portfolio',
	'trackcommerce_pro_agency_history',
);

foreach ( $options_to_delete as $option ) {
	delete_option( $option );
}

// 2. Delete Transients
$transients_to_delete = array(
	'trackcommerce_pro_live_events',
	'tc_pro_refund_stats_cache',
);

foreach ( $transients_to_delete as $transient ) {
	delete_transient( $transient );
}
