<?php
/**
 * Admin felület: menü, assetek, nézet-betöltő.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Admin
 */
class LITIBL_Admin {

	/**
	 * Hookok.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_redirect_to_wizard' ) );
	}

	/**
	 * Aktiválás után egyszer a beállítási varázslóra irányít.
	 * Az admin_init-ben fut, amikor még nem ment ki tartalom (az admin_notices-ben már késő lenne).
	 *
	 * @return void
	 */
	public static function maybe_redirect_to_wizard() {
		if ( ! get_option( 'litibl_do_wizard_redirect' ) ) {
			return;
		}
		if ( wp_doing_ajax() || is_network_admin() || ! current_user_can( litibl_cap() ) ) {
			return;
		}
		delete_option( 'litibl_do_wizard_redirect' );
		// Több bővítmény együttes aktiválásakor nem szakítjuk meg a folyamatot.
		if ( isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=litibl-wizard' ) );
		exit;
	}

	/**
	 * Menü.
	 *
	 * @return void
	 */
	public static function menu() {
		$cap = litibl_cap();

		add_menu_page( 'Liti Booking', 'Liti Booking', $cap, 'liti-booking-lite', array( __CLASS__, 'page_dashboard' ), 'dashicons-calendar-alt', 57 );
		add_submenu_page( 'liti-booking-lite', __( 'Áttekintés', 'liti-booking-lite' ), __( 'Áttekintés', 'liti-booking-lite' ), $cap, 'liti-booking-lite', array( __CLASS__, 'page_dashboard' ) );
		add_submenu_page( 'liti-booking-lite', __( 'Naptár', 'liti-booking-lite' ), __( 'Naptár', 'liti-booking-lite' ), $cap, 'litibl-calendar', array( __CLASS__, 'page_calendar' ) );
		add_submenu_page( 'liti-booking-lite', __( 'Foglalások', 'liti-booking-lite' ), __( 'Foglalások', 'liti-booking-lite' ), $cap, 'litibl-bookings', array( __CLASS__, 'page_bookings' ) );
		add_submenu_page( 'liti-booking-lite', __( 'Szállások', 'liti-booking-lite' ), __( 'Szállások', 'liti-booking-lite' ), $cap, 'litibl-properties', array( __CLASS__, 'page_properties' ) );
		add_submenu_page( 'liti-booking-lite', __( 'Árak', 'liti-booking-lite' ), __( 'Árak', 'liti-booking-lite' ), $cap, 'litibl-pricing', array( __CLASS__, 'page_pricing' ) );
		add_submenu_page( 'liti-booking-lite', __( 'Vendégek', 'liti-booking-lite' ), __( 'Vendégek', 'liti-booking-lite' ), $cap, 'litibl-guests', array( __CLASS__, 'page_guests' ) );
		add_submenu_page( 'liti-booking-lite', __( 'E-mailek', 'liti-booking-lite' ), __( 'E-mailek', 'liti-booking-lite' ), $cap, 'litibl-emails', array( __CLASS__, 'page_emails' ) );
		add_submenu_page( 'liti-booking-lite', __( 'Kimutatások', 'liti-booking-lite' ), __( 'Kimutatások', 'liti-booking-lite' ), $cap, 'litibl-reports', array( __CLASS__, 'page_reports' ) );
		add_submenu_page( 'liti-booking-lite', __( 'Beállítások', 'liti-booking-lite' ), __( 'Beállítások', 'liti-booking-lite' ), $cap, 'litibl-settings', array( __CLASS__, 'page_settings' ) );
		add_submenu_page( 'liti-booking-lite', __( 'Modulok', 'liti-booking-lite' ), __( 'Modulok', 'liti-booking-lite' ), $cap, 'litibl-modules', array( __CLASS__, 'page_modules' ) );

		// Varázsló — menüben nem látszik.
		add_submenu_page( 'liti-booking-lite', __( 'Beállítási varázsló', 'liti-booking-lite' ), __( 'Varázsló', 'liti-booking-lite' ), $cap, 'litibl-wizard', array( 'LITIBL_Wizard', 'render' ) );
		// Csak a menü kirajzolásakor rejtjük el: a regisztráció után azonnal levett
		// almenü-oldalt a WordPress jogosultság-ellenőrzése már nem engedné megnyitni.
		add_action(
			'admin_head',
			static function () {
				remove_submenu_page( 'liti-booking-lite', 'litibl-wizard' );
			}
		);
	}

	/**
	 * Assetek.
	 *
	 * @param string $hook Oldal.
	 * @return void
	 */
	public static function assets( $hook ) {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'liti-booking-lite' !== $page && 0 !== strpos( $page, 'litibl-' ) ) {
			return;
		}

		wp_enqueue_style( 'litibl-admin', LITIBL_URL . 'assets/admin.css', array(), LITIBL_VERSION );
		wp_enqueue_script( 'litibl-admin', LITIBL_URL . 'assets/admin.js', array( 'jquery' ), LITIBL_VERSION, true );
		wp_localize_script(
			'litibl-admin',
			'litiblAdmin',
			array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'litibl_admin' ),
				'statuses' => litibl_statuses(),
				'i18n'     => array(
					'confirm'  => __( 'Biztos vagy benne? Ez nem vonható vissza.', 'liti-booking-lite' ),
					'loading'  => __( 'Betöltés…', 'liti-booking-lite' ),
					'saved'    => __( 'Mentve.', 'liti-booking-lite' ),
					'error'    => __( 'Hiba történt.', 'liti-booking-lite' ),
					'copied'   => __( 'Vágólapra másolva.', 'liti-booking-lite' ),
				),
			)
		);
	}

	/**
	 * Nézet betöltése.
	 *
	 * @param string $view Nézet.
	 * @param array  $args Változók.
	 * @return void
	 */
	public static function view( $view, $args = array() ) {
		if ( ! current_user_can( litibl_cap() ) ) {
			wp_die( esc_html__( 'Nincs jogosultságod ehhez az oldalhoz.', 'liti-booking-lite' ) );
		}
		$file = LITIBL_DIR . 'includes/admin/views/' . $view . '.php';
		if ( ! file_exists( $file ) ) {
			echo '<div class="wrap"><p>Hiányzó nézet: ' . esc_html( $view ) . '</p></div>';
			return;
		}
		// phpcs:ignore WordPress.PHP.DontExtract
		extract( $args );
		include $file;
	}

	/**
	 * Oldalak.
	 */
	public static function page_dashboard() {
		self::view( 'dashboard', array( 'stats' => LITIBL_Reports::dashboard() ) );
	}

	public static function page_calendar() {
		self::view( 'calendar' );
	}

	public static function page_bookings() {
		$booking_id = isset( $_GET['booking'] ) ? (int) $_GET['booking'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $booking_id ) {
			$booking = LITIBL_Booking::get( $booking_id );
			self::view( 'booking-detail', array( 'booking' => $booking ) );
			return;
		}
		self::view( 'bookings' );
	}

	public static function page_properties() {
		// phpcs:disable WordPress.Security.NonceVerification
		$edit_property = isset( $_GET['property'] ) ? (int) $_GET['property'] : 0;
		$edit_unit     = isset( $_GET['unit'] ) ? (int) $_GET['unit'] : 0;
		$new           = isset( $_GET['new'] ) ? sanitize_key( wp_unslash( $_GET['new'] ) ) : '';
		// phpcs:enable
		self::view(
			'properties',
			array(
				'edit_property' => $edit_property,
				'edit_unit'     => $edit_unit,
				'new'           => $new,
			)
		);
	}

	public static function page_pricing() {
		self::view( 'pricing' );
	}

	public static function page_guests() {
		self::view( 'guests' );
	}

	public static function page_emails() {
		self::view( 'emails' );
	}

	public static function page_reports() {
		self::view( 'reports' );
	}

	public static function page_settings() {
		self::view( 'settings' );
	}

	public static function page_modules() {
		self::view( 'modules' );
	}

	/**
	 * Értesítések.
	 *
	 * @return void
	 */
	public static function notices() {
		// Művelet-visszajelzés.
		// phpcs:disable WordPress.Security.NonceVerification
		if ( isset( $_GET['litibl_msg'] ) ) {
			$type = isset( $_GET['litibl_type'] ) && 'error' === sanitize_key( wp_unslash( $_GET['litibl_type'] ) ) ? 'error' : 'success';
			printf(
				'<div class="notice notice-%1$s is-dismissible"><p><strong>Liti Booking:</strong> %2$s</p></div>',
				esc_attr( $type ),
				esc_html( sanitize_text_field( wp_unslash( $_GET['litibl_msg'] ) ) )
			);
		}
		// phpcs:enable
	}

	/**
	 * Visszairányítás üzenettel (admin-post kezelőkből).
	 *
	 * @param string $url     Cél.
	 * @param string $message Üzenet.
	 * @param string $type    success|error.
	 * @return void
	 */
	public static function back( $url, $message = '', $type = 'success' ) {
		if ( $message ) {
			$url = add_query_arg(
				array(
					'litibl_msg'  => rawurlencode( $message ),
					'litibl_type' => $type,
				),
				$url
			);
		}
		wp_safe_redirect( $url );
		exit;
	}
}
