<?php
namespace TrackCommercePro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * DataLayer Validator Class
 * Automatically inspects parameters to verify compliance with GA4 standards.
 */
class DataLayer_Validator {

	/**
	 * Validates a payload given its standard event name.
	 *
	 * @param string $event_name Event name.
	 * @param array  $payload    dataLayer structure payload.
	 * @return array Validity status and errors array.
	 */
	public function validate( $event_name, $payload ) {
		$errors = array();

		if ( $event_name === 'view_item' ) {
			$items = isset( $payload['ecommerce']['items'] ) ? $payload['ecommerce']['items'] : array();
			if ( empty( $items ) ) {
				$errors[] = 'Missing ecommerce.items array';
			} else {
				$item = $items[0];
				if ( empty( $item['item_id'] ) ) {
					$errors[] = 'Missing item_id parameter';
				}
				if ( empty( $item['item_name'] ) ) {
					$errors[] = 'Missing item_name parameter';
				}
				if ( ! isset( $item['price'] ) ) {
					$errors[] = 'Missing price parameter';
				}
			}
			if ( empty( $payload['ecommerce']['currency'] ) ) {
				$errors[] = 'Missing currency parameter';
			}
		}

		if ( $event_name === 'purchase' ) {
			$ecommerce = isset( $payload['ecommerce'] ) ? $payload['ecommerce'] : array();
			if ( empty( $ecommerce['transaction_id'] ) ) {
				$errors[] = 'Missing transaction_id (order ID)';
			}
			if ( ! isset( $ecommerce['value'] ) ) {
				$errors[] = 'Missing order value parameter';
			}
			if ( empty( $ecommerce['currency'] ) ) {
				$errors[] = 'Missing currency parameter';
			}
			if ( empty( $ecommerce['items'] ) ) {
				$errors[] = 'Missing ecommerce.items list';
			}
		}

		return array(
			'valid'  => empty( $errors ),
			'errors' => $errors
		);
	}
}
