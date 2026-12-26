<?php
/**
 * Bootstrap: registriert alle Komponenten.
 */

namespace Oikode\Forms;

use Oikode\Forms\Storage\FormRepository;
use Oikode\Forms\Submission\SubmissionHandler;
use Oikode\Forms\Integrations\Shortcode;
use Oikode\Forms\Integrations\Block;
use Oikode\Forms\Integrations\Newsletter;
use Oikode\Forms\Support\Updater;
use Oikode\Forms\Admin\Menu;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		return self::$instance ?? ( self::$instance = new self() );
	}

	public function boot(): void {
		add_action( 'init', [ FormRepository::class, 'register_cpt' ] );

		SubmissionHandler::register();
		Shortcode::register();
		Block::register();
		Newsletter::register();

		if ( is_admin() ) {
			Menu::register();
			Updater::instance()->run();
		}
	}
}
