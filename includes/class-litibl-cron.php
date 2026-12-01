<?php
/**
 * Időzített feladatok.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Cron
 */
class LITIBL_Cron {

	/**
	 * Hookok.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'litibl_cron_hourly', array( __CLASS__, 'hourly' ) );
		add_action( 'litibl_cron_daily', array( __CLASS__, 'daily' ) );
	}

	/**
	 * Óránként: iCal-szinkron, lejárt függők.
	 *
	 * @return void
	 */
	public static function hourly() {
		LITIBL_Ical::sync_all();
		LITIBL_Booking::expire_pending();
	}

	/**
	 * Naponta: érkezés előtti e-mailek, köszönőlevelek, fizetési emlékeztetők.
	 *
	 * @return void
	 */
	public static function daily() {
		global $wpdb;
		$b = litibl_table( 'bookings' );

		// Érkezés előtti tájékoztató.
		$days   = max( 1, (int) litibl_setting( 'pre_arrival_days', 3 ) );
		$target = gmdate( 'Y-m-d', time() + $days * DAY_IN_SECONDS );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$arriving = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id FROM %i WHERE date_from = %s AND status IN ('confirmed','deposit_paid','paid') AND source <> 'ical'",
				$b,
				$target
			),
			ARRAY_A
		);
		// phpcs:enable
		foreach ( $arriving as $row ) {
			$booking = LITIBL_Booking::get( (int) $row['id'] );
			if ( $booking && ! self::already_sent( (int) $row['id'], 'guest_pre_arrival' ) ) {
				LITIBL_Emails::send( 'guest_pre_arrival', $booking );
			}
		}

		// Köszönőlevél a tegnap távozottaknak.
		$yesterday = gmdate( 'Y-m-d', time() - DAY_IN_SECONDS );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$departed = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id FROM %i WHERE date_to = %s AND status IN ('paid','checked_out','confirmed','deposit_paid','checked_in') AND source <> 'ical'",
				$b,
				$yesterday
			),
			ARRAY_A
		);
		// phpcs:enable
		foreach ( $departed as $row ) {
			$booking = LITIBL_Booking::get( (int) $row['id'] );
			if ( $booking && litibl_setting( 'send_thanks', 1 ) && ! self::already_sent( (int) $row['id'], 'guest_thanks' ) ) {
				LITIBL_Emails::send( 'guest_thanks', $booking );
			}
		}

		// Fizetési emlékeztető a lejárat előtt ~24 órával.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$expiring = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id FROM %i WHERE status IN ('pending','await_pay') AND expires_at IS NOT NULL AND expires_at BETWEEN %s AND %s",
				$b,
				current_time( 'mysql' ),
				gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) + DAY_IN_SECONDS )
			),
			ARRAY_A
		);
		// phpcs:enable
		foreach ( $expiring as $row ) {
			$booking = LITIBL_Booking::get( (int) $row['id'] );
			if ( $booking && ! self::already_sent( (int) $row['id'], 'guest_reminder' ) ) {
				LITIBL_Emails::send( 'guest_reminder', $booking );
			}
		}

		LITIBL_Booking::expire_pending();
	}

	/**
	 * Küldtük-e már ezt a sablont ehhez a foglaláshoz?
	 *
	 * @param int    $booking_id Foglalás.
	 * @param string $template   Sablon.
	 * @return bool
	 */
	protected static function already_sent( $booking_id, $template ) {
		global $wpdb;
		$t = litibl_table( 'email_log' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM %i WHERE booking_id = %d AND template = %s AND status = 'sent' LIMIT 1", $t, $booking_id, $template )
		);
		// phpcs:enable
	}
}
