<?php
/**
 * Áttekintés.
 *
 * @package Liti_Booking_Lite
 * @var array $stats
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$today    = current_time( 'Y-m-d' );
$arrivals = LITIBL_Booking::query( array( 'from' => $today, 'to' => gmdate( 'Y-m-d', strtotime( $today . ' +1 day' ) ), 'limit' => 50 ) );
$pending  = LITIBL_Booking::query( array( 'status' => 'pending', 'limit' => 10 ) );
$has_prop = LITIBL_Property::count() > 0;
?>
<div class="wrap litibl-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Liti Booking — áttekintés', 'liti-booking-lite' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-calendar' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Naptár', 'liti-booking-lite' ); ?></a>

	<?php if ( ! $has_prop ) : ?>
		<div class="litibl-empty">
			<h2><?php esc_html_e( 'Üdv a Liti Bookingban!', 'liti-booking-lite' ); ?></h2>
			<p><?php esc_html_e( 'Pár lépésben beállítjuk az első foglalható szállásodat: szálláshely, szoba vagy apartman, árak, szabályok — és már mehet is ki a foglalási oldal.', 'liti-booking-lite' ); ?></p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-wizard' ) ); ?>" class="button button-primary button-hero"><?php esc_html_e( 'Beállítási varázsló indítása', 'liti-booking-lite' ); ?></a>
		</div>
	<?php else : ?>

	<div class="litibl-cards litibl-stat-grid">
		<div class="litibl-stat"><strong><?php echo (int) $stats['arrivals']; ?></strong><span><?php esc_html_e( 'mai érkezés', 'liti-booking-lite' ); ?></span></div>
		<div class="litibl-stat"><strong><?php echo (int) $stats['departures']; ?></strong><span><?php esc_html_e( 'mai távozás', 'liti-booking-lite' ); ?></span></div>
		<div class="litibl-stat"><strong><?php echo (int) $stats['staying']; ?></strong><span><?php esc_html_e( 'jelenleg a szálláson', 'liti-booking-lite' ); ?></span></div>
		<div class="litibl-stat"><strong><?php echo (int) $stats['awaiting']; ?></strong><span><?php esc_html_e( 'visszaigazolásra vár', 'liti-booking-lite' ); ?></span></div>
		<div class="litibl-stat"><strong><?php echo esc_html( number_format_i18n( $stats['occupancy'], 1 ) ); ?>%</strong><span><?php esc_html_e( 'e havi kihasználtság', 'liti-booking-lite' ); ?></span></div>
		<div class="litibl-stat"><strong><?php echo esc_html( litibl_price( $stats['month_rev'] ) ); ?></strong><span><?php esc_html_e( 'e havi bevétel', 'liti-booking-lite' ); ?></span></div>
	</div>

	<div class="litibl-dash-cols">
		<div class="litibl-panel">
			<h2><?php esc_html_e( 'Mai érkezők', 'liti-booking-lite' ); ?></h2>
			<?php if ( empty( $arrivals['rows'] ) ) : ?>
				<p class="litibl-muted"><?php esc_html_e( 'Ma nincs érkező vendég.', 'liti-booking-lite' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Vendég', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Időszak', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Állapot', 'liti-booking-lite' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $arrivals['rows'] as $row ) : ?>
						<?php if ( $row['date_from'] !== $today ) { continue; } ?>
						<tr>
							<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-bookings&booking=' . (int) $row['id'] ) ); ?>"><?php echo esc_html( $row['guest_name'] ?: $row['code'] ); ?></a></td>
							<td><?php echo esc_html( litibl_hu_date( $row['date_from'] ) . ' → ' . litibl_hu_date( $row['date_to'] ) ); ?></td>
							<td><?php echo litibl_status_badge( $row['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>

		<div class="litibl-panel">
			<h2><?php esc_html_e( 'Visszaigazolásra váró foglalások', 'liti-booking-lite' ); ?></h2>
			<?php if ( empty( $pending['rows'] ) ) : ?>
				<p class="litibl-muted"><?php esc_html_e( 'Nincs függő foglalás — minden kezelve.', 'liti-booking-lite' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Foglalás', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Időszak', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Érték', 'liti-booking-lite' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $pending['rows'] as $row ) : ?>
						<tr>
							<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-bookings&booking=' . (int) $row['id'] ) ); ?>"><?php echo esc_html( $row['code'] ); ?></a> — <?php echo esc_html( $row['guest_name'] ); ?></td>
							<td><?php echo esc_html( litibl_hu_date( $row['date_from'] ) . ' → ' . litibl_hu_date( $row['date_to'] ) ); ?></td>
							<td><?php echo esc_html( litibl_price( $row['total'], $row['currency'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>

	<div class="litibl-panel">
		<h2><?php esc_html_e( 'Foglalási oldal', 'liti-booking-lite' ); ?></h2>
		<?php $page_id = (int) get_option( 'litibl_booking_page', 0 ); ?>
		<?php if ( $page_id && get_post( $page_id ) ) : ?>
			<p>
				<?php esc_html_e( 'A vendégeid itt foglalhatnak:', 'liti-booking-lite' ); ?>
				<a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_url( get_permalink( $page_id ) ); ?></a>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'Tedd ki a foglalási felületet bármely oldalra a', 'liti-booking-lite' ); ?> <code>[liti_foglalas]</code> <?php esc_html_e( 'shortcode-dal, vagy futtasd a varázslót.', 'liti-booking-lite' ); ?></p>
		<?php endif; ?>
	</div>

	<?php endif; ?>

	<div class="litibl-panel litibl-liti-box">
		<h2><?php esc_html_e( 'Segítség a szálláshelyed online jelenlétéhez', 'liti-booking-lite' ); ?></h2>
		<p><?php esc_html_e( 'A Liti Bookingot Litauszki Ádám fejleszti, aki szálláshelyeknek készít weboldalt, foglalási rendszert és hirdetéseket. Ha új weboldal kell, gyorsabb oldalt szeretnél, vagy segítség kell a beállításban, keress bátran.', 'liti-booking-lite' ); ?></p>
		<p>
			<a class="button button-primary" href="https://nyaraloweboldal.hu/?utm_source=liti-booking-lite&amp;utm_medium=plugin&amp;utm_campaign=dashboard" target="_blank" rel="noopener"><?php esc_html_e( 'Weboldal szálláshelyeknek', 'liti-booking-lite' ); ?></a>
			<a class="button" href="https://liti.hu/ajanlatkeres?utm_source=liti-booking-lite&amp;utm_medium=plugin&amp;utm_campaign=dashboard" target="_blank" rel="noopener"><?php esc_html_e( 'Ajánlatkérés', 'liti-booking-lite' ); ?></a>
			<a class="button" href="https://liti.hu/bovitmenyek/liti-booking?utm_source=liti-booking-lite&amp;utm_medium=plugin&amp;utm_campaign=dashboard" target="_blank" rel="noopener"><?php esc_html_e( 'Pro kiegészítők', 'liti-booking-lite' ); ?></a>
		</p>
	</div>
</div>
