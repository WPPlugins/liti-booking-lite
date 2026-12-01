<?php
/**
 * Adatmodellek: szálláshely, szállásegység, vendég, extra szolgáltatás, kupon, árszabás, lezárás.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Property
 */
class LITIBL_Property {

	/**
	 * Egy szálláshely.
	 *
	 * @param int $id Azonosító.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$t = litibl_table( 'properties' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $t, (int) $id ), ARRAY_A );
		// phpcs:enable
		if ( $row ) {
			$row['settings'] = litibl_unjson( $row['settings'] );
		}
		return $row ? $row : null;
	}

	/**
	 * Összes szálláshely.
	 *
	 * @return array
	 */
	public static function all() {
		global $wpdb;
		$t = litibl_table( 'properties' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i ORDER BY id ASC", $t ), ARRAY_A );
		// phpcs:enable
		foreach ( $rows as &$row ) {
			$row['settings'] = litibl_unjson( $row['settings'] );
		}
		return $rows;
	}

	/**
	 * Darabszám.
	 *
	 * @return int
	 */
	public static function count() {
		global $wpdb;
		$t = litibl_table( 'properties' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i", $t ) );
		// phpcs:enable
	}

	/**
	 * Mentés (insert/update).
	 *
	 * @param array $data Adatok.
	 * @param int   $id   Azonosító (0 = új).
	 * @return int
	 */
	public static function save( array $data, $id = 0 ) {
		global $wpdb;
		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			$data['settings'] = litibl_json( $data['settings'] );
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		if ( $id ) {
			$wpdb->update( litibl_table( 'properties' ), $data, array( 'id' => (int) $id ) );
			return (int) $id;
		}
		$data['created_at'] = current_time( 'mysql' );
		$wpdb->insert( litibl_table( 'properties' ), $data );
		return (int) $wpdb->insert_id;
		// phpcs:enable
	}

	/**
	 * Szálláshely beállítás (IFA, gyerekárak stb.) — globális fallback-kel.
	 *
	 * @param array|int $property Szálláshely vagy ID.
	 * @param string    $key      Kulcs.
	 * @param mixed     $default  Alapérték (null = globális beállítás).
	 * @return mixed
	 */
	public static function setting( $property, $key, $default = null ) {
		$p = is_array( $property ) ? $property : self::get( (int) $property );
		if ( $p && isset( $p['settings'][ $key ] ) && '' !== $p['settings'][ $key ] ) {
			return $p['settings'][ $key ];
		}
		return null !== $default ? $default : litibl_setting( $key );
	}
}

/**
 * LITIBL_Unit — szállásegység.
 */
class LITIBL_Unit {

	/**
	 * Egy egység.
	 *
	 * @param int $id Azonosító.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$t = litibl_table( 'units' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $t, (int) $id ), ARRAY_A );
		// phpcs:enable
		if ( $row ) {
			$row['settings'] = litibl_unjson( $row['settings'] );
		}
		return $row ? $row : null;
	}

	/**
	 * Token alapján.
	 *
	 * @param string $token iCal token.
	 * @return array|null
	 */
	public static function by_token( $token ) {
		global $wpdb;
		$t = litibl_table( 'units' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE ical_token = %s", $t, (string) $token ), ARRAY_A );
		// phpcs:enable
		return $row ? $row : null;
	}

	/**
	 * Egységek listája.
	 *
	 * @param int  $property_id Szálláshely (0 = mind).
	 * @param bool $active_only Csak aktív.
	 * @return array
	 */
	public static function all( $property_id = 0, $active_only = false ) {
		global $wpdb;
		$t    = litibl_table( 'units' );
		$prop = (int) $property_id;
		$act  = $active_only ? 1 : 0;
		// Rögzített lekérdezés: a ki nem töltött szűrőt maga a feltétel kapcsolja ki.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE ( %d = 0 OR property_id = %d ) AND ( %d = 0 OR status = 'active' ) ORDER BY sort ASC, id ASC",
				$t,
				$prop,
				$prop,
				$act
			),
			ARRAY_A
		);
		// phpcs:enable
		foreach ( $rows as &$row ) {
			$row['settings'] = litibl_unjson( $row['settings'] );
		}
		return $rows;
	}

	/**
	 * Darabszám.
	 *
	 * @return int
	 */
	public static function count() {
		global $wpdb;
		$t = litibl_table( 'units' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i", $t ) );
		// phpcs:enable
	}

	/**
	 * Mentés.
	 *
	 * @param array $data Adatok.
	 * @param int   $id   Azonosító.
	 * @return int
	 */
	public static function save( array $data, $id = 0 ) {
		global $wpdb;
		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			$data['settings'] = litibl_json( $data['settings'] );
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		if ( $id ) {
			$wpdb->update( litibl_table( 'units' ), $data, array( 'id' => (int) $id ) );
			return (int) $id;
		}
		if ( empty( $data['ical_token'] ) ) {
			$data['ical_token'] = litibl_token( 32 );
		}
		$wpdb->insert( litibl_table( 'units' ), $data );
		return (int) $wpdb->insert_id;
		// phpcs:enable
	}

	/**
	 * Maximális férőhely.
	 *
	 * @param array $unit Egység.
	 * @return int
	 */
	public static function capacity( array $unit ) {
		return (int) $unit['max_adults'] + (int) $unit['max_children'] + (int) $unit['extra_beds'];
	}
}

/**
 * LITIBL_Guest — vendégek.
 */
class LITIBL_Guest {

	/**
	 * Egy vendég.
	 *
	 * @param int $id Azonosító.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$t = litibl_table( 'guests' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $t, (int) $id ), ARRAY_A );
		// phpcs:enable
		if ( $row ) {
			$row['billing'] = litibl_unjson( $row['billing'] );
		}
		return $row ? $row : null;
	}

	/**
	 * Keresés vagy létrehozás e-mail alapján.
	 *
	 * @param array $data name, email, phone, billing.
	 * @return int Guest ID.
	 */
	public static function find_or_create( array $data ) {
		global $wpdb;
		$t     = litibl_table( 'guests' );
		$email = sanitize_email( $data['email'] ?? '' );

		$existing = null;
		if ( $email ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery
			$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE email = %s LIMIT 1", $t, $email ), ARRAY_A );
			// phpcs:enable
		}

		$row = array(
			'name'         => sanitize_text_field( $data['name'] ?? '' ),
			'email'        => $email,
			'phone'        => sanitize_text_field( $data['phone'] ?? '' ),
			'marketing_ok' => empty( $data['marketing_ok'] ) ? 0 : 1,
		);
		if ( isset( $data['billing'] ) ) {
			$row['billing'] = litibl_json( $data['billing'] );
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		if ( $existing ) {
			$wpdb->update( $t, $row, array( 'id' => (int) $existing['id'] ) );
			return (int) $existing['id'];
		}
		$row['created_at'] = current_time( 'mysql' );
		$wpdb->insert( $t, $row );
		return (int) $wpdb->insert_id;
		// phpcs:enable
	}

	/**
	 * Vendég statisztikái.
	 *
	 * @param int $guest_id Vendég.
	 * @return array
	 */
	public static function stats( $guest_id ) {
		global $wpdb;
		$b = litibl_table( 'bookings' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS cnt, COALESCE(SUM(total),0) AS spent, MAX(date_to) AS last_visit, COALESCE(AVG(nights),0) AS avg_nights
				 FROM %i WHERE guest_id = %d AND status NOT IN ('cancelled','expired','inquiry','quoted')",
				$b,
				(int) $guest_id
			),
			ARRAY_A
		);
		// phpcs:enable
		return $row ? $row : array( 'cnt' => 0, 'spent' => 0, 'last_visit' => null, 'avg_nights' => 0 );
	}
}

/**
 * LITIBL_Service — extra szolgáltatások.
 */
class LITIBL_Service {

	/**
	 * Lista.
	 *
	 * @param int  $property_id Szálláshely (0-s sorok mindenhol érvényesek).
	 * @param bool $active_only Csak aktív.
	 * @return array
	 */
	public static function all( $property_id = 0, $active_only = false ) {
		global $wpdb;
		$t    = litibl_table( 'services' );
		$prop = (int) $property_id;
		$act  = $active_only ? 1 : 0;
		// Rögzített lekérdezés: a ki nem töltött szűrőt maga a feltétel kapcsolja ki.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE ( %d = 0 OR active = 1 ) AND ( %d = 0 OR property_id = 0 OR property_id = %d ) ORDER BY sort ASC, id ASC',
				$t,
				$act,
				$prop,
				$prop
			),
			ARRAY_A
		);
		// phpcs:enable
	}

