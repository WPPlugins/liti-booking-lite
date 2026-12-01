<?php
/**
 * Beállítási varázsló — 20–30 perc alatt az első foglalható szállásig.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Wizard
 */
class LITIBL_Wizard {

	/**
	 * Hookok.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_litibl_wizard', array( __CLASS__, 'handle' ) );
	}

	/**
	 * Lépések.
	 *
	 * @return array
	 */
	public static function steps() {
		return array(
			1 => __( 'Szálláshely', 'liti-booking-lite' ),
			2 => __( 'Szállásegység', 'liti-booking-lite' ),
			3 => __( 'Árak', 'liti-booking-lite' ),
			4 => __( 'Szabályok és IFA', 'liti-booking-lite' ),
			5 => __( 'Fizetés és e-mail', 'liti-booking-lite' ),
			6 => __( 'Foglalási oldal', 'liti-booking-lite' ),
			7 => __( 'Kész!', 'liti-booking-lite' ),
		);
	}

	/**
	 * Renderelés.
	 *
	 * @return void
	 */
	public static function render() {
		$step = isset( $_GET['step'] ) ? max( 1, min( 7, (int) $_GET['step'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		LITIBL_Admin::view( 'wizard', array( 'step' => $step ) );
	}

	/**
	 * Lépések feldolgozása.
	 *
	 * @return void
	 */
	public static function handle() {
		if ( ! current_user_can( litibl_cap() ) ) {
			wp_die( esc_html__( 'Nincs jogosultságod.', 'liti-booking-lite' ) );
		}
		check_admin_referer( 'litibl_wizard' );

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$step = absint( wp_unslash( $_POST['step'] ?? 1 ) );
		$next = $step + 1;

		switch ( $step ) {
			case 1:
				$property_id = LITIBL_Property::save(
					array(
						'name'          => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
						'type'          => sanitize_key( $_POST['type'] ?? 'vendeghaz' ),
						'city'          => sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) ),
						'address'       => sanitize_text_field( wp_unslash( $_POST['address'] ?? '' ) ),
						'phone'         => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
						'email'         => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
						'checkin_time'  => sanitize_text_field( wp_unslash( $_POST['checkin_time'] ?? '14:00' ) ),
						'checkout_time' => sanitize_text_field( wp_unslash( $_POST['checkout_time'] ?? '10:00' ) ),
					),
					(int) get_option( 'litibl_wizard_property', 0 )
				);
				update_option( 'litibl_wizard_property', $property_id, false );
				break;

			case 2:
				$unit_id = LITIBL_Unit::save(
					array(
						'property_id'   => (int) get_option( 'litibl_wizard_property', 0 ),
						'name'          => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
						'type'          => sanitize_key( $_POST['type'] ?? 'apartman' ),
						'quantity'      => max( 1, absint( wp_unslash( $_POST['quantity'] ?? 1 ) ) ),
						'max_adults'    => max( 1, absint( wp_unslash( $_POST['max_adults'] ?? 2 ) ) ),
						'max_children'  => absint( wp_unslash( $_POST['max_children'] ?? 2 ) ),
						'base_capacity' => max( 1, absint( wp_unslash( $_POST['max_adults'] ?? 2 ) ) ),
					),
					(int) get_option( 'litibl_wizard_unit', 0 )
				);
				update_option( 'litibl_wizard_unit', $unit_id, false );
				break;

			case 3:
				$unit_id = (int) get_option( 'litibl_wizard_unit', 0 );
				if ( $unit_id ) {
					LITIBL_Unit::save(
						array(
							'base_price'   => (float) str_replace( ',', '.', (string) ( $_POST['base_price'] ?? 0 ) ),
							'cleaning_fee' => (float) str_replace( ',', '.', (string) ( $_POST['cleaning_fee'] ?? 0 ) ),
							'min_nights'   => max( 1, absint( wp_unslash( $_POST['min_nights'] ?? 1 ) ) ),
						),
						$unit_id
					);
					$season_price = (float) str_replace( ',', '.', (string) ( $_POST['season_price'] ?? 0 ) );
					$season_from  = litibl_date( sanitize_text_field( wp_unslash( $_POST['season_from'] ?? '' ) ) );
					$season_to    = litibl_date( sanitize_text_field( wp_unslash( $_POST['season_to'] ?? '' ) ) );
					if ( $season_price > 0 && $season_from && $season_to ) {
						LITIBL_Rate::save(
							array(
								'property_id' => (int) get_option( 'litibl_wizard_property', 0 ),
								'unit_id'     => $unit_id,
								'name'        => __( 'Főszezon', 'liti-booking-lite' ),
								'date_from'   => $season_from,
								'date_to'     => $season_to,
								'price'       => $season_price,
								'priority'    => 20,
								'active'      => 1,
							)
						);
					}
				}
				break;

			case 4:
				$property_id = (int) get_option( 'litibl_wizard_property', 0 );
				$property    = LITIBL_Property::get( $property_id );
				if ( $property ) {
					$settings                   = $property['settings'];
					$settings['ifa_mode']       = in_array( sanitize_key( wp_unslash( $_POST['ifa_mode'] ?? '' ) ), array( 'none', 'fix', 'percent' ), true ) ? sanitize_key( wp_unslash( $_POST['ifa_mode'] ) ) : 'fix';
					$settings['ifa_amount']     = (float) str_replace( ',', '.', (string) ( $_POST['ifa_amount'] ?? 0 ) );
					$settings['ifa_exempt_age'] = absint( wp_unslash( $_POST['ifa_exempt_age'] ?? 18 ) );
					LITIBL_Property::save( array( 'settings' => $settings ), $property_id );
				}
				litibl_update_settings(
					array(
						'auto_confirm' => isset( $_POST['auto_confirm'] ) ? 1 : 0,
						'hold_hours'   => max( 0, absint( wp_unslash( $_POST['hold_hours'] ?? 48 ) ) ),
					)
				);
				break;

			case 5:
				litibl_update_settings(
					array(
						'bank_owner'   => sanitize_text_field( wp_unslash( $_POST['bank_owner'] ?? '' ) ),
						'bank_account' => sanitize_text_field( wp_unslash( $_POST['bank_account'] ?? '' ) ),
						'admin_email'  => sanitize_email( wp_unslash( $_POST['admin_email'] ?? '' ) ),
					)
				);
				break;

			case 6:
				litibl_update_settings( array( 'show_credit' => empty( $_POST['show_credit'] ) ? 0 : 1 ) );
				// Foglalási oldal automatikus létrehozása.
				if ( ! empty( $_POST['create_page'] ) ) {
					$existing = (int) get_option( 'litibl_booking_page', 0 );
					if ( ! $existing || ! get_post( $existing ) ) {
						$page_id = wp_insert_post(
							array(
								'post_title'   => __( 'Foglalás', 'liti-booking-lite' ),
								'post_content' => '[liti_foglalas]',
								'post_status'  => 'publish',
								'post_type'    => 'page',
							)
						);
						if ( $page_id && ! is_wp_error( $page_id ) ) {
							update_option( 'litibl_booking_page', (int) $page_id, false );
						}
					}
				}
				update_option( 'litibl_wizard_done', 1, false );
				break;
		}
		// phpcs:enable

		wp_safe_redirect( admin_url( 'admin.php?page=litibl-wizard&step=' . $next ) );
		exit;
	}
}
