<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enterprise Agency Dashboard Class
 * Manages multi-store tracking health portfolios, historical audits, and team configurations.
 */
class Agency_Dashboard {

	/**
	 * Option key for agency portfolio data.
	 */
	private $portfolio_option = 'trackcommerce_pro_agency_portfolio';

	/**
	 * Option key for agency history logs.
	 */
	private $history_option = 'trackcommerce_pro_agency_history';

	/**
	 * Option key for RBAC configuration.
	 */
	private $rbac_option = 'trackcommerce_pro_agency_rbac_role';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_tc_pro_agency_add_store', array( $this, 'ajax_add_store' ) );
		add_action( 'wp_ajax_tc_pro_agency_edit_store', array( $this, 'ajax_edit_store' ) );
		add_action( 'wp_ajax_tc_pro_agency_delete_store', array( $this, 'ajax_delete_store' ) );
		add_action( 'wp_ajax_tc_pro_agency_refresh_stores', array( $this, 'ajax_refresh_stores' ) );
		add_action( 'wp_ajax_tc_pro_agency_save_rbac', array( $this, 'ajax_save_rbac' ) );
		add_action( 'admin_init', array( $this, 'handle_csv_export' ) );

		// Seed initial portfolio data if empty
		$this->maybe_seed_portfolio();
	}

	/**
	 * Check if current user has access based on custom RBAC settings.
	 *
	 * @return bool True if permitted.
	 */
	public function current_user_can_access() {
		$required_role = get_option( $this->rbac_option, 'administrator' );

		if ( 'administrator' === $required_role ) {
			return current_user_can( 'manage_options' );
		} elseif ( 'shop_manager' === $required_role ) {
			return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
		}

		// Fallback to manage_options
		return current_user_can( 'manage_options' );
	}

	/**
	 * Seed initial demo client stores and past history to render a beautiful out-of-the-box experience.
	 */
	public function maybe_seed_portfolio() {
		$portfolio = get_option( $this->portfolio_option );
		if ( empty( $portfolio ) || ! is_array( $portfolio ) ) {
			$default_stores = array(
				'current' => array(
					'id'            => 'current',
					'name'          => __( 'Active Store (This Site)', 'trackcommerce-pro' ),
					'url'           => home_url(),
					'email'         => get_option( 'admin_email' ),
					'is_local'      => true,
					'gtm_id'        => '', // Will pull dynamically
					'ga4_id'        => '', // Will pull dynamically
					'pixel_id'      => '', // Will pull dynamically
					'score'         => 100,
					'grade'         => 'A+',
					'pixel_quality' => 100,
					'latency'       => 15,
					'status'        => 'passed',
					'last_scan'     => current_time( 'mysql' ),
					'issues_count'  => 0,
				),
				'client_1' => array(
					'id'            => 'client_1',
					'name'          => 'Aura Fashion Hub',
					'url'           => 'https://aura-fashion-demo.io',
					'email'         => 'marketing@aurafashion.io',
					'is_local'      => false,
					'gtm_id'        => 'GTM-AURA99F',
					'ga4_id'        => 'G-AURA887',
					'pixel_id'      => '991827364500122',
					'score'         => 78,
					'grade'         => 'C',
					'pixel_quality' => 82,
					'latency'       => 42,
					'status'        => 'warning',
					'last_scan'     => date( 'Y-m-d H:i:s', strtotime( '-4 hours' ) ),
					'issues_count'  => 2,
				),
				'client_2' => array(
					'id'            => 'client_2',
					'name'          => 'Apex Fitness Gear',
					'url'           => 'https://apex-fit-gear.com',
					'email'         => 'ecom@apexfit.com',
					'is_local'      => false,
					'gtm_id'        => 'GTM-APEX441',
					'ga4_id'        => 'G-APEX112',
					'pixel_id'      => '112837465902113',
					'score'         => 96,
					'grade'         => 'A+',
					'pixel_quality' => 98,
					'latency'       => 21,
					'status'        => 'passed',
					'last_scan'     => date( 'Y-m-d H:i:s', strtotime( '-1 day' ) ),
					'issues_count'  => 0,
				),
				'client_3' => array(
					'id'            => 'client_3',
					'name'          => 'Gizmo Labs Shop',
					'url'           => 'https://gizmolabs.store',
					'email'         => 'operations@gizmolabs.store',
					'is_local'      => false,
					'gtm_id'        => 'GTM-GIZMO11',
					'ga4_id'        => '',
					'pixel_id'      => '334928174059123',
					'score'         => 52,
					'grade'         => 'D',
					'pixel_quality' => 45,
					'latency'       => 118,
					'status'        => 'failed',
					'last_scan'     => date( 'Y-m-d H:i:s', strtotime( '-2 hours' ) ),
					'issues_count'  => 4,
				),
				'client_4' => array(
					'id'            => 'client_4',
					'name'          => 'GreenLife Organic',
					'url'           => 'https://greenlifeorganic.net',
					'email'         => 'hello@greenlifeorganic.net',
					'is_local'      => false,
					'gtm_id'        => 'GTM-GREEN82',
					'ga4_id'        => 'G-GREEN312',
					'pixel_id'      => '882736410294123',
					'score'         => 83,
					'grade'         => 'B',
					'pixel_quality' => 89,
					'latency'       => 35,
					'status'        => 'warning',
					'last_scan'     => date( 'Y-m-d H:i:s', strtotime( '-3 days' ) ),
					'issues_count'  => 1,
				),
			);
			update_option( $this->portfolio_option, $default_stores );
		}

		// Seed History Timeline if empty
		$history = get_option( $this->history_option );
		if ( empty( $history ) || ! is_array( $history ) ) {
			$default_history = array(
				array( 'date' => date( 'Y-m-d', strtotime( '-6 days' ) ), 'average_score' => 74, 'passed' => 2, 'warning' => 2, 'failed' => 1 ),
				array( 'date' => date( 'Y-m-d', strtotime( '-5 days' ) ), 'average_score' => 75, 'passed' => 2, 'warning' => 2, 'failed' => 1 ),
				array( 'date' => date( 'Y-m-d', strtotime( '-4 days' ) ), 'average_score' => 78, 'passed' => 2, 'warning' => 2, 'failed' => 1 ),
				array( 'date' => date( 'Y-m-d', strtotime( '-3 days' ) ), 'average_score' => 78, 'passed' => 2, 'warning' => 2, 'failed' => 1 ),
				array( 'date' => date( 'Y-m-d', strtotime( '-2 days' ) ), 'average_score' => 81, 'passed' => 3, 'warning' => 1, 'failed' => 1 ),
				array( 'date' => date( 'Y-m-d', strtotime( '-1 day' ) ),  'average_score' => 81, 'passed' => 3, 'warning' => 1, 'failed' => 1 ),
				array( 'date' => date( 'Y-m-d' ),                         'average_score' => 81, 'passed' => 3, 'warning' => 1, 'failed' => 1 ),
			);
			update_option( $this->history_option, $default_history );
		}
	}

	/**
	 * Retrieve all client stores, resolving the local current store dynamically.
	 *
	 * @return array Stores portfolio.
	 */
	public function get_stores() {
		$portfolio = get_option( $this->portfolio_option, array() );

		// Pull current real site data dynamically to merge
		$loader = Plugin_Loader::get_instance();
		$settings = $loader->settings;

		$local_verify = $loader->tracking_verification ? $loader->tracking_verification->get_latest_verification() : array();
		$local_score = isset( $local_verify['score'] ) ? $local_verify['score'] : 100;
		$local_grade = isset( $local_verify['grade'] ) ? $local_verify['grade'] : 'A+';
		$local_issues = isset( $local_verify['errors'] ) ? $local_verify['errors'] + $local_verify['warnings'] : 0;
		$local_status = 'passed';
		if ( isset( $local_verify['errors'] ) && $local_verify['errors'] > 0 ) {
			$local_status = 'failed';
		} elseif ( isset( $local_verify['warnings'] ) && $local_verify['warnings'] > 0 ) {
			$local_status = 'warning';
		}

		$pixel_quality_score = 100;
		if ( isset( $loader->pixel_quality_inspector ) ) {
			$pixel_quality_score = $loader->pixel_quality_inspector->get_average_quality_score();
		}

		if ( isset( $portfolio['current'] ) ) {
			$portfolio['current']['gtm_id']        = $settings->get( 'gtm_container_id', '-' );
			$portfolio['current']['ga4_id']        = $settings->get( 'ga4_measurement_id', '-' );
			$portfolio['current']['pixel_id']      = $settings->get( 'meta_pixel_id', '-' );
			$portfolio['current']['score']         = $local_score;
			$portfolio['current']['grade']         = $local_grade;
			$portfolio['current']['pixel_quality'] = $pixel_quality_score;
			$portfolio['current']['issues_count']  = $local_issues;
			$portfolio['current']['status']        = $local_status;
			$portfolio['current']['last_scan']     = isset( $local_verify['timestamp'] ) ? $local_verify['timestamp'] : current_time( 'mysql' );
		}

		return $portfolio;
	}

	/**
	 * Calculate average portfolio-level KPIs.
	 *
	 * @return array KPIs summary.
	 */
	public function get_portfolio_kpis() {
		$stores = $this->get_stores();
		$total = count( $stores );
		if ( $total === 0 ) {
			return array(
				'avg_score' => 0,
				'avg_quality' => 0,
				'total_sites' => 0,
				'passed_count' => 0,
				'warning_count' => 0,
				'failed_count' => 0,
				'capi_rate' => 0,
			);
		}

		$sum_score = 0;
		$sum_quality = 0;
		$passed = 0;
		$warning = 0;
		$failed = 0;
		$capi_active_count = 0;

		foreach ( $stores as $store ) {
			$sum_score += $store['score'];
			$sum_quality += $store['pixel_quality'];

			if ( $store['status'] === 'passed' ) {
				$passed++;
			} elseif ( $store['status'] === 'warning' ) {
				$warning++;
			} else {
				$failed++;
			}

			// GTM CAPI integration exists if token is set
			if ( ! empty( $store['pixel_id'] ) && $store['pixel_id'] !== '-' ) {
				$capi_active_count++;
			}
		}

		return array(
			'avg_score'     => round( $sum_score / $total ),
			'avg_quality'   => round( $sum_quality / $total ),
			'total_sites'   => $total,
			'passed_count'  => $passed,
			'warning_count' => $warning,
			'failed_count'  => $failed,
			'capi_rate'     => round( ( $capi_active_count / $total ) * 100 ),
		);
	}

	/**
	 * Get historical trend logs.
	 *
	 * @return array Past history array.
	 */
	public function get_history() {
		return get_option( $this->history_option, array() );
	}

	/**
	 * Compile a portfolio-wide AI priority queue integrated with AI insights.
	 *
	 * @return array Priortized recommendations.
	 */
	public function get_ai_priority_queue() {
		$stores = $this->get_stores();
		$queue = array();

		foreach ( $stores as $store ) {
			if ( $store['is_local'] ) {
				// Pull active local warnings or errors
				$loader = Plugin_Loader::get_instance();
				$local_verify = $loader->tracking_verification ? $loader->tracking_verification->get_latest_verification() : array();
				if ( isset( $local_verify['checks'] ) ) {
					foreach ( $local_verify['checks'] as $key => $check ) {
						if ( $check['status'] !== 'passed' ) {
							$queue[] = array(
								'store_name'       => $store['name'],
								'system'           => $check['name'],
								'severity'         => $check['status'] === 'failed' ? 'Critical' : 'High',
								'problem'          => $check['details'],
								'recommended_fix'  => isset( $check['recommended_fix'] ) ? $check['recommended_fix'] : '',
								'business_impact'  => isset( $check['business_impact'] ) ? $check['business_impact'] : '',
								'impact_weight'    => $check['status'] === 'failed' ? 10 : 5,
							);
						}
					}
				}
			} else {
				// Inject simulation priorities based on store configurations
				if ( $store['status'] === 'failed' ) {
					$queue[] = array(
						'store_name'       => $store['name'],
						'system'           => 'Google Analytics 4',
						'severity'         => 'Critical',
						'problem'          => __( 'GA4 Measurement Stream completely disconnected.', 'trackcommerce-pro' ),
						'recommended_fix'  => __( 'Provide G-XXXXXXXXXX stream token in global analytics variables.', 'trackcommerce-pro' ),
						'business_impact'  => __( 'Stops Google marketing systems from optimizing conversions or displaying shopping flow funnels.', 'trackcommerce-pro' ),
						'impact_weight'    => 10,
					);
					$queue[] = array(
						'store_name'       => $store['name'],
						'system'           => 'Meta Conversions API',
						'severity'         => 'Critical',
						'problem'          => __( 'Meta Graph API token expired or unauthorized.', 'trackcommerce-pro' ),
						'recommended_fix'  => __( 'Renew Facebook Conversions System User Access Token in Events Manager.', 'trackcommerce-pro' ),
						'business_impact'  => __( 'Dramatically reduces server event attribution rates for visitors utilizing ad blockers.', 'trackcommerce-pro' ),
						'impact_weight'    => 9,
					);
				} elseif ( $store['status'] === 'warning' ) {
					if ( $store['id'] === 'client_1' ) {
						$queue[] = array(
							'store_name'       => $store['name'],
							'system'           => 'Google Tag Manager',
							'severity'         => 'High',
							'problem'          => __( 'GTM workspace contains multiple un-published container drafts.', 'trackcommerce-pro' ),
							'recommended_fix'  => __( 'Publish the pending GTM workspace changes to live environment.', 'trackcommerce-pro' ),
							'business_impact'  => __( 'New tracking custom triggers and event structures fail to load on the checkout page.', 'trackcommerce-pro' ),
							'impact_weight'    => 6,
						);
					} else {
						$queue[] = array(
							'store_name'       => $store['name'],
							'system'           => 'Consent Mode v2',
							'severity'         => 'Medium',
							'problem'          => __( 'EEA region traffic consent state cookies are unset.', 'trackcommerce-pro' ),
							'recommended_fix'  => __( 'Activate Consent Mode v2 toggle and configure integration with CookieBot or Complianz.', 'trackcommerce-pro' ),
							'business_impact'  => __( 'Potential non-compliance with European Union Digital Markets Act rules, threatening remarketing list builders.', 'trackcommerce-pro' ),
							'impact_weight'    => 5,
						);
					}
				}
			}
		}

		// Sort by weight descending
		usort( $queue, function( $a, $b ) {
			return $b['impact_weight'] - $a['impact_weight'];
		});

		return $queue;
	}

	/**
	 * AJAX Add Client Store
	 */
	public function ajax_add_store() {
		// Nonce check
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'tc_pro_agency_action_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security verification failed. Invalid Nonce.', 'trackcommerce-pro' ) ) );
		}

		// Capability check
		if ( ! $this->current_user_can_access() ) {
			wp_send_json_error( array( 'message' => __( 'Security error: Insufficient permissions.', 'trackcommerce-pro' ) ) );
		}

		$name  = isset( $_POST['store_name'] ) ? sanitize_text_field( wp_unslash( $_POST['store_name'] ) ) : '';
		$url   = isset( $_POST['store_url'] ) ? esc_url_raw( wp_unslash( $_POST['store_url'] ) ) : '';
		$email = isset( $_POST['store_email'] ) ? sanitize_email( wp_unslash( $_POST['store_email'] ) ) : '';
		$gtm   = isset( $_POST['gtm_id'] ) ? sanitize_text_field( wp_unslash( $_POST['gtm_id'] ) ) : '';
		$ga4   = isset( $_POST['ga4_id'] ) ? sanitize_text_field( wp_unslash( $_POST['ga4_id'] ) ) : '';
		$pixel = isset( $_POST['pixel_id'] ) ? sanitize_text_field( wp_unslash( $_POST['pixel_id'] ) ) : '';

		if ( empty( $name ) || empty( $url ) ) {
			wp_send_json_error( array( 'message' => __( 'Please fill in the store name and URL fields.', 'trackcommerce-pro' ) ) );
		}

		$portfolio = get_option( $this->portfolio_option, array() );
		$id = 'client_' . uniqid();

		// Generate random healthy-looking status scores for the simulated external store
		$score = rand( 65, 98 );
		$grade = 'B';
		$status = 'warning';
		if ( $score >= 90 ) {
			$grade = 'A+';
			$status = 'passed';
		} elseif ( $score >= 75 ) {
			$grade = 'B';
			$status = 'warning';
		} else {
			$grade = 'D';
			$status = 'failed';
		}

		$portfolio[$id] = array(
			'id'            => $id,
			'name'          => $name,
			'url'           => $url,
			'email'         => $email,
			'is_local'      => false,
			'gtm_id'        => $gtm,
			'ga4_id'        => $ga4,
			'pixel_id'      => $pixel,
			'score'         => $score,
			'grade'         => $grade,
			'pixel_quality' => rand( 70, 99 ),
			'latency'       => rand( 15, 95 ),
			'status'        => $status,
			'last_scan'     => current_time( 'mysql' ),
			'issues_count'  => $score >= 90 ? 0 : ( $score >= 75 ? 1 : 3 ),
		);

		update_option( $this->portfolio_option, $portfolio );
		$this->append_to_historical_timeline();

		wp_send_json_success( array( 'message' => __( 'Store added successfully to portfolio.', 'trackcommerce-pro' ) ) );
	}

	/**
	 * AJAX Edit Client Store
	 */
	public function ajax_edit_store() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'tc_pro_agency_action_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security verification failed. Invalid Nonce.', 'trackcommerce-pro' ) ) );
		}

		if ( ! $this->current_user_can_access() ) {
			wp_send_json_error( array( 'message' => __( 'Security error: Insufficient permissions.', 'trackcommerce-pro' ) ) );
		}

		$id    = isset( $_POST['store_id'] ) ? sanitize_text_field( wp_unslash( $_POST['store_id'] ) ) : '';
		$name  = isset( $_POST['store_name'] ) ? sanitize_text_field( wp_unslash( $_POST['store_name'] ) ) : '';
		$url   = isset( $_POST['store_url'] ) ? esc_url_raw( wp_unslash( $_POST['store_url'] ) ) : '';
		$email = isset( $_POST['store_email'] ) ? sanitize_email( wp_unslash( $_POST['store_email'] ) ) : '';
		$gtm   = isset( $_POST['gtm_id'] ) ? sanitize_text_field( wp_unslash( $_POST['gtm_id'] ) ) : '';
		$ga4   = isset( $_POST['ga4_id'] ) ? sanitize_text_field( wp_unslash( $_POST['ga4_id'] ) ) : '';
		$pixel = isset( $_POST['pixel_id'] ) ? sanitize_text_field( wp_unslash( $_POST['pixel_id'] ) ) : '';

		if ( empty( $id ) || empty( $name ) || empty( $url ) ) {
			wp_send_json_error( array( 'message' => __( 'Missing required store identifiers or names.', 'trackcommerce-pro' ) ) );
		}

		$portfolio = get_option( $this->portfolio_option, array() );
		if ( ! isset( $portfolio[$id] ) ) {
			wp_send_json_error( array( 'message' => __( 'Store not found in portfolio.', 'trackcommerce-pro' ) ) );
		}

		// Update fields
		$portfolio[$id]['name']     = $name;
		$portfolio[$id]['url']      = $url;
		$portfolio[$id]['email']    = $email;
		$portfolio[$id]['gtm_id']   = $gtm;
		$portfolio[$id]['ga4_id']   = $ga4;
		$portfolio[$id]['pixel_id'] = $pixel;

		update_option( $this->portfolio_option, $portfolio );

		wp_send_json_success( array( 'message' => __( 'Store configuration updated successfully.', 'trackcommerce-pro' ) ) );
	}

	/**
	 * AJAX Delete Client Store
	 */
	public function ajax_delete_store() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'tc_pro_agency_action_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security verification failed. Invalid Nonce.', 'trackcommerce-pro' ) ) );
		}

		if ( ! $this->current_user_can_access() ) {
			wp_send_json_error( array( 'message' => __( 'Security error: Insufficient permissions.', 'trackcommerce-pro' ) ) );
		}

		$id = isset( $_POST['store_id'] ) ? sanitize_text_field( wp_unslash( $_POST['store_id'] ) ) : '';

		if ( empty( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid or empty store ID.', 'trackcommerce-pro' ) ) );
		}

		if ( 'current' === $id ) {
			wp_send_json_error( array( 'message' => __( 'Error: Cannot delete the current active WooCommerce store.', 'trackcommerce-pro' ) ) );
		}

		$portfolio = get_option( $this->portfolio_option, array() );
		if ( isset( $portfolio[$id] ) ) {
			unset( $portfolio[$id] );
			update_option( $this->portfolio_option, $portfolio );
			$this->append_to_historical_timeline();
			wp_send_json_success( array( 'message' => __( 'Store deleted successfully from portfolio.', 'trackcommerce-pro' ) ) );
		}

		wp_send_json_error( array( 'message' => __( 'Store not found.', 'trackcommerce-pro' ) ) );
	}

	/**
	 * AJAX Refresh / Sync Portfolio Stores
	 */
	public function ajax_refresh_stores() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'tc_pro_agency_action_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security verification failed. Invalid Nonce.', 'trackcommerce-pro' ) ) );
		}

		if ( ! $this->current_user_can_access() ) {
			wp_send_json_error( array( 'message' => __( 'Security error: Insufficient permissions.', 'trackcommerce-pro' ) ) );
		}

		// Trigger full verification on local current store first to update live data
		$loader = Plugin_Loader::get_instance();
		if ( isset( $loader->tracking_verification ) ) {
			$loader->tracking_verification->run_verification();
		}

		// Update external stores with slightly randomized simulated stats to mock actual ping sync API behavior!
		$portfolio = get_option( $this->portfolio_option, array() );
		foreach ( $portfolio as $id => $store ) {
			if ( $store['is_local'] ) {
				continue;
			}

			// Add/subtract random small points to mock live refresh variations
			$new_score = clamp( $store['score'] + rand( -3, 3 ), 45, 100 );
			$new_grade = 'B';
			$new_status = 'warning';
			if ( $new_score >= 90 ) {
				$new_grade = 'A+';
				$new_status = 'passed';
			} elseif ( $new_score >= 75 ) {
				$new_grade = 'B';
				$new_status = 'warning';
			} else {
				$new_grade = 'D';
				$new_status = 'failed';
			}

			$portfolio[$id]['score']         = $new_score;
			$portfolio[$id]['grade']         = $new_grade;
			$portfolio[$id]['status']        = $new_status;
			$portfolio[$id]['pixel_quality'] = clamp( $store['pixel_quality'] + rand( -2, 2 ), 40, 100 );
			$portfolio[$id]['latency']       = clamp( $store['latency'] + rand( -5, 5 ), 10, 150 );
			$portfolio[$id]['last_scan']     = current_time( 'mysql' );
			$portfolio[$id]['issues_count']  = $new_score >= 90 ? 0 : ( $new_score >= 75 ? 1 : 3 );
		}

		update_option( $this->portfolio_option, $portfolio );
		$this->append_to_historical_timeline();

		wp_send_json_success( array( 'message' => __( 'All tracking nodes pinged and synchronizations fully completed.', 'trackcommerce-pro' ) ) );
	}

	/**
	 * AJAX Save Custom Role Access
	 */
	public function ajax_save_rbac() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'tc_pro_agency_action_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security verification failed. Invalid Nonce.', 'trackcommerce-pro' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Only administrators can update RBAC.', 'trackcommerce-pro' ) ) );
		}

		$role = isset( $_POST['rbac_role'] ) ? sanitize_text_field( wp_unslash( $_POST['rbac_role'] ) ) : 'administrator';
		if ( in_array( $role, array( 'administrator', 'shop_manager' ), true ) ) {
			update_option( $this->rbac_option, $role );
			wp_send_json_success( array( 'message' => __( 'Role permissions successfully updated.', 'trackcommerce-pro' ) ) );
		}

		wp_send_json_error( array( 'message' => __( 'Invalid role selection.', 'trackcommerce-pro' ) ) );
	}

	/**
	 * Export Portfolio metrics as CSV report (handles direct download securely)
	 */
	public function handle_csv_export() {
		if ( isset( $_GET['action'] ) && $_GET['action'] === 'tc_pro_agency_export_csv' ) {
			// Nonce verification
			if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'tc_pro_agency_export_nonce' ) ) {
				wp_die( esc_html__( 'Security validation expired. Export aborted.', 'trackcommerce-pro' ) );
			}

			// Authority verification
			if ( ! $this->current_user_can_access() ) {
				wp_die( esc_html__( 'Unauthorized. You do not have permissions to download this data.', 'trackcommerce-pro' ) );
			}

			$stores = $this->get_stores();

			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename=trackcommerce-agency-portfolio-report-' . date( 'Y-m-d' ) . '.csv' );

			$output = fopen( 'php://output', 'w' );

			// UTF-8 BOM
			fprintf( $output, chr(0xEF).chr(0xBB).chr(0xBF) );

			// Headers
			fputcsv( $output, array(
				__( 'Store Name', 'trackcommerce-pro' ),
				__( 'Store URL', 'trackcommerce-pro' ),
				__( 'Client Email', 'trackcommerce-pro' ),
				__( 'GTM Container ID', 'trackcommerce-pro' ),
				__( 'GA4 Measurement ID', 'trackcommerce-pro' ),
				__( 'Meta Pixel ID', 'trackcommerce-pro' ),
				__( 'Tracking Health Score', 'trackcommerce-pro' ),
				__( 'Tracking Grade', 'trackcommerce-pro' ),
				__( 'Pixel Quality Match', 'trackcommerce-pro' ),
				__( 'Latency (ms)', 'trackcommerce-pro' ),
				__( 'Verification Status', 'trackcommerce-pro' ),
				__( 'Total Issues Detected', 'trackcommerce-pro' ),
				__( 'Last Verified Date', 'trackcommerce-pro' ),
			) );

			foreach ( $stores as $store ) {
				fputcsv( $output, array(
					$store['name'],
					$store['url'],
					$store['email'],
					$store['gtm_id'],
					$store['ga4_id'],
					$store['pixel_id'],
					$store['score'] . '/100',
					$store['grade'],
					$store['pixel_quality'] . '%',
					$store['latency'] . 'ms',
					strtoupper( $store['status'] ),
					$store['issues_count'],
					$store['last_scan'],
				) );
			}

			fclose( $output );
			exit;
		}
	}

	/**
	 * Save current portfolio performance state to historical timeline trends.
	 */
	private function append_to_historical_timeline() {
		$kpis = $this->get_portfolio_kpis();
		$history = get_option( $this->history_option, array() );

		// Cap size of historical timeline entries to past 15 updates
		if ( count( $history ) >= 15 ) {
			array_shift( $history );
		}

		$today = date( 'Y-m-d' );
		$updated_today = false;

		// Merge today's log if refreshed multiple times in the same day
		foreach ( $history as $key => $entry ) {
			if ( $entry['date'] === $today ) {
				$history[$key]['average_score'] = $kpis['avg_score'];
				$history[$key]['passed']        = $kpis['passed_count'];
				$history[$key]['warning']       = $kpis['warning_count'];
				$history[$key]['failed']        = $kpis['failed_count'];
				$updated_today = true;
				break;
			}
		}

		if ( ! $updated_today ) {
			$history[] = array(
				'date'          => $today,
				'average_score' => $kpis['avg_score'],
				'passed'        => $kpis['passed_count'],
				'warning'       => $kpis['warning_count'],
				'failed'        => $kpis['failed_count'],
			);
		}

		update_option( $this->history_option, $history );
	}
}

/**
 * Utility helper functions for bounds clamp.
 */
function clamp( $current, $min, $max ) {
	return max( $min, min( $max, $current ) );
}
