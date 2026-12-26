<?php
/**
 * View: Formular-Liste.
 */

namespace Oikode\Forms\Admin;

use Oikode\Forms\Domain\FormSchema;
use Oikode\Forms\Storage\EntryRepository;
use Oikode\Forms\Storage\FormRepository;

defined( 'ABSPATH' ) || exit;

$forms = FormRepository::all();
?>
<?php
$ok_page_title = __( 'Forms', 'oikode-forms' );
$ok_page_desc  = __( 'All forms. Embed via shortcode [okf_form id="…"] or the Gutenberg block.', 'oikode-forms' )
	. ' <a class="ok-button ok-button-primary" style="margin-left:8px" href="' . esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_EDIT ) ) . '">' . esc_html__( 'New form', 'oikode-forms' ) . '</a>';
?>

<?php if ( isset( $_GET['deleted'] ) ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Form deleted.', 'oikode-forms' ); ?></p></div>
<?php endif; ?>
<?php if ( isset( $_GET['tplsaved'] ) ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Template saved.', 'oikode-forms' ); ?></p></div>
<?php endif; ?>
<?php if ( isset( $_GET['tpldeleted'] ) ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Template deleted.', 'oikode-forms' ); ?></p></div>
<?php endif; ?>

<div class="ok-card ok-card-wide okf-tpl-teaser">
	<p>
		<strong><?php esc_html_e( 'Start from a template:', 'oikode-forms' ); ?></strong>
		<a class="ok-button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_TPLS ) ); ?>"><?php esc_html_e( 'Choose template', 'oikode-forms' ); ?></a>
	</p>
</div>

<div class="ok-card ok-card-wide">
	<?php if ( ! $forms ) : ?>
		<p class="ok-muted"><?php esc_html_e( 'No forms yet. Create your first form.', 'oikode-forms' ); ?></p>
	<?php else : ?>
	<?php if ( isset( $_GET['bulked'] ) ) : ?>
		<div class="ok-notice ok-notice-success"><p><?php echo esc_html( sprintf( /* translators: %d: number of items */ __( '%d items processed.', 'oikode-forms' ), absint( $_GET['bulked'] ) ) ); ?></p></div>
	<?php endif; ?>

	<form id="okf-bulk-forms" class="ok-bulk-bar" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return this.do.value !== 'delete' || confirm('<?php echo esc_js( __( 'Delete selected forms including all entries?', 'oikode-forms' ) ); ?>');">
		<?php wp_nonce_field( 'okf_bulk_forms' ); ?>
		<input type="hidden" name="action" value="okf_bulk_forms">
		<select name="do">
			<option value=""><?php esc_html_e( 'Bulk actions', 'oikode-forms' ); ?></option>
			<option value="delete"><?php esc_html_e( 'Delete', 'oikode-forms' ); ?></option>
		</select>
		<button class="ok-button" type="submit"><?php esc_html_e( 'Apply', 'oikode-forms' ); ?></button>
	</form>
	<table class="ok-table">
		<thead><tr>
			<th class="ok-bulk-check"><input type="checkbox" onclick="var c=this.checked;this.closest('table').querySelectorAll('.ok-bulk-id').forEach(function(x){x.checked=c;});"></th>
			<th><?php esc_html_e( 'Title', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Fields', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Entries', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Shortcode', 'oikode-forms' ); ?></th>
			<th></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $forms as $f ) : ?>
			<tr>
				<td class="ok-bulk-check"><input type="checkbox" class="ok-bulk-id" name="ids[]" value="<?php echo (int) $f['id']; ?>" form="okf-bulk-forms"></td>
				<td><strong><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_EDIT . '&id=' . (int) $f['id'] ) ); ?>"><?php echo esc_html( $f['title'] ); ?></a></strong></td>
				<td><?php echo (int) count( FormSchema::input_fields( $f['schema'] ) ); ?></td>
				<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_ENTRIES . '&form_id=' . (int) $f['id'] ) ); ?>"><?php echo (int) EntryRepository::count( $f['id'] ); ?></a></td>
				<td><code>[okf_form id="<?php echo (int) $f['id']; ?>"]</code></td>
				<td>
					<a class="ok-button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_EDIT . '&id=' . (int) $f['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'oikode-forms' ); ?></a>
					<a class="ok-button ok-button-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=okf_delete_form&id=' . (int) $f['id'] ), 'okf_delete_form' ) ); ?>" onclick="return confirm('<?php esc_attr_e( 'Delete form including all entries?', 'oikode-forms' ); ?>');"><?php esc_html_e( 'Delete', 'oikode-forms' ); ?></a>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>
