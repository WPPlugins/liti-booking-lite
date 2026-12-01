<?php
/**
 * Modulok.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$disabled = (array) litibl_setting( 'disabled_modules', array() );
?>
<div class="wrap litibl-wrap">
	<h1><?php esc_html_e( 'Modulok', 'liti-booking-lite' ); ?></h1>
	<p class="litibl-sub"><?php esc_html_e( 'A Liti Booking modulárisan épül fel: csak azt kapcsold be, amire a szállásodnak szüksége van — a felület így marad átlátható.', 'liti-booking-lite' ); ?></p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="litibl_modules">
		<?php wp_nonce_field( 'litibl_modules' ); ?>

		<h2><?php esc_html_e( 'Beépített modulok', 'liti-booking-lite' ); ?></h2>
		<div class="litibl-mod-grid">
			<?php foreach ( LITIBL_Modules::built_in() as $key => $module ) : ?>
				<label class="litibl-mod">
					<input type="checkbox" name="modules[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( ! in_array( $key, $disabled, true ) ); ?>>
					<span class="litibl-mod__icon"><?php echo esc_html( $module['icon'] ); ?></span>
					<span class="litibl-mod__body">
						<strong><?php echo esc_html( $module['label'] ); ?></strong>
						<span><?php echo esc_html( $module['desc'] ); ?></span>
					</span>
				</label>
			<?php endforeach; ?>
		</div>
		<p class="submit"><button class="button button-primary"><?php esc_html_e( 'Mentés', 'liti-booking-lite' ); ?></button></p>
	</form>

	<h2><?php esc_html_e( 'Liti Booking Pro kiegészítők', 'liti-booking-lite' ); ?></h2>
	<p class="description"><?php esc_html_e( 'A Liti Booking ingyenes és teljes értékű. Ezek a kiegészítők külön bővítményként érkeznek a liti.hu-ról, és csak azt telepíted, amire szükséged van.', 'liti-booking-lite' ); ?></p>
	<div class="litibl-mod-grid">
		<?php foreach ( LITIBL_Modules::upcoming() as $key => $module ) : ?>
			<div class="litibl-mod litibl-mod--soon">
				<span class="litibl-mod__icon"><?php echo esc_html( $module['icon'] ); ?></span>
				<span class="litibl-mod__body">
					<strong><?php echo esc_html( $module['label'] ); ?></strong>
					<span class="litibl-muted"><?php esc_html_e( 'Hamarosan', 'liti-booking-lite' ); ?></span>
				</span>
			</div>
		<?php endforeach; ?>
	</div>
	<p><a href="https://liti.hu/bovitmenyek/liti-booking?utm_source=liti-booking-lite&amp;utm_medium=plugin&amp;utm_campaign=modulok" target="_blank" rel="noopener" class="button"><?php esc_html_e( 'Kiegészítők a liti.hu-n', 'liti-booking-lite' ); ?></a></p>
</div>
