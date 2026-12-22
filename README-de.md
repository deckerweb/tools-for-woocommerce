# Tools for WooCommerce

[English](README.md)

Tools for WooCommerce ergänzt WooCommerce um eine ruhigere Arbeitsoberfläche und klar einstellbare Shop-Funktionen. Regulärer Verkauf, kostenlose Angebote, Präsentationskatalog und Bestellgrenzen lassen sich passend zum jeweiligen Shop konfigurieren.

Version 1.1.0-rc.1 · WordPress ab 7.0 · PHP ab 8.3 · WooCommerce ab 11.1.2

![E-Mail-Designer](docs/screenshots/designer.png)

![Neun Grundstile](docs/screenshots/styles.png)

![Shop-Einstellungen im Überblick](docs/screenshots/matrix.png)

[Auf einen Blick](#section-0) · [Installation und erste Schritte](#section-1) · [Funktionen und Bedienung](#section-2) · [Voraussetzungen und Grenzen](#section-3) · [FAQ](#section-4) · [Änderungsverlauf](#section-5) · [Über das Projekt](#section-6) · [Hilfe und Sicherheit](#section-7)

<a id="section-0"></a>

## Auf einen Blick

- Zielfortschritt anzeigen und native Versandfreiheit vorsichtig einordnen.
- Produktkäufer öffnen, gefilterte CSVs exportieren und den Shop mit einer kompakten Zusammenfassung samt optionaler geplanter E-Mail überblicken.


- E-Mail-Erscheinungsbild mit nativen Germanized-PDF-Vorlagenkopien teilen, vorschauen und bewusst übernehmen.
- WooCommerce-Menüs aufräumen und auf Wunsch Shop-Alltag und Verwaltung trennen.
- WooCommerce-Standardmails mit Grundstilen, Dynamic Tags, Live-Vorschau und Testversand gestalten.
- Kostenlosen Materialversand oder kostenlose Downloads einrichten und optional auf freiwillige Unterstützung hinweisen.
- Produkte als Katalog mit direktem Kontaktweg präsentieren.
- Warenkorb und Bestellung auf genau ein Stück oder eigene Mengen- und Wertgrenzen beschränken.
- Einstellungen und E-Mail-Designs gemeinsam oder getrennt zwischen TfWC-Installationen übertragen.

- Shop-Einstellungen, Zahlungsarten und E-Mail-Vorlagen über die Übersicht direkt öffnen. Shop-Seiten, Versandzonen, Produkte, Gutscheine und Bestellungen prüfen.

### Feature-Highlights

- **WordPress.com und Jetpack gezielt begrenzen.** Benutzerspalte, Werbehinweise und neue Verbindungen getrennt steuern; WooCommerce.com-Erweiterungsupdates bleiben erhalten.

- **Shop-Mails im eigenen Design.** Einen Grundstil wählen, Kopf- und Fußbereich gestalten und passende Dynamic Tags direkt am Textfeld einfügen. Vorschau, Testmail und Veröffentlichung sind eigene Schritte.
- **Gratisangebote mit passendem Bestellablauf.** Material versenden oder Dateien bereitstellen, jeweils für 0 €. Ein freiwilliger Unterstützungshinweis kann auf ein externes Angebot verweisen.
- **Genau ein Exemplar pro Bestellung.** Eine Regel begrenzt den gesamten Warenkorb auf ein Stück. Für andere Angebote lassen sich Mengen- und Wertgrenzen einstellen.
- **Kürzere Wege im Shop-Admin.** Empfehlungen reduzieren und das WooCommerce-Menü auf Wunsch in Tagesgeschäft und Verwaltung aufteilen.

<a id="section-1"></a>

Das optionale Modul **Kundenübersicht** ergänzt unter WooCommerce eine kompakte Kundenliste mit Suche, Filtern und wählbaren Spalten. Die Einzelansicht zeigt Kontaktdaten, Rechnungs-/Lieferadressen und verlinkte Bestellungen. Kundenkontoadressen lassen sich mit Shop-Berechtigungen bearbeiten; frühere Bestellungen bleiben unverändert. Gäste werden nach Rechnungs-E-Mail zusammengefasst und ihre Adressen mit Herkunft aus einer Bestellung angezeigt.

## Installation und erste Schritte

1. PHP ab 8.3, WordPress ab 7.0 und WooCommerce ab 11.1.2 verwenden.
2. Ein bisheriges Bereinigungs-Snippet oder die frühere Purify-WooCommerce-Testfassung deaktivieren.
3. Das ZIP unter Plugins → Installieren → Plugin hochladen installieren und aktivieren.
4. WooCommerce → Tools for WooCommerce öffnen. Ohne aktives WooCommerce liegt die Seite unter Einstellungen; die Shop-Funktionen pausieren, Einstellungen bleiben vorbereitbar.
5. Einen passenden Ausgangspunkt anwenden und die einzelnen Schalter anschließend speichern.

Beim manuellen Wechsel auf den neuen Pluginordner werden vorhandene alte Website-Einstellungen gelesen, solange noch keine neue Konfiguration gespeichert wurde. Es werden keine Produkte oder Bestellungen migriert. Alte und neue Implementierung nicht gleichzeitig betreiben.

<a id="section-2"></a>

## Funktionen und Bedienung

Die Mailvorschau verwendet ohne Freigabe vollständige Musterdaten. Mit „Echte Bestelldaten verwenden“ zeigt sie die vorhandenen Namen, Anschriften und Positionsangaben der ausgewählten Bestellung. Fehlende Pflichtangaben zur Anschrift werden außerhalb der Mailvorschau benannt; Bestelldaten bleiben unverändert. Diese Hinweise werden nicht an Kunden versendet.

### Aufgeräumter Shop

Drei neue, standardmäßig ausgeschaltete Schalter steuern die WordPress.com-Benutzerspalte, unterstützte Jetpack-Werbung samt Tooltip sowie neue Website-Registrierungen, Kontoverknüpfungen und Wiederverbindungen. Gespeicherte Verbindungen werden nicht getrennt oder gelöscht. Bestehende Dienste bleiben verbunden; die Sperre ist kein globaler Netzwerkblocker. WooPayments und andere abhängige Dienste können zur Einrichtung oder Wiederverbindung eine Freigabe benötigen. Sicherheits- und Verbindungsfehler bleiben sichtbar. Die separate WooCommerce.com-Updateverbindung bleibt unberührt.

Werbeempfehlungen, Marketing-/Umfragenotizen, Einrichtungsaufgaben und Bewertungsaufforderungen einzeln reduzieren. Die Standardkonfiguration erhält reguläre Käufe, Zahlungsarten und alle Admin-Einstiege. Menüausblendung ist separat: ein ausgeblendetes Zahlungsmenü schaltet keine Zahlungsart ab. Kundenverwaltung und gemeinsame WooCommerce-App bleiben verfügbar.

### Kostenlose Angebote

Die Voreinstellung „Kostenlose Angebote“ hat die Varianten physischer Versand und Downloads. Sie setzt alle Plugin-Schalter bewusst neu; „Individuell“ erhält gespeicherte Werte. Der Admin-Name lässt sich beispielsweise an einen Materialversand anpassen.

Physische Produkte benötigen expliziten Preis 0, die Produkttypen physisch/nicht herunterladbar und eine echte kostenlose Versandart ohne Bedingungen. Lieferadresse und Versandposition werden geprüft; Telefon und bestehende Kontoeinstellungen bleiben erhalten. WooCommerce setzt solche Bestellungen normalerweise auf „In Bearbeitung“, bis der Versand abgeschlossen wird.

Downloads benötigen Preis 0, die Merkmale virtuell und herunterladbar sowie konfigurierte Dateien. Die native Downloadverwaltung bleibt erreichbar. WooCommerce übernimmt Abschluss, Downloadberechtigungen und Auslieferung. Dateischutz, Anmeldepflicht, Downloadlimits und Ablauf werden in WooCommerce eingerichtet. Die kostenlosen Varianten erlauben keine gemischten Warenkörbe.

### Freiwillige Unterstützung

Optional einen Spenden-/Trinkgeldhinweis und einen externen Link eintragen. Klassische Shop-, Produkt-, Warenkorb-, Checkout- und Bestätigungsseiten können ihn anzeigen. Native Warenkorb-/Checkout-Blöcke erhalten die gewählten Hinweise ebenfalls; in eigenen Layouts steht `[twc_support_notice]` für einen Shortcode-Block bereit. Das Plugin erhebt keine Zahlung und fügt keine Gebühr hinzu.

### Katalog

Katalogbetrieb zeigt Produkte und sperrt neue Käufe im Shop, auch über die Store API und für Administratoren. Preise können sichtbar bleiben oder ausgeblendet werden. Eigener Erklärungstext und Kontaktlink können auf eine vorhandene Kontaktseite oder ein Anfrageformular verweisen. `[twc_catalog_notice]` ist für eigene Layouts verfügbar. Es wird kein eigenes Anfrageformular oder Anfragearchiv angelegt. Bestehende Bestellungen und Kundenkonten bleiben erhalten. Nach einem Wechsel Seiten-Caches leeren.

### Warenkorb-Regeln

„Grenzen für Warenkorb und Bestellung aktivieren“ einschalten. Für genau ein Exemplar zusätzlich „Genau ein Artikel“ wählen. Dann ist insgesamt ein Stück zulässig; alle anderen Mengen-/Wertregeln sind nachrangig.

Alternativ Mindest-/Höchstmenge der gesamten Bestellung, Mindest-/Höchstmenge je Produkt oder Variante, Mengenschritt und Mindest-/Höchstproduktwert einstellen. 0 bedeutet keine Grenze, ein Mengenschritt beginnt bei 1. Gleiche Varianten in mehreren Warenkorbzeilen werden für Produktgrenzen zusammengezählt. Beträge beziehen sich auf den Produktwert nach Rabatten ohne Steuern, Versand und Gebühren in der Shop-Währung. Mindestwerte werden beim Checkout geprüft; Höchstmengen und Mengenschritte zusätzlich beim Hinzufügen/Ändern. Native Mengenfelder können sich nach den ausgewählten Grenzen richten.

### Mehrere Websites und Daten

Einstellungen gelten pro Website, auch bei Netzwerkaktivierung. Der JSON-Export überträgt nur Plugin-Einstellungen, keine WooCommerce-Einrichtung, Produkte oder Bestellungen. Import ersetzt die aktuelle Konfiguration; Berechtigung und Sicherheitsprüfung sind erforderlich. Deaktivierung erhält alle Daten. Deinstallation erhält Plugin-Einstellungen standardmäßig; die eigene Löschoption kann sie je Website entfernen. Produkte, Bestellungen und Daten anderer Plugins bleiben immer erhalten.

<a id="section-3"></a>

## Voraussetzungen und Grenzen

Die neuen Bestellregeln greifen im klassischen WooCommerce-Checkout und in der Store API. Admin-Importe, individuelle Bestell-APIs und Abonnements-/Bundle-Erweiterungen sind keine allgemeine Schutzgrenze dieses Plugins. Komplexe zusammengesetzte Produkte sind gesondert zu testen.

Firmenfeld und angepasste Checkout-Überschriften betreffen den klassischen Checkout. Block-Felder/-Beschriftungen und besondere Builder-Layouts können eigene Einstellungen benötigen. Drittanbieter-Werbung und sämtliche Remote-Anfragen werden nicht pauschal blockiert. Ein später durch ein Fremdplugin ausgelöster Bestellfehler kann bereits eine offene Bestellung oder Reservierung hinterlassen.

Das Add-on bleibt ohne WooCommerce aktivierbar: abhängige Shop-Funktionen pausieren, die sichere Einstellungsseite bleibt erreichbar. Getestete Umgebungen und Grenzen stehen im lokalen Prüfbericht; keine ungeprüfte Multisite- oder Hosting-Garantie.

<a id="section-4"></a>

## FAQ

### Kann der Shop weiterhin regulär verkaufen?
Ja. „Aufgeräumter Shop“ erhält normalen Verkauf und Zahlungsarten.

### Wie erlaube ich genau ein Buch oder einen Artikel?
Warenkorb-Regeln aktivieren und „Genau ein Artikel“ einschalten. Es ist ein Stück insgesamt zulässig.

### Werden Spenden im Checkout abgerechnet?
Nein. Der Hinweis ist freiwillige Information; ein optionaler Link führt zu einem externen Unterstützungsangebot.

### Kann ich kostenlose Downloads und Versandprodukte mischen?
Die kostenlosen Varianten sind getrennt. Im regulären Bestellbetrieb gelten weiterhin die WooCommerce-Funktionen.

### Gibt es ein Anfrageformular im Katalog?
Der Katalog bietet einen konfigurierbaren Kontaktlink zu einer vorhandenen Seite oder einem Formular.

### Was passiert mit meinen bisherigen Einstellungen?
Die neue Fassung liest die alte Konfiguration, bis neue Einstellungen gespeichert werden. Die alte Pluginfassung und das Snippet vorher deaktivieren.

### Was passiert bei Deinstallation?
Einstellungen bleiben standardmäßig erhalten. Nur bei aktivierter Löschoption werden eigene Website-Einstellungen entfernt; Produkte und Bestellungen bleiben erhalten.

<a id="section-5"></a>

## Änderungsverlauf

### 1.0.0-rc.4 — 2026-11-13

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


<a id="section-6"></a>

## Über das Projekt

Entwickelt und herausgegeben von David Decker – DECKERWEB. Tools for WooCommerce verbindet gezielte Shop-Bereinigung mit optionalen Werkzeugen für unterschiedliche Verkaufs- und Angebotsmodelle.

<a id="section-7"></a>

## Hilfe und Sicherheit

[Issues](https://github.com/deckerweb/tools-for-woocommerce/issues) · [Discussions](https://github.com/deckerweb/tools-for-woocommerce/discussions) · [Security](https://github.com/deckerweb/tools-for-woocommerce/blob/main/SECURITY-de.md) · [Ko-fi](https://ko-fi.com/deckerweb)

© 2026 David Decker – DECKERWEB. Plugin: GPL v2 or later / GPL-2.0-or-later.

[Plugin-Website](https://deckerwebplugins.com/de/plugins/tools-for-woocommerce/) · [LICENSE](LICENSE)

### WooCommerce QuickNav erweitern

Über `tfwc_quicknav_products_links` und `tfwc_quicknav_taxonomies_links` können Erweiterungen Links unter Produkte beziehungsweise Kategorien, Marken und Attribute einhängen. Jeder Eintrag braucht einen eindeutigen Schlüssel, einen Text in `label`, eine absolute gleichseitige `url` und die am Ziel erforderliche WordPress-Berechtigung in `capability`. Die Zielseite prüft ihre Berechtigungen weiterhin selbst.

### Germanized-PDF-Gestaltung

Module → Germanized-PDF-Gestaltung öffnen. Die optionale Integration benötigt Germanized Pro ab 4.3.10 mit StoreaBill ab 3.7.3. Rechnungsvorschauen benötigen die aktive native Rechnungsfunktion. Lieferscheine hängen in Pro 4.x ebenfalls davon ab; Pro 5.x verwendet ein eigenes Versanddokument-Paket. Die Lieferscheinvorschau benötigt die native Shiptastic-Integration. Ohne diese Voraussetzungen pausieren PDF-Aktionen; das gespeicherte Profil bleibt bearbeitbar.

Ein gemeinsames PNG-/JPEG-Logo, Akzent- und Textfarbe sowie einen Schriftstil mit oder ohne Serifen speichern. Dazu ein schlichtes Grundlayout oder eine Akzentlinie, normale oder kompakte Tabellenabstände und 10–30 mm Seitenrand wählen. Die PDF-Schriften liegen lokal mit ihrer freien Lizenz bei; ein externer Schriftdienst wird nicht verwendet. E-Mails verwenden passende Systemschriften als Rückfall.

1. Unter **PDF ansehen** eine Dokumentvorlage wählen. Diese Auswahl aktiviert sie nicht. **PDF-Vorschau öffnen** zeigt die gespeicherte Vorlage mit Beispieldaten im neuen Tab; keine Vorlage und kein echter Beleg werden geändert.
2. **Vorschau mit TfWC-Gestaltung** zeigt getrennt davon, wie die oben gespeicherten Gestaltungswerte aussehen würden. Geänderte Werte vorher speichern. Auch diese Vorschau wendet nichts auf die Vorlage an.
3. Unter **Vorlagenkopie erstellen und gestalten** eine neue Entwurfskopie erstellen. Darauf die gespeicherte TfWC-Gestaltung erst nach Bestätigung der zu ersetzenden Werte anwenden.
4. Im Germanized-Editor alle Seiten und Felder prüfen. Erst anschließend bewusst veröffentlichen und als Standard wählen. Die Einstellungslinks oben führen direkt zur Rechnungs-, Storno- und Lieferscheinkonfiguration.
5. Der optionale E-Mail-Austausch ist zunächst eingeklappt. Jede Übertragung erklärt Richtung, Ziel und ersetzte Werte und verlangt eine Bestätigung. Die veröffentlichte E-Mail-Gestaltung bleibt unverändert.

Originale und veröffentlichte Vorlagen sind geschützt. Dynamische Blöcke bleiben erhalten; nur vorhandene Logoblöcke werden ersetzt. Fehlende Logoblöcke im nativen Editor ergänzen. SVG benötigt eine separate PNG-/JPEG-Kopie. Erste-Seite-Varianten, lange Anschriften, Positionen, Steuern, Rabatte und Versand vor der Verwendung prüfen. Die Schriftansicht im nativen Editor kann von der endgültigen PDF-Vorschau abweichen.

Das Erscheinungsbild lässt sich aus der wirksamen E-Mail-Gestaltung übernehmen oder auf einen E-Mail-Entwurf übertragen. Die veröffentlichte E-Mail-Gestaltung ändert sich erst nach bewusster Veröffentlichung im E-Mail-Designer. Das PDF wird nicht aus dem E-Mail-HTML konvertiert.

Angewendete PDF-Gestaltungen verwenden einen gespeicherten Stand: Spätere Profiländerungen müssen erneut gezielt auf einen Entwurf angewendet werden. Archivierte PDFs werden nicht neu erzeugt. Rechnungsnummern, Berechnung, Festschreibung, Bestellablauf und Versandzeitpunkte bleiben unverändert. Vorlagen und Dokumentdaten einschließlich der erstellten Kopien bleiben bei Deinstallation erhalten. Der Einstellungstransfer enthält weder Dokumentvorlagen noch Medien: Das Logo auf der Zielwebsite nach einem Import erneut auswählen.

## Warenkorb-Hinweise

Das optionale Modul **Warenkorb-Hinweise** in der Modulübersicht konfigurieren. Administratoren und Shopmanager erstellen zunächst pausierte Hinweise aus sechs Vorlagen, suchen, duplizieren oder löschen sie und prüfen Musterwarenkörbe. Bedingungen und Aktivierung werden gemeinsam gespeichert. Als Auslöser stehen Warenkorbwert, Produkte, Kategorien, eine tägliche Frist oder der aktuelle Herkunfts-Hostname zur Verfügung; außerdem ein allgemeiner Hinweis. Produkte und Kategorien werden nach Namen gewählt, Unterkategorien sind eingeschlossen.

Warenkorb, Kasse oder Shortcode als Platzierung wählen, bei Bedarf Beginn/Ende in Shop-Zeit, Priorität (kleinere Zahl zuerst) und eine exklusive Gruppe festlegen. Pro Platzierung erscheinen höchstens drei Hinweise; innerhalb einer Gruppe nur der erste passende. Die Vorschau simuliert die ausgewählten Produkte/Kategorien, Betrag und Menge ohne echten Warenkorb. Platzhalter ergänzen Rest-/Zielbetrag, Produkt-/Kategorienamen, Mengen und verbleibende Zeit. Eine optionale Schaltfläche öffnet einen normalen Link.

Klassischer Warenkorb und klassische Kasse sowie die jeweiligen WooCommerce-Blöcke werden unterstützt. Die Ausgabe wird nach Warenkorbänderungen aus der aktuellen WooCommerce-Sitzung neu berechnet. Für eigene Platzierungen dienen `[tfwc_cart_notices]` oder `[tfwc_cart_notices id="hinweis-id"]`; bei diesen Hinweisen muss die Platzierung Shortcode ausgewählt sein. Eigene Platzierungen laden dynamisch, damit keine warenkorbspezifische HTML-Ausgabe im Seitencache landet.

Beträge sind der Warenwert nach Rabatten, mit Steuer entsprechend der Warenkorbanzeige, ohne Versand und Gebühren. Schwellen bewusst festlegen: Hinweise vergeben keine Rabatte, konfigurieren keinen Versand und garantieren keinen Versandtermin. Die Herkunftsprüfung gilt nur beim direkten Einstieg, hängt von der Referrer-Richtlinie des Browsers ab und setzt keine Tracking-Cookies. Leere Warenkörbe zeigen keine Hinweise. Regeln bleiben beim Abschalten des Moduls oder von WooCommerce erhalten und sind im JSON-Einstellungstransfer enthalten. Nach einem Transfer Produkt-/Kategorie-IDs und Links im Zielshop prüfen.

[Newsletter](https://deckerwebplugins.com/newsletter/?source=tools-for-woocommerce&platform=github&lang=de)

## Produktkäufer, CSV-Exporte und Shop-Zusammenfassung

**Shop-Werkzeuge** in der TfWC-Modulübersicht öffnen. Produkt-Käuferansicht, CSV-Exporte und Shop-Zusammenfassung haben unabhängige Schalter und sind zunächst aus. Die Konfiguration bleibt ohne unterstützte WooCommerce-Version verfügbar; Shop-Funktionen pausieren dann.

**Produktkäufer:** Nach Produktname oder Artikelnummer suchen und ein Produkt oder eine Variante auswählen. Ergebnisse fassen Käufe je Kunde zusammen: Stückzahl, Bestellanzahl, letzte Bestellung und Bestelllinks bleiben getrennt. In der Kundenübersicht öffnet **Gekaufte Produkte** die Produkte und Varianten eines Kunden mit summierten Stückzahlen. Zeitraum nach Erstelldatum und Status sind auswählbar; Standard sind „In Bearbeitung“ und „Abgeschlossen“. Mengenerstattungen reduzieren die Stückzahl, reine Betragserstattungen nicht. Konten und Gäste bleiben getrennt. Produktbezogene Auswertungen benötigen den nativen Analytics-Index; fehlende Einträge erfordern gegebenenfalls dessen Aktualisierung. Höchstens 5.000 Quellbestellungen und 20 Sekunden; bei mehr als 5.000 indexierten Kandidaten für ein Produkt eine einzelne Variante oder Kundenansicht verwenden.

**Exporte:** Vorlage Bestellungen/Kunden, Zeitraum (einschließlich, Shop-Zeit), Status, Trennzeichen und Spalten wählen. Die Aktion **Kunden exportieren** der Kundenübersicht übernimmt Suche nach Name/E-Mail/Ort, Kontotyp und Sortierung in das Exportformular. Kundenexporte enthalten Kunden mit passenden Bestellungen, getrennt nach Konto beziehungsweise Gast-E-Mail und Währung. Kontaktdaten von Konten kommen soweit verfügbar aus dem aktuellen Kundenindex, Gastdaten aus den passenden Bestellungen. Spalten umfassen Name/E-Mail/Ort, Bestellanzahl, Summe sowie erste/letzte Bestellung im Zeitraum. Bestellexporte enthalten Produkte und eine Zeile pro Bestellung. Standard sind „In Bearbeitung“ und „Abgeschlossen“. Summen enthalten Steuer und Versand abzüglich Erstattungen. Dateien nutzen UTF-8 mit BOM und schützen vor Formelausführung in Textzellen. Höchstens 5.000 Quellbestellungen und 20 Sekunden pro Export; größere Auswahlen durch Zeitraum/Filter verkleinern. Fehler liefern keine unvollständige CSV-Datei. Bestellungen bleiben unverändert, Rechnungen werden nicht erzeugt.

**Shop-Zusammenfassung:** Dashboard-Widget und Shop-Werkzeuge zeigen die heutigen passenden Bestellungen, Summen getrennt nach Währung und eine aktuelle Liste geringer Bestände (erste 50 Produkte/Varianten). Grundlage sind Erstelldatum sowie „In Bearbeitung“/„Abgeschlossen“. Summen enthalten Steuer und Versand abzüglich Erstattungen: eine operative Übersicht, kein Buchhaltungsbericht. Die optionale E-Mail ist zunächst aus und benötigt Empfänger plus bewusste Aktivierung. Sie fasst den vorherigen vollständigen Tag oder die Woche Montag–Sonntag gegen 08:00 Uhr Shop-Zeit zusammen; WP-Cron kann die Zustellung verzögern. Enthalten sind Kennzahlen und Produktbestände, keine Kundenidentitäten. Vorschau/Speichern versenden keine E-Mail. Ein Einstellungsimport schaltet geplante E-Mails aus, bis sie ausdrücklich erneut aktiviert werden.

**Hinweis-Fortschritt:** Betragshinweise können einen zugänglichen Balken und einen eigenen Text bei Zielerreichung zeigen. Ein leerer Zieltext erhält das bisherige Verhalten (am Ziel ausblenden). Das native Versandfrei-Ziel ignoriert den manuell eingegebenen Betrag und nutzt eine einzelne passende native Versandart samt bekannter Lieferadresse. Native Gutschein-/Rabattbedingungen werden berücksichtigt. Bei unbekannter Adresse, uneindeutigen Versandarten/Paketen oder nicht unterstützten Erweiterungsfiltern erscheint eine neutrale Erklärung ohne Zusage. Eine Bestätigung besagt, dass eine kostenlose Versandrate verfügbar ist; sie wählt diese nicht aus und verändert keine Versandkosten. Ein nativer Versandanspruch lässt sich nicht allein mit dem Musterwarenkorb prüfen.


### Kunden- und Kaufauswertungen exportieren

**Kunden exportieren** in der Kundenübersicht übernimmt die aktuellen Filter ins Exportformular. **Diesen Kunden exportieren** im Kundendetail beschränkt den Export auf diese Identität. Die Ausgabe enthält Kunden mit passenden Bestellungen, keine Konten ohne passende Käufe. Spalten und Hilfen passen sich der Vorlage an; beim Vorlagenwechsel bleibt deren jeweilige Spaltenauswahl erhalten.

Produkt-/Kundenauswertungen bieten CSV für alle gefilterten Ergebnisgruppen, unabhängig von der sichtbaren Seite. **Drucken / als PDF sichern** öffnet eine private Druckansicht; der Druckdialog des Browsers ermöglicht das Speichern als PDF. Der Bericht ist keine Rechnung und benötigt keine Rechnungserweiterung. Es werden keine Dateien mit Kundendaten auf dem Server gespeichert.

Shop-Werkzeuge trennt Einrichtung und tägliche Nutzung: gewünschte Werkzeuge aktivieren, speichern und anschließend **Werkzeug öffnen** verwenden. Jedes Werkzeug erklärt seinen Nutzen und bietet einen Rückkehrpfeil zur Einrichtung.


## Bestellprüfung und geführte Einrichtung

Unter **Shop-Werkzeuge** die Funktion **Bestellungen mit Handlungsbedarf** aktivieren. Separate Stundenschwellen für ausstehende Zahlung, Zurückstellung und laufende Bearbeitung einstellen, speichern und die Prüfliste öffnen. Sie liest die 200 ältesten Kandidaten und zeigt bis zu 20 Treffer; das Dashboard-Widget führt zur vollständigen Ansicht. Grundlage ist die Erstellung oder bei laufender Bearbeitung der Zahlungszeitpunkt. Gründe und nächste Prüfschritte sind Hinweise: Es werden keine Bestellungen storniert, Zahlungen erstattet, Bestände geändert oder Nachrichten versendet. „In Bearbeitung“ allein sagt nichts über einen bereits erfolgten Versand aus.

**Warenkorbregeln**, **Kostenlose Angebote** und **Katalog** verwenden denselben Ablauf: konfigurieren, aktuelle Eingaben prüfen, bewusst aktivieren und speichern. Die Beispieldaten-Vorschau speichert und aktiviert nichts. Regelbeispiele verwenden dieselbe Prüfung wie die Kasse; Mengen werden je Produkt/Variante zusammengefasst, Werte gelten nach Rabatten ohne Steuer/Versand/Gebühren. „Genau ein Artikel“ überschreibt die übrigen Grenzen. Native Bestands-, Zahlungs-, Versand- und Drittanbieterregeln gelten weiterhin. Die Vorschau der Warenkorb-Hinweise erklärt die geprüften Bedingungen; ein Beispiel behandelt den Hinweis als aktiviert und bestätigt keine tatsächliche Versandfreiheit.

Kostenlose Betriebsarten unterstützen optionale Texte für Produkte zum Nullpreis, Produktschaltflächen und die Schaltfläche der klassischen Kasse. Leer bleiben bisherige Texte erhalten; der Kassentext benötigt aktivierte passende Kassentexte. Im Katalogbetrieb kann ein kurzer Text ausgeblendete Preise ersetzen. Beschriftungen verändern nur die Darstellung. Blöcke/Builder können eigene Texte verwenden; die tatsächliche Ausgabe im Shop prüfen.

## Google-Produktfeed

**Google-Produktfeed** in der Modulübersicht öffnen. Die Quelle unterstützt physische einfache Produkte und einzelne Varianten in der nativen Shop-Währung und einer vorhandenen Produktsprache. Sie übersetzt keine Produkte, verbindet kein Google-Konto, verwaltet keine Anzeigen und ergänzt kein Tracking.

1. Buch- oder allgemeines Profil, Zustand, Beschreibungsquelle und Kategorie-/Produktfilter wählen. Kategoriefilter berücksichtigen Unterkategorien; ein ausgeschlossener Hauptartikel schließt seine Varianten aus. Der gewählte Zustand gilt für alle enthaltenen Artikel.
2. Vorhandene Kennungen zuordnen: natives WooCommerce-Feld für GTIN/EAN/ISBN, ausdrücklich gewähltes Produkt-Metafeld oder Produktattribut. Bücher benötigen eine eigene gültige ISBN-13, auch je Variante; eine ISBN wird weder erfunden noch von einer anderen Ausgabe übernommen. ISBN-10 wird nicht stillschweigend umgerechnet. Optional stehen Marke/Verlag, MPN und eine tatsächliche Ersatzmarke bereit. Standard-Google-Kategorie und optionale benannte Shop-Kategoriezuordnungen wählen; die spezifischste Zuordnung hat Vorrang.
3. Speichern und **Gespeicherte Konfiguration prüfen und Feed erstellen** verwenden. Anzahl, Problemlinks und Beispielzeilen prüfen. Ungültige Produkte werden begründet ausgeschlossen; angezeigt werden die ersten 100 Problemzeilen und drei gültigen Produkte. Geprüft werden Kennungsformat/Prüfziffer, doppelte GTIN/Zustand, öffentliche Pflichtfelder, Preis, Bildformat/-abmessungen und unterstützte Verfügbarkeit. Die Prüfung bestätigt keine Kennungsinhaberschaft und garantiert keine Google-Freigabe.
4. Öffentlichen Abruf bewusst aktivieren und speichern. Die angezeigte URL im Merchant Center als Dateiquelle mit geplantem Abruf hinterlegen. Versand, Rückgaben und passende Zielregion/Währung dort konfigurieren. Der Feed reicht selbst keine Produkte ein.

Die Freigabe ist standardmäßig und nach Einstellungsimport aus. Beim Abschalten wird der Zugriff sofort geschlossen. Der XML-Zwischenspeicher enthält nur öffentliche Produktdaten und liegt je Website als Option ohne Autoload vor. WP-Cron erstellt stündlich neu und plant Aktualisierungen nach Produkt-/Bestands-/Steuer-/Shopänderungen; Google ruft unabhängig davon ab. Anonyme Anfragen erzeugen keinen Feed. Geänderte, fehlende oder über zwei Stunden alte Stände liefern bis zur Neuerstellung HTTP503; eine abgeschaltete Freigabe oder pausierte Abhängigkeit liefert404. Eine fehlgeschlagene Erstellung ersetzt keinen erfolgreichen Stand durch unvollständiges XML.

Diese Feed-Ausbaustufe prüft höchstens 5.000 veröffentlichte Quellprodukte/-varianten im gesamten Katalog, mit Grenzen von 20 Sekunden und 8 MiB XML; Filter heben diese Quellgrenze nicht auf. Versteckte, private, passwortgeschützte, virtuelle und herunterladbare Produkte sind ausgeschlossen, ebenso Nachbestellungen ohne unterstütztes Verfügbarkeitsdatum. Allgemeine Produkte benötigen eine vorhandene gültige GTIN; Produkte ohne GTIN liegen außerhalb dieses ersten Umfangs. Steuern des Basisstandorts sind außer in US/CA enthalten. Native aktive Angebotspreise werden als aktueller Preis verwendet. Dynamische Regional-/Rollenpreise, Mehrsprachigkeits-/Währungserweiterungen, eigene Sichtbarkeitsregeln und strukturierte Daten der Zielseite müssen im Shop geprüft werden. Katalogbetrieb und kostenlose Betriebsarten pausieren die Quelle.

[Google-Produktdatenspezifikation](https://support.google.com/merchants/answer/7052112?hl=de) · [GTIN und ISBN](https://support.google.com/merchants/answer/6324461?hl=de) · [Geplanter Abruf](https://support.google.com/merchants/answer/14991445?hl=de)

Die vollständige XML-Vorschau lässt sich nach dem Erstellen über **Vollständige XML-Vorschau öffnen** in einem neuen Tab prüfen. Sie zeigt den gesamten aktuellen Snapshot als XML-Text, auch bei ausgeschalteter öffentlicher Freigabe. Nur berechtigte Administratoren können sie öffnen; ungespeicherte Eingaben sind nicht enthalten. Nach Produkt-/Konfigurationsänderungen zunächst speichern und neu erstellen. Bindestriche und Leerzeichen in Kennungen werden vor der Prüfzifferprüfung entfernt; Produktdaten bleiben unverändert.

Die Menü- und Toolbar-Symbole lassen sich mit sichtbaren Symbolen und Beschriftungen auswählen; bisherige Werte bleiben erhalten. Die Toolbar bietet auch Buch/Bücher. In der Shop-Menüverwaltung führen Hinweise zu ausgeblendeten Einträgen direkt zu den verantwortlichen TfWC-Schaltern. Die Einstellungsübersicht ergänzt ausgewählte Themen um klar gekennzeichnete TfWC-Einstiege mit Aktivierungsstatus. In den nativen allgemeinen Produkteinstellungen und den E-Mail-Einstellungen stehen kompakte Querverweise; die Einstellungen werden weiterhin ausschließlich in den jeweiligen Modulen bearbeitet.

In der **Kundenübersicht** lässt sich bei aktivierter Produkt-Käuferansicht direkt nach Produkten/Varianten suchen oder eine Produktkategorie einschließlich Unterkategorien wählen. Die Käufer bleiben auf derselben Seite: Stückzahl nach Mengenerstattungen, passende Bestellungen und letzter passender Kauf sind getrennt sichtbar. Zeitraum und Bestellstatus sowie eine Mindeststückzahl und die normale Kunden-/Typfilterung grenzen die Auswertung ein. Standardmäßig zählen in Bearbeitung befindliche und abgeschlossene Bestellungen; die Sortierung beginnt mit der höchsten Stückzahl. Die Kundendetails zeigen weiterhin die gesamte Bestellhistorie. **Produktfilter zurücksetzen** entfernt die Kaufselektion. Die normale Kundenliste und bloße Produktsuchvorschläge führen keine Kaufaggregation aus. Es werden höchstens5.000 indexierte Quellbestellungen vor Datumsfilterung beziehungsweise1.000 Produkte je Kategorie verarbeitet, mit20Sekunden Laufzeitgrenze und20 Kunden pro Ergebnisseite. Bei fehlendem Kundenindexeintrag bleiben passende Bestellungen als Einstieg verfügbar. Die allgemeine Kundenexport-Aktion wird während der Kaufselektion ausgeblendet, damit kein Export eines anderen Filterumfangs suggeriert wird. Die bisherigen getrennten Käufer-/Kaufberichtsexporte bleiben unter Shop-Werkzeuge verfügbar. Kein Kontakt, Gutscheinversand oder sonstiger Schreibvorgang wird durch die Suche ausgelöst.

Die Kaufselektion bleibt als kompakte Filterleiste sichtbar: Produkt/Kategorie oben, Zeitraum, Status, Mindeststückzahl und Aktionen darunter. **Hilfe** blendet die ausführlichen Erläuterungen per Tastatur oder Klick ein und wieder aus; die Filter selbst werden nicht eingeklappt. Feldhöhen und Schriftgrößen bleiben unverändert.
