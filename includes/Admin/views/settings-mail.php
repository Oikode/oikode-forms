<?php
/**
 * Sektion: Mail & SMTP.
 */

namespace Oikode\Forms\Admin;

use Oikode\Forms\Settings;
use Oikode\Forms\Storage\MailLog;

defined( 'ABSPATH' ) || exit;

$s    = Settings::get();
$test = get_transient( 'okf_test_result' );
if ( isset( $_GET['tested'] ) ) {
	delete_transient( 'okf_test_result' );
}
$log = MailLog::list( [ 'limit' => 10 ] );
?>
<?php if ( isset( $_GET['tested'] ) && is_array( $test ) ) : ?>
	<div class="ok-notice ok-notice-<?php echo $test['ok'] ? 'success' : 'error'; ?>">
		<p><strong><?php esc_html_e( 'Test mail:', 'oikode-forms' ); ?></strong>
			<?php echo $test['ok'] ? esc_html( sprintf( /* translators: %s: recipient */ __( 'sent to %s', 'oikode-forms' ), $test['to'] ) ) : esc_html__( 'failed — see mail log', 'oikode-forms' ); ?>
		</p>
	</div>
<?php endif; ?>

<div class="ok-card">
	<h3><?php esc_html_e( 'Mail delivery', 'oikode-forms' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'okf_save_settings' ); ?>
		<input type="hidden" name="action" value="okf_save_settings">
		<input type="hidden" name="okf_section" value="mail">
		<table class="ok-form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Transport', 'oikode-forms' ); ?></th>
				<td>
					<label><input type="radio" name="okf[mail_transport]" value="wordpress" <?php checked( $s['mail_transport'], 'wordpress' ); ?>> wp_mail</label><br>
					<label><input type="radio" name="okf[mail_transport]" value="smtp" <?php checked( $s['mail_transport'], 'smtp' ); ?>> SMTP</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="okf-mfrom"><?php esc_html_e( 'From address', 'oikode-forms' ); ?></label></th>
				<td>
					<input type="email" id="okf-mfrom" name="okf[mail_from_email]" class="regular-text" value="<?php echo esc_attr( $s['mail_from_email'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
					<input type="text" name="okf[mail_from_name]" class="regular-text" value="<?php echo esc_attr( $s['mail_from_name'] ); ?>" placeholder="<?php esc_attr_e( 'From name', 'oikode-forms' ); ?>">
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="okf-mreply"><?php esc_html_e( 'Reply-To', 'oikode-forms' ); ?></label></th>
				<td><input type="email" id="okf-mreply" name="okf[mail_reply_to]" class="regular-text" value="<?php echo esc_attr( $s['mail_reply_to'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'SMTP server', 'oikode-forms' ); ?></th>
				<td>
					<input type="text" name="okf[smtp_host]" class="regular-text" value="<?php echo esc_attr( $s['smtp_host'] ); ?>" placeholder="smtp.example.com">
					<input type="number" name="okf[smtp_port]" class="small-text" value="<?php echo (int) $s['smtp_port']; ?>" min="1" max="65535">
					<select name="okf[smtp_secure]">
						<option value="tls" <?php selected( $s['smtp_secure'], 'tls' ); ?>>TLS</option>
						<option value="ssl" <?php selected( $s['smtp_secure'], 'ssl' ); ?>>SSL</option>
						<option value="none" <?php selected( $s['smtp_secure'], 'none' ); ?>><?php esc_html_e( 'None', 'oikode-forms' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'SMTP auth', 'oikode-forms' ); ?></th>
				<td>
					<input type="text" name="okf[smtp_user]" class="regular-text" value="<?php echo esc_attr( $s['smtp_user'] ); ?>" placeholder="<?php esc_attr_e( 'Username', 'oikode-forms' ); ?>" autocomplete="off">
					<input type="password" name="okf[smtp_pass]" class="regular-text" value="<?php echo esc_attr( $s['smtp_pass'] ); ?>" placeholder="<?php esc_attr_e( 'Password', 'oikode-forms' ); ?>" autocomplete="new-password">
				</td>
			</tr>
		</table>
		<p><button type="submit" class="ok-button ok-button-primary"><?php esc_html_e( 'Save', 'oikode-forms' ); ?></button></p>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ok-inline-form">
		<?php wp_nonce_field( 'okf_test_mail' ); ?>
		<input type="hidden" name="action" value="okf_test_mail">
		<input type="email" name="to" class="regular-text" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
		<button type="submit" class="ok-button"><?php esc_html_e( 'Send test mail', 'oikode-forms' ); ?></button>
	</form>
</div>

<div class="ok-card ok-card-wide">
	<h3><?php esc_html_e( 'Mail log', 'oikode-forms' ); ?></h3>
	<?php if ( ! $log ) : ?>
		<p class="ok-muted"><?php esc_html_e( 'No mails logged yet.', 'oikode-forms' ); ?></p>
	<?php else : ?>
	<table class="ok-table">
		<thead><tr><th><?php esc_html_e( 'Type', 'oikode-forms' ); ?></th><th><?php esc_html_e( 'To', 'oikode-forms' ); ?></th><th><?php esc_html_e( 'Subject', 'oikode-forms' ); ?></th><th><?php esc_html_e( 'Status', 'oikode-forms' ); ?></th><th><?php esc_html_e( 'Date', 'oikode-forms' ); ?></th></tr></thead>
		<tbody>
		<?php foreach ( $log as $m ) : ?>
			<tr>
				<td><?php echo esc_html( $m['type'] ); ?></td>
				<td><?php echo esc_html( $m['recipients'] ); ?></td>
				<td><?php echo esc_html( $m['subject'] ); ?></td>
				<td><span class="ok-badge ok-badge-<?php echo 'sent' === $m['status'] ? 'read' : 'new'; ?>" title="<?php echo esc_attr( $m['error'] ); ?>"><?php echo esc_html( $m['status'] ); ?></span></td>
				<td><?php echo esc_html( $m['created_at'] ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>
