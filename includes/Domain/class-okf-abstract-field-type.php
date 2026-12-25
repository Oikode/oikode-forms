<?php
/**
 * Basisklasse für Feldtypen: gemeinsame Render-/Validate-Helfer.
 */

namespace Oikode\Forms\Domain;

defined( 'ABSPATH' ) || exit;

abstract class AbstractFieldType implements FieldType {

	public function group(): string { return 'input'; }
	public function is_input(): bool { return true; }

	public function settings(): array {
		return [ 'label', 'name', 'required', 'placeholder', 'help', 'default', 'width', 'conditions' ];
	}

	/** HTML-Name im Formular (alle Feldwerte unter okf_f[]). */
	protected function input_name( array $field ): string {
		return 'okf_f[' . $field['name'] . ']';
	}

	protected function input_id( array $field ): string {
		return 'okf-' . $field['id'];
	}

	protected function value( array $field, array $ctx ): string {
		return (string) ( $ctx['values'][ $field['name'] ] ?? $field['default'] ?? '' );
	}

	protected function attrs( array $extra ): string {
		$out = '';
		foreach ( $extra as $k => $v ) {
			if ( true === $v ) {
				$out .= ' ' . $k;
			} elseif ( false !== $v && null !== $v && '' !== $v ) {
				$out .= ' ' . $k . '="' . esc_attr( $v ) . '"';
			}
		}
		return $out;
	}

	/** Field-Wrapper inkl. Label, Help-Text, Fehlermeldung. */
	protected function wrap( array $field, string $inner, array $ctx ): string {
		$id    = $this->input_id( $field );
		$error = $ctx['errors'][ $field['id'] ] ?? '';
		$cls   = 'okf-field okf-type-' . $field['type'] . ' okf-width-' . ( $field['width'] ?? 'full' );
		if ( $error ) {
			$cls .= ' has-error';
		}

		$req  = ! empty( $field['required'] ) ? ' <span class="okf-req" aria-hidden="true">*</span>' : '';
		$lbl  = '' !== (string) ( $field['label'] ?? '' )
			? sprintf( '<label class="okf-label" for="%s">%s%s</label>', esc_attr( $id ), esc_html( $field['label'] ), $req )
			: '';
		$help = '' !== (string) ( $field['help'] ?? '' )
			? '<span class="okf-help">' . esc_html( $field['help'] ) . '</span>'
			: '';
		$err  = $error ? '<span class="okf-error" role="alert">' . esc_html( $error ) . '</span>' : '';

		$cond = ! empty( $field['conditions'] ) && is_array( $field['conditions'] )
			? ' data-okf-cond="' . esc_attr( wp_json_encode( $field['conditions'] ) ) . '"'
			: '';
		return sprintf( '<div class="%s" data-field="%s"%s>%s%s%s%s</div>', esc_attr( $cls ), esc_attr( $field['id'] ), $cond, $lbl, $inner, $help, $err );
	}

	/** Pflichtfeld-Prüfung für Text-ähnliche Werte. */
	protected function check_required( array $field, $value ) {
		if ( ! empty( $field['required'] ) && '' === trim( (string) $value ) ) {
			return new \WP_Error( 'okf_required', __( 'This field is required.', 'oikode-forms' ) );
		}
		return true;
	}
}
