<?php
/**
 * Vendégportál: jelszó nélküli, tokenes foglalás-oldal.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * LITIBL_Portal
 */
class LITIBL_Portal {

	/**
	 * Hookok.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'rewrite' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 0 );
	}

	/**
	 * Rewrite: /foglalasom/{token}
	 *
	 * @return void
	 */
	public static function rewrite() {
		add_rewrite_rule( '^foglalasom/([a-zA-Z0-9]+)/?$', 'index.php?litibl_portal=$matches[1]', 'top' );
	}

	/**
	 * Query var.
	 *
	 * @param array $vars Vars.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars[] = 'litibl_portal';
		return $vars;
	}

	/**
	 * Portál URL.
	 *
	 * @param array $booking Foglalás.
	 * @return string
	 */
	public static function url( array $booking ) {
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( 'foglalasom/' . $booking['portal_token'] );
		}
		return add_query_arg( 'litibl_portal', $booking['portal_token'], home_url( '/' ) );
	}

	/**
	 * Oldal kiszolgálása.
	 *
	 * @return void
	 */
	public static function serve() {
		$token = get_query_var( 'litibl_portal' );
		if ( ! $token && isset( $_GET['litibl_portal'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$token = sanitize_text_field( wp_unslash( $_GET['litibl_portal'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( ! $token ) {
			return;
		}

		$booking = LITIBL_Booking::by_token( $token );
		nocache_headers();

		if ( ! $booking ) {
			status_header( 404 );
			self::render_shell( __( 'A foglalás nem található', 'liti-booking-lite' ), '<p>' . esc_html__( 'A link érvénytelen vagy lejárt. Kérdés esetén kérjük, vegye fel velünk a kapcsolatot.', 'liti-booking-lite' ) . '</p>' );
		}

		// Lemondási kérés kezelése.
		if ( isset( $_POST['litibl_cancel'] ) && check_admin_referer( 'litibl_portal_' . $booking['id'] ) ) {
			if ( ! in_array( $booking['status'], array( 'cancelled', 'checked_out', 'refunded' ), true ) ) {
				LITIBL_Booking::set_status( (int) $booking['id'], 'cancelled', true );
				$booking = LITIBL_Booking::get( (int) $booking['id'] );
			}
		}

		self::render_shell(
			/* translators: %s: foglalási kód */
			sprintf( __( 'Foglalása: %s', 'liti-booking-lite' ), $booking['code'] ),
			self::body( $booking )
		);
	}

	/**
	 * A portál tartalma.
	 *
	 * @param array $booking Foglalás.
	 * @return string
	 */
	protected static function body( array $booking ) {
		$property = LITIBL_Property::get( (int) $booking['property_id'] );
		$unit     = LITIBL_Unit::get( (int) $booking['unit_id'] );
		$paid     = LITIBL_Booking::paid_total( (int) $booking['id'] );
		$due      = max( 0, (float) $booking['total'] - $paid );
		$quote    = $booking['breakdown'];

		ob_start();
		?>
		<div class="lp-status"><?php echo litibl_status_badge( $booking['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>

		<div class="lp-grid">
			<div class="lp-card">
				<h2><?php esc_html_e( 'A foglalás adatai', 'liti-booking-lite' ); ?></h2>
				<table>
					<tr><td><?php esc_html_e( 'Szállás', 'liti-booking-lite' ); ?></td><td><strong><?php echo esc_html( $property ? $property['name'] : '' ); ?></strong><?php echo $unit ? ' — ' . esc_html( $unit['name'] ) : ''; ?></td></tr>
					<tr><td><?php esc_html_e( 'Érkezés', 'liti-booking-lite' ); ?></td><td><?php echo esc_html( litibl_hu_date( $booking['date_from'], true ) ); ?><?php echo $property ? ' (' . esc_html( $property['checkin_time'] ) . ' után)' : ''; ?></td></tr>
					<tr><td><?php esc_html_e( 'Távozás', 'liti-booking-lite' ); ?></td><td><?php echo esc_html( litibl_hu_date( $booking['date_to'], true ) ); ?><?php echo $property ? ' (' . esc_html( $property['checkout_time'] ) . ' előtt)' : ''; ?></td></tr>
					<tr><td><?php esc_html_e( 'Éjszakák', 'liti-booking-lite' ); ?></td><td><?php echo (int) $booking['nights']; ?></td></tr>
					<tr><td><?php esc_html_e( 'Létszám', 'liti-booking-lite' ); ?></td><td><?php echo (int) $booking['adults']; ?> <?php esc_html_e( 'felnőtt', 'liti-booking-lite' ); ?><?php echo (int) $booking['children'] ? ' + ' . (int) $booking['children'] . ' ' . esc_html__( 'gyermek', 'liti-booking-lite' ) : ''; ?></td></tr>
					<?php if ( $property && ( $property['address'] || $property['city'] ) ) : ?>
					<tr><td><?php esc_html_e( 'Cím', 'liti-booking-lite' ); ?></td><td><?php echo esc_html( trim( $property['zip'] . ' ' . $property['city'] . ', ' . $property['address'], ' ,' ) ); ?>
						<?php if ( $property['lat'] && $property['lng'] ) : ?>
							· <a href="<?php echo esc_url( 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $property['lat'] . ',' . $property['lng'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Útvonaltervezés', 'liti-booking-lite' ); ?></a>
						<?php endif; ?>
					</td></tr>
					<?php endif; ?>
					<?php if ( $property && $property['phone'] ) : ?>
					<tr><td><?php esc_html_e( 'Telefon', 'liti-booking-lite' ); ?></td><td><a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $property['phone'] ) ); ?>"><?php echo esc_html( $property['phone'] ); ?></a></td></tr>
					<?php endif; ?>
				</table>
			</div>

			<div class="lp-card">
				<h2><?php esc_html_e( 'Fizetés', 'liti-booking-lite' ); ?></h2>
				<table>
					<?php if ( is_array( $quote ) && ! empty( $quote['nights'] ) ) : ?>
						<?php foreach ( LITIBL_Pricing::breakdown_rows( $quote ) as $row ) : ?>
							<tr><td><?php echo esc_html( $row[0] ); ?></td><td class="lp-num"><?php echo esc_html( litibl_price( $row[1], $booking['currency'] ) ); ?></td></tr>
						<?php endforeach; ?>
					<?php endif; ?>
					<tr class="lp-total"><td><?php esc_html_e( 'Teljes ár', 'liti-booking-lite' ); ?></td><td class="lp-num"><?php echo esc_html( litibl_price( $booking['total'], $booking['currency'] ) ); ?></td></tr>
					<tr><td><?php esc_html_e( 'Eddig fizetve', 'liti-booking-lite' ); ?></td><td class="lp-num"><?php echo esc_html( litibl_price( $paid, $booking['currency'] ) ); ?></td></tr>
					<tr class="lp-due"><td><?php esc_html_e( 'Hátralék', 'liti-booking-lite' ); ?></td><td class="lp-num"><strong><?php echo esc_html( litibl_price( $due, $booking['currency'] ) ); ?></strong></td></tr>
				</table>

				<?php if ( $due > 0 && litibl_setting( 'bank_account', '' ) && litibl_booking_wants_transfer( $booking ) ) : ?>
					<div class="lp-bank">
						<h3><?php esc_html_e( 'Átutalási adatok', 'liti-booking-lite' ); ?></h3>
						<p>
							<?php echo esc_html( litibl_setting( 'bank_owner', '' ) ); ?><?php echo litibl_setting( 'bank_name', '' ) ? ' (' . esc_html( litibl_setting( 'bank_name', '' ) ) . ')' : ''; ?><br>
							<strong><?php echo esc_html( litibl_setting( 'bank_account', '' ) ); ?></strong><br>
							<?php esc_html_e( 'Közlemény:', 'liti-booking-lite' ); ?> <strong><?php echo esc_html( $booking['code'] ); ?></strong>
						</p>
					</div>
				<?php endif; ?>
				<?php do_action( 'litibl_portal_payment_box', $booking, $due ); ?>
			</div>
		</div>

		<?php if ( $property && LITIBL_Property::setting( $property, 'house_rules', '' ) ) : ?>
			<div class="lp-card">
				<h2><?php esc_html_e( 'Házirend', 'liti-booking-lite' ); ?></h2>
				<p><?php echo nl2br( esc_html( LITIBL_Property::setting( $property, 'house_rules', '' ) ) ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( ! in_array( $booking['status'], array( 'cancelled', 'checked_in', 'checked_out', 'refunded' ), true ) ) : ?>
			<form method="post" class="lp-cancel" data-litibl-confirm="<?php echo esc_attr__( 'Biztosan lemondja a foglalást? Ez nem vonható vissza.', 'liti-booking-lite' ); ?>">
				<?php wp_nonce_field( 'litibl_portal_' . $booking['id'] ); ?>
				<button type="submit" name="litibl_cancel" value="1"><?php esc_html_e( 'Foglalás lemondása', 'liti-booking-lite' ); ?></button>
				<span><?php esc_html_e( 'A lemondási feltételekről a visszaigazoló e-mailben és a szállásadónál tájékozódhat.', 'liti-booking-lite' ); ?></span>
			</form>
		<?php endif; ?>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Önálló HTML-keret (a téma nélkül, gyors és mindig jól néz ki).
	 *
	 * @param string $title Cím.
	 * @param string $body  Tartalom.
	 * @return void
	 */
	protected static function render_shell( $title, $body ) {
		$color = sanitize_hex_color( (string) litibl_setting( 'primary_color', '#0a7c5c' ) );
		if ( ! $color ) {
			$color = '#0a7c5c';
		}

		// A portál önálló oldal (a téma nélkül), de a stílus és a szkript a WordPress saját sorából érkezik.
		wp_register_style( 'litibl-portal', LITIBL_URL . 'assets/portal.css', array(), LITIBL_VERSION );
		wp_add_inline_style( 'litibl-portal', ':root{--c:' . $color . '}' );
		wp_enqueue_style( 'litibl-portal' );
		wp_register_script( 'litibl-portal', LITIBL_URL . 'assets/portal.js', array(), LITIBL_VERSION, true );
		wp_enqueue_script( 'litibl-portal' );

		header( 'Content-Type: text/html; charset=utf-8' );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo esc_html( $title ); ?></title>
		<?php wp_print_styles( array( 'litibl-portal' ) ); ?>
</head>
<body>
<div class="lp-wrap">
	<div class="lp-head"><span class="dot"></span><h1><?php echo esc_html( $title ); ?></h1></div>
	<?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
		<?php wp_print_scripts( array( 'litibl-portal' ) ); ?>
</body>
</html>
		<?php
		exit;
	}
}
