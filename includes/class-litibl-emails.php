<?php
/**
 * E-mail sablonok, küldés, napló.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Emails
 */
class LITIBL_Emails {

	/**
	 * Sablonok definíciója magyar alapértelmezésekkel.
	 *
	 * @return array key => [label, to (guest|admin), subject, body]
	 */
	public static function templates() {
		$templates = array(
			'guest_pending'     => array(
				'label'   => __( 'Vendég: foglalási kérés visszaigazolása', 'liti-booking-lite' ),
				'to'      => 'guest',
				'subject' => 'Foglalási kérését megkaptuk: {szallas}',
				'body'    => "Kedves {vendeg_nev}!\n\nKöszönjük foglalási kérését! Az igényét rögzítettük, hamarosan visszaigazoljuk.\n\nFoglalás azonosítója: {foglalas_kod}\nSzállás: {szallas}, {egyseg}\nÉrkezés: {erkezes}\nTávozás: {tavozas}\nLétszám: {letszam}\nTeljes ár: {teljes_ar}\n{eloleg_sor}\nFoglalásának adatait itt éri el: {portal_link}\n\nÜdvözlettel:\n{szallas}\n{telefon}",
			),
			'guest_confirmed'   => array(
				'label'   => __( 'Vendég: foglalás megerősítve', 'liti-booking-lite' ),
				'to'      => 'guest',
				'subject' => 'Foglalását megerősítettük: {szallas} ({erkezes})',
				'body'    => "Kedves {vendeg_nev}!\n\nÖrömmel erősítjük meg foglalását.\n\nFoglalás azonosítója: {foglalas_kod}\nSzállás: {szallas}, {egyseg}\nÉrkezés: {erkezes} (bejelentkezés {checkin} után)\nTávozás: {tavozas} (kijelentkezés {checkout} előtt)\nLétszám: {letszam}\nTeljes ár: {teljes_ar}\nEddig fizetve: {fizetve}\nHátralék: {hatralek}\n\nFoglalásának adatait és a fizetési lehetőségeket itt éri el:\n{portal_link}\n\nSzeretettel várjuk!\n{szallas}\n{cim}\n{telefon}",
			),
			'guest_transfer'    => array(
				'label'   => __( 'Vendég: átutalási adatok', 'liti-booking-lite' ),
				'to'      => 'guest',
				'subject' => 'Fizetési információk foglalásához: {foglalas_kod}',
				'body'    => "Kedves {vendeg_nev}!\n\nFoglalása véglegesítéséhez kérjük, utalja át az alábbi összeget:\n\nFizetendő: {fizetendo}\nKedvezményezett: {bank_nev}\nSzámlaszám: {bank_szamla}\nKözlemény: {foglalas_kod}\n\nFizetési határidő: {fizetesi_hatarido}\n\nAz összeg beérkezése után visszaigazoljuk foglalását.\n\nÜdvözlettel:\n{szallas}",
			),
			'guest_deposit'     => array(
				'label'   => __( 'Vendég: előleg beérkezett', 'liti-booking-lite' ),
				'to'      => 'guest',
				'subject' => 'Előlegét megkaptuk: {foglalas_kod}',
				'body'    => "Kedves {vendeg_nev}!\n\nKöszönjük, előlegét megkaptuk, foglalása érvényes.\n\nFizetve: {fizetve}\nHátralék: {hatralek} (a helyszínen vagy érkezés előtt rendezhető)\n\nÉrkezés: {erkezes}\nFoglalásának adatai: {portal_link}\n\nÜdvözlettel:\n{szallas}",
			),
			'guest_paid'        => array(
				'label'   => __( 'Vendég: teljes összeg fizetve', 'liti-booking-lite' ),
				'to'      => 'guest',
				'subject' => 'Fizetés rendben, várjuk! ({foglalas_kod})',
				'body'    => "Kedves {vendeg_nev}!\n\nFoglalásának teljes összege beérkezett, minden rendben, nincs további teendője.\n\nÉrkezés: {erkezes} (bejelentkezés {checkin} után)\nCím: {cim}\n\nFoglalásának adatai: {portal_link}\n\nSzeretettel várjuk!\n{szallas}",
			),
			'guest_reminder'    => array(
				'label'   => __( 'Vendég: fizetési emlékeztető', 'liti-booking-lite' ),
				'to'      => 'guest',
				'subject' => 'Emlékeztető: fizetésre váró foglalás ({foglalas_kod})',
				'body'    => "Kedves {vendeg_nev}!\n\nSzeretnénk emlékeztetni, hogy a(z) {foglalas_kod} foglalásához még fizetés vár rendezésre.\n\nFizetendő: {fizetendo}\nHatáridő: {fizetesi_hatarido}\n\nFizetési adatok és részletek: {portal_link}\n\nHa időközben rendezte, kérjük, tekintse tárgytalannak ezt a levelet.\n\nÜdvözlettel:\n{szallas}",
			),
			'guest_pre_arrival' => array(
				'label'   => __( 'Vendég: érkezés előtti tájékoztató', 'liti-booking-lite' ),
				'to'      => 'guest',
				'subject' => 'Hamarosan találkozunk! Érkezési tudnivalók: {szallas}',
				'body'    => "Kedves {vendeg_nev}!\n\nMár csak pár nap, és találkozunk. A legfontosabb tudnivalók:\n\nÉrkezés: {erkezes}, bejelentkezés {checkin} után\nCím: {cim}\nTelefon: {telefon}\n\nFoglalásának adatai: {portal_link}\n\nJó utat kívánunk, szeretettel várjuk!\n{szallas}",
			),
			'guest_cancelled'   => array(
				'label'   => __( 'Vendég: lemondás visszaigazolása', 'liti-booking-lite' ),
				'to'      => 'guest',
				'subject' => 'Foglalása lemondva: {foglalas_kod}',
				'body'    => "Kedves {vendeg_nev}!\n\nA(z) {foglalas_kod} azonosítójú foglalását lemondtuk.\n\nHa ez tévedés volt, vagy új időpontot keres, kérjük, keressen minket bizalommal.\n\nÜdvözlettel:\n{szallas}\n{telefon}",
			),
			'guest_thanks'      => array(
				'label'   => __( 'Vendég: köszönőlevél távozás után', 'liti-booking-lite' ),
				'to'      => 'guest',
				'subject' => 'Köszönjük, hogy nálunk járt! {szallas}',
				'body'    => "Kedves {vendeg_nev}!\n\nKöszönjük, hogy minket választott! Reméljük, jól érezte magát nálunk.\n\nHa van pár perce, egy rövid értékeléssel sokat segít nekünk. Örömmel látjuk újra!\n\nÜdvözlettel:\n{szallas}",
			),
			'admin_new'         => array(
				'label'   => __( 'Szállásadó: új foglalás', 'liti-booking-lite' ),
				'to'      => 'admin',
				'subject' => 'Új foglalás: {foglalas_kod}, {erkezes} ({egyseg})',
				'body'    => "Új foglalás érkezett!\n\nAzonosító: {foglalas_kod}\nVendég: {vendeg_nev} ({vendeg_email}, {vendeg_telefon})\nSzállás: {szallas}, {egyseg}\nIdőszak: {erkezes} → {tavozas} ({ejszakak} éj)\nLétszám: {letszam}\nTeljes ár: {teljes_ar}\nElőleg: {eloleg}\nVendég megjegyzése: {megjegyzes}\n\nKezelés: {admin_link}",
			),
			'admin_cancelled'   => array(
				'label'   => __( 'Szállásadó: lemondás', 'liti-booking-lite' ),
				'to'      => 'admin',
				'subject' => 'Lemondott foglalás: {foglalas_kod} ({erkezes})',
				'body'    => "A(z) {foglalas_kod} foglalás lemondásra került.\n\nVendég: {vendeg_nev}\nIdőszak: {erkezes} → {tavozas}\nÉrték: {teljes_ar}\n\nRészletek: {admin_link}",
			),
		);

		// Admin által mentett felülírások.
		$saved = get_option( 'litibl_email_templates', array() );
		foreach ( (array) $saved as $key => $row ) {
			if ( isset( $templates[ $key ] ) ) {
				if ( ! empty( $row['subject'] ) ) {
					$templates[ $key ]['subject'] = $row['subject'];
				}
				if ( ! empty( $row['body'] ) ) {
					$templates[ $key ]['body'] = $row['body'];
				}
			}
		}

		return apply_filters( 'litibl_email_templates', $templates );
	}

