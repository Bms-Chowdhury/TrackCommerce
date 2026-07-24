<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI Tracking Assistant Class
 * Provides diagnostic reasoning for conversion bottlenecks or mismatch issues.
 */
class AI_Assistant {

	/**
	 * Analyzes settings and current logs to produce tailored insights.
	 *
	 * @return array Suggested solutions and diagnostic audits.
	 */
	public function diagnose_tracking_problems() {
		$loader = Plugin_Loader::get_instance();
		$settings = $loader->settings;
		$logs = $loader->debugger->get_logs();
		$diagnostics = array();

		// Check Meta Pixel and CAPI match quality
		if ( $settings->get( 'enable_capi' ) === '1' ) {
			$has_missing_matching_params = false;
			foreach ( $logs as $log ) {
				if ( $log['event'] === 'purchase' && $log['source'] === 'Meta Conversions API' ) {
					if ( strpos( strtolower( $log['details'] ), 'missing' ) !== false || strpos( strtolower( $log['details'] ), 'failed' ) !== false ) {
						$has_missing_matching_params = true;
					}
				}
			}

			if ( empty( $settings->get( 'meta_capi_token' ) ) ) {
				$diagnostics[] = array(
					'problem'  => 'Meta Conversions API channel is inactive.',
					'reason'   => 'Graph Access Token parameter is missing or unset.',
					'solution' => 'Generate an access token inside your Facebook Events Manager and paste it in tracking credentials to complete server calibration.'
				);
			} elseif ( $has_missing_matching_params ) {
				$diagnostics[] = array(
					'problem'  => 'Meta CAPI match quality index is lower than optimal.',
					'reason'   => 'Customer purchase parameters (such as phone number or first name) are missing during CAPI dispatches.',
					'solution' => 'Enable Advanced Matching in settings and ensure billing fields are required at WooCommerce checkout.'
				);
			}
		}

		// Consent Mode v2 warning
		if ( $settings->get( 'enable_consent_mode' ) !== '1' ) {
			$diagnostics[] = array(
				'problem'  => 'Consent Mode v2 compliance gap.',
				'reason'   => 'Ad Network cookies are injected unconditionally without capturing regional user consent signals.',
				'solution' => 'Turn on Google Consent Mode v2 toggle in our settings page or integrate with cookie consent management plugins (such as Cookiebot or Complianz) to automatically map consent states.'
			);
		}

		// Deduplication alert
		$has_pixel = $settings->get( 'enable_pixel' ) === '1' && ! empty( $settings->get( 'meta_pixel_id' ) );
		$has_capi  = $settings->get( 'enable_capi' ) === '1' && ! empty( $settings->get( 'meta_capi_token' ) );
		if ( $has_pixel && ! $has_capi ) {
			$diagnostics[] = array(
				'problem'  => 'Conversion attribution gaps found (Browser-only tracking active).',
				'reason'   => 'iOS 14+ policies and modern browser ad-blockers prevent up to 30-40% of browser-side Meta Pixel events from being recorded.',
				'solution' => 'Activate the Conversions API server-to-server gateway channel. This fires browser & server events in parallel with deduplication keys, allowing Meta to bridge browser signal losses.'
			);
		}

		// Integrate Pixel Quality Inspector logs
		if ( isset( $loader->pixel_quality_inspector ) ) {
			$pq_logs = $loader->pixel_quality_inspector->get_recent_logs();
			$low_score_events = array();

			foreach ( $pq_logs as $log ) {
				if ( intval( $log['score'] ) < 85 ) {
					$low_score_events[] = $log['event_name'] . ' (' . $log['source'] . ')';
				}
			}

			if ( ! empty( $low_score_events ) ) {
				$diagnostics[] = array(
					'problem'  => sprintf( __( 'Sub-optimal parameter quality detected on events: %s.', 'trackcommerce-pro' ), implode( ', ', array_unique( array_slice( $low_score_events, 0, 3 ) ) ) ),
					'reason'   => __( 'E-commerce payloads are missing critical standard parameters, scoring lower than the recommended 85% threshold.', 'trackcommerce-pro' ),
					'solution' => __( 'Check the Pixel Quality Inspector dashboard below. Verify that WooCommerce products contain valid prices and SKU identifiers, and that advanced user data fields are complete and SHA-256 hashed.', 'trackcommerce-pro' )
				);
			}
		}

		// Integrate Auto Diagnostics Engine insights
		if ( isset( $loader->auto_diagnostics ) ) {
			$diag_report = $loader->auto_diagnostics->get_report();
			if ( ! empty( $diag_report['issues'] ) ) {
				foreach ( $diag_report['issues'] as $diag_issue ) {
					// Check if this problem is already captured
					$already_captured = false;
					foreach ( $diagnostics as $existing ) {
						if ( strpos( strtolower( $existing['problem'] ), strtolower( $diag_issue['problem'] ) ) !== false || strpos( strtolower( $existing['problem'] ), strtolower( $diag_issue['affected_system'] ) ) !== false ) {
							if ( $diag_issue['affected_system'] === 'GTM' && strpos( strtolower( $existing['problem'] ), 'gtm' ) !== false ) {
								$already_captured = true;
							}
							if ( $diag_issue['affected_system'] === 'Consent Mode' && strpos( strtolower( $existing['problem'] ), 'consent' ) !== false ) {
								$already_captured = true;
							}
						}
					}

					if ( ! $already_captured ) {
						$diagnostics[] = array(
							'problem'  => $diag_issue['problem'],
							'reason'   => $diag_issue['impact'] . ' ' . $diag_issue['technical_reason'],
							'solution' => $diag_issue['recommended_fix']
						);
					}
				}
			}
		}

		if ( empty( $diagnostics ) ) {
			$diagnostics[] = array(
				'problem'  => 'None detected! Tracking is fully tuned.',
				'reason'   => 'All active containers are sending clean payloads with complete parameters.',
				'solution' => 'Excellent. Monitor the real-time event trace feed for future transaction audits.'
			);
		}

		return $diagnostics;
	}
}
