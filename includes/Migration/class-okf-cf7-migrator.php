<?php
/**
 * Cf7Migrator: Formulare aus Contact Form 7 (CPT wpcf7_contact_form,
 * Meta _form/_mail/_mail_2) nach oikode-forms importieren und
 * [contact-form-7]-Shortcodes in Inhalten durch [okf_form] ersetzen.
 * Idempotent via ID-Mapping-Option.
 */

namespace Oikode\Forms\Migration;

use Oikode\Forms\Storage\FormRepository;

defined( 'ABSPATH' ) || exit;

final class Cf7Migrator {

	const MAP_OPT = 'okf_mig_cf7_map';   // cf7_post_id => okf_form_id
	const SRC_CPT = 'wpcf7_contact_form';

	/** CF7-Typ → okf-Typ (nicht gemappte werden als text importiert). */
	const TYPE_MAP = [
		'text'       => 'text',
		'textarea'   => 'textarea',
		'email'      => 'email',
		'tel'        => 'phone',
		'url'        => 'url',
		'number'     => 'number',
		'date'       => 'date',
		'datetime'   => 'datetime',
		'file'       => 'file',
		'hidden'     => 'hidden',
		'password'   => 'password',
		'select'     => 'select',
		'checkbox'   => 'checkboxes',
		'radio'      => 'radio',
		'acceptance' => 'consent',
	];

	/** Map-Einträge normalisieren: cf7_id|titel => ['id'=>okf_id, 'variant'=>?string]. */
	private static function map(): array {
		$map = (array) get_option( self::MAP_OPT, [] );
		foreach ( $map as $k => $v ) {
			if ( is_numeric( $v ) ) {
				$map[ $k ] = [ 'id' => (int) $v, 'variant' => null ];
			}
		}
		return $map;
	}

	/**
	 * Fingerprint für Dedup: identische Feldstruktur + Mail-Templates
	 * (Empfänger ausgenommen) → gleiche Gruppe.
	 */
	private static function fingerprint( \WP_Post $p ): string {
		$norm = fn( $s ) => preg_replace( '/\s+/', ' ', (string) $s );
		$mail = get_post_meta( $p->ID, '_mail', true );
		$m2   = get_post_meta( $p->ID, '_mail_2', true );
		if ( is_array( $mail ) ) {
			unset( $mail['recipient'] );
		}
		if ( is_array( $m2 ) ) {
			unset( $m2['recipient'] );
		}
		return md5( $norm( get_post_meta( $p->ID, '_form', true ) ) . '|' . serialize( $mail ) . '|' . serialize( $m2 ) );
	}

	private static function recipient( \WP_Post $p ): string {
		$mail = get_post_meta( $p->ID, '_mail', true );
		return is_array( $mail ) ? trim( (string) ( $mail['recipient'] ?? '' ) ) : '';
	}