	/**
	 * Változók egy foglaláshoz.
	 *
	 * @param array $booking Foglalás.
	 * @return array
	 */
	public static function vars( array $booking ) {
		$unit     = LITIBL_Unit::get( (int) $booking['unit_id'] );
		$property = LITIBL_Property::get( (int) $booking['property_id'] );
		$paid     = LITIBL_Booking::paid_total( (int) $booking['id'] );
		$due      = max( 0, (float) $booking['total'] - $paid );
		$deposit  = (float) $booking['deposit_due'];
		$deadline = $booking['expires_at'] ? litibl_hu_date( substr( $booking['expires_at'], 0, 10 ) ) : litibl_hu_date( gmdate( 'Y-m-d', time() + 3 * DAY_IN_SECONDS ) );

		/* translators: %d: felnőttek száma */
		$letszam = sprintf( _n( '%d felnőtt', '%d felnőtt', (int) $booking['adults'], 'liti-booking-lite' ), (int) $booking['adults'] );
		if ( (int) $booking['children'] > 0 ) {
			/* translators: %d: gyerekek */
			$letszam .= sprintf( __( ' + %d gyermek', 'liti-booking-lite' ), (int) $booking['children'] );
		}

		$fizetendo  = $deposit > 0 && $paid < $deposit ? $deposit - $paid : $due;
		$eloleg_sor = $deposit > 0
			/* translators: %s: összeg */
			? sprintf( __( 'Fizetendő előleg: %s', 'liti-booking-lite' ), litibl_price( $deposit ) )
			: '';

		return apply_filters(
			'litibl_email_vars',
			array(
				'vendeg_nev'        => $booking['guest_name'] ?: __( 'Vendégünk', 'liti-booking-lite' ),
				'vendeg_email'      => $booking['guest_email'],
				'vendeg_telefon'    => $booking['guest_phone'],
				'foglalas_kod'      => $booking['code'],
				'szallas'           => $property ? $property['name'] : get_bloginfo( 'name' ),
				'egyseg'            => $unit ? $unit['name'] : '',
				'erkezes'           => litibl_hu_date( $booking['date_from'], true ),
				'tavozas'           => litibl_hu_date( $booking['date_to'], true ),
				'ejszakak'          => (int) $booking['nights'],
				'letszam'           => $letszam,
				'teljes_ar'         => litibl_price( $booking['total'], $booking['currency'] ),
				'eloleg'            => litibl_price( $deposit, $booking['currency'] ),
				'eloleg_sor'        => $eloleg_sor,
				'fizetve'           => litibl_price( $paid, $booking['currency'] ),
				'hatralek'          => litibl_price( $due, $booking['currency'] ),
				'fizetendo'         => litibl_price( $fizetendo, $booking['currency'] ),
				'fizetesi_hatarido' => $deadline,
				'checkin'           => $property ? $property['checkin_time'] : '14:00',
				'checkout'          => $property ? $property['checkout_time'] : '10:00',
				'cim'               => $property ? trim( $property['zip'] . ' ' . $property['city'] . ', ' . $property['address'] ) : '',
				'telefon'           => $property ? $property['phone'] : '',
				'bank_nev'          => litibl_setting( 'bank_owner', '' ) . ( litibl_setting( 'bank_name', '' ) ? ' (' . litibl_setting( 'bank_name', '' ) . ')' : '' ),
				'bank_szamla'       => litibl_setting( 'bank_account', '' ),
				'portal_link'       => LITIBL_Portal::url( $booking ),
				'admin_link'        => admin_url( 'admin.php?page=litibl-bookings&booking=' . (int) $booking['id'] ),
				'megjegyzes'        => $booking['guest_note'] ? $booking['guest_note'] : '—',
			),
			$booking
		);
	}

