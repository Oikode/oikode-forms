<?php
/**
 * View: Übersicht (Dashboard-Kacheln).
 */

namespace Oikode\Forms\Admin;

use Oikode\Forms\Storage\EntryRepository;
use Oikode\Forms\Storage\FormRepository;
use Oikode\Forms\Storage\MailLog;
use Oikode\Forms\Settings;

defined( 'ABSPATH' ) || exit;

$forms   = FormRepository::all();
$today   = EntryRepository::count_since( current_time( 'mysql', strtotime( 'today' ) ) );
$new_cnt = EntryRepository::count( 0, 'new' );
$mails   = MailLog::count();
$latest  = EntryRepository::list( [ 'limit' => 5 ] );
$by_id   = [];
foreach ( $forms as $f ) {
	$by_id[ $f['id'] ] = $f;
}
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Overview', 'oikode-forms' ); ?></h2>
	<p class="ok-section-description"><?php esc_html_e( 'Forms, submissions and mail delivery at a glance.', 'oikode-forms' ); ?></p>
</div>

<div class="ok-grid">

	<div class="ok-card">
		<h3><?php esc_html_e( 'Forms', 'oikode-forms' ); ?></h3>
		<p class="ok-big-number"><?php echo (int) count( $forms ); ?></p>
		<p class="ok-muted"><?php esc_html_e( 'created forms', 'oikode-forms' ); ?></p>
		<p>
			<a class="ok-button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_FORMS ) ); ?>"><?php esc_html_e( 'Manage', 'oikode-forms' ); ?></a>
			<a class="ok-button ok-button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_EDIT ) ); ?>"><?php esc_html_e( 'New form', 'oikode-forms' ); ?></a>
		</p>
	</div>

	<div class="ok-card">
		<h3><?php esc_html_e( 'Entries', 'oikode-forms' ); ?></h3>
		<p class="ok-big-number"><?php echo (int) $new_cnt; ?> <span class="ok-muted ok-big-sub">/ <?php echo (int) $today; ?> <?php esc_html_e( 'today', 'oikode-forms' ); ?></span></p>
		<p class="ok-muted"><?php esc_html_e( 'unread entries', 'oikode-forms' ); ?></p>
		<p><a class="ok-button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_ENTRIES ) ); ?>"><?php esc_html_e( 'Open entries', 'oikode-forms' ); ?></a></p>
	</div>

	<div class="ok-card">
		<h3><?php esc_html_e( 'Mail', 'oikode-forms' ); ?></h3>
		<p class="ok-big-number"><?php echo (int) $mails; ?></p>
		<p class="ok-muted">
			<?php
			printf(
				/* translators: %s: transport name */
				esc_html__( 'logged mails — transport: %s', 'oikode-forms' ),
				'smtp' === Settings::get( 'mail_transport' ) ? 'SMTP' : 'wp_mail'
			);
			?>
		</p>
		<p><a class="ok-button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SETTINGS . '&section=mail' ) ); ?>"><?php esc_html_e( 'Mail settings', 'oikode-forms' ); ?></a></p>
	</div>

	<div class="ok-card ok-card-wide">
		<h3><?php esc_html_e( 'Latest submissions', 'oikode-forms' ); ?></h3>
		<?php if ( ! $latest ) : ?>
			<p class="ok-muted"><?php esc_html_e( 'No submissions yet.', 'oikode-forms' ); ?></p>
		<?php else : ?>
			<table class="ok-table">
				<thead><tr>
					<th>#</th><th><?php esc_html_e( 'Form', 'oikode-forms' ); ?></th>
					<th><?php esc_html_e( 'Status', 'oikode-forms' ); ?></th>
					<th><?php esc_html_e( 'Date', 'oikode-forms' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $latest as $e ) : ?>
					<tr>
						<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_ENTRIES . '&entry=' . (int) $e['id'] ) ); ?>">#<?php echo (int) $e['entry_number']; ?></a></td>
						<td><?php echo esc_html( $by_id[ $e['form_id'] ]['title'] ?? '—' ); ?></td>
						<td><span class="ok-badge ok-badge-<?php echo esc_attr( $e['status'] ); ?>"><?php echo esc_html( $e['status'] ); ?></span></td>
						<td><?php echo esc_html( $e['created_at'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

</div>