	/** WPCF7-Formulare vorhanden (Plugin muss nicht aktiv sein)? */
	public static function source_available(): bool {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status != 'trash'",
			self::SRC_CPT
		) ) > 0;
	}

	/** Übersicht für die Admin-Tabelle. */
	public static function report(): array {
		$map   = self::map();
		$posts = get_posts( [
			'post_type'      => self::SRC_CPT,
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'orderby'        => 'title',
			'order'          => 'ASC',
		] );
		$out    = [];
		$groups = [];
		foreach ( $posts as $p ) {
			$groups[ self::fingerprint( $p ) ][] = $p;
		}
		$dup_of = [];
		foreach ( $groups as $members ) {
			for ( $i = 1; $i < count( $members ); $i++ ) {
				$dup_of[ $members[ $i ]->ID ] = $members[0]->ID;
			}
		}
		foreach ( $posts as $p ) {
			$entry = $map[ $p->ID ] ?? null;
			$out[] = [
				'id'        => $p->ID,
				'title'     => $p->post_title,
				'recipient' => self::recipient( $p ),
				'dup_of'    => $dup_of[ $p->ID ] ?? 0,
				'migrated'  => $entry ? (int) $entry['id'] : 0,
				'variant'   => $entry['variant'] ?? null,
			];
		}
		return $out;
	}

	/** Plätze, die noch [contact-form-7] enthalten (post_content + _elementor_data). */
	public static function pending_rewrites(): array {
		global $wpdb;
		return [
			'posts'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_content LIKE '%[contact-form-7%' AND post_status NOT IN ('trash','inherit','auto-draft')" ),
			'elementor' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_data' AND meta_value LIKE '%contact-form-7%'" ),
		];
	}

	/**
	 * Komplettlauf: Formulare importieren + Verwendungen umschreiben.
	 * Für den Assistenten werden die Schritte einzeln aufgerufen
	 * (import_forms / rewrite) — run() bleibt als Convenience.
	 */
	public static function run(): array {
		$report = [
			'forms'    => self::import_forms(),
			'rewrites' => [ 'posts' => 0, 'elementor' => 0 ],
			'unmapped' => [],
		];
		$report['rewrites'] = self::rewrite_usages( self::map(), $report['unmapped'] );
		return $report;
	}

	/**
	 * Schritt 1: CF7-Formulare als okf-Formulare anlegen (idempotent).
	 * Identische Formulare (gleiche Felder + Mails, nur anderer Empfänger)
	 * werden zu EINEM okf-Formular zusammengeführt: Hidden-Feld ansprechpartner
	 * + Mail-Routing (Variante → Empfänger).
	 */
	public static function import_forms(): array {
		$map    = self::map();
		$report = [ 'migrated' => 0, 'linked' => 0, 'skipped' => 0 ];
		$posts  = get_posts( [
			'post_type' => self::SRC_CPT, 'posts_per_page' => -1, 'post_status' => 'any',
			'orderby' => 'ID', 'order' => 'ASC',
		] );

		$groups = [];
		foreach ( $posts as $p ) {
			$groups[ self::fingerprint( $p ) ][] = $p;
		}

		foreach ( $groups as $members ) {
			$rep = null;
			foreach ( $members as $m ) {
				if ( isset( $map[ $m->ID ] ) ) {
					$rep = $map[ $m->ID ];
					break;
				}
			}
			$recips = array_unique( array_filter( array_map( [ self::class, 'recipient' ], $members ) ) );
			$dedup  = count( $members ) > 1 && count( $recips ) > 1;

			if ( ! $rep ) {
				$schema = self::build_schema( $members[0] );
				if ( empty( $schema['fields'] ) ) {
					$report['skipped'] += count( $members );
					continue;
				}
				if ( $dedup ) {
					$routing = [];
					foreach ( $members as $m ) {
						$r = self::recipient( $m );
						if ( is_email( $r ) ) {
							$routing[ $m->post_title ] = $r;
						}
					}
					$schema['fields'][] = [
						'type' => 'hidden', 'name' => 'ansprechpartner',
						'label' => __( 'Contact person', 'oikode-forms' ), 'width' => 'full',
					];
					$schema['mail']['routing'] = [ 'field' => 'ansprechpartner', 'map' => $routing ];
				}
				$id = FormRepository::save( [
					'title'  => $members[0]->post_title,
					'slug'   => 'okf-' . sanitize_title( $members[0]->post_title ),
					'schema' => $schema,
				] );
				if ( is_wp_error( $id ) ) {
					$report['skipped'] += count( $members );
					continue;
				}
				$rep = [ 'id' => $id, 'variant' => null ];
				$report['migrated']++;
			}

			foreach ( $members as $m ) {
				if ( isset( $map[ $m->ID ] ) ) {
					$report['linked']++;
					continue;
				}
				$entry = [ 'id' => $rep['id'], 'variant' => $dedup ? $m->post_title : null ];
				$map[ $m->ID ]         = $entry;
				$map[ $m->post_title ] = $entry; // Titel-Alias für den Shortcode-Rewriter
				$report['linked']++;
			}
		}
		update_option( self::MAP_OPT, $map );
		return $report;
	}

	/** Schritt 2: [contact-form-7]-Verwendungen auf [okf_form] umschreiben. */
	public static function rewrite(): array {
		$unmapped = [];
		$stats    = self::rewrite_usages( self::map(), $unmapped );
		return [ 'rewrites' => $stats, 'unmapped' => $unmapped ];
	}

	/** CF7-Meta → okf-Schema. */
	public static function build_schema( \WP_Post $form ): array {
		$raw    = (string) get_post_meta( $form->ID, '_form', true );
		$mail   = get_post_meta( $form->ID, '_mail', true );
		$mail2  = get_post_meta( $form->ID, '_mail_2', true );
		$msgs   = get_post_meta( $form->ID, '_messages', true );

		$fields = [];
		if ( preg_match_all( '/\[([a-zA-Z0-9_*-]+)\s+([^\]]*)\]/', $raw, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $tags as $t ) {
				$type  = strtolower( rtrim( $t[1][0], '*' ) );
				$req   = str_ends_with( $t[1][0], '*' );
				$rest  = trim( $t[2][0] );
				if ( 'submit' === $type || 'response' === $type || 'recaptcha' === $type || 'quiz' === $type || 'captchac' === $type || 'captchar' === $type ) {
					continue; // Submit/Honeypot/Captcha: okf hat eigene Mechanik
				}
				// Tag-Args: erstes Token = Feldname, Rest = Optionen/Attribute
				if ( ! preg_match( '/^(\S+)\s*(.*)$/', $rest, $args ) ) {
					continue;
				}
				$name    = sanitize_key( $args[1] );
				$arg_str = $args[2] ?? '';
				if ( '' === $name ) {
					continue;
				}
				$options = [];
				if ( preg_match_all( '/"([^"]*)"/', $arg_str, $om ) ) {
					$options = $om[1];
				}
				$okf_type = self::TYPE_MAP[ $type ] ?? 'text';

				$field = [
					'type'     => $okf_type,
					'name'     => $name,
					'label'    => self::label_for( $raw, $t[0][1], $name ),
					'required' => $req,
					'width'    => 'full',
				];
				if ( $options && in_array( $okf_type, [ 'select', 'radio', 'checkboxes' ], true ) ) {
					$field['options'] = $options;
				}
				if ( 'consent' === $okf_type ) {
					$field['checkbox_label'] = self::acceptance_label( $raw, $t[0][1], $t[0][0] ) ?: ( $field['label'] ?: $name );
					$field['label']          = '';
					$field['required']       = true; // acceptance ist per Definition Pflicht
				}
				if ( preg_match( '/placeholder[: ]([^ ]|"[^"]*")/', $arg_str, $pm ) ) {
					$field['placeholder'] = trim( $pm[1], '"' );
				}
				$fields[] = $field;
			}
		}

		$out = [ 'fields' => $fields ];

		if ( is_array( $mail ) ) {
			$out['mail'] = [
				'notification_to'      => self::placeholders( (string) ( $mail['recipient'] ?? '' ) ),
				'notification_subject' => self::placeholders( (string) ( $mail['subject'] ?? '' ) ),
				'notification_body'    => self::placeholders( (string) ( $mail['body'] ?? '' ) ),
			];
			// additional_headers: Reply-To: [feld] → reply_to_field
			if ( preg_match( '/reply-to:\s*\[([a-z0-9_-]+)\]/i', (string) ( $mail['additional_headers'] ?? '' ), $rm ) ) {
				$out['mail']['reply_to_field'] = sanitize_key( $rm[1] );
			}
		}
		if ( is_array( $mail2 ) && ! empty( $mail2['active'] ) ) {
			$out['mail']['confirm_enabled']  = true;
			$out['settings']['send_confirmation'] = true;
			$out['mail']['confirm_subject']  = self::placeholders( (string) ( $mail2['subject'] ?? '' ) );
			$out['mail']['confirm_body']     = self::placeholders( (string) ( $mail2['body'] ?? '' ) );
			// Empfänger der Autoresponder-Mail = E-Mail-Feld des Formulars
			if ( preg_match( '/\[([a-z0-9_-]+)\]/i', (string) ( $mail2['recipient'] ?? '' ), $em ) ) {
				$out['mail']['confirm_to_field'] = sanitize_key( $em[1] );
			}
		}

		$out['settings'] = array_merge( $out['settings'] ?? [], [
			'success_message' => is_array( $msgs ) && ! empty( $msgs['mail_sent_ok'] )
				? (string) $msgs['mail_sent_ok']
				: '',
		] );
		// submit-Label aus [submit "…"]
		if ( preg_match( '/\[submit\s+"([^"]+)"\]/', $raw, $sm ) ) {
			$out['settings']['submit_label'] = $sm[1];
		}
		return $out;
	}

	/** Text innerhalb von [acceptance …] Label-Text [/acceptance]. */
	private static function acceptance_label( string $raw, int $tag_offset, string $tag_text ): string {
		$after = substr( $raw, $tag_offset + strlen( $tag_text ) );
		$end   = strpos( $after, '[/acceptance]' );
		if ( false !== $end ) {
			return trim( wp_strip_all_tags( substr( $after, 0, $end ) ) );
		}
		return '';
	}

	/** Label-Text: <label>…Text [tag]</label> → Text vor dem Tag. */
	private static function label_for( string $raw, int $tag_offset, string $fallback ): string {
		// letzte <label> vor dem Tag, die das Tag einschließt
		$before = substr( $raw, 0, $tag_offset );
		$lpos   = strrpos( $before, '<label>' );
		if ( false !== $lpos ) {
			$close = strrpos( $before, '</label>' );
			if ( false === $close || $close < $lpos ) {
				$text = trim( wp_strip_all_tags( substr( $before, $lpos + 7 ) ) );
				if ( '' !== $text ) {
					return $text;
				}
			}
		}
		return $fallback;
	}

	/** CF7-Platzhalter [your-name], [_site_title] → okf {your-name}, {site_name}. */
	private static function placeholders( string $text ): string {
		static $special = [
			'[_site_title]'        => '{site_name}',
			'[_site_admin_email]'  => '',
			'[_site_url]'          => '{site_name}',
		];
		$text = str_replace( '[_site_title]', '{site_name}', $text );
		$text = str_replace( '[_site_admin_email]', get_option( 'admin_email' ), $text );
		// Feld-Platzhalter [feld_name] → {feld_name}
		$text = preg_replace_callback( '/\[([a-zA-Z0-9_-]+)\]/', function ( $m ) {
			return str_starts_with( $m[1], '_' ) ? $m[0] : '{' . sanitize_key( $m[1] ) . '}';
		}, $text );
		return $text;
	}

	/**
	 * [contact-form-7 …] → [okf_form id="N"] in post_content + _elementor_data.
	 * Zuordnung über title="…" (immer vorhanden); Quote-Stil der Fundstelle wird beibehalten.
	 */
	private static function rewrite_usages( array $map, array &$unmapped ): array {
		global $wpdb;
		$stats = [ 'posts' => 0, 'elementor' => 0 ];
		$titles = [];
		foreach ( $map as $k => $v ) {
			if ( is_string( $k ) ) {
				$titles[ $k ] = $v;
			}
		}
		$replace = function ( string $content, bool $escape = false ) use ( $titles, &$unmapped ) {
			return preg_replace_callback(
				'/\[contact-form-7[^\]]*\]/',
				function ( $mm ) use ( $titles, &$unmapped, $escape ) {
					// title="X" oder title=\"X\" (escaptes JSON; \x5c = Backslash)
					if ( ! preg_match( '/title=\x5c?"([^"\x5c]+)/', $mm[0], $tm ) ) {
						$unmapped[] = $mm[0];
						return $mm[0];
					}
					$t = $tm[1];
					if ( ! isset( $titles[ $t ] ) ) {
						$unmapped[] = $mm[0];
						return $mm[0];
					}
					$entry   = is_array( $titles[ $t ] ) ? $titles[ $t ] : [ 'id' => (int) $titles[ $t ], 'variant' => null ];
					$variant = $entry['variant'] ? ' v_ansprechpartner="' . str_replace( [ '"', '\\' ], '', $entry['variant'] ) . '"' : '';
					$out     = '[okf_form id="' . (int) $entry['id'] . '"' . $variant . ']';
					// In _elementor_data (JSON) IMMER escapen — unabhängig vom Stil
					// der Fundstelle, sonst bleibt/ist das Meta kein valides JSON.
					return $escape || strpos( $mm[0], '\\"' ) !== false
						? str_replace( '"', '\\"', $out )
						: $out;
				},
				$content
			);
		};

		// post_content
		$rows = $wpdb->get_results( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_content LIKE '%[contact-form-7%' AND post_type != 'revision'" );
		foreach ( $rows as $r ) {
			$new = $replace( $r->post_content );
			if ( $new !== $r->post_content ) {
				$wpdb->update( $wpdb->posts, [ 'post_content' => $new ], [ 'ID' => $r->ID ] );
				$stats['posts']++;
			}
		}

		// _elementor_data (Meta vorher sichern)
		$rows = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_data' AND meta_value LIKE '%contact-form-7%'" );
		foreach ( $rows as $r ) {
			if ( ! get_post_meta( $r->post_id, '_elementor_data_pre_okf_cf7', true ) ) {
				$wpdb->insert( $wpdb->postmeta, [
					'post_id'    => $r->post_id,
					'meta_key'   => '_elementor_data_pre_okf_cf7',
					'meta_value' => $r->meta_value,
				] );
			}
			$new = $replace( $r->meta_value, true );
			if ( $new !== $r->meta_value ) {
				$wpdb->update( $wpdb->postmeta, [ 'meta_value' => $new ], [ 'post_id' => $r->post_id, 'meta_key' => '_elementor_data' ] );
				delete_post_meta( $r->post_id, '_elementor_css' );
				$stats['elementor']++;
			}
		}
		return $stats;
	}
}
