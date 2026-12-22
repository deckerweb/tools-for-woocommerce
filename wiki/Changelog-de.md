# Änderungsverlauf

[English](Changelog)

### 1.1.0-rc.1 — 2026-12-22

* Behoben: Kundenadressen in Multisite stammen aus Shop-Bestellungen; gemeinsame Kontoadressen sind hier schreibgeschützt.
* Behoben: Kundenlisten ermitteln Bestellkennzahlen gebündelt und melden Datenbanklimits statt unvollständiger Ergebnisse.
* Behoben: PDF-Designs prüfen alle Vorlagenteile gemeinsam und schützen unterbrochene Entwürfe.

* Neu: Vollständige private XML-Vorschau des aktuellen Google-Feeds vor der öffentlichen Freigabe.
* Neu: Optionale Prüfliste für ältere ausstehende, zurückgestellte und laufende Bestellungen mit einstellbaren Schwellen und sicheren Prüfschritten.
* Neu: Google-Produkt-XML mit Kennungsprüfung, Produkt-/Kategoriefiltern, Vorschau, geplanter Erstellung und bewusster Freigabe.
* Neu: Produkt-Käuferansicht mit REST-gestützten Bestell- und Kundenlinks.
* Neu: Gefilterte Bestell- und Kunden-CSV-Exporte mit Spaltenauswahl und geschützten Textzellen.
* Neu: Optionale Dashboard-Zusammenfassung und ausdrücklich aktivierte Tages-/Wochenmails.
* Neu: Optionale Warenkorb-Hinweise mit Vorlagen, Bedingungen, Zeitplanung, Mustervorschau und Ausgabe in klassischem und Block-Warenkorb sowie Kasse.

- **Neu:** Zentrale Shop-Menüverwaltung mit Zuordnung zu Shop/Verwaltung, Ausblenden, Reihenfolge, Herkunftserklärungen und Vorschau; auch ohne Menüaufteilung nutzbar.

- **Neu:** System & Diagnose mit nativen Unterseiten und gefilterten geplanten Aktionen für Administratoren; Toolbar-Einstieg separat abschaltbar.

- **Neu:** Optionale Kundenübersicht für Kundenkonten und Gäste mit wählbaren Spalten, Adressdetails, Bearbeitung von Kontoadressen und direkten Bestellverknüpfungen.

- **Neu:** Optionale Germanized-PDF-Gestaltung mit gemeinsamem E-Mail-Erscheinungsbild, nativen Entwurfskopien, PDF-Vorschau und bewusster Übernahme für Rechnungen, Stornierungen und Lieferscheine.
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

- **Verbessert:** Menüverwaltung mit einheitlichem Zurück-Pfeil zur Modulübersicht, kompaktem Kopfbereich und einklappbaren Erklärungen.

- **Verbessert:** Vollständige fiktive Musterdaten oder ausdrücklich freigegebene echte Bestelldaten in der Mailvorschau; fehlende Adresspflichtfelder werden ausschließlich im Editor benannt.

- **Verbessert:** Menüverwaltung mit getrennten Ablagebereichen, sichtbaren Ziehgriffen und Einfügepositionen, deutlichen Zeilenfarben und eigenen Namen ausschließlich für das linke Admin-Menü.
- **Verbessert:** Deutlicher unterscheidbare Wechsel- und Hover-Hintergründe in Kunden- und Bestelllisten.
- **Verbessert:** Kundenübersicht mit sortierbaren Tabellenköpfen, klaren Typ-Badges, Telefonlinks, Kopierbestätigung und beim Scrollen erreichbarer Adress-Speicherleiste.

- **Verbessert:** Shiptastic-Unterseiten in QuickNav und Herkunftssymbole für Standard- und Erweiterungs-Cards in der Shop-Übersicht.
- **Verbessert:** QuickNav zeigt nur belegte Bestellstatus mit nativen Anzahlen und der kürzeren Beschriftung Shop-Einstellungen.

