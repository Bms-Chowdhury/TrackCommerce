<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lightweight Tracking Debugger Log Manager
 */
class Debugger {

	/**
	 * Options name for logs storage.
	 */
	private $option_name = 'trackcommerce_pro_debugger_logs';

	/**
	 * Maximum number of logs to retain.
	 */
	private $max_logs = 100;

	/**
	 * Cache of current logs.
	 */
	private $logs_cache = null;

	/**
	 * Get all logs.
	 */
	public function get_logs() {
		if ( null === $this->logs_cache ) {
			$logs = get_option( $this->option_name, array() );
			if ( ! is_array( $logs ) ) {
				$logs = array();
			}
			$this->logs_cache = $logs;
		}
		return $this->logs_cache;
	}

	/**
	 * Insert a new log entry.
	 */
	public function log( $entry ) {
		// Secure logs cache retrieval
		$logs = $this->get_logs();

		// Add default fields
		$entry = wp_parse_args( $entry, array(
			'timestamp' => current_time( 'mysql' ),
			'event'     => 'unknown',
			'event_id'  => '',
			'source'    => 'unknown',
			'product'   => 'n/a',
			'value'     => 0,
			'status'    => 'Success',
			'details'   => ''
		) );

		// Prepend new entry
		array_unshift( $logs, $entry );

		// Enforce capacity bounds (keep only the newest)
		if ( count( $logs ) > $this->max_logs ) {
			$logs = array_slice( $logs, 0, $this->max_logs );
		}

		$this->logs_cache = $logs;
		update_option( $this->option_name, $logs );
	}

	/**
	 * Clear all logs.
	 */
	public function clear_logs() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		$this->logs_cache = array();
		return update_option( $this->option_name, array() );
	}
}
