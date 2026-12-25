<?php
/**
 * View: Einstellungen — Side-Nav mit Sektionen (?section=), Suite-Muster.
 */

namespace Oikode\Forms\Admin;

defined( 'ABSPATH' ) || exit;

$ok_groups = [
	'versand' => __( 'Delivery', 'oikode-forms' ),
	'system'  => __( 'System', 'oikode-forms' ),
];

$ok_sections = [
	'mail'        => [ 'label' => __( 'Mail & SMTP', 'oikode-forms' ),   'group' => 'versand' ],
	'uploads'     => [ 'label' => __( 'Uploads', 'oikode-forms' ),       'group' => 'system' ],
	'datenschutz' => [ 'label' => __( 'Privacy', 'oikode-forms' ),       'group' => 'system' ],
	'daten'       => [ 'label' => __( 'Data', 'oikode-forms' ),          'group' => 'system' ],
];

$ok_section = sanitize_key( $_GET['section'] ?? 'mail' );
if ( ! isset( $ok_sections[ $ok_section ] ) ) {
	$ok_section = 'mail';
}

$ok_sec_url = static function ( string $sec ) {
	return add_query_arg( [ 'page' => Menu::SLUG_SETTINGS, 'section' => $sec ], admin_url( 'admin.php' ) );
};

$ok_render_link = static function ( string $key ) use ( $ok_sections, $ok_section, $ok_sec_url ) {
	$active = $ok_section === $key;
	printf(
		'<a class="ok-nav-sub%s"%s href="%s">%s</a>',
		$active ? ' is-active' : '', $active ? ' aria-current="location"' : '',
		esc_url( $ok_sec_url( $key ) ), esc_html( $ok_sections[ $key ]['label'] )
	);
};
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Settings', 'oikode-forms' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'Mail delivery, uploads, privacy and data.', 'oikode-forms' ); ?></p>
</div>

<?php if ( isset( $_GET['saved'] ) ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Settings saved.', 'oikode-forms' ); ?></p></div>
<?php endif; ?>

<div class="ok-settings-layout">
	<nav class="ok-settings-nav" aria-label="<?php esc_attr_e( 'Settings sections', 'oikode-forms' ); ?>">
		<?php foreach ( $ok_groups as $gkey => $glabel ) : ?>
			<div class="ok-nav-group"><?php echo esc_html( $glabel ); ?></div>
			<?php foreach ( $ok_sections as $key => $sec ) : ?>
				<?php if ( $gkey === $sec['group'] ) { $ok_render_link( $key ); } ?>
			<?php endforeach; ?>
		<?php endforeach; ?>
	</nav>

	<div class="ok-settings-content">
		<?php require __DIR__ . '/settings-' . $ok_section . '.php'; ?>
	</div>
</div>
