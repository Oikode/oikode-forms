<?php
/**
 * SubmissionHandler: verarbeitet POST-Submissions (init-Hook).
 * Ergebnis landet im okf_result-Transient, danach PRG-Redirect.
 */

namespace Oikode\Forms\Submission;

use Oikode\Forms\Mail\Mailer;
use Oikode\Forms\Settings;
use Oikode\Forms\Storage\EntryRepository;
use Oikode\Forms\Storage\FormRepository;

defined( 'ABSPATH' ) || exit;

final class SubmissionHandler {

	public static function register(): void {
		add_action( 'init', [ self::class, 'handle' ], 20 );
	}

	public static function handle(): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['okf_form_id'] ) ) {
			return;
		}
		$form_id = absint( $_POST['okf_form_id'] );
		$form    = FormRepository::get( $form_id );
		if ( ! $form ) {
			return;
		}

		$result = self::process( $form );
		if ( wp_doing_ajax() ) {
			self::respond( $form, $result );
		}
		self::finish( $result );
	}

	/** Validierung + Speicherung + Mails. Gibt das Ergebnis-Array zurück. */
	private static function process( array $form ): array {
		$form_id = (int) $form['id'];
		$result  = [ 'form_id' => $form_id, 'ok' => false, 'errors' => [], 'values' => [], 'message' => '' ];

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['okf_nonce'] ?? '' ) ), 'okf_submit_' . $form_id ) ) {
			$result['message'] = __( 'Security check failed. Please reload the page.', 'oikode-forms' );
			return $result;
		}

		$spam = SpamGuard::check( $_POST );
		if ( is_wp_error( $spam ) ) {
			$result['message'] = $spam->get_error_message();
			return $result;
		}

		// Uploads zuerst (Validator braucht normalisierte Datei-Infos).
		$files      = [];
		$file_error = null;
		foreach ( $form['schema']['fields'] as $f ) {
			if ( 'file' !== $f['type'] ) {
				continue;
			}
			$res = FileUpload::handle( $f );
			if ( is_wp_error( $res ) ) {
				$file_error = $res;
				break;
			}
			$files[ $f['name'] ] = $res;
		}

		$v = Validator::run( $form['schema'], $_POST, $files ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $file_error ) {
			$v['errors']['okf_files'] = $file_error->get_error_message();
		}

		$result['values'] = array_map( fn( $x ) => is_array( $x ) ? $x : (string) $x, $v['values'] );

		if ( $v['errors'] ) {
			$result['errors']  = $v['errors'];
			$result['message'] = __( 'Please check the highlighted fields.', 'oikode-forms' );
			return $result;
		}

		// Entry speichern
		$entry_id = 0;
		if ( ! empty( $form['schema']['settings']['store_entries'] ) ) {
			$entry_id = EntryRepository::insert( [
				'form_id'      => $form_id,
				'entry_number' => EntryRepository::next_number( $form_id ),
				'entry_data'   => $v['values'],
				'ip'           => Settings::get( 'store_ip' ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) : '',
				'user_agent'   => Settings::get( 'store_ua' ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) : '',
			] );
		}

		// Mails
		Mailer::send_notifications( $form, $v['values'], $files, $entry_id );

		$result['ok']       = true;
		$result['message']  = $form['schema']['settings']['success_message'];
		$result['redirect'] = $form['schema']['settings']['redirect_url'] ?? '';
		// Feedback-Token: Zusammenfassung auf der Zielseite via [okf_feedback]
		if ( ! empty( $form['schema']['settings']['feedback_summary'] ) && '' !== $result['redirect'] ) {
			$tok = wp_generate_password( 24, false );
			set_transient( 'okf_fb_' . $tok, [ 'form_id' => $form_id, 'values' => $v['values'] ], 15 * MINUTE_IN_SECONDS );
			$result['redirect'] = add_query_arg( 'okf_fb', $tok, $result['redirect'] );
		}
		do_action( 'okf_submission', $form, $v['values'], $entry_id );
		return $result;
	}

	/** AJAX-Antwort: fertiges HTML für den Formular-Wrapper (kein Reload nötig). */
	private static function respond( array $form, array $result ): void {
		if ( ! empty( $result['ok'] ) ) {
			if ( ! empty( $result['redirect'] ) ) {
				wp_send_json_success( [ 'redirect' => $result['redirect'] ] );
			}
			$html = '<div class="okf-success" role="status">' . esc_html( $result['message'] ) . '</div>';
			if ( ! empty( $form['schema']['settings']['feedback_summary'] ) ) {
				$html .= \Oikode\Forms\Rendering\FormRenderer::summary( $form, $result['values'] );
			}
			wp_send_json_success( [ 'ok' => true, 'html' => $html ] );
		}
		$ctx  = [ 'values' => $result['values'], 'errors' => $result['errors'] ];
		$html = ( '' !== $result['message'] ? '<div class="okf-notice" role="alert">' . esc_html( $result['message'] ) . '</div>' : '' )
			. \Oikode\Forms\Rendering\FormRenderer::render( $form, $ctx );
		wp_send_json_success( [ 'ok' => false, 'html' => $html ] );
	}

	/** PRG: Ergebnis in Transient, Redirect zurück auf dieselbe URL. */
	private static function finish( array $result ): void {
		// Erfolg + konfigurierte Zielseite → direkter Redirect (kein Inline-Feedback).
		if ( ! empty( $result['ok'] ) && ! empty( $result['redirect'] ) ) {
			wp_safe_redirect( $result['redirect'] );
			exit;
		}
		$key = 'okf_result_' . $result['form_id'];
		set_transient( $key, $result, 5 * MINUTE_IN_SECONDS );
		$to = remove_query_arg( 'okf_done', wp_get_referer() ?: home_url( add_query_arg( [] ) ) );
		wp_safe_redirect( add_query_arg( 'okf_done', $result['ok'] ? '1' : '0', $to ) . '#okf-' . $result['form_id'] );
		exit;
	}

	/** Ergebnis holen + löschen (vom Shortcode beim Render). */
	public static function take_result( int $form_id ): ?array {
		$key = 'okf_result_' . $form_id;
		$r   = get_transient( $key );
		if ( false === $r ) {
			return null;
		}
		delete_transient( $key );
		return $r;
	}
}
