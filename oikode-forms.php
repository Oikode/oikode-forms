<?php
/**
 * Plugin Name:       Oikode Forms
 * Plugin URI:        https://github.com/Oikode/oikode-forms
 * Update URI:        https://github.com/Oikode/oikode-forms
 * Description:       Formular-Builder: Mehrseiten-Formulare mit Containern, Conditional Logic, Mail-Versand (SMTP), Einträge-Verwaltung und PDF-Export.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Kai Naumann / Oikode
 * License:           GPL v3 or later
 * Text Domain:       oikode-forms
 * Domain Path:       /languages
 *
 * Hinweis: Der Code dieses Plugins wurde mit Hilfe von Künstlicher
 * Intelligenz (KI) erstellt und wird vor dem Produktiveinsatz geprüft.
 */

defined( 'ABSPATH' ) || exit;

define( 'OKF_VERSION', '1.0.0' );
define( 'OKF_DB_VERSION', '0.2.0' );
define( 'OKF_FILE', __FILE__ );
define( 'OKF_DIR', plugin_dir_path( __FILE__ ) );
define( 'OKF_URL', plugin_dir_url( __FILE__ ) );
define( 'OKF_BASENAME', plugin_basename( __FILE__ ) );

spl_autoload_register( static function ( $class ) {
	$prefix = 'Oikode\\Forms\\';
	if ( 0 !== strpos( $class, $prefix ) ) {
		return;
	}
	$rel  = str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) );
	$file = OKF_DIR . 'includes/' . $rel . '.php';
	// Konvention: class-okf-<name>.php bzw. Verzeichnis-Klasse
	if ( ! file_exists( $file ) ) {
		$parts = explode( '/', $rel );
		$base  = strtolower( preg_replace( '/(?<!^)[A-Z]/', '-$0', array_pop( $parts ) ) );
		$file  = OKF_DIR . 'includes/' . implode( '/', $parts ) . ( $parts ? '/' : '' ) . 'class-okf-' . $base . '.php';
	}
	if ( file_exists( $file ) ) {
		require_once $file;
	}
} );

require_once OKF_DIR . 'includes/Lifecycle/class-okf-activator.php';
require_once OKF_DIR . 'includes/class-okf-plugin.php';

register_activation_hook( __FILE__, [ 'Oikode\\Forms\\Lifecycle\\Activator', 'run' ] );

add_action( 'plugins_loaded', function () {
	load_plugin_textdomain( 'oikode-forms', false, dirname( OKF_BASENAME ) . '/languages' );
	Oikode\Forms\Plugin::instance()->boot();
} );
