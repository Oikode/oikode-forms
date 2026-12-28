<?php
/**
 * Admin: Top-Level „Oikode Forms" + Unterseiten
 * (Übersicht, Formulare, Einträge, Einstellungen — Suite-Muster).
 */

namespace Oikode\Forms\Admin;

use Oikode\Forms\Domain\FieldRegistry;
use Oikode\Forms\Domain\FormSchema;
use Oikode\Forms\Mail\Mailer;
use Oikode\Forms\Settings;
use Oikode\Forms\Storage\EntryRepository;
use Oikode\Forms\Storage\FormRepository;

defined( 'ABSPATH' ) || exit;

final class Menu {

	const SLUG          = 'oikode-forms';
	const SLUG_FORMS    = 'oikode-forms-forms';
	const SLUG_EDIT     = 'oikode-forms-edit';
	const SLUG_ENTRIES  = 'oikode-forms-entries';
	const SLUG_TPLS     = 'oikode-forms-templates';
	const SLUG_ADDONS   = 'oikode-forms-addons';
	const SLUG_PLUGINS  = 'oikode-forms-plugins';
	const SLUG_MIGRATE  = 'oikode-forms-migrate';
	const SLUG_SETTINGS = 'oikode-forms-settings';

	const PAGES = [
		self::SLUG          => 'dashboard',
		self::SLUG_FORMS    => 'forms',
		self::SLUG_EDIT     => 'form-edit',
		self::SLUG_ENTRIES  => 'entries',
		self::SLUG_TPLS     => 'templates',
		self::SLUG_ADDONS   => 'addons',
		self::SLUG_PLUGINS  => 'plugins',
		self::SLUG_MIGRATE  => 'migrate',
		self::SLUG_SETTINGS => 'settings',
	];

	public static function register(): void {
		add_action( 'admin_menu', [ self::class, 'menu' ] );
		add_action( 'admin_post_okf_save_form', [ self::class, 'save_form' ] );
		add_action( 'admin_post_okf_delete_form', [ self::class, 'delete_form' ] );
		add_action( 'admin_post_okf_entry_status', [ self::class, 'entry_status' ] );
		add_action( 'admin_post_okf_delete_entry', [ self::class, 'delete_entry' ] );
		add_action( 'admin_post_okf_export_entries', [ self::class, 'export_entries' ] );
		add_action( 'admin_post_okf_bulk_entries', [ self::class, 'bulk_entries' ] );
		add_action( 'admin_post_okf_bulk_forms', [ self::class, 'bulk_forms' ] );
		add_action( 'admin_post_okf_save_settings', [ self::class, 'save_settings' ] );
		add_action( 'admin_post_okf_new_from_template', [ self::class, 'new_from_template' ] );
		add_action( 'admin_post_okf_create_page', [ self::class, 'create_page' ] );
		add_action( 'admin_post_okf_save_template', [ self::class, 'save_template' ] );
		add_action( 'admin_post_okf_delete_template', [ self::class, 'delete_template' ] );
		add_action( 'admin_post_okf_test_mail', [ self::class, 'test_mail' ] );
		add_action( 'admin_post_okf_run_migration', [ self::class, 'run_migration' ] );
		add_action( 'admin_post_okf_run_cf7_migration', [ self::class, 'run_cf7_migration' ] );
		add_action( 'wp_ajax_okf_thanks_page', [ self::class, 'ajax_thanks_page' ] );
		add_action( 'wp_ajax_okf_render_fields', [ self::class, 'ajax_render_fields' ] );
		add_action( 'admin_enqueue_scripts', [ self::class, 'assets' ] );
		add_action( 'enqueue_block_editor_assets', [ self::class, 'block_assets' ] );
	}

