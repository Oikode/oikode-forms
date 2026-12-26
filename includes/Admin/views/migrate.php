<?php
/**
 * View: Migration — Assistent für vr-forms-v2 (CPT vrf_form + vrf_*-Tabellen).
 */

namespace Oikode\Forms\Admin;

use Oikode\Forms\Migration\Migrator;

defined( 'ABSPATH' ) || exit;

$report = Migrator::report();
$last   = get_transient( 'okf_mig_report' );
if ( $last ) { delete_transient( 'okf_mig_report' ); }
$any = false;
foreach ( $report as $r ) { if ( $r['available'] ) { $any = true; break; } }
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Migration', 'oikode-forms' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'Import forms, entries and mail log from the old vr-forms-v2 plugin. The import is idempotent — running it again only picks up rows that are not migrated yet.', 'oikode-forms' ); ?></p>
</div>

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
