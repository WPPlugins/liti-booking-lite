<?php
/**
 * Vendégoldali foglalási felület: shortcode-ok, Gutenberg-blokk, AJAX.
 *
 * Shortcode-ok:
 *  [liti_foglalas]                — teljes foglalási folyamat (kereső → ajánlatok → űrlap)
 *  [liti_foglalas property="2"]   — csak egy szálláshelyre szűrve
 *  [liti_foglalasi_naptar unit="3"] — elérhetőségi naptár egy egységhez
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Frontend
 */
class LITIBL_Frontend {

	/**
	 * Hookok.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'liti_foglalas', array( __CLASS__, 'shortcode_booking' ) );
		add_shortcode( 'liti_foglalasi_naptar', array( __CLASS__, 'shortcode_calendar' ) );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );

		add_action( 'wp_ajax_litibl_search', array( __CLASS__, 'ajax_search' ) );
		add_action( 'wp_ajax_nopriv_litibl_search', array( __CLASS__, 'ajax_search' ) );
		add_action( 'wp_ajax_litibl_quote', array( __CLASS__, 'ajax_quote' ) );
		add_action( 'wp_ajax_nopriv_litibl_quote', array( __CLASS__, 'ajax_quote' ) );
		add_action( 'wp_ajax_litibl_book', array( __CLASS__, 'ajax_book' ) );
		add_action( 'wp_ajax_nopriv_litibl_book', array( __CLASS__, 'ajax_book' ) );
		add_action( 'wp_ajax_litibl_month', array( __CLASS__, 'ajax_month' ) );
		add_action( 'wp_ajax_nopriv_litibl_month', array( __CLASS__, 'ajax_month' ) );
	}

	/**
	 * Assetek regisztrálása (csak a foglalási oldalon töltődnek be).
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style( 'litibl-frontend', LITIBL_URL . 'assets/frontend.css', array(), LITIBL_VERSION );
		wp_register_script( 'litibl-frontend', LITIBL_URL . 'assets/frontend.js', array(), LITIBL_VERSION, true );

		$color = litibl_setting( 'primary_color', '#0a7c5c' );
		wp_add_inline_style( 'litibl-frontend', ':root{--litibl:' . sanitize_hex_color( $color ) . '}' );

		wp_localize_script(
			'litibl-frontend',
			'litiblFront',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'litibl_front' ),
				'i18n'  => array(
					'loading'   => __( 'Keresés…', 'liti-booking-lite' ),
					'noResults' => __( 'A megadott időszakra sajnos nincs szabad szállásunk. Kérjük, válasszon másik időpontot.', 'liti-booking-lite' ),
					'error'     => __( 'Hiba történt, kérjük, próbálja újra.', 'liti-booking-lite' ),
					'booking'   => __( 'Foglalás rögzítése…', 'liti-booking-lite' ),
					'night'     => __( 'éj', 'liti-booking-lite' ),
					'from'      => __( 'ártól', 'liti-booking-lite' ),
					'best'      => __( 'Legjobb ár', 'liti-booking-lite' ),
					/* translators: %d: szabad egységek száma */
					'freeLeft'  => __( 'Már csak %d szabad!', 'liti-booking-lite' ),
					'choose'    => __( 'Kiválasztom', 'liti-booking-lite' ),
					'total'     => __( 'Teljes ár', 'liti-booking-lite' ),
					'deposit'   => __( 'Fizetendő előleg', 'liti-booking-lite' ),
				),
			)
		);
	}

	/**
	 * Gutenberg-blokk (egyszerű, szerveroldali).
	 *
	 * @return void
	 */
	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		register_block_type(
			'liti-booking/booking',
			array(
				'render_callback' => function ( $attrs ) {
					return self::shortcode_booking( is_array( $attrs ) ? $attrs : array() );
				},
				'attributes'      => array(
					'property' => array( 'type' => 'number', 'default' => 0 ),
				),
			)
		);
	}

	/**
	 * Foglalási folyamat shortcode.
	 *
	 * @param array $atts Attribútumok.
	 * @return string
	 */
	public static function shortcode_booking( $atts = array() ) {
		$atts = shortcode_atts( array( 'property' => 0 ), (array) $atts, 'liti_foglalas' );
		wp_enqueue_style( 'litibl-frontend' );
		wp_enqueue_script( 'litibl-frontend' );

		$tomorrow = gmdate( 'Y-m-d', time() + DAY_IN_SECONDS );
		$plus_two = gmdate( 'Y-m-d', time() + 3 * DAY_IN_SECONDS );

		ob_start();
		?>
		<div class="litibl" data-property="<?php echo (int) $atts['property']; ?>">
			<form class="litibl-search" autocomplete="off">
				<div class="litibl-field">
					<label><?php esc_html_e( 'Érkezés', 'liti-booking-lite' ); ?></label>
					<input type="date" name="from" required value="<?php echo esc_attr( $tomorrow ); ?>" min="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
				</div>
				<div class="litibl-field">
					<label><?php esc_html_e( 'Távozás', 'liti-booking-lite' ); ?></label>
					<input type="date" name="to" required value="<?php echo esc_attr( $plus_two ); ?>" min="<?php echo esc_attr( $tomorrow ); ?>">
				</div>
				<div class="litibl-field litibl-field--s">
					<label><?php esc_html_e( 'Felnőtt', 'liti-booking-lite' ); ?></label>
					<select name="adults"><?php for ( $i = 1; $i <= 10; $i++ ) : ?><option value="<?php echo (int) $i; ?>" <?php selected( 2, $i ); ?>><?php echo (int) $i; ?></option><?php endfor; ?></select>
				</div>
				<div class="litibl-field litibl-field--s">
					<label><?php esc_html_e( 'Gyermek', 'liti-booking-lite' ); ?></label>
					<select name="children" class="litibl-children"><?php for ( $i = 0; $i <= 6; $i++ ) : ?><option value="<?php echo (int) $i; ?>"><?php echo (int) $i; ?></option><?php endfor; ?></select>
				</div>
				<div class="litibl-ages" hidden></div>
				<button type="submit" class="litibl-btn"><?php esc_html_e( 'Szabad időpontok keresése', 'liti-booking-lite' ); ?></button>
			</form>

			<div class="litibl-results" hidden></div>

			<div class="litibl-checkout" hidden>
				<button type="button" class="litibl-back">← <?php esc_html_e( 'Vissza az ajánlatokhoz', 'liti-booking-lite' ); ?></button>
				<div class="litibl-co-grid">
					<form class="litibl-form">
						<h3><?php esc_html_e( 'Vendégadatok', 'liti-booking-lite' ); ?></h3>
						<div class="litibl-row2">
							<div class="litibl-field"><label><?php esc_html_e( 'Vezetéknév *', 'liti-booking-lite' ); ?></label><input type="text" name="last_name" required autocomplete="family-name"></div>
							<div class="litibl-field"><label><?php esc_html_e( 'Keresztnév *', 'liti-booking-lite' ); ?></label><input type="text" name="first_name" required autocomplete="given-name"></div>
						</div>
						<div class="litibl-row2">
							<div class="litibl-field"><label><?php esc_html_e( 'E-mail cím *', 'liti-booking-lite' ); ?></label><input type="email" name="email" required autocomplete="email"></div>
							<div class="litibl-field"><label><?php esc_html_e( 'Telefonszám *', 'liti-booking-lite' ); ?></label><input type="tel" name="phone" required autocomplete="tel" placeholder="+36 30 123 4567"></div>
						</div>
						<div class="litibl-field"><label><?php esc_html_e( 'Várható érkezési idő', 'liti-booking-lite' ); ?></label><input type="text" name="arrival_time" placeholder="pl. 15:00 körül"></div>
						<div class="litibl-field"><label><?php esc_html_e( 'Megjegyzés, különleges kérés', 'liti-booking-lite' ); ?></label><textarea name="note" rows="3"></textarea></div>

						<div class="litibl-extras" hidden><h3><?php esc_html_e( 'Extra szolgáltatások', 'liti-booking-lite' ); ?></h3><div class="litibl-extras-list"></div></div>

						<div class="litibl-field litibl-coupon-row">
							<label><?php esc_html_e( 'Kuponkód', 'liti-booking-lite' ); ?></label>
							<div class="litibl-coupon-wrap"><input type="text" name="coupon"><button type="button" class="litibl-coupon-apply"><?php esc_html_e( 'Beváltás', 'liti-booking-lite' ); ?></button></div>
							<div class="litibl-coupon-msg"></div>
						</div>

						<?php self::render_billing_fields(); ?>
						<?php self::render_payment_methods(); ?>
						<?php self::render_consents(); ?>
						<label class="litibl-check"><input type="checkbox" name="marketing_ok"> <?php esc_html_e( 'Szeretnék értesülni ajánlatokról, akciókról.', 'liti-booking-lite' ); ?></label>
						<input type="text" name="website" class="litibl-hp" tabindex="-1" autocomplete="off" aria-hidden="true">

						<button type="submit" class="litibl-btn litibl-book-btn"><?php esc_html_e( 'Foglalás elküldése', 'liti-booking-lite' ); ?></button>
						<div class="litibl-form-msg"></div>
						<?php if ( (int) litibl_setting( 'show_credit', 0 ) ) : ?>
							<p class="litibl-credit"><?php esc_html_e( 'Foglalási rendszer:', 'liti-booking-lite' ); ?> <a href="https://liti.hu/bovitmenyek/liti-booking" target="_blank" rel="noopener">Liti Booking</a></p>
						<?php endif; ?>
					</form>
					<aside class="litibl-summary"></aside>
				</div>
			</div>

			<div class="litibl-success" hidden></div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Számlázási adatok blokk: magánszemély vagy cég (cégnév, adószám).
	 *
	 * @return void
	 */
	private static function render_billing_fields() {
		if ( ! (int) litibl_setting( 'ask_billing', 1 ) ) {
			return;
		}
		?>
		<h3><?php esc_html_e( 'Számlázási adatok', 'liti-booking-lite' ); ?></h3>
		<label class="litibl-check"><input type="checkbox" name="billing_company_toggle" class="litibl-company-toggle"> <?php esc_html_e( 'Cég nevére kérem a számlát', 'liti-booking-lite' ); ?></label>
		<div class="litibl-company" hidden>
			<div class="litibl-row2">
				<div class="litibl-field"><label><?php esc_html_e( 'Cégnév *', 'liti-booking-lite' ); ?></label><input type="text" name="billing_company" autocomplete="organization"></div>
				<div class="litibl-field"><label><?php esc_html_e( 'Adószám *', 'liti-booking-lite' ); ?></label><input type="text" name="billing_tax" placeholder="12345678-1-12" pattern="[0-9]{8}-[1-5]-[0-9]{2}" inputmode="numeric"></div>
			</div>
		</div>
		<div class="litibl-row2">
			<div class="litibl-field"><label><?php esc_html_e( 'Irányítószám *', 'liti-booking-lite' ); ?></label><input type="text" name="billing_zip" required autocomplete="postal-code" inputmode="numeric"></div>
			<div class="litibl-field"><label><?php esc_html_e( 'Település *', 'liti-booking-lite' ); ?></label><input type="text" name="billing_city" required autocomplete="address-level2"></div>
		</div>
		<div class="litibl-field"><label><?php esc_html_e( 'Utca, házszám *', 'liti-booking-lite' ); ?></label><input type="text" name="billing_address" required autocomplete="street-address"></div>
		<?php
	}

	/**
	 * Fizetési mód választó. Egyetlen bekapcsolt módnál nincs választás.
	 *
	 * @return void
	 */
	private static function render_payment_methods() {
		$all     = litibl_guest_payment_methods();
		$enabled = array_values( array_intersect( (array) litibl_setting( 'payment_methods', array( 'transfer', 'cash' ) ), array_keys( $all ) ) );
		if ( ! $enabled ) {
			return;
		}
		if ( 1 === count( $enabled ) ) {
			echo '<input type="hidden" name="payment_method" value="' . esc_attr( $enabled[0] ) . '">';
			return;
		}
		?>
		<h3><?php esc_html_e( 'Fizetési mód', 'liti-booking-lite' ); ?></h3>
		<div class="litibl-payment-methods">
			<?php foreach ( $enabled as $i => $key ) : ?>
				<label class="litibl-check"><input type="radio" name="payment_method" value="<?php echo esc_attr( $key ); ?>" <?php checked( 0, $i ); ?>> <?php echo esc_html( $all[ $key ] ); ?></label>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Kötelező elfogadások: foglalási feltételek (ÁSZF) és adatkezelési tájékoztató, linkkel.
	 *
	 * @return void
	 */
	private static function render_consents() {
		$terms   = (int) litibl_setting( 'terms_page', 0 );
		$privacy = (int) litibl_setting( 'privacy_page', (int) get_option( 'wp_page_for_privacy_policy' ) );
		if ( $terms && 'publish' === get_post_status( $terms ) ) {
			printf(
				'<label class="litibl-check"><input type="checkbox" name="terms" required> %s</label>',
				sprintf(
					/* translators: %s: link a foglalási feltételekre */
					esc_html__( 'Elolvastam és elfogadom a %s. *', 'liti-booking-lite' ),
					'<a href="' . esc_url( get_permalink( $terms ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'foglalási és lemondási feltételeket', 'liti-booking-lite' ) . '</a>'
				)
			);
		}
		$privacy_link = ( $privacy && 'publish' === get_post_status( $privacy ) )
			? '<a href="' . esc_url( get_permalink( $privacy ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'adatkezelési tájékoztatót', 'liti-booking-lite' ) . '</a>'
			: esc_html__( 'adatkezelési tájékoztatót', 'liti-booking-lite' );
		printf(
			'<label class="litibl-check"><input type="checkbox" name="privacy" required> %s</label>',
			sprintf(
				/* translators: %s: link az adatkezelési tájékoztatóra */
				esc_html__( 'Elolvastam és elfogadom az %s. *', 'liti-booking-lite' ),
				$privacy_link // phpcs:ignore WordPress.Security.EscapeOutput -- fent escapelve.
			)
		);
	}

	/**
	 * Elérhetőségi naptár shortcode.
	 *
	 * @param array $atts Attribútumok.
	 * @return string
	 */
	public static function shortcode_calendar( $atts = array() ) {
		$atts = shortcode_atts( array( 'unit' => 0 ), (array) $atts, 'liti_foglalasi_naptar' );
		$unit = LITIBL_Unit::get( (int) $atts['unit'] );
		if ( ! $unit ) {
			return '';
		}
		wp_enqueue_style( 'litibl-frontend' );
		wp_enqueue_script( 'litibl-frontend' );
		return '<div class="litibl-cal" data-unit="' . (int) $unit['id'] . '" data-month="' . esc_attr( gmdate( 'Y-m' ) ) . '"></div>';
	}

	/**
	 * AJAX: keresés.
	 *
	 * @return void
	 */
	public static function ajax_search() {
		check_ajax_referer( 'litibl_front', 'nonce' );

		$from       = litibl_date( sanitize_text_field( wp_unslash( $_POST['from'] ?? '' ) ) );
		$to         = litibl_date( sanitize_text_field( wp_unslash( $_POST['to'] ?? '' ) ) );
		$adults     = min( 20, max( 1, absint( wp_unslash( $_POST['adults'] ?? 1 ) ) ) );
		$child_ages = array_slice( array_map( 'intval', (array) wp_unslash( $_POST['child_ages'] ?? array() ) ), 0, 10 );
		$property   = absint( wp_unslash( $_POST['property'] ?? 0 ) );

		if ( ! $from || ! $to || $to <= $from ) {
			wp_send_json_error( array( 'message' => __( 'Kérjük, adja meg az érkezés és a távozás napját.', 'liti-booking-lite' ) ) );
		}
		if ( litibl_nights( $from, $to ) > 60 ) {
			wp_send_json_error( array( 'message' => __( 'Legfeljebb 60 éjszaka foglalható egyben.', 'liti-booking-lite' ) ) );
		}

		$offers = LITIBL_Availability::search( $from, $to, $adults, $child_ages, $property );
		$out    = array();
		foreach ( $offers as $offer ) {
			$unit  = $offer['unit'];
			$quote = $offer['quote'];
			$out[] = array(
				'unit_id'    => (int) $unit['id'],
				'name'       => $unit['name'],
				'type'       => litibl_unit_types()[ $unit['type'] ] ?? $unit['type'],
				'desc'       => wp_trim_words( (string) $unit['description'], 26 ),
				'capacity'   => LITIBL_Unit::capacity( $unit ),
				'area'       => $unit['area'],
				'free_qty'   => (int) $offer['free_qty'],
				'total'      => litibl_price( $quote['total'], $quote['currency'] ),
				'per_night'  => litibl_price( $quote['per_night_avg'], $quote['currency'] ),
				'deposit'    => $quote['deposit_due'] > 0 ? litibl_price( $quote['deposit_due'], $quote['currency'] ) : '',
				'best'       => ! empty( $offer['best'] ),
				'image'      => self::unit_image( $unit ),
			);
		}

		wp_send_json_success( array( 'offers' => $out ) );
	}

	/**
	 * AJAX: részletes árkalkuláció (extras + kupon frissítéskor).
	 *
	 * @return void
	 */
	public static function ajax_quote() {
		check_ajax_referer( 'litibl_front', 'nonce' );

		$unit = LITIBL_Unit::get( absint( wp_unslash( $_POST['unit_id'] ?? 0 ) ) );
		if ( ! $unit ) {
			wp_send_json_error( array( 'message' => __( 'A szállás nem található.', 'liti-booking-lite' ) ) );
		}
		$from       = litibl_date( sanitize_text_field( wp_unslash( $_POST['from'] ?? '' ) ) );
		$to         = litibl_date( sanitize_text_field( wp_unslash( $_POST['to'] ?? '' ) ) );
		$adults     = min( 20, max( 1, absint( wp_unslash( $_POST['adults'] ?? 1 ) ) ) );
		$child_ages = array_slice( array_map( 'intval', (array) wp_unslash( $_POST['child_ages'] ?? array() ) ), 0, 10 );
		$services   = array_map( 'intval', (array) wp_unslash( $_POST['services'] ?? array() ) );
		$coupon     = sanitize_text_field( wp_unslash( $_POST['coupon'] ?? '' ) );


		$quote = LITIBL_Pricing::quote( $unit, $from, $to, $adults, $child_ages, $services, $coupon );
		if ( is_wp_error( $quote ) ) {
			wp_send_json_error( array( 'message' => $quote->get_error_message() ) );
		}

		$rows = array();
		foreach ( LITIBL_Pricing::breakdown_rows( $quote ) as $row ) {
			$rows[] = array( 'label' => $row[0], 'amount' => litibl_price( $row[1], $quote['currency'] ) );
		}

		// Elérhető extrák listája.
		$extras = array();
		foreach ( LITIBL_Service::all( (int) $unit['property_id'], true ) as $service ) {
			$extras[] = array(
				'id'      => (int) $service['id'],
				'name'    => $service['name'],
				'desc'    => $service['description'],
				'price'   => litibl_price( $service['price'] ),
				'type'    => $service['price_type'],
				'max_qty' => max( 1, (int) $service['max_qty'] ),
			);
		}

		wp_send_json_success(
			array(
				'rows'         => $rows,
				'total'        => litibl_price( $quote['total'], $quote['currency'] ),
				'deposit'      => $quote['deposit_due'] > 0 ? litibl_price( $quote['deposit_due'], $quote['currency'] ) : '',
				'coupon_error' => $quote['coupon_error'],
				'coupon_ok'    => (bool) $quote['coupon_code'],
				'extras'       => $extras,
				'summary'      => array(
					'unit'   => $unit['name'],
					'dates'  => litibl_hu_date( $from ) . ' → ' . litibl_hu_date( $to ),
					'nights' => $quote['nights'],
					'guests' => $adults + count( $child_ages ),
				),
			)
		);
	}

	/**
	 * AJAX: foglalás létrehozása.
	 *
	 * @return void
	 */
	public static function ajax_book() {
		check_ajax_referer( 'litibl_front', 'nonce' );

		// Honeypot.
		if ( ! empty( $_POST['website'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Hiba történt.', 'liti-booking-lite' ) ) );
		}

		$last_name  = sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) );
		$first_name = sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) );
		// Magyar névsorrend: vezetéknév elöl.
		$name  = trim( $last_name . ' ' . $first_name );
		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );

		if ( ! $last_name || ! $first_name || ! is_email( $email ) || ! $phone ) {
			wp_send_json_error( array( 'message' => __( 'Kérjük, adja meg a nevét, az e-mail címét és a telefonszámát.', 'liti-booking-lite' ) ) );
		}
		$terms = (int) litibl_setting( 'terms_page', 0 );
		if ( $terms && 'publish' === get_post_status( $terms ) && empty( $_POST['terms'] ) ) {
			wp_send_json_error( array( 'message' => __( 'A foglaláshoz kérjük, fogadja el a foglalási és lemondási feltételeket.', 'liti-booking-lite' ) ) );
		}
		if ( empty( $_POST['privacy'] ) ) {
			wp_send_json_error( array( 'message' => __( 'A foglaláshoz kérjük, fogadja el az adatkezelési tájékoztatót.', 'liti-booking-lite' ) ) );
		}

		$billing = array();
		if ( (int) litibl_setting( 'ask_billing', 1 ) ) {
			$billing = array(
				'name'    => $name,
				'company' => sanitize_text_field( wp_unslash( $_POST['billing_company'] ?? '' ) ),
				'tax'     => sanitize_text_field( wp_unslash( $_POST['billing_tax'] ?? '' ) ),
				'zip'     => sanitize_text_field( wp_unslash( $_POST['billing_zip'] ?? '' ) ),
				'city'    => sanitize_text_field( wp_unslash( $_POST['billing_city'] ?? '' ) ),
				'address' => sanitize_text_field( wp_unslash( $_POST['billing_address'] ?? '' ) ),
			);
			if ( ! $billing['zip'] || ! $billing['city'] || ! $billing['address'] ) {
				wp_send_json_error( array( 'message' => __( 'Kérjük, adja meg a számlázási címet.', 'liti-booking-lite' ) ) );
			}
			if ( ! empty( $_POST['billing_company_toggle'] ) ) {
				if ( ! $billing['company'] || ! litibl_valid_hu_tax_number( $billing['tax'] ) ) {
					wp_send_json_error( array( 'message' => __( 'Céges számlához kérjük, adja meg a cégnevet és az adószámot (formátum: 12345678-1-12).', 'liti-booking-lite' ) ) );
				}
			} else {
				$billing['company'] = '';
				$billing['tax']     = '';
			}
		}

		$methods        = array_keys( litibl_guest_payment_methods() );
		$payment_method = sanitize_key( wp_unslash( $_POST['payment_method'] ?? '' ) );
		if ( ! in_array( $payment_method, $methods, true ) ) {
			$payment_method = '';
		}

		$coupon = sanitize_text_field( wp_unslash( $_POST['coupon'] ?? '' ) );

		$booking = LITIBL_Booking::create(
			array(
				'unit_id'      => absint( wp_unslash( $_POST['unit_id'] ?? 0 ) ),
				'date_from'    => litibl_date( sanitize_text_field( wp_unslash( $_POST['from'] ?? '' ) ) ),
				'date_to'      => litibl_date( sanitize_text_field( wp_unslash( $_POST['to'] ?? '' ) ) ),
				'adults'       => absint( wp_unslash( $_POST['adults'] ?? 1 ) ),
				'child_ages'   => array_map( 'intval', (array) wp_unslash( $_POST['child_ages'] ?? array() ) ),
				'services'     => array_map( 'intval', (array) wp_unslash( $_POST['services'] ?? array() ) ),
				'coupon_code'  => $coupon,
				'guest_note'   => sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ),
				'arrival_time' => sanitize_text_field( wp_unslash( $_POST['arrival_time'] ?? '' ) ),
				'source'       => 'direct',
				'payment_method' => $payment_method,
				'billing'      => $billing,
				'consent'      => array(
					'terms'   => $terms ? current_time( 'mysql' ) : '',
					'privacy' => current_time( 'mysql' ),
				),
				'guest'        => array(
					'name'         => $name,
					'billing'      => $billing,
					'email'        => $email,
					'phone'        => $phone,
					'marketing_ok' => ! empty( $_POST['marketing_ok'] ),
				),
			)
		);

		if ( is_wp_error( $booking ) ) {
			wp_send_json_error( array( 'message' => $booking->get_error_message() ) );
		}

		$is_confirmed = in_array( $booking['status'], array( 'confirmed', 'paid' ), true );
		$bank         = litibl_booking_wants_transfer( $booking ) ? litibl_setting( 'bank_account', '' ) : '';

		wp_send_json_success(
			array(
				'code'      => $booking['code'],
				'portal'    => LITIBL_Portal::url( $booking ),
				'total'     => litibl_price( $booking['total'], $booking['currency'] ),
				'deposit'   => (float) $booking['deposit_due'] > 0 ? litibl_price( $booking['deposit_due'], $booking['currency'] ) : '',
				'confirmed' => $is_confirmed,
				'message'   => $is_confirmed
					? __( 'Foglalását rögzítettük és megerősítettük. A részleteket e-mailben is elküldtük.', 'liti-booking-lite' )
					: __( 'Foglalási kérését rögzítettük, hamarosan visszaigazoljuk. A részleteket e-mailben is elküldtük.', 'liti-booking-lite' ),
				'bank'      => $bank ? array(
					'owner'   => litibl_setting( 'bank_owner', '' ),
					'account' => $bank,
					'note'    => $booking['code'],
				) : null,
			)
		);
	}

	/**
	 * AJAX: havi elérhetőség a naptár-widgethez.
	 *
	 * @return void
	 */
	public static function ajax_month() {
		check_ajax_referer( 'litibl_front', 'nonce' );

		$unit = LITIBL_Unit::get( absint( wp_unslash( $_POST['unit_id'] ?? 0 ) ) );
		$ym   = sanitize_text_field( wp_unslash( $_POST['month'] ?? '' ) );
		if ( ! $unit || ! preg_match( '/^\d{4}-\d{2}$/', $ym ) ) {
			wp_send_json_error();
		}

		$from = $ym . '-01';
		$to   = gmdate( 'Y-m-d', strtotime( $from . ' +1 month' ) );
		$map  = LITIBL_Availability::usage_map( $unit, $from, $to );
		$cap  = max( 1, (int) $unit['quantity'] );

		$days = array();
		foreach ( $map as $day => $used ) {
			$days[ $day ] = $used >= $cap ? 'full' : ( $used > 0 ? 'partial' : 'free' );
		}

		wp_send_json_success(
			array(
				'days'  => $days,
				'month' => $ym,
				'label' => date_i18n( 'Y. F', strtotime( $from ) ),
			)
		);
	}

	/**
	 * Egység kiemelt képe (settings.image_id).
	 *
	 * @param array $unit Egység.
	 * @return string
	 */
	protected static function unit_image( array $unit ) {
		$id = (int) ( $unit['settings']['image_id'] ?? 0 );
		if ( $id ) {
			$src = wp_get_attachment_image_url( $id, 'medium_large' );
			if ( $src ) {
				return $src;
			}
		}
		return '';
	}
}
