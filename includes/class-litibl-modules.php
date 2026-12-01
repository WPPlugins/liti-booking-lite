<?php
/**
 * Modul-nyilvántartás: beépített ki/be kapcsolható funkciók + külön megvásárolható modulok.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Modules
 */
class LITIBL_Modules {

	/**
	 * Hookok.
	 *
	 * @return void
	 */
	public static function init() {
		// A külön telepített kiegészítő bővítmények itt regisztrálnak.
		do_action( 'litibl_register_modules' );
	}

	/**
	 * Beépített modulok (ki/be kapcsolhatók).
	 *
	 * @return array
	 */
	public static function built_in() {
		return array(
			'coupons'  => array(
				'label' => __( 'Kuponok és kedvezmények', 'liti-booking-lite' ),
				'desc'  => __( 'Fix összegű és százalékos kuponok, felhasználási korlátokkal.', 'liti-booking-lite' ),
				'icon'  => '🎟️',
			),
			'extras'   => array(
				'label' => __( 'Extra szolgáltatások', 'liti-booking-lite' ),
				'desc'  => __( 'Reggeli, kisállat, pótágy, kései távozás — a foglalási űrlapon választható.', 'liti-booking-lite' ),
				'icon'  => '🥐',
			),
			'portal'   => array(
				'label' => __( 'Vendégportál', 'liti-booking-lite' ),
				'desc'  => __( 'Jelszó nélküli, tokenes oldal a vendégnek: adatok, fizetés, lemondás.', 'liti-booking-lite' ),
				'icon'  => '🔑',
			),
			'ical'     => array(
				'label' => __( 'iCal naptárszinkron', 'liti-booking-lite' ),
				'desc'  => __( 'Kétirányú kapcsolat a Booking.com, Airbnb, Szállás.hu naptárakkal.', 'liti-booking-lite' ),
				'icon'  => '📅',
			),
			'ifa'      => array(
				'label' => __( 'Idegenforgalmi adó', 'liti-booking-lite' ),
				'desc'  => __( 'Fix vagy százalékos IFA, életkori mentességgel és havi kimutatással.', 'liti-booking-lite' ),
				'icon'  => '🧾',
			),
			'reports'  => array(
				'label' => __( 'Kimutatások', 'liti-booking-lite' ),
				'desc'  => __( 'Bevétel, kihasználtság, érkezők-távozók, IFA-riport CSV-exporttal.', 'liti-booking-lite' ),
				'icon'  => '📊',
			),
		);
	}

	/**
	 * Külön megvásárolható (később érkező) modulok.
	 *
	 * @return array
	 */
	public static function upcoming() {
		$upcoming = array(
			'simplepay'  => array( 'label' => 'OTP SimplePay online fizetés', 'icon' => '💳' ),
			'barion'     => array( 'label' => 'Barion online fizetés', 'icon' => '💳' ),
			'szamlazz'   => array( 'label' => 'Számlázz.hu integráció', 'icon' => '🧾' ),
			'billingo'   => array( 'label' => 'Billingo integráció', 'icon' => '🧾' ),
			'sms'        => array( 'label' => 'SMS- és WhatsApp-értesítések', 'icon' => '💬' ),
			'dynpricing' => array( 'label' => 'Dinamikus árazás (last minute, kihasználtság-alapú)', 'icon' => '📈' ),
			'cleaning'   => array( 'label' => 'Takarítási és üzemeltetési feladatlista', 'icon' => '🧹' ),
			'channels'   => array( 'label' => 'Közvetlen csatorna-API (Booking.com, Szállás.hu)', 'icon' => '🔗' ),
			'giftcard'   => array( 'label' => 'Ajándékutalványok', 'icon' => '🎁' ),
			'assistant'  => array( 'label' => 'Magyar nyelvű intelligens asszisztens', 'icon' => '🤖' ),
			'ntak'       => array( 'label' => 'NTAK / PMS connector', 'icon' => '🏛️' ),
		);
		return apply_filters( 'litibl_upcoming_modules', $upcoming );
	}

	/**
	 * Modul aktív-e?
	 *
	 * @param string $key Modul.
	 * @return bool
	 */
	public static function active( $key ) {
		$disabled = (array) litibl_setting( 'disabled_modules', array() );
		if ( in_array( $key, $disabled, true ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Telepített kiegészítő modulok (a külön bővítmények regisztrálják).
	 *
	 * @return array
	 */
	public static function installed_addons() {
		return apply_filters( 'litibl_installed_addons', array() );
	}
}
