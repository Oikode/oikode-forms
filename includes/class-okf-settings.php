<?php
/**
 * Zentrale Einstellungen (Option okf_settings).
 */

namespace Oikode\Forms;

defined( 'ABSPATH' ) || exit;

final class Settings {

	const OPTION = 'okf_settings';

	const DEFAULTS = [
		// Mail
		'mail_transport'   => 'wordpress',   // wordpress|smtp
		'mail_from_name'   => '',
		'mail_from_email'  => '',
		'mail_reply_to'    => '',
		'smtp_host'        => '',
		'smtp_port'        => 587,
		'smtp_user'        => '',
		'smtp_pass'        => '',
		'smtp_secure'      => 'tls',          // tls|ssl|none
		// Uploads
		'upload_max_mb'    => 8,
		'upload_types'     => 'jpg,jpeg,png,gif,pdf,doc,docx,txt',
		// Datenschutz
		'store_ip'         => 0,
		'store_ua'         => 0,
		// Deinstallation
		'delete_data'      => 0,
	];

	public static function get( string $key = null ) {
		$opts = wp_parse_args( get_option( self::OPTION, [] ), self::DEFAULTS );
		if ( null === $key ) {
			return $opts;
		}
		return $opts[ $key ] ?? ( self::DEFAULTS[ $key ] ?? null );
	}

	public static function save( array $in ): void {
		$in  = array_merge( self::get(), $in );
		$out = [
			'mail_transport'  => in_array( $in['mail_transport'], [ 'wordpress', 'smtp' ], true ) ? $in['mail_transport'] : 'wordpress',
			'mail_from_name'  => sanitize_text_field( $in['mail_from_name'] ?? '' ),
			'mail_from_email' => sanitize_email( $in['mail_from_email'] ?? '' ),
			'mail_reply_to'   => sanitize_email( $in['mail_reply_to'] ?? '' ),
			'smtp_host'       => sanitize_text_field( $in['smtp_host'] ?? '' ),
			'smtp_port'       => absint( $in['smtp_port'] ?? 587 ),
			'smtp_user'       => sanitize_text_field( $in['smtp_user'] ?? '' ),
			'smtp_pass'       => (string) ( $in['smtp_pass'] ?? '' ),
			'smtp_secure'     => in_array( $in['smtp_secure'], [ 'tls', 'ssl', 'none' ], true ) ? $in['smtp_secure'] : 'tls',
			'upload_max_mb'   => max( 1, min( 64, absint( $in['upload_max_mb'] ?? 8 ) ) ),
			'upload_types'    => sanitize_text_field( $in['upload_types'] ?? self::DEFAULTS['upload_types'] ),
			'store_ip'        => ! empty( $in['store_ip'] ) ? 1 : 0,
			'store_ua'        => ! empty( $in['store_ua'] ) ? 1 : 0,
			'delete_data'     => ! empty( $in['delete_data'] ) ? 1 : 0,
		];
		update_option( self::OPTION, $out );
	}
}
