<?php
/**
 * Mailer: Notification + Bestätigung mit {feldname}-Platzhaltern,
 * SMTP (optional via PHPMailer-Hook) oder wp_mail, alles geloggt.
 */

namespace Oikode\Forms\Mail;

use Oikode\Forms\Domain\FieldRegistry;
use Oikode\Forms\Domain\FormSchema;
use Oikode\Forms\Settings;
use Oikode\Forms\Storage\MailLog;

defined( 'ABSPATH' ) || exit;

final class Mailer {

	public static function send_notifications( array $form, array $values, array $files = [], int $entry_id = 0 ): void {
		$mail = $form['schema']['mail'];
		$set  = $form['schema']['settings'];

		$notif_to = '';
		if ( ! empty( $set['send_notification'] ) ) {
			$to      = self::route_recipient( $mail, $values ) ?: self::resolve_to( $mail['notification_to'], $values ) ?: get_option( 'admin_email' );
			$subject = self::placeholders( $mail['notification_subject'] ?: sprintf( '[%s] %s', wp_parse_url( home_url(), PHP_URL_HOST ), $form['title'] ), $form, $values, $entry_id );
			$body    = self::placeholders( $mail['notification_body'] ?: self::default_body( $form, $values ), $form, $values, $entry_id );
			$attach  = array_merge( self::paths( $files ), self::media_paths( $mail['attachments'] ?? [] ) );
			self::send( $form['id'], 'notification', $to, $subject, $body, $attach, self::visitor_reply_to( $mail, $form, $values ) );
			$notif_to = $to;
		}

		if ( ! empty( $set['send_confirmation'] ) && ! empty( $mail['confirm_enabled'] ) ) {
			$to_field = $mail['confirm_to_field'] ?? '';
			$to       = $values[ $to_field ] ?? '';
			if ( $to && is_email( $to ) ) {
				$subject = self::placeholders( $mail['confirm_subject'] ?: __( 'We received your submission', 'oikode-forms' ), $form, $values, $entry_id );
				$body    = self::placeholders( $mail['confirm_body'] ?: $form['schema']['settings']['success_message'], $form, $values, $entry_id );
				self::send( $form['id'], 'confirmation', $to, $subject, $body, self::media_paths( $mail['confirm_attachments'] ?? [] ), $notif_to );
			}
		}
	}

