=== Oikode Forms ===
Contributors: oikode
Tags: forms, contact form, form builder, conditional logic
Requires at least: 6.4
Requires PHP: 8.1
Stable tag: 1.3.0
License: GPLv3 or later

Formular-Builder: Mehrseiten-Formulare, Conditional Logic, Mail-Versand (SMTP), Einträge, Vorlagen und Feedback-Seiten.

== Changelog ==

= 1.3.0 =
* Reply-To pro Mail: Benachrichtigung → Besucher-E-Mail (reply_to_field/Fallback: erstes E-Mail-Feld), Bestätigung → Notification-Empfänger
* CF7-Importer übernimmt additional_headers Reply-To

= 1.2.0 =
* CF7-Import als 3-Schritte-Assistent (Import → Umschreiben → Abschluss)
* Dedup: identische CF7-Formulare (nur anderer Empfänger) → ein okf-Formular mit Mail-Routing
* [okf_form v_<feld>="Wert"]: Feld-Presets pro Verwendung

= 1.1.0 =
* Neu: Generischer Contact-Form-7-Importer im Migration-Tab — Formulare, Mails, Autoresponder + Shortcode-Rewrite (post_content + Elementor) mit Backup.

= 1.0.0 =
* Erstes stabiles Release.

= 0.9.0 =
* Massenaktionen mit Multiselect: Eintraege (gelesen/neu/archivieren/loeschen), Formulare (loeschen inkl. Eintraege)
* Excel-Export der Eintraege (UTF-8 BOM, Semikolon, quotierte Zeilenumbrueche)
* Mediathek-Anhaenge fuer Admin- und Bestaetigungsmails
* Einheitlicher Seitenkopf: Plugin-Titel + Seitentitel im Hero, doppelte Header entfernt
* Addons und „Oikode Plugins" (Familie mit Integrations-Uebersicht) als getrennte Menueseiten
* Menue-Reihenfolge vereinheitlicht (… → Migration → Einstellungen → Addons → Oikode Plugins)

= 0.2.0 =
* Editor: avn-Layout (Canvas links, Sidebar rechts mit Accordion-Palette), Settings via Zahnrad-Modal, Desktop/Mail/Mobile-Ansichten, schwebende Feld-Toolbar
* Neu: Migrations-Assistent vr-forms-v2 (Formulare inkl. Seiten/Container/Felder, Eintraege, Mail-Log; idempotent)
* Fix: Spalten-Layouts 2/3 zeigten keine Spalten (flex-grow)
* i18n: POT aktualisiert, de_DE/_formal vervollstaendigt, en_US neu

= 0.1.0 =
* Erste Version
