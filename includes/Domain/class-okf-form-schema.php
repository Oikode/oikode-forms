<?php
/**
 * FormSchema: normalisiert das JSON-Form-Schema (_okf_form).
 *
 * Struktur:
 *   version   int
 *   pages     [ {id,title,containers:[containerId]} ]
 *   containers[ {id,title,layout:'1'|'2'|'3',fields:[fieldId]} ]
 *   fields    [ {id,type,label,name,required,...,container,page} ]
 *   mail      {notification_to,notification_subject,notification_body,
 *              confirm_enabled,confirm_to_field,confirm_subject,confirm_body}
 *   settings  {submit_label,success_message,store_entries,send_notification,
 *              send_confirmation,show_title}
 */

namespace Oikode\Forms\Domain;

defined( 'ABSPATH' ) || exit;

final class FormSchema {

	const VERSION = 2;
	const META    = '_okf_form';

	public static function defaults(): array {
		return [
			'version'    => self::VERSION,
			'pages'      => [],
			'containers' => [],
			'fields'     => [],
			'mail'       => [
				'notification_to'      => '',
				'notification_subject' => '',
				'notification_body'    => '',
				'confirm_enabled'      => false,
				'confirm_to_field'     => '',
				'confirm_subject'      => '',
				'confirm_body'         => '',
				'routing'              => [ 'field' => '', 'map' => [] ],
			],
			'settings'   => [
				'submit_label'       => __( 'Submit', 'oikode-forms' ),
				'success_message'    => __( 'Thank you! Your submission was received.', 'oikode-forms' ),
				'store_entries'      => true,
				'send_notification'  => true,
				'send_confirmation'  => false,
				'show_title'         => false,
				'redirect_url'       => '',
				'ajax_submit'        => false,
				'feedback_summary'   => false,
				'feedback_fields'    => [], // leer = alle Eingabefelder
				'feedback_format'    => 'table', // table|list
			],
		];
	}

	/** Rohdaten → normalisiertes Schema. */
	public static function normalize( $raw ): array {
		$schema = self::defaults();
		if ( is_string( $raw ) ) {
			$raw = json_decode( $raw, true );
		}
		if ( ! is_array( $raw ) ) {
			return $schema;
		}

		foreach ( [ 'pages', 'containers', 'fields' ] as $key ) {
			if ( isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ) {
				$schema[ $key ] = array_values( $raw[ $key ] );
			}
		}
		foreach ( [ 'mail', 'settings' ] as $key ) {
			if ( isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ) {
				$schema[ $key ] = array_merge( $schema[ $key ], $raw[ $key ] );
			}
		}

		// Felder normalisieren + ID/Name sicherstellen.
		foreach ( $schema['fields'] as $i => $f ) {
			$schema['fields'][ $i ] = self::normalize_field( $f );
		}

		// Mindestens eine Seite + ein Container, wenn Felder existieren.
		if ( $schema['fields'] && ! $schema['containers'] ) {
			$cid = 'c_' . wp_generate_password( 8, false );
			$schema['containers'] = [ [ 'id' => $cid, 'title' => '', 'layout' => '1', 'fields' => wp_list_pluck( $schema['fields'], 'id' ) ] ];
		}
		if ( $schema['containers'] && ! $schema['pages'] ) {
			$schema['pages'] = [ [ 'id' => 'p_' . wp_generate_password( 8, false ), 'title' => '', 'containers' => wp_list_pluck( $schema['containers'], 'id' ) ] ];
		}

		return $schema;
	}

	/** Einzelnes Feld normalisieren (auch für Einzel-Render/Preview). */
	public static function normalize_field( $f ): array {
		$f = is_array( $f ) ? $f : [];
		$f['id']        = $f['id'] ?? 'f_' . wp_generate_password( 8, false );
		$f['type']      = isset( $f['type'] ) && FieldRegistry::get( $f['type'] ) ? $f['type'] : 'text';
		$f['label']     = (string) ( $f['label'] ?? '' );
		$f['name']      = sanitize_key( $f['name'] ?? $f['id'] );
		$f['required']  = ! empty( $f['required'] );
		$f['width']     = in_array( $f['width'] ?? '', [ 'full', 'half', 'third' ], true ) ? $f['width'] : 'full';
		$f['container'] = (string) ( $f['container'] ?? '' );
		return $f;
	}

	/** Nur Eingabefelder (keine Layout-Elemente). */
	public static function input_fields( array $schema ): array {
		return array_values( array_filter( $schema['fields'], function ( $f ) {
			$t = FieldRegistry::get( $f['type'] );
			return $t && $t->is_input();
		} ) );
	}

	/** Feld nach ID. */
	public static function field( array $schema, string $id ): ?array {
		foreach ( $schema['fields'] as $f ) {
			if ( $f['id'] === $id ) {
				return $f;
			}
		}
		return null;
	}

	/** Felder in Render-Reihenfolge: Seiten → Container → Felder. */
	public static function ordered( array $schema ): array {
		$by_id     = [];
		$by_cont   = [];
		foreach ( $schema['fields'] as $f ) {
			$by_id[ $f['id'] ] = $f;
			$by_cont[ $f['container'] ][] = $f['id'];
		}
		$cont_by_id = [];
		foreach ( $schema['containers'] as $c ) {
			$cont_by_id[ $c['id'] ?? '' ] = $c;
		}

		$pages = [];
		foreach ( $schema['pages'] as $p ) {
			$containers = [];
			foreach ( (array) ( $p['containers'] ?? [] ) as $cid ) {
				$c = $cont_by_id[ $cid ] ?? null;
				if ( ! $c ) {
					continue;
				}
				$fids = $c['fields'] ?? ( $by_cont[ $cid ] ?? [] );
				$containers[] = [
					'id'     => $cid,
					'title'  => $c['title'] ?? '',
					'layout' => $c['layout'] ?? '1',
					'fields' => array_values( array_filter( array_map( fn( $fid ) => $by_id[ $fid ] ?? null, $fids ) ) ),
				];
			}
			$pages[] = [ 'id' => $p['id'] ?? '', 'title' => $p['title'] ?? '', 'containers' => $containers ];
		}
		return $pages;
	}
}