- **Verbessert:** Klare PDF-Vorschau- und Bearbeitungsbereiche, ausdrückliche Bestätigungen, native Einstellungslinks und Modul direkt unter dem E-Mail-Designer.
* Behoben: Schreibsperren werden bei Verbindungs- oder Prozessabbruch freigegeben und blockieren spätere Speicheraktionen nicht dauerhaft.
* Behoben: Feed-XML und Erfolgsstatus werden gemeinsam gespeichert und vor der Erfolgsmeldung geprüft.
* Behoben: Speichern und Veröffentlichen von Maildesigns erfordern eine gültige aktuelle Revision.
* Behoben: Direkt erreichbare Verwaltungsseiten zeigen einen korrekten Seitentitel ohne PHP-Warnung.
- **Behoben:** Leere native Menüeinträge werden ohne PHP-Warnungen übersprungen.

- **Behoben:** Germanized-Anreden ohne überflüssiges Leerzeichen vor dem Komma.
- **Behoben:** Unter Analysen gebündelte Berichte bleiben im gewählten Menübereich und markieren den Analysen-Einstieg auch unter Verwaltung korrekt.

- **Behoben:** Changelog-Kategorien folgen einheitlich der festgelegten Reihenfolge.

- **Behoben:** Lieferschein-Mailgestaltungen beim Wechsel zwischen Germanized Pro 4.x/5.x erhalten und verlegte Versanddokument-Einstellungen über die native Schnittstelle öffnen.

### 1.0.0 — 2026-11-13

- **Neu:** Shop-Einstellungsübersicht mit Direkteinstiegen sowie Prüfungen für Shop-Seiten und Versandzonen.
- **Neu:** E-Mail-Designer mit neun Grundstilen, Dynamic Tags und Unterstützung für Germanized-Vorlagen.
- **Verbessert:** Kaufbarkeits-, Gutschein- und Bestellstatusprüfung sowie aufgeteilte Admin-Navigation.
- **Verbessert:** WooCommerce-Branding in den Entwurf übernehmen und Vorschauoptionen dauerhaft speichern.
- **Behoben:** Schreibfehler und konkurrierende Speichervorgänge werden beim Speichern und Import abgefangen.
- **Behoben:** Fehlende deutsche Beschriftungen in der Einstellungsübersicht ergänzt.

### 0.3.0 — 2026-11-10
- **Neu:** Katalogbetrieb mit optional ausgeblendeten Preisen, Erklärung und Kontaktlink.
- **Neu:** Warenkorb-Regeln für genau einen Artikel, Mindest-/Höchstmengen, Produktwerte und Mengenschritte.
- **Neu:** Optionale freiwillige Unterstützungshinweise für kostenlose physische Produkte und Downloads.
- **Neu:** Export/Import der Einstellungen und wahlweises Löschen der Website-Einstellungen.
- **Verbessert:** Umbenennung in Tools for WooCommerce mit neuem Pluginordner, neuer Textdomain und neuen Code-Präfixen; bisherige Einstellungen bleiben lesbar.
- **Verbessert:** Gemeinsame Update- und Plugin-Library-Komponenten aktualisiert; benötigt PHP 8.3.
- **Behoben:** Regulären Verkauf als Standard erhalten und Speicherbestätigung einmalig anzeigen.

### 0.2.0 — 2026-10-06
- **Neu:** Voreinstellungen Aufgeräumter Shop, Kostenlose Angebote und Individuell mit getrennten Versand- und Downloadvarianten.
- **Verbessert:** Werbung, Admin-Einstiege, Namen, Icons und Bestellboxen separat steuern; alte Konfiguration erhalten.
- **Verbessert:** Kostenlose Produkttypen, konfigurierte Downloads, Versand und Gebühren ungleich null prüfen.

### 0.1.0 — 2026-10-06
- **Neu:** Reversible WooCommerce-Bereinigung und geschützte kostenlose physische Bestellungen.
- **Neu:** Website-Einstellungen, optionale klassische Checkout-Texte und gemeinsame deckerweb-Anbindungen.

