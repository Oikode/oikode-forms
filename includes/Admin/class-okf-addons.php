<?php
/**
 * Addons + Oikode-Familie: Hinweis auf optionale Erweiterungen und
 * andere Oikode-Plugins inkl. Ein-Klick-Installation der Release-ZIPs.
 * Suite-Muster (Oikode\CtSuite\Admin\Addons), okf_-Präfix.
 */

namespace Oikode\Forms\Admin;

defined( 'ABSPATH' ) || exit;

final class Addons {

	/** Addons von oikode-forms: Erkennung → Plugin-Datei + Release-ZIP. */
	public const ADDONS = [
		'elementor' => [
			'detect' => [ 'elementor/elementor.php' ],
			'file'   => 'oikode-forms-elementor/oikode-forms-elementor.php',
			'name'   => 'oikode-forms-elementor',
			'title'  => 'Oikode Forms – Elementor',
			'zip'    => 'https://github.com/Oikode/oikode-forms-elementor/releases/latest/download/oikode-forms-elementor.zip',
			'label'  => 'Elementor',
		],
	];

	/**
	 * Andere Oikode-Plugins mit GitHub-Release (live).
	 * 'self' markiert das eigene Plugin (wird nicht als „anderes" gelistet).
	 */
	public const FAMILY = [
		'oikode-ct-suite' => [
			'file'  => 'oikode-ct-suite/oikode-ct-suite.php',
			'title' => 'Oikode ChurchTools Suite',
			'zip'   => 'https://github.com/Oikode/oikode-ct-suite/releases/latest/download/oikode-ct-suite.zip',
			'desc'  => 'ChurchTools-Integration: Termine, Kalender, Gruppen – Blöcke, Shortcodes, REST.',
		],
		'oikode-youtube' => [
			'file'   => 'oikode-youtube/oikode-youtube.php',
			'title'  => 'Oikode YouTube',
			'zip'    => 'https://github.com/Oikode/oikode-youtube/releases/latest/download/oikode-youtube.zip',
			'desc'   => 'YouTube-Kanal/-Playlist einbinden: Videos, Livestream-Status, Gutenberg-Block.',
			'listed' => false,
		],
		'oikode-newsletter' => [
			'file'  => 'oikode-newsletter/oikode-newsletter.php',
			'title' => 'Oikode Newsletter',
			'zip'   => 'https://github.com/Oikode/oikode-newsletter/releases/latest/download/oikode-newsletter.zip',
			'desc'  => 'Newsletter mit Kampagnen, Gruppen, Double-Opt-in und Öffnungs-/Klick-Tracking.',
		],
		'oikode-forms' => [
			'file'  => 'oikode-forms/oikode-forms.php',
			'title' => 'Oikode Forms',
			'self'  => true,
		],
	];

	public static function description( string $key ): string {
		return match ( $key ) {
			'elementor' => __( 'Elementor-Widgets „Oikode Form" und „Oikode Form Feedback" – gleiche Ausgabe wie der Shortcode/Block, direkt im Elementor-Editor.', 'oikode-forms' ),
			default     => '',
		};
	}

	/**
	 * Integrationen, die dieses Familien-Plugin mit oikode-forms freischaltet.
	 * Dokumentiert auf der Addons-Seite, welche Kombinationen Mehrwert bringen.
	 */
	public static function family_integrations( string $key ): array {
		return match ( $key ) {
			'oikode-newsletter' => [
				__( 'Field type “Newsletter”: opt-in subscription inside any form (double opt-in).', 'oikode-forms' ),
				__( 'Newsletter group selectable per field; subscription on submit via the newsletter API.', 'oikode-forms' ),
			],
			default             => [],
		};
	}

	public static function instance(): Addons {
		static $instance = null;
		return $instance ?? ( $instance = new self() );
	}
	private function __construct() {}

	public function run(): void {
		add_action( 'admin_post_okf_addon', [ $this, 'handle' ] );
	}

