<?php
/**
 * Migrator: Formulare + Einträge aus dem alten Plugin "vr-forms-v2"
 * (CPT vrf_form + Tabellen vrf_*) in oikode-forms übernehmen.
 * Idempotent via ID-Mapping-Option.
 */

namespace Oikode\Forms\Migration;

use Oikode\Forms\Domain\FormSchema;

defined( 'ABSPATH' ) || exit;

final class Migrator {

	const MAP_OPT   = 'okf_mig_vrf_map';
	const SRC_CPT   = 'vrf_form';
	const SRC_META  = '_vrf_form';

	const ENTITIES = [
		'forms'    => 'Forms',
		'entries'  => 'Entries',
		'mail_log' => 'Mail log',
	];

	private static function p(): string {
		global $wpdb;
		return $wpdb->prefix;
	}

	private static function table_exists( string $name ): bool {
		global $wpdb;
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $name ) ) === $name;
	}

	public static function source_available(): bool {
		global $wpdb;
		$forms = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s", self::SRC_CPT
		) );
		return $forms > 0 || self::table_exists( self::p() . 'vrf_entries' ) || self::table_exists( self::p() . 'vrf_mail_log' );
	}

	private static function map(): array {
		$m = get_option( self::MAP_OPT, [] );
		return is_array( $m ) ? $m : [];
	}

	private static array $runtime_map = [];

	private static function map_get( string $entity, int $old_id ): ?int {
		if ( isset( self::$runtime_map[ $entity ][ $old_id ] ) ) {
			return (int) self::$runtime_map[ $entity ][ $old_id ];
		}
		$m = self::map();
		return isset( $m[ $entity ][ $old_id ] ) ? (int) $m[ $entity ][ $old_id ] : null;
	}

	private static function map_put( string $entity, int $old_id, int $new_id ): void {
		self::$runtime_map[ $entity ][ $old_id ] = $new_id;
	}

	private static function persist(): void {
		$map = self::map();
		foreach ( self::$runtime_map as $e => $pairs ) {
			$map[ $e ] = ( $map[ $e ] ?? [] ) + $pairs;
		}
		update_option( self::MAP_OPT, $map, false );
		self::$runtime_map = [];
	}

	/** Scan: Quellmengen vs. bereits gemappte Ziele. */
	public static function report(): array {
		global $wpdb;
		$p   = self::p();
		$map = self::map();
		foreach ( self::$runtime_map as $e => $pairs ) {
			$map[ $e ] = ( $map[ $e ] ?? [] ) + $pairs;
		}
		$forms = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s", self::SRC_CPT
		) );
		$out = [
			[
				'key' => 'forms', 'label' => 'Forms', 'source' => 'vrf_form (posts)',
				'available' => $forms > 0, 'total' => $forms,
				'migrated' => count( $map['forms'] ?? [] ),
				'pending'  => max( 0, $forms - count( $map['forms'] ?? [] ) ),
			],
		];
		foreach ( [ 'entries' => 'vrf_entries', 'mail_log' => 'vrf_mail_log' ] as $key => $t ) {
			$table = $p . $t;
			$cnt   = self::table_exists( $table ) ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) : 0;
			$out[] = [
				'key' => $key, 'label' => self::ENTITIES[ $key ], 'source' => $t,
				'available' => self::table_exists( $table ), 'total' => $cnt,
				'migrated' => count( $map[ $key ] ?? [] ),
				'pending'  => max( 0, $cnt - count( $map[ $key ] ?? [] ) ),
			];
		}
		return $out;
	}

	public static function run(): array {
		@set_time_limit( 0 );
		$r = [];
		$r['forms'] = self::migrate_forms();
		self::persist();
		if ( self::table_exists( self::p() . 'vrf_entries' ) ) {
			$r['entries'] = self::migrate_entries();
			self::persist();
		}
		if ( self::table_exists( self::p() . 'vrf_mail_log' ) ) {
			$r['mail_log'] = self::migrate_mail_log();
			self::persist();
		}
		return $r;
	}

	/* ---------------- Formulare ---------------- */

	private static function migrate_forms(): array {
		global $wpdb;
		$res = [ 'migrated' => 0, 'linked' => 0, 'skipped' => 0 ];
		$posts = $wpdb->get_results( $wpdb->prepare(
			"SELECT ID, post_title, post_status, post_date FROM {$wpdb->posts} WHERE post_type = %s ORDER BY ID", self::SRC_CPT
		) );
		foreach ( $posts as $post ) {
			$old = (int) $post->ID;
			if ( self::map_get( 'forms', $old ) ) { $res['skipped']++; continue; }
			$doc = get_post_meta( $old, self::SRC_META, true );
			$doc = is_array( $doc ) ? $doc : json_decode( (string) $doc, true );
			$schema = self::transform_schema( is_array( $doc ) ? $doc : [] );

			$new_id = wp_insert_post( [
				'post_type'   => \Oikode\Forms\Storage\FormRepository::CPT,
				'post_title'  => $post->post_title,
				'post_status' => 'publish' === $post->post_status ? 'publish' : 'draft',
				'post_date'   => $post->post_date,
			], true );
			if ( is_wp_error( $new_id ) || ! $new_id ) { continue; }
			update_post_meta( $new_id, FormSchema::META, wp_slash( wp_json_encode( $schema ) ) );
			update_post_meta( $new_id, '_okf_migrated_from', 'vrf_form:' . $old );
			self::map_put( 'forms', $old, (int) $new_id );
			$res['migrated']++;
		}
		return $res;
	}

	/** vrf_doc {pages,containers,fields,settings,mail} → okf_schema (gleiche Top-Level-Keys, anderes Feld-Modell). */
	private static function transform_schema( array $doc ): array {
		$fields = [];
		foreach ( (array) ( $doc['fields'] ?? [] ) as $f ) {
			if ( ! is_array( $f ) ) { continue; }
			$nf = self::transform_field( $f );
			if ( $nf ) { $fields[] = $nf; }
		}

		// Container: Reihenfolge über order; Felder per container_id zugeordnet.
		$containers = [];
		$conts      = array_values( array_filter( (array) ( $doc['containers'] ?? [] ) ) );
		usort( $conts, fn( $a, $b ) => ( $a['order'] ?? 0 ) <=> ( $b['order'] ?? 0 ) );
		foreach ( $conts as $c ) {
			$cid  = (string) ( $c['id'] ?? '' );
			$fids = [];
			foreach ( $fields as $nf ) {
				if ( ( $nf['container'] ?? '' ) === $cid ) { $fids[] = $nf['id']; }
			}
			// Felder ohne Container wandern in den ersten Container.
			$containers[] = [
				'id'     => $cid ?: 'c_' . wp_generate_password( 8, false ),
				'title'  => (string) ( $c['label'] ?? '' ),
				'layout' => (string) min( 3, max( 1, (int) ( $c['columns'] ?? 1 ) ) ),
				'fields' => $fids,
			];
		}
		// Felder ohne gültigen Container einsammeln.
		$known = array_flip( wp_list_pluck( $containers, 'id' ) );
		if ( $containers ) {
			$rest = [];
			foreach ( $fields as $nf ) {
				if ( ! isset( $known[ (string) ( $nf['container'] ?? '' ) ] ) ) { $rest[] = $nf['id']; }
			}
			foreach ( $rest as $fid ) { $containers[0]['fields'][] = $fid; }
		}

		$pages = [];
		foreach ( array_values( array_filter( (array) ( $doc['pages'] ?? [] ) ) ) as $pg ) {
			$pid  = (string) ( $pg['id'] ?? '' );
			$cids = [];
			foreach ( $containers as $c ) {
				// vrf-Container tragen page_id; okf-Seiten referenzieren Container-IDs.
				$src = null;
				foreach ( $conts as $cc ) { if ( ( $cc['id'] ?? '' ) === $c['id'] ) { $src = $cc; break; } }
				if ( $src && (string) ( $src['page_id'] ?? '' ) === $pid ) { $cids[] = $c['id']; }
			}
			$pages[] = [ 'id' => $pid ?: 'p_' . wp_generate_password( 8, false ), 'title' => (string) ( $pg['title'] ?? '' ), 'containers' => $cids ];
		}
		if ( ! $pages && $containers ) {
			$pages = [ [ 'id' => 'p_' . wp_generate_password( 8, false ), 'title' => '', 'containers' => wp_list_pluck( $containers, 'id' ) ] ];
		}
		// Container ohne Seite an die erste Seite hängen.
		if ( $pages ) {
			$assigned = array_flip( array_merge( ...array_map( fn( $p ) => $p['containers'], $pages ) ) );
			foreach ( $containers as $c ) {
				if ( ! isset( $assigned[ $c['id'] ] ) ) { $pages[0]['containers'][] = $c['id']; }
			}
		}

		return [
			'version'    => 1,
			'pages'      => $pages,
			'containers' => $containers,
			'fields'     => $fields,
			'mail'       => is_array( $doc['mail'] ?? null ) ? $doc['mail'] : [],
			'settings'   => is_array( $doc['settings'] ?? null ) ? $doc['settings'] : [],
		];
	}

	private static function transform_field( array $f ): ?array {
		$type = sanitize_key( $f['type'] ?? 'text' );
		// Typ-Mapping vrf → okf (1:1 wo möglich).
		$map = [
			'phone' => 'phone',
		];
		$type = $map[ $type ] ?? $type;
		if ( 'checkbox' === $type && ! empty( $f['options'] ) ) {
			$type = 'checkboxes';
		}
		$nf = [
			'id'          => (string) ( $f['id'] ?? 'f_' . wp_generate_password( 8, false ) ),
			'type'        => $type,
			'label'       => (string) ( $f['label'] ?? '' ),
			'name'        => sanitize_key( $f['admin_label'] ?? '' ) ?: sanitize_key( (string) ( $f['id'] ?? '' ) ),
			'required'    => ! empty( $f['required'] ),
			'placeholder' => (string) ( $f['placeholder'] ?? '' ),
			'help'        => (string) ( $f['help'] ?? '' ),
			'container'   => (string) ( $f['container_id'] ?? '' ),
			'width'       => self::map_width( (int) ( $f['width'] ?? 100 ) ),
		];
		if ( ! empty( $f['options'] ) && is_array( $f['options'] ) ) {
			$nf['options'] = array_values( array_map( 'strval', $f['options'] ) );
		}
		if ( in_array( $type, [ 'html', 'paragraph' ], true ) && isset( $f['content'] ) ) {
			$nf['content'] = (string) $f['content'];
		}
		if ( 'image' === $type && isset( $f['content'] ) ) {
			$nf['url'] = (string) $f['content'];
			$nf['alt'] = (string) ( $f['alt'] ?? '' );
		}
		if ( 'consent' === $type ) {
			$nf['checkbox_label'] = (string) ( $f['content'] ?? '' );
			$nf['consent_url']    = (string) ( $f['consent_url'] ?? '' );
		}
		if ( 'newsletter' === $type ) {
			$nf['checkbox_label'] = (string) ( $f['content'] ?? '' );
			// av-Gruppen-ID auf oknl-Gruppen-ID mappen, falls die oknl-Migration lief.
			$gid = (int) ( $f['newsletter_group_id'] ?? 0 );
			if ( $gid ) {
				$gm = get_option( 'oknl_mig_av_map', [] );
				$nf['nl_group'] = (int) ( $gm['groups'][ $gid ] ?? $gid );
			}
		}
		if ( ! empty( $f['conditions'] ) && is_array( $f['conditions'] ) ) {
			$nf['conditions'] = $f['conditions'];
		}
		return $nf;
	}

	private static function map_width( int $pct ): string {
		if ( $pct <= 40 ) { return 'third'; }
		if ( $pct <= 80 ) { return 'half'; }
		return 'full';
	}

	/* ---------------- Einträge ---------------- */

	private static function migrate_entries(): array {
		global $wpdb;
		$src = self::p() . 'vrf_entries';
		$dst = self::p() . 'okf_entries';
		$res = [ 'migrated' => 0, 'linked' => 0, 'skipped' => 0 ];
		foreach ( $wpdb->get_results( "SELECT * FROM {$src} ORDER BY id", ARRAY_A ) as $e ) {
			$old = (int) $e['id'];
			if ( self::map_get( 'entries', $old ) ) { $res['skipped']++; continue; }
			$form = self::map_get( 'forms', (int) $e['form_id'] );
			if ( ! $form ) { continue; } // Formular nicht migriert → Eintrag hängen lassen
			$status = in_array( $e['status'], [ 'read', 'archived' ], true ) ? (string) $e['status'] : 'new';
			$ok = $wpdb->insert( $dst, [
				'form_id'      => $form,
				'entry_number' => (int) $e['entry_number'],
				'entry_data'   => $e['entry_data'],
				'status'       => $status,
				'ip'           => $e['ip_address'],
				'user_agent'   => $e['user_agent'],
				'created_at'   => $e['created_at'] ?: current_time( 'mysql' ),
			] );
			if ( $ok ) { self::map_put( 'entries', $old, (int) $wpdb->insert_id ); $res['migrated']++; }
		}
		return $res;
	}

	private static function migrate_mail_log(): array {
		global $wpdb;
		$src = self::p() . 'vrf_mail_log';
		$dst = self::p() . 'okf_mail_log';
		$res = [ 'migrated' => 0, 'linked' => 0, 'skipped' => 0 ];
		foreach ( $wpdb->get_results( "SELECT * FROM {$src} ORDER BY id", ARRAY_A ) as $l ) {
			$old = (int) $l['id'];
			if ( self::map_get( 'mail_log', $old ) ) { $res['skipped']++; continue; }
			$ok = $wpdb->insert( $dst, [
				'form_id'      => $l['form_id'] ? self::map_get( 'forms', (int) $l['form_id'] ) : null,
				'type'         => substr( (string) $l['mail_type'], 0, 30 ),
				'recipients'   => $l['recipients'],
				'subject'      => null,
				'status'       => (string) $l['status'],
				'transport'    => (string) $l['transport'],
				'attachments'  => (string) $l['attachments'],
				'error'        => $l['error_code'],
				'created_at'   => $l['created_at'] ?: current_time( 'mysql' ),
			] );
			if ( $ok ) { self::map_put( 'mail_log', $old, (int) $wpdb->insert_id ); $res['migrated']++; }
		}
		return $res;
	}
}
