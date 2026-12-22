=== Tools for WooCommerce ===
Contributors: deckerweb
Tags: woocommerce, catalog, cart, checkout, cleanup
Requires at least: 7.0
Tested up to: 7.1.4
Requires PHP: 8.3
Stable tag: 1.1.0-rc.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Werkzeuge für WooCommerce: aufgeräumter Shop, kostenlose Angebote, Katalog und Warenkorb-Regeln.

== Description ==

Plugin-Website
https://deckerwebplugins.com/de/plugins/tools-for-woocommerce/

Tools for WooCommerce ergänzt WooCommerce um eine ruhigere Arbeitsoberfläche und klar einstellbare Shop-Funktionen. Regulärer Verkauf, kostenlose Angebote, Präsentationskatalog und Bestellgrenzen lassen sich passend zum jeweiligen Shop konfigurieren.

* Werbung und Empfehlungen gezielt reduzieren; wichtige Warnungen erhalten.
* Kostenlose physische Produkte oder virtuelle Downloads sicher bestellen.
* Freiwillige Spenden-/Trinkgeldhinweise mit optionalem externem Link.
* Produkte als Katalog mit Kontaktweg präsentieren.
* Genau ein Artikel oder flexible Min-/Max-Regeln durchsetzen.
* Einstellungen je Website, Übernahme alter Konfiguration und JSON-Transfer.

Optionale Germanized-PDF-Gestaltung: Erscheinungsbild mit E-Mail-Entwürfen teilen und auf native Rechnungs-, Storno- und Lieferscheinvorlagenkopien anwenden. Benötigt Germanized Pro ab 4.3.10 / StoreaBill ab 3.7.3; ohne diese Voraussetzungen pausieren PDF-Aktionen. Originalvorlagen und archivierte PDFs bleiben erhalten.

== Installation ==

1. PHP ab 8.3, WordPress ab 7.0 und WooCommerce ab 11.1.2 verwenden.
2. Ein bisheriges Bereinigungs-Snippet oder die frühere Purify-WooCommerce-Testfassung deaktivieren.
3. Das ZIP unter Plugins → Installieren → Plugin hochladen installieren und aktivieren.
4. WooCommerce → Tools for WooCommerce öffnen. Ohne aktives WooCommerce liegt die Seite unter Einstellungen; die Shop-Funktionen pausieren, Einstellungen bleiben vorbereitbar.
5. Einen passenden Ausgangspunkt anwenden und die einzelnen Schalter anschließend speichern.

Beim manuellen Wechsel auf den neuen Pluginordner werden vorhandene alte Website-Einstellungen gelesen, solange noch keine neue Konfiguration gespeichert wurde. Es werden keine Produkte oder Bestellungen migriert. Alte und neue Implementierung nicht gleichzeitig betreiben.

== Frequently Asked Questions ==

= Kann der Shop weiterhin regulär verkaufen? =
Ja. „Aufgeräumter Shop“ erhält normalen Verkauf und Zahlungsarten.

= Wie erlaube ich genau ein Buch oder einen Artikel? =
Warenkorb-Regeln aktivieren und „Genau ein Artikel“ einschalten. Es ist ein Stück insgesamt zulässig.

= Werden Spenden im Checkout abgerechnet? =
Nein. Der Hinweis ist freiwillige Information; ein optionaler Link führt zu einem externen Unterstützungsangebot.

= Kann ich kostenlose Downloads und Versandprodukte mischen? =
Die kostenlosen Varianten sind getrennt. Im regulären Bestellbetrieb gelten weiterhin die WooCommerce-Funktionen.

= Gibt es ein Anfrageformular im Katalog? =
Der Katalog bietet einen konfigurierbaren Kontaktlink zu einer vorhandenen Seite oder einem Formular.

= Was passiert bei Deinstallation? =
Die neue Fassung liest die alte Konfiguration, bis neue Einstellungen gespeichert werden. Die alte Pluginfassung und das Snippet vorher deaktivieren.
Einstellungen bleiben standardmäßig erhalten. Nur bei aktivierter Löschoption werden eigene Website-Einstellungen entfernt; Produkte und Bestellungen bleiben erhalten.


