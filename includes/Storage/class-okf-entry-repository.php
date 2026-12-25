<?php
/**
 * EntryRepository: Tabelle {prefix}okf_entries.
 */

namespace Oikode\Forms\Storage;

defined( 'ABSPATH' ) || exit;

final class EntryRepository {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'okf_entries';
	}

	public static function insert( array $e ): int {
		global $wpdb;
		$wpdb->insert( self::table(), [
			'form_id'      => absint( $e['form_id'] ),
			'entry_number' => absint( $e['entry_number'] ),
			'entry_data'   => wp_json_encode( $e['entry_data'] ?? [] ),
			'status'       => $e['status'] ?? 'new',
			'ip'           => $e['ip'] ?? '',
			'user_agent'   => $e['user_agent'] ?? '',
			'created_at'   => current_time( 'mysql' ),
		] );
		return (int) $wpdb->insert_id;
	}

	/** Nächste laufende Nummer je Formular. */
	public static function next_number( int $form_id ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT MAX(entry_number)+1 FROM ' . self::table() . ' WHERE form_id=%d', $form_id
		) ) ?: 1;
	}

	public static function get( int $id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id=%d', $id ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		$row['entry_data'] = json_decode( $row['entry_data'], true ) ?: [];
		return $row;
	}

	/** @return array[] */
	public static function list( array $args = [] ): array {
		global $wpdb;
		$args   = wp_parse_args( $args, [ 'form_id' => 0, 'status' => '', 'limit' => 50, 'offset' => 0 ] );
		$where  = '1=1';
		$params = [];
		if ( $args['form_id'] ) {
			$where   .= ' AND form_id=%d';
			$params[] = (int) $args['form_id'];
		}
		if ( '' !== $args['status'] ) {
			$where   .= ' AND status=%s';
			$params[] = $args['status'];
		}
		$sql = 'SELECT * FROM ' . self::table() . " WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d";
		$params[] = (int) $args['limit'];
		$params[] = (int) $args['offset'];
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ) ?: [];
		foreach ( $rows as &$r ) {
			$r['entry_data'] = json_decode( $r['entry_data'], true ) ?: [];
		}
		return $rows;
	}

	public static function count( int $form_id = 0, string $status = '' ): int {
		global $wpdb;
		$where  = '1=1';
		$params = [];
		if ( $form_id ) {
			$where   .= ' AND form_id=%d';
			$params[] = $form_id;
		}
		if ( '' !== $status ) {
			$where   .= ' AND status=%s';
			$params[] = $status;
		}
		$sql = 'SELECT COUNT(*) FROM ' . self::table() . " WHERE {$where}";
		return (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_var( $sql ) );
	}

	public static function count_since( string $datetime ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE created_at>=%s', $datetime ) );
	}

	public static function set_status( int $id, string $status ): void {
		global $wpdb;
		$wpdb->update( self::table(), [ 'status' => $status ], [ 'id' => $id ] );
	}

	public static function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( self::table(), [ 'id' => $id ] );
	}

	public static function delete_by_form( int $form_id ): void {
		global $wpdb;
		$wpdb->delete( self::table(), [ 'form_id' => $form_id ] );
	}
}
