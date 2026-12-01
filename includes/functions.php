<?php
/**
 * Segédfüggvények.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Beállítás olvasása.
 *
 * @param string $key     Kulcs.
 * @param mixed  $default Alapérték.
 * @return mixed
 */
function litibl_setting( $key, $default = '' ) {
	$s = get_option( 'litibl_settings', array() );
	if ( ! is_array( $s ) ) {
		$s = array();
	}
	return array_key_exists( $key, $s ) ? $s[ $key ] : $default;
}

/**
 * Beállítások mentése (merge).
 *
 * @param array $values Értékek.
 * @return void
 */
function litibl_update_settings( array $values ) {
	$s = get_option( 'litibl_settings', array() );
	if ( ! is_array( $s ) ) {
		$s = array();
	}
	update_option( 'litibl_settings', array_merge( $s, $values ), false );
}

/**
 * Tábla neve.
 *
 * @param string $which Rövid név.
 * @return string
 */
function litibl_table( $which ) {
	global $wpdb;
	return $wpdb->prefix . 'litibl_' . $which;
}

/**
 * JSON kódolás/dekódolás.
 *
 * @param mixed $value Érték.
 * @return string
 */
function litibl_json( $value ) {
	return wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
}

/**
 * JSON dekódolás tömbbe.
 *
 * @param mixed $json JSON vagy tömb.
 * @return array
 */
function litibl_unjson( $json ) {
	if ( is_array( $json ) ) {
		return $json;
	}
	$out = json_decode( (string) $json, true );
	return is_array( $out ) ? $out : array();
}

/**
 * Token.
 *
 * @param int $len Hossz.
 * @return string
 */
function litibl_token( $len = 24 ) {
	return substr( str_replace( array( '-', '_' ), '', wp_generate_password( $len * 2, false, false ) ), 0, $len );
}

/**
 * Dátum validálás (Y-m-d).
 *
 * @param string $date Dátum.
 * @return string Üres, ha érvénytelen.
 */
function litibl_date( $date ) {
	$date = trim( (string) $date );
	$d    = DateTime::createFromFormat( 'Y-m-d', $date );
	return ( $d && $d->format( 'Y-m-d' ) === $date ) ? $date : '';
}

/**
 * Éjszakák száma két dátum között.
 *
 * @param string $from Érkezés.
 * @param string $to   Távozás.
 * @return int
 */
function litibl_nights( $from, $to ) {
	$f = strtotime( $from );
	$t = strtotime( $to );
	if ( ! $f || ! $t || $t <= $f ) {
		return 0;
	}
	return (int) round( ( $t - $f ) / DAY_IN_SECONDS );
}

/**
 * Magyar dátumformátum.
 *
 * @param string $date Y-m-d.
 * @param bool   $dow  Nap nevével.
 * @return string
 */
function litibl_hu_date( $date, $dow = false ) {
	$ts = strtotime( $date );
	if ( ! $ts ) {
		return '—';
	}
	$out = date_i18n( 'Y. m. d.', $ts );
	if ( $dow ) {
		$out .= ' (' . date_i18n( 'D', $ts ) . ')';
	}
	return $out;
}

/**
 * Ár formázás (Ft).
 *
 * @param float  $amount   Összeg.
 * @param string $currency Pénznem.
 * @return string
 */
function litibl_price( $amount, $currency = '' ) {
	$currency = $currency ? $currency : litibl_setting( 'currency', 'HUF' );
	$decimals = 'HUF' === $currency ? 0 : 2;
	$num      = number_format( (float) $amount, $decimals, ',', ' ' );
	return 'HUF' === $currency ? $num . ' Ft' : $num . ' ' . $currency;
}

/**
 * Foglalási státuszok definíciója.
 *
 * @return array key => [label, color, blocks (foglal-e helyet), phase]
 */
