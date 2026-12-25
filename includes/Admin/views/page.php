<?php
/**
 * Admin-Wrapper: .ok-wrap + .ok-header + View-Include.
 * Erwartet: $ok_view
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap ok-wrap ok-settings">

	<?php if ( 'form-edit' === $ok_view ) : ?>
		<div class="ok-header ok-header-compact">
			<h1>
				<span class="ok-wordmark">oikode<span class="ok-wordmark-dot" aria-hidden="true">.</span></span>
				<span class="ok-product-name"><?php esc_html_e( 'Forms', 'oikode-forms' ); ?></span>
			</h1>
			<span class="ok-version"><?php echo esc_html( 'v' . OKF_VERSION ); ?></span>
		</div>
	<?php else : ?>
		<div class="ok-header">
			<h1>
				<span class="ok-wordmark">oikode<span class="ok-wordmark-dot" aria-hidden="true">.</span></span>
				<span class="ok-product-name"><?php esc_html_e( 'Forms', 'oikode-forms' ); ?></span>
			</h1>
			<span class="ok-version"><?php echo esc_html( 'v' . OKF_VERSION ); ?></span>
			<p class="ok-subtitle">
				<?php esc_html_e( 'Form builder: multi-page forms, mail delivery, entries and file uploads.', 'oikode-forms' ); ?>
			</p>
		</div>
	<?php endif; ?>

	<?php require __DIR__ . '/' . $ok_view . '.php'; ?>

</div>
