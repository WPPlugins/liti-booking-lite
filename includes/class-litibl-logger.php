<?php
/**
 * Auditnapló.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Logger
 */
class LITIBL_Logger {

	/**
	 * Naplóbejegyzés.
	 *
	 * @param string $action     Művelet kulcsa.
	 * @param string $detail     Részletek.
	 * @param int    $booking_id Foglalás.
	 * @return void
	 */
	public static function log( $action, $detail = '', $booking_id = 0 ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			litibl_table( 'log' ),
			array(
				'user_id'    => get_current_user_id(),
				'booking_id' => (int) $booking_id,
				'action'     => $action,
				'detail'     => (string) $detail,
				'created_at' => current_time( 'mysql' ),
			)
		);
	}

	/**
	 * Napló lekérése.
	 *
	 * @param int $booking_id Foglalás (0 = mind).
	 * @param int $limit      Limit.
	 * @return array
	 */
	public static function get( $booking_id = 0, $limit = 100 ) {
		global $wpdb;
		$table = litibl_table( 'log' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		if ( $booking_id ) {
			return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE booking_id = %d ORDER BY id DESC LIMIT %d", $table, $booking_id, $limit ), ARRAY_A );
		}
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i ORDER BY id DESC LIMIT %d", $table, $limit ), ARRAY_A );
		// phpcs:enable
	}

	/**
	 * Régi bejegyzések törlése.
	 *
	 * @return void
	 */
	public static function cleanup() {
		global $wpdb;
		$table = litibl_table( 'log' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE created_at < %s", $table, gmdate( 'Y-m-d H:i:s', time() - 180 * DAY_IN_SECONDS ) ) );
		$email = litibl_table( 'email_log' );
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE created_at < %s", $email, gmdate( 'Y-m-d H:i:s', time() - 180 * DAY_IN_SECONDS ) ) );
		// phpcs:enable
	}
}
