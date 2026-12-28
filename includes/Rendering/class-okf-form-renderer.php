<?php
/**
 * FormRenderer: Schema → Frontend-HTML (Mehrseiten, Container-Grid, Felder).
 */

namespace Oikode\Forms\Rendering;

use Oikode\Forms\Domain\FieldRegistry;
use Oikode\Forms\Domain\FormSchema;

defined( 'ABSPATH' ) || exit;

final class FormRenderer {

	/**
	 * @param array $form   FormRepository::get()-Zeile
	 * @param array $ctx    ['values'=>[], 'errors'=>[fieldId=>msg], 'message'=>'']
	 */
	public static function render( array $form, array $ctx = [] ): string {
		$schema = $form['schema'];
		$pages  = FormSchema::ordered( $schema );
		if ( ! $pages ) {
			return '';
		}

		$multi  = count( $pages ) > 1;
		$has_up = self::has_file_field( $schema );

		$out  = '<form class="okf-form" method="post" action=""' . ( $has_up ? ' enctype="multipart/form-data"' : '' ) . ' data-pages="' . count( $pages ) . '"'
			. ( ! empty( $schema['settings']['ajax_submit'] ) ? ' data-ajax="1"' : '' ) . '>';
		$out .= '<input type="hidden" name="okf_form_id" value="' . (int) $form['id'] . '">';
		$out .= wp_nonce_field( 'okf_submit_' . $form['id'], 'okf_nonce', true, false );
		$out .= '<input type="hidden" name="okf_ts" value="' . time() . '">';
		// Honeypot
		$out .= '<div class="okf-hp" aria-hidden="true"><label>' . esc_html__( 'Leave this field empty', 'oikode-forms' )
			. '<input type="text" name="okf_hp" value="" tabindex="-1" autocomplete="off"></label></div>';

		if ( ! empty( $form['schema']['settings']['show_title'] ) ) {
			$out .= '<h2 class="okf-form-title">' . esc_html( $form['title'] ) . '</h2>';
		}

		if ( $multi ) {
			$out .= '<ol class="okf-steps">';
			foreach ( $pages as $i => $p ) {
				$out .= sprintf( '<li class="okf-step%s" data-step="%d"><span>%s</span></li>',
					0 === $i ? ' is-active' : '', $i, esc_html( $p['title'] ?: sprintf( __( 'Step %d', 'oikode-forms' ), $i + 1 ) ) );
			}
			$out .= '</ol>';
		}

		foreach ( $pages as $i => $p ) {
			$out .= sprintf( '<fieldset class="okf-page%s" data-page="%d">', $multi && $i > 0 ? ' is-hidden' : '', $i );
			foreach ( $p['containers'] as $c ) {
				$out .= sprintf( '<div class="okf-container okf-cols-%s">', esc_attr( $c['layout'] ) );
				foreach ( $c['fields'] as $f ) {
					$t = FieldRegistry::get( $f['type'] );
					if ( $t ) {
						$out .= $t->render( $f, $ctx );
					}
				}
				$out .= '</div>';
			}
			$out .= '</fieldset>';
		}

		$out .= '<div class="okf-actions">';
		if ( $multi ) {
			$out .= '<button type="button" class="okf-btn okf-prev is-hidden">' . esc_html__( 'Back', 'oikode-forms' ) . '</button>';
			$out .= '<button type="button" class="okf-btn okf-next">' . esc_html__( 'Next', 'oikode-forms' ) . '</button>';
		}
		$out .= sprintf( '<button type="submit" class="okf-btn okf-submit%s">%s</button>',
			$multi ? ' is-hidden' : '', esc_html( $schema['settings']['submit_label'] ) );
		$out .= '</div></form>';

		return $out;
	}

	/** Zusammenfassung der Eingaben (Feedback-Seite / Inline-Erfolg). */
	public static function summary( array $form, array $values ): string {
		$settings = $form['schema']['settings'] ?? [];
		$wanted   = (array) ( $settings['feedback_fields'] ?? [] );
		$format   = $settings['feedback_format'] ?? 'table';

		$rows = [];
		foreach ( FormSchema::input_fields( $form['schema'] ) as $f ) {
			if ( $wanted && ! in_array( $f['name'], $wanted, true ) ) {
				continue;
			}
			if ( ! array_key_exists( $f['name'], $values ) || '' === $values[ $f['name'] ] ) {
				continue;
			}
			$t = FieldRegistry::get( $f['type'] );
			$rows[] = [
				'label' => $f['label'] ?: $f['name'],
				'value' => $t ? $t->format( $f, $values[ $f['name'] ] ) : ( is_array( $values[ $f['name'] ] ) ? implode( ', ', $values[ $f['name'] ] ) : (string) $values[ $f['name'] ] ),
			];
		}
		if ( ! $rows ) {
			return '';
		}

		$out = '<div class="okf-feedback">';
		if ( 'list' === $format ) {
			$out .= '<dl class="okf-fb-list">';
			foreach ( $rows as $r ) {
				$out .= '<dt>' . esc_html( $r['label'] ) . '</dt><dd>' . $r['value'] . '</dd>';
			}
			$out .= '</dl>';
		} else {
			$out .= '<table class="okf-fb-table"><tbody>';
			foreach ( $rows as $r ) {
				$out .= '<tr><th scope="row">' . esc_html( $r['label'] ) . '</th><td>' . $r['value'] . '</td></tr>';
			}
			$out .= '</tbody></table>';
		}
		return $out . '</div>';
	}

	private static function has_file_field( array $schema ): bool {
		foreach ( $schema['fields'] as $f ) {
			if ( 'file' === $f['type'] ) {
				return true;
			}
		}
		return false;
	}
}
