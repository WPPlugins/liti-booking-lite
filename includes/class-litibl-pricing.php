<?php
/**
 * Árképzési motor: alapárak, szezonok, hétvégi ár, gyerekárak, felárak,
 * hosszú tartózkodás kedvezmény, IFA, takarítási díj, előleg, kupon.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Pricing
 */
class LITIBL_Pricing {

	/**
	 * Teljes árkalkuláció egy egységre.
	 *
	 * @param array  $unit       Egység.
	 * @param string $from       Érkezés (Y-m-d).
	 * @param string $to         Távozás.
	 * @param int    $adults     Felnőttek.
	 * @param array  $child_ages Gyerekek életkorai.
	 * @param array  $services   [ service_id => qty ].
	 * @param string $coupon_code Kupon.
	 * @param int    $qty        Egység-darabszám.
	 * @return array|WP_Error Bontás.
	 */
	public static function quote( array $unit, $from, $to, $adults, array $child_ages = array(), array $services = array(), $coupon_code = '', $qty = 1 ) {
		$nights = litibl_nights( $from, $to );
		if ( $nights < 1 ) {
			return new WP_Error( 'litibl_dates', __( 'Érvénytelen időszak.', 'liti-booking-lite' ) );
		}

		$adults   = max( 1, (int) $adults );
		$qty      = max( 1, (int) $qty );
		$persons  = $adults + count( $child_ages );
		$property = LITIBL_Property::get( (int) $unit['property_id'] );
		$currency = litibl_setting( 'currency', 'HUF' );

		$rates       = LITIBL_Rate::for_unit( $unit );
		$night_rows  = array();
		$accom       = 0.0;
		$rate_min    = 0;

		$cursor = strtotime( $from );
		$end    = strtotime( $to );
		while ( $cursor < $end ) {
			$day  = gmdate( 'Y-m-d', $cursor );
			$dow  = (int) gmdate( 'N', $cursor ); // 1=hétfő.
			$rate = self::rate_for_day( $rates, $day );

			$base = (float) $unit['base_price'];
			$name = '';
			if ( $rate ) {
				$base = (float) $rate['price'];
				$name = $rate['name'];
				if ( in_array( $dow, array( 5, 6 ), true ) && (float) $rate['weekend_price'] > 0 ) {
					$base = (float) $rate['weekend_price'];
				}
				$rate_min = max( $rate_min, (int) $rate['min_nights'] );
			}

			// Ár-mód: egységenkénti vagy személyenkénti.
			if ( 'person' === $unit['price_mode'] ) {
				$night = $base * $adults;
				foreach ( $child_ages as $age ) {
					$night += $base * ( 1 - self::child_discount( $property, (int) $age ) / 100 );
				}
			} else {
				$night    = $base;
				$included = (int) $unit['included_persons'];
				if ( $included > 0 && $persons > $included && (float) $unit['extra_person_fee'] > 0 ) {
					$night += ( $persons - $included ) * (float) $unit['extra_person_fee'];
				}
			}

			$night        = (float) apply_filters( 'litibl_night_price', $night, $unit, $day, $adults, $child_ages );
			$night_rows[] = array(
				'date'  => $day,
				'price' => round( $night, 2 ),
				'rate'  => $name,
			);
			$accom       += $night;
			$cursor      += DAY_IN_SECONDS;
		}

		$accom *= $qty;

		// Hosszú tartózkodás kedvezmény.
		$discount        = 0.0;
		$discount_label  = '';
		$ls_nights       = (int) LITIBL_Property::setting( $property, 'longstay_nights', litibl_setting( 'longstay_nights', 0 ) );
		$ls_percent      = (float) LITIBL_Property::setting( $property, 'longstay_percent', litibl_setting( 'longstay_percent', 0 ) );
		if ( $ls_nights > 0 && $ls_percent > 0 && $nights >= $ls_nights ) {
			$discount       = round( $accom * $ls_percent / 100, 2 );
			/* translators: 1: éjszakák, 2: százalék */
			$discount_label = sprintf( __( 'Hosszú tartózkodás kedvezmény (%1$d+ éj, −%2$s%%)', 'liti-booking-lite' ), $ls_nights, rtrim( rtrim( number_format( $ls_percent, 1, '.', '' ), '0' ), '.' ) );
		}

		// Kupon.
		$coupon_discount = 0.0;
		$coupon_error    = '';
		if ( '' !== $coupon_code ) {
			$coupon = LITIBL_Coupon::by_code( $coupon_code );
			if ( ! $coupon ) {
				$coupon_error = __( 'Ismeretlen kuponkód.', 'liti-booking-lite' );
			} else {
				$check = LITIBL_Coupon::validate( $coupon, (int) $unit['id'], $nights, $accom, $from );
				if ( true !== $check ) {
					$coupon_error = $check;
				} else {
					$coupon_discount = LITIBL_Coupon::discount( $coupon, $accom - $discount );
				}
			}
		}

		// Takarítási díj.
		$cleaning = (float) $unit['cleaning_fee'] * $qty;

		// Extra szolgáltatások.
		$extras       = 0.0;
		$extra_rows   = array();
		foreach ( $services as $service_id => $sqty ) {
			$sqty = (int) $sqty;
			if ( $sqty < 1 ) {
				continue;
			}
			$service = LITIBL_Service::get( (int) $service_id );
			if ( ! $service || ! (int) $service['active'] ) {
				continue;
			}
			$sqty  = min( $sqty, max( 1, (int) $service['max_qty'] ) );
			$total = LITIBL_Service::calc( $service, $sqty, $nights, $persons );
			$extras      += $total;
			$extra_rows[] = array(
				'service_id' => (int) $service['id'],
				'name'       => $service['name'],
				'qty'        => $sqty,
				'unit_price' => (float) $service['price'],
				'total'      => round( $total, 2 ),
			);
		}

		// Idegenforgalmi adó.
		$ifa = self::ifa( $property, $accom - $discount - $coupon_discount, $nights, $adults, $child_ages );

		$subtotal = $accom - $discount - $coupon_discount + $cleaning + $extras + $ifa['total'];
		$total    = max( 0, round( $subtotal, 2 ) );

		// Előleg.
		$deposit = 0.0;
		if ( 'percent' === $unit['deposit_type'] ) {
			$deposit = round( $total * (float) $unit['deposit_value'] / 100, 2 );
		} elseif ( 'fixed' === $unit['deposit_type'] ) {
			$deposit = min( $total, (float) $unit['deposit_value'] );
		} elseif ( 'first_night' === $unit['deposit_type'] && $night_rows ) {
			$deposit = round( $night_rows[0]['price'] * $qty, 2 );
		}

		return array(
			'nights'              => $nights,
			'adults'              => $adults,
			'children'            => count( $child_ages ),
			'child_ages'          => array_map( 'intval', $child_ages ),
			'qty'                 => $qty,
			'night_rows'          => $night_rows,
			'accommodation_total' => round( $accom, 2 ),
			'discount_total'      => round( $discount + $coupon_discount, 2 ),
			'discount_label'      => $discount_label,
			'coupon_code'         => $coupon_error ? '' : strtoupper( trim( $coupon_code ) ),
			'coupon_discount'     => round( $coupon_discount, 2 ),
			'coupon_error'        => $coupon_error,
			'cleaning_fee'        => round( $cleaning, 2 ),
			'extras_total'        => round( $extras, 2 ),
			'extra_rows'          => $extra_rows,
			'ifa_total'           => $ifa['total'],
			'ifa_label'           => $ifa['label'],
			'total'               => $total,
			'deposit_due'         => $deposit,
			'per_night_avg'       => $nights ? round( $total / $nights, 2 ) : 0,
			'rate_min_nights'     => $rate_min,
			'currency'            => $currency,
		);
	}

