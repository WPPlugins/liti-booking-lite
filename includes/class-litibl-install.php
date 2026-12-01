<?php
/**
 * Telepítés, táblák, alapadatok.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Install
 */
class LITIBL_Install {

	/**
	 * Hookok.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );
	}

	/**
	 * Verzióváltáskor frissítés.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'litibl_db_version' ) !== LITIBL_DB_VERSION ) {
			self::install();
		}
		if ( get_option( 'litibl_flush_rewrite' ) ) {
			delete_option( 'litibl_flush_rewrite' );
			flush_rewrite_rules();
		}
	}

	/**
	 * Táblák létrehozása.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		$sql   = array();
		$sql[] = 'CREATE TABLE ' . litibl_table( 'properties' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(190) NOT NULL DEFAULT '',
			type VARCHAR(40) NOT NULL DEFAULT 'vendeghaz',
			status VARCHAR(20) NOT NULL DEFAULT 'active',
			short_desc TEXT NULL,
			description LONGTEXT NULL,
			address VARCHAR(255) NOT NULL DEFAULT '',
			city VARCHAR(120) NOT NULL DEFAULT '',
			zip VARCHAR(12) NOT NULL DEFAULT '',
			lat VARCHAR(30) NOT NULL DEFAULT '',
			lng VARCHAR(30) NOT NULL DEFAULT '',
			phone VARCHAR(40) NOT NULL DEFAULT '',
			email VARCHAR(190) NOT NULL DEFAULT '',
			website VARCHAR(190) NOT NULL DEFAULT '',
			ntak_id VARCHAR(40) NOT NULL DEFAULT '',
			rating VARCHAR(40) NOT NULL DEFAULT '',
			checkin_time VARCHAR(11) NOT NULL DEFAULT '14:00',
			checkout_time VARCHAR(11) NOT NULL DEFAULT '10:00',
			settings LONGTEXT NULL,
			created_at DATETIME NULL,
			PRIMARY KEY (id),
			KEY status (status)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'units' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			property_id BIGINT UNSIGNED NOT NULL,
			name VARCHAR(190) NOT NULL DEFAULT '',
			type VARCHAR(30) NOT NULL DEFAULT 'apartman',
			status VARCHAR(20) NOT NULL DEFAULT 'active',
			quantity INT UNSIGNED NOT NULL DEFAULT 1,
			base_capacity INT UNSIGNED NOT NULL DEFAULT 2,
			max_adults INT UNSIGNED NOT NULL DEFAULT 2,
			max_children INT UNSIGNED NOT NULL DEFAULT 2,
			extra_beds INT UNSIGNED NOT NULL DEFAULT 0,
			area VARCHAR(20) NOT NULL DEFAULT '',
			description TEXT NULL,
			base_price DECIMAL(12,2) NOT NULL DEFAULT 0,
			price_mode VARCHAR(10) NOT NULL DEFAULT 'unit',
			included_persons INT UNSIGNED NOT NULL DEFAULT 0,
			extra_person_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
			cleaning_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
			deposit_type VARCHAR(10) NOT NULL DEFAULT 'none',
			deposit_value DECIMAL(12,2) NOT NULL DEFAULT 0,
			min_nights INT UNSIGNED NOT NULL DEFAULT 1,
			max_nights INT UNSIGNED NOT NULL DEFAULT 0,
			buffer_days INT UNSIGNED NOT NULL DEFAULT 0,
			arrival_days VARCHAR(20) NOT NULL DEFAULT '',
			settings LONGTEXT NULL,
			ical_token VARCHAR(64) NOT NULL DEFAULT '',
			sort INT NOT NULL DEFAULT 0,
			PRIMARY KEY (id),
			KEY property_id (property_id),
			KEY ical_token (ical_token)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'rates' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			property_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			unit_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			name VARCHAR(120) NOT NULL DEFAULT '',
			date_from DATE NULL,
			date_to DATE NULL,
			price DECIMAL(12,2) NOT NULL DEFAULT 0,
			weekend_price DECIMAL(12,2) NOT NULL DEFAULT 0,
			min_nights INT UNSIGNED NOT NULL DEFAULT 0,
			priority INT NOT NULL DEFAULT 10,
			active TINYINT(1) NOT NULL DEFAULT 1,
			PRIMARY KEY (id),
			KEY unit_id (unit_id),
			KEY dates (date_from, date_to)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'bookings' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			code VARCHAR(30) NOT NULL DEFAULT '',
			property_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			unit_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			qty INT UNSIGNED NOT NULL DEFAULT 1,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			date_from DATE NULL,
			date_to DATE NULL,
			nights INT UNSIGNED NOT NULL DEFAULT 0,
			adults INT UNSIGNED NOT NULL DEFAULT 1,
			children INT UNSIGNED NOT NULL DEFAULT 0,
			child_ages VARCHAR(120) NOT NULL DEFAULT '',
			guest_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			source VARCHAR(20) NOT NULL DEFAULT 'direct',
			channel VARCHAR(60) NOT NULL DEFAULT '',
			accommodation_total DECIMAL(12,2) NOT NULL DEFAULT 0,
			extras_total DECIMAL(12,2) NOT NULL DEFAULT 0,
			cleaning_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
			ifa_total DECIMAL(12,2) NOT NULL DEFAULT 0,
			discount_total DECIMAL(12,2) NOT NULL DEFAULT 0,
			coupon_code VARCHAR(60) NOT NULL DEFAULT '',
			total DECIMAL(12,2) NOT NULL DEFAULT 0,
			deposit_due DECIMAL(12,2) NOT NULL DEFAULT 0,
			currency VARCHAR(8) NOT NULL DEFAULT 'HUF',
			breakdown LONGTEXT NULL,
			guest_note TEXT NULL,
			admin_note TEXT NULL,
			arrival_time VARCHAR(20) NOT NULL DEFAULT '',
			payment_method VARCHAR(30) NOT NULL DEFAULT '',
			billing LONGTEXT NULL,
			portal_token VARCHAR(64) NOT NULL DEFAULT '',
			external_uid VARCHAR(190) NOT NULL DEFAULT '',
			expires_at DATETIME NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY (id),
			KEY unit_dates (unit_id, date_from, date_to),
			KEY status (status),
			KEY guest_id (guest_id),
			KEY portal_token (portal_token),
			KEY external_uid (external_uid)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'booking_services' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			booking_id BIGINT UNSIGNED NOT NULL,
			service_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			name VARCHAR(190) NOT NULL DEFAULT '',
			qty INT UNSIGNED NOT NULL DEFAULT 1,
			unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
			total DECIMAL(12,2) NOT NULL DEFAULT 0,
			PRIMARY KEY (id),
			KEY booking_id (booking_id)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'payments' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			booking_id BIGINT UNSIGNED NOT NULL,
			amount DECIMAL(12,2) NOT NULL DEFAULT 0,
			method VARCHAR(30) NOT NULL DEFAULT 'transfer',
			status VARCHAR(20) NOT NULL DEFAULT 'done',
			note VARCHAR(255) NOT NULL DEFAULT '',
			paid_at DATETIME NULL,
			created_at DATETIME NULL,
			PRIMARY KEY (id),
			KEY booking_id (booking_id)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'guests' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(190) NOT NULL DEFAULT '',
			email VARCHAR(190) NOT NULL DEFAULT '',
			phone VARCHAR(60) NOT NULL DEFAULT '',
			billing LONGTEXT NULL,
			note TEXT NULL,
			marketing_ok TINYINT(1) NOT NULL DEFAULT 0,
			vip TINYINT(1) NOT NULL DEFAULT 0,
			blacklist TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NULL,
			PRIMARY KEY (id),
			KEY email (email)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'services' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			property_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			name VARCHAR(190) NOT NULL DEFAULT '',
			description VARCHAR(255) NOT NULL DEFAULT '',
			price DECIMAL(12,2) NOT NULL DEFAULT 0,
			price_type VARCHAR(20) NOT NULL DEFAULT 'once',
			max_qty INT UNSIGNED NOT NULL DEFAULT 1,
			active TINYINT(1) NOT NULL DEFAULT 1,
			sort INT NOT NULL DEFAULT 0,
			PRIMARY KEY (id),
			KEY property_id (property_id)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'coupons' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			code VARCHAR(60) NOT NULL DEFAULT '',
			type VARCHAR(10) NOT NULL DEFAULT 'percent',
			amount DECIMAL(12,2) NOT NULL DEFAULT 0,
			valid_from DATE NULL,
			valid_to DATE NULL,
			min_nights INT UNSIGNED NOT NULL DEFAULT 0,
			min_total DECIMAL(12,2) NOT NULL DEFAULT 0,
			max_uses INT UNSIGNED NOT NULL DEFAULT 0,
			used INT UNSIGNED NOT NULL DEFAULT 0,
			unit_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			active TINYINT(1) NOT NULL DEFAULT 1,
			PRIMARY KEY (id),
			UNIQUE KEY code (code)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'closures' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			unit_id BIGINT UNSIGNED NOT NULL,
			date_from DATE NULL,
			date_to DATE NULL,
			kind VARCHAR(20) NOT NULL DEFAULT 'closed',
			note VARCHAR(190) NOT NULL DEFAULT '',
			PRIMARY KEY (id),
			KEY unit_id (unit_id)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'ical_feeds' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			unit_id BIGINT UNSIGNED NOT NULL,
			label VARCHAR(120) NOT NULL DEFAULT '',
			url TEXT NULL,
			active TINYINT(1) NOT NULL DEFAULT 1,
			last_sync DATETIME NULL,
			last_status VARCHAR(190) NOT NULL DEFAULT '',
			PRIMARY KEY (id),
			KEY unit_id (unit_id)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'email_log' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			booking_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			recipient VARCHAR(190) NOT NULL DEFAULT '',
			subject VARCHAR(255) NOT NULL DEFAULT '',
			template VARCHAR(60) NOT NULL DEFAULT '',
			status VARCHAR(20) NOT NULL DEFAULT 'sent',
			error VARCHAR(255) NOT NULL DEFAULT '',
			created_at DATETIME NULL,
			PRIMARY KEY (id),
			KEY booking_id (booking_id)
		) {$charset};";

		$sql[] = 'CREATE TABLE ' . litibl_table( 'log' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			booking_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			action VARCHAR(60) NOT NULL DEFAULT '',
			detail TEXT NULL,
			created_at DATETIME NULL,
			PRIMARY KEY (id),
			KEY booking_id (booking_id),
			KEY action (action)
		) {$charset};";

		foreach ( $sql as $query ) {
			dbDelta( $query );
		}

		$defaults = array(
			'currency'            => 'HUF',
			'booking_prefix'      => 'LB',
			'default_status'      => 'pending',
			'auto_confirm'        => 0,
			'hold_hours'          => 48,
			'bank_owner'          => '',
			'bank_name'           => '',
			'bank_account'        => '',
			'admin_email'         => get_option( 'admin_email' ),
			'pre_arrival_days'    => 3,
			'child_bands'         => array(
				array( 'to_age' => 2, 'percent' => 100 ),
				array( 'to_age' => 6, 'percent' => 50 ),
				array( 'to_age' => 13, 'percent' => 30 ),
			),
			'ifa_mode'            => 'fix',
			'ifa_amount'          => 500,
			'ifa_exempt_age'      => 18,
			'longstay_nights'     => 0,
			'longstay_percent'    => 0,
			'primary_color'       => '#0a7c5c',
		);
		$current = get_option( 'litibl_settings', array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}
		update_option( 'litibl_settings', array_merge( $defaults, $current ), false );
		update_option( 'litibl_db_version', LITIBL_DB_VERSION, false );

		if ( ! wp_next_scheduled( 'litibl_cron_hourly' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'litibl_cron_hourly' );
		}
		if ( ! wp_next_scheduled( 'litibl_cron_daily' ) ) {
			wp_schedule_event( strtotime( 'tomorrow 06:00' ), 'daily', 'litibl_cron_daily' );
		}
	}
}
