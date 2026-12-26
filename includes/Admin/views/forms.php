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
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Forms', 'oikode-forms' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'All forms. Embed via shortcode [okf_form id="…"] or the Gutenberg block.', 'oikode-forms' ); ?></p>
	<p><a class="ok-button ok-button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_EDIT ) ); ?>"><?php esc_html_e( 'New form', 'oikode-forms' ); ?></a></p>
</div>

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
	<table class="ok-table">
		<thead><tr>
			<th><?php esc_html_e( 'Title', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Fields', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Entries', 'oikode-forms' ); ?></th>
			<th><?php esc_html_e( 'Shortcode', 'oikode-forms' ); ?></th>
			<th></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $forms as $f ) : ?>
			<tr>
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
