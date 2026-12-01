<?php
/**
 * Elérhetőség-motor: szabad kapacitás, ütközésvédelem, naptáradatok.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Availability
 */
class LITIBL_Availability {

	/**
	 * Helyet foglaló foglalások egy egységre, átfedő időszakkal.
	 *
	 * Átfedés: booking.date_from < $to ÉS booking.date_to > $from
	 * (a távozás napja szabad — éjszaka-alapú logika).
	 *
	 * @param int    $unit_id    Egység.
	 * @param string $from       Érkezés.
	 * @param string $to         Távozás.
	 * @param int    $exclude_id Kihagyandó foglalás (módosításnál).
	 * @return array
	 */
	public static function overlapping_bookings( $unit_id, $from, $to, $exclude_id = 0 ) {
		global $wpdb;
		$t        = litibl_table( 'bookings' );
		$blocking = litibl_blocking_statuses();

		// A puffernapokat a hívó kezeli (kiterjesztett dátumokkal hív).
		// A foglaló státuszok listája bővíthető, ezért a státuszra PHP-ban szűrünk: így a lekérdezés szövege rögzített.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE unit_id = %d AND date_from < %s AND date_to > %s AND id <> %d',
				$t,
				(int) $unit_id,
				$to,
				$from,
				(int) $exclude_id
			),
			ARRAY_A
		);
		// phpcs:enable

		return array_values(
			array_filter(
				$rows,
				static function ( $row ) use ( $blocking ) {
					return in_array( (string) $row['status'], $blocking, true );
				}
			)
		);
	}

	/**
	 * Foglalt mennyiség naponként egy időszakra.
	 *
	 * @param array  $unit       Egység.
	 * @param string $from       Kezdet (Y-m-d).
	 * @param string $to         Vég (exkluzív).
	 * @param int    $exclude_id Kihagyandó foglalás.
	 * @return array nap => foglalt qty
	 */
	public static function usage_map( array $unit, $from, $to, $exclude_id = 0 ) {
		$buffer = max( 0, (int) $unit['buffer_days'] );
		$q_from = gmdate( 'Y-m-d', strtotime( $from ) - $buffer * DAY_IN_SECONDS );
		$q_to   = gmdate( 'Y-m-d', strtotime( $to ) + $buffer * DAY_IN_SECONDS );

		$bookings = self::overlapping_bookings( (int) $unit['id'], $q_from, $q_to, $exclude_id );
		$closures = LITIBL_Closure::overlapping( (int) $unit['id'], $from, $to );

		$map    = array();
		$cursor = strtotime( $from );
		$end    = strtotime( $to );
		while ( $cursor < $end ) {
			$map[ gmdate( 'Y-m-d', $cursor ) ] = 0;
			$cursor                           += DAY_IN_SECONDS;
		}

		foreach ( $bookings as $b ) {
			// Puffernapokkal kiterjesztett foglaltság.
			$bf = gmdate( 'Y-m-d', strtotime( $b['date_from'] ) - $buffer * DAY_IN_SECONDS );
			$bt = gmdate( 'Y-m-d', strtotime( $b['date_to'] ) + $buffer * DAY_IN_SECONDS );
			foreach ( $map as $day => $used ) {
				if ( $day >= $bf && $day < $bt ) {
					$map[ $day ] += max( 1, (int) $b['qty'] );
				}
			}
		}

		foreach ( $closures as $c ) {
			foreach ( $map as $day => $used ) {
				if ( $day >= $c['date_from'] && $day < $c['date_to'] ) {
					$map[ $day ] = max( $map[ $day ], (int) $unit['quantity'] );
				}
			}
		}

		return $map;
	}

	/**
	 * Szabad-e az egységből $qty darab az időszakra?
	 *
	 * @param array  $unit       Egység.
	 * @param string $from       Érkezés.
	 * @param string $to         Távozás.
	 * @param int    $qty        Darab.
	 * @param int    $exclude_id Kihagyandó foglalás.
	 * @return bool
	 */
	public static function is_free( array $unit, $from, $to, $qty = 1, $exclude_id = 0 ) {
		$map = self::usage_map( $unit, $from, $to, $exclude_id );
		$cap = max( 1, (int) $unit['quantity'] );
		foreach ( $map as $used ) {
			if ( $used + $qty > $cap ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Szabad darabszám (minimum az időszakon).
	 *
	 * @param array  $unit Egység.
	 * @param string $from Érkezés.
	 * @param string $to   Távozás.
	 * @return int
	 */
	public static function free_qty( array $unit, $from, $to ) {
		$map = self::usage_map( $unit, $from, $to );
		$cap = max( 1, (int) $unit['quantity'] );
		$min = $cap;
		foreach ( $map as $used ) {
			$min = min( $min, $cap - $used );
		}
		return max( 0, $min );
	}

	/**
	 * Foglalási szabályok ellenőrzése (min/max éj, érkezési nap, előfoglalás).
	 *
	 * @param array  $unit  Egység.
	 * @param string $from  Érkezés.
	 * @param string $to    Távozás.
	 * @param int    $min_override Árszabásból jövő min. éj (0 = nincs).
	 * @return true|string true vagy hibaüzenet.
	 */
	public static function check_rules( array $unit, $from, $to, $min_override = 0 ) {
		$nights = litibl_nights( $from, $to );
		if ( $nights < 1 ) {
			return __( 'A távozás napja az érkezés után kell legyen.', 'liti-booking-lite' );
		}

		$today = current_time( 'Y-m-d' );
		if ( $from < $today ) {
			return __( 'Múltbeli dátumra nem lehet foglalni.', 'liti-booking-lite' );
		}

		$min = max( (int) $unit['min_nights'], (int) $min_override );
		if ( $min > 1 && $nights < $min ) {
			/* translators: %d: éjszakák */
			return sprintf( __( 'Erre az időszakra legalább %d éjszakát kell foglalni.', 'liti-booking-lite' ), $min );
		}
		if ( (int) $unit['max_nights'] > 0 && $nights > (int) $unit['max_nights'] ) {
			/* translators: %d: éjszakák */
			return sprintf( __( 'Legfeljebb %d éjszaka foglalható egyben.', 'liti-booking-lite' ), (int) $unit['max_nights'] );
		}

		// Érkezési napok korlátozása (pl. csak péntek/szombat). Üres = bármely nap.
		$allowed = trim( (string) $unit['arrival_days'] );
		if ( '' !== $allowed ) {
			$dow = (string) gmdate( 'N', strtotime( $from ) ); // 1=hétfő … 7=vasárnap.
			if ( false === strpos( $allowed, $dow ) ) {
				return __( 'Erre a napra nem lehet érkezni, kérjük, válasszon másik érkezési napot.', 'liti-booking-lite' );
			}
		}

		$max_lead = (int) ( $unit['settings']['max_lead_days'] ?? 0 );
		if ( $max_lead > 0 && strtotime( $from ) > time() + $max_lead * DAY_IN_SECONDS ) {
			return __( 'Ilyen távoli időpontra még nem nyitottuk meg a foglalást.', 'liti-booking-lite' );
		}
		$min_lead = (int) ( $unit['settings']['min_lead_days'] ?? 0 );
		if ( $min_lead > 0 && strtotime( $from ) < strtotime( $today ) + $min_lead * DAY_IN_SECONDS ) {
			/* translators: %d: napok */
			return sprintf( __( 'A foglalást legalább %d nappal érkezés előtt kell leadni.', 'liti-booking-lite' ), $min_lead );
		}

		return true;
	}

	/**
	 * Kereső: elérhető ajánlatok az adott igényre.
	 *
	 * @param string $from     Érkezés.
	 * @param string $to       Távozás.
	 * @param int    $adults   Felnőttek.
	 * @param array  $child_ages Gyerekek életkorai.
	 * @param int    $property_id Szálláshely-szűrés (0 = mind).
	 * @return array Ajánlatok: unit + free_qty + quote.
	 */
	public static function search( $from, $to, $adults, array $child_ages = array(), $property_id = 0 ) {
		$offers  = array();
		$persons = $adults + count( $child_ages );

		foreach ( LITIBL_Unit::all( $property_id, true ) as $unit ) {
			if ( LITIBL_Unit::capacity( $unit ) < $persons || (int) $unit['max_adults'] < $adults ) {
				continue;
			}
			$rules = self::check_rules( $unit, $from, $to );
			if ( true !== $rules ) {
				continue;
			}
			$free = self::free_qty( $unit, $from, $to );
			if ( $free < 1 ) {
				continue;
			}
			$quote = LITIBL_Pricing::quote( $unit, $from, $to, $adults, $child_ages );
			if ( is_wp_error( $quote ) ) {
				continue;
			}
			$offers[] = array(
				'unit'     => $unit,
				'free_qty' => $free,
				'quote'    => $quote,
			);
		}

		// Legolcsóbb elöl, „legjobb ár” jelölés.
		usort( $offers, fn( $a, $b ) => $a['quote']['total'] <=> $b['quote']['total'] );
		if ( $offers ) {
			$offers[0]['best'] = true;
		}
		return $offers;
	}

	/**
	 * Naptár-mátrix az adminnak: egységenként napi foglaltság + foglalások.
	 *
	 * @param string $from Kezdet.
	 * @param string $to   Vég.
	 * @param int    $property_id Szálláshely.
	 * @return array
	 */
	public static function calendar_matrix( $from, $to, $property_id = 0 ) {
		global $wpdb;
		$t     = litibl_table( 'bookings' );
		$units = LITIBL_Unit::all( $property_id );
		$out   = array();

		foreach ( $units as $unit ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery
			$bookings = (array) $wpdb->get_results(
				$wpdb->prepare(
					"SELECT b.*, g.name AS guest_name FROM %i b LEFT JOIN %i g ON g.id = b.guest_id
					 WHERE b.unit_id = %d AND b.date_from < %s AND b.date_to > %s AND b.status NOT IN ('expired')
					 ORDER BY b.date_from ASC",
					$t,
					litibl_table( 'guests' ),
					(int) $unit['id'],
					$to,
					$from
				),
				ARRAY_A
			);
			// phpcs:enable
			$closures = LITIBL_Closure::overlapping( (int) $unit['id'], $from, $to );

			$out[] = array(
				'unit'     => $unit,
				'bookings' => $bookings,
				'closures' => $closures,
			);
		}

		return $out;
	}
}
