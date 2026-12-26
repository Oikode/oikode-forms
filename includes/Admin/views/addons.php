<?php
/** View: Addons + weitere Oikode-Plugins (Plugin-Listen-Optik). */

namespace Oikode\Forms\Admin;

defined( 'ABSPATH' ) || exit;

$ad = Addons::instance();

$okf_row = function ( string $key, array $a ) use ( $ad ) {
	$status = $ad->status( $key );
	$name   = $ad->display_name( $key );
	$ver    = $ad->installed_version( $key );
	?>
	<tr class="<?php echo 'active' === $status ? 'active' : 'inactive'; ?>">
		<td class="plugin-title column-primary">
			<strong><?php echo esc_html( $name ); ?></strong>
			<?php if ( '' !== $ver ) : ?><span class="ok-muted"> v<?php echo esc_html( $ver ); ?></span><?php endif; ?>
			<div class="row-actions visible">
				<?php if ( 'missing' === $status && ! empty( $a['zip'] ) ) : ?>
					<span class="activate"><a href="<?php echo esc_url( $ad->action_url( $key, 'install' ) ); ?>"><?php esc_html_e( 'Install &amp; activate', 'oikode-forms' ); ?></a></span> |
				<?php elseif ( 'inactive' === $status ) : ?>
					<span class="activate"><a href="<?php echo esc_url( $ad->action_url( $key, 'activate' ) ); ?>"><?php esc_html_e( 'Activate', 'oikode-forms' ); ?></a></span> |
					<span class="delete"><a href="<?php echo esc_url( $ad->action_url( $key, 'delete' ) ); ?>" class="delete" onclick="return confirm('<?php echo esc_js( sprintf( __( 'Really delete %s?', 'oikode-forms' ), $name ) ); ?>');"><?php esc_html_e( 'Delete', 'oikode-forms' ); ?></a></span> |
				<?php else : ?>
					<span class="deactivate"><a href="<?php echo esc_url( $ad->action_url( $key, 'deactivate' ) ); ?>"><?php esc_html_e( 'Deactivate', 'oikode-forms' ); ?></a></span> |
				<?php endif; ?>
				<span class="github"><a href="<?php echo esc_url( 'https://github.com/Oikode/' . ( $a['name'] ?? $key ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'GitHub', 'oikode-forms' ); ?></a></span>
			</div>
		</td>
		<td class="column-description desc">
			<div class="plugin-description"><p><?php echo esc_html( $a['desc'] ?? Addons::description( $key ) ); ?></p></div>
		</td>
	</tr>
	<?php
};

/** Familien-Plugin als Karte: Titel + Status-Badge, Beschreibung, Integrationen, Aktionen. */
$okf_card = function ( string $key, array $a ) use ( $ad ) {
	$status = $ad->status( $key );
	$name   = $ad->display_name( $key );
	$ver    = $ad->installed_version( $key );
	$ints   = Addons::family_integrations( $key );
	$badge  = [
		'active'   => [ 'ok-badge-active', __( 'Active', 'oikode-forms' ) ],
		'inactive' => [ 'ok-badge-inactive', __( 'Installed, inactive', 'oikode-forms' ) ],
		'missing'  => [ 'ok-badge-missing', __( 'Not installed', 'oikode-forms' ) ],
	][ $status ] ?? [ 'ok-badge-missing', $status ];
	?>
	<div class="ok-addon-card<?php echo 'active' === $status ? '' : ' is-off'; ?>">
		<div class="ok-addon-head">
			<strong><?php echo esc_html( $name ); ?></strong>
			<?php if ( '' !== $ver ) : ?><span class="ok-muted"> v<?php echo esc_html( $ver ); ?></span><?php endif; ?>
			<span class="ok-addon-badge <?php echo esc_attr( $badge[0] ); ?>"><?php echo esc_html( $badge[1] ); ?></span>
		</div>
		<p class="ok-addon-desc"><?php echo esc_html( $a['desc'] ?? Addons::description( $key ) ); ?></p>
		<?php if ( $ints ) : ?>
			<div class="ok-addon-int">
				<span class="ok-addon-int-label"><?php esc_html_e( 'Integrations', 'oikode-forms' ); ?></span>
				<ul>
					<?php foreach ( $ints as $i ) : ?><li><?php echo esc_html( $i ); ?></li><?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<div class="ok-addon-actions">
			<?php if ( 'missing' === $status && ! empty( $a['zip'] ) ) : ?>
				<a class="ok-button" href="<?php echo esc_url( $ad->action_url( $key, 'install' ) ); ?>"><?php esc_html_e( 'Install &amp; activate', 'oikode-forms' ); ?></a>
			<?php elseif ( 'inactive' === $status ) : ?>
				<a class="ok-button" href="<?php echo esc_url( $ad->action_url( $key, 'activate' ) ); ?>"><?php esc_html_e( 'Activate', 'oikode-forms' ); ?></a>
				<a class="ok-button ok-button-danger" href="<?php echo esc_url( $ad->action_url( $key, 'delete' ) ); ?>" onclick="return confirm('<?php echo esc_js( sprintf( __( 'Really delete %s?', 'oikode-forms' ), $name ) ); ?>');"><?php esc_html_e( 'Delete', 'oikode-forms' ); ?></a>
			<?php else : ?>
				<a class="ok-button ok-button-secondary" href="<?php echo esc_url( $ad->action_url( $key, 'deactivate' ) ); ?>"><?php esc_html_e( 'Deactivate', 'oikode-forms' ); ?></a>
			<?php endif; ?>
			<a class="ok-muted" href="<?php echo esc_url( 'https://github.com/Oikode/' . ( $a['name'] ?? $key ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'GitHub', 'oikode-forms' ); ?></a>
		</div>
	</div>
	<?php
};
?>

<?php
$ok_page_title = __( 'Addons', 'oikode-forms' );
$ok_page_desc  = __( 'Optional extensions for oikode-forms and other Oikode plugins.', 'oikode-forms' );
?>

<?php if ( isset( $_GET['okf_addon_err'] ) ) : ?>
	<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'Installation failed – please upload the release ZIP manually via Plugins → Add New → “Upload Plugin”.', 'oikode-forms' ); ?></p></div>
<?php endif; ?>

<div class="ok-card">
	<h3><?php esc_html_e( 'Addons for oikode-forms', 'oikode-forms' ); ?></h3>
	<table class="wp-list-table widefat plugins">
		<tbody>
		<?php foreach ( Addons::ADDONS as $key => $a ) : $okf_row( $key, $a ); endforeach; ?>
		</tbody>
	</table>
</div>

<div class="ok-card">
	<h3><?php esc_html_e( 'More Oikode plugins', 'oikode-forms' ); ?></h3>
	<div class="ok-addon-grid">
		<?php foreach ( Addons::FAMILY as $key => $a ) :
			if ( ! empty( $a['self'] ) ) { continue; }
			if ( isset( $a['listed'] ) && ! $a['listed'] && 'missing' === $ad->status( $key ) ) { continue; }
			$okf_card( $key, $a );
		endforeach; ?>
	</div>
</div>
