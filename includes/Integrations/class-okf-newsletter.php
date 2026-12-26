<?php
/**
 * oikode-newsletter-Integration: verarbeitet Newsletter-Felder bei Submit.
 */

namespace Oikode\Forms\Integrations;

defined( 'ABSPATH' ) || exit;

class Newsletter {

	public static function register(): void {
		add_action( 'okf_submission', [ self::class, 'handle' ], 10, 3 );
	}

	public static function handle( array $form, array $values, int $entry_id ): void {
		if ( ! class_exists( '\Oikode\Newsletter\Domain\FormsApi' ) ) {
			return;
		}
		foreach ( (array) ( $form['schema']['fields'] ?? [] ) as $f ) {
			if ( 'newsletter' !== ( $f['type'] ?? '' ) ) {
				continue;
			}
			$name = $f['name'] ?? '';
			if ( '' === $name || empty( $values[ $name ] ) ) {
				continue;
			}
			self::request( $form, $f, $values, $entry_id );
		}
	}

	private static function request( array $form, array $field, array $values, int $entry_id ): void {
		$name  = $field['name'] ?? '';
		$email = self::find_email( $form, $values );
		if ( '' === $email ) {
			return;
		}

		$group_id = absint( $field['nl_group'] ?? 0 );
		if ( ! $group_id ) {
			$group_id = absint( $values[ $name . '_group' ] ?? 0 );
		}

		\Oikode\Newsletter\Domain\FormsApi::request_subscription( [
			'email'        => $email,
			'first_name'   => (string) self::find_named( $values, [ 'first_name', 'vorname', 'firstname' ] ),
			'last_name'    => (string) self::find_named( $values, [ 'last_name', 'nachname', 'lastname', 'name' ] ),
			'group_id'     => $group_id,
			'consent'      => true,
			'consent_text' => (string) ( $field['checkbox_label'] ?: ( $field['label'] ?? 'Newsletter' ) ),
			'form_id'      => (int) ( $form['id'] ?? 0 ),
			'entry_id'     => $entry_id,
			'field_id'     => (string) ( $field['id'] ?? '' ),
			'field_name'   => $name,
			'ip'           => sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ),
		] );
	}

	private static function find_email( array $form, array $values ): string {
		foreach ( (array) ( $form['schema']['fields'] ?? [] ) as $f ) {
			if ( 'email' !== ( $f['type'] ?? '' ) ) {
				continue;
			}
			$v = sanitize_email( $values[ $f['name'] ?? '' ] ?? '' );
			if ( '' !== $v ) {
				return $v;
			}
		}
		return '';
	}

	private static function find_named( array $values, array $keys ): string {
		foreach ( $keys as $k ) {
			if ( ! empty( $values[ $k ] ) && is_string( $values[ $k ] ) ) {
				return sanitize_text_field( $values[ $k ] );
			}
		}
		return '';
	}
}
