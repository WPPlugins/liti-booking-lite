<?php
/**
 * Szállások: lista + szálláshely-szerkesztő + egység-szerkesztő.
 *
 * @package Liti_Booking_Lite
 * @var int    $edit_property
 * @var int    $edit_unit
 * @var string $new
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$properties = LITIBL_Property::all();

// ---- Egység szerkesztése ----
if ( $edit_unit || 'unit' === $new ) :
	$unit     = $edit_unit ? LITIBL_Unit::get( $edit_unit ) : null;
	$prop_id  = $unit ? (int) $unit['property_id'] : $edit_property;
	$defaults = array(
		'name' => '', 'type' => 'apartman', 'status' => 'active', 'quantity' => 1, 'base_capacity' => 2,
		'max_adults' => 2, 'max_children' => 2, 'extra_beds' => 0, 'area' => '', 'description' => '',
		'base_price' => 0, 'price_mode' => 'unit', 'included_persons' => 0, 'extra_person_fee' => 0,
		'cleaning_fee' => 0, 'deposit_type' => 'none', 'deposit_value' => 0, 'min_nights' => 1,
		'max_nights' => 0, 'buffer_days' => 0, 'arrival_days' => '', 'settings' => array(),
	);
	$u        = $unit ? $unit : $defaults;
	$feeds    = $unit ? LITIBL_Ical::feeds( (int) $unit['id'] ) : array();
	?>
	<div class="wrap litibl-wrap">
		<h1 class="wp-heading-inline"><?php echo $unit ? esc_html( $unit['name'] ) : esc_html__( 'Új szállásegység', 'liti-booking-lite' ); ?></h1>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-properties&property=' . $prop_id ) ); ?>" class="page-title-action">← <?php esc_html_e( 'Vissza', 'liti-booking-lite' ); ?></a>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="litibl-panel">
			<input type="hidden" name="action" value="litibl_save_unit">
			<input type="hidden" name="id" value="<?php echo $unit ? (int) $unit['id'] : 0; ?>">
			<input type="hidden" name="property_id" value="<?php echo (int) $prop_id; ?>">
			<?php wp_nonce_field( 'litibl_save_unit' ); ?>

			<h2><?php esc_html_e( 'Alapadatok', 'liti-booking-lite' ); ?></h2>
			<div class="litibl-row2">
				<div class="litibl-f"><label><?php esc_html_e( 'Név *', 'liti-booking-lite' ); ?></label><input type="text" name="name" value="<?php echo esc_attr( $u['name'] ); ?>" required placeholder="pl. Levendula apartman"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Típus', 'liti-booking-lite' ); ?></label>
					<select name="type"><?php foreach ( litibl_unit_types() as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $u['type'], $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select>
				</div>
			</div>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Darabszám (azonos egységek)', 'liti-booking-lite' ); ?></label><input type="number" name="quantity" value="<?php echo (int) $u['quantity']; ?>" min="1"><p class="description"><?php esc_html_e( 'Több azonos szoba esetén (pl. 4 db kétágyas) add meg a készletet.', 'liti-booking-lite' ); ?></p></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Felnőttek max.', 'liti-booking-lite' ); ?></label><input type="number" name="max_adults" value="<?php echo (int) $u['max_adults']; ?>" min="1"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Gyermekek max.', 'liti-booking-lite' ); ?></label><input type="number" name="max_children" value="<?php echo (int) $u['max_children']; ?>" min="0"></div>
			</div>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Alap férőhely', 'liti-booking-lite' ); ?></label><input type="number" name="base_capacity" value="<?php echo (int) $u['base_capacity']; ?>" min="1"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Pótágyak', 'liti-booking-lite' ); ?></label><input type="number" name="extra_beds" value="<?php echo (int) $u['extra_beds']; ?>" min="0"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Alapterület (m²)', 'liti-booking-lite' ); ?></label><input type="text" name="area" value="<?php echo esc_attr( $u['area'] ); ?>"></div>
			</div>
			<div class="litibl-f"><label><?php esc_html_e( 'Leírás (a foglalási ajánlatban jelenik meg)', 'liti-booking-lite' ); ?></label><textarea name="description" rows="3"><?php echo esc_textarea( $u['description'] ); ?></textarea></div>

			<h2><?php esc_html_e( 'Árazás', 'liti-booking-lite' ); ?></h2>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Alapár / éj *', 'liti-booking-lite' ); ?></label><input type="text" name="base_price" value="<?php echo esc_attr( (float) $u['base_price'] ? number_format( (float) $u['base_price'], 0, '.', '' ) : '' ); ?>" required></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Ár-mód', 'liti-booking-lite' ); ?></label>
					<select name="price_mode">
						<option value="unit" <?php selected( $u['price_mode'], 'unit' ); ?>><?php esc_html_e( 'Egységenként (apartman-ár)', 'liti-booking-lite' ); ?></option>
						<option value="person" <?php selected( $u['price_mode'], 'person' ); ?>><?php esc_html_e( 'Személyenként', 'liti-booking-lite' ); ?></option>
					</select>
				</div>
				<div class="litibl-f"><label><?php esc_html_e( 'Takarítási díj / foglalás', 'liti-booking-lite' ); ?></label><input type="text" name="cleaning_fee" value="<?php echo esc_attr( (float) $u['cleaning_fee'] ? number_format( (float) $u['cleaning_fee'], 0, '.', '' ) : '' ); ?>"></div>
			</div>
			<div class="litibl-row2">
				<div class="litibl-f"><label><?php esc_html_e( 'Árban foglalt létszám (egység-ár módnál)', 'liti-booking-lite' ); ?></label><input type="number" name="included_persons" value="<?php echo (int) $u['included_persons']; ?>" min="0"><p class="description"><?php esc_html_e( '0 = a teljes férőhely benne van az árban.', 'liti-booking-lite' ); ?></p></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Felár további személyenként / éj', 'liti-booking-lite' ); ?></label><input type="text" name="extra_person_fee" value="<?php echo esc_attr( (float) $u['extra_person_fee'] ? number_format( (float) $u['extra_person_fee'], 0, '.', '' ) : '' ); ?>"></div>
			</div>
			<div class="litibl-row2">
				<div class="litibl-f"><label><?php esc_html_e( 'Előleg', 'liti-booking-lite' ); ?></label>
					<select name="deposit_type">
						<option value="none" <?php selected( $u['deposit_type'], 'none' ); ?>><?php esc_html_e( 'Nincs előleg', 'liti-booking-lite' ); ?></option>
						<option value="percent" <?php selected( $u['deposit_type'], 'percent' ); ?>><?php esc_html_e( 'Százalék', 'liti-booking-lite' ); ?></option>
						<option value="fixed" <?php selected( $u['deposit_type'], 'fixed' ); ?>><?php esc_html_e( 'Fix összeg', 'liti-booking-lite' ); ?></option>
						<option value="first_night" <?php selected( $u['deposit_type'], 'first_night' ); ?>><?php esc_html_e( 'Első éjszaka ára', 'liti-booking-lite' ); ?></option>
					</select>
				</div>
				<div class="litibl-f"><label><?php esc_html_e( 'Előleg értéke (% vagy összeg)', 'liti-booking-lite' ); ?></label><input type="text" name="deposit_value" value="<?php echo esc_attr( (float) $u['deposit_value'] ? number_format( (float) $u['deposit_value'], 0, '.', '' ) : '' ); ?>"></div>
			</div>

			<h2><?php esc_html_e( 'Foglalási szabályok', 'liti-booking-lite' ); ?></h2>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Min. éjszaka', 'liti-booking-lite' ); ?></label><input type="number" name="min_nights" value="<?php echo (int) $u['min_nights']; ?>" min="1"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Max. éjszaka (0 = nincs)', 'liti-booking-lite' ); ?></label><input type="number" name="max_nights" value="<?php echo (int) $u['max_nights']; ?>" min="0"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Puffernapok foglalások között', 'liti-booking-lite' ); ?></label><input type="number" name="buffer_days" value="<?php echo (int) $u['buffer_days']; ?>" min="0"><p class="description"><?php esc_html_e( 'Pl. takarításhoz, átálláshoz.', 'liti-booking-lite' ); ?></p></div>
			</div>
			<div class="litibl-f">
				<label><?php esc_html_e( 'Engedélyezett érkezési napok', 'liti-booking-lite' ); ?></label>
				<?php
				$days     = array( 1 => 'H', 2 => 'K', 3 => 'Sze', 4 => 'Cs', 5 => 'P', 6 => 'Szo', 7 => 'V' );
				$selected = '' === $u['arrival_days'] ? array_keys( $days ) : array_map( 'intval', str_split( $u['arrival_days'] ) );
				foreach ( $days as $num => $label ) :
					?>
					<label class="litibl-day"><input type="checkbox" name="arrival_days[]" value="<?php echo (int) $num; ?>" <?php checked( in_array( $num, $selected, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</div>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Min. előfoglalás (nap)', 'liti-booking-lite' ); ?></label><input type="number" name="min_lead_days" value="<?php echo (int) ( $u['settings']['min_lead_days'] ?? 0 ); ?>" min="0"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Max. előfoglalás (nap, 0 = nincs)', 'liti-booking-lite' ); ?></label><input type="number" name="max_lead_days" value="<?php echo (int) ( $u['settings']['max_lead_days'] ?? 0 ); ?>" min="0"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Kép (média-azonosító)', 'liti-booking-lite' ); ?></label><input type="number" name="image_id" value="<?php echo (int) ( $u['settings']['image_id'] ?? 0 ); ?>" min="0"><p class="description"><?php esc_html_e( 'A Médiatárból a kép ID-ja — az ajánlatkártyán jelenik meg.', 'liti-booking-lite' ); ?></p></div>
			</div>
			<label><input type="checkbox" name="active" <?php checked( 'active' === ( $u['status'] ?? 'active' ) ); ?>> <?php esc_html_e( 'Aktív — foglalható a vendégoldalon', 'liti-booking-lite' ); ?></label>

			<p class="submit"><button class="button button-primary"><?php esc_html_e( 'Szállásegység mentése', 'liti-booking-lite' ); ?></button></p>
		</form>

		<?php if ( $unit ) : ?>
			<div class="litibl-panel">
				<h2><?php esc_html_e( 'Naptárszinkron (iCal)', 'liti-booking-lite' ); ?></h2>
				<p>
					<?php esc_html_e( 'Export URL (ezt add meg a Booking.com / Airbnb / Szállás.hu felületén):', 'liti-booking-lite' ); ?><br>
					<code><?php echo esc_html( LITIBL_Ical::export_url( $unit ) ); ?></code>
				</p>
					<h3><?php esc_html_e( 'Külső naptárak importálása', 'liti-booking-lite' ); ?></h3>
					<?php foreach ( $feeds as $feed ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="litibl-feed-row">
							<input type="hidden" name="action" value="litibl_save_feed">
							<input type="hidden" name="id" value="<?php echo (int) $feed['id']; ?>">
							<input type="hidden" name="unit_id" value="<?php echo (int) $unit['id']; ?>">
							<input type="hidden" name="property_id" value="<?php echo (int) $prop_id; ?>">
							<?php wp_nonce_field( 'litibl_save_feed' ); ?>
							<input type="text" name="label" value="<?php echo esc_attr( $feed['label'] ); ?>" placeholder="Booking.com">
							<input type="url" name="url" value="<?php echo esc_attr( $feed['url'] ); ?>" class="litibl-feed-url">
							<label><input type="checkbox" name="active" <?php checked( (int) $feed['active'], 1 ); ?>> <?php esc_html_e( 'aktív', 'liti-booking-lite' ); ?></label>
							<button class="button"><?php esc_html_e( 'Mentés', 'liti-booking-lite' ); ?></button>
							<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=litibl_sync_feed&id=' . (int) $feed['id'] ), 'litibl_sync_feed' ) ); ?>"><?php esc_html_e( 'Szinkron most', 'liti-booking-lite' ); ?></a>
							<button class="button" name="delete" value="1" data-litibl-confirm="<?php echo esc_attr__( 'Törlöd a kapcsolatot?', 'liti-booking-lite' ); ?>"><?php esc_html_e( 'Törlés', 'liti-booking-lite' ); ?></button>
							<span class="litibl-muted"><?php echo esc_html( $feed['last_sync'] ? $feed['last_sync'] . ' · ' . $feed['last_status'] : __( 'még nem szinkronizált', 'liti-booking-lite' ) ); ?></span>
						</form>
					<?php endforeach; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="litibl-feed-row">
						<input type="hidden" name="action" value="litibl_save_feed">
						<input type="hidden" name="unit_id" value="<?php echo (int) $unit['id']; ?>">
						<input type="hidden" name="property_id" value="<?php echo (int) $prop_id; ?>">
						<?php wp_nonce_field( 'litibl_save_feed' ); ?>
						<input type="text" name="label" placeholder="<?php esc_attr_e( 'Csatorna neve (pl. Airbnb)', 'liti-booking-lite' ); ?>">
						<input type="url" name="url" placeholder="https://…/calendar.ics" class="litibl-feed-url">
						<input type="hidden" name="active" value="1">
						<button class="button button-primary"><?php esc_html_e( '+ Naptár hozzáadása', 'liti-booking-lite' ); ?></button>
					</form>
					<p class="description"><?php esc_html_e( 'A rendszer óránként automatikusan szinkronizál. A külső foglalások lila „Külső csatorna” státusszal jelennek meg a naptárban.', 'liti-booking-lite' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return;
endif;

// ---- Szálláshely szerkesztése ----
if ( $edit_property || 'property' === $new ) :
	$property = $edit_property ? LITIBL_Property::get( $edit_property ) : null;
	$p        = $property ? $property : array(
		'name' => '', 'type' => 'vendeghaz', 'short_desc' => '', 'address' => '', 'city' => '', 'zip' => '',
		'lat' => '', 'lng' => '', 'phone' => '', 'email' => '', 'ntak_id' => '', 'checkin_time' => '14:00',
		'checkout_time' => '10:00', 'settings' => array(),
	);
	$s        = $p['settings'];
	$units    = $property ? LITIBL_Unit::all( (int) $property['id'] ) : array();
	$bands    = '';
	foreach ( (array) ( $s['child_bands'] ?? litibl_setting( 'child_bands', array() ) ) as $band ) {
		$bands .= (int) $band['to_age'] . ':' . (int) $band['percent'] . "\n";
	}
	?>
	<div class="wrap litibl-wrap">
		<h1 class="wp-heading-inline"><?php echo $property ? esc_html( $property['name'] ) : esc_html__( 'Új szálláshely', 'liti-booking-lite' ); ?></h1>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-properties' ) ); ?>" class="page-title-action">← <?php esc_html_e( 'Szállások', 'liti-booking-lite' ); ?></a>

		<?php if ( $property ) : ?>
			<div class="litibl-panel">
				<h2><?php esc_html_e( 'Szállásegységek', 'liti-booking-lite' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-properties&new=unit&property=' . (int) $property['id'] ) ); ?>" class="button button-small"><?php esc_html_e( '+ Új egység', 'liti-booking-lite' ); ?></a>
				</h2>
				<?php if ( $units ) : ?>
					<table class="widefat striped">
						<thead><tr><th><?php esc_html_e( 'Név', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Típus', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Darab', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Férőhely', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Alapár', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Állapot', 'liti-booking-lite' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $units as $u ) : ?>
							<tr>
								<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-properties&unit=' . (int) $u['id'] ) ); ?>"><strong><?php echo esc_html( $u['name'] ); ?></strong></a></td>
								<td><?php echo esc_html( litibl_unit_types()[ $u['type'] ] ?? $u['type'] ); ?></td>
								<td><?php echo (int) $u['quantity']; ?></td>
								<td><?php echo (int) LITIBL_Unit::capacity( $u ); ?> <?php esc_html_e( 'fő', 'liti-booking-lite' ); ?></td>
								<td><?php echo esc_html( litibl_price( $u['base_price'] ) ); ?> / <?php echo 'person' === $u['price_mode'] ? esc_html__( 'fő / éj', 'liti-booking-lite' ) : esc_html__( 'éj', 'liti-booking-lite' ); ?></td>
								<td><?php echo 'active' === $u['status'] ? '✅' : '⏸'; ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p class="litibl-muted"><?php esc_html_e( 'Még nincs szállásegység — hozd létre az elsőt!', 'liti-booking-lite' ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="litibl-panel">
			<input type="hidden" name="action" value="litibl_save_property">
			<input type="hidden" name="id" value="<?php echo $property ? (int) $property['id'] : 0; ?>">
			<?php wp_nonce_field( 'litibl_save_property' ); ?>

			<h2><?php esc_html_e( 'Szálláshely adatai', 'liti-booking-lite' ); ?></h2>
			<div class="litibl-row2">
				<div class="litibl-f"><label><?php esc_html_e( 'Név *', 'liti-booking-lite' ); ?></label><input type="text" name="name" value="<?php echo esc_attr( $p['name'] ); ?>" required></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Típus', 'liti-booking-lite' ); ?></label>
					<select name="type">
						<?php foreach ( array( 'vendeghaz' => __( 'Vendégház', 'liti-booking-lite' ), 'apartman' => __( 'Apartman(ok)', 'liti-booking-lite' ), 'panzio' => __( 'Panzió', 'liti-booking-lite' ), 'nyaralo' => __( 'Nyaraló', 'liti-booking-lite' ), 'kemping' => __( 'Kemping', 'liti-booking-lite' ), 'egyeb' => __( 'Egyéb', 'liti-booking-lite' ) ) as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $p['type'], $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Irányítószám', 'liti-booking-lite' ); ?></label><input type="text" name="zip" value="<?php echo esc_attr( $p['zip'] ); ?>"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Település', 'liti-booking-lite' ); ?></label><input type="text" name="city" value="<?php echo esc_attr( $p['city'] ); ?>"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Cím', 'liti-booking-lite' ); ?></label><input type="text" name="address" value="<?php echo esc_attr( $p['address'] ); ?>"></div>
			</div>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Telefon', 'liti-booking-lite' ); ?></label><input type="text" name="phone" value="<?php echo esc_attr( $p['phone'] ); ?>"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'E-mail', 'liti-booking-lite' ); ?></label><input type="email" name="email" value="<?php echo esc_attr( $p['email'] ); ?>"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'NTAK-azonosító', 'liti-booking-lite' ); ?></label><input type="text" name="ntak_id" value="<?php echo esc_attr( $p['ntak_id'] ); ?>"></div>
			</div>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Bejelentkezés ettől', 'liti-booking-lite' ); ?></label><input type="text" name="checkin_time" value="<?php echo esc_attr( $p['checkin_time'] ); ?>"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Kijelentkezés eddig', 'liti-booking-lite' ); ?></label><input type="text" name="checkout_time" value="<?php echo esc_attr( $p['checkout_time'] ); ?>"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'GPS (szél., hossz.)', 'liti-booking-lite' ); ?></label>
					<span class="litibl-inline"><input type="text" name="lat" value="<?php echo esc_attr( $p['lat'] ); ?>" placeholder="47.4979"><input type="text" name="lng" value="<?php echo esc_attr( $p['lng'] ); ?>" placeholder="19.0402"></span>
				</div>
			</div>
			<div class="litibl-f"><label><?php esc_html_e( 'Rövid bemutatkozás', 'liti-booking-lite' ); ?></label><textarea name="short_desc" rows="2"><?php echo esc_textarea( $p['short_desc'] ); ?></textarea></div>
			<div class="litibl-f"><label><?php esc_html_e( 'Házirend (a vendégportálon jelenik meg)', 'liti-booking-lite' ); ?></label><textarea name="house_rules" rows="3"><?php echo esc_textarea( $s['house_rules'] ?? '' ); ?></textarea></div>
			<div class="litibl-f"><label><?php esc_html_e( 'Lemondási feltételek', 'liti-booking-lite' ); ?></label><textarea name="cancel_policy" rows="2"><?php echo esc_textarea( $s['cancel_policy'] ?? '' ); ?></textarea></div>

			<h2><?php esc_html_e( 'Idegenforgalmi adó', 'liti-booking-lite' ); ?></h2>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Mód', 'liti-booking-lite' ); ?></label>
					<select name="ifa_mode">
						<option value="none" <?php selected( $s['ifa_mode'] ?? 'fix', 'none' ); ?>><?php esc_html_e( 'Nincs IFA', 'liti-booking-lite' ); ?></option>
						<option value="fix" <?php selected( $s['ifa_mode'] ?? 'fix', 'fix' ); ?>><?php esc_html_e( 'Fix összeg / fő / éj', 'liti-booking-lite' ); ?></option>
						<option value="percent" <?php selected( $s['ifa_mode'] ?? 'fix', 'percent' ); ?>><?php esc_html_e( 'Szállásdíj százaléka', 'liti-booking-lite' ); ?></option>
					</select>
				</div>
				<div class="litibl-f"><label><?php esc_html_e( 'Összeg / százalék', 'liti-booking-lite' ); ?></label><input type="text" name="ifa_amount" value="<?php echo esc_attr( $s['ifa_amount'] ?? litibl_setting( 'ifa_amount', 500 ) ); ?>"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Mentes ezen kor alatt (év)', 'liti-booking-lite' ); ?></label><input type="number" name="ifa_exempt_age" value="<?php echo (int) ( $s['ifa_exempt_age'] ?? 18 ); ?>" min="0"></div>
			</div>

			<h2><?php esc_html_e( 'Kedvezmények', 'liti-booking-lite' ); ?></h2>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Gyerekár-sávok (max_kor:kedvezmény% soronként)', 'liti-booking-lite' ); ?></label><textarea name="child_bands" rows="3" placeholder="2:100&#10;6:50&#10;13:30"><?php echo esc_textarea( trim( $bands ) ); ?></textarea><p class="description"><?php esc_html_e( 'Pl. „2:100” = 2 éves korig ingyenes. Csak személyenkénti ár-módnál érvényesül.', 'liti-booking-lite' ); ?></p></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Hosszú tartózkodás: éjszakától', 'liti-booking-lite' ); ?></label><input type="number" name="longstay_nights" value="<?php echo (int) ( $s['longstay_nights'] ?? 0 ); ?>" min="0"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Kedvezmény (%)', 'liti-booking-lite' ); ?></label><input type="text" name="longstay_percent" value="<?php echo esc_attr( $s['longstay_percent'] ?? 0 ); ?>"></div>
			</div>

			<p class="submit"><button class="button button-primary"><?php esc_html_e( 'Szálláshely mentése', 'liti-booking-lite' ); ?></button></p>
		</form>
	</div>
	<?php
	return;
endif;

// ---- Lista ----
?>
<div class="wrap litibl-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Szállások', 'liti-booking-lite' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-properties&new=property' ) ); ?>" class="page-title-action"><?php esc_html_e( '+ Új szálláshely', 'liti-booking-lite' ); ?></a>

	<?php if ( ! $properties ) : ?>
		<div class="litibl-empty">
			<p><?php esc_html_e( 'Még nincs szálláshelyed.', 'liti-booking-lite' ); ?></p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-wizard' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Beállítási varázsló indítása', 'liti-booking-lite' ); ?></a>
		</div>
	<?php else : ?>
		<div class="litibl-prop-grid">
			<?php foreach ( $properties as $property ) : ?>
				<?php $units = LITIBL_Unit::all( (int) $property['id'] ); ?>
				<div class="litibl-panel">
					<h2><a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-properties&property=' . (int) $property['id'] ) ); ?>"><?php echo esc_html( $property['name'] ); ?></a></h2>
					<p class="litibl-muted"><?php echo esc_html( trim( $property['zip'] . ' ' . $property['city'] . ' ' . $property['address'] ) ?: '—' ); ?></p>
					<p><?php echo count( $units ); ?> <?php esc_html_e( 'szállásegység', 'liti-booking-lite' ); ?></p>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-properties&property=' . (int) $property['id'] ) ); ?>" class="button"><?php esc_html_e( 'Kezelés', 'liti-booking-lite' ); ?></a>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