	/**
	 * Egy napra érvényes árszabás (legmagasabb prioritású találat).
	 *
	 * @param array  $rates Árszabások (prioritás szerint rendezve).
	 * @param string $day   Nap.
	 * @return array|null
	 */
	protected static function rate_for_day( array $rates, $day ) {
		foreach ( $rates as $rate ) {
			if ( $rate['date_from'] && $rate['date_to'] && $day >= $rate['date_from'] && $day <= $rate['date_to'] ) {
				return $rate;
			}
		}
		return null;
	}

	/**
	 * Gyerekkedvezmény százaléka életkor alapján.
	 *
	 * @param array|null $property Szálláshely.
	 * @param int        $age      Életkor.
	 * @return float 0–100.
	 */
	public static function child_discount( $property, $age ) {
		$bands = $property ? LITIBL_Property::setting( $property, 'child_bands', litibl_setting( 'child_bands', array() ) ) : litibl_setting( 'child_bands', array() );
		foreach ( (array) $bands as $band ) {
			if ( $age <= (int) ( $band['to_age'] ?? 0 ) ) {
				return (float) ( $band['percent'] ?? 0 );
			}
		}
		return 0.0;
	}

	/**
	 * Idegenforgalmi adó számítása.
	 *
	 * @param array|null $property   Szálláshely.
	 * @param float      $accom      Szállásdíj (kedvezmények után).
	 * @param int        $nights     Éjszakák.
	 * @param int        $adults     Felnőttek.
	 * @param array      $child_ages Gyerekek életkorai.
	 * @return array {total, label}
	 */
	public static function ifa( $property, $accom, $nights, $adults, array $child_ages ) {
		$mode = $property ? LITIBL_Property::setting( $property, 'ifa_mode', litibl_setting( 'ifa_mode', 'none' ) ) : litibl_setting( 'ifa_mode', 'none' );
		if ( 'none' === $mode ) {
			return array( 'total' => 0.0, 'label' => '' );
		}

		$amount     = (float) ( $property ? LITIBL_Property::setting( $property, 'ifa_amount', litibl_setting( 'ifa_amount', 0 ) ) : litibl_setting( 'ifa_amount', 0 ) );
		$exempt_age = (int) ( $property ? LITIBL_Property::setting( $property, 'ifa_exempt_age', litibl_setting( 'ifa_exempt_age', 18 ) ) : litibl_setting( 'ifa_exempt_age', 18 ) );

		// IFA-köteles személyek: felnőttek + a korhatárt elérő gyerekek.
		$taxable = $adults;
		foreach ( $child_ages as $age ) {
			if ( (int) $age >= $exempt_age ) {
				$taxable++;
			}
		}

		if ( 'percent' === $mode ) {
			$total = round( $accom * $amount / 100, 2 );
			/* translators: %s: százalék */
			$label = sprintf( __( 'Idegenforgalmi adó (%s%%)', 'liti-booking-lite' ), rtrim( rtrim( number_format( $amount, 1, '.', '' ), '0' ), '.' ) );
		} else {
			$total = round( $amount * $taxable * $nights, 2 );
			/* translators: 1: összeg, 2: fő, 3: éj */
			$label = sprintf( __( 'Idegenforgalmi adó (%1$s / fő / éj × %2$d fő × %3$d éj)', 'liti-booking-lite' ), litibl_price( $amount ), $taxable, $nights );
		}

		return array(
			'total' => (float) apply_filters( 'litibl_ifa_total', $total, $property, $accom, $nights, $taxable ),
			'label' => $label,
		);
	}

