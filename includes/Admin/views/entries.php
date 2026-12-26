<?php
/**
 * View: Einträge — Liste (?form_id=) oder Detail (?entry=).
 */

namespace Oikode\Forms\Admin;

use Oikode\Forms\Domain\FieldRegistry;
use Oikode\Forms\Domain\FormSchema;
use Oikode\Forms\Storage\EntryRepository;
use Oikode\Forms\Storage\FormRepository;

defined( 'ABSPATH' ) || exit;

$entry_id = absint( $_GET['entry'] ?? 0 );

/* ---------- Detail ---------- */
if ( $entry_id ) {
	$e    = EntryRepository::get( $entry_id );
	$form = $e ? FormRepository::get( (int) $e['form_id'] ) : null;
	if ( ! $e ) {
		echo '<div class="ok-notice ok-notice-error"><p>' . esc_html__( 'Entry not found.', 'oikode-forms' ) . '</p></div>';
		return;
	}
	$fields = [];
	if ( $form ) {
		foreach ( FormSchema::input_fields( $form['schema'] ) as $f ) {
			$fields[ $f['name'] ] = $f;
		}
	}
	?>
	<div class="ok-section-header">
		<h2><?php echo esc_html( sprintf( /* translators: %1$d entry number, %2$s form title */ __( 'Entry #%1$d — %2$s', 'oikode-forms' ), (int) $e['entry_number'], $form['title'] ?? '' ) ); ?></h2>
		<p class="ok-section-description">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_ENTRIES . ( $form ? '&form_id=' . (int) $form['id'] : '' ) ) ); ?>">&larr; <?php esc_html_e( 'Back to entries', 'oikode-forms' ); ?></a>
		</p>
	</div>

	<div class="ok-card">
		<table class="ok-table">
			<tbody>
			<?php foreach ( $e['entry_data'] as $name => $val ) :
				$f    = $fields[ $name ] ?? null;
				$type = $f ? FieldRegistry::get( $f['type'] ) : null;
				$out  = $f && $type ? $type->format( $f, $val ) : ( is_array( $val ) ? wp_json_encode( $val ) : (string) $val );
				?>
				<tr>
					<th scope="row" style="width:30%"><?php echo esc_html( $f['label'] ?? $name ); ?></th>
					<td><?php echo nl2br( esc_html( $out ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			<tr><th scope="row"><?php esc_html_e( 'Date', 'oikode-forms' ); ?></th><td><?php echo esc_html( $e['created_at'] ); ?></td></tr>
			<?php if ( ! empty( $e['ip'] ) ) : ?><tr><th scope="row">IP</th><td><?php echo esc_html( $e['ip'] ); ?></td></tr><?php endif; ?>
			</tbody>
		</table>
		<p>
			<?php foreach ( [ 'new' => __( 'Mark new', 'oikode-forms' ), 'read' => __( 'Mark read', 'oikode-forms' ), 'archived' => __( 'Archive', 'oikode-forms' ) ] as $st => $lbl ) : ?>
				<a class="ok-button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=okf_entry_status&id=' . (int) $e['id'] . '&to=' . $st ), 'okf_entry_status' ) ); ?>"><?php echo esc_html( $lbl ); ?></a>
			<?php endforeach; ?>
			<a class="ok-button ok-button-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=okf_delete_entry&id=' . (int) $e['id'] ), 'okf_delete_entry' ) ); ?>" onclick="return confirm('<?php esc_attr_e( 'Delete this entry?', 'oikode-forms' ); ?>');"><?php esc_html_e( 'Delete', 'oikode-forms' ); ?></a>
		</p>
	</div>
	<?php
	return;
}

/* ---------- Liste ---------- */
$forms   = FormRepository::all();
$form_id = absint( $_GET['form_id'] ?? 0 );
$entries = EntryRepository::list( [ 'form_id' => $form_id, 'limit' => 100 ] );
$by_id   = [];
foreach ( $forms as $f ) {
	$by_id[ $f['id'] ] = $f;
}
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Entries', 'oikode-forms' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'All form submissions.', 'oikode-forms' ); ?></p>
</div>

<?php if ( isset( $_GET['deleted'] ) ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Entry deleted.', 'oikode-forms' ); ?></p></div>
<?php endif; ?>
<?php if ( isset( $_GET['empty'] ) ) : ?>
	<div class="ok-notice ok-notice-error"><p><?php esc_html_e( 'Nothing to export for this selection.', 'oikode-forms' ); ?></p></div>
<?php endif; ?>

<div class="ok-card ok-card-wide">
	<form method="get" action="" class="ok-filter">
		<input type="hidden" name="page" value="<?php echo esc_attr( Menu::SLUG_ENTRIES ); ?>">
		<select name="form_id">
			<option value="0"><?php esc_html_e( 'All forms', 'oikode-forms' ); ?></option>
			<?php foreach ( $forms as $f ) : ?>
				<option value="<?php echo (int) $f['id']; ?>" <?php selected( $form_id, $f['id'] ); ?>><?php echo esc_html( $f['title'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<button class="ok-button" type="submit"><?php esc_html_e( 'Filter', 'oikode-forms' ); ?></button>
		<?php if ( $entries ) : ?>
			<a class="ok-button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=okf_export_entries&form_id=' . $form_id ), 'okf_export_entries' ) ); ?>"><?php esc_html_e( 'Export (Excel)', 'oikode-forms' ); ?></a>
		<?php endif; ?>
	</form>

	<?php if ( ! $entries ) : ?>
		<p class="ok-muted"><?php esc_html_e( 'No entries.', 'oikode-forms' ); ?></p>
	<?php else : ?>
	<table class="ok-table">
		<thead><tr>
			<th>#</th><th><?php esc_html_e( 'Form', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Summary', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Status', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Date', 'oikode-forms' ); ?></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $entries as $e ) :
			$summary = [];
			foreach ( array_slice( $e['entry_data'], 0, 3, true ) as $v ) {
				$summary[] = is_array( $v ) ? implode( ', ', array_map( fn( $x ) => is_array( $x ) ? ( $x['name'] ?? '' ) : (string) $x, $v ) ) : (string) $v;
			}
			?>
			<tr>
				<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_ENTRIES . '&entry=' . (int) $e['id'] ) ); ?>">#<?php echo (int) $e['entry_number']; ?></a></td>
				<td><?php echo esc_html( $by_id[ $e['form_id'] ]['title'] ?? '—' ); ?></td>
				<td><?php echo esc_html( implode( ' · ', array_filter( $summary ) ) ); ?></td>
				<td><span class="ok-badge ok-badge-<?php echo esc_attr( $e['status'] ); ?>"><?php echo esc_html( $e['status'] ); ?></span></td>
				<td><?php echo esc_html( $e['created_at'] ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>
