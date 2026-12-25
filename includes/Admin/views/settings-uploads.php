<?php
/**
 * Sektion: Uploads.
 */

namespace Oikode\Forms\Admin;

use Oikode\Forms\Settings;

defined( 'ABSPATH' ) || exit;

$s = Settings::get();
?>
<div class="ok-card">
	<h3><?php esc_html_e( 'File uploads', 'oikode-forms' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'okf_save_settings' ); ?>
		<input type="hidden" name="action" value="okf_save_settings">
		<input type="hidden" name="okf_section" value="uploads">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><label for="okf-maxmb"><?php esc_html_e( 'Max. file size (MB)', 'oikode-forms' ); ?></label></th>
				<td><input type="number" id="okf-maxmb" name="okf[upload_max_mb]" class="small-text" min="1" max="64" value="<?php echo (int) $s['upload_max_mb']; ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="okf-types"><?php esc_html_e( 'Allowed extensions', 'oikode-forms' ); ?></label></th>
				<td>
					<input type="text" id="okf-types" name="okf[upload_types]" class="large-text" value="<?php echo esc_attr( $s['upload_types'] ); ?>">
					<p class="description"><?php esc_html_e( 'Comma-separated, without dots: jpg,png,pdf', 'oikode-forms' ); ?></p>
				</td>
			</tr>
		</table>
		<p><button type="submit" class="ok-button ok-button-primary"><?php esc_html_e( 'Save', 'oikode-forms' ); ?></button></p>
	</form>
</div>
