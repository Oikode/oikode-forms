<?php
/**
 * View: Migration — Assistent für vr-forms-v2 (CPT vrf_form + vrf_*-Tabellen).
 */

namespace Oikode\Forms\Admin;

use Oikode\Forms\Migration\Cf7Migrator;
use Oikode\Forms\Migration\Migrator;

defined( 'ABSPATH' ) || exit;

$report = Migrator::report();
$last   = get_transient( 'okf_mig_report' );
if ( $last ) { delete_transient( 'okf_mig_report' ); }
$any = false;
foreach ( $report as $r ) { if ( $r['available'] ) { $any = true; break; } }

$cf7_report  = Cf7Migrator::report();
$cf7_last    = get_transient( 'okf_cf7_mig_report' );
if ( $cf7_last ) { delete_transient( 'okf_cf7_mig_report' ); }
$cf7_pending = Cf7Migrator::pending_rewrites();
$cf7_active  = function_exists( 'wpcf7' ) || post_type_exists( 'wpcf7_contact_form' );
?>
<?php
$ok_page_title = __( 'Migration', 'oikode-forms' );
$ok_page_desc  = __( 'Import forms, entries and mail log from the old vr-forms-v2 plugin. The import is idempotent — running it again only picks up rows that are not migrated yet.', 'oikode-forms' );
?>

<?php if ( $last ) : ?>
	<div class="ok-card">
		<h3><?php esc_html_e( 'Last migration result', 'oikode-forms' ); ?></h3>
		<table class="ok-table">
			<thead><tr><th><?php esc_html_e( 'Entity', 'oikode-forms' ); ?></th><th><?php esc_html_e( 'Migrated', 'oikode-forms' ); ?></th><th><?php esc_html_e( 'Linked existing', 'oikode-forms' ); ?></th><th><?php esc_html_e( 'Skipped', 'oikode-forms' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $last as $key => $r ) : ?>
				<tr>
					<td><?php echo esc_html( $key ); ?></td>
					<td><?php echo (int) ( $r['migrated'] ?? 0 ); ?></td>
					<td><?php echo (int) ( $r['linked'] ?? 0 ); ?></td>
					<td><?php echo (int) ( $r['skipped'] ?? 0 ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>

<div class="ok-card ok-card-wide">
	<h3><?php esc_html_e( 'Source: vr-forms-v2', 'oikode-forms' ); ?></h3>
	<?php if ( ! $any ) : ?>
		<p class="ok-empty"><?php esc_html_e( 'No vrf_* data found in this database — nothing to migrate.', 'oikode-forms' ); ?></p>
	<?php else : ?>
	<table class="ok-table">
		<thead><tr>
			<th><?php esc_html_e( 'Entity', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Source', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Rows', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Migrated', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Pending', 'oikode-forms' ); ?></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $report as $r ) : ?>
			<tr>
				<td><strong><?php echo esc_html( $r['label'] ); ?></strong></td>
				<td><code><?php echo esc_html( $r['source'] ); ?></code></td>
				<td><?php echo $r['available'] ? (int) $r['total'] : '—'; ?></td>
				<td><?php echo (int) $r['migrated']; ?></td>
				<td><?php echo $r['available'] ? (int) $r['pending'] : '—'; ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<p class="ok-section-description">
		<?php esc_html_e( 'Notes: forms are recreated as new okf forms with pages/containers/fields converted to the new schema (field IDs are kept so entry data stays readable; newsletter groups are remapped via the oikode-newsletter migration map when present). Entries and the mail log reference the migrated forms. Old plugin data is never modified.', 'oikode-forms' ); ?>
	</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'okf_run_migration' ); ?>
		<input type="hidden" name="action" value="okf_run_migration">
		<button class="ok-btn ok-btn-primary" type="submit"><?php esc_html_e( 'Run migration', 'oikode-forms' ); ?></button>
	</form>
	<?php endif; ?>
</div>

<?php if ( $cf7_report || $cf7_last ) :
	$cf7_imported = 0;
	foreach ( $cf7_report as $r ) { if ( $r['migrated'] ) { $cf7_imported++; } }
	$cf7_all_done = $cf7_report && $cf7_imported === count( $cf7_report );
	$cf7_rewrites_open = ( $cf7_pending['posts'] + $cf7_pending['elementor'] ) > 0;
	?>
