<?php
/**
 * MailLog: Tabelle {prefix}okf_mail_log.
 */

namespace Oikode\Forms\Storage;

defined( 'ABSPATH' ) || exit;

final class MailLog {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okf_mail_log';
	}

	public static function add( array $m ): int {
		global $wpdb;
		$wpdb->insert( self::table(), [
			'form_id'     => absint( $m['form_id'] ?? 0 ),
			'type'        => $m['type'] ?? 'notification',
			'recipients'  => (string) ( $m['recipients'] ?? '' ),
			'subject'     => (string) ( $m['subject'] ?? '' ),
			'status'      => $m['status'] ?? 'sent',
			'transport'   => $m['transport'] ?? 'wordpress',
			'attachments' => wp_json_encode( $m['attachments'] ?? [] ),
			'error'       => (string) ( $m['error'] ?? '' ),
			'created_at'  => current_time( 'mysql' ),
		] );
		return (int) $wpdb->insert_id;
	}

	/** @return array[] */
	public static function list( array $args = [] ): array {
		global $wpdb;
		$args   = wp_parse_args( $args, [ 'form_id' => 0, 'limit' => 50, 'offset' => 0 ] );
		$where  = '1=1';
		$params = [];
		if ( $args['form_id'] ) {
			$where   .= ' AND form_id=%d';
			$params[] = (int) $args['form_id'];
		}
		$params[] = (int) $args['limit'];
		$params[] = (int) $args['offset'];
		return $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . self::table() . " WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d", $params
		), ARRAY_A ) ?: [];
	}

	public static function count( int $form_id = 0 ): int {
		global $wpdb;
		if ( $form_id ) {
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE form_id=%d', $form_id ) );
		}
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() );
	}
}
