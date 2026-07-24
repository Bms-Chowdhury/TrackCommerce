<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google Tag Manager Server-Side Tracking Manager
 */
class GTM_Server_Side {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Register Admin AJAX action for Connection Test
		add_action( 'wp_ajax_tc_pro_test_server_gtm', array( $this, 'ajax_test_server_gtm' ) );
	}

	/**
	 * Securely test and validate the GTM Server-Side endpoint.
	 *
	 * @param string $url Server GTM Container URL.
	 * @return array Validation report with status, latency, response code, and messages.
	 */
	public function validate_server_endpoint( $url ) {
		if ( empty( $url ) ) {
			return array(
				'status'   => 'failed',
				'message'  => __( 'Endpoint URL is empty.', 'trackcommerce-pro' ),
				'code'     => 0,
				'latency'  => 0,
				'dns'      => false,
				'ssl'      => false,
			);
		}

		// Ensure proper format and HTTPS
		$parsed_url = wp_parse_url( $url );
		if ( empty( $parsed_url['scheme'] ) || strtolower( $parsed_url['scheme'] ) !== 'https' ) {
			return array(
				'status'   => 'failed',
				'message'  => __( 'HTTPS protocol is strictly required for enterprise GTM Server endpoints.', 'trackcommerce-pro' ),
				'code'     => 0,
				'latency'  => 0,
				'dns'      => false,
				'ssl'      => false,
			);
		}

		$host = isset( $parsed_url['host'] ) ? $parsed_url['host'] : '';
		if ( empty( $host ) ) {
			return array(
				'status'   => 'failed',
				'message'  => __( 'Invalid host format.', 'trackcommerce-pro' ),
				'code'     => 0,
				'latency'  => 0,
				'dns'      => false,
				'ssl'      => false,
			);
		}

		// Check DNS Resolve (Simulated resolve check or basic check via PHP dns_get_record/gethostbyname)
		$dns_resolved = false;
		if ( function_exists( 'gethostbyname' ) ) {
			$ip = gethostbyname( $host );
			if ( $ip !== $host && ! empty( $ip ) ) {
				$dns_resolved = true;
			}
		} else {
			$dns_resolved = true; // Fallback if gethostbyname is disabled
		}

		if ( ! $dns_resolved ) {
			return array(
				'status'   => 'failed',
				'message'  => sprintf( __( 'DNS Resolve failed for host: %s', 'trackcommerce-pro' ), $host ),
				'code'     => 0,
				'latency'  => 0,
				'dns'      => false,
				'ssl'      => true,
			);
		}

		// Send request to Server GTM healthy-check endpoint (/healthy)
		$test_url = rtrim( $url, '/' ) . '/healthy';
		
		$start_time = microtime( true );
		$response   = wp_remote_get( $test_url, array(
			'timeout'   => 10,
			'sslverify' => true,
			'headers'   => array(
				'User-Agent' => 'TrackCommerce Pro GTM-SS Validator/1.1'
			)
		) );
		$end_time   = microtime( true );
		$latency    = round( ( $end_time - $start_time ) * 1000, 2 ); // Latency in ms

		if ( is_wp_error( $response ) ) {
			// If /healthy is blocked or invalid, test raw container URL
			$alt_start_time = microtime( true );
			$alt_response = wp_remote_get( rtrim( $url, '/' ), array(
				'timeout'   => 10,
				'sslverify' => true,
				'headers'   => array(
					'User-Agent' => 'TrackCommerce Pro GTM-SS Validator/1.1'
				)
			) );
			$alt_end_time = microtime( true );
			$alt_latency = round( ( $alt_end_time - $alt_start_time ) * 1000, 2 );

			if ( is_wp_error( $alt_response ) ) {
				return array(
					'status'   => 'failed',
					'message'  => sprintf( __( 'Connection failed: %s', 'trackcommerce-pro' ), $alt_response->get_error_message() ),
					'code'     => 0,
					'latency'  => $alt_latency,
					'dns'      => true,
					'ssl'      => false,
				);
			}

			$response = $alt_response;
			$latency  = $alt_latency;
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );

		// A valid Server GTM container usually returns a 200 "ok" for /healthy
		// Or 200/302/400 with certain GTM headers on the root endpoint.
		// If response is 200, we consider it connected.
		// If response is between 200 and 404, we consider it warning or connected depending on headers.
		if ( $response_code === 200 ) {
			// Server GTM /healthy returns "ok" as body
			$is_ok = ( trim( strtolower( $response_body ) ) === 'ok' );
			return array(
				'status'   => 'connected',
				'message'  => $is_ok ? __( 'Connected. Server GTM endpoint is fully operational and healthy.', 'trackcommerce-pro' ) : __( 'Connected. Endpoint returned HTTP 200.', 'trackcommerce-pro' ),
				'code'     => $response_code,
				'latency'  => $latency,
				'dns'      => true,
				'ssl'      => true,
			);
		} elseif ( $response_code >= 300 && $response_code < 400 ) {
			return array(
				'status'   => 'warning',
				'message'  => sprintf( __( 'Endpoint returned redirection status %d. Double check the URL routing.', 'trackcommerce-pro' ), $response_code ),
				'code'     => $response_code,
				'latency'  => $latency,
				'dns'      => true,
				'ssl'      => true,
			);
		} elseif ( $response_code === 400 || $response_code === 404 ) {
			// Often Server GTM will return 400 or 404 on custom requests if not fully mapped, but still reachable.
			return array(
				'status'   => 'warning',
				'message'  => sprintf( __( 'Endpoint is reachable but returned status %d. Ensure container configuration matches.', 'trackcommerce-pro' ), $response_code ),
				'code'     => $response_code,
				'latency'  => $latency,
				'dns'      => true,
				'ssl'      => true,
			);
		} else {
			return array(
				'status'   => 'failed',
				'message'  => sprintf( __( 'Connection failed. Endpoint returned unexpected response code: %d.', 'trackcommerce-pro' ), $response_code ),
				'code'     => $response_code,
				'latency'  => $latency,
				'dns'      => true,
				'ssl'      => true,
			);
		}
	}

	/**
	 * AJAX endpoint to manually trigger a Connection Test for GTM Server.
	 */
	public function ajax_test_server_gtm() {
		// 1. Nonce and capability validation
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'tc_pro_admin_action' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Invalid nonce.', 'trackcommerce-pro' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trackcommerce-pro' ) ) );
		}

		// 2. Fetch parameters
		$url = isset( $_POST['server_gtm_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['server_gtm_url'] ) ) ) : '';

		if ( empty( $url ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid GTM Server Container URL first.', 'trackcommerce-pro' ) ) );
		}

		// 3. Execute validation
		$report = $this->validate_server_endpoint( $url );

		// 4. Cache validation results
		$loader = Plugin_Loader::get_instance();
		$settings = $loader->settings->get_all();
		$settings['server_gtm_status'] = $report['status'];
		$settings['server_gtm_url']    = $url;
		$loader->settings->update_settings( $settings );

		// 5. Log transaction into Debugger
		$log_entry = array(
			'event'    => 'gtm_ss_test',
			'event_id' => 'test_' . wp_generate_password( 6, false ),
			'source'   => 'GTM Server Side',
			'product'  => esc_html( rtrim( $url, '/' ) . '/healthy' ),
			'value'    => 0,
			'status'   => $report['status'] === 'connected' ? 'Success' : ( $report['status'] === 'warning' ? 'Success' : 'Failed' ),
			'details'  => sprintf(
				'Manual Connection Test: Status [%s] | HTTP [%d] | Latency [%s ms] | Msg: %s',
				strtoupper( $report['status'] ),
				$report['code'],
				$report['latency'],
				$report['message']
			)
		);
		$loader->debugger->log( $log_entry );

		// 6. Respond to browser
		wp_send_json_success( array(
			'status'  => $report['status'],
			'code'    => $report['code'],
			'latency' => $report['latency'],
			'message' => $report['message']
		) );
	}
}