	/** {feldname} + Meta-Platzhalter ersetzen. */
	public static function placeholders( string $text, array $form, array $values, int $entry_id = 0 ): string {
		$schema = $form['schema'];
		foreach ( FormSchema::input_fields( $schema ) as $f ) {
			$type  = FieldRegistry::get( $f['type'] );
			$val   = $values[ $f['name'] ] ?? '';
			$text  = str_replace( '{' . $f['name'] . '}', $type ? $type->format( $f, $val ) : (string) $val, $text );
		}
		return strtr( $text, [
			'{form_title}'  => $form['title'],
			'{form_id}'     => (string) $form['id'],
			'{entry_id}'    => (string) $entry_id,
			'{date}'        => wp_date( get_option( 'date_format' ) ),
			'{time}'        => wp_date( get_option( 'time_format' ) ),
			'{site_name}'   => wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ),
		] );
	}

	/** Standard-Body: alle Felder als Label: Wert. */
	private static function default_body( array $form, array $values ): string {
		$lines = [ sprintf( '%s: %s', __( 'Form', 'oikode-forms' ), $form['title'] ), '' ];
		foreach ( FormSchema::input_fields( $form['schema'] ) as $f ) {
			$type    = FieldRegistry::get( $f['type'] );
			$val     = $values[ $f['name'] ] ?? '';
			$lines[] = sprintf( '%s: %s', $f['label'] ?: $f['name'], $type ? $type->format( $f, $val ) : (string) $val );
		}
		return implode( "\n", $lines );
	}

	/** Routing: Empfänger hängt vom Wert eines Auswahlfelds ab. */
	private static function route_recipient( array $mail, array $values ): string {
		$r = $mail['routing'] ?? [];
		$field = $r['field'] ?? '';
		$map   = $r['map'] ?? [];
		if ( ! $field || ! is_array( $map ) || ! isset( $values[ $field ] ) ) {
			return '';
		}
		$to = $map[ $values[ $field ] ] ?? '';
		return is_email( $to ) ? $to : '';
	}

	private static function resolve_to( string $to, array $values ): string {
		// {feld} als Empfänger oder kommaseparierte E-Mails
		if ( preg_match( '/^\{(.+)\}$/', trim( $to ), $m ) ) {
			return (string) ( $values[ $m[1] ] ?? '' );
		}
		$list = array_filter( array_map( 'trim', explode( ',', $to ) ), 'is_email' );
		return implode( ',', $list );
	}

	/** Aus der Mediathek gewählte Anhänge ({id,name}[] oder id[]) → Pfade. */
	private static function media_paths( array $attachments ): array {
		$out = [];
		foreach ( $attachments as $a ) {
			$id    = is_array( $a ) ? absint( $a['id'] ?? 0 ) : absint( $a );
			$path  = $id ? get_attached_file( $id ) : '';
			if ( $path && file_exists( $path ) ) {
				$out[] = $path;
			}
		}
		return $out;
	}

	private static function paths( array $files ): array {
		$out = [];
		foreach ( $files as $list ) {
			foreach ( (array) $list as $f ) {
				if ( is_array( $f ) && ! empty( $f['path'] ) && file_exists( $f['path'] ) ) {
					$out[] = $f['path'];
				}
			}
		}
		return $out;
	}

	/** Reply-To der Notification: konfiguriertes Feld, sonst erstes E-Mail-Feld. */
	private static function visitor_reply_to( array $mail, array $form, array $values ): string {
		$field = $mail['reply_to_field'] ?? '';
		if ( $field && is_email( $values[ $field ] ?? '' ) ) {
			return $values[ $field ];
		}
		foreach ( FormSchema::input_fields( $form['schema'] ) as $f ) {
			if ( 'email' === ( $f['type'] ?? '' ) && is_email( $values[ $f['name'] ] ?? '' ) ) {
				return $values[ $f['name'] ];
			}
		}
		return '';
	}

	private static function send( int $form_id, string $type, string $to, string $subject, string $body, array $attachments, string $reply_to = '' ): void {
		$transport = Settings::get( 'mail_transport' );
		$from      = Settings::get( 'mail_from_email' );
		$from_name = Settings::get( 'mail_from_name' );
		$reply_to  = $reply_to ?: Settings::get( 'mail_reply_to' );

		$headers = [ 'Content-Type: text/plain; charset=UTF-8' ];
		if ( $from && is_email( $from ) ) {
			$headers[] = 'From: ' . ( $from_name ? $from_name . ' ' : '' ) . '<' . $from . '>';
		}
		if ( $reply_to && is_email( $reply_to ) ) {
			$headers[] = 'Reply-To: ' . $reply_to;
		}

		// SMTP über phpmailer_init konfigurieren (nur für diesen Versand).
		if ( 'smtp' === $transport ) {
			$hook = function ( \PHPMailer\PHPMailer\PHPMailer $phpmailer ): void {
				$phpmailer->isSMTP();
				$phpmailer->Host       = Settings::get( 'smtp_host' );
				$phpmailer->Port       = (int) Settings::get( 'smtp_port' );
				$phpmailer->SMTPSecure = 'none' === Settings::get( 'smtp_secure' ) ? '' : Settings::get( 'smtp_secure' );
				if ( '' !== (string) Settings::get( 'smtp_user' ) ) {
					$phpmailer->SMTPAuth   = true;
					$phpmailer->Username   = Settings::get( 'smtp_user' );
					$phpmailer->Password   = Settings::get( 'smtp_pass' );
				}
			};
			add_action( 'phpmailer_init', $hook );
		}

		$sent  = wp_mail( $to, $subject, $body, $headers, $attachments );
		$error = '';
		if ( ! $sent ) {
			global $phpmailer;
			$error = $phpmailer->ErrorInfo ?? __( 'wp_mail returned false', 'oikode-forms' );
		}
		if ( 'smtp' === $transport ) {
			remove_action( 'phpmailer_init', $hook );
		}

		MailLog::add( [
			'form_id'     => $form_id,
			'type'        => $type,
			'recipients'  => $to,
			'subject'     => $subject,
			'status'      => $sent ? 'sent' : 'failed',
			'transport'   => $transport,
			'attachments' => wp_list_pluck( $attachments, null ),
			'error'       => $error,
		] );
	}

	/** Testmail aus den Einstellungen. */
	public static function send_test( string $to ): bool {
		$before = self::last_log_id();
		self::send( 0, 'test', $to,
			sprintf( '[%s] oikode-forms Testmail', wp_parse_url( home_url(), PHP_URL_HOST ) ),
			__( 'This is a test mail from oikode-forms.', 'oikode-forms' ), [] );
		return self::last_log_status( $before ) === 'sent';
	}

	private static function last_log_id(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT MAX(id) FROM ' . MailLog::table() );
	}

	private static function last_log_status( int $after_id ): string {
		global $wpdb;
		return (string) $wpdb->get_var( $wpdb->prepare( 'SELECT status FROM ' . MailLog::table() . ' WHERE id>%d ORDER BY id DESC LIMIT 1', $after_id ) );
	}
}
