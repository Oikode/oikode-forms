<?php
/**
 * Gutenberg-Block "oikode-forms/form" (ServerSideRender).
 */

namespace Oikode\Forms\Integrations;

defined( 'ABSPATH' ) || exit;

final class Block {

	public static function register(): void {
		add_action( 'init', [ self::class, 'block' ] );
		// Gemeinsamer oikode-Bereich ganz oben (mit ct-suite etc., dedupe)
		add_filter( 'block_categories_all', function ( array $cats ) {
			$cats = array_values( array_filter( $cats, fn( $c ) => 'oikode-forms' !== ( $c['slug'] ?? '' ) ) );
			array_unshift( $cats, [ 'slug' => 'oikode-forms', 'title' => 'oikode · Formulare', 'icon' => null ] );
			return $cats;
		} );
	}

	public static function block(): void {
		register_block_type( OKF_DIR . 'block', [
			'render_callback' => [ self::class, 'render' ],
		] );
		register_block_type( OKF_DIR . 'block-feedback', [
			'render_callback' => [ self::class, 'render_feedback' ],
		] );
	}

	public static function render( array $attrs ): string {
		$id = absint( $attrs['formId'] ?? 0 );
		if ( ! $id ) {
			return '';
		}
		return Shortcode::render( [ 'id' => $id ] );
	}

	public static function render_feedback( array $attrs ): string {
		$out = '';
		if ( '' !== trim( (string) ( $attrs['heading'] ?? '' ) ) ) {
			$out .= '<h3 class="okf-feedback-heading">' . esc_html( $attrs['heading'] ) . '</h3>';
		}
		return $out . Shortcode::feedback( [ 'form' => absint( $attrs['formId'] ?? 0 ) ] );
	}
}