function litibl_statuses() {
	$statuses = array(
		'inquiry'      => array( 'label' => __( 'Érdeklődés', 'liti-booking-lite' ), 'color' => '#8c8f94', 'blocks' => false ),
		'quoted'       => array( 'label' => __( 'Ajánlat elküldve', 'liti-booking-lite' ), 'color' => '#b48ce0', 'blocks' => false ),
		'pending'      => array( 'label' => __( 'Függőben', 'liti-booking-lite' ), 'color' => '#d6a400', 'blocks' => true ),
		'await_pay'    => array( 'label' => __( 'Fizetésre vár', 'liti-booking-lite' ), 'color' => '#e08a00', 'blocks' => true ),
		'deposit_paid' => array( 'label' => __( 'Előleg fizetve', 'liti-booking-lite' ), 'color' => '#2e9be6', 'blocks' => true ),
		'confirmed'    => array( 'label' => __( 'Megerősítve', 'liti-booking-lite' ), 'color' => '#0a7c3f', 'blocks' => true ),
		'paid'         => array( 'label' => __( 'Teljesen fizetve', 'liti-booking-lite' ), 'color' => '#0a7c5c', 'blocks' => true ),
		'checked_in'   => array( 'label' => __( 'Bejelentkezett', 'liti-booking-lite' ), 'color' => '#0b6f6f', 'blocks' => true ),
		'checked_out'  => array( 'label' => __( 'Kijelentkezett', 'liti-booking-lite' ), 'color' => '#50575e', 'blocks' => true ),
		'cancelled'    => array( 'label' => __( 'Lemondva', 'liti-booking-lite' ), 'color' => '#b32d2e', 'blocks' => false ),
		'no_show'      => array( 'label' => __( 'Nem jelent meg', 'liti-booking-lite' ), 'color' => '#8c4646', 'blocks' => false ),
		'refunded'     => array( 'label' => __( 'Visszatérítve', 'liti-booking-lite' ), 'color' => '#7a5c9e', 'blocks' => false ),
		'expired'      => array( 'label' => __( 'Lejárt', 'liti-booking-lite' ), 'color' => '#a7aaad', 'blocks' => false ),
		'external'     => array( 'label' => __( 'Külső csatorna', 'liti-booking-lite' ), 'color' => '#3858e9', 'blocks' => true ),
	);

	// Az admin felülírhatja a neveket és színeket (Beállítások).
	$custom = litibl_setting( 'status_overrides', array() );
	foreach ( (array) $custom as $key => $row ) {
		if ( isset( $statuses[ $key ] ) ) {
			if ( ! empty( $row['label'] ) ) {
				$statuses[ $key ]['label'] = $row['label'];
			}
			if ( ! empty( $row['color'] ) ) {
				$statuses[ $key ]['color'] = $row['color'];
			}
		}
	}

	return apply_filters( 'litibl_statuses', $statuses );
}

/**
 * Helyet foglaló státuszok listája.
 *
 * @return array
 */
function litibl_blocking_statuses() {
	$out = array();
	foreach ( litibl_statuses() as $key => $def ) {
		if ( ! empty( $def['blocks'] ) ) {
			$out[] = $key;
		}
	}
	return $out;
}

/**
 * Egy státusz címkéje.
 *
 * @param string $status Kulcs.
 * @return string
 */
function litibl_status_label( $status ) {
	$all = litibl_statuses();
	return isset( $all[ $status ] ) ? $all[ $status ]['label'] : $status;
}

/**
 * Státusz-jelvény HTML.
 *
 * @param string $status Kulcs.
 * @return string
 */
function litibl_status_badge( $status ) {
	$all   = litibl_statuses();
	$def   = isset( $all[ $status ] ) ? $all[ $status ] : array( 'label' => $status, 'color' => '#666' );
	return '<span class="litibl-badge" style="background:' . esc_attr( $def['color'] ) . '1a;color:' . esc_attr( $def['color'] ) . '">' . esc_html( $def['label'] ) . '</span>';
}

/**
 * Szállásegység-típusok.
 *
 * @return array
 */
function litibl_unit_types() {
	return array(
		'apartman' => __( 'Apartman', 'liti-booking-lite' ),
		'szoba'    => __( 'Szoba / szobatípus', 'liti-booking-lite' ),
		'haz'      => __( 'Teljes ház / nyaraló', 'liti-booking-lite' ),
		'faház'    => __( 'Faház / bungaló', 'liti-booking-lite' ),
		'kemping'  => __( 'Kempinghely', 'liti-booking-lite' ),
		'agy'      => __( 'Ágy / férőhely', 'liti-booking-lite' ),
	);
}

/**
 * Fizetési módok.
 *
 * @return array
 */
function litibl_payment_methods() {
	$methods = array(
		'transfer' => __( 'Banki átutalás', 'liti-booking-lite' ),
		'cash'     => __( 'Készpénz a helyszínen', 'liti-booking-lite' ),
		'card'     => __( 'Bankkártya a helyszínen', 'liti-booking-lite' ),
		'szep'     => __( 'SZÉP-kártya (szálláshely alszámla)', 'liti-booking-lite' ),
		'other'    => __( 'Egyéb', 'liti-booking-lite' ),
	);
	// Az online fizetési modulok (SimplePay, Barion) ide regisztrálnak.
	return apply_filters( 'litibl_payment_methods', $methods );
}

