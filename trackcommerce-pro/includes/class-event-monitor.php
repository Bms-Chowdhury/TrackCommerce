<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Event Monitor Class
 * Renders real-time event status and browser + server deduplication matching state.
 */
class Event_Monitor {

	/**
	 * Transient storage key for live logs.
	 */
	private $events_transient = 'tc_pro_live_events';

	/**
	 * Registers a newly received frontend or backend conversion event.
	 */
	public function register_event( $event_name, $source, $event_id, $payload ) {
		$live_events = get_transient( $this->events_transient );
		if ( ! is_array( $live_events ) ) {
			$live_events = array();
		}

		// Look for duplicate events with identical Event ID from different sources (Browser vs Server)
		$deduplicated = false;
		foreach ( $live_events as &$ev ) {
			if ( $ev['event_id'] === $event_id && $ev['source'] !== $source ) {
				$ev['deduplicated'] = true;
				$deduplicated = true;
			}
		}

		$new_event = array(
			'id'           => uniqid('live_'),
			'timestamp'    => current_time( 'mysql' ),
			'name'         => $event_name,
			'source'       => $source,
			'event_id'     => $event_id,
			'payload'      => $payload,
			'deduplicated' => $deduplicated
		);

		array_unshift( $live_events, $new_event );
		if ( count( $live_events ) > 50 ) {
			$live_events = array_slice( $live_events, 0, 50 );
		}

		set_transient( $this->events_transient, $live_events, HOUR_IN_SECONDS );
	}

	/**
	 * Retrieve list of cached live telemetry events.
	 */
	public function get_live_events() {
		$events = get_transient( $this->events_transient );
		return is_array( $events ) ? $events : array();
	}
}
