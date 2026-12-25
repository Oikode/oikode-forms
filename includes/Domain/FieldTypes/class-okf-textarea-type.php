<?php
/**
 * Mehrzeiliger Text.
 */

namespace Oikode\Forms\Domain\FieldTypes;

use Oikode\Forms\Domain\AbstractFieldType;

defined( 'ABSPATH' ) || exit;

class TextareaType extends AbstractFieldType {
	public function type(): string { return 'textarea'; }
	public function label(): string { return __( 'Textarea', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-editor-paragraph'; }

	public function settings(): array {
		return array_merge( parent::settings(), [ 'rows' ] );
	}

	public function render( array $field, array $ctx = [] ): string {
		$inner = sprintf(
			'<textarea id="%s" name="%s"%s>%s</textarea>',
			esc_attr( $this->input_id( $field ) ),
			esc_attr( $this->input_name( $field ) ),
			$this->attrs( [
				'rows'        => absint( $field['rows'] ?? 4 ),
				'placeholder' => $field['placeholder'] ?? '',
				'required'    => ! empty( $field['required'] ),
			] ),
			esc_textarea( $this->value( $field, $ctx ) )
		);
		return $this->wrap( $field, $inner, $ctx );
	}

	public function validate( array $field, $value ) {
		return $this->check_required( $field, (string) $value );
	}

	public function format( array $field, $value ): string {
		return (string) $value;
	}
}
