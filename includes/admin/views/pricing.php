<?php
/**
 * Árak: szezonális árszabások + extra szolgáltatások + kuponok.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

global $wpdb;
$tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'rates'; // phpcs:ignore WordPress.Security.NonceVerification
$units = LITIBL_Unit::all();
$props = LITIBL_Property::all();

$unit_names = array( 0 => __( '— minden egység —', 'liti-booking-lite' ) );
foreach ( $units as $u ) {
	$unit_names[ (int) $u['id'] ] = $u['name'];
}
?>
<div class="wrap litibl-wrap">
	<h1><?php esc_html_e( 'Árak és kedvezmények', 'liti-booking-lite' ); ?></h1>

	<h2 class="nav-tab-wrapper">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-pricing&tab=rates' ) ); ?>" class="nav-tab <?php echo 'rates' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Szezonális árak', 'liti-booking-lite' ); ?></a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-pricing&tab=services' ) ); ?>" class="nav-tab <?php echo 'services' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Extra szolgáltatások', 'liti-booking-lite' ); ?></a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-pricing&tab=coupons' ) ); ?>" class="nav-tab <?php echo 'coupons' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Kuponok', 'liti-booking-lite' ); ?></a>
	</h2>

	<?php if ( 'rates' === $tab ) : ?>
		<?php
		$t = litibl_table( 'rates' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$rates = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i ORDER BY date_from ASC", $t ), ARRAY_A );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		$year = (int) current_time( 'Y' );
		?>
		<div class="litibl-panel">
			<h2><?php esc_html_e( 'Új árszabás', 'liti-booking-lite' ); ?></h2>
			<p class="description"><?php esc_html_e( 'A szezonok felülírják az egység alapárát. Átfedésnél a magasabb prioritású nyer. A hétvégi ár a péntek és szombat éjszakákra vonatkozik.', 'liti-booking-lite' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="litibl-rate-form">
				<input type="hidden" name="action" value="litibl_save_rate">
				<?php wp_nonce_field( 'litibl_save_rate' ); ?>
				<input type="text" name="name" placeholder="<?php esc_attr_e( 'Név (pl. Főszezon)', 'liti-booking-lite' ); ?>" required>
				<select name="unit_id">
					<?php foreach ( $unit_names as $id => $name ) : ?>
						<option value="<?php echo (int) $id; ?>"><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php if ( $props ) : ?><input type="hidden" name="property_id" value="<?php echo (int) $props[0]['id']; ?>"><?php endif; ?>
				<input type="date" name="date_from" required>
				<input type="date" name="date_to" required>
				<input type="text" name="price" placeholder="<?php esc_attr_e( 'Ár / éj', 'liti-booking-lite' ); ?>" required class="litibl-w100">
				<input type="text" name="weekend_price" placeholder="<?php esc_attr_e( 'Hétvégi ár', 'liti-booking-lite' ); ?>" class="litibl-w100">
				<input type="number" name="min_nights" placeholder="<?php esc_attr_e( 'Min. éj', 'liti-booking-lite' ); ?>" min="0" class="litibl-w80">
				<input type="number" name="priority" value="10" title="<?php esc_attr_e( 'Prioritás', 'liti-booking-lite' ); ?>" class="litibl-w80">
				<button class="button button-primary"><?php esc_html_e( 'Hozzáadás', 'liti-booking-lite' ); ?></button>
			</form>
			<p class="description">
				<?php esc_html_e( 'Magyar munkaszüneti napok idén:', 'liti-booking-lite' ); ?>
				<?php echo esc_html( implode( ', ', array_map( fn( $d ) => litibl_hu_date( $d ), litibl_hu_holidays( $year ) ) ) ); ?>
				— <?php esc_html_e( 'kiemelt időszakhoz hozz létre rájuk külön árszabást magas prioritással.', 'liti-booking-lite' ); ?>
			</p>
		</div>

		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Név', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Egység', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Időszak', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Ár / éj', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Hétvége', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Min. éj', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Prior.', 'liti-booking-lite' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $rates ) : ?>
				<tr><td colspan="8"><?php esc_html_e( 'Még nincs árszabás — az egységek alapára érvényes.', 'liti-booking-lite' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $rates as $rate ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $rate['name'] ); ?></strong></td>
						<td><?php echo esc_html( $unit_names[ (int) $rate['unit_id'] ] ?? '—' ); ?></td>
						<td><?php echo esc_html( litibl_hu_date( $rate['date_from'] ) . ' → ' . litibl_hu_date( $rate['date_to'] ) ); ?></td>
						<td><?php echo esc_html( litibl_price( $rate['price'] ) ); ?></td>
						<td><?php echo (float) $rate['weekend_price'] > 0 ? esc_html( litibl_price( $rate['weekend_price'] ) ) : '—'; ?></td>
						<td><?php echo (int) $rate['min_nights'] ?: '—'; ?></td>
						<td><?php echo (int) $rate['priority']; ?></td>
						<td><a class="button button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=litibl_delete_rate&id=' . (int) $rate['id'] ), 'litibl_delete_rate' ) ); ?>" data-litibl-confirm="<?php echo esc_attr__( 'Törlöd az árszabást?', 'liti-booking-lite' ); ?>"><?php esc_html_e( 'Törlés', 'liti-booking-lite' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>

	<?php elseif ( 'services' === $tab ) : ?>
		<?php $services = LITIBL_Service::all(); ?>
		<div class="litibl-panel">
			<h2><?php esc_html_e( 'Új extra szolgáltatás', 'liti-booking-lite' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="litibl-rate-form">
				<input type="hidden" name="action" value="litibl_save_service">
				<input type="hidden" name="active" value="1">
				<?php wp_nonce_field( 'litibl_save_service' ); ?>
				<input type="text" name="name" placeholder="<?php esc_attr_e( 'Név (pl. Reggeli)', 'liti-booking-lite' ); ?>" required>
				<input type="text" name="description" placeholder="<?php esc_attr_e( 'Rövid leírás', 'liti-booking-lite' ); ?>">
				<input type="text" name="price" placeholder="<?php esc_attr_e( 'Ár', 'liti-booking-lite' ); ?>" required class="litibl-w100">
				<select name="price_type">
					<option value="once"><?php esc_html_e( 'Egyszeri', 'liti-booking-lite' ); ?></option>
					<option value="per_night"><?php esc_html_e( 'Éjszakánként', 'liti-booking-lite' ); ?></option>
					<option value="per_person"><?php esc_html_e( 'Személyenként', 'liti-booking-lite' ); ?></option>
					<option value="per_person_night"><?php esc_html_e( 'Fő / éj', 'liti-booking-lite' ); ?></option>
				</select>
				<input type="number" name="max_qty" value="1" min="1" class="litibl-w80" title="<?php esc_attr_e( 'Max. mennyiség', 'liti-booking-lite' ); ?>">
				<button class="button button-primary"><?php esc_html_e( 'Hozzáadás', 'liti-booking-lite' ); ?></button>
			</form>
			<p class="description"><?php esc_html_e( 'Ötletek: reggeli, félpanzió, kisállat, babaágy, pótágy, parkolás, wellness-belépő, kerékpárbérlés, korai érkezés, kései távozás, ajándékcsomag, pezsgő.', 'liti-booking-lite' ); ?></p>
		</div>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Név', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Ár', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Számítás', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Aktív', 'liti-booking-lite' ); ?></th></tr></thead>
			<tbody>
			<?php
			$types = array( 'once' => __( 'egyszeri', 'liti-booking-lite' ), 'per_night' => __( 'éjszakánként', 'liti-booking-lite' ), 'per_person' => __( 'személyenként', 'liti-booking-lite' ), 'per_person_night' => __( 'fő / éj', 'liti-booking-lite' ) );
			foreach ( $services as $service ) :
				?>
				<tr>
					<td><strong><?php echo esc_html( $service['name'] ); ?></strong><?php echo $service['description'] ? '<br><small class="litibl-muted">' . esc_html( $service['description'] ) . '</small>' : ''; ?></td>
					<td><?php echo esc_html( litibl_price( $service['price'] ) ); ?></td>
					<td><?php echo esc_html( $types[ $service['price_type'] ] ?? $service['price_type'] ); ?></td>
					<td><?php echo (int) $service['active'] ? '✅' : '⏸'; ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $services ) : ?><tr><td colspan="4"><?php esc_html_e( 'Még nincs extra szolgáltatás.', 'liti-booking-lite' ); ?></td></tr><?php endif; ?>
			</tbody>
		</table>

	<?php else : ?>
		<?php
		$t = litibl_table( 'coupons' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$coupons = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i ORDER BY id DESC", $t ), ARRAY_A );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		?>
		<div class="litibl-panel">
			<h2><?php esc_html_e( 'Új kupon', 'liti-booking-lite' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="litibl-rate-form">
				<input type="hidden" name="action" value="litibl_save_coupon">
				<input type="hidden" name="active" value="1">
				<?php wp_nonce_field( 'litibl_save_coupon' ); ?>
				<input type="text" name="code" placeholder="<?php esc_attr_e( 'KÓD', 'liti-booking-lite' ); ?>" required class="litibl-w120">
				<select name="type"><option value="percent"><?php esc_html_e( 'Százalék', 'liti-booking-lite' ); ?></option><option value="fixed"><?php esc_html_e( 'Fix összeg', 'liti-booking-lite' ); ?></option></select>
				<input type="text" name="amount" placeholder="<?php esc_attr_e( 'Érték', 'liti-booking-lite' ); ?>" required class="litibl-w80">
				<input type="date" name="valid_from" title="<?php esc_attr_e( 'Érvényes ettől', 'liti-booking-lite' ); ?>">
				<input type="date" name="valid_to" title="<?php esc_attr_e( 'Érvényes eddig', 'liti-booking-lite' ); ?>">
				<input type="number" name="min_nights" placeholder="<?php esc_attr_e( 'Min. éj', 'liti-booking-lite' ); ?>" min="0" class="litibl-w80">
				<input type="number" name="max_uses" placeholder="<?php esc_attr_e( 'Max. beváltás', 'liti-booking-lite' ); ?>" min="0" class="litibl-w100">
				<select name="unit_id"><?php foreach ( $unit_names as $id => $name ) : ?><option value="<?php echo (int) $id; ?>"><?php echo esc_html( $name ); ?></option><?php endforeach; ?></select>
				<button class="button button-primary"><?php esc_html_e( 'Hozzáadás', 'liti-booking-lite' ); ?></button>
			</form>
		</div>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Kód', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Kedvezmény', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Érvényesség', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Beváltva', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Aktív', 'liti-booking-lite' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $coupons as $coupon ) : ?>
				<tr>
					<td><code><?php echo esc_html( $coupon['code'] ); ?></code></td>
					<td><?php echo 'percent' === $coupon['type'] ? esc_html( rtrim( rtrim( number_format( (float) $coupon['amount'], 1, '.', '' ), '0' ), '.' ) ) . '%' : esc_html( litibl_price( $coupon['amount'] ) ); ?></td>
					<td><?php echo esc_html( ( $coupon['valid_from'] ? litibl_hu_date( $coupon['valid_from'] ) : '…' ) . ' → ' . ( $coupon['valid_to'] ? litibl_hu_date( $coupon['valid_to'] ) : '…' ) ); ?></td>
					<td><?php echo (int) $coupon['used']; ?><?php echo (int) $coupon['max_uses'] ? ' / ' . (int) $coupon['max_uses'] : ''; ?></td>
					<td><?php echo (int) $coupon['active'] ? '✅' : '⏸'; ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $coupons ) : ?><tr><td colspan="5"><?php esc_html_e( 'Még nincs kupon.', 'liti-booking-lite' ); ?></td></tr><?php endif; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
