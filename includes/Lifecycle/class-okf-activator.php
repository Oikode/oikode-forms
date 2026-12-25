<?php
/**
 * Aktivierung: Tabellen anlegen (dbDelta), Version merken, Rewrite flush.
 */

namespace Oikode\Forms\Lifecycle;

use Oikode\Forms\Storage\FormRepository;

defined( 'ABSPATH' ) || exit;

final class Activator {

	public static function run(): void {
		self::tables();
		FormRepository::register_cpt();
		update_option( 'okf_version', OKF_VERSION );
		flush_rewrite_rules();
	}

	public static function tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$cc = $wpdb->get_charset_collate();

		dbDelta( 'CREATE TABLE ' . $wpdb->prefix . "okf_entries (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			form_id BIGINT UNSIGNED NOT NULL,
			entry_number INT UNSIGNED NOT NULL DEFAULT 0,
			entry_data LONGTEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'new',
			ip VARCHAR(64) NULL,
			user_agent VARCHAR(255) NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY form_id (form_id),
			KEY status (status),
			KEY created_at (created_at)
		) {$cc};" );

		dbDelta( 'CREATE TABLE ' . $wpdb->prefix . "okf_mail_log (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			form_id BIGINT UNSIGNED NULL,
			type VARCHAR(30) NOT NULL DEFAULT 'notification',
			recipients TEXT NULL,
			subject TEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'sent',
			transport VARCHAR(20) NOT NULL DEFAULT 'wordpress',
			attachments TEXT NULL,
			error TEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY form_id (form_id),
			KEY status (status)
		) {$cc};" );
	}
}
