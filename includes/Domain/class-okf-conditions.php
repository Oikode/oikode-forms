<?php
/**
 * Conditions: wertet Feld-Bedingungen aus.
 * Modell: [{field:<name>, op:'eq|neq|contains|empty|not_empty', value:''}] — alle UND.
 * Referenz ist der Feld-`name` (Submission-Key), nicht die interne ID.
 */

namespace Oikode\Forms\Domain;

defined( 'ABSPATH' ) || exit;

final class Conditions {

	/** @return bool true = Feld sichtbar */
	public static function met( array $conds, array $values ): bool {
		foreach ( $conds as $c ) {
			if ( ! is_array( $c ) || empty( $c['field'] ) ) {
				continue;
			}
			if ( ! self::check( $c, $values[ $c['field'] ] ?? null ) ) {
				return false;
			}
		}
		return true;
	}

	private static function check( array $c, $val ): bool {
		$target = (string) ( $c['value'] ?? '' );
		$op     = $c['op'] ?? 'eq';
		$empty  = is_array( $val ) ? 0 === count( array_filter( $val ) ) : '' === trim( (string) $val );

		switch ( $op ) {
			case 'empty':
				return $empty;
			case 'not_empty':
				return ! $empty;
			case 'eq':
			case 'neq':
				$hit = is_array( $val ) ? in_array( $target, array_map( 'strval', $val ), true ) : ( (string) $val === $target );
				return 'eq' === $op ? $hit : ! $hit;
			case 'contains':
				if ( is_array( $val ) ) {
					return in_array( $target, array_map( 'strval', $val ), true );
				}
				return false !== stripos( (string) $val, $target );
		}
		return true;
	}
}
