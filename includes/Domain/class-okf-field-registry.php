<?php
/**
 * Zentrale Registry aller Feldtypen (filterbar via okf_field_types).
 */

namespace Oikode\Forms\Domain;

defined( 'ABSPATH' ) || exit;

// Mehrklassen-Dateien der Feldtypen (Autoloader findet Einzelklassen nicht).
require_once __DIR__ . '/class-okf-field-type.php';
require_once __DIR__ . '/class-okf-abstract-field-type.php';
foreach ( glob( __DIR__ . '/FieldTypes/class-okf-*.php' ) as $okf_ft_file ) {
	require_once $okf_ft_file;
}

final class FieldRegistry {

	/** @var array<string,FieldType>|null */
	private static ?array $types = null;

	/** @return array<string,FieldType> */
	public static function all(): array {
		if ( null === self::$types ) {
			$types = [];
			foreach ( [
				// Input
				FieldTypes\TextType::class,
				FieldTypes\EmailType::class,
				FieldTypes\PhoneType::class,
				FieldTypes\UrlType::class,
				FieldTypes\NumberType::class,
				FieldTypes\TextareaType::class,
				FieldTypes\DateType::class,
				FieldTypes\DatetimeType::class,
				FieldTypes\FileType::class,
				FieldTypes\PasswordType::class,
				FieldTypes\HiddenType::class,
				// Choice
				FieldTypes\SelectType::class,
				FieldTypes\RadioType::class,
				FieldTypes\CheckboxType::class,
				FieldTypes\CheckboxesType::class,
				FieldTypes\ConsentType::class,
				FieldTypes\NewsletterType::class,
				// Layout
				FieldTypes\HeadingType::class,
				FieldTypes\ParagraphType::class,
				FieldTypes\DividerType::class,
				FieldTypes\HtmlType::class,
				FieldTypes\ImageType::class,
			] as $class ) {
				$t             = new $class();
				$types[ $t->type() ] = $t;
			}
			self::$types = apply_filters( 'okf_field_types', $types );
		}
		return self::$types;
	}

	public static function get( string $type ): ?FieldType {
		return self::all()[ $type ] ?? null;
	}
}
