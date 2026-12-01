<?php
/**
 * Foglalások listája.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// phpcs:disable WordPress.Security.NonceVerification
$filter_status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
$filter_search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$filter_unit   = isset( $_GET['unit'] ) ? (int) $_GET['unit'] : 0;
$paged         = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
// phpcs:enable WordPress.Security.NonceVerification

$per    = 25;
$result = LITIBL_Booking::query(
	array(
		'status'  => $filter_status,
		'search'  => $filter_search,
		'unit_id' => $filter_unit,
		'limit'   => $per,
		'offset'  => ( $paged - 1 ) * $per,
	)
);
$pages  = (int) ceil( $result['total'] / $per );
$units  = LITIBL_Unit::all();
?>
<div class="wrap litibl-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Foglalások', 'liti-booking-lite' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-calendar' ) ); ?>" class="page-title-action"><?php esc_html_e( '+ Gyorsfoglalás a naptárból', 'liti-booking-lite' ); ?></a>

	<form method="get" class="litibl-filterbar">
		<input type="hidden" name="page" value="litibl-bookings">
		<input type="search" name="s" value="<?php echo esc_attr( $filter_search ); ?>" placeholder="<?php esc_attr_e( 'Keresés: kód, név, e-mail, telefon…', 'liti-booking-lite' ); ?>">
		<select name="status">
			<option value=""><?php esc_html_e( 'Minden állapot', 'liti-booking-lite' ); ?></option>
			<?php foreach ( litibl_statuses() as $key => $def ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filter_status, $key ); ?>><?php echo esc_html( $def['label'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="unit">
			<option value="0"><?php esc_html_e( 'Minden egység', 'liti-booking-lite' ); ?></option>
			<?php foreach ( $units as $u ) : ?>
				<option value="<?php echo (int) $u['id']; ?>" <?php selected( $filter_unit, (int) $u['id'] ); ?>><?php echo esc_html( $u['name'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<button class="button"><?php esc_html_e( 'Szűrés', 'liti-booking-lite' ); ?></button>
		<span class="litibl-muted"><?php echo esc_html( number_format_i18n( $result['total'] ) ); ?> <?php esc_html_e( 'találat', 'liti-booking-lite' ); ?></span>
	</form>

	<table class="widefat striped litibl-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Foglalás', 'liti-booking-lite' ); ?></th>
				<th><?php esc_html_e( 'Vendég', 'liti-booking-lite' ); ?></th>
				<th><?php esc_html_e( 'Szállás', 'liti-booking-lite' ); ?></th>
				<th><?php esc_html_e( 'Időszak', 'liti-booking-lite' ); ?></th>
				<th><?php esc_html_e( 'Létszám', 'liti-booking-lite' ); ?></th>
				<th><?php esc_html_e( 'Érték', 'liti-booking-lite' ); ?></th>
				<th><?php esc_html_e( 'Fizetve', 'liti-booking-lite' ); ?></th>
				<th><?php esc_html_e( 'Állapot', 'liti-booking-lite' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $result['rows'] ) ) : ?>
			<tr><td colspan="8"><?php esc_html_e( 'Nincs a szűrésnek megfelelő foglalás.', 'liti-booking-lite' ); ?></td></tr>
		<?php else : ?>
			<?php
			$unit_names = array();
			foreach ( $units as $u ) {
				$unit_names[ (int) $u['id'] ] = $u['name'];
			}
			foreach ( $result['rows'] as $row ) :
				$paid = LITIBL_Booking::paid_total( (int) $row['id'] );
				?>
				<tr>
					<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-bookings&booking=' . (int) $row['id'] ) ); ?>"><strong><?php echo esc_html( $row['code'] ); ?></strong></a>
						<?php if ( 'ical' === $row['source'] ) : ?><br><small class="litibl-muted"><?php echo esc_html( $row['channel'] ); ?></small><?php endif; ?>
					</td>
					<td><?php echo esc_html( $row['guest_name'] ?: '—' ); ?><br><small class="litibl-muted"><?php echo esc_html( $row['guest_email'] ); ?></small></td>
					<td><?php echo esc_html( $unit_names[ (int) $row['unit_id'] ] ?? '—' ); ?><?php echo (int) $row['qty'] > 1 ? ' × ' . (int) $row['qty'] : ''; ?></td>
					<td><?php echo esc_html( litibl_hu_date( $row['date_from'] ) ); ?> → <?php echo esc_html( litibl_hu_date( $row['date_to'] ) ); ?><br><small class="litibl-muted"><?php echo (int) $row['nights']; ?> <?php esc_html_e( 'éj', 'liti-booking-lite' ); ?></small></td>
					<td><?php echo (int) $row['adults']; ?><?php echo (int) $row['children'] ? '+' . (int) $row['children'] : ''; ?></td>
					<td><?php echo esc_html( litibl_price( $row['total'], $row['currency'] ) ); ?></td>
					<td><?php echo $paid > 0 ? esc_html( litibl_price( $paid, $row['currency'] ) ) : '—'; ?></td>
					<td><?php echo litibl_status_badge( $row['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
				</tr>
			<?php endforeach; ?>
		<?php endif; ?>
		</tbody>
	</table>

	<?php if ( $pages > 1 ) : ?>
		<div class="tablenav"><div class="tablenav-pages">
			<?php
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $paged,
						'total'   => $pages,
					)
				)
			);
			?>
		</div></div>
	<?php endif; ?>
</div>
