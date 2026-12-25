<?php
/**
 * SpamGuard: Honeypot + Mindest-Ausfüllzeit.
 */

namespace Oikode\Forms\Submission;

defined( 'ABSPATH' ) || exit;

final class SpamGuard {

	const MIN_SECONDS = 3;

	/** @return true|\WP_Error */
	public static function check( array $post ) {
		if ( ! empty( $post['okf_hp'] ) ) {
			return new \WP_Error( 'okf_spam', __( 'Submission rejected.', 'oikode-forms' ) );
		}
		$ts = absint( $post['okf_ts'] ?? 0 );
		if ( $ts && ( time() - $ts ) < self::MIN_SECONDS ) {
			return new \WP_Error( 'okf_spam_fast', __( 'Submission was too fast. Please try again.', 'oikode-forms' ) );
		}
		return true;
	}
}
