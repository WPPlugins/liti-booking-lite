<?php
/**
 * E-mail sablonok + napló.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

global $wpdb;
$tab       = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'templates'; // phpcs:ignore WordPress.Security.NonceVerification
$templates = LITIBL_Emails::templates();
?>
<div class="wrap litibl-wrap">
	<h1><?php esc_html_e( 'E-mailek', 'liti-booking-lite' ); ?></h1>

	<h2 class="nav-tab-wrapper">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-emails&tab=templates' ) ); ?>" class="nav-tab <?php echo 'templates' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Sablonok', 'liti-booking-lite' ); ?></a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-emails&tab=log' ) ); ?>" class="nav-tab <?php echo 'log' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Küldési napló', 'liti-booking-lite' ); ?></a>
	</h2>

	<?php if ( 'templates' === $tab ) : ?>
		<p class="description">
			<?php esc_html_e( 'Használható változók:', 'liti-booking-lite' ); ?>
			<code>{vendeg_nev}</code> <code>{foglalas_kod}</code> <code>{szallas}</code> <code>{egyseg}</code> <code>{erkezes}</code> <code>{tavozas}</code> <code>{ejszakak}</code> <code>{letszam}</code> <code>{teljes_ar}</code> <code>{eloleg}</code> <code>{fizetve}</code> <code>{hatralek}</code> <code>{fizetendo}</code> <code>{fizetesi_hatarido}</code> <code>{checkin}</code> <code>{checkout}</code> <code>{cim}</code> <code>{telefon}</code> <code>{bank_nev}</code> <code>{bank_szamla}</code> <code>{portal_link}</code> <code>{admin_link}</code> <code>{megjegyzes}</code>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
			<input type="hidden" name="action" value="litibl_test_email">
			<?php wp_nonce_field( 'litibl_test_email' ); ?>
			<button class="button"><?php esc_html_e( 'Teszt e-mail küldése magamnak', 'liti-booking-lite' ); ?></button>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="litibl_save_emails">
			<?php wp_nonce_field( 'litibl_save_emails' ); ?>

			<?php foreach ( $templates as $key => $def ) : ?>
				<details class="litibl-panel litibl-tpl" <?php echo in_array( $key, array( 'guest_confirmed' ), true ) ? 'open' : ''; ?>>
					<summary><strong><?php echo esc_html( $def['label'] ); ?></strong> <span class="litibl-muted">(<?php echo 'admin' === $def['to'] ? esc_html__( 'szállásadónak', 'liti-booking-lite' ) : esc_html__( 'vendégnek', 'liti-booking-lite' ); ?>)</span></summary>
					<div class="litibl-f"><label><?php esc_html_e( 'Tárgy', 'liti-booking-lite' ); ?></label><input type="text" name="tpl[<?php echo esc_attr( $key ); ?>][subject]" value="<?php echo esc_attr( $def['subject'] ); ?>" class="large-text"></div>
					<div class="litibl-f"><label><?php esc_html_e( 'Szöveg', 'liti-booking-lite' ); ?></label><textarea name="tpl[<?php echo esc_attr( $key ); ?>][body]" rows="10" class="large-text"><?php echo esc_textarea( $def['body'] ); ?></textarea></div>
				</details>
			<?php endforeach; ?>

			<p class="submit"><button class="button button-primary"><?php esc_html_e( 'Sablonok mentése', 'liti-booking-lite' ); ?></button></p>
		</form>

	<?php else : ?>
		<?php
		$t = litibl_table( 'email_log' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i ORDER BY id DESC LIMIT 200", $t ), ARRAY_A );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Időpont', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Címzett', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Tárgy', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Állapot', 'liti-booking-lite' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row['created_at'] ); ?></td>
					<td><?php echo esc_html( $row['recipient'] ); ?></td>
					<td>
						<?php if ( (int) $row['booking_id'] ) : ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-bookings&booking=' . (int) $row['booking_id'] ) ); ?>"><?php echo esc_html( $row['subject'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $row['subject'] ); ?>
						<?php endif; ?>
					</td>
					<td><?php echo 'sent' === $row['status'] ? '✅' : '⛔ ' . esc_html( $row['error'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $rows ) : ?><tr><td colspan="4"><?php esc_html_e( 'A napló üres.', 'liti-booking-lite' ); ?></td></tr><?php endif; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
