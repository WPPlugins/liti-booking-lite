<?php
/**
 * Foglalás adatlap.
 *
 * @package Liti_Booking_Lite
 * @var array|null $booking
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( ! $booking ) {
	echo '<div class="wrap"><h1>' . esc_html__( 'Foglalás', 'liti-booking-lite' ) . '</h1><p>' . esc_html__( 'A foglalás nem található.', 'liti-booking-lite' ) . '</p></div>';
	return;
}

$unit     = LITIBL_Unit::get( (int) $booking['unit_id'] );
$property = LITIBL_Property::get( (int) $booking['property_id'] );
$payments = LITIBL_Booking::payments( (int) $booking['id'] );
$services = LITIBL_Booking::services( (int) $booking['id'] );
$paid     = LITIBL_Booking::paid_total( (int) $booking['id'] );
$due      = max( 0, (float) $booking['total'] - $paid );
$emails   = array();
global $wpdb;
$elog = litibl_table( 'email_log' );
// phpcs:disable WordPress.DB.DirectDatabaseQuery
$emails = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE booking_id = %d ORDER BY id DESC LIMIT 20", $elog, (int) $booking['id'] ), ARRAY_A );
// phpcs:enable WordPress.DB.DirectDatabaseQuery
$log   = LITIBL_Logger::get( (int) $booking['id'], 30 );
$units = LITIBL_Unit::all();
$quote = $booking['breakdown'];
?>
<div class="wrap litibl-wrap">
	<h1 class="wp-heading-inline"><?php echo esc_html( $booking['code'] ); ?> <?php echo litibl_status_badge( $booking['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-bookings' ) ); ?>" class="page-title-action">← <?php esc_html_e( 'Foglalások', 'liti-booking-lite' ); ?></a>
	<a href="<?php echo esc_url( LITIBL_Portal::url( $booking ) ); ?>" class="page-title-action" target="_blank" rel="noopener"><?php esc_html_e( 'Vendégportál megnyitása', 'liti-booking-lite' ); ?></a>

	<div class="litibl-detail-grid">
		<div>
			<div class="litibl-panel">
				<h2><?php esc_html_e( 'Foglalás kezelése', 'liti-booking-lite' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="litibl_save_booking">
					<input type="hidden" name="id" value="<?php echo (int) $booking['id']; ?>">
					<?php wp_nonce_field( 'litibl_save_booking' ); ?>

					<div class="litibl-row2">
						<div class="litibl-f">
							<label><?php esc_html_e( 'Állapot', 'liti-booking-lite' ); ?></label>
							<select name="status">
								<?php foreach ( litibl_statuses() as $key => $def ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $booking['status'], $key ); ?>><?php echo esc_html( $def['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="litibl-f">
							<label><?php esc_html_e( 'Szállásegység', 'liti-booking-lite' ); ?></label>
							<select name="unit_id">
								<?php foreach ( $units as $u ) : ?>
									<option value="<?php echo (int) $u['id']; ?>" <?php selected( (int) $booking['unit_id'], (int) $u['id'] ); ?>><?php echo esc_html( $u['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
					<div class="litibl-row2">
						<div class="litibl-f"><label><?php esc_html_e( 'Érkezés', 'liti-booking-lite' ); ?></label><input type="date" name="date_from" value="<?php echo esc_attr( $booking['date_from'] ); ?>"></div>
						<div class="litibl-f"><label><?php esc_html_e( 'Távozás', 'liti-booking-lite' ); ?></label><input type="date" name="date_to" value="<?php echo esc_attr( $booking['date_to'] ); ?>"></div>
					</div>
					<div class="litibl-row2">
						<div class="litibl-f"><label><?php esc_html_e( 'Várható érkezési idő', 'liti-booking-lite' ); ?></label><input type="text" name="arrival_time" value="<?php echo esc_attr( $booking['arrival_time'] ); ?>"></div>
						<div class="litibl-f"><label><input type="checkbox" name="notify" value="1" checked> <?php esc_html_e( 'Vendég értesítése a státuszváltásról', 'liti-booking-lite' ); ?></label></div>
					</div>
					<div class="litibl-f"><label><?php esc_html_e( 'Belső megjegyzés (a vendég nem látja)', 'liti-booking-lite' ); ?></label><textarea name="admin_note" rows="3"><?php echo esc_textarea( $booking['admin_note'] ); ?></textarea></div>
					<button class="button button-primary"><?php esc_html_e( 'Mentés', 'liti-booking-lite' ); ?></button>
				</form>
			</div>

			<div class="litibl-panel">
				<h2><?php esc_html_e( 'Vendég', 'liti-booking-lite' ); ?></h2>
				<p>
					<strong><?php echo esc_html( $booking['guest_name'] ?: '—' ); ?></strong><br>
					<?php if ( $booking['guest_email'] ) : ?><a href="mailto:<?php echo esc_attr( $booking['guest_email'] ); ?>"><?php echo esc_html( $booking['guest_email'] ); ?></a><br><?php endif; ?>
					<?php if ( $booking['guest_phone'] ) : ?><a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $booking['guest_phone'] ) ); ?>"><?php echo esc_html( $booking['guest_phone'] ); ?></a><?php endif; ?>
				</p>
				<p><?php echo (int) $booking['adults']; ?> <?php esc_html_e( 'felnőtt', 'liti-booking-lite' ); ?><?php echo (int) $booking['children'] ? ', ' . (int) $booking['children'] . ' ' . esc_html__( 'gyermek', 'liti-booking-lite' ) . ' (' . esc_html( $booking['child_ages'] ) . ' ' . esc_html__( 'évesek', 'liti-booking-lite' ) . ')' : ''; ?></p>
				<?php if ( $booking['guest_note'] ) : ?>
					<p class="litibl-guestnote">💬 <?php echo esc_html( $booking['guest_note'] ); ?></p>
				<?php endif; ?>
				<?php
				$litibl_billing = (array) ( $booking['billing'] ?? array() );
				$litibl_methods = litibl_payment_methods();
				?>
				<?php if ( ! empty( $booking['payment_method'] ) ) : ?>
					<p><strong><?php esc_html_e( 'Választott fizetési mód:', 'liti-booking-lite' ); ?></strong> <?php echo esc_html( $litibl_methods[ $booking['payment_method'] ] ?? $booking['payment_method'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $litibl_billing['zip'] ) || ! empty( $litibl_billing['company'] ) ) : ?>
					<p><strong><?php esc_html_e( 'Számlázási adatok:', 'liti-booking-lite' ); ?></strong><br>
						<?php echo esc_html( $litibl_billing['company'] ? $litibl_billing['company'] : ( $litibl_billing['name'] ?? '' ) ); ?><br>
						<?php if ( ! empty( $litibl_billing['tax'] ) ) : ?><?php esc_html_e( 'Adószám:', 'liti-booking-lite' ); ?> <?php echo esc_html( $litibl_billing['tax'] ); ?><br><?php endif; ?>
						<?php echo esc_html( trim( ( $litibl_billing['zip'] ?? '' ) . ' ' . ( $litibl_billing['city'] ?? '' ) . ', ' . ( $litibl_billing['address'] ?? '' ), ' ,' ) ); ?>
					</p>
				<?php endif; ?>
				<?php if ( ! empty( $litibl_billing['consent']['privacy'] ) ) : ?>
					<p class="litibl-muted">
						<?php
						printf(
							/* translators: %s: időpont */
							esc_html__( 'Adatkezelési tájékoztató elfogadva: %s', 'liti-booking-lite' ),
							esc_html( $litibl_billing['consent']['privacy'] )
						);
						?>
						<?php if ( ! empty( $litibl_billing['consent']['terms'] ) ) : ?>
							<br>
							<?php
							printf(
								/* translators: %s: időpont */
								esc_html__( 'Foglalási feltételek elfogadva: %s', 'liti-booking-lite' ),
								esc_html( $litibl_billing['consent']['terms'] )
							);
							?>
						<?php endif; ?>
					</p>
				<?php endif; ?>
				<?php if ( $booking['guest_id'] ) : ?>
					<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-guests&guest=' . (int) $booking['guest_id'] ) ); ?>"><?php esc_html_e( 'Vendég adatlapja →', 'liti-booking-lite' ); ?></a></p>
				<?php endif; ?>
			</div>

			<div class="litibl-panel">
				<h2><?php esc_html_e( 'E-mail napló', 'liti-booking-lite' ); ?></h2>
				<?php if ( ! $emails ) : ?>
					<p class="litibl-muted"><?php esc_html_e( 'Ehhez a foglaláshoz még nem ment e-mail.', 'liti-booking-lite' ); ?></p>
				<?php else : ?>
					<table class="widefat striped">
						<tbody>
						<?php foreach ( $emails as $mail ) : ?>
							<tr>
								<td><?php echo esc_html( $mail['created_at'] ); ?></td>
								<td><?php echo esc_html( $mail['subject'] ); ?></td>
								<td><?php echo 'sent' === $mail['status'] ? '✅' : '⛔ ' . esc_html( $mail['error'] ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>

		<div>
			<div class="litibl-panel">
				<h2><?php esc_html_e( 'Árbontás', 'liti-booking-lite' ); ?></h2>
				<table class="widefat striped">
					<tbody>
					<?php if ( is_array( $quote ) && ! empty( $quote['nights'] ) ) : ?>
						<?php foreach ( LITIBL_Pricing::breakdown_rows( $quote ) as $row ) : ?>
							<tr><td><?php echo esc_html( $row[0] ); ?></td><td class="litibl-num"><?php echo esc_html( litibl_price( $row[1], $booking['currency'] ) ); ?></td></tr>
						<?php endforeach; ?>
					<?php endif; ?>
					<tr class="litibl-total-row"><td><strong><?php esc_html_e( 'Teljes ár', 'liti-booking-lite' ); ?></strong></td><td class="litibl-num"><strong><?php echo esc_html( litibl_price( $booking['total'], $booking['currency'] ) ); ?></strong></td></tr>
					<?php if ( (float) $booking['deposit_due'] > 0 ) : ?>
						<tr><td><?php esc_html_e( 'Előleg', 'liti-booking-lite' ); ?></td><td class="litibl-num"><?php echo esc_html( litibl_price( $booking['deposit_due'], $booking['currency'] ) ); ?></td></tr>
					<?php endif; ?>
					<tr><td><?php esc_html_e( 'Fizetve', 'liti-booking-lite' ); ?></td><td class="litibl-num"><?php echo esc_html( litibl_price( $paid, $booking['currency'] ) ); ?></td></tr>
					<tr class="litibl-due-row"><td><?php esc_html_e( 'Hátralék', 'liti-booking-lite' ); ?></td><td class="litibl-num"><strong><?php echo esc_html( litibl_price( $due, $booking['currency'] ) ); ?></strong></td></tr>
					</tbody>
				</table>
			</div>

			<div class="litibl-panel">
				<h2><?php esc_html_e( 'Fizetések', 'liti-booking-lite' ); ?></h2>
				<?php if ( $payments ) : ?>
					<table class="widefat striped">
						<tbody>
						<?php $methods = litibl_payment_methods(); ?>
						<?php foreach ( $payments as $payment ) : ?>
							<tr>
								<td><?php echo esc_html( $payment['paid_at'] ); ?></td>
								<td><?php echo esc_html( $methods[ $payment['method'] ] ?? $payment['method'] ); ?><?php echo $payment['note'] ? ' — ' . esc_html( $payment['note'] ) : ''; ?></td>
								<td class="litibl-num"><?php echo esc_html( litibl_price( $payment['amount'], $booking['currency'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="litibl-payment-form">
					<input type="hidden" name="action" value="litibl_add_payment">
					<input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
					<?php wp_nonce_field( 'litibl_add_payment' ); ?>
					<input type="text" name="amount" placeholder="<?php echo esc_attr( $due > 0 ? number_format( $due, 0, ',', ' ' ) : __( 'Összeg', 'liti-booking-lite' ) ); ?>" required>
					<select name="method">
						<?php foreach ( litibl_payment_methods() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<input type="text" name="note" placeholder="<?php esc_attr_e( 'Megjegyzés', 'liti-booking-lite' ); ?>">
					<button class="button"><?php esc_html_e( '+ Fizetés rögzítése', 'liti-booking-lite' ); ?></button>
				</form>
				<p class="description"><?php esc_html_e( 'A rendszer a befizetések alapján automatikusan lépteti az állapotot (előleg fizetve → teljesen fizetve), és értesíti a vendéget.', 'liti-booking-lite' ); ?></p>
			</div>

			<?php if ( $services ) : ?>
				<div class="litibl-panel">
					<h2><?php esc_html_e( 'Extra szolgáltatások', 'liti-booking-lite' ); ?></h2>
					<table class="widefat striped"><tbody>
					<?php foreach ( $services as $service ) : ?>
						<tr><td><?php echo esc_html( $service['name'] ); ?><?php echo (int) $service['qty'] > 1 ? ' × ' . (int) $service['qty'] : ''; ?></td><td class="litibl-num"><?php echo esc_html( litibl_price( $service['total'], $booking['currency'] ) ); ?></td></tr>
					<?php endforeach; ?>
					</tbody></table>
				</div>
			<?php endif; ?>

			<div class="litibl-panel">
				<h2><?php esc_html_e( 'Előzmények', 'liti-booking-lite' ); ?></h2>
				<ul class="litibl-log">
					<?php foreach ( $log as $entry ) : ?>
						<li><span><?php echo esc_html( $entry['created_at'] ); ?></span> <?php echo esc_html( $entry['action'] ); ?><?php echo $entry['detail'] ? ' — ' . esc_html( $entry['detail'] ) : ''; ?></li>
					<?php endforeach; ?>
					<?php if ( ! $log ) : ?><li class="litibl-muted"><?php esc_html_e( 'Nincs bejegyzés.', 'liti-booking-lite' ); ?></li><?php endif; ?>
				</ul>
			</div>
		</div>
	</div>
</div>
