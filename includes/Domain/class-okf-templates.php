<?php
/**
 * Templates: eingebaute Formular-Vorlagen + eigene (Option okf_templates).
 * Keys: 'b:<key>' für eingebaute, 'c:<name>' für eigene.
 */

namespace Oikode\Forms\Domain;

defined( 'ABSPATH' ) || exit;

final class Templates {

	const OPTION = 'okf_templates';

	/** @return array<string,array{label:string,schema:array}> */
	public static function builtin(): array {
		$mk = fn( $fields ) => [
			'version'    => FormSchema::VERSION,
			'pages'      => [ [ 'id' => 'tp1', 'title' => '', 'containers' => [ 'tc1' ] ] ],
			'containers' => [ [ 'id' => 'tc1', 'title' => '', 'layout' => '1', 'fields' => wp_list_pluck( $fields, 'id' ) ] ],
			'fields'     => $fields,
			'mail'       => [
				'notification_to'      => '',
				'notification_subject' => '{form_title}: Neue Nachricht von {name}',
				'notification_body'    => '',
				'confirm_enabled'      => false,
				'confirm_to_field'     => 'email',
				'confirm_subject'      => __( 'Thanks for your message', 'oikode-forms' ),
				'confirm_body'         => '',
				'routing'              => [ 'field' => '', 'map' => [] ],
			],
			'settings'   => FormSchema::defaults()['settings'],
		];

		return [
			'kontakt'   => [
				'label'  => __( 'Contact form', 'oikode-forms' ),
				'schema' => $mk( [
					[ 'id' => 'tk1', 'type' => 'text', 'label' => __( 'Name', 'oikode-forms' ), 'name' => 'name', 'required' => true ],
					[ 'id' => 'tk2', 'type' => 'email', 'label' => __( 'E-Mail', 'oikode-forms' ), 'name' => 'email', 'required' => true ],
					[ 'id' => 'tk3', 'type' => 'text', 'label' => __( 'Subject', 'oikode-forms' ), 'name' => 'subject' ],
					[ 'id' => 'tk4', 'type' => 'textarea', 'label' => __( 'Message', 'oikode-forms' ), 'name' => 'message', 'required' => true, 'rows' => 6 ],
					[ 'id' => 'tk5', 'type' => 'consent', 'label' => __( 'Privacy', 'oikode-forms' ), 'name' => 'consent', 'required' => true, 'checkbox_label' => __( 'I accept the privacy policy.', 'oikode-forms' ) ],
				] ),
			],
			'anmeldung' => [
				'label'  => __( 'Event registration', 'oikode-forms' ),
				'schema' => $mk( [
					[ 'id' => 'ta1', 'type' => 'text', 'label' => __( 'Name', 'oikode-forms' ), 'name' => 'name', 'required' => true ],
					[ 'id' => 'ta2', 'type' => 'email', 'label' => __( 'E-Mail', 'oikode-forms' ), 'name' => 'email', 'required' => true ],
					[ 'id' => 'ta3', 'type' => 'number', 'label' => __( 'Participants', 'oikode-forms' ), 'name' => 'participants', 'min' => 1, 'max' => 20, 'default' => 1, 'width' => 'half' ],
					[ 'id' => 'ta4', 'type' => 'textarea', 'label' => __( 'Notes', 'oikode-forms' ), 'name' => 'notes', 'rows' => 4 ],
				] ),
			],
			'feedback'  => [
				'label'  => __( 'Feedback', 'oikode-forms' ),
				'schema' => $mk( [
					[ 'id' => 'tf1', 'type' => 'radio', 'label' => __( 'How satisfied are you?', 'oikode-forms' ), 'name' => 'rating', 'required' => true, 'options' => [ '1', '2', '3', '4', '5' ] ],
					[ 'id' => 'tf2', 'type' => 'textarea', 'label' => __( 'What did you like?', 'oikode-forms' ), 'name' => 'liked', 'rows' => 3 ],
					[ 'id' => 'tf3', 'type' => 'textarea', 'label' => __( 'What could we improve?', 'oikode-forms' ), 'name' => 'improve', 'rows' => 3 ],
					[ 'id' => 'tf4', 'type' => 'email', 'label' => __( 'E-Mail (optional)', 'oikode-forms' ), 'name' => 'email' ],
				] ),
			],
		];
	}

	/** @return array<string,array{label:string,schema:array}> */
	public static function custom(): array {
		return get_option( self::OPTION, [] ) ?: [];
	}

	/** Alle Vorlagen, Keys 'b:x' / 'c:x'. */
	public static function all(): array {
		$out = [];
		foreach ( self::builtin() as $k => $t ) {
			$out[ 'b:' . $k ] = $t;
		}
		foreach ( self::custom() as $k => $t ) {
			$out[ 'c:' . $k ] = $t;
		}
		return $out;
	}

	public static function get( string $key ): ?array {
		$all = self::all();
		return $all[ $key ] ?? null;
	}

	public static function save_custom( string $name, array $schema ): string {
		$key   = sanitize_key( $name ) ?: 'tpl_' . wp_generate_password( 6, false );
		$all   = self::custom();
		$all[ $key ] = [ 'label' => sanitize_text_field( $name ), 'schema' => $schema ];
		update_option( self::OPTION, $all );
		return $key;
	}

	public static function delete_custom( string $key ): void {
		$all = self::custom();
		unset( $all[ $key ] );
		update_option( self::OPTION, $all );
	}
}
