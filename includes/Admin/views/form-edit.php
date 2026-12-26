<?php
/**
 * View: Formular-Editor (visuell, JS-App mountet auf #okf-editor).
 * Daten kommen via wp_localize_script('okfEditor') aus Menu::assets().
 */

namespace Oikode\Forms\Admin;

use Oikode\Forms\Storage\FormRepository;

defined( 'ABSPATH' ) || exit;

$id   = absint( $_GET['id'] ?? 0 );
$form = $id ? FormRepository::get( $id ) : null;

$ok_page_title = $form ? $form['title'] : __( 'New form', 'oikode-forms' );
?>
<?php if ( isset( $_GET['saved'] ) ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Form saved.', 'oikode-forms' ); ?></p></div>
<?php endif; ?>
<?php if ( isset( $_GET['page_created'] ) ) : $okf_pc = absint( $_GET['page_created'] ); ?>
	<div class="ok-notice ok-notice-success"><p>
		<?php esc_html_e( 'Page created:', 'oikode-forms' ); ?>
		<a href="<?php echo esc_url( get_permalink( $okf_pc ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $okf_pc ) ); ?> ↗</a>
		· <a href="<?php echo esc_url( get_edit_post_link( $okf_pc ) ); ?>"><?php esc_html_e( 'Edit page', 'oikode-forms' ); ?></a>
	</p></div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="okf-editor-form">
	<?php wp_nonce_field( 'okf_save_form' ); ?>
	<input type="hidden" name="action" value="okf_save_form">
	<input type="hidden" name="form_id" value="<?php echo (int) $id; ?>">
	<input type="hidden" name="schema" id="okf-schema-input" value="">

	<div class="okf-editor-toolbar">
		<label class="okf-editor-title-label" for="okf-title"><?php esc_html_e( 'Title', 'oikode-forms' ); ?></label>
		<input type="text" id="okf-title" name="title" class="regular-text okf-editor-title" required value="<?php echo esc_attr( $form['title'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Form title', 'oikode-forms' ); ?>">
		<button type="submit" class="ok-button ok-button-primary okf-editor-save"><?php esc_html_e( 'Save form', 'oikode-forms' ); ?></button>
		<button type="button" id="okf-save-tpl" class="ok-button"><?php esc_html_e( 'Save as template', 'oikode-forms' ); ?></button>
		<button type="button" id="okf-create-page" class="ok-button"><?php esc_html_e( 'Create page', 'oikode-forms' ); ?></button>
		<?php if ( $form ) : ?>
			<a class="ok-button" href="<?php echo esc_url( home_url( '?okf_preview=' . (int) $id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'oikode-forms' ); ?></a>
			<code class="okf-shortcode-chip" title="<?php esc_attr_e( 'Click to copy', 'oikode-forms' ); ?>" onclick="navigator.clipboard.writeText(this.textContent)">[okf_form id="<?php echo (int) $id; ?>"]</code>
		<?php endif; ?>
	</div>

	<div id="okf-editor" class="okf-editor"></div>

	<noscript><p class="ok-notice ok-notice-error"><p><?php esc_html_e( 'The form editor requires JavaScript.', 'oikode-forms' ); ?></p></noscript>
</form>

<form id="okf-template-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:none">
	<?php wp_nonce_field( 'okf_save_template' ); ?>
	<input type="hidden" name="action" value="okf_save_template">
	<input type="hidden" name="form_id" value="<?php echo (int) $id; ?>">
	<input type="hidden" name="tpl_name" value="">
	<input type="hidden" name="schema" value="">
</form>

<form id="okf-create-page-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:none">
	<?php wp_nonce_field( 'okf_create_page' ); ?>
	<input type="hidden" name="action" value="okf_create_page">
	<input type="hidden" name="form_id" value="<?php echo (int) $id; ?>">
	<input type="hidden" name="title" value="">
	<input type="hidden" name="schema" value="">
</form>
