<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enterprise Tracking Auto Diagnostics Engine
 * Continuously analyzes GTM, Server GTM, GA4, Meta Pixel/CAPI, Consent Mode,
 * DataLayer, WooCommerce, Attribution, and Pixel Quality configurations.
 */
class Auto_Diagnostics {

	/**
	 * Option key for saving cached diagnostic results.
	 */
	private $option_name = 'trackcommerce_pro_diagnostics_results';

	/**
	 * Run a fresh scan of all tracking diagnostics.
	 *
	 * @return array Diagnostic results.
	 */
	public function run_diagnostics() {
		$loader = Plugin_Loader::get_instance();
		$settings = $loader->settings;
		$logs = $loader->debugger ? $loader->debugger->get_logs() : array();
		$live_events = $loader->event_monitor ? $loader->event_monitor->get_live_events() : array();

		$issues = array();
		$detected_time = current_time( 'mysql' );

		// ==========================================
		// 1. GTM Diagnostics
		// ==========================================
		if ( $settings->get( 'enable_gtm', '1' ) === '1' ) {
			$gtm_id = $settings->get( 'gtm_container_id' );
			if ( empty( $gtm_id ) ) {
				$issues[] = array(
					'id'               => 'gtm_missing_id',
					'problem'          => __( 'GTM Container ID is missing', 'trackcommerce-pro' ),
					'severity'         => 'Critical',
					'affected_system'  => 'GTM',
					'impact'           => __( 'Frontend container injection is completely disabled.', 'trackcommerce-pro' ),
					'technical_reason' => __( 'The GTM integration is enabled in settings, but the container ID option is empty.', 'trackcommerce-pro' ),
					'recommended_fix'  => __( 'Go to Settings, enter a valid GTM Container ID (e.g., GTM-XXXXXXX), and save.', 'trackcommerce-pro' ),
					'detected_time'    => $detected_time,
				);
			} elseif ( ! preg_match( '/^GTM-[A-Z0-9]+$/i', $gtm_id ) ) {
				$issues[] = array(
					'id'               => 'gtm_invalid_format',
					'problem'          => __( 'Invalid GTM Container ID format', 'trackcommerce-pro' ),
					'severity'         => 'High',
					'affected_system'  => 'GTM',
					'impact'           => __( 'The GTM script will fail to download or execute from Google servers.', 'trackcommerce-pro' ),
					'technical_reason' => sprintf( __( 'The configured GTM ID "%s" does not match the standard "GTM-[A-Z0-9]+" regular expression.', 'trackcommerce-pro' ), esc_html( $gtm_id ) ),
					'recommended_fix'  => __( 'Double-check your Google Tag Manager workspace for the exact container ID and re-enter it.', 'trackcommerce-pro' ),
					'detected_time'    => $detected_time,
				);
			}
		}

		// Server GTM
		if ( $settings->get( 'enable_server_gtm' ) === '1' ) {
			$ss_url = $settings->get( 'server_gtm_url' );
			$ss_status = $settings->get( 'server_gtm_status', 'unknown' );
			if ( empty( $ss_url ) ) {
				$issues[] = array(
					'id'               => 'server_gtm_missing_url',
					'problem'          => __( 'Server GTM URL is unconfigured', 'trackcommerce-pro' ),
					'severity'         => 'High',
					'affected_system'  => 'Server GTM',
					'impact'           => __( 'Server-side container routing is enabled, but scripts cannot be retrieved.', 'trackcommerce-pro' ),
					'technical_reason' => __( 'First-party proxying is turned on, but the server container URL settings field is empty.', 'trackcommerce-pro' ),
					'recommended_fix'  => __( 'Provide your first-party Server GTM URL (e.g., https://gtm.example.com) in Server Settings.', 'trackcommerce-pro' ),
					'detected_time'    => $detected_time,
				);
			} elseif ( $ss_status === 'failed' ) {
				$issues[] = array(
					'id'               => 'server_gtm_conn_fail',
					'problem'          => __( 'Server GTM connection failure', 'trackcommerce-pro' ),
					'severity'         => 'High',
					'affected_system'  => 'Server GTM',
					'impact'           => __( 'Complete loss of server-side proxy signals; tracking payloads fail to reach GTM.', 'trackcommerce-pro' ),
					'technical_reason' => __( 'The latest endpoint health check returned an unreachable or failed status code.', 'trackcommerce-pro' ),
					'recommended_fix'  => __( 'Verify your Server GTM custom subdomain DNS record (A/AAAA) and check SSL certificate validation.', 'trackcommerce-pro' ),
					'detected_time'    => $detected_time,
				);
			}
		}

		// ==========================================
		// 2. GA4 Diagnostics
		// ==========================================
		if ( $settings->get( 'enable_ga4', '1' ) === '1' ) {
			$ga4_id = $settings->get( 'ga4_measurement_id' );
			if ( empty( $ga4_id ) ) {
				$issues[] = array(
					'id'               => 'ga4_missing_id',
					'problem'          => __( 'GA4 Measurement ID is missing', 'trackcommerce-pro' ),
					'severity'         => 'Critical',
					'affected_system'  => 'GA4',
					'impact'           => __( 'Google Analytics 4 event stream is completely disabled.', 'trackcommerce-pro' ),
					'technical_reason' => __( 'GA4 script rendering is enabled, but the measurement ID is empty.', 'trackcommerce-pro' ),
					'recommended_fix'  => __( 'Enter your GA4 Measurement ID (e.g., G-XXXXXXXXXX) in settings.', 'trackcommerce-pro' ),
					'detected_time'    => $detected_time,
				);
			}
		}

		// Check for purchase events missing transaction_id
		$missing_trans_id = false;
		foreach ( $logs as $log ) {
			if ( strtolower( $log['event'] ) === 'purchase' || strtolower( $log['event'] ) === 'purchase_completed' ) {
				if ( empty( $log['event_id'] ) ) {
					$missing_trans_id = true;
					break;
				}
				if ( isset( $log['details'] ) && strpos( strtolower( $log['details'] ), 'transaction_id' ) === false ) {
					$missing_trans_id = true;
					break;
				}
			}
		}
		if ( $missing_trans_id ) {
			$issues[] = array(
				'id'               => 'ga4_missing_transaction_id',
				'problem'          => __( 'Purchase event missing transaction_id', 'trackcommerce-pro' ),
				'severity'         => 'High',
				'affected_system'  => 'GA4',
				'impact'           => __( 'Google Analytics 4 fails to de-duplicate conversions, resulting in double-reporting sales.', 'trackcommerce-pro' ),
				'technical_reason' => __( 'A purchase trigger was fired in the storefront dataLayer without an order identifier parameter.', 'trackcommerce-pro' ),
				'recommended_fix'  => __( 'Ensure your thank-you page dataLayer helper hooks are active and that order variables are fully populated in WooCommerce.', 'trackcommerce-pro' ),
				'detected_time'    => $detected_time,
			);
		}

		// ==========================================
		// 3. Meta Pixel Diagnostics
		// ==========================================
		if ( $settings->get( 'enable_pixel', '1' ) === '1' ) {
			$pixel_id = $settings->get( 'meta_pixel_id' );
			if ( empty( $pixel_id ) ) {
				$issues[] = array(
					'id'               => 'meta_pixel_missing_id',
					'problem'          => __( 'Meta Pixel ID is missing', 'trackcommerce-pro' ),
					'severity'         => 'Critical',
					'affected_system'  => 'Meta Pixel',
					'impact'           => __( 'Meta (Facebook) browser tracking is completely offline.', 'trackcommerce-pro' ),
					'technical_reason' => __( 'The browser Meta Pixel script is enabled, but the ID option is unconfigured.', 'trackcommerce-pro' ),
					'recommended_fix'  => __( 'Provide your 15-to-16 digit Meta Pixel ID in tracking settings.', 'trackcommerce-pro' ),
					'detected_time'    => $detected_time,
				);
			}
		}

		// ==========================================
		// 4. Meta CAPI Diagnostics
		// ==========================================
		if ( $settings->get( 'enable_capi', '1' ) === '1' ) {
			$capi_token = $settings->get( 'meta_capi_token' );
			if ( empty( $capi_token ) ) {
				$issues[] = array(
					'id'               => 'meta_capi_missing_token',
					'problem'          => __( 'Meta CAPI Access Token is missing', 'trackcommerce-pro' ),
					'severity'         => 'Critical',
					'affected_system'  => 'Meta CAPI',
					'impact'           => __( 'Server-to-server tracking fails completely, reducing Facebook Ads attribution accuracy.', 'trackcommerce-pro' ),
					'technical_reason' => __( 'Meta Conversions API is active, but the System User access token is blank.', 'trackcommerce-pro' ),
					'recommended_fix'  => __( 'Generate an access token in your Meta Business Suite events manager and paste it here.', 'trackcommerce-pro' ),
					'detected_time'    => $detected_time,
				);
			}

			// Scan logs for CAPI errors
			$capi_fails = 0;
			foreach ( $logs as $log ) {
				if ( strpos( $log['source'], 'Meta Conversions API' ) !== false && $log['status'] === 'Failed' ) {
					$capi_fails++;
				}
			}
			if ( $capi_fails > 0 ) {
				$issues[] = array(
					'id'               => 'meta_capi_fails',
					'problem'          => __( 'Meta CAPI Server Response Failures', 'trackcommerce-pro' ),
					'severity'         => 'High',
					'affected_system'  => 'Meta CAPI',
					'impact'           => __( 'Server side conversion events are rejected by Meta Graph API, resulting in lost attribution.', 'trackcommerce-pro' ),
					'technical_reason' => sprintf( __( 'Detected %d failed Conversions API transmission log entries.', 'trackcommerce-pro' ), $capi_fails ),
					'recommended_fix'  => __( 'Verify your API key rights, confirm the Pixel ID is active, and test the endpoints.', 'trackcommerce-pro' ),
					'detected_time'    => $detected_time,
				);
			}
		}

		// ==========================================
		// 5. DataLayer Diagnostics
		// ==========================================
		$dl_malformed = false;
		foreach ( $logs as $log ) {
			if ( isset( $log['details'] ) && ( strpos( strtolower( $log['details'] ), 'missing' ) !== false || strpos( strtolower( $log['details'] ), 'invalid' ) !== false ) && strpos( strtolower( $log['source'] ), 'datalayer' ) !== false ) {
				$dl_malformed = true;
				break;
			}
		}
		if ( $dl_malformed ) {
			$issues[] = array(
				'id'               => 'datalayer_malformed_payload',
				'problem'          => __( 'Malformed window.dataLayer ecommerce payload', 'trackcommerce-pro' ),
				'severity'         => 'High',
				'affected_system'  => 'DataLayer',
				'impact'           => __( 'GTM triggers may fail to pass key purchase metadata to downstream tags.', 'trackcommerce-pro' ),
				'technical_reason' => __( 'Validation detected incomplete parameters or non-standard types inside the ecommerce.items payload array.', 'trackcommerce-pro' ),
				'recommended_fix'  => __( 'Verify that products have a defined SKU, price, name, and currency, adhering strictly to Google GA4 specification.', 'trackcommerce-pro' ),
				'detected_time'    => $detected_time,
			);
		}

		// ==========================================
		// 6. Consent Mode Diagnostics
		// ==========================================
		if ( $settings->get( 'enable_consent_mode', '0' ) !== '1' ) {
			$issues[] = array(
				'id'               => 'consent_mode_disabled',
				'problem'          => __( 'Google Consent Mode v2 is not active', 'trackcommerce-pro' ),
				'severity'         => 'Medium',
				'affected_system'  => 'Consent Mode',
				'impact'           => __( 'Non-compliance with EEA regulations can cause Google/Meta ad campaign tracking to be restricted.', 'trackcommerce-pro' ),
				'technical_reason' => __( 'Consent Mode v2 default cookie states are disabled in settings.', 'trackcommerce-pro' ),
				'recommended_fix'  => __( 'Enable Consent Mode v2 under settings and integrate a compatible consent cookie banner.', 'trackcommerce-pro' ),
				'detected_time'    => $detected_time,
			);
		}

		// ==========================================
		// 7. WooCommerce Journey Diagnostics
		// ==========================================
		$all_events = array();
		foreach ( $live_events as $ev ) {
			$all_events[] = strtolower( $ev['name'] );
		}
		foreach ( $logs as $log ) {
			$all_events[] = strtolower( $log['event'] );
		}
		$all_events = array_unique( $all_events );

		$has_view_item   = in_array( 'view_item', $all_events, true );
		$has_add_to_cart = in_array( 'add_to_cart', $all_events, true );
		$has_checkout    = in_array( 'begin_checkout', $all_events, true ) || in_array( 'checkout', $all_events, true );
		$has_purchase    = in_array( 'purchase', $all_events, true ) || in_array( 'purchase_completed', $all_events, true );

		$missing_funnel_steps = array();
		if ( ! $has_view_item ) {
			$missing_funnel_steps[] = 'view_item';
		}
		if ( ! $has_add_to_cart ) {
			$missing_funnel_steps[] = 'add_to_cart';
		}
		if ( ! $has_checkout ) {
			$missing_funnel_steps[] = 'begin_checkout';
		}

		if ( ! empty( $missing_funnel_steps ) && $has_purchase ) {
			$issues[] = array(
				'id'               => 'wc_missing_funnel_steps',
				'problem'          => __( 'Incomplete WooCommerce customer journey tracking', 'trackcommerce-pro' ),
				'severity'         => 'Medium',
				'affected_system'  => 'WooCommerce Tracking',
				'impact'           => __( 'Loss of funnel drop-off analytics on products, carts, and checkout pages.', 'trackcommerce-pro' ),
				'technical_reason' => sprintf( __( 'Standard events (%s) were not logged within the recent session window.', 'trackcommerce-pro' ), implode( ', ', $missing_funnel_steps ) ),
				'recommended_fix'  => __( 'Ensure WooCommerce helper scripts are not defer-loaded by optimization plugins, allowing immediate action listeners load.', 'trackcommerce-pro' ),
				'detected_time'    => $detected_time,
			);
		}

		// ==========================================
		// 8. Attribution Diagnostics
		// ==========================================
		$has_click_ids = false;
		foreach ( $logs as $log ) {
			if ( isset( $log['details'] ) && ( strpos( strtolower( $log['details'] ), 'gclid' ) !== false || strpos( strtolower( $log['details'] ), 'fbclid' ) !== false ) ) {
				$has_click_ids = true;
				break;
			}
		}
		if ( ! $has_click_ids ) {
			$issues[] = array(
				'id'               => 'attribution_missing_click_ids',
				'problem'          => __( 'No active Ad Click Identifiers logged recently', 'trackcommerce-pro' ),
				'severity'         => 'Low',
				'affected_system'  => 'Attribution',
				'impact'           => __( 'Campaign optimization algorithm is running with partial search-to-sale data.', 'trackcommerce-pro' ),
				'technical_reason' => __( 'First and last touch attribution query scanner registered zero incoming gclid/fbclid tags.', 'trackcommerce-pro' ),
				'recommended_fix'  => __( 'Verify that auto-tagging is enabled inside your active Google Ads and Meta Ads Manager accounts.', 'trackcommerce-pro' ),
				'detected_time'    => $detected_time,
			);
		}

		// ==========================================
		// 9. Pixel Quality Diagnostics
		// ==========================================
		if ( isset( $loader->pixel_quality_inspector ) ) {
			$avg_score = $loader->pixel_quality_inspector->get_average_quality_score();
			if ( $avg_score < 85 ) {
				$issues[] = array(
					'id'               => 'pixel_quality_low_score',
					'problem'          => __( 'Sub-optimal parameter quality score', 'trackcommerce-pro' ),
					'severity'         => 'Medium',
					'affected_system'  => 'Pixel Quality',
					'impact'           => __( 'Poor matchmaking rate on Meta/Google platforms, leading to inflated CPA.', 'trackcommerce-pro' ),
					'technical_reason' => sprintf( __( 'The historical pixel quality inspector scoring is currently at %d%% (recommended minimum is 85%%).', 'trackcommerce-pro' ), $avg_score ),
					'recommended_fix'  => __( 'Ensure advanced billing parameters (phone, zip code, full name) are gathered at checkout and SHA-256 hashed.', 'trackcommerce-pro' ),
					'detected_time'    => $detected_time,
				);
			}
		}

		// Calculate Diagnostics score out of 100 based on issues found
		$diag_score = 100;
		$crit_count = 0;
		$warn_count = 0;
		$opt_count = 0;

		foreach ( $issues as $issue ) {
			if ( $issue['severity'] === 'Critical' ) {
				$diag_score -= 15;
				$crit_count++;
			} elseif ( $issue['severity'] === 'High' ) {
				$diag_score -= 10;
				$warn_count++;
			} elseif ( $issue['severity'] === 'Medium' ) {
				$diag_score -= 5;
				$warn_count++;
			} elseif ( $issue['severity'] === 'Low' ) {
				$diag_score -= 2;
				$opt_count++;
			}
		}

		$diag_score = max( 30, $diag_score );

		$report = array(
			'score'   => $diag_score,
			'counts'  => array(
				'critical'     => $crit_count,
				'warning'      => $warn_count,
				'optimization' => $opt_count,
			),
			'issues'  => $issues,
			'last_scan' => $detected_time,
		);

		update_option( $this->option_name, $report );
		return $report;
	}

	/**
	 * Get stored diagnostic report, or run a new scan if not present.
	 *
	 * @param bool $force_refresh
	 * @return array
	 */
	public function get_report( $force_refresh = false ) {
		$report = get_option( $this->option_name );
		if ( empty( $report ) || ! is_array( $report ) || $force_refresh ) {
			$report = $this->run_diagnostics();
		}
		return $report;
	}

	/**
	 * Reset/Clear diagnostics history/cache.
	 */
	public function clear_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		delete_option( $this->option_name );
		return $this->run_diagnostics();
	}
}
