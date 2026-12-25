<?php
/**
 * Sektion: Datenschutz (IP-/UA-Speicherung — DSGVO).
 */

namespace Oikode\Forms\Admin;

use Oikode\Forms\Settings;

defined( 'ABSPATH' ) || exit;

$s = Settings::get();
?>
<div class="ok-card">
	<h3><?php esc_html_e( 'Privacy', 'oikode-forms' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'okf_save_settings' ); ?>
		<input type="hidden" name="action" value="okf_save_settings">
		<input type="hidden" name="okf_section" value="datenschutz">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Store IP address', 'oikode-forms' ); ?></th>
				<td>
					<label><input type="checkbox" name="okf[store_ip]" value="1" <?php checked( $s['store_ip'] ); ?>> <?php esc_html_e( 'Save the sender IP with each entry', 'oikode-forms' ); ?></label>
					<p class="description"><?php esc_html_e( 'Off by default — enable only if legally required.', 'oikode-forms' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Store user agent', 'oikode-forms' ); ?></th>
				<td><label><input type="checkbox" name="okf[store_ua]" value="1" <?php checked( $s['store_ua'] ); ?>> <?php esc_html_e( 'Save the browser user agent with each entry', 'oikode-forms' ); ?></label></td>
			</tr>
		</table>
		<p><button type="submit" class="ok-button ok-button-primary"><?php esc_html_e( 'Save', 'oikode-forms' ); ?></button></p>
	</form>
</div>
