<?php
/**
 * Einzeilige Input-Feldtypen: text, email, phone, url, number, password, hidden.
 */

namespace Oikode\Forms\Domain\FieldTypes;

use Oikode\Forms\Domain\AbstractFieldType;

defined( 'ABSPATH' ) || exit;

class TextType extends AbstractFieldType {
	public function type(): string { return 'text'; }
	public function label(): string { return __( 'Text', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-editor-textcolor'; }

	protected function input_type(): string { return 'text'; }

	public function render( array $field, array $ctx = [] ): string {
		$inner = sprintf(
			'<input type="%s" id="%s" name="%s" value="%s"%s>',
			esc_attr( $this->input_type() ),
			esc_attr( $this->input_id( $field ) ),
			esc_attr( $this->input_name( $field ) ),
			esc_attr( $this->value( $field, $ctx ) ),
			$this->attrs( [
				'placeholder' => $field['placeholder'] ?? '',
				'required'    => ! empty( $field['required'] ),
			] )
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

class EmailType extends TextType {
	public function type(): string { return 'email'; }
	public function label(): string { return __( 'E-Mail', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-email'; }
	protected function input_type(): string { return 'email'; }

	public function validate( array $field, $value ) {
		$req = $this->check_required( $field, (string) $value );
		if ( is_wp_error( $req ) ) {
			return $req;
		}
		if ( '' !== trim( (string) $value ) && ! is_email( (string) $value ) ) {
			return new \WP_Error( 'okf_email', __( 'Please enter a valid email address.', 'oikode-forms' ) );
		}
		return true;
	}
}

class PhoneType extends TextType {
	public function type(): string { return 'phone'; }
	public function label(): string { return __( 'Phone', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-phone'; }
	protected function input_type(): string { return 'tel'; }
}

class UrlType extends TextType {
	public function type(): string { return 'url'; }
	public function label(): string { return __( 'URL', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-admin-links'; }
	protected function input_type(): string { return 'url'; }

	public function validate( array $field, $value ) {
		$req = $this->check_required( $field, (string) $value );
		if ( is_wp_error( $req ) ) {
			return $req;
		}
		if ( '' !== trim( (string) $value ) && ! filter_var( $value, FILTER_VALIDATE_URL ) ) {
			return new \WP_Error( 'okf_url', __( 'Please enter a valid URL.', 'oikode-forms' ) );
		}
		return true;
	}
}

class NumberType extends TextType {
	public function type(): string { return 'number'; }
	public function label(): string { return __( 'Number', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-calculator'; }
	protected function input_type(): string { return 'number'; }

	public function settings(): array {
		return array_merge( parent::settings(), [ 'min', 'max', 'step' ] );
	}

	public function render( array $field, array $ctx = [] ): string {
		$inner = sprintf(
			'<input type="number" id="%s" name="%s" value="%s"%s>',
			esc_attr( $this->input_id( $field ) ),
			esc_attr( $this->input_name( $field ) ),
			esc_attr( $this->value( $field, $ctx ) ),
			$this->attrs( [
				'placeholder' => $field['placeholder'] ?? '',
				'min'         => $field['min'] ?? null,
				'max'         => $field['max'] ?? null,
				'step'        => $field['step'] ?? null,
				'required'    => ! empty( $field['required'] ),
			] )
		);
		return $this->wrap( $field, $inner, $ctx );
	}

	public function validate( array $field, $value ) {
		$req = $this->check_required( $field, (string) $value );
		if ( is_wp_error( $req ) || '' === trim( (string) $value ) ) {
			return $req;
		}
		if ( ! is_numeric( $value ) ) {
			return new \WP_Error( 'okf_number', __( 'Please enter a number.', 'oikode-forms' ) );
		}
		$num = (float) $value;
		if ( isset( $field['min'] ) && '' !== (string) $field['min'] && $num < (float) $field['min'] ) {
			return new \WP_Error( 'okf_min', __( 'Value is too small.', 'oikode-forms' ) );
		}
		if ( isset( $field['max'] ) && '' !== (string) $field['max'] && $num > (float) $field['max'] ) {
			return new \WP_Error( 'okf_max', __( 'Value is too large.', 'oikode-forms' ) );
		}
		return true;
	}
}

class PasswordType extends TextType {
	public function type(): string { return 'password'; }
	public function label(): string { return __( 'Password', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-lock'; }
	protected function input_type(): string { return 'password'; }
}

class HiddenType extends TextType {
	public function type(): string { return 'hidden'; }
	public function label(): string { return __( 'Hidden field', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-hidden'; }

	public function settings(): array {
		return [ 'name', 'default', 'conditions' ];
	}

	public function render( array $field, array $ctx = [] ): string {
		return sprintf(
			'<input type="hidden" name="%s" value="%s">',
			esc_attr( $this->input_name( $field ) ),
			esc_attr( $this->value( $field, $ctx ) )
		);
	}
}