	/**
	 * Sablon küldése egy foglaláshoz.
	 *
	 * @param string $template Sablon kulcsa.
	 * @param array  $booking  Foglalás.
	 * @return bool
	 */
	public static function send( $template, array $booking ) {
		$templates = self::templates();
		if ( ! isset( $templates[ $template ] ) ) {
			return false;
		}
		$def  = $templates[ $template ];
		$vars = self::vars( $booking );

		$to = 'admin' === $def['to']
			? litibl_setting( 'admin_email', get_option( 'admin_email' ) )
			: $booking['guest_email'];

		if ( ! $to || ! is_email( $to ) ) {
			self::log( $booking['id'], (string) $to, $def['subject'], $template, 'failed', __( 'Hiányzó vagy érvénytelen címzett.', 'liti-booking-lite' ) );
			return false;
		}

		$subject = litibl_replace_vars( $def['subject'], $vars );
		$body    = litibl_replace_vars( $def['body'], $vars );
		$html    = self::wrap( $subject, $body, $booking );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$from    = litibl_setting( 'from_email', '' );
		if ( $from && is_email( $from ) ) {
			$headers[] = 'From: ' . litibl_setting( 'from_name', get_bloginfo( 'name' ) ) . ' <' . $from . '>';
		}
		if ( 'guest' === $def['to'] && litibl_setting( 'admin_email', '' ) ) {
			$headers[] = 'Reply-To: ' . litibl_setting( 'admin_email', '' );
		}

		$sent = wp_mail( $to, $subject, $html, $headers );
		self::log( $booking['id'], $to, $subject, $template, $sent ? 'sent' : 'failed', $sent ? '' : __( 'A wp_mail sikertelen — ellenőrizd az SMTP-beállítást.', 'liti-booking-lite' ) );

		return (bool) $sent;
	}