= WordPress.com und Jetpack abschalten? =
Unter „Aufgeräumter Shop“ gibt es drei getrennte, standardmäßig ausgeschaltete Optionen: WordPress.com-Kontospalte ausblenden, unterstützte Jetpack-Werbung und Verbindungseinladungen ausblenden sowie neue Registrierungen, Kontoverknüpfungen und Wiederverbindungen sperren. Die Werbeoption entfernt auch den Jetpack-Werbetext aus dem Tooltip der Benutzerliste. Sicherheits- und Verbindungsfehler sowie die Verbindungsverwaltung bleiben sichtbar.
Vorhandene Zugangsdaten und Verbindungen werden nicht gelöscht oder getrennt. Die Sperre schaltet laufende verbundene Dienste nicht pauschal ab. WooPayments, Shipping, Tax, Google for WooCommerce und die App können für Einrichtung oder Wiederverbindung eine Freigabe benötigen. Die separate WooCommerce.com-Verbindung für Erweiterungsupdates bleibt unberührt. Einstellungen gelten je Website; Ausschalten oder Deaktivieren von TfWC gibt die Verbindungswege wieder frei.

== Changelog ==

= 1.1.0-rc.1 — 2026-12-22 =

* Behoben: Kundenadressen in Multisite stammen aus Shop-Bestellungen; gemeinsame Kontoadressen sind hier schreibgeschützt.
* Behoben: Kundenlisten ermitteln Bestellkennzahlen gebündelt und melden Datenbanklimits statt unvollständiger Ergebnisse.
* Behoben: PDF-Designs prüfen alle Vorlagenteile gemeinsam und schützen unterbrochene Entwürfe.

* Neu: Vollständige private XML-Vorschau des aktuellen Google-Feeds vor der öffentlichen Freigabe.
* Neu: Optionale Prüfliste für ältere ausstehende, zurückgestellte und laufende Bestellungen mit einstellbaren Schwellen und sicheren Prüfschritten.
* Neu: Google-Produkt-XML mit Kennungsprüfung, Produkt-/Kategoriefiltern, Vorschau, geplanter Erstellung und bewusster Freigabe.
* Neu: Produkt-Käuferansicht mit REST-gestützten Bestell- und Kundenlinks.
* Neu: Gefilterte Bestell- und Kunden-CSV-Exporte mit Spaltenauswahl und geschützten Textzellen.
* Neu: Optionale Dashboard-Zusammenfassung und ausdrücklich aktivierte Tages-/Wochenmails.
* Neu: Optionale Warenkorb-Hinweise mit sechs Vorlagen, Warenkorbbedingungen, Zeitplanung, Mustervorschau und dynamischer Ausgabe in klassischem und Block-Warenkorb sowie Kasse.

* Neu: Zentrale Shop-Menüverwaltung mit Zuordnung zu Shop/Verwaltung, Ausblenden, Reihenfolge, Herkunftserklärungen und Vorschau; auch ohne Menüaufteilung nutzbar.

* Neu: System & Diagnose mit nativen Unterseiten und gefilterten geplanten Aktionen für Administratoren; Toolbar-Einstieg separat abschaltbar.

* Neu: Optionale Kundenübersicht für Kundenkonten und Gäste mit wählbaren Spalten, Adressdetails, Bearbeitung von Kontoadressen und direkten Bestellverknüpfungen.

* Neu: Optionale Germanized-PDF-Gestaltung mit gemeinsamem E-Mail-Erscheinungsbild, geschützten nativen Entwurfskopien, PDF-Vorschau und bewusster Übernahme für Rechnungen, Stornierungen und Lieferscheine.
* Neu: Getrennte Optionen für die WordPress.com-Benutzerspalte, Jetpack-Verbindungswerbung und das Sperren neuer Verbindungen. WooCommerce.com-Updates bleiben unberührt.

* Neu: Der E-Mail-Designer zeigt konfigurierte PDF-Anhänge von WP Overnight. Die Shop-Übersicht verlinkt auf die PDF-Dokumenteinstellungen.

* Neu: QuickNav bietet Bestellstatus-Filter und Schnellzugriffe auf Shop-Seiten mit Ansicht und Bearbeitung.

* Neu: QuickNav mit Lucide-Icons, anpassbarem Haupteintrag, wichtigen Produkten und gruppierten Shop- und Erweiterungslinks.
* Neu: WooCommerce QuickNav und persönliche Favoriten pro Shop.
* Neu: Branding und Beispielvorschau für Recovery-Mails.

* Neu: Vorschau nach Zahlungsstatus, Anzeigeoptionen für Bestellpositionen und Bestellnummernsuche.
* Neu: Decorator-Übernahmehilfe für veröffentlichte Mail-Einstellungen und Import in einen Entwurf.

