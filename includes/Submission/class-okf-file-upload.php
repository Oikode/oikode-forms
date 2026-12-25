<?php
/**
 * FileUpload: $_FILES['okf_files'] → Uploads nach uploads/okf-uploads/,
 * Whitelist-Extensions + Größenlimit aus den Einstellungen.
 */

namespace Oikode\Forms\Submission;

use Oikode\Forms\Settings;

defined( 'ABSPATH' ) || exit;

final class FileUpload {

	/**
	 * Verarbeitet alle Dateien eines Feldes.
	 *
	 * @return array|\WP_Error Liste gespeicherter Dateien [name,path,url,size]
	 */
	public static function handle( array $field ) {
		$name  = $field['name'];
		$files = $_FILES['okf_files'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $files || empty( $files['name'][ $name ] ) ) {
			return [];
		}

		$multi  = ! empty( $field['multiple'] );
		$names  = (array) $files['name'][ $name ];
		$tmps   = (array) $files['tmp_name'][ $name ];
		$sizes  = (array) $files['size'][ $name ];
		$errors = (array) $files['error'][ $name ];

		$allowed = array_map( 'strtolower', array_filter( array_map( 'trim', explode( ',', (string) Settings::get( 'upload_types' ) ) ) ) );
		$max     = (int) Settings::get( 'upload_max_mb' ) * MB_IN_BYTES;
		$dir     = self::upload_dir();
		$saved   = [];

		foreach ( $names as $i => $orig ) {
			if ( ! $multi && $i > 0 ) {
				break;
			}
			if ( UPLOAD_ERR_NO_FILE === (int) $errors[ $i ] ) {
				continue;
			}
			if ( UPLOAD_ERR_OK !== (int) $errors[ $i ] ) {
				return new \WP_Error( 'okf_upload', __( 'Upload failed.', 'oikode-forms' ) );
			}
			if ( (int) $sizes[ $i ] > $max ) {
				return new \WP_Error( 'okf_upload_size', __( 'File is too large.', 'oikode-forms' ) );
			}
			$ext = strtolower( pathinfo( (string) $orig, PATHINFO_EXTENSION ) );
			if ( $allowed && ! in_array( $ext, $allowed, true ) ) {
				return new \WP_Error( 'okf_upload_type', __( 'File type not allowed.', 'oikode-forms' ) );
			}
			$fname = wp_unique_filename( $dir['path'], sanitize_file_name( (string) $orig ) );
			$dest  = trailingslashit( $dir['path'] ) . $fname;
			if ( ! move_uploaded_file( $tmps[ $i ], $dest ) && ! rename( $tmps[ $i ], $dest ) ) {
				return new \WP_Error( 'okf_upload_move', __( 'Could not store the file.', 'oikode-forms' ) );
			}
			$saved[] = [ 'name' => $fname, 'path' => $dest, 'url' => trailingslashit( $dir['url'] ) . $fname, 'size' => (int) $sizes[ $i ] ];
		}
		return $saved;
	}

	private static function upload_dir(): array {
		$up  = wp_upload_dir();
		$dir = [ 'path' => trailingslashit( $up['basedir'] ) . 'okf-uploads', 'url' => trailingslashit( $up['baseurl'] ) . 'okf-uploads' ];
		if ( ! is_dir( $dir['path'] ) ) {
			wp_mkdir_p( $dir['path'] );
			file_put_contents( $dir['path'] . '/index.php', "<?php // Silence is golden." );
		}
		return $dir;
	}
}
