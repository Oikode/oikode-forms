<?php
/**
 * [okf_form id="123"] / [okf_form slug="kontakt"]
 */

namespace Oikode\Forms\Integrations;

use Oikode\Forms\Rendering\FormRenderer;
use Oikode\Forms\Storage\FormRepository;
use Oikode\Forms\Submission\SubmissionHandler;

defined( 'ABSPATH' ) || exit;

final class Shortcode {

	public static function register(): void {
		add_shortcode( 'okf_form', [ self::class, 'render' ] );
		add_shortcode( 'okf_feedback', [ self::class, 'feedback' ] );
		add_action( 'wp_enqueue_scripts', [ self::class, 'assets' ] );
		add_filter( 'query_vars', fn( $v ) => array_merge( $v, [ 'okf_preview' ] ) );
		add_action( 'template_redirect', [ self::class, 'preview' ] );
	}

	/**
	 * Admin-Vorschau als echte Seite: ?okf_preview=<id>
	 * Rendert den gespeicherten Stand — Submit funktioniert echt
	 * (Eintrag + Mails), PRG zurück auf die Vorschau-URL.
	 */
	public static function preview(): void {
		$id = absint( get_query_var( 'okf_preview' ) );
		if ( ! $id ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', '', [ 'response' => 403 ] );
		}
		$form = FormRepository::get( $id );
		if ( ! $form ) {
			wp_die( esc_html__( 'Form not found.', 'oikode-forms' ), '', [ 'response' => 404 ] );
		}
		$html = self::render( [ 'id' => $id ] );
		?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $form['title'] ); ?> — <?php esc_html_e( 'Preview', 'oikode-forms' ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( OKF_URL . 'assets/css/okf-frontend.css' ); ?>">
<style>body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#f6f7f7;margin:0;padding:32px 16px}.okf-preview-bar{max-width:760px;margin:0 auto 16px;font-size:12px;color:#646970}.okf-wrap{margin:0 auto;background:#fff;padding:24px 28px;border:1px solid #dcdcde;border-radius:6px}</style>
</head>
<body>
<div class="okf-preview-bar"><?php echo esc_html( sprintf( /* translators: %d: form id */ __( 'Form #%d — saved version. Submissions create real entries and mails.', 'oikode-forms' ), $id ) ); ?></div>
<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
<script src="<?php echo esc_url( OKF_URL . 'assets/js/okf-frontend.js' ); ?>"></script>
</body>
</html><?php
		exit;
	}

	public static function assets(): void {
		wp_register_style( 'okf-frontend', OKF_URL . 'assets/css/okf-frontend.css', [], OKF_VERSION );
		wp_register_script( 'okf-frontend', OKF_URL . 'assets/js/okf-frontend.js', [], OKF_VERSION, true );
		wp_localize_script( 'okf-frontend', 'okfAjax', [ 'url' => admin_url( 'admin-ajax.php' ) ] );
	}

	public static function render( $atts ): string {
		$raw_atts = is_array( $atts ) ? $atts : [];
		$atts     = shortcode_atts( [ 'id' => 0, 'slug' => '', 'title' => '' ], $atts, 'okf_form' );

		$form = $atts['id'] ? FormRepository::get( (int) $atts['id'] ) : null;
		if ( ! $form && '' !== $atts['slug'] ) {
			$form = FormRepository::get_by_slug( $atts['slug'] );
		}
		if ( ! $form ) {
			return current_user_can( 'edit_posts' )
				? '<div class="okf-notice">' . esc_html__( 'oikode-forms: Form not found.', 'oikode-forms' ) . '</div>'
				: '';
		}

		wp_enqueue_style( 'okf-frontend' );
		wp_enqueue_script( 'okf-frontend' );

		// Ergebnis einer Submission (PRG) wiederherstellen
		$result = SubmissionHandler::take_result( (int) $form['id'] );
		$ctx    = [ 'values' => $result['values'] ?? [], 'errors' => $result['errors'] ?? [] ];

		// Feld-Presets aus Shortcode-Attributen: v_<feldname>="Wert"
		if ( ! $result ) {
			foreach ( $raw_atts as $k => $val ) {
				if ( is_string( $k ) && str_starts_with( $k, 'v_' ) ) {
					$ctx['values'][ sanitize_key( substr( $k, 2 ) ) ] = sanitize_text_field( (string) $val );
				}
			}
		}

		$out = '<div id="okf-' . (int) $form['id'] . '" class="okf-wrap">';
		if ( $result && ! empty( $result['ok'] ) ) {
			$summary = ! empty( $form['schema']['settings']['feedback_summary'] )
				? FormRenderer::summary( $form, $result['values'] ?? [] ) : '';
			return $out . '<div class="okf-success" role="status">' . esc_html( $result['message'] ) . '</div>' . $summary . '</div>';
		}
		if ( $result && '' !== (string) $result['message'] ) {
			$out .= '<div class="okf-notice" role="alert">' . esc_html( $result['message'] ) . '</div>';
		}
		$out .= FormRenderer::render( $form, $ctx );
		$out .= '</div>';
		return $out;
	}

	/**
	 * [okf_feedback] — Zusammenfassung der letzten Einsendung auf der
	 * Ziel-/Danke-Seite. Liest den Token aus ?okf_fb=<token> (Transient).
	 */
	public static function feedback( $atts ): string {
		$atts = shortcode_atts( [ 'form' => 0 ], $atts, 'okf_feedback' );
		$tok  = sanitize_text_field( wp_unslash( $_GET['okf_fb'] ?? '' ) );
		if ( '' === $tok ) {
			return '';
		}
		$data = get_transient( 'okf_fb_' . $tok );
		if ( ! is_array( $data ) ) {
			return '';
		}
		if ( $atts['form'] && (int) $atts['form'] !== (int) ( $data['form_id'] ?? 0 ) ) {
			return '';
		}
		$form = FormRepository::get( (int) $data['form_id'] );
		if ( ! $form ) {
			return '';
		}
		wp_enqueue_style( 'okf-frontend' );
		return FormRenderer::summary( $form, $data['values'] ?? [] );
	}
}