* Verbessert: Schlankere, dauerhaft sichtbare Produktkäufer-Filterleiste mit kurzen Beschriftungen, kompakten Aktionen und zugänglicher Hilfe.
* Verbessert: Produkt- und Kategorienfilter direkt in der Kundenübersicht mit gekauften Stückzahlen, passenden Bestellungen, Mengenrangfolge und Zeitraum-/Statusfiltern ohne Seitenwechsel.
* Verbessert: Übersichtliche Werkzeug-Einrichtung und Aufklapper-Abstände, visuelle Menü-Iconauswahl und Buchsymbole für die Toolbar.
* Verbessert: Direkte Verweise zu Menü-Ausblendoptionen und sparsame, als TfWC gekennzeichnete Querverweise in der Einstellungsübersicht und den WooCommerce-Einstellungen.
* Verbessert: Geführte Beispielvorschauen und verständliche Bedingungserklärungen ohne Speichern oder Aktivieren von Einstellungen.
* Verbessert: Optionale Texte für Nullpreis-Produkte und klassische Kasse sowie Ersatztext für Katalogpreise.
* Verbessert: Einheitliche Einrichtung der Shop-Werkzeuge, Rückkehrnavigation, Abstände und kompakte Footerlinks.
* Verbessert: Produktsuche nach Name oder Artikelnummer und Kaufauswertungen in beide Richtungen mit getrennten Stück- und Bestellzahlen.
* Verbessert: Kunden- und Kaufexporte mit passenden Spalten und Browser-Druckansicht zum Speichern von PDF-Berichten.
* Verbessert: Warenkorb-Hinweise unterstützen Fortschrittsbalken, Zieltexte und vorsichtige Ermittlung nativer Versandfreiheit.
* Verbessert: Menüverwaltung mit einheitlichem Zurück-Pfeil zur Modulübersicht, kompaktem Kopfbereich und einklappbaren Erklärungen.

* Verbessert: Vollständige fiktive Musterdaten oder ausdrücklich freigegebene echte Bestelldaten in der Mailvorschau; fehlende Adresspflichtfelder werden ausschließlich im Editor benannt.
* Verbessert: Menüverwaltung mit getrennten Ablagebereichen, sichtbaren Ziehgriffen und Einfügepositionen, deutlichen Zeilenfarben und eigenen Namen ausschließlich für das linke Admin-Menü.

* Verbessert: Deutlicher unterscheidbare Wechsel- und Hover-Hintergründe in Kunden- und Bestelllisten.

* Verbessert: Kundenübersicht mit sortierbaren Tabellenköpfen, klaren Typ-Badges, Telefonlinks, Kopierbestätigung und beim Scrollen erreichbarer Adress-Speicherleiste.

* Verbessert: Shiptastic-Unterseiten in QuickNav und Herkunftssymbole für Standard- und Erweiterungs-Cards in der Shop-Übersicht.

* Verbessert: QuickNav zeigt nur belegte Bestellstatus mit nativen Anzahlen und der kürzeren Beschriftung Shop-Einstellungen.

* Verbessert: Klare Bereiche für PDF-Vorschau und Bearbeitung, ausdrückliche Bestätigungen beim Ersetzen von Gestaltungswerten, direkte Germanized-Einstellungslinks und PDF-Modul unter dem E-Mail-Designer.

