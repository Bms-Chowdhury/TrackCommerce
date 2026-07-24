<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Advanced Tracking Health Audit Class
 * Calculates conversion audit score out of 100 and alerts on missing signals.
 */
class Health_Audit {

	/**
	 * Runs a comprehensive evaluation of active integrations.
	 *
	 * @return array Audit evaluation parameters and issues checklist.
	 */
	public function run_audit() {
		$loader = Plugin_Loader::get_instance();
		$settings = $loader->settings;
		$score = 100;
		$issues = array();

		// GTM Audit
		if ( $settings->get( 'enable_gtm' ) === '1' ) {
			$gtm_id = $settings->get( 'gtm_container_id' );
			if ( empty( $gtm_id ) ) {
				$score -= 15;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'GTM',
					'message'  => 'Google Tag Manager container ID is not configured.',
					'recommendation' => 'Enter your GTM Container ID (e.g., GTM-XXXXXXX) in Settings.'
				);
			} elseif ( ! preg_match( '/^GTM-[A-Z0-9]+$/i', $gtm_id ) ) {
				$score -= 5;
				$issues[] = array(
					'severity' => 'warning',
					'module'   => 'GTM',
					'message'  => 'GTM ID format looks invalid.',
					'recommendation' => 'Double check your GTM Container ID format.'
				);
			}
		} else {
			$score -= 10;
			$issues[] = array(
				'severity' => 'warning',
				'module'   => 'GTM',
				'message'  => 'Google Tag Manager is disabled.',
				'recommendation' => 'Enable Google Tag Manager to activate frontend container injection.'
			);
		}