	/**
	 * Egy szolgáltatás.
	 *
	 * @param int $id Azonosító.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$t = litibl_table( 'services' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $t, (int) $id ), ARRAY_A );
		// phpcs:enable
		return $row ? $row : null;
	}

	/**
	 * Szolgáltatás ára egy foglalásra vetítve.
	 *
	 * @param array $service Szolgáltatás.
	 * @param int   $qty     Mennyiség.
	 * @param int   $nights  Éjszakák.
	 * @param int   $persons Létszám.
	 * @return float
	 */
	public static function calc( array $service, $qty, $nights, $persons ) {
		$price = (float) $service['price'];
		$qty   = max( 1, (int) $qty );
		switch ( $service['price_type'] ) {
			case 'per_night':
				return $price * $nights * $qty;
			case 'per_person':
				return $price * $persons * $qty;
			case 'per_person_night':
				return $price * $persons * $nights * $qty;
			default:
				return $price * $qty;
		}
	}
}

/**
 * LITIBL_Rate — árszabások.
 */
class LITIBL_Rate {

	/**
	 * Egy egységre vonatkozó árszabások (egység-specifikus + szálláshely-szintű).
	 *
	 * @param array $unit Egység.
	 * @return array
	 */
	public static function for_unit( array $unit ) {
		global $wpdb;
		$t = litibl_table( 'rates' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE active = 1 AND (unit_id = %d OR (unit_id = 0 AND property_id = %d)) ORDER BY priority DESC, id DESC",
				$t,
				(int) $unit['id'],
				(int) $unit['property_id']
			),
			ARRAY_A
		);
		// phpcs:enable
	}

	/**
	 * Mentés.
	 *
	 * @param array $data Adatok.
	 * @param int   $id   Azonosító.
	 * @return int
	 */
	public static function save( array $data, $id = 0 ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		if ( $id ) {
			$wpdb->update( litibl_table( 'rates' ), $data, array( 'id' => (int) $id ) );
			return (int) $id;
		}
		$wpdb->insert( litibl_table( 'rates' ), $data );
		return (int) $wpdb->insert_id;
		// phpcs:enable
	}
}

