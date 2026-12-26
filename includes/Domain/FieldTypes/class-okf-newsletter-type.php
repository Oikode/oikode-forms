<?php
/**
 * Feldtyp „Newsletter": Opt-in-Checkbox (oikode-newsletter-Integration).
 */

namespace Oikode\Forms\Domain\FieldTypes;

defined( 'ABSPATH' ) || exit;

class NewsletterType extends CheckboxType {

	public function type(): string { return 'newsletter'; }
	public function label(): string { return __( 'Newsletter', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-email-alt'; }

	public function settings(): array {
		return [ 'label', 'name', 'required', 'checkbox_label', 'nl_group', 'help', 'width', 'conditions' ];
	}

	private function nl_available(): bool {
		return class_exists( '\Oikode\Newsletter\Domain\FormsApi' );
	}

	private function nl_groups(): array {
		if ( ! $this->nl_available() ) {
			return [];
		}
		return array_filter(
			\Oikode\Newsletter\Domain\FormsApi::groups(),
			function ( $g ) { return ! empty( $g['forms_enabled'] ); }
		);
	}

	public function render( array $field, array $ctx = [] ): string {
		if ( ! $this->nl_available() ) {
			return $this->wrap( $field, '<p class="okf-field-note">' . esc_html__( 'The newsletter plugin is not active.', 'oikode-forms' ) . '</p>', $ctx );
		}

		$out = parent::render( $field, $ctx );

		// Gruppen-Auswahl, wenn keine feste Gruppe gesetzt und mehrere verfügbar.
		$groups = $this->nl_groups();
		if ( empty( $field['nl_group'] ) && count( $groups ) > 1 ) {
			$gid    = esc_attr( $this->input_id( $field ) . '_group' );
			$opts   = sprintf( '<option value="">%s</option>', esc_html__( '— choose group —', 'oikode-forms' ) );
			foreach ( $groups as $g ) {
				$opts .= sprintf( '<option value="%d">%s</option>', (int) $g['id'], esc_html( $g['name'] ?? '' ) );
			}
			$out .= sprintf(
				'<div class="okf-field okf-nl-group"><label for="%s">%s</label><select id="%s" name="%s" class="okf-input">%s</select></div>',
				$gid, esc_html__( 'Newsletter group', 'oikode-forms' ), $gid,
				esc_attr( $this->input_name( $field ) . '_group' ), $opts
			);
		}
		return $out;
	}

	public function format( array $field, $value ): string {
		return empty( $value )
			? __( 'Not subscribed', 'oikode-forms' )
			: __( 'Subscribed', 'oikode-forms' );
	}
}
