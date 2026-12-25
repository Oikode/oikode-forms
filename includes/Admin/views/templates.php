<?php
/** Vorlagen-Übersicht: eingebaute + eigene Vorlagen. */

use Oikode\Forms\Domain\Templates;

defined( 'ABSPATH' ) || exit;

$templates = Templates::all();
?>

<h1><?php esc_html_e( 'Templates', 'oikode-forms' ); ?></h1>
<p class="description"><?php esc_html_e( 'Start a new form from a template. Save your own templates in the editor via "Save as template".', 'oikode-forms' ); ?></p>

<?php if ( isset( $_GET['tpldeleted'] ) ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Template deleted.', 'oikode-forms' ); ?></p></div>
<?php endif; ?>

<div class="okf-tpl-grid">
	<?php foreach ( $templates as $key => $tpl ) :
		$custom   = str_starts_with( (string) $key, 'c:' );
		$n_fields = count( $tpl['schema']['fields'] ?? [] );
		$types    = array_count_values( wp_list_pluck( $tpl['schema']['fields'] ?? [], 'type' ) );
		?>
		<div class="ok-card okf-tpl-card">
			<h3>
				<?php echo esc_html( $tpl['label'] ); ?>
				<?php if ( $custom ) : ?><span class="ok-badge"><?php esc_html_e( 'custom', 'oikode-forms' ); ?></span><?php endif; ?>
			</h3>
			<p class="okf-tpl-meta">
				<?php
				printf(
					/* translators: %d: number of fields */
					esc_html( _n( '%d field', '%d fields', $n_fields, 'oikode-forms' ) ),
					(int) $n_fields
				);
				echo ' &middot; ' . esc_html( implode( ', ', array_map(
					fn( $t, $c ) => $c > 1 ? $t . ' ×' . $c : $t,
					array_keys( $types ), $types
				) ) );
				?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="okf-tpl-form">
				<?php wp_nonce_field( 'okf_new_from_template' ); ?>
				<input type="hidden" name="action" value="okf_new_from_template">
				<input type="hidden" name="tpl" value="<?php echo esc_attr( $key ); ?>">
				<input type="text" name="title" required placeholder="<?php esc_attr_e( 'Form title…', 'oikode-forms' ); ?>" value="<?php echo esc_attr( $tpl['label'] ); ?>">
				<button type="submit" class="ok-button ok-button-primary"><?php esc_html_e( 'Create form', 'oikode-forms' ); ?></button>
				<?php if ( $custom ) : ?>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=okf_delete_template&tpl=' . rawurlencode( (string) $key ) ), 'okf_delete_template' ) ); ?>"
						class="ok-button ok-button-danger"
						onclick="return confirm('<?php esc_attr_e( 'Delete template?', 'oikode-forms' ); ?>');"><?php esc_html_e( 'Delete', 'oikode-forms' ); ?></a>
				<?php endif; ?>
			</form>
		</div>
	<?php endforeach; ?>
</div>