		// Server-Side GTM Audit
		if ( $settings->get( 'enable_server_gtm' ) === '1' ) {
			$ss_url = $settings->get( 'server_gtm_url' );
			$ss_status = $settings->get( 'server_gtm_status', 'unknown' );
			if ( empty( $ss_url ) ) {
				$score -= 15;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'Server GTM',
					'message'  => 'Server GTM Container URL is configured as active but empty.',
					'recommendation' => 'Provide your first-party Server GTM URL (e.g. https://gtm.example.com) in settings.'
				);
			} elseif ( $ss_status === 'failed' ) {
				$score -= 10;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'Server GTM',
					'message'  => 'GTM Server connection test failed or returned unreachable.',
					'recommendation' => 'Run the Server GTM Connection Test in settings and verify your DNS and SSL setup.'
				);
			} elseif ( $ss_status === 'warning' ) {
				$score -= 5;
				$issues[] = array(
					'severity' => 'warning',
					'module'   => 'Server GTM',
					'message'  => 'GTM Server endpoint returned a routing warning (non-200 response).',
					'recommendation' => 'Review GTM Server configuration. Ensure the client maps incoming requests correctly.'
				);
			}
		} else {
			// Subdued warning for missing Server GTM to nudge enterprise setups
			$issues[] = array(
				'severity' => 'info',
				'module'   => 'Server GTM',
				'message'  => 'First-party GTM Server-Side tracking is disabled.',
				'recommendation' => 'Configure and enable Server GTM to bypass browser-side trackers blockages and improve analytics accuracy.'
			);
		}

		// GA4 Audit
		if ( $settings->get( 'enable_ga4' ) === '1' ) {
			$ga4_id = $settings->get( 'ga4_measurement_id' );
			if ( empty( $ga4_id ) ) {
				$score -= 15;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'GA4',
					'message'  => 'GA4 Measurement ID is missing.',
					'recommendation' => 'Enter your GA4 Measurement ID (e.g., G-XXXXXXXXXX) in Settings.'
				);
			}
		} else {
			$score -= 10;
			$issues[] = array(
				'severity' => 'warning',
				'module'   => 'GA4',
				'message'  => 'GA4 Tracking is disabled.',
				'recommendation' => 'Enable GA4 to track purchases and standard ecommerce user journeys.'
			);
		}

		// Meta Pixel Audit
		if ( $settings->get( 'enable_pixel' ) === '1' ) {
			if ( empty( $settings->get( 'meta_pixel_id' ) ) ) {
				$score -= 15;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'Meta Pixel',
					'message'  => 'Meta Pixel ID is missing.',
					'recommendation' => 'Set up your Meta Pixel ID to enable browser conversion tracking.'
				);
			}
		}

		// Meta CAPI Audit
		if ( $settings->get( 'enable_capi' ) === '1' ) {
			if ( empty( $settings->get( 'meta_capi_token' ) ) ) {
				$score -= 15;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'Meta CAPI',
					'message'  => 'Meta Conversions API (CAPI) Access Token is missing.',
					'recommendation' => 'Generate and enter a Graph Access Token to enable secure server-to-server tracking.'
				);
			}
			if ( empty( $settings->get( 'meta_pixel_id' ) ) ) {
				$score -= 10;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'Meta CAPI',
					'message'  => 'Meta Pixel ID is required for Conversions API routing.',
					'recommendation' => 'Enter a Meta Pixel ID to route Conversions API payloads.'
				);
			}
		}

		// Event Parameters Audit
		$logs = $loader->debugger->get_logs();
		$purchase_warnings = false;
		foreach ( $logs as $log ) {
			if ( $log['event'] === 'purchase' && $log['status'] === 'Success' ) {
				if ( strpos( strtolower( $log['details'] ), 'shipping' ) === false && strpos( strtolower( $log['details'] ), 'tax' ) === false ) {
					$purchase_warnings = true;
				}
			}
		}
		if ( $purchase_warnings ) {
			$score -= 8;
			$issues[] = array(
				'severity' => 'warning',
				'module'   => 'Events',
				'message'  => 'Purchase events missing secondary shipping/tax telemetry parameters.',
				'recommendation' => 'Verify that WooCommerce tax and shipping settings are loaded correctly so the dataLayer can capture them.'
			);
		}

		// Consent Mode v2 Audit
		if ( $settings->get( 'enable_consent_mode' ) !== '1' ) {
			$score -= 12;
			$issues[] = array(
				'severity' => 'warning',
				'module'   => 'Consent Mode',
				'message'  => 'Google Consent Mode v2 is not enabled.',
				'recommendation' => 'Enable Consent Mode v2 in settings to maintain advertising cookies compliance under EEA regulations.'
			);
		}

		// Refund Tracking Audit
		if ( $settings->get( 'enable_refund_tracking', '1' ) !== '1' ) {
			$score -= 10;
			$issues[] = array(
				'severity' => 'warning',
				'module'   => 'Refund Tracking',
				'message'  => 'Enterprise WooCommerce Refund Tracking is currently disabled.',
				'recommendation' => 'Enable Refund Tracking in Settings to capture full and partial refunds.'
			);
		} else {
			// Scan logs for refund dispatches
			$mp_refund_failed   = false;
			$capi_refund_failed = false;
			$payload_invalid    = false;

			foreach ( $logs as $log ) {
				if ( $log['event'] === 'refund_completed' ) {
					if ( $log['status'] === 'Failed' ) {
						if ( $log['source'] === 'GA4 Measurement Protocol' ) {
							$mp_refund_failed = true;
						} elseif ( $log['source'] === 'Meta Conversions API' ) {
							$capi_refund_failed = true;
						}
					}
					// Check for invalid payload or zero value
					if ( (float) $log['value'] <= 0 ) {
						$payload_invalid = true;
					}
				}
			}

			if ( $mp_refund_failed ) {
				$score -= 10;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'Refund Tracking',
					'message'  => 'GA4 Measurement Protocol refund dispatch failed.',
					'recommendation' => 'Verify your GA4 API secret, Measurement ID, and general API credentials.'
				);
			}

			if ( $capi_refund_failed ) {
				$score -= 10;
				$issues[] = array(
					'severity' => 'error',
					'module'   => 'Refund Tracking',
					'message'  => 'Meta Conversions API (CAPI) refund dispatch failed.',
					'recommendation' => 'Check your Meta Conversions Access Token and Pixel ID in settings.'
				);
			}

			if ( $payload_invalid ) {
				$score -= 5;
				$issues[] = array(
					'severity' => 'warning',
					'module'   => 'Refund Tracking',
					'message'  => 'Refund event payload detected with zero or invalid refunded value.',
					'recommendation' => 'Ensure the refunded value is specified when creating a refund in WooCommerce.'
				);
			}
		}

		// Pixel Quality Inspector Audit Integration
		if ( isset( $loader->pixel_quality_inspector ) ) {
			$avg_pixel_score = $loader->pixel_quality_inspector->get_average_quality_score();
			if ( $avg_pixel_score < 90 ) {
				$score_deduction = (int) round( ( 100 - $avg_pixel_score ) * 0.15 ); // Deduct up to 15% of the overall score
				$score -= $score_deduction;

				$issues[] = array(
					'severity' => $avg_pixel_score < 75 ? 'error' : 'warning',
					'module'   => 'Pixel Quality',
					'message'  => sprintf( __( 'Average event payload quality is currently %d%%.', 'trackcommerce-pro' ), $avg_pixel_score ),
					'recommendation' => __( 'Review the Pixel Quality Inspector dashboard to identify missing, invalid, or unhashed conversion parameters.', 'trackcommerce-pro' )
				);
			}
		}

		// Auto Diagnostics Integration
		if ( isset( $loader->auto_diagnostics ) ) {
			$diag_report = $loader->auto_diagnostics->get_report();
			if ( ! empty( $diag_report['issues'] ) ) {
				foreach ( $diag_report['issues'] as $diag_issue ) {
					// Check if this issue is already captured in $issues
					$already_captured = false;
					foreach ( $issues as $existing ) {
						if ( $existing['module'] === $diag_issue['affected_system'] && ( strpos( $existing['message'], $diag_issue['problem'] ) !== false || strpos( $existing['message'], $diag_issue['impact'] ) !== false ) ) {
							$already_captured = true;
							break;
						}
					}

					if ( ! $already_captured ) {
						$deduction = 0;
						if ( $diag_issue['severity'] === 'Critical' ) {
							$deduction = 5;
						} elseif ( $diag_issue['severity'] === 'High' ) {
							$deduction = 3;
						} elseif ( $diag_issue['severity'] === 'Medium' ) {
							$deduction = 2;
						} elseif ( $diag_issue['severity'] === 'Low' ) {
							$deduction = 1;
						}

						// Specific deduction overrides matching specifications
						if ( $diag_issue['id'] === 'consent_mode_disabled' ) {
							$deduction = 2; // Missing Consent: -2
						} elseif ( $diag_issue['id'] === 'meta_capi_fails' ) {
							$deduction = 3; // CAPI Error: -3
						}

						$score -= $deduction;
						$issues[] = array(
							'severity'       => ( $diag_issue['severity'] === 'Critical' || $diag_issue['severity'] === 'High' ) ? 'error' : 'warning',
							'module'         => $diag_issue['affected_system'],
							'message'        => $diag_issue['problem'] . ': ' . $diag_issue['impact'],
							'recommendation' => $diag_issue['recommended_fix']
						);
					}
				}
			}
		}

		// Prevent score going below 0
		$score = max( 0, $score );

		return array(
			'score'  => $score,
			'issues' => $issues
		);
	}
}