	public static function menu(): void {
		add_menu_page(
			__( 'Oikode Forms', 'oikode-forms' ), 'Oikode Forms',
			'manage_options', self::SLUG, [ self::class, 'render' ],
			'dashicons-feedback', 58
		);
		add_submenu_page( self::SLUG, __( 'Overview', 'oikode-forms' ), __( 'Overview', 'oikode-forms' ), 'manage_options', self::SLUG, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Forms', 'oikode-forms' ), __( 'Forms', 'oikode-forms' ), 'manage_options', self::SLUG_FORMS, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'New form', 'oikode-forms' ), __( 'New form', 'oikode-forms' ), 'manage_options', self::SLUG_EDIT, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Entries', 'oikode-forms' ), __( 'Entries', 'oikode-forms' ), 'manage_options', self::SLUG_ENTRIES, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Templates', 'oikode-forms' ), __( 'Templates', 'oikode-forms' ), 'manage_options', self::SLUG_TPLS, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Migration', 'oikode-forms' ), __( 'Migration', 'oikode-forms' ), 'manage_options', self::SLUG_MIGRATE, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Settings', 'oikode-forms' ), __( 'Settings', 'oikode-forms' ), 'manage_options', self::SLUG_SETTINGS, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Addons', 'oikode-forms' ), __( 'Addons', 'oikode-forms' ), 'manage_options', self::SLUG_ADDONS, [ self::class, 'render' ] );
		add_submenu_page( self::SLUG, __( 'Oikode Plugins', 'oikode-forms' ), __( 'Oikode Plugins', 'oikode-forms' ), 'manage_options', self::SLUG_PLUGINS, [ self::class, 'render' ] );
		Addons::instance()->run();
	}

	public static function assets(): void {
		$page = sanitize_key( $_GET['page'] ?? '' );
		if ( ! isset( self::PAGES[ $page ] ) ) {
			return;
		}
		$css = OKF_DIR . 'assets/css/okf-admin.css';
		wp_enqueue_style( 'okf-admin', OKF_URL . 'assets/css/okf-admin.css', [], (string) filemtime( $css ) );

		if ( self::SLUG_EDIT === $page ) {
			wp_enqueue_media();
			$js = OKF_DIR . 'assets/js/okf-editor.js';
			wp_enqueue_script( 'okf-editor', OKF_URL . 'assets/js/okf-editor.js', [], (string) filemtime( $js ), true );
			wp_enqueue_style( 'okf-frontend', OKF_URL . 'assets/css/okf-frontend.css', [], OKF_VERSION );
			wp_enqueue_script( 'okf-frontend', OKF_URL . 'assets/js/okf-frontend.js', [], OKF_VERSION, true );

			$id    = absint( $_GET['id'] ?? 0 );
			$form  = $id ? FormRepository::get( $id ) : null;
			$types = [];
			foreach ( FieldRegistry::all() as $t ) {
				$types[] = [
					'type'     => $t->type(),
					'label'    => $t->label(),
					'icon'     => $t->icon(),
					'group'    => $t->group(),
					'is_input' => $t->is_input(),
					'settings' => $t->settings(),
				];
			}
			wp_localize_script( 'okf-editor', 'okfEditor', [
				'schema'     => $form ? $form['schema'] : FormSchema::defaults(),
				'fieldTypes' => $types,
				'nlGroups'   => class_exists( '\Oikode\Newsletter\Domain\FormsApi' ) ? \Oikode\Newsletter\Domain\FormsApi::groups() : [],
				'wpPages'    => array_map( fn( $p ) => [ 'id' => $p->ID, 'title' => $p->post_title, 'url' => get_permalink( $p ), 'edit' => get_edit_post_link( $p->ID, 'raw' ) ], get_pages( [ 'post_status' => 'publish', 'number' => 200 ] ) ),
				'i18n'       => [
					'page'          => __( 'Page', 'oikode-forms' ),
					'addPage'       => __( 'Add page', 'oikode-forms' ),
					'addContainer'  => __( 'Add section', 'oikode-forms' ),
					'section'       => __( 'Section', 'oikode-forms' ),
					'fields'        => __( 'Fields', 'oikode-forms' ),
					'dropHere'      => __( 'Click a field type or drag it here', 'oikode-forms' ),
					'delete'        => __( 'Delete', 'oikode-forms' ),
					'duplicate'     => __( 'Duplicate', 'oikode-forms' ),
					'confirmDelete' => __( 'Really delete this element?', 'oikode-forms' ),
					'mails'         => __( 'E-mails', 'oikode-forms' ),
					'settings'      => __( 'Form settings', 'oikode-forms' ),
					'layout'        => __( 'Layout', 'oikode-forms' ),
					'columns'       => __( 'columns', 'oikode-forms' ),
					'noField'       => __( 'Select a field to edit its settings.', 'oikode-forms' ),
					'inspector'     => __( 'Field settings', 'oikode-forms' ),
					'conds'         => __( 'Conditional logic', 'oikode-forms' ),
					'condAdd'       => __( 'Add condition', 'oikode-forms' ),
					'condShowIf'    => __( 'Show only if', 'oikode-forms' ),
					'op_eq'         => __( 'equals', 'oikode-forms' ),
					'op_neq'        => __( 'not equals', 'oikode-forms' ),
					'op_contains'   => __( 'contains', 'oikode-forms' ),
					'op_empty'      => __( 'is empty', 'oikode-forms' ),
					'op_not_empty'  => __( 'is not empty', 'oikode-forms' ),
					'value'         => __( 'Value', 'oikode-forms' ),
					'chooseField'   => __( '— field —', 'oikode-forms' ),
					'preview'       => __( 'Preview', 'oikode-forms' ),
					'previewHint'   => __( 'Live preview — interactive, but submissions are disabled.', 'oikode-forms' ),
					'group_input'   => __( 'Input fields', 'oikode-forms' ),
					'group_choice'  => __( 'Choice', 'oikode-forms' ),
					'group_layout'  => __( 'Layout', 'oikode-forms' ),
					'moveUp'        => __( 'Move up', 'oikode-forms' ),
					'moveDown'      => __( 'Move down', 'oikode-forms' ),
					'desktop'       => __( 'Desktop width', 'oikode-forms' ),
					'mobile'        => __( 'Mobile width', 'oikode-forms' ),
					'close'         => __( 'Close', 'oikode-forms' ),
				],
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'okf_preview' ),
				'settingsI18n' => [
					'label'          => __( 'Label', 'oikode-forms' ),
					'name'           => __( 'Field name (key)', 'oikode-forms' ),
					'required'       => __( 'Required', 'oikode-forms' ),
					'placeholder'    => __( 'Placeholder', 'oikode-forms' ),
					'help'           => __( 'Help text', 'oikode-forms' ),
					'width'          => __( 'Width', 'oikode-forms' ),
					'options'        => __( 'Options (one per line)', 'oikode-forms' ),
					'min'            => __( 'Min', 'oikode-forms' ),
					'max'            => __( 'Max', 'oikode-forms' ),
					'step'           => __( 'Step', 'oikode-forms' ),
					'rows'           => __( 'Rows', 'oikode-forms' ),
					'level'          => __( 'Heading level', 'oikode-forms' ),
					'content'        => __( 'Content', 'oikode-forms' ),
					'url'            => __( 'Image URL', 'oikode-forms' ),
					'alt'            => __( 'Alt text', 'oikode-forms' ),
					'accept'         => __( 'Accepted file types', 'oikode-forms' ),
					'multiple'       => __( 'Multiple files', 'oikode-forms' ),
					'checkbox_label' => __( 'Checkbox text', 'oikode-forms' ),
					'nl_group'       => __( 'Newsletter group', 'oikode-forms' ),
					'default'        => __( 'Default value', 'oikode-forms' ),
					'width_full'     => __( 'Full', 'oikode-forms' ),
					'width_half'     => __( 'Half', 'oikode-forms' ),
					'width_third'    => __( 'Third', 'oikode-forms' ),
				],
			] );
		}
	}

	public static function block_assets(): void {
		// Frontend-Styles auch im Block-Editor (SSR-Vorschau des Form-Blocks)
		wp_enqueue_style( 'okf-frontend', OKF_URL . 'assets/css/okf-frontend.css', [], OKF_VERSION );
		$forms = array_map( fn( $f ) => [ 'id' => $f['id'], 'title' => $f['title'] ], FormRepository::all() );
		foreach ( [ 'oikode-forms-form-editor-script', 'oikode-forms-feedback-editor-script' ] as $handle ) {
			wp_add_inline_script( $handle, 'window.okfBlockForms = ' . wp_json_encode( $forms ) . ';', 'before' );
		}
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden' );
		}
		$page    = sanitize_key( $_GET['page'] ?? '' );
		$ok_view = self::PAGES[ $page ] ?? 'dashboard';
		require OKF_DIR . 'includes/Admin/views/page.php';
	}

	/* ---------------- Actions ---------------- */

	public static function save_form(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_save_form' ) ) {
			wp_die( 'Forbidden' );
		}
		$id = FormRepository::save( [
			'id'     => absint( $_POST['form_id'] ?? 0 ),
			'title'  => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ),
			'schema' => json_decode( wp_unslash( $_POST['schema'] ?? '' ), true ) ?: [],
		] );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_EDIT . '&id=' . $id . '&saved=1' ) );
		exit;
	}

	public static function delete_form(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_delete_form' ) ) {
			wp_die( 'Forbidden' );
		}
		$id = absint( $_GET['id'] ?? 0 );
		FormRepository::delete( $id );
		EntryRepository::delete_by_form( $id );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_FORMS . '&deleted=1' ) );
		exit;
	}

	public static function entry_status(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_entry_status' ) ) {
			wp_die( 'Forbidden' );
		}
		$id     = absint( $_GET['id'] ?? 0 );
		$status = sanitize_key( $_GET['to'] ?? '' );
		if ( in_array( $status, [ 'new', 'read', 'archived' ], true ) ) {
			EntryRepository::set_status( $id, $status );
		}
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=' . self::SLUG_ENTRIES ) );
		exit;
	}

	public static function delete_entry(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_delete_entry' ) ) {
			wp_die( 'Forbidden' );
		}
		EntryRepository::delete( absint( $_GET['id'] ?? 0 ) );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_ENTRIES . '&deleted=1' ) );
		exit;
	}

	/** Einträge als Excel-CSV (UTF-8 BOM + Semikolon) exportieren — gefiltert wie die Liste. */
	public static function export_entries(): void {
		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'okf_export_entries' ) ) {
			wp_die( 'Forbidden' );
		}
		$form_id = absint( $_GET['form_id'] ?? 0 );
		$entries = EntryRepository::list( [ 'form_id' => $form_id, 'limit' => 20000 ] );
		if ( ! $entries ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_ENTRIES . '&empty=1' ) );
			exit;
		}

		// Feldspalten: name => label, union über die betroffenen Formulare.
		$forms  = [];
		foreach ( FormRepository::all() as $f ) {
			$forms[ (int) $f['id'] ] = $f;
		}
		$columns = []; // name => label
		$schemas = []; // form_id => [ name => field ]
		foreach ( $entries as $e ) {
			$fid = (int) $e['form_id'];
			if ( ! isset( $schemas[ $fid ] ) ) {
				$schemas[ $fid ] = [];
				foreach ( FormSchema::input_fields( $forms[ $fid ]['schema'] ?? [] ) as $fld ) {
					$schemas[ $fid ][ $fld['name'] ] = $fld;
					if ( ! isset( $columns[ $fld['name'] ] ) ) {
						$columns[ $fld['name'] ] = $fld['label'] ?? $fld['name'];
					}
				}
			}
		}

		$slug = $form_id && isset( $forms[ $form_id ] ) ? sanitize_title( $forms[ $form_id ]['title'] ) : 'all';
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="okf-entries-' . $slug . '-' . gmdate( 'Ymd-His' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM — deutsches Excel erkennt Umlaute sonst nicht.
		fputcsv( $out, array_merge( [ 'Form', 'Nr', 'Status', 'Datum', 'IP' ], array_values( $columns ) ), ';' );

		foreach ( $entries as $e ) {
			$row = [
				$forms[ (int) $e['form_id'] ]['title'] ?? '',
				(int) $e['entry_number'],
				(string) $e['status'],
				(string) $e['created_at'],
				(string) ( $e['ip'] ?? '' ),
			];
			foreach ( array_keys( $columns ) as $name ) {
				$val  = $e['entry_data'][ $name ] ?? '';
				$fld  = $schemas[ (int) $e['form_id'] ][ $name ] ?? null;
				$type = $fld ? FieldRegistry::get( $fld['type'] ) : null;
				if ( $fld && $type ) {
					$cell = $type->format( $fld, $val );
				} elseif ( is_array( $val ) ) {
					$cell = implode( ', ', array_map( fn( $x ) => is_array( $x ) ? ( $x['name'] ?? wp_json_encode( $x ) ) : (string) $x, $val ) );
				} else {
					$cell = (string) $val;
				}
				$row[] = $cell;
			}
			// fputcsv quotiert Felder mit Zeilenumbrüchen korrekt — Excel zeigt sie als Zellumbruch.
			fputcsv( $out, $row, ';' );
		}
		fclose( $out );
		exit;
	}

	/** Bulk-Aktionen: Einträge (Status/Löschen), Formulare (Löschen). */
	public static function bulk_entries(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_bulk_entries' ) ) {
			wp_die( 'Forbidden' );
		}
		$do  = sanitize_key( $_POST['do'] ?? '' );
		$fid = absint( $_POST['form_id'] ?? 0 );
		$n   = 0;
		foreach ( array_map( 'absint', (array) ( $_POST['ids'] ?? [] ) ) as $id ) {
			if ( 'delete' === $do ) {
				EntryRepository::delete( $id );
				$n++;
			} elseif ( in_array( $do, [ 'new', 'read', 'archived' ], true ) ) {
				EntryRepository::set_status( $id, $do );
				$n++;
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_ENTRIES . '&bulked=' . $n . ( $fid ? '&form_id=' . $fid : '' ) ) );
		exit;
	}

	public static function bulk_forms(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_bulk_forms' ) ) {
			wp_die( 'Forbidden' );
		}
		$n = 0;
		if ( 'delete' === sanitize_key( $_POST['do'] ?? '' ) ) {
			foreach ( array_map( 'absint', (array) ( $_POST['ids'] ?? [] ) ) as $id ) {
				FormRepository::delete( $id );
				EntryRepository::delete_by_form( $id );
				$n++;
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_FORMS . '&bulked=' . $n ) );
		exit;
	}

	public static function run_migration(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_run_migration' ) ) {
			wp_die( 'Forbidden' );
		}
		$result = \Oikode\Forms\Migration\Migrator::run();
		set_transient( 'okf_mig_report', $result, HOUR_IN_SECONDS );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_MIGRATE . '&migrated=1' ) );
		exit;
	}

	public static function run_cf7_migration(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_run_cf7_migration' ) ) {
			wp_die( 'Forbidden' );
		}
		$step   = sanitize_key( $_POST['cf7_step'] ?? '' );
		$result = 'rewrite' === $step
			? \Oikode\Forms\Migration\Cf7Migrator::rewrite()
			: \Oikode\Forms\Migration\Cf7Migrator::import_forms();
		set_transient( 'okf_cf7_mig_report', [ 'step' => $step ?: 'import', 'result' => $result ], HOUR_IN_SECONDS );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_MIGRATE . '&cf7=1' ) );
		exit;
	}

	public static function save_settings(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_save_settings' ) ) {
			wp_die( 'Forbidden' );
		}
		Settings::save( wp_unslash( $_POST['okf'] ?? [] ) );
		$section = sanitize_key( $_POST['okf_section'] ?? '' );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_SETTINGS . '&saved=1' . ( $section ? '&section=' . $section : '' ) ) );
		exit;
	}

	/** AJAX: Feld-Previews für die Editor-Canvas (fid → HTML). */
	public static function ajax_render_fields(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'okf_preview', 'nonce', false ) ) {
			wp_send_json_error( 'forbidden', 403 );
		}
		$fields = json_decode( wp_unslash( $_POST['fields'] ?? '[]' ), true ) ?: [];
		$out    = [];
		foreach ( $fields as $f ) {
			$f = FormSchema::normalize_field( $f );
			$t = FieldRegistry::get( $f['type'] );
			if ( $t ) {
				$out[ $f['id'] ] = $t->render( $f );
			}
		}
		wp_send_json_success( [ 'fields' => $out ] );
	}

	/** AJAX: Danke-Seite aus den Form-Einstellungen heraus anlegen. */
	public static function ajax_thanks_page(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'okf_preview', 'nonce', false ) ) {
			wp_send_json_error( 'forbidden', 403 );
		}
		$title = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ) ?: __( 'Thank you', 'oikode-forms' );
		$id    = wp_insert_post( [
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_content' => '<!-- wp:paragraph --><p>' . esc_html__( 'Thank you for your message!', 'oikode-forms' ) . '</p><!-- /wp:paragraph -->' . "\n"
				. '<!-- wp:oikode-forms/feedback /-->',
		], true );
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( $id->get_error_message() );
		}
		wp_send_json_success( [ 'id' => $id, 'title' => $title, 'url' => get_permalink( $id ), 'edit' => get_edit_post_link( $id, 'raw' ) ] );
	}

	/** Formular aus Vorlage erstellen. */
	public static function new_from_template(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_new_from_template' ) ) {
			wp_die( 'Forbidden' );
		}
		$tpl = \Oikode\Forms\Domain\Templates::get( sanitize_text_field( wp_unslash( $_POST['tpl'] ?? '' ) ) );
		if ( ! $tpl ) {
			wp_die( 'Unknown template' );
		}
		$id = FormRepository::save( [
			'title'  => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ) ?: $tpl['label'],
			'schema' => $tpl['schema'],
		] );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_EDIT . '&id=' . $id ) );
		exit;
	}

	/** Aktuelles Formular als eigene Vorlage speichern. */
	public static function save_template(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_save_template' ) ) {
			wp_die( 'Forbidden' );
		}
		$name   = sanitize_text_field( wp_unslash( $_POST['tpl_name'] ?? '' ) );
		$schema = json_decode( wp_unslash( $_POST['schema'] ?? '' ), true );
		if ( ! $name || ! is_array( $schema ) ) {
			wp_die( 'Missing name or schema' );
		}
		\Oikode\Forms\Domain\Templates::save_custom( $name, $schema );
		$id = absint( $_POST['form_id'] ?? 0 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . ( $id ? self::SLUG_EDIT . '&id=' . $id . '&tplsaved=1' : self::SLUG_FORMS . '&tplsaved=1' ) ) );
		exit;
	}

	/** WP-Seite mit dem Formular-Shortcode anlegen (Formular vorher speichern). */
	public static function create_page(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_create_page' ) ) {
			wp_die( 'Forbidden' );
		}
		$title  = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ) ?: __( 'Form', 'oikode-forms' );
		$schema = json_decode( wp_unslash( $_POST['schema'] ?? '' ), true );
		$form_id = FormRepository::save( [
			'id'     => absint( $_POST['form_id'] ?? 0 ),
			'title'  => $title,
			'schema' => is_array( $schema ) ? $schema : [],
		] );
		if ( is_wp_error( $form_id ) ) {
			wp_die( esc_html( $form_id->get_error_message() ) );
		}
		$page_id = wp_insert_post( [
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_content' => '[okf_form id="' . (int) $form_id . '"]',
		], true );
		if ( is_wp_error( $page_id ) ) {
			wp_die( esc_html( $page_id->get_error_message() ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_EDIT . '&id=' . $form_id . '&page_created=' . $page_id ) );
		exit;
	}

	public static function delete_template(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_delete_template' ) ) {
			wp_die( 'Forbidden' );
		}
		\Oikode\Forms\Domain\Templates::delete_custom( sanitize_key( $_GET['tpl'] ?? '' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_TPLS . '&tpldeleted=1' ) );
		exit;
	}

	public static function test_mail(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'okf_test_mail' ) ) {
			wp_die( 'Forbidden' );
		}
		$to = sanitize_email( wp_unslash( $_POST['to'] ?? get_option( 'admin_email' ) ) );
		set_transient( 'okf_test_result', [ 'ok' => Mailer::send_test( $to ), 'to' => $to ], 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG_SETTINGS . '&section=mail&tested=1' ) );
		exit;
	}
}
