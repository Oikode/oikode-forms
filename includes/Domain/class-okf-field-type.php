<?php
/**
 * FieldType-Interface: jeder Feldtyp liefert Label, Icon, Editor-Settings,
 * Render, Validate und Format (für Mails/Einträge).
 */

namespace Oikode\Forms\Domain;

defined( 'ABSPATH' ) || exit;

interface FieldType {

	/** Interner Typ-Key, z. B. 'text'. */
	public function type(): string;

	/** Anzeigename im Editor. */
	public function label(): string;

	/** Dashicon-Name. */
	public function icon(): string;

	/** Gruppe für die Editor-Palette: input|choice|layout */
	public function group(): string;

	/** Produziert das Feld Nutzerdaten (true) oder ist reines Layout (false)? */
	public function is_input(): bool;

	/** Editor-Settings: Liste der konfigurierbaren Eigenschaften. */
	public function settings(): array;

	/**
	 * Frontend-HTML für das Feld.
	 *
	 * @param array $field Normalisierte Feld-Definition (id, type, label, name, …)
	 * @param array $ctx   ['values'=>[], 'errors'=>[fieldId=>msg]]
	 */
	public function render( array $field, array $ctx = [] ): string;

	/**
	 * Wert validieren.
	 *
	 * @return true|\WP_Error
	 */
	public function validate( array $field, $value );

	/** Wert für Mails/Eintragsansicht formatieren. */
	public function format( array $field, $value ): string;
}