	/**
	 * Árbontás sorai megjelenítéshez.
	 *
	 * @param array $quote Kalkuláció.
	 * @return array [ [label, amount] ]
	 */
	public static function breakdown_rows( array $quote ) {
		$rows   = array();
		$rows[] = array(
			/* translators: %d: éjszakák száma */
			sprintf( __( 'Szállásdíj (%1$d éj)', 'liti-booking-lite' ), (int) $quote['nights'] ),
			$quote['accommodation_total'],
		);
		if ( $quote['discount_total'] > 0 ) {
			$label = $quote['discount_label'] ? $quote['discount_label'] : __( 'Kedvezmény', 'liti-booking-lite' );
			if ( $quote['coupon_discount'] > 0 ) {
				$label .= $quote['discount_label'] ? ' + ' : '';
				/* translators: %s: kuponkód */
				$label .= sprintf( __( 'Kupon (%s)', 'liti-booking-lite' ), $quote['coupon_code'] );
			}
			$rows[] = array( $label, -$quote['discount_total'] );
		}
		if ( $quote['cleaning_fee'] > 0 ) {
			$rows[] = array( __( 'Takarítási díj', 'liti-booking-lite' ), $quote['cleaning_fee'] );
		}
		foreach ( $quote['extra_rows'] as $extra ) {
			$rows[] = array( $extra['name'] . ( $extra['qty'] > 1 ? ' × ' . $extra['qty'] : '' ), $extra['total'] );
		}
		if ( $quote['ifa_total'] > 0 ) {
			$rows[] = array( $quote['ifa_label'], $quote['ifa_total'] );
		}
		return $rows;
	}
}
