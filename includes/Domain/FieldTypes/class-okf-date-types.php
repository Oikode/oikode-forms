<?php
/**
 * Datums-Feldtypen: date, datetime.
 */

namespace Oikode\Forms\Domain\FieldTypes;

use Oikode\Forms\Domain\AbstractFieldType;

defined( 'ABSPATH' ) || exit;

class DateType extends AbstractFieldType {
	public function type(): string { return 'date'; }
	public function label(): string { return __( 'Date', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-calendar-alt'; }

	protected function html_input(): string { return 'date'; }
	protected function pattern(): string { return '/^\d{4}-\d{2}-\d{2}$/'; }

	public function render( array $field, array $ctx = [] ): string {
		$inner = sprintf(
			'<input type="%s" id="%s" name="%s" value="%s"%s>',
			esc_attr( $this->html_input() ),
			esc_attr( $this->input_id( $field ) ),
			esc_attr( $this->input_name( $field ) ),
			esc_attr( $this->value( $field, $ctx ) ),
			$this->attrs( [
				'min'      => $field['min'] ?? null,
				'max'      => $field['max'] ?? null,
				'required' => ! empty( $field['required'] ),
			] )
		);
		return $this->wrap( $field, $inner, $ctx );
	}

	public function validate( array $field, $value ) {
		$req = $this->check_required( $field, (string) $value );
		if ( is_wp_error( $req ) || '' === trim( (string) $value ) ) {
			return $req;
		}
		if ( ! preg_match( $this->pattern(), (string) $value ) ) {
			return new \WP_Error( 'okf_date', __( 'Please enter a valid date.', 'oikode-forms' ) );
		}
		return true;
	}

	public function format( array $field, $value ): string {
		return (string) $value;
	}
}

class DatetimeType extends DateType {
	public function type(): string { return 'datetime'; }
	public function label(): string { return __( 'Date & time', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-clock'; }
	protected function html_input(): string { return 'datetime-local'; }
	protected function pattern(): string { return '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/'; }
}
