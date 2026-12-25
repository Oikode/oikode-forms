<?php
/**
 * Uninstall: Daten nur löschen, wenn in den Einstellungen aktiviert.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$okf_settings = get_option( 'okf_settings', [] );
if ( empty( $okf_settings['delete_data'] ) ) {
	return;
}

global $wpdb;

// Formulare + Meta
$okf_forms = get_posts( [ 'post_type' => 'okf_form', 'posts_per_page' => -1, 'fields' => 'ids' ] );
foreach ( $okf_forms as $okf_id ) {
	wp_delete_post( $okf_id, true );
}

// Tabellen
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'okf_entries' );
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'okf_mail_log' );

// Optionen
delete_option( 'okf_settings' );
delete_option( 'okf_version' );
