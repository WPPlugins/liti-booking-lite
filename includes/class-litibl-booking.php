<?php
/**
 * Foglalás-modell: létrehozás ütközésvédelemmel, státuszváltás, fizetések.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Booking
 */
class LITIBL_Booking {

	/**
	 * Megszerzett zárak módja (mysql vagy option).
	 *
	 * @var array
	 */
	private static $lock_mode = array();

	/**
	 * Egy foglalás (vendéggel).
	 *
	 * @param int $id Azonosító.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$b = litibl_table( 'bookings' );
		$g = litibl_table( 'guests' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT b.*, g.name AS guest_name, g.email AS guest_email, g.phone AS guest_phone
				 FROM %i b LEFT JOIN %i g ON g.id = b.guest_id WHERE b.id = %d",
				$b,
				$g,
				(int) $id
			),
			ARRAY_A
		);
		// phpcs:enable
		if ( $row ) {
			$row['breakdown'] = litibl_unjson( $row['breakdown'] );
			$row['billing']   = isset( $row['billing'] ) ? (array) litibl_unjson( $row['billing'] ) : array();
		}
		return $row ? $row : null;
	}

	/**
	 * Foglalás portál-token alapján.
	 *
	 * @param string $token Token.
	 * @return array|null
	 */
	public static function by_token( $token ) {
		global $wpdb;
		$b = litibl_table( 'bookings' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM %i WHERE portal_token = %s", $b, (string) $token ), ARRAY_A );
		// phpcs:enable
		return $row ? self::get( (int) $row['id'] ) : null;
	}

	/**
	 * Lista szűrőkkel.
	 *
	 * @param array $args status, unit_id, property_id, search, from, to, limit, offset, orderby.
	 * @return array {rows, total}
	 */
	public static function query( array $args = array() ) {
		global $wpdb;
		$args = wp_parse_args(
			$args,
			array(
				'status'      => '',
				'unit_id'     => 0,
				'property_id' => 0,
				'search'      => '',
				'from'        => '',
				'to'          => '',
				'limit'       => 25,
				'offset'      => 0,
			)
		);

		$b      = litibl_table( 'bookings' );
		$g      = litibl_table( 'guests' );
		$status = (string) $args['status'];
		$unit   = (int) $args['unit_id'];
		$prop   = (int) $args['property_id'];
		$from   = (string) $args['from'];
		$to     = (string) $args['to'];
		$search = (string) $args['search'];
		$like   = '%' . $wpdb->esc_like( $search ) . '%';

		// A lekérdezés szövege rögzített: az üresen hagyott szűrőt a feltétel maga kapcsolja ki,
		// így minden érték (a táblanevek is) helyőrzőn keresztül kerül a lekérdezésbe.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i b LEFT JOIN %i g ON g.id = b.guest_id
				 WHERE ( %s = '' OR b.status = %s )
				   AND ( %d = 0 OR b.unit_id = %d )
				   AND ( %d = 0 OR b.property_id = %d )
				   AND ( %s = '' OR b.date_to > %s )
				   AND ( %s = '' OR b.date_from < %s )
				   AND ( %s = '' OR b.code LIKE %s OR g.name LIKE %s OR g.email LIKE %s OR g.phone LIKE %s )",
				$b,
				$g,
				$status,
				$status,
				$unit,
				$unit,
				$prop,
				$prop,
				$from,
				$from,
				$to,
				$to,
				$search,
				$like,
				$like,
				$like,
				$like
			)
		);

