<?php
/**
 * Admin űrlap-műveletek (admin-post).
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Admin_Actions
 */
class LITIBL_Admin_Actions {

	/**
	 * Hookok.
	 *
	 * @return void
	 */
	public static function init() {
		$actions = array(
			'litibl_save_property' => 'save_property',
			'litibl_save_unit'     => 'save_unit',
			'litibl_save_rate'     => 'save_rate',
			'litibl_delete_rate'   => 'delete_rate',
			'litibl_save_service'  => 'save_service',
			'litibl_save_coupon'   => 'save_coupon',
			'litibl_save_feed'     => 'save_feed',
			'litibl_sync_feed'     => 'sync_feed',
			'litibl_save_booking'  => 'save_booking',
			'litibl_add_payment'   => 'add_payment',
			'litibl_save_closure'  => 'save_closure',
			'litibl_save_settings' => 'save_settings',
			'litibl_save_emails'   => 'save_emails',
			'litibl_test_email'    => 'test_email',
			'litibl_modules'       => 'modules',
			'litibl_ifa_csv'       => 'ifa_csv',
			'litibl_save_guest'    => 'save_guest',
		);
		foreach ( $actions as $action => $method ) {
			add_action( 'admin_post_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Közös jogosultság-ellenőrzés. A nonce-t minden kezelő maga ellenőrzi (check_admin_referer), közvetlenül ez előtt.
	 *
	 * @return void
	 */
	protected static function guard() {
		if ( ! current_user_can( litibl_cap() ) ) {
			wp_die( esc_html__( 'Nincs jogosultságod.', 'liti-booking-lite' ) );
		}
	}

	/**
	 * Szálláshely mentése.
	 *
	 * @return void
	 */
	public static function save_property() {
		check_admin_referer( 'litibl_save_property' );
		self::guard();
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$id = absint( wp_unslash( $_POST['id'] ?? 0 ) );


		$settings = array(
			'house_rules'      => sanitize_textarea_field( wp_unslash( $_POST['house_rules'] ?? '' ) ),
			'cancel_policy'    => sanitize_textarea_field( wp_unslash( $_POST['cancel_policy'] ?? '' ) ),
			'ifa_mode'         => in_array( sanitize_key( wp_unslash( $_POST['ifa_mode'] ?? '' ) ), array( 'none', 'fix', 'percent' ), true ) ? sanitize_key( wp_unslash( $_POST['ifa_mode'] ) ) : 'fix',
			'ifa_amount'       => (float) str_replace( ',', '.', (string) ( $_POST['ifa_amount'] ?? 0 ) ),
			'ifa_exempt_age'   => absint( wp_unslash( $_POST['ifa_exempt_age'] ?? 18 ) ),
			'longstay_nights'  => absint( wp_unslash( $_POST['longstay_nights'] ?? 0 ) ),
			'longstay_percent' => (float) str_replace( ',', '.', (string) ( $_POST['longstay_percent'] ?? 0 ) ),
			'child_bands'      => self::parse_child_bands( sanitize_textarea_field( wp_unslash( $_POST['child_bands'] ?? '' ) ) ),
		);

		$data = array(
			'name'          => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'type'          => sanitize_key( $_POST['type'] ?? 'vendeghaz' ),
			'short_desc'    => sanitize_textarea_field( wp_unslash( $_POST['short_desc'] ?? '' ) ),
			'address'       => sanitize_text_field( wp_unslash( $_POST['address'] ?? '' ) ),
			'city'          => sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) ),
			'zip'           => sanitize_text_field( wp_unslash( $_POST['zip'] ?? '' ) ),
			'lat'           => sanitize_text_field( wp_unslash( $_POST['lat'] ?? '' ) ),
			'lng'           => sanitize_text_field( wp_unslash( $_POST['lng'] ?? '' ) ),
			'phone'         => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
			'email'         => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
			'ntak_id'       => sanitize_text_field( wp_unslash( $_POST['ntak_id'] ?? '' ) ),
			'checkin_time'  => sanitize_text_field( wp_unslash( $_POST['checkin_time'] ?? '14:00' ) ),
			'checkout_time' => sanitize_text_field( wp_unslash( $_POST['checkout_time'] ?? '10:00' ) ),
			'settings'      => $settings,
		);
		// phpcs:enable

		if ( '' === $data['name'] ) {
			LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-properties' ), __( 'A szálláshely neve kötelező.', 'liti-booking-lite' ), 'error' );
		}

		$id = LITIBL_Property::save( $data, $id );
		LITIBL_Logger::log( 'property_saved', $data['name'] );
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-properties&property=' . $id ), __( 'Szálláshely mentve.', 'liti-booking-lite' ) );
	}

	/**
	 * Gyereksávok értelmezése („0-2: 100, 3-6: 50” formátum soronként: max_kor:százalék).
	 *
	 * @param string $raw Nyers.
	 * @return array
	 */
	protected static function parse_child_bands( $raw ) {
		$bands = array();
		foreach ( preg_split( '/[\n,]+/', $raw ) as $piece ) {
			if ( preg_match( '/(\d+)\s*[:=]\s*(\d+)/', $piece, $m ) ) {
				$bands[] = array(
					'to_age'  => (int) $m[1],
					'percent' => min( 100, (int) $m[2] ),
				);
			}
		}
		usort( $bands, fn( $a, $b ) => $a['to_age'] <=> $b['to_age'] );
		return $bands;
	}

	/**
	 * Szállásegység mentése.
	 *
	 * @return void
	 */
	public static function save_unit() {
		check_admin_referer( 'litibl_save_unit' );
		self::guard();
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$id          = absint( wp_unslash( $_POST['id'] ?? 0 ) );
		$property_id = absint( wp_unslash( $_POST['property_id'] ?? 0 ) );


		$arrival = '';
		foreach ( array_map( 'absint', (array) wp_unslash( $_POST['arrival_days'] ?? array() ) ) as $d ) {
			$d = (int) $d;
			if ( $d >= 1 && $d <= 7 ) {
				$arrival .= $d;
			}
		}
		if ( 7 === strlen( $arrival ) ) {
			$arrival = ''; // Mind engedélyezett = nincs korlát.
		}

		$settings = array(
			'image_id'      => absint( wp_unslash( $_POST['image_id'] ?? 0 ) ),
			'min_lead_days' => absint( wp_unslash( $_POST['min_lead_days'] ?? 0 ) ),
			'max_lead_days' => absint( wp_unslash( $_POST['max_lead_days'] ?? 0 ) ),
		);

		$data = array(
			'property_id'      => $property_id,
			'name'             => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'type'             => sanitize_key( $_POST['type'] ?? 'apartman' ),
			'status'           => isset( $_POST['active'] ) ? 'active' : 'inactive',
			'quantity'         => max( 1, absint( wp_unslash( $_POST['quantity'] ?? 1 ) ) ),
			'base_capacity'    => max( 1, absint( wp_unslash( $_POST['base_capacity'] ?? 2 ) ) ),
			'max_adults'       => max( 1, absint( wp_unslash( $_POST['max_adults'] ?? 2 ) ) ),
			'max_children'     => absint( wp_unslash( $_POST['max_children'] ?? 0 ) ),
			'extra_beds'       => absint( wp_unslash( $_POST['extra_beds'] ?? 0 ) ),
			'area'             => sanitize_text_field( wp_unslash( $_POST['area'] ?? '' ) ),
			'description'      => sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ),
			'base_price'       => (float) str_replace( ',', '.', (string) ( $_POST['base_price'] ?? 0 ) ),
			'price_mode'       => 'person' === sanitize_key( wp_unslash( $_POST['price_mode'] ?? '' ) ) ? 'person' : 'unit',
			'included_persons' => absint( wp_unslash( $_POST['included_persons'] ?? 0 ) ),
			'extra_person_fee' => (float) str_replace( ',', '.', (string) ( $_POST['extra_person_fee'] ?? 0 ) ),
			'cleaning_fee'     => (float) str_replace( ',', '.', (string) ( $_POST['cleaning_fee'] ?? 0 ) ),
			'deposit_type'     => in_array( sanitize_key( wp_unslash( $_POST['deposit_type'] ?? '' ) ), array( 'none', 'percent', 'fixed', 'first_night' ), true ) ? sanitize_key( wp_unslash( $_POST['deposit_type'] ) ) : 'none',
			'deposit_value'    => (float) str_replace( ',', '.', (string) ( $_POST['deposit_value'] ?? 0 ) ),
			'min_nights'       => max( 1, absint( wp_unslash( $_POST['min_nights'] ?? 1 ) ) ),
			'max_nights'       => absint( wp_unslash( $_POST['max_nights'] ?? 0 ) ),
			'buffer_days'      => absint( wp_unslash( $_POST['buffer_days'] ?? 0 ) ),
			'arrival_days'     => $arrival,
			'settings'         => $settings,
		);
		// phpcs:enable

		if ( '' === $data['name'] || ! $property_id ) {
			LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-properties' ), __( 'A szállásegység neve és szálláshelye kötelező.', 'liti-booking-lite' ), 'error' );
		}

		$id = LITIBL_Unit::save( $data, $id );
		LITIBL_Logger::log( 'unit_saved', $data['name'] );
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-properties&property=' . $property_id ), __( 'Szállásegység mentve.', 'liti-booking-lite' ) );
	}