	/**
	 * Egyszerű, levelezőbarát HTML-keret.
	 *
	 * @param string $subject Tárgy.
	 * @param string $body    Törzs (sortörésekkel).
	 * @param array  $booking Foglalás.
	 * @return string
	 */
	public static function wrap( $subject, $body, array $booking ) {
		$color = litibl_setting( 'primary_color', '#0a7c5c' );
		$prop  = LITIBL_Property::get( (int) $booking['property_id'] );
		$name  = $prop ? $prop['name'] : get_bloginfo( 'name' );

		$html = nl2br( esc_html( $body ) );
		// A linkek kattinthatóvá tétele.
		$html = preg_replace( '#(https?://[^\s<]+)#', '<a href="$1" style="color:' . esc_attr( $color ) . '">$1</a>', $html );

		return '<!DOCTYPE html><html lang="hu"><body style="margin:0;padding:0;background:#f2f4f3">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">'
			. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden">'
			. '<tr><td style="background:' . esc_attr( $color ) . ';padding:18px 28px;color:#ffffff;font-family:Arial,sans-serif;font-size:18px;font-weight:bold">' . esc_html( $name ) . '</td></tr>'
			. '<tr><td style="padding:26px 28px;font-family:Arial,sans-serif;font-size:15px;line-height:1.65;color:#26332f">' . $html . '</td></tr>'
			. '<tr><td style="padding:14px 28px;background:#f6f9f8;font-family:Arial,sans-serif;font-size:12px;color:#7a8a85">' . esc_html( $name ) . ' · ' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</td></tr>'
			. '</table></td></tr></table></body></html>';
	}

	/**
	 * Napló.
	 *
	 * @param int    $booking_id Foglalás.
	 * @param string $to         Címzett.
	 * @param string $subject    Tárgy.
	 * @param string $template   Sablon.
	 * @param string $status     Állapot.
	 * @param string $error      Hiba.
	 * @return void
	 */
	public static function log( $booking_id, $to, $subject, $template, $status, $error = '' ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			litibl_table( 'email_log' ),
			array(
				'booking_id' => (int) $booking_id,
				'recipient'  => $to,
				'subject'    => $subject,
				'template'   => $template,
				'status'     => $status,
				'error'      => $error,
				'created_at' => current_time( 'mysql' ),
			)
		);
	}

	/**
	 * Automatikus küldések bekötése.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action(
			'litibl_booking_created',
			function ( $booking ) {
				if ( 'external' === $booking['source'] || 'ical' === $booking['source'] ) {
					return;
				}
				if ( in_array( $booking['status'], array( 'confirmed', 'paid' ), true ) ) {
					self::send( 'guest_confirmed', $booking );
				} else {
					self::send( 'guest_pending', $booking );
					if ( litibl_setting( 'bank_account', '' ) && litibl_booking_wants_transfer( $booking ) ) {
						self::send( 'guest_transfer', $booking );
					}
				}
				self::send( 'admin_new', $booking );
			}
		);

		add_action(
			'litibl_status_changed',
			function ( $booking, $status, $notify ) {
				if ( ! $notify ) {
					return;
				}
				$map = array(
					'confirmed'    => 'guest_confirmed',
					'deposit_paid' => 'guest_deposit',
					'paid'         => 'guest_paid',
					'cancelled'    => 'guest_cancelled',
					'await_pay'    => 'guest_transfer',
				);
				if ( isset( $map[ $status ] ) ) {
					self::send( $map[ $status ], $booking );
				}
				if ( 'cancelled' === $status ) {
					self::send( 'admin_cancelled', $booking );
				}
			},
			10,
			3
		);
	}
}

LITIBL_Emails::hooks();