		$rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT b.*, g.name AS guest_name, g.email AS guest_email, g.phone AS guest_phone
				 FROM %i b LEFT JOIN %i g ON g.id = b.guest_id
				 WHERE ( %s = '' OR b.status = %s )
				   AND ( %d = 0 OR b.unit_id = %d )
				   AND ( %d = 0 OR b.property_id = %d )
				   AND ( %s = '' OR b.date_to > %s )
				   AND ( %s = '' OR b.date_from < %s )
				   AND ( %s = '' OR b.code LIKE %s OR g.name LIKE %s OR g.email LIKE %s OR g.phone LIKE %s )
				 ORDER BY b.id DESC LIMIT %d OFFSET %d",
				$b,
				$g,
				$status,
				$status,
				$unit,
				$unit,
				$prop,
				$prop,
				$from,
				$from,
				$to,
				$to,
				$search,
				$like,
				$like,
				$like,
				$like,
				(int) $args['limit'],
				(int) $args['offset']
			),
			ARRAY_A
		);
		// phpcs:enable

		return array(
			'rows'  => $rows,
			'total' => $total,
		);
	}

	/**
	 * Egységszintű zár a túlfoglalás ellen.
	 *
	 * MySQL/MariaDB alatt GET_LOCK, ahol az nem létezik (például SQLite-os
	 * WordPress Playground), ott egy wp_options sor beszúrása, ami szintén atomi,
	 * mert az option_name egyedi kulcs.
	 *
	 * @param string $lock Zár neve.
	 * @return bool Sikerült-e megszerezni.
	 */
	private static function acquire_lock( $lock ) {
		global $wpdb;
		// Ahol a GET_LOCK nem létezik, ne kerüljön hibaüzenet a kimenetbe.
		$suppress = $wpdb->suppress_errors( true );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$got = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) );
		// phpcs:enable
		$wpdb->suppress_errors( $suppress );
		if ( '1' === (string) $got ) {
			self::$lock_mode[ $lock ] = 'mysql';
			return true;
		}
		if ( '0' === (string) $got ) {
			// A zár létezik, csak foglalt.
			return false;
		}

		$key = $lock . '_lock';
		for ( $i = 0; $i < 10; $i++ ) {
			if ( add_option( $key, time(), '', 'no' ) ) {
				self::$lock_mode[ $lock ] = 'option';
				return true;
			}
			// Beragadt zár (például megszakadt kérés) fél perc után felszabadul.
			if ( (int) get_option( $key ) < time() - 30 ) {
				delete_option( $key );
				continue;
			}
			usleep( 300000 );
		}
		return false;
	}

	/**
	 * Zár feloldása.
	 *
	 * @param string $lock Zár neve.
	 * @return void
	 */
	private static function release_lock( $lock ) {
		global $wpdb;
		$mode = self::$lock_mode[ $lock ] ?? '';
		unset( self::$lock_mode[ $lock ] );
		if ( 'mysql' === $mode ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
			// phpcs:enable
		} elseif ( 'option' === $mode ) {
			delete_option( $lock . '_lock' );
		}
	}

	/**
	 * Foglalás létrehozása ütközésvédelemmel.
	 *
	 * MySQL GET_LOCK-kal védjük az egységet, hogy két egyidejű foglalás
	 * ne kaphassa meg ugyanazt az időszakot (túlfoglalás-védelem).
	 *
	 * @param array $data unit_id, date_from, date_to, adults, child_ages, guest{}, services{}, coupon_code, qty, status, source, guest_note, arrival_time.
	 * @return array|WP_Error A létrehozott foglalás.
	 */
	public static function create( array $data ) {
		global $wpdb;

		$unit = LITIBL_Unit::get( (int) ( $data['unit_id'] ?? 0 ) );
		if ( ! $unit ) {
			return new WP_Error( 'litibl_unit', __( 'A választott szállás nem található.', 'liti-booking-lite' ) );
		}

		$from = litibl_date( $data['date_from'] ?? '' );
		$to   = litibl_date( $data['date_to'] ?? '' );
		if ( ! $from || ! $to ) {
			return new WP_Error( 'litibl_dates', __( 'Érvénytelen dátum.', 'liti-booking-lite' ) );
		}

		$qty        = max( 1, (int) ( $data['qty'] ?? 1 ) );
		$adults     = max( 1, (int) ( $data['adults'] ?? 1 ) );
		$child_ages = array_map( 'intval', (array) ( $data['child_ages'] ?? array() ) );
		$manual     = ! empty( $data['manual'] );

		if ( ! $manual ) {
			$rules = LITIBL_Availability::check_rules( $unit, $from, $to );
			if ( true !== $rules ) {
				return new WP_Error( 'litibl_rules', $rules );
			}
			$persons = $adults + count( $child_ages );
			if ( LITIBL_Unit::capacity( $unit ) * $qty < $persons ) {
				return new WP_Error( 'litibl_capacity', __( 'A megadott létszám meghaladja a szállás férőhelyeit.', 'liti-booking-lite' ) );
			}
		}

		// Árkalkuláció.
		$quote = LITIBL_Pricing::quote( $unit, $from, $to, $adults, $child_ages, (array) ( $data['services'] ?? array() ), (string) ( $data['coupon_code'] ?? '' ), $qty );
		if ( is_wp_error( $quote ) ) {
			return $quote;
		}
		if ( ! $manual && $quote['rate_min_nights'] > $quote['nights'] ) {
			/* translators: %d: éjszakák */
			return new WP_Error( 'litibl_min_nights', sprintf( __( 'Erre az időszakra legalább %d éjszakát kell foglalni.', 'liti-booking-lite' ), $quote['rate_min_nights'] ) );
		}

		// Kézi felülírt ár.
		if ( $manual && isset( $data['total_override'] ) && '' !== $data['total_override'] ) {
			$quote['total'] = (float) $data['total_override'];
		}

		// --- Zárolás és ütközés-ellenőrzés ---
		$lock = 'litibl_unit_' . (int) $unit['id'];
		if ( ! self::acquire_lock( $lock ) ) {
			return new WP_Error( 'litibl_lock', __( 'A rendszer épp egy másik foglalást dolgoz fel. Kérjük, próbálja újra pár másodperc múlva.', 'liti-booking-lite' ) );
		}

		$free = LITIBL_Availability::is_free( $unit, $from, $to, $qty );
		if ( ! $free && ! $manual ) {
			self::release_lock( $lock );
			return new WP_Error( 'litibl_conflict', __( 'Sajnáljuk, ezt az időszakot épp most foglalta le valaki más.', 'liti-booking-lite' ) );
		}

		// Vendég.
		$guest_id = 0;
		if ( ! empty( $data['guest'] ) && is_array( $data['guest'] ) ) {
			$guest_id = LITIBL_Guest::find_or_create( $data['guest'] );
		}

		$status = isset( $data['status'] ) && array_key_exists( $data['status'], litibl_statuses() )
			? $data['status']
			: ( litibl_setting( 'auto_confirm', 0 ) ? 'confirmed' : litibl_setting( 'default_status', 'pending' ) );

		$hold    = (int) litibl_setting( 'hold_hours', 48 );
		$expires = ( 'pending' === $status && $hold > 0 ) ? gmdate( 'Y-m-d H:i:s', time() + $hold * HOUR_IN_SECONDS ) : null;

		$row = array(
			'code'                => '',
			'property_id'         => (int) $unit['property_id'],
			'unit_id'             => (int) $unit['id'],
			'qty'                 => $qty,
			'status'              => $status,
			'date_from'           => $from,
			'date_to'             => $to,
			'nights'              => $quote['nights'],
			'adults'              => $adults,
			'children'            => count( $child_ages ),
			'child_ages'          => implode( ',', $child_ages ),
			'guest_id'            => $guest_id,
			'source'              => sanitize_key( $data['source'] ?? 'direct' ),
			'channel'             => sanitize_text_field( $data['channel'] ?? '' ),
			'accommodation_total' => $quote['accommodation_total'],
			'extras_total'        => $quote['extras_total'],
			'cleaning_fee'        => $quote['cleaning_fee'],
			'ifa_total'           => $quote['ifa_total'],
			'discount_total'      => $quote['discount_total'],
			'coupon_code'         => $quote['coupon_code'],
			'total'               => $quote['total'],
			'deposit_due'         => $quote['deposit_due'],
			'currency'            => $quote['currency'],
			'breakdown'           => litibl_json( $quote ),
			'guest_note'          => sanitize_textarea_field( $data['guest_note'] ?? '' ),
			'admin_note'          => sanitize_textarea_field( $data['admin_note'] ?? '' ),
			'arrival_time'        => sanitize_text_field( $data['arrival_time'] ?? '' ),
			'payment_method'      => sanitize_key( $data['payment_method'] ?? '' ),
			'billing'             => litibl_json( array_merge( (array) ( $data['billing'] ?? array() ), array( 'consent' => (array) ( $data['consent'] ?? array() ) ) ) ),
			'portal_token'        => litibl_token( 32 ),
			'external_uid'        => sanitize_text_field( $data['external_uid'] ?? '' ),
			'expires_at'          => $expires,
			'created_at'          => current_time( 'mysql' ),
			'updated_at'          => current_time( 'mysql' ),
		);

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$ok = $wpdb->insert( litibl_table( 'bookings' ), $row );
		$id = (int) $wpdb->insert_id;
		if ( $ok && $id ) {
			$wpdb->update( litibl_table( 'bookings' ), array( 'code' => litibl_booking_code( $id ) ), array( 'id' => $id ) );
			foreach ( $quote['extra_rows'] as $extra ) {
				$wpdb->insert(
					litibl_table( 'booking_services' ),
					array(
						'booking_id' => $id,
						'service_id' => $extra['service_id'],
						'name'       => $extra['name'],
						'qty'        => $extra['qty'],
						'unit_price' => $extra['unit_price'],
						'total'      => $extra['total'],
					)
				);
			}
			if ( $quote['coupon_code'] ) {
				LITIBL_Coupon::mark_used( $quote['coupon_code'] );
			}
		}
		// phpcs:enable
		self::release_lock( $lock );

		if ( ! $ok || ! $id ) {
			return new WP_Error( 'litibl_db', __( 'A foglalás mentése nem sikerült.', 'liti-booking-lite' ) );
		}

		$booking = self::get( $id );
		LITIBL_Logger::log( 'booking_created', $booking['code'] . ' · ' . $from . '→' . $to, $id );

		/**
		 * Új foglalás jött létre.
		 */
		do_action( 'litibl_booking_created', $booking );

		return $booking;
	}

	/**
	 * Státuszváltás.
	 *
	 * @param int    $id     Foglalás.
	 * @param string $status Új státusz.
	 * @param bool   $notify E-mail küldése a vendégnek.
	 * @return bool
	 */
	public static function set_status( $id, $status, $notify = false ) {
		global $wpdb;
		if ( ! array_key_exists( $status, litibl_statuses() ) ) {
			return false;
		}
		$booking = self::get( $id );
		if ( ! $booking || $booking['status'] === $status ) {
			return false;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			litibl_table( 'bookings' ),
			array(
				'status'     => $status,
				'expires_at' => null,
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => (int) $id )
		);
		// phpcs:enable

		LITIBL_Logger::log( 'status_changed', $booking['status'] . ' → ' . $status, $id );
		$booking = self::get( $id );

		/**
		 * Foglalás státusza megváltozott.
		 *
		 * @param array  $booking Foglalás.
		 * @param string $status  Új státusz.
		 */
		do_action( 'litibl_status_changed', $booking, $status, $notify );

		return true;
	}

	/**
	 * Foglalás mezőinek frissítése.
	 *
	 * @param int   $id   Foglalás.
	 * @param array $data Mezők.
	 * @return bool
	 */
	public static function update( $id, array $data ) {
		global $wpdb;
		$data['updated_at'] = current_time( 'mysql' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return false !== $wpdb->update( litibl_table( 'bookings' ), $data, array( 'id' => (int) $id ) );
	}

	/**
	 * Fizetés rögzítése.
	 *
	 * @param int    $booking_id Foglalás.
	 * @param float  $amount     Összeg.
	 * @param string $method     Mód.
	 * @param string $note       Megjegyzés.
	 * @return int Payment ID.
	 */
	public static function add_payment( $booking_id, $amount, $method = 'transfer', $note = '' ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			litibl_table( 'payments' ),
			array(
				'booking_id' => (int) $booking_id,
				'amount'     => (float) $amount,
				'method'     => sanitize_key( $method ),
				'status'     => 'done',
				'note'       => sanitize_text_field( $note ),
				'paid_at'    => current_time( 'mysql' ),
				'created_at' => current_time( 'mysql' ),
			)
		);
		$payment_id = (int) $wpdb->insert_id;
		// phpcs:enable

		LITIBL_Logger::log( 'payment_added', litibl_price( $amount ) . ' (' . $method . ')', $booking_id );

		// Automatikus státusz-emelés a befizetett összeg alapján.
		$booking = self::get( $booking_id );
		if ( $booking && in_array( $booking['status'], array( 'pending', 'await_pay', 'deposit_paid', 'confirmed' ), true ) ) {
			$paid = self::paid_total( $booking_id );
			if ( $paid >= (float) $booking['total'] && (float) $booking['total'] > 0 ) {
				self::set_status( $booking_id, 'paid', true );
			} elseif ( $paid >= (float) $booking['deposit_due'] && (float) $booking['deposit_due'] > 0 && in_array( $booking['status'], array( 'pending', 'await_pay' ), true ) ) {
				self::set_status( $booking_id, 'deposit_paid', true );
			}
		}

		do_action( 'litibl_payment_added', $booking_id, $payment_id, (float) $amount, $method );
		return $payment_id;
	}

	/**
	 * Befizetett összeg.
	 *
	 * @param int $booking_id Foglalás.
	 * @return float
	 */
	public static function paid_total( $booking_id ) {
		global $wpdb;
		$t = litibl_table( 'payments' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM %i WHERE booking_id = %d AND status = 'done'", $t, (int) $booking_id ) );
		// phpcs:enable
	}

	/**
	 * Fizetések listája.
	 *
	 * @param int $booking_id Foglalás.
	 * @return array
	 */
	public static function payments( $booking_id ) {
		global $wpdb;
		$t = litibl_table( 'payments' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE booking_id = %d ORDER BY id ASC", $t, (int) $booking_id ), ARRAY_A );
		// phpcs:enable
	}

	/**
	 * Extra szolgáltatások egy foglaláshoz.
	 *
	 * @param int $booking_id Foglalás.
	 * @return array
	 */
	public static function services( $booking_id ) {
		global $wpdb;
		$t = litibl_table( 'booking_services' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE booking_id = %d ORDER BY id ASC", $t, (int) $booking_id ), ARRAY_A );
		// phpcs:enable
	}

	/**
	 * Lejárt függő foglalások lezárása (cron).
	 *
	 * @return int Lezártak száma.
	 */
	public static function expire_pending() {
		global $wpdb;
		$t = litibl_table( 'bookings' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id FROM %i WHERE status IN ('pending','await_pay') AND expires_at IS NOT NULL AND expires_at < %s",
				$t,
				current_time( 'mysql' )
			),
			ARRAY_A
		);
		// phpcs:enable
		foreach ( $rows as $row ) {
			self::set_status( (int) $row['id'], 'expired', true );
		}
		return count( $rows );
	}
}
