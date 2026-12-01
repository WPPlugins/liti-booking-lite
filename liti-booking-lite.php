<?php
/**
 * Plugin Name:       Liti Booking Lite – szállásfoglaló rendszer
 * Plugin URI:        https://liti.hu/bovitmenyek/liti-booking
 * Description:       Magyar szállásfoglaló rendszer apartmanoknak, vendégházaknak, panzióknak. Jutalékmentes foglalás a saját weboldalon: foglalási naptár, szezonális árak, idegenforgalmi adó, Szallas.hu- és Booking-naptárszinkron, magyar e-mailek, számlázási adatok.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Litauszki Ádám
 * Author URI:        https://liti.hu
 * Text Domain:       liti-booking-lite
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

define( 'LITIBL_VERSION', '1.0.0' );
define( 'LITIBL_DB_VERSION', '4' );
define( 'LITIBL_FILE', __FILE__ );
define( 'LITIBL_DIR', plugin_dir_path( __FILE__ ) );
define( 'LITIBL_URL', plugin_dir_url( __FILE__ ) );
define( 'LITIBL_SLUG', 'liti-booking-lite' );

/**
 * Betöltés.
 */
function litibl_bootstrap() {
	require_once LITIBL_DIR . 'includes/functions.php';
	require_once LITIBL_DIR . 'includes/class-litibl-install.php';
	require_once LITIBL_DIR . 'includes/class-litibl-logger.php';
	require_once LITIBL_DIR . 'includes/class-litibl-models.php';
	require_once LITIBL_DIR . 'includes/class-litibl-availability.php';
	require_once LITIBL_DIR . 'includes/class-litibl-pricing.php';
	require_once LITIBL_DIR . 'includes/class-litibl-booking.php';
	require_once LITIBL_DIR . 'includes/class-litibl-emails.php';
	require_once LITIBL_DIR . 'includes/class-litibl-ical.php';
	require_once LITIBL_DIR . 'includes/class-litibl-portal.php';
	require_once LITIBL_DIR . 'includes/class-litibl-frontend.php';
	require_once LITIBL_DIR . 'includes/class-litibl-cron.php';
	require_once LITIBL_DIR . 'includes/class-litibl-reports.php';
	require_once LITIBL_DIR . 'includes/class-litibl-modules.php';

	if ( is_admin() ) {
		require_once LITIBL_DIR . 'includes/admin/class-litibl-admin.php';
		require_once LITIBL_DIR . 'includes/admin/class-litibl-admin-actions.php';
		require_once LITIBL_DIR . 'includes/admin/class-litibl-admin-ajax.php';
		require_once LITIBL_DIR . 'includes/admin/class-litibl-wizard.php';
	}

	LITIBL_Install::init();
	LITIBL_Ical::init();
	LITIBL_Portal::init();
	LITIBL_Frontend::init();
	LITIBL_Cron::init();
	LITIBL_Modules::init();

	if ( is_admin() ) {
		LITIBL_Admin::init();
		LITIBL_Admin_Actions::init();
		LITIBL_Admin_Ajax::init();
		LITIBL_Wizard::init();
	}


	/**
	 * A bővítmény betöltődött — a külön megvásárolható modulok (SimplePay, Barion,
	 * Számlázz.hu, Billingo, SMS, dinamikus árazás, csatorna-API…) ide akaszkodnak.
	 */
	do_action( 'litibl_loaded' );
}
add_action( 'plugins_loaded', 'litibl_bootstrap', 15 );

/**
 * Aktiválás.
 */
function litibl_activate() {
	require_once LITIBL_DIR . 'includes/functions.php';
	require_once LITIBL_DIR . 'includes/class-litibl-install.php';
	LITIBL_Install::install();
	update_option( 'litibl_flush_rewrite', 1, false );
	if ( ! get_option( 'litibl_wizard_done' ) ) {
		update_option( 'litibl_do_wizard_redirect', 1, false );
	}
}
register_activation_hook( __FILE__, 'litibl_activate' );

/**
 * Deaktiválás — az adatok maradnak.
 */
function litibl_deactivate() {
	wp_clear_scheduled_hook( 'litibl_cron_hourly' );
	wp_clear_scheduled_hook( 'litibl_cron_daily' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'litibl_deactivate' );

/**
 * Gyorslinkek a bővítménylistában.
 *
 * @param array $links Linkek.
 * @return array
 */
function litibl_plugin_links( $links ) {
	$own = array(
		'<a href="' . esc_url( admin_url( 'admin.php?page=liti-booking-lite' ) ) . '">' . esc_html__( 'Áttekintés', 'liti-booking-lite' ) . '</a>',
	);
	return array_merge( $own, $links );
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'litibl_plugin_links' );
