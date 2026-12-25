<?php
/**
 * Datei-Upload. Werte landen in $_FILES['okf_files'][name] — der SubmissionHandler
 * verarbeitet sie und speichert Attachment-Infos im Feldwert.
 */

namespace Oikode\Forms\Domain\FieldTypes;

use Oikode\Forms\Domain\AbstractFieldType;
use Oikode\Forms\Settings;

defined( 'ABSPATH' ) || exit;

class FileType extends AbstractFieldType {
	public function type(): string { return 'file'; }
	public function label(): string { return __( 'File upload', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-upload'; }

	public function settings(): array {
		return [ 'label', 'name', 'required', 'multiple', 'accept', 'help', 'width', 'conditions' ];
	}

	public function render( array $field, array $ctx = [] ): string {
		$inner = sprintf(
			'<input type="file" id="%s" name="okf_files[%s]%s"%s>',
			esc_attr( $this->input_id( $field ) ),
			esc_attr( $field['name'] ),
			! empty( $field['multiple'] ) ? '[]' : '',
			$this->attrs( [
				'accept'   => $field['accept'] ?? $this->accept_list(),
				'multiple' => ! empty( $field['multiple'] ),
				'required' => ! empty( $field['required'] ),
			] )
		);
		return $this->wrap( $field, $inner, $ctx );
	}

	protected function accept_list(): string {
		$exts = array_filter( array_map( 'trim', explode( ',', (string) Settings::get( 'upload_types' ) ) ) );
		return implode( ',', array_map( fn( $e ) => '.' . ltrim( $e, '.' ), $exts ) );
	}

	public function validate( array $field, $value ) {
		// $value ist der vom FileUpload normalisierte Array (attachments) oder '' bei Fehlversuch.
		$has = ! empty( $value );
		if ( ! empty( $field['required'] ) && ! $has ) {
			return new \WP_Error( 'okf_required', __( 'This field is required.', 'oikode-forms' ) );
		}
		return true;
	}

	public function format( array $field, $value ): string {
		$files = array_filter( (array) $value );
		if ( ! $files ) {
			return '';
		}
		$names = array_map( fn( $f ) => is_array( $f ) ? ( $f['name'] ?? '' ) : (string) $f, $files );
		return implode( ', ', array_filter( $names ) );
	}
}
