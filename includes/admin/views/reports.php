<?php
/**
 * Kimutatások.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// phpcs:disable WordPress.Security.NonceVerification
$year = isset( $_GET['year'] ) ? (int) $_GET['year'] : (int) current_time( 'Y' );
$ym   = isset( $_GET['ym'] ) ? sanitize_text_field( wp_unslash( $_GET['ym'] ) ) : current_time( 'Y-m' );
// phpcs:enable WordPress.Security.NonceVerification
if ( ! preg_match( '/^\d{4}-\d{2}$/', $ym ) ) {
	$ym = current_time( 'Y-m' );
}
?>
<div class="wrap litibl-wrap">
	<h1><?php esc_html_e( 'Kimutatások', 'liti-booking-lite' ); ?></h1>


		<div class="litibl-panel">
			<h2><?php esc_html_e( 'Havi összesítő', 'liti-booking-lite' ); ?> — <?php echo (int) $year; ?>
				<span style="float:right">
					<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-reports&year=' . ( $year - 1 ) ) ); ?>">← <?php echo (int) ( $year - 1 ); ?></a>
					<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-reports&year=' . ( $year + 1 ) ) ); ?>"><?php echo (int) ( $year + 1 ); ?> →</a>
				</span>
			</h2>
			<?php $monthly = LITIBL_Reports::monthly( $year ); ?>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Hónap', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Foglalások', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Éjszakák', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Bevétel', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Ebből extra', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'IFA', 'liti-booking-lite' ); ?></th></tr></thead>
				<tbody>
				<?php
				$sum = array( 'bookings' => 0, 'nights' => 0, 'revenue' => 0, 'extras' => 0, 'ifa' => 0 );
				for ( $m = 1; $m <= 12; $m++ ) :
					$key = sprintf( '%d-%02d', $year, $m );
					$row = $monthly[ $key ] ?? null;
					if ( $row ) {
						$sum['bookings'] += (int) $row['bookings'];
						$sum['nights']   += (int) $row['nights'];
						$sum['revenue']  += (float) $row['revenue'];
						$sum['extras']   += (float) $row['extras'];
						$sum['ifa']      += (float) $row['ifa'];
					}
					?>
					<tr>
						<td><?php echo esc_html( date_i18n( 'F', mktime( 0, 0, 0, $m, 1, $year ) ) ); ?></td>
						<td><?php echo $row ? (int) $row['bookings'] : '—'; ?></td>
						<td><?php echo $row ? (int) $row['nights'] : '—'; ?></td>
						<td><?php echo $row ? esc_html( litibl_price( $row['revenue'] ) ) : '—'; ?></td>
						<td><?php echo $row ? esc_html( litibl_price( $row['extras'] ) ) : '—'; ?></td>
						<td><?php echo $row ? esc_html( litibl_price( $row['ifa'] ) ) : '—'; ?></td>
					</tr>
				<?php endfor; ?>
				<tr class="litibl-total-row">
					<td><strong><?php esc_html_e( 'Összesen', 'liti-booking-lite' ); ?></strong></td>
					<td><strong><?php echo (int) $sum['bookings']; ?></strong></td>
					<td><strong><?php echo (int) $sum['nights']; ?></strong></td>
					<td><strong><?php echo esc_html( litibl_price( $sum['revenue'] ) ); ?></strong></td>
					<td><strong><?php echo esc_html( litibl_price( $sum['extras'] ) ); ?></strong></td>
					<td><strong><?php echo esc_html( litibl_price( $sum['ifa'] ) ); ?></strong></td>
				</tr>
				</tbody>
			</table>
		</div>

		<div class="litibl-panel">
			<h2><?php esc_html_e( 'IFA-kimutatás', 'liti-booking-lite' ); ?></h2>
			<form method="get" class="litibl-filterbar">
				<input type="hidden" name="page" value="litibl-reports">
				<input type="month" name="ym" value="<?php echo esc_attr( $ym ); ?>">
				<button class="button"><?php esc_html_e( 'Megjelenítés', 'liti-booking-lite' ); ?></button>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=litibl_ifa_csv&ym=' . $ym ), 'litibl_ifa_csv' ) ); ?>"><?php esc_html_e( 'CSV letöltése', 'liti-booking-lite' ); ?></a>
			</form>
			<?php $ifa = LITIBL_Reports::ifa_report( $ym ); ?>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Foglalás', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Vendég', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Hónapra eső időszak', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Felnőttek', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Éjszakák', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'IFA', 'liti-booking-lite' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $ifa['rows'] as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row['code'] ); ?></td>
						<td><?php echo esc_html( $row['guest'] ?: '—' ); ?></td>
						<td><?php echo esc_html( litibl_hu_date( $row['from'] ) . ' → ' . litibl_hu_date( $row['to'] ) ); ?></td>
						<td><?php echo (int) $row['adults']; ?></td>
						<td><?php echo (int) $row['nights']; ?></td>
						<td><?php echo esc_html( litibl_price( $row['ifa'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $ifa['rows'] ) : ?><tr><td colspan="6"><?php esc_html_e( 'Nincs adat erre a hónapra.', 'liti-booking-lite' ); ?></td></tr><?php endif; ?>
				<tr class="litibl-total-row"><td colspan="4"><strong><?php esc_html_e( 'Összesen', 'liti-booking-lite' ); ?></strong></td><td><strong><?php echo (int) $ifa['total_nights']; ?></strong> <?php esc_html_e( 'vendégéj', 'liti-booking-lite' ); ?></td><td><strong><?php echo esc_html( litibl_price( $ifa['total_ifa'] ) ); ?></strong></td></tr>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'A kimutatás a hónapra eső éjszakák arányában osztja fel az áthúzódó foglalások IFA-ját. Az önkormányzati bevalláshoz mindig ellenőrizd a helyi rendelet szerinti mentességeket.', 'liti-booking-lite' ); ?></p>
		</div>

</div>