/**
 * E-mail sablon változók behelyettesítése.
 *
 * @param string $text Sablon.
 * @param array  $vars Változók.
 * @return string
 */
function litibl_replace_vars( $text, array $vars ) {
	foreach ( $vars as $key => $value ) {
		$text = str_replace( '{' . $key . '}', (string) $value, $text );
	}
	return $text;
}

/**
 * Magyar munkaszüneti napok egy évre (fix + húsvétszámítás).
 *
 * @param int $year Év.
 * @return array Y-m-d lista.
 */
function litibl_hu_holidays( $year ) {
	$year  = (int) $year;
	$fixed = array( '01-01', '03-15', '05-01', '08-20', '10-23', '11-01', '12-25', '12-26' );
	$out   = array();
	foreach ( $fixed as $md ) {
		$out[] = $year . '-' . $md;
	}
	// Húsvét (Meeus/Jones/Butcher).
	$a = $year % 19;
	$b = intdiv( $year, 100 );
	$c = $year % 100;
	$d = intdiv( $b, 4 );
	$e = $b % 4;
	$f = intdiv( $b + 8, 25 );
	$g = intdiv( $b - $f + 1, 3 );
	$h = ( 19 * $a + $b - $d - $g + 15 ) % 30;
	$i = intdiv( $c, 4 );
	$k = $c % 4;
	$l = ( 32 + 2 * $e + 2 * $i - $h - $k ) % 7;
	$m = intdiv( $a + 11 * $h + 22 * $l, 451 );
	$month = intdiv( $h + $l - 7 * $m + 114, 31 );
	$day   = ( ( $h + $l - 7 * $m + 114 ) % 31 ) + 1;
	$easter = sprintf( '%d-%02d-%02d', $year, $month, $day );
	$et     = strtotime( $easter );
	$out[]  = gmdate( 'Y-m-d', $et - DAY_IN_SECONDS );      // Nagypéntek... valójában -2 nap.
	$out[]  = gmdate( 'Y-m-d', $et - 2 * DAY_IN_SECONDS );  // Nagypéntek.
	$out[]  = gmdate( 'Y-m-d', $et + DAY_IN_SECONDS );      // Húsvéthétfő.
	$out[]  = gmdate( 'Y-m-d', $et + 50 * DAY_IN_SECONDS ); // Pünkösdhétfő.
	sort( $out );
	return $out;
}

/**
 * Jogosultság a bővítmény kezeléséhez.
 *
 * @return string
 */
function litibl_cap() {
	return apply_filters( 'litibl_capability', 'manage_options' );
}

/**
 * Foglalási kód generálása (pl. LB-2026-000123).
 *
 * @param int $id Foglalás ID.
 * @return string
 */
function litibl_booking_code( $id ) {
	$prefix = litibl_setting( 'booking_prefix', 'LB' );
	return sprintf( '%s-%s-%06d', $prefix, gmdate( 'Y' ), (int) $id );
}

/**
 * Fizetési módok, amelyek közül a vendég foglaláskor választhat.
 * Online fizetést (SimplePay, Barion) kiegészítő bővítmény adhat hozzá a litibl_payment_methods szűrőn.
 *
 * @return array kulcs => felirat
 */
function litibl_guest_payment_methods() {
	$methods = litibl_payment_methods();
	unset( $methods['other'] );
	return $methods;
}

/**
 * Magyar adószám formai ellenőrzése: 12345678-1-12 (8-1-2 számjegy).
 *
 * @param string $tax Adószám.
 * @return bool
 */
function litibl_valid_hu_tax_number( $tax ) {
	return (bool) preg_match( '/^\d{8}-[1-5]-\d{2}$/', trim( (string) $tax ) );
}

/**
 * Kell-e átutalási adatot küldeni ehhez a foglaláshoz?
 * Igen, ha a vendég átutalást választott, vagy nem választott fizetési módot.
 *
 * @param array $booking Foglalás.
 * @return bool
 */
function litibl_booking_wants_transfer( $booking ) {
	$method = isset( $booking['payment_method'] ) ? (string) $booking['payment_method'] : '';
	return '' === $method || 'transfer' === $method;
}