	/**
	 * Árszabás mentése.
	 *
	 * @return void
	 */
	public static function save_rate() {
		check_admin_referer( 'litibl_save_rate' );
		self::guard();
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$data = array(
			'property_id'   => absint( wp_unslash( $_POST['property_id'] ?? 0 ) ),
			'unit_id'       => absint( wp_unslash( $_POST['unit_id'] ?? 0 ) ),
			'name'          => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'date_from'     => litibl_date( sanitize_text_field( wp_unslash( $_POST['date_from'] ?? '' ) ) ),
			'date_to'       => litibl_date( sanitize_text_field( wp_unslash( $_POST['date_to'] ?? '' ) ) ),
			'price'         => (float) str_replace( ',', '.', (string) ( $_POST['price'] ?? 0 ) ),
			'weekend_price' => (float) str_replace( ',', '.', (string) ( $_POST['weekend_price'] ?? 0 ) ),
			'min_nights'    => absint( wp_unslash( $_POST['min_nights'] ?? 0 ) ),
			'priority'      => absint( wp_unslash( $_POST['priority'] ?? 10 ) ),
			'active'        => 1,
		);
		$id = absint( wp_unslash( $_POST['id'] ?? 0 ) );
		// phpcs:enable

		if ( ! $data['date_from'] || ! $data['date_to'] || $data['date_to'] < $data['date_from'] ) {
			LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-pricing' ), __( 'Érvénytelen időszak.', 'liti-booking-lite' ), 'error' );
		}

		LITIBL_Rate::save( $data, $id );
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-pricing' ), __( 'Árszabás mentve.', 'liti-booking-lite' ) );
	}

