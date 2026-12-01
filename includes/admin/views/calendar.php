<?php
/**
 * Foglalási naptár.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$properties = LITIBL_Property::all();
$units      = LITIBL_Unit::all();
?>
<div class="wrap litibl-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Foglalási naptár', 'liti-booking-lite' ); ?></h1>

	<div class="litibl-cal-toolbar">
		<button type="button" class="button" id="litiblPrev">←</button>
		<strong id="litiblMonthLabel"></strong>
		<button type="button" class="button" id="litiblNext">→</button>
		<button type="button" class="button" id="litiblToday"><?php esc_html_e( 'Ma', 'liti-booking-lite' ); ?></button>
		<?php if ( count( $properties ) > 1 ) : ?>
			<select id="litiblPropertyFilter">
				<option value="0"><?php esc_html_e( 'Minden szálláshely', 'liti-booking-lite' ); ?></option>
				<?php foreach ( $properties as $p ) : ?>
					<option value="<?php echo (int) $p['id']; ?>"><?php echo esc_html( $p['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php endif; ?>
		<span class="litibl-cal-legend">
			<?php foreach ( array( 'confirmed', 'pending', 'paid', 'external', 'cancelled' ) as $status ) : ?>
				<?php $def = litibl_statuses()[ $status ]; ?>
				<span class="litibl-legend-item"><i style="background:<?php echo esc_attr( $def['color'] ); ?>"></i><?php echo esc_html( $def['label'] ); ?></span>
			<?php endforeach; ?>
		</span>
	</div>

	<div id="litiblCalendar" class="litibl-calendar" data-month="<?php echo esc_attr( current_time( 'Y-m' ) ); ?>">
		<p class="litibl-muted"><?php esc_html_e( 'Betöltés…', 'liti-booking-lite' ); ?></p>
	</div>

	<p class="description"><?php esc_html_e( 'Tipp: kattints egy üres napra a gyorsfoglaláshoz, vagy egy foglalásra a részletekhez.', 'liti-booking-lite' ); ?></p>

	<!-- Gyorsfoglalás modal -->
	<div class="litibl-modal" id="litiblQuickModal" hidden>
		<div class="litibl-modal__box">
			<button type="button" class="litibl-modal__close">×</button>
			<h2><?php esc_html_e( 'Gyorsfoglalás', 'liti-booking-lite' ); ?></h2>
			<form id="litiblQuickForm">
				<input type="hidden" name="unit_id" id="qbUnit">
				<div class="litibl-row2">
					<div class="litibl-f"><label><?php esc_html_e( 'Érkezés', 'liti-booking-lite' ); ?></label><input type="date" name="from" id="qbFrom" required></div>
					<div class="litibl-f"><label><?php esc_html_e( 'Távozás', 'liti-booking-lite' ); ?></label><input type="date" name="to" id="qbTo" required></div>
				</div>
				<div class="litibl-row2">
					<div class="litibl-f"><label><?php esc_html_e( 'Vendég neve', 'liti-booking-lite' ); ?></label><input type="text" name="guest_name" required></div>
					<div class="litibl-f"><label><?php esc_html_e( 'Telefon vagy e-mail', 'liti-booking-lite' ); ?></label><input type="text" name="guest_phone"></div>
				</div>
				<div class="litibl-row2">
					<div class="litibl-f"><label><?php esc_html_e( 'Létszám (felnőtt)', 'liti-booking-lite' ); ?></label><input type="number" name="adults" value="2" min="1" max="30"></div>
					<div class="litibl-f"><label><?php esc_html_e( 'Ár (üresen: számolt ár)', 'liti-booking-lite' ); ?></label><input type="text" name="total" id="qbTotal" placeholder="—"></div>
				</div>
				<div class="litibl-row2">
					<div class="litibl-f">
						<label><?php esc_html_e( 'Állapot', 'liti-booking-lite' ); ?></label>
						<select name="status">
							<?php foreach ( array( 'confirmed', 'pending', 'inquiry', 'paid' ) as $status ) : ?>
								<option value="<?php echo esc_attr( $status ); ?>"><?php echo esc_html( litibl_status_label( $status ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="litibl-f"><label><?php esc_html_e( 'Megjegyzés', 'liti-booking-lite' ); ?></label><input type="text" name="note"></div>
				</div>
				<p class="litibl-quote-hint" id="qbQuote"></p>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Foglalás rögzítése', 'liti-booking-lite' ); ?></button>
				<span class="litibl-modal-msg" id="qbMsg"></span>
			</form>

			<hr>
			<details>
				<summary><?php esc_html_e( 'Vagy: időszak lezárása (karbantartás, saját használat)', 'liti-booking-lite' ); ?></summary>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="litibl-closure-form">
					<input type="hidden" name="action" value="litibl_save_closure">
					<?php wp_nonce_field( 'litibl_save_closure' ); ?>
					<input type="hidden" name="unit_id" class="qbUnitMirror">
					<input type="hidden" name="date_from" class="qbFromMirror">
					<input type="hidden" name="date_to" class="qbToMirror">
					<select name="kind">
						<option value="closed"><?php esc_html_e( 'Lezárva', 'liti-booking-lite' ); ?></option>
						<option value="maintenance"><?php esc_html_e( 'Karbantartás', 'liti-booking-lite' ); ?></option>
						<option value="owner"><?php esc_html_e( 'Tulajdonosi használat', 'liti-booking-lite' ); ?></option>
					</select>
					<input type="text" name="note" placeholder="<?php esc_attr_e( 'Megjegyzés', 'liti-booking-lite' ); ?>">
					<button type="submit" class="button"><?php esc_html_e( 'Lezárás', 'liti-booking-lite' ); ?></button>
				</form>
			</details>
		</div>
	</div>
</div>
