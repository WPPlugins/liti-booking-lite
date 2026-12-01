<?php
/**
 * Beállítások + rendszerállapot.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="wrap litibl-wrap">
	<h1><?php esc_html_e( 'Liti Booking — beállítások', 'liti-booking-lite' ); ?></h1>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="litibl-panel">
		<input type="hidden" name="action" value="litibl_save_settings">
		<?php wp_nonce_field( 'litibl_save_settings' ); ?>

		<h2><?php esc_html_e( 'Foglalás', 'liti-booking-lite' ); ?></h2>
		<div class="litibl-row3">
			<div class="litibl-f"><label><?php esc_html_e( 'Pénznem', 'liti-booking-lite' ); ?></label><input type="text" name="currency" value="<?php echo esc_attr( litibl_setting( 'currency', 'HUF' ) ); ?>" class="litibl-w80"></div>
			<div class="litibl-f"><label><?php esc_html_e( 'Foglalási kód előtagja', 'liti-booking-lite' ); ?></label><input type="text" name="booking_prefix" value="<?php echo esc_attr( litibl_setting( 'booking_prefix', 'LB' ) ); ?>" class="litibl-w80"></div>
			<div class="litibl-f"><label><?php esc_html_e( 'Függő foglalás lejárata (óra)', 'liti-booking-lite' ); ?></label><input type="number" name="hold_hours" value="<?php echo (int) litibl_setting( 'hold_hours', 48 ); ?>" min="0"><p class="description"><?php esc_html_e( '0 = nincs automatikus lejárat.', 'liti-booking-lite' ); ?></p></div>
		</div>
		<label><input type="checkbox" name="auto_confirm" <?php checked( (int) litibl_setting( 'auto_confirm', 0 ), 1 ); ?>> <?php esc_html_e( 'Automatikus megerősítés — a vendégoldali foglalás azonnal „Megerősítve” állapotba kerül', 'liti-booking-lite' ); ?></label>

		<h2><?php esc_html_e( 'Banki átutalás', 'liti-booking-lite' ); ?></h2>
		<div class="litibl-row3">
			<div class="litibl-f"><label><?php esc_html_e( 'Kedvezményezett neve', 'liti-booking-lite' ); ?></label><input type="text" name="bank_owner" value="<?php echo esc_attr( litibl_setting( 'bank_owner', '' ) ); ?>"></div>
			<div class="litibl-f"><label><?php esc_html_e( 'Bank neve', 'liti-booking-lite' ); ?></label><input type="text" name="bank_name" value="<?php echo esc_attr( litibl_setting( 'bank_name', '' ) ); ?>"></div>
			<div class="litibl-f"><label><?php esc_html_e( 'Számlaszám', 'liti-booking-lite' ); ?></label><input type="text" name="bank_account" value="<?php echo esc_attr( litibl_setting( 'bank_account', '' ) ); ?>"></div>
		</div>
		<p class="description"><?php esc_html_e( 'Ha kitöltöd, a rendszer automatikusan elküldi az átutalási adatokat a vendégnek, és a vendégportálon is megjelennek. Az online fizetés (SimplePay, Barion) Pro kiegészítőként érkezik.', 'liti-booking-lite' ); ?></p>

		<h2><?php esc_html_e( 'Fizetési módok a foglalási űrlapon', 'liti-booking-lite' ); ?></h2>
		<?php $litibl_methods = (array) litibl_setting( 'payment_methods', array( 'transfer', 'cash' ) ); ?>
		<?php foreach ( litibl_guest_payment_methods() as $litibl_key => $litibl_label ) : ?>
			<label class="litibl-inline-check"><input type="checkbox" name="payment_methods[]" value="<?php echo esc_attr( $litibl_key ); ?>" <?php checked( in_array( $litibl_key, $litibl_methods, true ) ); ?>> <?php echo esc_html( $litibl_label ); ?></label><br>
		<?php endforeach; ?>
		<p class="description"><?php esc_html_e( 'A vendég ezek közül választ foglaláskor. Ha csak egy van bekapcsolva, nem kell választania.', 'liti-booking-lite' ); ?></p>

		<h2><?php esc_html_e( 'Jogi dokumentumok', 'liti-booking-lite' ); ?></h2>
		<div class="litibl-row3">
			<div class="litibl-f"><label><?php esc_html_e( 'Foglalási és lemondási feltételek (ÁSZF) oldala', 'liti-booking-lite' ); ?></label>
				<?php
				wp_dropdown_pages(
					array(
						'name'              => 'terms_page',
						'selected'          => (int) litibl_setting( 'terms_page', 0 ),
						'show_option_none'  => esc_html__( '— nincs kiválasztva —', 'liti-booking-lite' ),
						'option_none_value' => 0,
					)
				);
				?>
			</div>
			<div class="litibl-f"><label><?php esc_html_e( 'Adatkezelési tájékoztató oldala', 'liti-booking-lite' ); ?></label>
				<?php
				wp_dropdown_pages(
					array(
						'name'              => 'privacy_page',
						'selected'          => (int) litibl_setting( 'privacy_page', (int) get_option( 'wp_page_for_privacy_policy' ) ),
						'show_option_none'  => esc_html__( '— nincs kiválasztva —', 'liti-booking-lite' ),
						'option_none_value' => 0,
					)
				);
				?>
			</div>
		</div>
		<p class="description"><?php esc_html_e( 'A foglalási űrlapon a vendégnek el kell fogadnia ezeket, a feliratok linkként mutatnak a kiválasztott oldalakra. Az elfogadás időpontját a foglalás adatlapja rögzíti.', 'liti-booking-lite' ); ?></p>
		<label><input type="checkbox" name="ask_billing" <?php checked( (int) litibl_setting( 'ask_billing', 1 ), 1 ); ?>> <?php esc_html_e( 'Számlázási adatok bekérése foglaláskor (név, cím, igény esetén cégnév és adószám)', 'liti-booking-lite' ); ?></label>

		<h2><?php esc_html_e( 'E-mail küldés', 'liti-booking-lite' ); ?></h2>
		<div class="litibl-row3">
			<div class="litibl-f"><label><?php esc_html_e( 'Értesítési e-mail (szállásadó)', 'liti-booking-lite' ); ?></label><input type="email" name="admin_email" value="<?php echo esc_attr( litibl_setting( 'admin_email', get_option( 'admin_email' ) ) ); ?>"></div>
			<div class="litibl-f"><label><?php esc_html_e( 'Feladó neve', 'liti-booking-lite' ); ?></label><input type="text" name="from_name" value="<?php echo esc_attr( litibl_setting( 'from_name', '' ) ); ?>"></div>
			<div class="litibl-f"><label><?php esc_html_e( 'Feladó e-mail címe', 'liti-booking-lite' ); ?></label><input type="email" name="from_email" value="<?php echo esc_attr( litibl_setting( 'from_email', '' ) ); ?>"><p class="description"><?php esc_html_e( 'Üresen a WordPress alapértelmezését használja. Megbízható kézbesítéshez SMTP-bővítmény ajánlott.', 'liti-booking-lite' ); ?></p></div>
		</div>
		<div class="litibl-row3">
			<div class="litibl-f"><label><?php esc_html_e( 'Érkezés előtti e-mail (nappal korábban)', 'liti-booking-lite' ); ?></label><input type="number" name="pre_arrival_days" value="<?php echo (int) litibl_setting( 'pre_arrival_days', 3 ); ?>" min="1"></div>
			<div class="litibl-f" style="padding-top:26px"><label><input type="checkbox" name="send_thanks" <?php checked( (int) litibl_setting( 'send_thanks', 1 ), 1 ); ?>> <?php esc_html_e( 'Köszönőlevél távozás után', 'liti-booking-lite' ); ?></label></div>
			<div class="litibl-f"><label><?php esc_html_e( 'Elsődleges szín (foglalási felület, e-mailek)', 'liti-booking-lite' ); ?></label><input type="text" name="primary_color" value="<?php echo esc_attr( litibl_setting( 'primary_color', '#0a7c5c' ) ); ?>" class="litibl-w100" placeholder="#0a7c5c"></div>
		</div>

		<h2><?php esc_html_e( 'Liti Booking hivatkozás', 'liti-booking-lite' ); ?></h2>
		<label><input type="checkbox" name="show_credit" <?php checked( (int) litibl_setting( 'show_credit', 0 ), 1 ); ?>> <?php esc_html_e( 'Kis „Foglalási rendszer: Liti Booking” hivatkozás megjelenítése a foglalási űrlap alján', 'liti-booking-lite' ); ?></label>
		<p class="description"><?php esc_html_e( 'Nem kötelező. Ha bekapcsolod, ezzel támogatod az ingyenes bővítmény fejlesztését.', 'liti-booking-lite' ); ?></p>

		<p class="submit"><button class="button button-primary"><?php esc_html_e( 'Beállítások mentése', 'liti-booking-lite' ); ?></button></p>
	</form>

	<div class="litibl-panel">
		<h2><?php esc_html_e( 'Rendszerállapot', 'liti-booking-lite' ); ?></h2>
		<?php
		global $wpdb;
		$checks   = array();
		$checks[] = array( 'WordPress', get_bloginfo( 'version' ), version_compare( get_bloginfo( 'version' ), '6.2', '>=' ) );
		$checks[] = array( 'PHP', PHP_VERSION, version_compare( PHP_VERSION, '7.4', '>=' ) );
		$tables_ok = true;
		foreach ( array( 'properties', 'units', 'bookings', 'guests', 'rates' ) as $table ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', litibl_table( $table ) ) ) !== litibl_table( $table ) ) {
				$tables_ok = false;
			}
			// phpcs:enable WordPress.DB.DirectDatabaseQuery
		}
		$checks[] = array( __( 'Adatbázistáblák', 'liti-booking-lite' ), $tables_ok ? __( 'rendben', 'liti-booking-lite' ) : __( 'hiányzik — deaktiváld és aktiváld újra a bővítményt', 'liti-booking-lite' ), $tables_ok );
		$cron_ok  = (bool) wp_next_scheduled( 'litibl_cron_hourly' );
		$checks[] = array( __( 'Időzített feladatok', 'liti-booking-lite' ), $cron_ok ? __( 'ütemezve', 'liti-booking-lite' ) : __( 'nincs ütemezve', 'liti-booking-lite' ), $cron_ok );
		$checks[] = array( __( 'WP-Cron', 'liti-booking-lite' ), ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) ? __( 'kikapcsolva — külső cron szükséges', 'liti-booking-lite' ) : __( 'aktív', 'liti-booking-lite' ), ! ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) );
		$page_id  = (int) get_option( 'litibl_booking_page', 0 );
		$page_ok  = $page_id && get_post( $page_id );
		$checks[] = array( __( 'Foglalási oldal', 'liti-booking-lite' ), $page_ok ? get_permalink( $page_id ) : __( 'nincs — használd a [liti_foglalas] shortcode-ot', 'liti-booking-lite' ), (bool) $page_ok );
		$checks[] = array( __( 'SSL', 'liti-booking-lite' ), is_ssl() ? __( 'aktív', 'liti-booking-lite' ) : __( 'nincs — foglalási oldalhoz erősen ajánlott', 'liti-booking-lite' ), is_ssl() );
		$checks[] = array( __( 'Időzóna', 'liti-booking-lite' ), wp_timezone_string(), true );
		?>
		<table class="widefat striped" style="max-width:820px">
			<tbody>
			<?php foreach ( $checks as $check ) : ?>
				<tr><td><?php echo esc_html( $check[0] ); ?></td><td><?php echo esc_html( $check[1] ); ?></td><td><?php echo $check[2] ? '✅' : '⚠️'; ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
