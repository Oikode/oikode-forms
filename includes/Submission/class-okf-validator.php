<?php
/**
 * Validator: läuft über alle Input-Felder, sammelt Fehler + bereinigte Werte.
 */

namespace Oikode\Forms\Submission;

use Oikode\Forms\Domain\Conditions;
use Oikode\Forms\Domain\FieldRegistry;
use Oikode\Forms\Domain\FormSchema;

defined( 'ABSPATH' ) || exit;

final class Validator {

	/**
	 * @return array{values:array, errors:array<string,string>}
	 */
	public static function run( array $schema, array $post, array $files ): array {
		$values = [];
		$errors = [];
		$raw    = $post['okf_f'] ?? [];

		foreach ( FormSchema::input_fields( $schema ) as $f ) {
			$name = $f['name'];

			// Bedingt ausgeblendete Felder: kein Wert, keine Prüfung.
			if ( ! empty( $f['conditions'] ) && ! Conditions::met( $f['conditions'], is_array( $raw ) ? $raw : [] ) ) {
				continue;
			}

			$type = FieldRegistry::get( $f['type'] );

			if ( 'file' === $f['type'] ) {
				$val = $files[ $name ] ?? [];
				if ( is_wp_error( $val ) ) {
					$errors[ $f['id'] ] = $val->get_error_message();
					continue;
				}
			} else {
				$rv  = $raw[ $name ] ?? '';
				$val = is_array( $rv )
					? array_map( 'sanitize_text_field', $rv )
					: sanitize_textarea_field( (string) $rv );
			}

			$res = $type->validate( $f, $val );
			if ( is_wp_error( $res ) ) {
				$errors[ $f['id'] ] = $res->get_error_message();
				continue;
			}
			$values[ $name ] = $val;
		}

		return [ 'values' => $values, 'errors' => $errors ];
	}
}
