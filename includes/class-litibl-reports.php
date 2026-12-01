<?php
/**
 * Kimutatások: vezérlőpult-adatok, havi bevétel, kihasználtság, IFA-riport.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Reports
 */
class LITIBL_Reports {

	/**
	 * Vezérlőpult-számok.
	 *
	 * @return array
	 */
	public static function dashboard() {
		global $wpdb;
		$b     = litibl_table( 'bookings' );
		$today = current_time( 'Y-m-d' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$arrivals   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE date_from = %s AND status IN ('confirmed','deposit_paid','paid','pending','await_pay','external')", $b, $today ) );
		$departures = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE date_to = %s AND status IN ('confirmed','deposit_paid','paid','checked_in','external')", $b, $today ) );
		$staying    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE date_from <= %s AND date_to > %s AND status IN ('confirmed','deposit_paid','paid','checked_in','external')", $b, $today, $today ) );
		$awaiting   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status IN ('pending','await_pay')", $b ) );
		$new_week   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE created_at >= %s AND source <> 'ical'", $b, gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ) );
		$cancels    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'cancelled' AND updated_at >= %s", $b, gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ) );

		$month_start = gmdate( 'Y-m-01' );
		$revenue     = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(total),0) FROM %i WHERE date_from >= %s AND date_from < %s AND status NOT IN ('cancelled','expired','inquiry','quoted','no_show','refunded')",
				$b,
				$month_start,
				gmdate( 'Y-m-d', strtotime( $month_start . ' +1 month' ) )
			)
		);
		// phpcs:enable

		return array(
			'arrivals'    => $arrivals,
			'departures'  => $departures,
			'staying'     => $staying,
			'awaiting'    => $awaiting,
			'new_week'    => $new_week,
			'cancels_30'  => $cancels,
			'occupancy'   => self::occupancy( $month_start, gmdate( 'Y-m-d', strtotime( $month_start . ' +1 month' ) ) ),
			'month_rev'   => $revenue,
		);
	}

	/**
	 * Kihasználtság egy időszakban (foglalt éj / kapacitás-éj).
	 *
	 * @param string $from Kezdet.
	 * @param string $to   Vég.
	 * @return float Százalék.
	 */
	public static function occupancy( $from, $to ) {
		$units = LITIBL_Unit::all( 0, true );
		if ( ! $units ) {
			return 0.0;
		}
		$days = litibl_nights( $from, $to );
		if ( $days < 1 ) {
			return 0.0;
		}

		$capacity_nights = 0;
		$used_nights     = 0;
		foreach ( $units as $unit ) {
			$capacity_nights += max( 1, (int) $unit['quantity'] ) * $days;
			$map              = LITIBL_Availability::usage_map( $unit, $from, $to );
			foreach ( $map as $used ) {
				$used_nights += min( $used, max( 1, (int) $unit['quantity'] ) );
			}
		}

		return $capacity_nights ? round( $used_nights / $capacity_nights * 100, 1 ) : 0.0;
	}

	/**
	 * Havi összesítő egy évre.
	 *
	 * @param int $year Év.
	 * @return array hónap => {bookings, nights, revenue, ifa}
	 */
	public static function monthly( $year ) {
		global $wpdb;
		$b = litibl_table( 'bookings' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE_FORMAT(date_from, '%%Y-%%m') AS ym,
				        COUNT(*) AS bookings, SUM(nights) AS nights, SUM(total) AS revenue,
				        SUM(ifa_total) AS ifa, SUM(extras_total) AS extras
				 FROM %i
				 WHERE YEAR(date_from) = %d AND status NOT IN ('cancelled','expired','inquiry','quoted','no_show','refunded')
				 GROUP BY ym ORDER BY ym ASC",
				$b,
				(int) $year
			),
			ARRAY_A
		);
		// phpcs:enable

		$out = array();
		foreach ( $rows as $row ) {
			$out[ $row['ym'] ] = $row;
		}
		return $out;
	}

	/**
	 * IFA-kimutatás egy hónapra, vendégéjszaka-bontással.
	 *
	 * @param string $ym Y-m.
	 * @return array {rows, total_ifa, total_nights}
	 */
	public static function ifa_report( $ym ) {
		global $wpdb;
		$b    = litibl_table( 'bookings' );
		$from = $ym . '-01';
		$to   = gmdate( 'Y-m-d', strtotime( $from . ' +1 month' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$bookings = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT b.*, g.name AS guest_name FROM %i b LEFT JOIN %i g ON g.id = b.guest_id
				 WHERE b.date_from < %s AND b.date_to > %s
				   AND b.status IN ('confirmed','deposit_paid','paid','checked_in','checked_out','external')
				 ORDER BY b.date_from ASC",
				$b,
				litibl_table( 'guests' ),
				$to,
				$from
			),
			ARRAY_A
		);
		// phpcs:enable

		$rows         = array();
		$total_ifa    = 0.0;
		$total_nights = 0;

		foreach ( $bookings as $bk ) {
			// A hónapra eső éjszakák.
			$stay_from = max( $bk['date_from'], $from );
			$stay_to   = min( $bk['date_to'], $to );
			$nights    = litibl_nights( $stay_from, $stay_to );
			if ( $nights < 1 ) {
				continue;
			}
			$share = (int) $bk['nights'] > 0 ? $nights / (int) $bk['nights'] : 1;
			$ifa   = round( (float) $bk['ifa_total'] * $share, 0 );

			$rows[] = array(
				'code'   => $bk['code'],
				'guest'  => $bk['guest_name'],
				'from'   => $stay_from,
				'to'     => $stay_to,
				'adults' => (int) $bk['adults'],
				'nights' => $nights,
				'ifa'    => $ifa,
			);
			$total_ifa    += $ifa;
			$total_nights += $nights * (int) $bk['adults'];
		}

		return array(
			'rows'         => $rows,
			'total_ifa'    => $total_ifa,
			'total_nights' => $total_nights,
		);
	}

	/**
	 * IFA CSV-export.
	 *
	 * @param string $ym Y-m.
	 * @return string CSV.
	 */
	public static function ifa_csv( $ym ) {
		$report = self::ifa_report( $ym );
		$lines  = array( 'Foglalás;Vendég;Időszak kezdete;Időszak vége;Felnőttek;Éjszakák;IFA (Ft)' );
		foreach ( $report['rows'] as $row ) {
			$lines[] = implode(
				';',
				array(
					$row['code'],
					str_replace( ';', ',', (string) $row['guest'] ),
					$row['from'],
					$row['to'],
					$row['adults'],
					$row['nights'],
					number_format( (float) $row['ifa'], 0, ',', '' ),
				)
			);
		}
		$lines[] = ';;;;;Összesen;' . number_format( (float) $report['total_ifa'], 0, ',', '' );
		return "\xEF\xBB\xBF" . implode( "\r\n", $lines );
	}
}
