<?php
/**
 * Beállítási varázsló.
 *
 * @package Liti_Booking_Lite
 * @var int $step
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$steps       = LITIBL_Wizard::steps();
$property_id = (int) get_option( 'litibl_wizard_property', 0 );
$unit_id     = (int) get_option( 'litibl_wizard_unit', 0 );
$property    = $property_id ? LITIBL_Property::get( $property_id ) : null;
$unit        = $unit_id ? LITIBL_Unit::get( $unit_id ) : null;
?>
<div class="wrap litibl-wrap litibl-wizard">
	<h1><?php esc_html_e( 'Liti Booking — beállítási varázsló', 'liti-booking-lite' ); ?></h1>

	<div class="litibl-wiz-steps">
		<?php foreach ( $steps as $num => $label ) : ?>
			<span class="litibl-wiz-step <?php echo $num === $step ? 'on' : ( $num < $step ? 'done' : '' ); ?>"><i><?php echo $num < $step ? '✓' : (int) $num; ?></i> <?php echo esc_html( $label ); ?></span>
		<?php endforeach; ?>
	</div>

	<div class="litibl-panel litibl-wiz-panel">
	<?php if ( 1 === $step ) : ?>
		<h2><?php esc_html_e( 'Szálláshely adatai', 'liti-booking-lite' ); ?></h2>
		<p class="litibl-muted"><?php esc_html_e( 'Ezek jelennek meg a visszaigazoló e-mailekben és a vendégportálon. Bármit kihagyhatsz — később is kitöltheted.', 'liti-booking-lite' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="litibl_wizard"><input type="hidden" name="step" value="1">
			<?php wp_nonce_field( 'litibl_wizard' ); ?>
			<div class="litibl-row2">
				<div class="litibl-f"><label><?php esc_html_e( 'Szálláshely neve *', 'liti-booking-lite' ); ?></label><input type="text" name="name" required value="<?php echo esc_attr( $property['name'] ?? '' ); ?>" placeholder="pl. Levendula Vendégház"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Típus', 'liti-booking-lite' ); ?></label>
					<select name="type">
						<option value="vendeghaz"><?php esc_html_e( 'Vendégház', 'liti-booking-lite' ); ?></option>
						<option value="apartman"><?php esc_html_e( 'Apartman(ok)', 'liti-booking-lite' ); ?></option>
						<option value="panzio"><?php esc_html_e( 'Panzió', 'liti-booking-lite' ); ?></option>
						<option value="nyaralo"><?php esc_html_e( 'Nyaraló', 'liti-booking-lite' ); ?></option>
						<option value="kemping"><?php esc_html_e( 'Kemping', 'liti-booking-lite' ); ?></option>
					</select>
				</div>
			</div>
			<div class="litibl-row2">
				<div class="litibl-f"><label><?php esc_html_e( 'Település', 'liti-booking-lite' ); ?></label><input type="text" name="city" value="<?php echo esc_attr( $property['city'] ?? '' ); ?>"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Cím', 'liti-booking-lite' ); ?></label><input type="text" name="address" value="<?php echo esc_attr( $property['address'] ?? '' ); ?>"></div>
			</div>
			<div class="litibl-row2">
				<div class="litibl-f"><label><?php esc_html_e( 'Telefonszám', 'liti-booking-lite' ); ?></label><input type="text" name="phone" value="<?php echo esc_attr( $property['phone'] ?? '' ); ?>"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'E-mail', 'liti-booking-lite' ); ?></label><input type="email" name="email" value="<?php echo esc_attr( $property['email'] ?? get_option( 'admin_email' ) ); ?>"></div>
			</div>
			<div class="litibl-row2">
				<div class="litibl-f"><label><?php esc_html_e( 'Bejelentkezés ettől', 'liti-booking-lite' ); ?></label><input type="text" name="checkin_time" value="<?php echo esc_attr( $property['checkin_time'] ?? '14:00' ); ?>"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Kijelentkezés eddig', 'liti-booking-lite' ); ?></label><input type="text" name="checkout_time" value="<?php echo esc_attr( $property['checkout_time'] ?? '10:00' ); ?>"></div>
			</div>
			<button class="button button-primary button-hero"><?php esc_html_e( 'Tovább →', 'liti-booking-lite' ); ?></button>
		</form>

	<?php elseif ( 2 === $step ) : ?>
		<h2><?php esc_html_e( 'Első szállásegység', 'liti-booking-lite' ); ?></h2>
		<p class="litibl-muted"><?php esc_html_e( 'Ez lehet egy apartman, egy szobatípus vagy akár a teljes ház. Több egységet később bármikor hozzáadhatsz.', 'liti-booking-lite' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="litibl_wizard"><input type="hidden" name="step" value="2">
			<?php wp_nonce_field( 'litibl_wizard' ); ?>
			<div class="litibl-row2">
				<div class="litibl-f"><label><?php esc_html_e( 'Név *', 'liti-booking-lite' ); ?></label><input type="text" name="name" required value="<?php echo esc_attr( $unit['name'] ?? '' ); ?>" placeholder="pl. Levendula apartman"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Típus', 'liti-booking-lite' ); ?></label>
					<select name="type"><?php foreach ( litibl_unit_types() as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select>
				</div>
			</div>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Hány ilyen egységed van?', 'liti-booking-lite' ); ?></label><input type="number" name="quantity" value="1" min="1"><p class="description"><?php esc_html_e( 'Pl. 4 db azonos kétágyas szoba esetén: 4.', 'liti-booking-lite' ); ?></p></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Felnőttek max.', 'liti-booking-lite' ); ?></label><input type="number" name="max_adults" value="2" min="1"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Gyermekek max.', 'liti-booking-lite' ); ?></label><input type="number" name="max_children" value="2" min="0"></div>
			</div>
			<button class="button button-primary button-hero"><?php esc_html_e( 'Tovább →', 'liti-booking-lite' ); ?></button>
		</form>

	<?php elseif ( 3 === $step ) : ?>
		<h2><?php esc_html_e( 'Árak', 'liti-booking-lite' ); ?></h2>
		<p class="litibl-muted"><?php esc_html_e( 'Az alapár érvényes minden éjszakára — a szezonok felülírják. Bonyolultabb árazást (hétvégi ár, gyerekárak, kedvezmények) az Árak menüben állíthatsz be.', 'liti-booking-lite' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="litibl_wizard"><input type="hidden" name="step" value="3">
			<?php wp_nonce_field( 'litibl_wizard' ); ?>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Alapár / éj (Ft) *', 'liti-booking-lite' ); ?></label><input type="text" name="base_price" required placeholder="25000"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Takarítási díj / foglalás', 'liti-booking-lite' ); ?></label><input type="text" name="cleaning_fee" placeholder="0"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Minimum éjszaka', 'liti-booking-lite' ); ?></label><input type="number" name="min_nights" value="1" min="1"></div>
			</div>
			<h3><?php esc_html_e( 'Főszezon (nem kötelező)', 'liti-booking-lite' ); ?></h3>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Szezon kezdete', 'liti-booking-lite' ); ?></label><input type="date" name="season_from"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Szezon vége', 'liti-booking-lite' ); ?></label><input type="date" name="season_to"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Szezonár / éj', 'liti-booking-lite' ); ?></label><input type="text" name="season_price" placeholder="32000"></div>
			</div>
			<button class="button button-primary button-hero"><?php esc_html_e( 'Tovább →', 'liti-booking-lite' ); ?></button>
		</form>

	<?php elseif ( 4 === $step ) : ?>
		<h2><?php esc_html_e( 'Szabályok és idegenforgalmi adó', 'liti-booking-lite' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="litibl_wizard"><input type="hidden" name="step" value="4">
			<?php wp_nonce_field( 'litibl_wizard' ); ?>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'IFA módja', 'liti-booking-lite' ); ?></label>
					<select name="ifa_mode">
						<option value="fix"><?php esc_html_e( 'Fix összeg / fő / éj', 'liti-booking-lite' ); ?></option>
						<option value="percent"><?php esc_html_e( 'Szállásdíj százaléka', 'liti-booking-lite' ); ?></option>
						<option value="none"><?php esc_html_e( 'Nincs IFA', 'liti-booking-lite' ); ?></option>
					</select>
				</div>
				<div class="litibl-f"><label><?php esc_html_e( 'IFA összege / százaléka', 'liti-booking-lite' ); ?></label><input type="text" name="ifa_amount" value="500"><p class="description"><?php esc_html_e( 'A településed rendelete szerint.', 'liti-booking-lite' ); ?></p></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Mentes ezen kor alatt', 'liti-booking-lite' ); ?></label><input type="number" name="ifa_exempt_age" value="18" min="0"></div>
			</div>
			<div class="litibl-row2">
				<div class="litibl-f"><label><input type="checkbox" name="auto_confirm"> <?php esc_html_e( 'A foglalások automatikus megerősítése', 'liti-booking-lite' ); ?></label><p class="description"><?php esc_html_e( 'Kikapcsolva minden foglalást te hagysz jóvá.', 'liti-booking-lite' ); ?></p></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Függő foglalás lejárata (óra)', 'liti-booking-lite' ); ?></label><input type="number" name="hold_hours" value="48" min="0"></div>
			</div>
			<button class="button button-primary button-hero"><?php esc_html_e( 'Tovább →', 'liti-booking-lite' ); ?></button>
		</form>

	<?php elseif ( 5 === $step ) : ?>
		<h2><?php esc_html_e( 'Fizetés és értesítések', 'liti-booking-lite' ); ?></h2>
		<p class="litibl-muted"><?php esc_html_e( 'Add meg az átutalási adataidat — a rendszer automatikusan elküldi a vendégnek a közleménnyel együtt. Az online bankkártyás fizetés (SimplePay, Barion) Pro kiegészítőként érkezik.', 'liti-booking-lite' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="litibl_wizard"><input type="hidden" name="step" value="5">
			<?php wp_nonce_field( 'litibl_wizard' ); ?>
			<div class="litibl-row3">
				<div class="litibl-f"><label><?php esc_html_e( 'Kedvezményezett neve', 'liti-booking-lite' ); ?></label><input type="text" name="bank_owner"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Számlaszám', 'liti-booking-lite' ); ?></label><input type="text" name="bank_account"></div>
				<div class="litibl-f"><label><?php esc_html_e( 'Értesítési e-mail címed', 'liti-booking-lite' ); ?></label><input type="email" name="admin_email" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"></div>
			</div>
			<button class="button button-primary button-hero"><?php esc_html_e( 'Tovább →', 'liti-booking-lite' ); ?></button>
		</form>

	<?php elseif ( 6 === $step ) : ?>
		<h2><?php esc_html_e( 'Foglalási oldal', 'liti-booking-lite' ); ?></h2>
		<p class="litibl-muted"><?php esc_html_e( 'Létrehozunk egy „Foglalás” oldalt a foglalási felülettel. Ha inkább magad tennéd ki, a [liti_foglalas] shortcode bármely oldalon működik.', 'liti-booking-lite' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="litibl_wizard"><input type="hidden" name="step" value="6">
			<?php wp_nonce_field( 'litibl_wizard' ); ?>
			<label><input type="checkbox" name="create_page" value="1" checked> <?php esc_html_e( '„Foglalás” oldal automatikus létrehozása', 'liti-booking-lite' ); ?></label><br>
			<label><input type="checkbox" name="show_credit" value="1"> <?php esc_html_e( 'Kis „Foglalási rendszer: Liti Booking” hivatkozás a foglalási űrlap alján (nem kötelező, ezzel az ingyenes bővítmény fejlesztését támogatod)', 'liti-booking-lite' ); ?></label>
			<p><button class="button button-primary button-hero"><?php esc_html_e( 'Befejezés →', 'liti-booking-lite' ); ?></button></p>
		</form>

	<?php else : ?>
		<h2>🎉 <?php esc_html_e( 'Kész! A szállásod foglalható.', 'liti-booking-lite' ); ?></h2>
		<?php $page_id = (int) get_option( 'litibl_booking_page', 0 ); ?>
		<ul class="litibl-done-list">
			<li>✅ <?php esc_html_e( 'Szálláshely és szállásegység létrehozva', 'liti-booking-lite' ); ?></li>
			<li>✅ <?php esc_html_e( 'Árak és foglalási szabályok beállítva', 'liti-booking-lite' ); ?></li>
			<li>✅ <?php esc_html_e( 'Magyar e-mail sablonok készen állnak', 'liti-booking-lite' ); ?></li>
			<?php if ( $page_id && get_post( $page_id ) ) : ?>
				<li>✅ <?php esc_html_e( 'Foglalási oldal:', 'liti-booking-lite' ); ?> <a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_url( get_permalink( $page_id ) ); ?></a></li>
			<?php endif; ?>
		</ul>
		<h3><?php esc_html_e( 'Javasolt következő lépések', 'liti-booking-lite' ); ?></h3>
		<ol>
			<li><?php esc_html_e( 'Végezz egy tesztfoglalást a foglalási oldalon, és nézd meg az e-maileket.', 'liti-booking-lite' ); ?></li>
			<li><?php esc_html_e( 'Kösd be a Booking.com / Airbnb naptáradat a szállásegység szerkesztőjében (iCal).', 'liti-booking-lite' ); ?></li>
			<li><?php esc_html_e( 'Állíts be extra szolgáltatásokat és szezonárakat az Árak menüben.', 'liti-booking-lite' ); ?></li>
		</ol>
		<p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-calendar' ) ); ?>"><?php esc_html_e( 'Irány a naptár →', 'liti-booking-lite' ); ?></a>
			<?php if ( $page_id && get_post( $page_id ) ) : ?>
				<a class="button button-hero" href="<?php echo esc_url( get_permalink( $page_id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Foglalási oldal megnyitása', 'liti-booking-lite' ); ?></a>
			<?php endif; ?>
		</p>
	<?php endif; ?>
	</div>
</div>
