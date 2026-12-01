<?php
/**
 * Vendégek.
 *
 * @package Liti_Booking_Lite
 */

defined( 'ABSPATH' ) || exit;

// A nézetet a LITIBL_Admin::view() metódus tölti be, ezért az itt létrehozott változók helyiek, nem globálisak.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

global $wpdb;
// phpcs:disable WordPress.Security.NonceVerification
$guest_id = isset( $_GET['guest'] ) ? (int) $_GET['guest'] : 0;
$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
// phpcs:enable WordPress.Security.NonceVerification

if ( $guest_id ) :
	$guest = LITIBL_Guest::get( $guest_id );
	if ( ! $guest ) {
		echo '<div class="wrap"><p>' . esc_html__( 'A vendég nem található.', 'liti-booking-lite' ) . '</p></div>';
		return;
	}
	$stats    = LITIBL_Guest::stats( $guest_id );
	$bookings = LITIBL_Booking::query( array( 'search' => $guest['email'] ?: $guest['name'], 'limit' => 50 ) );
	?>
	<div class="wrap litibl-wrap">
		<h1 class="wp-heading-inline"><?php echo esc_html( $guest['name'] ); ?>
			<?php if ( (int) $guest['vip'] ) : ?><span class="litibl-badge" style="background:#f5e6c4;color:#8a6d1a">VIP</span><?php endif; ?>
			<?php if ( (int) $guest['blacklist'] ) : ?><span class="litibl-badge" style="background:#f5c4c4;color:#8a1a1a"><?php esc_html_e( 'Tiltólistán', 'liti-booking-lite' ); ?></span><?php endif; ?>
		</h1>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-guests' ) ); ?>" class="page-title-action">← <?php esc_html_e( 'Vendégek', 'liti-booking-lite' ); ?></a>

		<div class="litibl-cards litibl-stat-grid">
			<div class="litibl-stat"><strong><?php echo (int) $stats['cnt']; ?></strong><span><?php esc_html_e( 'foglalás', 'liti-booking-lite' ); ?></span></div>
			<div class="litibl-stat"><strong><?php echo esc_html( litibl_price( $stats['spent'] ) ); ?></strong><span><?php esc_html_e( 'elköltött összeg', 'liti-booking-lite' ); ?></span></div>
			<div class="litibl-stat"><strong><?php echo esc_html( number_format_i18n( (float) $stats['avg_nights'], 1 ) ); ?></strong><span><?php esc_html_e( 'átlagos éjszaka', 'liti-booking-lite' ); ?></span></div>
			<div class="litibl-stat"><strong><?php echo esc_html( $stats['last_visit'] ? litibl_hu_date( $stats['last_visit'] ) : '—' ); ?></strong><span><?php esc_html_e( 'utolsó látogatás', 'liti-booking-lite' ); ?></span></div>
		</div>

		<div class="litibl-detail-grid">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="litibl-panel">
				<input type="hidden" name="action" value="litibl_save_guest">
				<input type="hidden" name="id" value="<?php echo (int) $guest_id; ?>">
				<?php wp_nonce_field( 'litibl_save_guest' ); ?>
				<h2><?php esc_html_e( 'Adatok', 'liti-booking-lite' ); ?></h2>
				<div class="litibl-f"><label><?php esc_html_e( 'Név', 'liti-booking-lite' ); ?></label><input type="text" name="name" value="<?php echo esc_attr( $guest['name'] ); ?>"></div>
				<div class="litibl-row2">
					<div class="litibl-f"><label><?php esc_html_e( 'E-mail', 'liti-booking-lite' ); ?></label><input type="email" name="email" value="<?php echo esc_attr( $guest['email'] ); ?>"></div>
					<div class="litibl-f"><label><?php esc_html_e( 'Telefon', 'liti-booking-lite' ); ?></label><input type="text" name="phone" value="<?php echo esc_attr( $guest['phone'] ); ?>"></div>
				</div>
				<div class="litibl-f"><label><?php esc_html_e( 'Belső megjegyzés (allergia, kérések — csak megfelelő hozzájárulással tárolj érzékeny adatot)', 'liti-booking-lite' ); ?></label><textarea name="note" rows="3"><?php echo esc_textarea( $guest['note'] ); ?></textarea></div>
				<label><input type="checkbox" name="vip" <?php checked( (int) $guest['vip'], 1 ); ?>> <?php esc_html_e( 'Törzsvendég / VIP', 'liti-booking-lite' ); ?></label><br>
				<label><input type="checkbox" name="blacklist" <?php checked( (int) $guest['blacklist'], 1 ); ?>> <?php esc_html_e( 'Tiltólista', 'liti-booking-lite' ); ?></label><br>
				<label><input type="checkbox" name="marketing_ok" <?php checked( (int) $guest['marketing_ok'], 1 ); ?>> <?php esc_html_e( 'Marketing-hozzájárulás', 'liti-booking-lite' ); ?></label>
				<p class="submit"><button class="button button-primary"><?php esc_html_e( 'Mentés', 'liti-booking-lite' ); ?></button></p>
			</form>

			<div class="litibl-panel">
				<h2><?php esc_html_e( 'Foglalásai', 'liti-booking-lite' ); ?></h2>
				<table class="widefat striped">
					<tbody>
					<?php foreach ( $bookings['rows'] as $row ) : ?>
						<tr>
							<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-bookings&booking=' . (int) $row['id'] ) ); ?>"><?php echo esc_html( $row['code'] ); ?></a></td>
							<td><?php echo esc_html( litibl_hu_date( $row['date_from'] ) . ' → ' . litibl_hu_date( $row['date_to'] ) ); ?></td>
							<td><?php echo esc_html( litibl_price( $row['total'], $row['currency'] ) ); ?></td>
							<td><?php echo litibl_status_badge( $row['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
	<?php
	return;
endif;

$litibl_guests_table = litibl_table( 'guests' );
$litibl_guests_like  = '%' . $wpdb->esc_like( (string) $search ) . '%';
// Rögzített lekérdezés: üres keresésnél a feltétel maga kapcsolja ki a szűrést.
// phpcs:disable WordPress.DB.DirectDatabaseQuery
$guests = (array) $wpdb->get_results(
	$wpdb->prepare(
		"SELECT * FROM %i WHERE ( %s = '' OR name LIKE %s OR email LIKE %s OR phone LIKE %s ) ORDER BY id DESC LIMIT 200",
		$litibl_guests_table,
		(string) $search,
		$litibl_guests_like,
		$litibl_guests_like,
		$litibl_guests_like
	),
	ARRAY_A
);
// phpcs:enable WordPress.DB.DirectDatabaseQuery
?>
<div class="wrap litibl-wrap">
	<h1><?php esc_html_e( 'Vendégek', 'liti-booking-lite' ); ?></h1>
	<form method="get" class="litibl-filterbar">
		<input type="hidden" name="page" value="litibl-guests">
		<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Keresés név, e-mail, telefon…', 'liti-booking-lite' ); ?>">
		<button class="button"><?php esc_html_e( 'Keresés', 'liti-booking-lite' ); ?></button>
	</form>
	<table class="widefat striped">
		<thead><tr><th><?php esc_html_e( 'Név', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'E-mail', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Telefon', 'liti-booking-lite' ); ?></th><th><?php esc_html_e( 'Jelölések', 'liti-booking-lite' ); ?></th></tr></thead>
		<tbody>
		<?php foreach ( $guests as $guest ) : ?>
			<tr>
				<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=litibl-guests&guest=' . (int) $guest['id'] ) ); ?>"><strong><?php echo esc_html( $guest['name'] ?: '—' ); ?></strong></a></td>
				<td><?php echo esc_html( $guest['email'] ); ?></td>
				<td><?php echo esc_html( $guest['phone'] ); ?></td>
				<td>
					<?php if ( (int) $guest['vip'] ) : ?>⭐<?php endif; ?>
					<?php if ( (int) $guest['blacklist'] ) : ?>🚫<?php endif; ?>
					<?php if ( (int) $guest['marketing_ok'] ) : ?>📧<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		<?php if ( ! $guests ) : ?><tr><td colspan="4"><?php esc_html_e( 'Még nincs vendég.', 'liti-booking-lite' ); ?></td></tr><?php endif; ?>
		</tbody>
	</table>
</div>