<div class="ok-card ok-card-wide">
	<h3><?php esc_html_e( 'Source: Contact Form 7', 'oikode-forms' ); ?></h3>
	<p class="ok-section-description">
		<?php echo $cf7_active
			? esc_html__( 'Contact Form 7 is active. The assistant recreates every CF7 form as an okf form (fields, notification mail, autoresponder), then rewrites [contact-form-7] usages to [okf_form]. Old CF7 forms are kept — you can deactivate CF7 afterwards.', 'oikode-forms' )
			: esc_html__( 'Contact Form 7 forms were found, but the plugin is inactive. The import works anyway — CF7 forms stay untouched.', 'oikode-forms' ); ?>
	</p>

	<?php if ( $cf7_last ) : ?>
	<div class="ok-card" style="margin-bottom:16px;">
		<h3><?php esc_html_e( 'Last step result', 'oikode-forms' ); ?></h3>
		<table class="ok-table">
			<tbody>
			<?php if ( 'rewrite' === $cf7_last['step'] ) : $r = $cf7_last['result']; ?>
				<tr><td><?php esc_html_e( 'Posts rewritten', 'oikode-forms' ); ?></td><td><?php echo (int) ( $r['rewrites']['posts'] ?? 0 ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Elementor pages rewritten', 'oikode-forms' ); ?></td><td><?php echo (int) ( $r['rewrites']['elementor'] ?? 0 ); ?></td></tr>
				<?php if ( ! empty( $r['unmapped'] ) ) : ?>
					<tr><td><?php esc_html_e( 'Unmappable shortcodes', 'oikode-forms' ); ?></td>
						<td><?php foreach ( $r['unmapped'] as $u ) : ?><code><?php echo esc_html( $u ); ?></code> <?php endforeach; ?></td></tr>
				<?php endif; ?>
			<?php else : $r = $cf7_last['result']; ?>
				<tr><td><?php esc_html_e( 'Forms imported', 'oikode-forms' ); ?></td><td><?php echo (int) ( $r['migrated'] ?? 0 ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Already imported (linked)', 'oikode-forms' ); ?></td><td><?php echo (int) ( $r['linked'] ?? 0 ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Skipped', 'oikode-forms' ); ?></td><td><?php echo (int) ( $r['skipped'] ?? 0 ); ?></td></tr>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>

	<h4><?php esc_html_e( 'Step 1 — Import forms', 'oikode-forms' ); ?></h4>
	<table class="ok-table">
		<thead><tr>
			<th><?php esc_html_e( 'CF7 form', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Recipient', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Status', 'oikode-forms' ); ?></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $cf7_report as $r ) : ?>
			<tr>
				<td><strong><?php echo esc_html( $r['title'] ); ?></strong> <code>#<?php echo (int) $r['id']; ?></code>
					<?php if ( ! empty( $r['dup_of'] ) ) : ?>
						<span class="description">(<?php printf( esc_html__( 'identical to #%d', 'oikode-forms' ), (int) $r['dup_of'] ); ?>)</span>
					<?php endif; ?></td>
				<td><?php echo esc_html( $r['recipient'] ); ?></td>
				<td><?php echo $r['migrated']
					? sprintf( /* translators: %d: okf form id */ esc_html__( 'imported → #%d', 'oikode-forms' ), (int) $r['migrated'] )
						. ( ! empty( $r['variant'] ) ? ' · ' . esc_html__( 'recipient variant', 'oikode-forms' ) : '' )
					: esc_html__( 'pending', 'oikode-forms' ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( ! $cf7_all_done ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'okf_run_cf7_migration' ); ?>
		<input type="hidden" name="action" value="okf_run_cf7_migration">
		<input type="hidden" name="cf7_step" value="import">
		<button class="ok-btn ok-btn-primary" type="submit"><?php esc_html_e( 'Import forms', 'oikode-forms' ); ?></button>
	</form>
	<?php endif; ?>

	<h4 style="margin-top:20px;"><?php esc_html_e( 'Step 2 — Rewrite usages', 'oikode-forms' ); ?></h4>
	<p class="ok-section-description">
		<?php printf( esc_html__( 'Pending shortcode rewrites: %d posts, %d Elementor pages (Elementor data is backed up to _elementor_data_pre_okf_cf7 first).', 'oikode-forms' ), (int) $cf7_pending['posts'], (int) $cf7_pending['elementor'] ); ?>
		<?php esc_html_e( 'Check an imported form first — the rewrite is idempotent and can be repeated.', 'oikode-forms' ); ?>
	</p>
	<?php if ( $cf7_rewrites_open ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'okf_run_cf7_migration' ); ?>
		<input type="hidden" name="action" value="okf_run_cf7_migration">
		<input type="hidden" name="cf7_step" value="rewrite">
		<button class="ok-btn ok-btn-primary" type="submit" <?php disabled( ! $cf7_imported ); ?>><?php esc_html_e( 'Rewrite usages', 'oikode-forms' ); ?></button>
	</form>
	<?php endif; ?>

	<h4 style="margin-top:20px;"><?php esc_html_e( 'Step 3 — Finish', 'oikode-forms' ); ?></h4>
	<p class="ok-section-description">
		<?php echo $cf7_all_done && ! $cf7_rewrites_open
			? esc_html__( 'All forms imported and usages rewritten. You can now deactivate Contact Form 7 under Plugins.', 'oikode-forms' )
			: esc_html__( 'After forms are imported and usages rewritten, deactivate Contact Form 7 under Plugins.', 'oikode-forms' ); ?>
	</p>
</div>
<?php endif; ?>