/**
 * LITIBL_Coupon — kuponok.
 */
class LITIBL_Coupon {

	/**
	 * Kupon kód alapján.
	 *
	 * @param string $code Kód.
	 * @return array|null
	 */
	public static function by_code( $code ) {
		global $wpdb;
		$t = litibl_table( 'coupons' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE code = %s AND active = 1", $t, strtoupper( trim( $code ) ) ), ARRAY_A );
		// phpcs:enable
		return $row ? $row : null;
	}

	/**
	 * Érvényes-e a kupon az adott foglalásra?
	 *
	 * @param array  $coupon Kupon.
	 * @param int    $unit_id Egység.
	 * @param int    $nights  Éjszakák.
	 * @param float  $total   Szállásdíj.
	 * @param string $arrive  Érkezés.
	 * @return true|string true vagy hibaüzenet.
	 */
	public static function validate( array $coupon, $unit_id, $nights, $total, $arrive ) {
		if ( $coupon['max_uses'] > 0 && (int) $coupon['used'] >= (int) $coupon['max_uses'] ) {
			return __( 'Ez a kupon már nem beváltható.', 'liti-booking-lite' );
		}
		$today = current_time( 'Y-m-d' );
		if ( $coupon['valid_from'] && $today < $coupon['valid_from'] ) {
			return __( 'A kupon még nem érvényes.', 'liti-booking-lite' );
		}
		if ( $coupon['valid_to'] && $today > $coupon['valid_to'] ) {
			return __( 'A kupon lejárt.', 'liti-booking-lite' );
		}
		if ( (int) $coupon['unit_id'] && (int) $coupon['unit_id'] !== (int) $unit_id ) {
			return __( 'A kupon másik szállásra érvényes.', 'liti-booking-lite' );
		}
		if ( (int) $coupon['min_nights'] > 0 && $nights < (int) $coupon['min_nights'] ) {
			/* translators: %d: éjszakák */
			return sprintf( __( 'A kupon legalább %d éjszakás foglalásra érvényes.', 'liti-booking-lite' ), (int) $coupon['min_nights'] );
		}
		if ( (float) $coupon['min_total'] > 0 && $total < (float) $coupon['min_total'] ) {
			return __( 'A foglalás értéke nem éri el a kuponhoz szükséges minimumot.', 'liti-booking-lite' );
		}
		return true;
	}

	/**
	 * Kedvezmény összege.
	 *
	 * @param array $coupon Kupon.
	 * @param float $base   Alap (szállásdíj).
	 * @return float
	 */
	public static function discount( array $coupon, $base ) {
		if ( 'percent' === $coupon['type'] ) {
			return round( $base * (float) $coupon['amount'] / 100, 2 );
		}
		return min( $base, (float) $coupon['amount'] );
	}

	/**
	 * Felhasználás könyvelése.
	 *
	 * @param string $code Kód.
	 * @return void
	 */
	public static function mark_used( $code ) {
		global $wpdb;
		$t = litibl_table( 'coupons' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET used = used + 1 WHERE code = %s", $t, strtoupper( trim( $code ) ) ) );
		// phpcs:enable
	}
}

/**
 * LITIBL_Closure — lezárt időszakok.
 */
class LITIBL_Closure {

	/**
	 * Egy egység lezárásai egy időszakban.
	 *
	 * @param int    $unit_id Egység.
	 * @param string $from    Kezdet.
	 * @param string $to      Vég.
	 * @return array
	 */
	public static function overlapping( $unit_id, $from, $to ) {
		global $wpdb;
		$t = litibl_table( 'closures' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE unit_id = %d AND date_from < %s AND date_to > %s",
				$t,
				(int) $unit_id,
				$to,
				$from
			),
			ARRAY_A
		);
		// phpcs:enable
	}
}