* Verbessert: QuickNav bietet eine eigene Seite für persönliche Menüfavoriten und kann Produktansicht und Vorschau in einem neuen Tab öffnen.
* Verbessert: Kompakte, durchsuchbare QuickNav-Favoriten und verschachtelte Einstellungslinks für WooCommerce, Germanized und PDF-Rechnungen.
* Verbessert: Module und Verwaltung trennen Konfiguration und Einstellungsübertragung.
* Behoben: Schreibsperren werden bei Verbindungs- oder Prozessabbruch freigegeben und blockieren spätere Speicheraktionen nicht dauerhaft.
* Behoben: Feed-XML und Erfolgsstatus werden gemeinsam gespeichert und vor der Erfolgsmeldung geprüft.
* Behoben: Speichern und Veröffentlichen von Maildesigns erfordern eine gültige aktuelle Revision.
* Behoben: Direkt erreichbare Verwaltungsseiten zeigen einen korrekten Seitentitel ohne PHP-Warnung.
* Behoben: Leere native Menüeinträge werden ohne PHP-Warnungen übersprungen.
* Behoben: Germanized-Anreden ohne überflüssiges Leerzeichen vor dem Komma.
* Behoben: Unter Analysen gebündelte Berichte bleiben im gewählten Menübereich und markieren den Analysen-Einstieg auch unter Verwaltung korrekt.
* Behoben: Changelog-Einträge folgen einheitlich der Reihenfolge Neu, Verbessert, Behoben, Sonstiges.
* Behoben: Lieferschein-Mailgestaltungen beim Wechsel zwischen Germanized Pro 4.x/5.x erhalten und verlegte Versanddokument-Einstellungen über die native Schnittstelle öffnen.
* Behoben: QuickNav und die Shop-Übersicht erhalten beim Lesen von Untermenüs den aktuellen Einstellungsabschnitt; WooCommerce-Einstellungsseiten bleiben vollständig sichtbar.
* Behoben: Die WordPress.com-Verbindungssperre berücksichtigt auch abweichende Groß- und Kleinschreibung von REST-Adressen.
* Behoben: QuickNav verwendet native Toolbar-Farben für das Haupt-Icon und dezente, gleichmäßig ausgerichtete Untermenü-Icons.

= 1.0.0 — 2026-11-13 =

* Neu: Shop-Einstellungsübersicht mit Direkteinstiegen sowie Prüfungen für Shop-Seiten und Versandzonen.
* Neu: E-Mail-Designer mit neun Grundstilen, Dynamic Tags und Unterstützung für Germanized-Vorlagen.
* Verbessert: Kaufbarkeits-, Gutschein- und Bestellstatusprüfung sowie aufgeteilte Admin-Navigation.
* Verbessert: WooCommerce-Branding in den Entwurf übernehmen und Vorschauoptionen dauerhaft speichern.
* Behoben: Schreibfehler und konkurrierende Speichervorgänge werden beim Speichern und Import abgefangen.
* Behoben: Fehlende deutsche Beschriftungen in der Einstellungsübersicht ergänzt.

= 0.3.0 — 2026-11-10 =
* Neu: Download-Prüfung an Bestellungen, Angebotsprüfung und Versandcheck im E-Mail-Designer.
* Neu: Optionale Unterstützungshinweise in Abschlussmails kostenloser Bestellungen, Produktdaten in Kataloganfragen und druckbare Packlisten.
* Neu: Alle Einstellungen, allgemeine Einstellungen oder den E-Mail-Designer separat übertragen und Importe vor dem Einspielen prüfen.
* Neu: Unterstützte cxThemes-Texte und Branding in einen Entwurf übernehmen und E-Mail-Vorschauen vor der Veröffentlichung prüfen.
* Neu: Katalogbetrieb mit optional ausgeblendeten Preisen, Erklärung und Kontaktlink.
* Neu: Warenkorb-Regeln für genau einen Artikel, Mindest-/Höchstmengen, Produktwerte und Mengenschritte.
* Neu: Optionale freiwillige Unterstützungshinweise für kostenlose physische Produkte und Downloads.
* Neu: Export/Import der Einstellungen und wahlweises Löschen der Website-Einstellungen.
* Verbessert: Umbenennung in Tools for WooCommerce mit neuem Pluginordner, neuer Textdomain und neuen Code-Präfixen; bisherige Einstellungen bleiben lesbar.
* Verbessert: Gemeinsame Update- und Plugin-Library-Komponenten aktualisiert; benötigt PHP 8.3.
* Behoben: Regulären Verkauf als Standard erhalten und Speicherbestätigung einmalig anzeigen.

= 0.2.0 — 2026-10-06 =
* Neu: Voreinstellungen Aufgeräumter Shop, Kostenlose Angebote und Individuell mit getrennten Versand- und Downloadvarianten.
* Verbessert: Werbung, Admin-Einstiege, Namen, Icons und Bestellboxen separat steuern; alte Konfiguration erhalten.
* Verbessert: Kostenlose Produkttypen, konfigurierte Downloads, Versand und Gebühren ungleich null prüfen.

= 0.1.0 — 2026-10-06 =
* Neu: Reversible WooCommerce-Bereinigung und geschützte kostenlose physische Bestellungen.
* Neu: Website-Einstellungen, optionale klassische Checkout-Texte und gemeinsame deckerweb-Anbindungen.