	/**
	 * Árszabás törlése.
	 *
	 * @return void
	 */
	public static function delete_rate() {
		check_admin_referer( 'litibl_delete_rate' );
		self::guard();
		global $wpdb;
		$id = absint( wp_unslash( $_GET['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( litibl_table( 'rates' ), array( 'id' => $id ), array( '%d' ) );
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-pricing' ), __( 'Árszabás törölve.', 'liti-booking-lite' ) );
	}

	/**
	 * Extra szolgáltatás mentése.
	 *
	 * @return void
	 */
	public static function save_service() {
		check_admin_referer( 'litibl_save_service' );
		self::guard();
		global $wpdb;
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$data = array(
			'property_id' => absint( wp_unslash( $_POST['property_id'] ?? 0 ) ),
			'name'        => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'description' => sanitize_text_field( wp_unslash( $_POST['description'] ?? '' ) ),
			'price'       => (float) str_replace( ',', '.', (string) ( $_POST['price'] ?? 0 ) ),
			'price_type'  => in_array( sanitize_key( wp_unslash( $_POST['price_type'] ?? '' ) ), array( 'once', 'per_night', 'per_person', 'per_person_night' ), true ) ? sanitize_key( wp_unslash( $_POST['price_type'] ) ) : 'once',
			'max_qty'     => max( 1, absint( wp_unslash( $_POST['max_qty'] ?? 1 ) ) ),
			'active'      => isset( $_POST['active'] ) ? 1 : 0,
		);
		$id = absint( wp_unslash( $_POST['id'] ?? 0 ) );
		// phpcs:enable

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		if ( $id ) {
			$wpdb->update( litibl_table( 'services' ), $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( litibl_table( 'services' ), $data );
		}
		// phpcs:enable
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-pricing&tab=services' ), __( 'Szolgáltatás mentve.', 'liti-booking-lite' ) );
	}

	/**
	 * Kupon mentése.
	 *
	 * @return void
	 */
	public static function save_coupon() {
		check_admin_referer( 'litibl_save_coupon' );
		self::guard();
		global $wpdb;
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$data = array(
			'code'       => strtoupper( sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) ) ),
			'type'       => 'fixed' === sanitize_key( wp_unslash( $_POST['type'] ?? '' ) ) ? 'fixed' : 'percent',
			'amount'     => (float) str_replace( ',', '.', (string) ( $_POST['amount'] ?? 0 ) ),
			'valid_from' => litibl_date( sanitize_text_field( wp_unslash( $_POST['valid_from'] ?? '' ) ) ) ?: null,
			'valid_to'   => litibl_date( sanitize_text_field( wp_unslash( $_POST['valid_to'] ?? '' ) ) ) ?: null,
			'min_nights' => absint( wp_unslash( $_POST['min_nights'] ?? 0 ) ),
			'min_total'  => (float) str_replace( ',', '.', (string) ( $_POST['min_total'] ?? 0 ) ),
			'max_uses'   => absint( wp_unslash( $_POST['max_uses'] ?? 0 ) ),
			'unit_id'    => absint( wp_unslash( $_POST['unit_id'] ?? 0 ) ),
			'active'     => isset( $_POST['active'] ) ? 1 : 0,
		);
		$id = absint( wp_unslash( $_POST['id'] ?? 0 ) );
		// phpcs:enable

		if ( '' === $data['code'] ) {
			LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-pricing&tab=coupons' ), __( 'A kuponkód kötelező.', 'liti-booking-lite' ), 'error' );
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		if ( $id ) {
			$wpdb->update( litibl_table( 'coupons' ), $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( litibl_table( 'coupons' ), $data );
		}
		// phpcs:enable
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-pricing&tab=coupons' ), __( 'Kupon mentve.', 'liti-booking-lite' ) );
	}

	/**
	 * Külső iCal feed mentése.
	 *
	 * @return void
	 */
	public static function save_feed() {
		check_admin_referer( 'litibl_save_feed' );
		self::guard();
		global $wpdb;
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$data = array(
			'unit_id' => absint( wp_unslash( $_POST['unit_id'] ?? 0 ) ),
			'label'   => sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) ),
			'url'     => esc_url_raw( wp_unslash( $_POST['url'] ?? '' ) ),
			'active'  => isset( $_POST['active'] ) ? 1 : 0,
		);
		$id     = absint( wp_unslash( $_POST['id'] ?? 0 ) );
		$delete = ! empty( $_POST['delete'] );
		// phpcs:enable

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		if ( $delete && $id ) {
			$wpdb->delete( litibl_table( 'ical_feeds' ), array( 'id' => $id ), array( '%d' ) );
			LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-properties&property=' . absint( wp_unslash( $_POST['property_id'] ?? 0 ) ) ), __( 'Naptárkapcsolat törölve.', 'liti-booking-lite' ) );
		}
		if ( ! $data['unit_id'] || ! $data['url'] ) {
			LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-properties' ), __( 'Az egység és az iCal URL kötelező.', 'liti-booking-lite' ), 'error' );
		}
		if ( $id ) {
			$wpdb->update( litibl_table( 'ical_feeds' ), $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( litibl_table( 'ical_feeds' ), $data );
		}
		// phpcs:enable
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-properties&property=' . absint( wp_unslash( $_POST['property_id'] ?? 0 ) ) ), __( 'Naptárkapcsolat mentve.', 'liti-booking-lite' ) );
	}

	/**
	 * Feed kézi szinkronja.
	 *
	 * @return void
	 */
	public static function sync_feed() {
		check_admin_referer( 'litibl_sync_feed' );
		self::guard();
		global $wpdb;
		$id = absint( wp_unslash( $_GET['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$t  = litibl_table( 'ical_feeds' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$feed = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $t, $id ), ARRAY_A );
		// phpcs:enable
		if ( $feed ) {
			$result = LITIBL_Ical::sync_feed( $feed );
			$msg    = $result['error']
				? __( 'Szinkronhiba: ', 'liti-booking-lite' ) . $result['error']
				/* translators: 1: importált, 2: törölt */
				: sprintf( __( 'Szinkron kész — %1$d importálva, %2$d törölve.', 'liti-booking-lite' ), $result['imported'], $result['removed'] );
			LITIBL_Admin::back( wp_get_referer() ?: admin_url( 'admin.php?page=litibl-properties' ), $msg, $result['error'] ? 'error' : 'success' );
		}
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-properties' ), __( 'A feed nem található.', 'liti-booking-lite' ), 'error' );
	}

	/**
	 * Foglalás adminból mentése (státusz, jegyzet, dátum).
	 *
	 * @return void
	 */
	public static function save_booking() {
		check_admin_referer( 'litibl_save_booking' );
		self::guard();
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$id      = absint( wp_unslash( $_POST['id'] ?? 0 ) );
		$booking = LITIBL_Booking::get( $id );
		if ( ! $booking ) {
			LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-bookings' ), __( 'A foglalás nem található.', 'liti-booking-lite' ), 'error' );
		}

		$status  = sanitize_key( $_POST['status'] ?? $booking['status'] );
		$notify  = ! empty( $_POST['notify'] );
		$from    = litibl_date( sanitize_text_field( wp_unslash( $_POST['date_from'] ?? '' ) ) ) ?: $booking['date_from'];
		$to      = litibl_date( sanitize_text_field( wp_unslash( $_POST['date_to'] ?? '' ) ) ) ?: $booking['date_to'];
		$unit_id = (int) ( $_POST['unit_id'] ?? $booking['unit_id'] );
		// phpcs:enable

		// Dátum/egység módosítás ütközés-ellenőrzéssel.
		if ( $from !== $booking['date_from'] || $to !== $booking['date_to'] || $unit_id !== (int) $booking['unit_id'] ) {
			$unit = LITIBL_Unit::get( $unit_id );
			if ( $unit && in_array( $status, litibl_blocking_statuses(), true ) && ! LITIBL_Availability::is_free( $unit, $from, $to, (int) $booking['qty'], $id ) ) {
				LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-bookings&booking=' . $id ), __( 'A módosítás ütközne egy másik foglalással.', 'liti-booking-lite' ), 'error' );
			}
			LITIBL_Booking::update(
				$id,
				array(
					'date_from' => $from,
					'date_to'   => $to,
					'unit_id'   => $unit_id,
					'nights'    => litibl_nights( $from, $to ),
				)
			);
			LITIBL_Logger::log( 'booking_moved', $from . '→' . $to . ' (egység #' . $unit_id . ')', $id );
		}

		LITIBL_Booking::update(
			$id,
			array(
				'admin_note'   => sanitize_textarea_field( wp_unslash( $_POST['admin_note'] ?? '' ) ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'arrival_time' => sanitize_text_field( wp_unslash( $_POST['arrival_time'] ?? '' ) ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			)
		);

		if ( $status !== $booking['status'] ) {
			LITIBL_Booking::set_status( $id, $status, $notify );
		}

		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-bookings&booking=' . $id ), __( 'Foglalás mentve.', 'liti-booking-lite' ) );
	}

	/**
	 * Fizetés rögzítése.
	 *
	 * @return void
	 */
	public static function add_payment() {
		check_admin_referer( 'litibl_add_payment' );
		self::guard();
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$booking_id = absint( wp_unslash( $_POST['booking_id'] ?? 0 ) );
		$amount     = (float) str_replace( array( ' ', ',' ), array( '', '.' ), (string) ( $_POST['amount'] ?? 0 ) );
		$method     = sanitize_key( $_POST['method'] ?? 'transfer' );
		$note       = sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) );
		// phpcs:enable

		if ( $booking_id && $amount > 0 ) {
			LITIBL_Booking::add_payment( $booking_id, $amount, $method, $note );
			LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-bookings&booking=' . $booking_id ), __( 'Fizetés rögzítve.', 'liti-booking-lite' ) );
		}
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-bookings&booking=' . $booking_id ), __( 'Érvénytelen összeg.', 'liti-booking-lite' ), 'error' );
	}

	/**
	 * Lezárás (karbantartás / tulajdonosi használat) mentése.
	 *
	 * @return void
	 */
	public static function save_closure() {
		check_admin_referer( 'litibl_save_closure' );
		self::guard();
		global $wpdb;
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$delete = absint( wp_unslash( $_POST['delete'] ?? 0 ) );
		if ( $delete ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->delete( litibl_table( 'closures' ), array( 'id' => $delete ), array( '%d' ) );
			LITIBL_Admin::back( wp_get_referer() ?: admin_url( 'admin.php?page=litibl-calendar' ), __( 'Lezárás törölve.', 'liti-booking-lite' ) );
		}
		$data = array(
			'unit_id'   => absint( wp_unslash( $_POST['unit_id'] ?? 0 ) ),
			'date_from' => litibl_date( sanitize_text_field( wp_unslash( $_POST['date_from'] ?? '' ) ) ),
			'date_to'   => litibl_date( sanitize_text_field( wp_unslash( $_POST['date_to'] ?? '' ) ) ),
			'kind'      => in_array( sanitize_key( wp_unslash( $_POST['kind'] ?? '' ) ), array( 'closed', 'maintenance', 'owner' ), true ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : 'closed',
			'note'      => sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) ),
		);
		// phpcs:enable
		if ( ! $data['unit_id'] || ! $data['date_from'] || ! $data['date_to'] ) {
			LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-calendar' ), __( 'Hiányzó adat a lezáráshoz.', 'liti-booking-lite' ), 'error' );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert( litibl_table( 'closures' ), $data );
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-calendar' ), __( 'Időszak lezárva.', 'liti-booking-lite' ) );
	}

	/**
	 * Beállítások mentése.
	 *
	 * @return void
	 */
	public static function save_settings() {
		check_admin_referer( 'litibl_save_settings' );
		self::guard();
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		litibl_update_settings(
			array(
				'currency'         => strtoupper( substr( sanitize_text_field( wp_unslash( $_POST['currency'] ?? 'HUF' ) ), 0, 8 ) ),
				'booking_prefix'   => strtoupper( substr( sanitize_text_field( wp_unslash( $_POST['booking_prefix'] ?? 'LB' ) ), 0, 6 ) ),
				'auto_confirm'     => isset( $_POST['auto_confirm'] ) ? 1 : 0,
				'hold_hours'       => max( 0, absint( wp_unslash( $_POST['hold_hours'] ?? 48 ) ) ),
				'bank_owner'       => sanitize_text_field( wp_unslash( $_POST['bank_owner'] ?? '' ) ),
				'bank_name'        => sanitize_text_field( wp_unslash( $_POST['bank_name'] ?? '' ) ),
				'bank_account'     => sanitize_text_field( wp_unslash( $_POST['bank_account'] ?? '' ) ),
				'admin_email'      => sanitize_email( wp_unslash( $_POST['admin_email'] ?? '' ) ),
				'from_email'       => sanitize_email( wp_unslash( $_POST['from_email'] ?? '' ) ),
				'from_name'        => sanitize_text_field( wp_unslash( $_POST['from_name'] ?? '' ) ),
				'pre_arrival_days' => max( 1, absint( wp_unslash( $_POST['pre_arrival_days'] ?? 3 ) ) ),
				'send_thanks'      => isset( $_POST['send_thanks'] ) ? 1 : 0,
				'primary_color'    => sanitize_hex_color( wp_unslash( $_POST['primary_color'] ?? '#0a7c5c' ) ) ?: '#0a7c5c',
				'payment_methods'  => array_values( array_intersect( array_map( 'sanitize_key', (array) wp_unslash( $_POST['payment_methods'] ?? array() ) ), array_keys( litibl_guest_payment_methods() ) ) ),
				'terms_page'       => absint( $_POST['terms_page'] ?? 0 ),
				'privacy_page'     => absint( $_POST['privacy_page'] ?? 0 ),
				'ask_billing'      => isset( $_POST['ask_billing'] ) ? 1 : 0,
				'show_credit'      => isset( $_POST['show_credit'] ) ? 1 : 0,
			)
		);
		// phpcs:enable
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-settings' ), __( 'Beállítások mentve.', 'liti-booking-lite' ) );
	}

	/**
	 * E-mail sablonok mentése.
	 *
	 * @return void
	 */
	public static function save_emails() {
		check_admin_referer( 'litibl_save_emails' );
		self::guard();
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$raw   = (array) wp_unslash( $_POST['tpl'] ?? array() );
		$saved = array();
		foreach ( LITIBL_Emails::templates() as $key => $def ) {
			if ( isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ) {
				$saved[ $key ] = array(
					'subject' => sanitize_text_field( (string) ( $raw[ $key ]['subject'] ?? '' ) ),
					'body'    => sanitize_textarea_field( (string) ( $raw[ $key ]['body'] ?? '' ) ),
				);
			}
		}
		// phpcs:enable
		update_option( 'litibl_email_templates', $saved, false );
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-emails' ), __( 'Sablonok mentve.', 'liti-booking-lite' ) );
	}

	/**
	 * Teszt e-mail.
	 *
	 * @return void
	 */
	public static function test_email() {
		check_admin_referer( 'litibl_test_email' );
		self::guard();
		$to   = litibl_setting( 'admin_email', get_option( 'admin_email' ) );
		$sent = wp_mail( $to, __( 'Liti Booking teszt e-mail', 'liti-booking-lite' ), __( 'Ez egy teszt e-mail a Liti Booking bővítménytől. Ha ezt látod, az e-mail-küldés működik.', 'liti-booking-lite' ) );
		LITIBL_Admin::back(
			admin_url( 'admin.php?page=litibl-emails' ),
			$sent
				/* translators: %s: cím */
				? sprintf( __( 'Teszt e-mail elküldve ide: %s', 'liti-booking-lite' ), $to )
				: __( 'A küldés nem sikerült — ellenőrizd az SMTP-beállítást (pl. WP Mail SMTP bővítmény).', 'liti-booking-lite' ),
			$sent ? 'success' : 'error'
		);
	}

	/**
	 * Modulok ki/be kapcsolása.
	 *
	 * @return void
	 */
	public static function modules() {
		check_admin_referer( 'litibl_modules' );
		self::guard();
		$enabled  = array_map( 'sanitize_key', (array) wp_unslash( $_POST['modules'] ?? array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$disabled = array();
		foreach ( array_keys( LITIBL_Modules::built_in() ) as $key ) {
			if ( ! in_array( $key, $enabled, true ) ) {
				$disabled[] = $key;
			}
		}
		litibl_update_settings( array( 'disabled_modules' => $disabled ) );
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-modules' ), __( 'Modulok mentve.', 'liti-booking-lite' ) );
	}

	/**
	 * IFA CSV letöltése.
	 *
	 * @return void
	 */
	public static function ifa_csv() {
		check_admin_referer( 'litibl_ifa_csv' );
		self::guard();
		$ym = sanitize_text_field( wp_unslash( $_GET['ym'] ?? gmdate( 'Y-m' ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! preg_match( '/^\d{4}-\d{2}$/', $ym ) ) {
			$ym = gmdate( 'Y-m' );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="ifa-kimutatas-' . $ym . '.csv"' );
		echo LITIBL_Reports::ifa_csv( $ym ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	/**
	 * Vendég adatainak mentése.
	 *
	 * @return void
	 */
	public static function save_guest() {
		check_admin_referer( 'litibl_save_guest' );
		self::guard();
		global $wpdb;
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$id   = absint( wp_unslash( $_POST['id'] ?? 0 ) );
		$data = array(
			'name'         => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'email'        => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
			'phone'        => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
			'note'         => sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ),
			'vip'          => isset( $_POST['vip'] ) ? 1 : 0,
			'blacklist'    => isset( $_POST['blacklist'] ) ? 1 : 0,
			'marketing_ok' => isset( $_POST['marketing_ok'] ) ? 1 : 0,
		);
		// phpcs:enable
		if ( $id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( litibl_table( 'guests' ), $data, array( 'id' => $id ) );
		}
		LITIBL_Admin::back( admin_url( 'admin.php?page=litibl-guests&guest=' . $id ), __( 'Vendég mentve.', 'liti-booking-lite' ) );
	}
}
