<?php
/**
 * Layout-Feldtypen (keine Eingabe): heading, paragraph, divider, html, image.
 */

namespace Oikode\Forms\Domain\FieldTypes;

use Oikode\Forms\Domain\AbstractFieldType;

defined( 'ABSPATH' ) || exit;

abstract class AbstractLayoutType extends AbstractFieldType {
	public function group(): string { return 'layout'; }
	public function is_input(): bool { return false; }
	public function settings(): array { return [ 'content', 'width', 'conditions' ]; }
	public function validate( array $field, $value ) { return true; }
	public function format( array $field, $value ): string { return ''; }
}

class HeadingType extends AbstractLayoutType {
	public function type(): string { return 'heading'; }
	public function label(): string { return __( 'Heading', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-heading'; }

	public function settings(): array { return [ 'content', 'level', 'width', 'conditions' ]; }

	public function render( array $field, array $ctx = [] ): string {
		$level = in_array( $field['level'] ?? '', [ 'h2', 'h3', 'h4' ], true ) ? $field['level'] : 'h3';
		$inner = sprintf( '<%1$s class="okf-heading">%2$s</%1$s>', $level, esc_html( $field['content'] ?? $field['label'] ?? '' ) );
		return $this->wrap( $field, $inner, $ctx );
	}
}

class ParagraphType extends AbstractLayoutType {
	public function type(): string { return 'paragraph'; }
	public function label(): string { return __( 'Paragraph', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-text'; }

	public function render( array $field, array $ctx = [] ): string {
		$inner = '<p class="okf-paragraph">' . nl2br( esc_html( $field['content'] ?? '' ) ) . '</p>';
		return $this->wrap( $field, $inner, $ctx );
	}
}

class DividerType extends AbstractLayoutType {
	public function type(): string { return 'divider'; }
	public function label(): string { return __( 'Divider', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-minus'; }
	public function settings(): array { return [ 'width', 'conditions' ]; }

	public function render( array $field, array $ctx = [] ): string {
		return sprintf( '<div class="okf-field okf-type-divider okf-width-%s"><hr class="okf-divider"></div>', esc_attr( $field['width'] ?? 'full' ) );
	}
}

class HtmlType extends AbstractLayoutType {
	public function type(): string { return 'html'; }
	public function label(): string { return __( 'HTML', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-editor-code'; }

	public function render( array $field, array $ctx = [] ): string {
		$inner = '<div class="okf-html">' . wp_kses_post( $field['content'] ?? '' ) . '</div>';
		return $this->wrap( $field, $inner, $ctx );
	}
}

class ImageType extends AbstractLayoutType {
	public function type(): string { return 'image'; }
	public function label(): string { return __( 'Image', 'oikode-forms' ); }
	public function icon(): string { return 'dashicons-format-image'; }

	public function settings(): array { return [ 'url', 'alt', 'width', 'conditions' ]; }

	public function render( array $field, array $ctx = [] ): string {
		if ( empty( $field['url'] ) ) {
			return '';
		}
		$inner = sprintf( '<img class="okf-image" src="%s" alt="%s" loading="lazy">', esc_url( $field['url'] ), esc_attr( $field['alt'] ?? '' ) );
		return $this->wrap( $field, $inner, $ctx );
	}
}
