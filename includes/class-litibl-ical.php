<?php
/**
 * iCal: export feed egységenként + külső naptárak importja (Booking.com, Airbnb, Szállás.hu…).
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Ical
 */
class LITIBL_Ical {

	/**
	 * Hookok.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'rewrite' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 0 );
	}

	/**
	 * Rewrite szabály: /litibl-ical/{token}.ics
	 *
	 * @return void
	 */
	public static function rewrite() {
		add_rewrite_rule( '^litibl-ical/([a-zA-Z0-9]+)\.ics$', 'index.php?litibl_ical=$matches[1]', 'top' );
	}

	/**
	 * Query var.
	 *
	 * @param array $vars Vars.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars[] = 'litibl_ical';
		return $vars;
	}

	/**
	 * Export URL egy egységhez.
	 *
	 * @param array $unit Egység.
	 * @return string
	 */
	public static function export_url( array $unit ) {
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( 'litibl-ical/' . $unit['ical_token'] . '.ics' );
		}
		return add_query_arg( 'litibl_ical', $unit['ical_token'], home_url( '/' ) );
	}

	/**
	 * Feed kiszolgálása.
	 *
	 * @return void
	 */
	public static function serve() {
		$token = get_query_var( 'litibl_ical' );
		if ( ! $token && isset( $_GET['litibl_ical'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$token = sanitize_text_field( wp_unslash( $_GET['litibl_ical'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( ! $token ) {
			return;
		}

		$unit = LITIBL_Unit::by_token( $token );
		if ( ! $unit ) {
			status_header( 404 );
			exit;
		}

		global $wpdb;
		$t        = litibl_table( 'bookings' );
		$blocking = litibl_blocking_statuses();
		// A foglaló státuszok listája bővíthető, ezért a státuszra PHP-ban szűrünk: így a lekérdezés szövege rögzített.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$bookings = (array) $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE unit_id = %d AND date_to >= %s ORDER BY date_from ASC',
				$t,
				(int) $unit['id'],
				gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS )
			),
			ARRAY_A
		);
		// phpcs:enable
		$bookings = array_values(
			array_filter(
				$bookings,
				static function ( $row ) use ( $blocking ) {
					return in_array( (string) $row['status'], $blocking, true );
				}
			)
		);

		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$out  = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//liti.hu//Liti Booking " . LITIBL_VERSION . "//HU\r\nCALSCALE:GREGORIAN\r\n";

		foreach ( $bookings as $b ) {
			$uid     = $b['external_uid'] ? $b['external_uid'] : 'litibl-' . $b['id'] . '@' . $host;
			$summary = 'CLOSED - Liti Booking';
			$out    .= "BEGIN:VEVENT\r\n";
			$out    .= 'UID:' . self::esc( $uid ) . "\r\n";
			$out    .= 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ) . "\r\n";
			$out    .= 'DTSTART;VALUE=DATE:' . gmdate( 'Ymd', strtotime( $b['date_from'] ) ) . "\r\n";
			$out    .= 'DTEND;VALUE=DATE:' . gmdate( 'Ymd', strtotime( $b['date_to'] ) ) . "\r\n";
			$out    .= 'SUMMARY:' . self::esc( $summary ) . "\r\n";
			$out    .= "END:VEVENT\r\n";
		}

		// Lezárások is.
		$closures = LITIBL_Closure::overlapping( (int) $unit['id'], gmdate( 'Y-m-d' ), gmdate( 'Y-m-d', time() + 2 * YEAR_IN_SECONDS ) );
		foreach ( $closures as $c ) {
			$out .= "BEGIN:VEVENT\r\n";
			$out .= 'UID:litibl-closure-' . $c['id'] . '@' . $host . "\r\n";
			$out .= 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ) . "\r\n";
			$out .= 'DTSTART;VALUE=DATE:' . gmdate( 'Ymd', strtotime( $c['date_from'] ) ) . "\r\n";
			$out .= 'DTEND;VALUE=DATE:' . gmdate( 'Ymd', strtotime( $c['date_to'] ) ) . "\r\n";
			$out .= "SUMMARY:CLOSED\r\n";
			$out .= "END:VEVENT\r\n";
		}

		$out .= "END:VCALENDAR\r\n";

		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: inline; filename="liti-booking-' . (int) $unit['id'] . '.ics"' );
		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	/**
	 * iCal szöveg-escape.
	 *
	 * @param string $text Szöveg.
	 * @return string
	 */
	protected static function esc( $text ) {
		return str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\;', '\,', '\n' ), (string) $text );
	}

	/**
	 * Külső feedek listája.
	 *
	 * @param int $unit_id Egység (0 = mind).
	 * @return array
	 */
	public static function feeds( $unit_id = 0 ) {
		global $wpdb;
		$t = litibl_table( 'ical_feeds' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		if ( $unit_id ) {
			return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE unit_id = %d ORDER BY id ASC", $t, (int) $unit_id ), ARRAY_A );
		}
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i ORDER BY unit_id ASC, id ASC", $t ), ARRAY_A );
		// phpcs:enable
	}

	/**
	 * Minden aktív feed szinkronizálása (cron).
	 *
	 * @return void
	 */
	public static function sync_all() {
		foreach ( self::feeds() as $feed ) {
			if ( (int) $feed['active'] ) {
				self::sync_feed( $feed );
			}
		}
	}

	/**
	 * Egy külső naptár szinkronizálása.
	 *
	 * Az importált események „external” státuszú foglalásként jönnek létre,
	 * a törölt külső események foglalása lemondásra kerül.
	 *
	 * @param array $feed Feed sor.
	 * @return array {imported, removed, error}
	 */
	public static function sync_feed( array $feed ) {
		global $wpdb;

		$unit = LITIBL_Unit::get( (int) $feed['unit_id'] );
		$out  = array( 'imported' => 0, 'removed' => 0, 'error' => '' );
		if ( ! $unit ) {
			return $out;
		}

		$response = wp_remote_get( $feed['url'], array( 'timeout' => 25, 'user-agent' => 'LitiBooking/' . LITIBL_VERSION ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			$out['error'] = is_wp_error( $response ) ? $response->get_error_message() : ( 'HTTP ' . wp_remote_retrieve_response_code( $response ) );
			self::mark_feed( $feed['id'], __( 'Hiba: ', 'liti-booking-lite' ) . $out['error'] );
			return $out;
		}

		$events = self::parse( wp_remote_retrieve_body( $response ) );
		$prefix = 'ical-' . (int) $feed['id'] . '-';
		$seen   = array();

		foreach ( $events as $ev ) {
			if ( empty( $ev['from'] ) || empty( $ev['to'] ) || $ev['to'] <= $ev['from'] ) {
				continue;
			}
			// Régmúlt események kihagyása.
			if ( $ev['to'] < gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS ) ) {
				continue;
			}
			$uid    = $prefix . md5( $ev['uid'] ? $ev['uid'] : $ev['from'] . $ev['to'] );
			$seen[] = $uid;

			$b = litibl_table( 'bookings' );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery
			$exists = $wpdb->get_row( $wpdb->prepare( "SELECT id, date_from, date_to FROM %i WHERE external_uid = %s", $b, $uid ), ARRAY_A );
			// phpcs:enable

			if ( $exists ) {
				if ( $exists['date_from'] !== $ev['from'] || $exists['date_to'] !== $ev['to'] ) {
					LITIBL_Booking::update( (int) $exists['id'], array(
						'date_from' => $ev['from'],
						'date_to'   => $ev['to'],
						'nights'    => litibl_nights( $ev['from'], $ev['to'] ),
					) );
					LITIBL_Logger::log( 'ical_updated', $feed['label'] . ': ' . $ev['from'] . '→' . $ev['to'], (int) $exists['id'] );
				}
				continue;
			}

			$booking = LITIBL_Booking::create(
				array(
					'unit_id'      => (int) $unit['id'],
					'date_from'    => $ev['from'],
					'date_to'      => $ev['to'],
					'adults'       => 1,
					'status'       => 'external',
					'source'       => 'ical',
					'channel'      => $feed['label'],
					'external_uid' => $uid,
					'manual'       => true,
					'guest_note'   => $ev['summary'],
				)
			);
			if ( ! is_wp_error( $booking ) ) {
				$out['imported']++;
			}
		}

		// Az eltűnt külső események lemondása.
		$b = litibl_table( 'bookings' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$stale = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, external_uid FROM %i WHERE unit_id = %d AND source = 'ical' AND status = 'external' AND external_uid LIKE %s AND date_to >= %s",
				$b,
				(int) $unit['id'],
				$wpdb->esc_like( $prefix ) . '%',
				gmdate( 'Y-m-d' )
			),
			ARRAY_A
		);
		// phpcs:enable
		foreach ( $stale as $row ) {
			if ( ! in_array( $row['external_uid'], $seen, true ) ) {
				LITIBL_Booking::set_status( (int) $row['id'], 'cancelled', false );
				$out['removed']++;
			}
		}

		/* translators: 1: importált, 2: törölt */
		self::mark_feed( $feed['id'], sprintf( __( 'Rendben — %1$d importálva, %2$d törölve', 'liti-booking-lite' ), $out['imported'], $out['removed'] ) );
		return $out;
	}

	/**
	 * Feed állapotának mentése.
	 *
	 * @param int    $feed_id Feed.
	 * @param string $status  Állapot.
	 * @return void
	 */
	protected static function mark_feed( $feed_id, $status ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			litibl_table( 'ical_feeds' ),
			array(
				'last_sync'   => current_time( 'mysql' ),
				'last_status' => mb_substr( $status, 0, 180 ),
			),
			array( 'id' => (int) $feed_id )
		);
	}

	/**
	 * Egyszerű iCal parser (VEVENT: UID, DTSTART, DTEND, SUMMARY).
	 *
	 * @param string $ics Tartalom.
	 * @return array
	 */
	public static function parse( $ics ) {
		$ics = str_replace( array( "\r\n ", "\r\n\t" ), '', (string) $ics ); // Sortörés-folytatások.
		$lines  = preg_split( '/\r\n|\n|\r/', $ics );
		$events = array();
		$cur    = null;

		foreach ( $lines as $line ) {
			$upper = strtoupper( substr( $line, 0, 12 ) );
			if ( 0 === strpos( $upper, 'BEGIN:VEVENT' ) ) {
				$cur = array( 'uid' => '', 'from' => '', 'to' => '', 'summary' => '' );
				continue;
			}
			if ( 0 === strpos( $upper, 'END:VEVENT' ) ) {
				if ( $cur ) {
					$events[] = $cur;
				}
				$cur = null;
				continue;
			}
			if ( null === $cur ) {
				continue;
			}
			if ( preg_match( '/^UID[^:]*:(.+)$/i', $line, $m ) ) {
				$cur['uid'] = trim( $m[1] );
			} elseif ( preg_match( '/^DTSTART[^:]*:(\d{8})/i', $line, $m ) ) {
				$cur['from'] = substr( $m[1], 0, 4 ) . '-' . substr( $m[1], 4, 2 ) . '-' . substr( $m[1], 6, 2 );
			} elseif ( preg_match( '/^DTEND[^:]*:(\d{8})/i', $line, $m ) ) {
				$cur['to'] = substr( $m[1], 0, 4 ) . '-' . substr( $m[1], 4, 2 ) . '-' . substr( $m[1], 6, 2 );
			} elseif ( preg_match( '/^SUMMARY[^:]*:(.+)$/i', $line, $m ) ) {
				$cur['summary'] = mb_substr( trim( str_replace( array( '\n', '\,' ), array( ' ', ',' ), $m[1] ) ), 0, 190 );
			}
		}

		return $events;
	}
}
