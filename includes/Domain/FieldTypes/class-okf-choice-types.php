<?php
/**
 * Auswahl-Feldtypen: select, radio, checkbox, checkboxes, consent.
 */

namespace Oikode\Forms\Domain\FieldTypes;

use Oikode\Forms\Domain\AbstractFieldType;

defined( 'ABSPATH' ) || exit;

abstract class AbstractChoiceType extends AbstractFieldType {
	public function group(): string { return 'choice'; }

	public function settings(): array {
		return [ 'label', 'name', 'required', 'options', 'help', 'width', 'conditions' ];
	}

	protected function options( array $field ): array {
		$opts = $field['options'] ?? [];
		if ( is_string( $opts ) ) {
			$opts = array_filter( array_map( 'trim', explode( "\n", $opts ) ) );
		}
		return array_values( (array) $opts );
	}

	public function format( array $field, $value ): string {
		return is_array( $value ) ? implode( ', ', array_map( 'strval', $value ) ) : (string) $value;
	}
}

class SelectType extends AbstractChoiceType {
	public function type(): string { return 'select'; }
	public function label(): string { return __( 'Select', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-arrow-down-alt2'; }

	public function settings(): array {
		return array_merge( parent::settings(), [ 'placeholder' ] );
	}

	public function render( array $field, array $ctx = [] ): string {
		$val = $this->value( $field, $ctx );
		$out = sprintf(
			'<select id="%s" name="%s"%s>',
			esc_attr( $this->input_id( $field ) ),
			esc_attr( $this->input_name( $field ) ),
			$this->attrs( [ 'required' => ! empty( $field['required'] ) ] )
		);
		if ( '' !== (string) ( $field['placeholder'] ?? '' ) ) {
			$out .= '<option value="">' . esc_html( $field['placeholder'] ) . '</option>';
		}
		foreach ( $this->options( $field ) as $opt ) {
			$out .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( $opt ), selected( $val, $opt, false ), esc_html( $opt ) );
		}
		$out .= '</select>';
		return $this->wrap( $field, $out, $ctx );
	}

	public function validate( array $field, $value ) {
		$req = $this->check_required( $field, (string) $value );
		if ( is_wp_error( $req ) || '' === trim( (string) $value ) ) {
			return $req;
		}
		if ( ! in_array( (string) $value, $this->options( $field ), true ) ) {
			return new \WP_Error( 'okf_choice', __( 'Invalid selection.', 'oikode-forms' ) );
		}
		return true;
	}
}

class RadioType extends AbstractChoiceType {
	public function type(): string { return 'radio'; }
	public function label(): string { return __( 'Radio', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-marker'; }

	public function render( array $field, array $ctx = [] ): string {
		$val = $this->value( $field, $ctx );
		$out = '<div class="okf-opts">';
		foreach ( $this->options( $field ) as $i => $opt ) {
			$id  = $this->input_id( $field ) . '-' . $i;
			$out .= sprintf(
				'<label class="okf-opt" for="%s"><input type="radio" id="%s" name="%s" value="%s"%s%s> <span>%s</span></label>',
				esc_attr( $id ), esc_attr( $id ), esc_attr( $this->input_name( $field ) ), esc_attr( $opt ),
				checked( $val, $opt, false ),
				$this->attrs( [ 'required' => ! empty( $field['required'] ) ] ),
				esc_html( $opt )
			);
		}
		$out .= '</div>';
		return $this->wrap( $field, $out, $ctx );
	}

	public function validate( array $field, $value ) {
		$req = $this->check_required( $field, (string) $value );
		if ( is_wp_error( $req ) || '' === trim( (string) $value ) ) {
			return $req;
		}
		if ( ! in_array( (string) $value, $this->options( $field ), true ) ) {
			return new \WP_Error( 'okf_choice', __( 'Invalid selection.', 'oikode-forms' ) );
		}
		return true;
	}
}

class CheckboxType extends AbstractChoiceType {
	public function type(): string { return 'checkbox'; }
	public function label(): string { return __( 'Checkbox', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-yes'; }

	public function settings(): array {
		return [ 'label', 'name', 'required', 'checkbox_label', 'help', 'width', 'conditions' ];
	}

	public function render( array $field, array $ctx = [] ): string {
		$checked = '' !== $this->value( $field, $ctx ) && '0' !== $this->value( $field, $ctx );
		$inner   = sprintf(
			'<label class="okf-opt" for="%s"><input type="checkbox" id="%s" name="%s" value="1"%s%s> <span>%s</span></label>',
			esc_attr( $this->input_id( $field ) ), esc_attr( $this->input_id( $field ) ),
			esc_attr( $this->input_name( $field ) ),
			checked( $checked, true, false ),
			$this->attrs( [ 'required' => ! empty( $field['required'] ) ] ),
			esc_html( $field['checkbox_label'] ?? $field['label'] ?? '' )
		);
		return $this->wrap( $field, $inner, $ctx );
	}

	public function validate( array $field, $value ) {
		if ( ! empty( $field['required'] ) && empty( $value ) ) {
			return new \WP_Error( 'okf_required', __( 'This field is required.', 'oikode-forms' ) );
		}
		return true;
	}

	public function format( array $field, $value ): string {
		return empty( $value ) ? __( 'No', 'oikode-forms' ) : __( 'Yes', 'oikode-forms' );
	}
}

class CheckboxesType extends AbstractChoiceType {
	public function type(): string { return 'checkboxes'; }
	public function label(): string { return __( 'Checkboxes', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-yes-alt'; }

	public function render( array $field, array $ctx = [] ): string {
		$vals = (array) ( $ctx['values'][ $field['name'] ] ?? $field['default'] ?? [] );
		$out  = '<div class="okf-opts">';
		foreach ( $this->options( $field ) as $i => $opt ) {
			$id   = $this->input_id( $field ) . '-' . $i;
			$out .= sprintf(
				'<label class="okf-opt" for="%s"><input type="checkbox" id="%s" name="%s[]" value="%s"%s> <span>%s</span></label>',
				esc_attr( $id ), esc_attr( $id ), esc_attr( $this->input_name( $field ) ), esc_attr( $opt ),
				checked( in_array( $opt, $vals, true ), true, false ),
				esc_html( $opt )
			);
		}
		$out .= '</div>';
		return $this->wrap( $field, $out, $ctx );
	}

	public function validate( array $field, $value ) {
		$vals = array_filter( (array) $value, 'strlen' );
		if ( ! empty( $field['required'] ) && empty( $vals ) ) {
			return new \WP_Error( 'okf_required', __( 'Please select at least one option.', 'oikode-forms' ) );
		}
		$invalid = array_diff( $vals, $this->options( $field ) );
		if ( $invalid ) {
			return new \WP_Error( 'okf_choice', __( 'Invalid selection.', 'oikode-forms' ) );
		}
		return true;
	}
}

class ConsentType extends CheckboxType {
	public function type(): string { return 'consent'; }
	public function label(): string { return __( 'Consent', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-privacy'; }

	public function settings(): array {
		return [ 'label', 'name', 'required', 'checkbox_label', 'help', 'width', 'conditions' ];
	}
}
