<?php
/**
 * Sektion: Daten & Deinstallation.
 */

namespace Oikode\Forms\Admin;

use Oikode\Forms\Settings;

defined( 'ABSPATH' ) || exit;

$s = Settings::get();
?>
<div class="ok-card">
	<h3><?php esc_html_e( 'Data & uninstall', 'oikode-forms' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'okf_save_settings' ); ?>
		<input type="hidden" name="action" value="okf_save_settings">
		<input type="hidden" name="okf_section" value="daten">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Delete data on uninstall', 'oikode-forms' ); ?></th>
				<td>
					<label><input type="checkbox" name="okf[delete_data]" value="1" <?php checked( $s['delete_data'] ); ?>> <?php esc_html_e( 'Remove forms, entries, mail log and settings when the plugin is deleted', 'oikode-forms' ); ?></label>
					<p class="description"><?php esc_html_e( 'Off by default — data is kept on uninstall.', 'oikode-forms' ); ?></p>
				</td>
			</tr>
		</table>
		<p><button type="submit" class="ok-button ok-button-primary"><?php esc_html_e( 'Save', 'oikode-forms' ); ?></button></p>
	</form>
</div>
