<?php
/**
 * Admin AJAX: naptáradatok, gyorsfoglalás, ár-előnézet.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Admin_Ajax
 */
class LITIBL_Admin_Ajax {

	/**
	 * Hookok.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_ajax_litibl_admin_calendar', array( __CLASS__, 'calendar' ) );
		add_action( 'wp_ajax_litibl_admin_quick_book', array( __CLASS__, 'quick_book' ) );
		add_action( 'wp_ajax_litibl_admin_quote', array( __CLASS__, 'quote' ) );
	}

	/**
	 * Ellenőrzés.
	 *
	 * @return void
	 */
	protected static function guard() {
		if ( ! current_user_can( litibl_cap() ) ) {
			wp_send_json_error( array( 'message' => __( 'Nincs jogosultságod.', 'liti-booking-lite' ) ), 403 );
		}
	}

	/**
	 * Naptár-mátrix egy hónapra.
	 *
	 * @return void
	 */
	public static function calendar() {
		check_ajax_referer( 'litibl_admin', 'nonce' );
		self::guard();

		$ym = sanitize_text_field( wp_unslash( $_POST['month'] ?? '' ) );
		if ( ! preg_match( '/^\d{4}-\d{2}$/', $ym ) ) {
			$ym = current_time( 'Y-m' );
		}
		$property = absint( wp_unslash( $_POST['property'] ?? 0 ) );
		$from     = $ym . '-01';
		$to       = gmdate( 'Y-m-d', strtotime( $from . ' +1 month' ) );
		$days     = (int) gmdate( 't', strtotime( $from ) );

		$statuses = litibl_statuses();
		$rows     = array();
		foreach ( LITIBL_Availability::calendar_matrix( $from, $to, $property ) as $entry ) {
			$unit     = $entry['unit'];
			$bookings = array();
			foreach ( $entry['bookings'] as $b ) {
				$def        = $statuses[ $b['status'] ] ?? array( 'label' => $b['status'], 'color' => '#666' );
				$bookings[] = array(
					'id'     => (int) $b['id'],
					'code'   => $b['code'],
					'guest'  => $b['guest_name'] ?: ( $b['channel'] ?: __( 'Külső foglalás', 'liti-booking-lite' ) ),
					'from'   => $b['date_from'],
					'to'     => $b['date_to'],
					'status' => $b['status'],
					'label'  => $def['label'],
					'color'  => $def['color'],
					'total'  => litibl_price( $b['total'], $b['currency'] ),
					'url'    => admin_url( 'admin.php?page=litibl-bookings&booking=' . (int) $b['id'] ),
				);
			}
			$closures = array();
			foreach ( $entry['closures'] as $c ) {
				$closures[] = array(
					'id'   => (int) $c['id'],
					'from' => $c['date_from'],
					'to'   => $c['date_to'],
					'kind' => $c['kind'],
					'note' => $c['note'],
				);
			}
			$rows[] = array(
				'unit_id'  => (int) $unit['id'],
				'name'     => $unit['name'],
				'quantity' => (int) $unit['quantity'],
				'bookings' => $bookings,
				'closures' => $closures,
			);
		}

		wp_send_json_success(
			array(
				'month' => $ym,
				'label' => date_i18n( 'Y. F', strtotime( $from ) ),
				'days'  => $days,
				'first' => $from,
				'today' => current_time( 'Y-m-d' ),
				'rows'  => $rows,
			)
		);
	}

	/**
	 * Gyorsfoglalás a naptárból.
	 *
	 * @return void
	 */
	public static function quick_book() {
		check_ajax_referer( 'litibl_admin', 'nonce' );
		self::guard();

		$booking = LITIBL_Booking::create(
			array(
				'unit_id'        => absint( wp_unslash( $_POST['unit_id'] ?? 0 ) ),
				'date_from'      => litibl_date( sanitize_text_field( wp_unslash( $_POST['from'] ?? '' ) ) ),
				'date_to'        => litibl_date( sanitize_text_field( wp_unslash( $_POST['to'] ?? '' ) ) ),
				'adults'         => max( 1, absint( wp_unslash( $_POST['adults'] ?? 2 ) ) ),
				'status'         => sanitize_key( $_POST['status'] ?? 'confirmed' ),
				'source'         => 'manual',
				'manual'         => true,
				'total_override' => sanitize_text_field( wp_unslash( $_POST['total'] ?? '' ) ),
				'admin_note'     => sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ),
				'guest'          => array(
					'name'  => sanitize_text_field( wp_unslash( $_POST['guest_name'] ?? '' ) ),
					'email' => sanitize_email( wp_unslash( $_POST['guest_email'] ?? '' ) ),
					'phone' => sanitize_text_field( wp_unslash( $_POST['guest_phone'] ?? '' ) ),
				),
			)
		);

		if ( is_wp_error( $booking ) ) {
			wp_send_json_error( array( 'message' => $booking->get_error_message() ) );
		}

		// Figyelmeztetés, ha kézzel ütköző foglalás jött létre.
		$unit    = LITIBL_Unit::get( (int) $booking['unit_id'] );
		$warning = '';
		if ( $unit && ! LITIBL_Availability::is_free( $unit, $booking['date_from'], $booking['date_to'], 0, (int) $booking['id'] ) ) {
			$warning = __( 'Figyelem: a foglalás átfedésben van egy másikkal!', 'liti-booking-lite' );
		}

		wp_send_json_success(
			array(
				'id'      => (int) $booking['id'],
				'code'    => $booking['code'],
				'url'     => admin_url( 'admin.php?page=litibl-bookings&booking=' . (int) $booking['id'] ),
				'warning' => $warning,
			)
		);
	}

	/**
	 * Ár-előnézet gyorsfoglaláshoz.
	 *
	 * @return void
	 */
	public static function quote() {
		check_ajax_referer( 'litibl_admin', 'nonce' );
		self::guard();
		$unit = LITIBL_Unit::get( absint( wp_unslash( $_POST['unit_id'] ?? 0 ) ) );
		if ( ! $unit ) {
			wp_send_json_error();
		}
		$quote = LITIBL_Pricing::quote(
			$unit,
			litibl_date( sanitize_text_field( wp_unslash( $_POST['from'] ?? '' ) ) ),
			litibl_date( sanitize_text_field( wp_unslash( $_POST['to'] ?? '' ) ) ),
			max( 1, absint( wp_unslash( $_POST['adults'] ?? 2 ) ) )
		);
		if ( is_wp_error( $quote ) ) {
			wp_send_json_error( array( 'message' => $quote->get_error_message() ) );
		}
		wp_send_json_success(
			array(
				'total'   => $quote['total'],
				'display' => litibl_price( $quote['total'], $quote['currency'] ),
				'nights'  => $quote['nights'],
			)
		);
	}
}