	public function handle(): void {
		$key = sanitize_key( wp_unslash( $_GET['addon'] ?? '' ) );
		$do  = sanitize_key( wp_unslash( $_GET['do'] ?? '' ) );
		$a   = self::entry( $key );

		$cap = [
			'install'    => 'install_plugins',
			'activate'   => 'activate_plugins',
			'deactivate' => 'activate_plugins',
			'delete'     => 'delete_plugins',
		];
		if ( ! $a || ! isset( $cap[ $do ] ) ) {
			wp_die( esc_html__( 'Invalid request.', 'oikode-forms' ), '', [ 'response' => 400 ] );
		}
		if ( ! current_user_can( $cap[ $do ] ) ) {
			wp_die( esc_html__( 'No permission.', 'oikode-forms' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'okf_addon_' . $key );

		$file = $a['file'];
		switch ( $do ) {
			case 'install':
				if ( ! $this->installed( $file ) ) {
					$err = $this->install_zip( $a['zip'] );
					if ( is_wp_error( $err ) ) {
						wp_safe_redirect( add_query_arg( 'okf_addon_err', '1', wp_get_referer() ?: admin_url() ) );
						exit;
					}
				}
				if ( $this->installed( $file ) && ! $this->active( $file ) ) {
					activate_plugin( $file );
				}
				break;
			case 'activate':
				if ( $this->installed( $file ) && ! $this->active( $file ) ) {
					activate_plugin( $file );
				}
				break;
			case 'deactivate':
				if ( $this->active( $file ) ) {
					deactivate_plugins( $file );
				}
				break;
			case 'delete':
				if ( $this->installed( $file ) ) {
					if ( $this->active( $file ) ) {
						deactivate_plugins( $file );
					}
					delete_plugins( [ $file ] );
				}
				break;
		}
		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}

	private function install_zip( string $url ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$skin     = new \Automatic_Upgrader_Skin();
		$upgrader = new \Plugin_Upgrader( $skin );
		$res      = $upgrader->install( $url, [ 'overwrite_package' => true ] );
		return ( true === $res ) ? true : new \WP_Error( 'addon_install', 'Installation fehlgeschlagen' );
	}

	/** Registry-Eintrag: erst ADDONS, dann FAMILY (gleiche Struktur). */
	public static function entry( string $key ): ?array {
		return self::ADDONS[ $key ] ?? self::FAMILY[ $key ] ?? null;
	}

	public function status( string $key ): string {
		$a = self::entry( $key );
		if ( ! $a || ! $this->installed( $a['file'] ) ) {
			return 'missing';
		}
		return $this->active( $a['file'] ) ? 'active' : 'inactive';
	}

	public function display_name( string $key ): string {
		$a    = self::entry( $key );
		$path = $a ? WP_PLUGIN_DIR . '/' . $a['file'] : '';
		if ( $a && file_exists( $path ) ) {
			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$name = (string) ( get_plugin_data( $path, false, false )['Name'] ?? '' );
			if ( '' !== $name ) {
				return $name;
			}
		}
		return $a['title'] ?? $key;
	}

	public function installed_version( string $key ): string {
		$a    = self::entry( $key );
		$path = $a ? WP_PLUGIN_DIR . '/' . $a['file'] : '';
		if ( $a && file_exists( $path ) ) {
			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			return (string) ( get_plugin_data( $path, false, false )['Version'] ?? '' );
		}
		return '';
	}

	public function action_url( string $key, string $do ): string {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=okf_addon&do=' . $do . '&addon=' . $key ),
			'okf_addon_' . $key
		);
	}

	public function detected( string $key ): bool {
		$a = self::entry( $key );
		if ( ! $a ) {
			return false;
		}
		foreach ( (array) ( $a['detect'] ?? [] ) as $c ) {
			if ( $this->installed( $c ) ) {
				return true;
			}
		}
		return false;
	}

	private function installed( string $file ): bool {
		return file_exists( WP_PLUGIN_DIR . '/' . $file );
	}

	private function active( string $file ): bool {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( $file );
	}
}
