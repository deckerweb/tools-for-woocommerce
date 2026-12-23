# Tools for WooCommerce

[English](README.md)

![Tools for WooCommerce](docs/artwork/github-banner-de-1280x640.png)

Praktische, modulare WooCommerce-Werkzeuge für Shopbetreiber, Shopmanager und Site Builder. Die Module aktivieren, die im eigenen Shop-Alltag helfen.

**Version 1.1.1 · WordPress ab 7.0 · PHP ab 8.3 · WooCommerce ab 11.1.2**

Erfolgreich mit WordPress 7.2 getestet.

[Website](https://deckerwebplugins.com/de/plugins/tools-for-woocommerce/) · [Wiki](https://github.com/deckerweb/tools-for-woocommerce/wiki) · [Anleitung](https://github.com/deckerweb/tools-for-woocommerce/wiki/User-guide-de) · [Downloads](https://github.com/deckerweb/tools-for-woocommerce/releases)

[Installation](#section-0) · [Funktionen](#section-1) · [Voraussetzungen und Grenzen](#section-2) · [FAQ](#section-3) · [Screenshots](#section-4) · [Änderungsverlauf](#section-5) · [Über das Projekt](#section-6) · [Hilfe und Sicherheit](#section-7)

## Auf einen Blick

Ein modularer Werkzeugkasten für den WooCommerce-Alltag. Shop-Verwaltung vereinfachen, E-Mails gestalten, Kunden und Käufe finden sowie Hinweise, Berichte und Produktfeeds einrichten. Für Shopbetreiber, Shopmanager und Site Builder. Du aktivierst die Module, die dein Shop benötigt.

<a id="section-0"></a>

## Installation

1. Das installierbare **tools-for-woocommerce-1.1.1.zip** unter [Releases](https://github.com/deckerweb/tools-for-woocommerce/releases) herunterladen.
2. Unter **Plugins → Installieren → Plugin hochladen** hochladen und aktivieren.
3. **WooCommerce → Tools for WooCommerce** öffnen. Ohne WooCommerce: **Einstellungen → Tools for WooCommerce**.
4. Benötigte Module konfigurieren, verfügbare Vorschauen prüfen und anschließend bewusst aktivieren und speichern.
5. Neue Shop-Abläufe vor dem Einsatz mit einer Testbestellung, Mailzustellung und dem verwendeten Builder-Checkout prüfen.

Ein Update erhält vorhandene Einstellungen. Bei älteren Purify-Installationen zuerst das alte Plugin beziehungsweise Snippet deaktivieren; nicht beide Implementierungen gleichzeitig betreiben.

<a id="section-1"></a>

## Feature Highlights

- **Shop-Verwaltung vereinfachen:** Menüs ordnen, Empfehlungen reduzieren und wichtige Bereiche über QuickNav erreichen.
- **E-Mails gestalten:** Erscheinungsbild und Texte bearbeiten, Vorschauen prüfen und Designs gezielt veröffentlichen.
- **Kunden und Käufe verstehen:** Käufer nach Produkt oder Kategorie finden und Kaufmengen sowie Bestellungen vergleichen.
- **Warenkorb-Hinweise gezielt einsetzen:** Bedingungen, Zeiträume und Prioritäten festlegen und die Ausgabe vorab prüfen.
- **Shop-Daten auswerten:** Bestellungen und Bestände überblicken, gefilterte CSVs exportieren und Kaufberichte drucken.
- **Produktdaten für Google bereitstellen:** XML-Feed erstellen, Kennungen prüfen und die vollständige Ausgabe vor der Freigabe ansehen.

![Passende Module wählen und einzeln konfigurieren.](docs/screenshots/de/modules.png)

Passende Module wählen und einzeln konfigurieren.

![Einen E-Mail-Entwurf neben der Live-Vorschau bearbeiten.](docs/screenshots/de/email-designer.png)

Einen E-Mail-Entwurf neben der Live-Vorschau bearbeiten.

![Produktkäufer direkt in der Kundenübersicht finden.](docs/screenshots/de/inline-product-search.png)

Produktkäufer direkt in der Kundenübersicht finden.

Die vollständige [Anleitung](https://github.com/deckerweb/tools-for-woocommerce/wiki/User-guide-de) erklärt Einrichtung, Bedienung und Grenzen. Die [Screenshot-Galerie](https://github.com/deckerweb/tools-for-woocommerce/wiki/Screenshots-de) zeigt die Hauptfunktionen.

### Alle Module

- **Aufgeräumter Shop.** Empfehlungen und Werbung einzeln reduzieren. Sicherheitshinweise, Verkauf und Zahlungsarten bleiben funktionsfähig.
- **Menüs und QuickNav.** Shop-Menüpunkte anordnen oder ausblenden, Shop-Arbeit und Verwaltung trennen und Produkte, Einstellungen und Favoriten schneller erreichen.
- **E-Mail-Designer.** Grundstil wählen, Erscheinungsbild und Texte bearbeiten, Platzhalter einfügen, Desktop-/Mobilvorschauen prüfen und bewusst veröffentlichen. WooCommerce steuert weiterhin den Mailversand.
- **Warenkorb-Hinweise.** Hilfreiche Hinweise mit Bedingungen, Zeiträumen und Prioritäten erstellen. Musterwarenkorb und Zielfortschritt zeigen, ohne Preise oder Versand zu ändern.
- **Kunden und gekaufte Produkte.** Konten oder Gäste finden, Adressen und Bestellungen öffnen und direkt Käufer eines Produkts oder einer Kategorie suchen. Kaufmengen und passende Bestellungen vergleichen.
- **Shop-Werkzeuge und Berichte.** Ältere Bestellungen prüfen, knappe Bestände überblicken, gefilterte CSVs exportieren und Kaufberichte über den Browserdruck als PDF speichern.
- **Kostenlose Produkte.** Physische Nullpreis-Bestellungen oder virtuelle Downloads absichern. Optionale Unterstützungshinweise können extern verlinken; sie ziehen keine Zahlung ein.
- **Katalogmodus und Warenkorb-Regeln.** Einen Katalog mit Kontaktlink präsentieren oder Mengen-/Wertgrenzen setzen, einschließlich genau eines Stücks pro Bestellung.
- **Google-Produktfeed.** Eine Google-XML-Quelle für physische Produkte einschließlich Bücherkennungen erstellen. Probleme und vollständiges privates XML vor der öffentlichen Aktivierung prüfen.
- **Germanized-PDF-Design.** Das Erscheinungsbild auf native Vorlagenkopien übertragen und PDF-Vorschauen prüfen. Benötigt die unterstützte Germanized-Pro-/StoreaBill-Anbindung.
- **Einstellungen übertragen.** Alle TfWC-Einstellungen oder nur den E-Mail-Designer exportieren. Importe bewusst prüfen; Produkte, Bestellungen und WooCommerce-Einrichtung sind nicht enthalten.

<a id="section-2"></a>

## Voraussetzungen und Grenzen

Alle Module gelten pro Website. Warenkorb-Hinweise ändern keine Preise, Rabatte oder Versandarten. Kostenlose Betriebsarten und Katalogmodus benötigen passende Produkte und WooCommerce-Konfiguration. Klassische Checkout-Felder und Beschriftungen können sich in Blocks oder Buildern unterscheiden.

Kunden-/Kaufberichte verwenden native WooCommerce-Indizes und begrenzen große Abfragen; engere Filter können erforderlich sein. Der Google-Feed deckt physische einfache Produkte und Varianten ab, verwaltet keine Werbung und garantiert keine Merchant-Freigabe. Germanized-PDF-Aktionen benötigen Germanized Pro ab4.3.10 mit StoreaBill ab3.7.3 und die jeweilige native Dokumentfunktion.

Ohne passende Abhängigkeiten pausiert die Wirkung; vorhandene Werte bleiben erhalten.

<a id="section-3"></a>

## FAQ

### Welche Voraussetzungen gelten?

WordPress ab 7.0, PHP ab 8.3 und WooCommerce ab 11.1.2 für Shop-Funktionen. Ohne passendes WooCommerce pausieren diese Funktionen; die sichere TfWC-Konfiguration bleibt erreichbar.

### Kann der Shop normal weiterverkaufen?

Ja. Die Module sind optional. Ein ausgeblendetes Zahlungsmenü deaktiviert keine Zahlungsart. Katalogmodus und kostenlose Betriebsarten ändern den Bestellbetrieb bewusst und müssen separat eingerichtet werden.

### Gewähren Warenkorb-Hinweise Rabatt oder Versandfreiheit?

Nein. Sie erläutern bestehende Bedingungen. Native Versandfreiheit wird nur bei eindeutig unterstützten Voraussetzungen bestätigt; unbekannte Adressen oder Erweiterungsregeln können eine Bestätigung verhindern.

### Kann ich Käufer finden und ihre Käufe exportieren?

Ja. Die Kundenübersicht bietet direkte Produkt-/Kategoriefilter. Separate Kaufberichte bieten gefilterte CSVs und eine private Druckansicht zum Speichern als PDF. Berichte erzeugen keine Rechnungen und kontaktieren keine Kunden.

### Warum klappt die Testmail, aber Kundenmails kommen nicht an?

Der Designer steuert die Gestaltung, nicht die WooCommerce-Versandschalter. Prüfen, ob die native Mail aktiviert ist, HTML verwendet, im veröffentlichten Design ausgewählt wurde und WordPress-Mails zugestellt werden.

### Woher kommen ISBN/EAN-Werte?

Die native Produktkennung oder ein ausdrücklich gewähltes Metafeld/Attribut zuordnen. Bindestriche und Leerraum werden für die Feed-Prüfung entfernt; gespeicherte Produkte bleiben unverändert. Bücher benötigen eine gültige ausgabenspezifische ISBN-13. Google entscheidet separat über die Freigabe.

### Was passiert mit Adressen und Daten?

Kontoadressänderungen einer Einzelinstallation schreiben frühere Bestellungen nicht um. Multisite zeigt Bestelladressen dieses Shops und sperrt hier Änderungen gemeinsamer Kontoadressen. Deaktivieren erhält Daten; beim Deinstallieren bleiben Einstellungen ohne ausdrückliche Löschwahl erhalten. Produkte und Bestellungen bleiben unberührt.

[Alle Fragen nach Themen](https://github.com/deckerweb/tools-for-woocommerce/wiki/FAQ-de)

<a id="section-4"></a>

## Screenshots

[Hauptfunktionen in Bildern](https://github.com/deckerweb/tools-for-woocommerce/wiki/Screenshots-de). Alle Aufnahmen verwenden eine neutrale Beispielinstallation mit fiktiven Daten.

<a id="section-5"></a>

## Änderungsverlauf

### 1.1.1 — 2026-12-23

* **Verbessert:** Deutsche und englische Banner, Produktvorstellung und Feature Highlights auf den modularen Funktionsumfang abgestimmt.

### 1.1.0 — 2026-12-22

* **Neu:** Warenkorb-Hinweise mit Bedingungen, Zeitplanung, Fortschritt, Mustervorschau und dynamischer Ausgabe in klassischem und Block-Warenkorb sowie Kasse.
* **Neu:** Kundenübersicht mit Kontakt-/Adressdetails und direktem Produkt-/Kategoriefilter für Kaufmengen und passende Bestellungen.
* **Neu:** Shop-Werkzeuge für Produktkäufer, gefilterte CSV-Exporte, druckbare Kaufberichte, Bestellprüfung und Shop-Zusammenfassung mit optionaler geplanter E-Mail.
* **Neu:** Google-Produkt-XML mit Bücher-/allgemeinem Profil, Kennungsprüfung, vollständiger privater XML-Vorschau und bewusster öffentlicher Aktivierung.
* **Neu:** Germanized-PDF-Design mit gemeinsamem Erscheinungsbild, geschützten Entwurfskopien und getrennten Vorlagen-/Designvorschauen.
* **Neu:** Shop-Menüverwaltung, QuickNav-Direktzugriffe und Favoriten, visuelle Symbolauswahl und passende Einstellungsverweise.
* **Neu:** Getrennte Optionen für WordPress.com-/Jetpack-Nutzerspalte, Werbung und neue Verbindungen.
* **Verbessert:** E-Mail-Gestaltung, Muster-/Bestellvorschauen, Platzhalter, Versandchecks und unterstützte PDF-Einstellungslinks.
* **Verbessert:** Einheitliche Modulansichten, kompakte Kundenfilter, geführte Einrichtung und klarere Beschriftungen für kostenlose Angebote und Kataloge.
* **Behoben:** Überlappende Einleitungstexte unterstützter Germanized-Mails im TfWC-Design verhindert.
* **Behoben:** Gastbestellungen werden zuverlässig in den Bestellkennzahlen der Kundenliste berücksichtigt.
* **Behoben:** Die Mustervorschau markiert unveränderte Hinweis-Einstellungen nicht mehr als ungespeichert.
* **Behoben:** Abgebrochene Speicheraktionen hinterlassen keine dauerhafte Einstellungssperre.
* **Behoben:** Der Feed-Aufbau meldet Erfolg erst nach Speicherung und Prüfung des vollständigen Datenstands.
* **Behoben:** E-Mail-Entwürfe und Veröffentlichung benötigen eine aktuelle Revision und verhindern veraltete Überschreibungen.
* **Behoben:** Multisite-Kundendetails zeigen Bestelladressen dieses Shops; gemeinsame Kontoadressen sind hier schreibgeschützt.
* **Behoben:** Kundenlisten ermitteln Bestellkennzahlen gebündelt und melden Datenbanklimits statt unvollständiger Ergebnisse.
* **Behoben:** PDF-Designs prüfen alle Vorlagenteile gemeinsam und schützen unterbrochene Entwürfe.

### 1.0.0 — 2026-11-13

* **Neu:** E-Mail-Designer mit Grundstilen, Platzhaltern, Erscheinungsbild, Live-Vorschau und getrenntem Entwurf/Veröffentlichen.
* **Neu:** Aufräumoptionen, kostenlose physische Angebote/Downloads, Katalogmodus und Warenkorb-/Bestellregeln.
* **Neu:** Shop-Einstellungsübersicht mit direkten Links und praktischen Shop-Prüfungen.
* **Neu:** JSON-Transfer für Einstellungen und Maildesign, optionale Unterstützungshinweise und gezielte Deinstallationsbereinigung.
* **Verbessert:** Websitebezogene Konfiguration und Zusammenspiel mit unterstützten WooCommerce-Abläufen.

<a id="section-6"></a>

## Über das Projekt

Entwickelt und herausgegeben von David Decker – DECKERWEB. Aus gezielten Aufräumfunktionen ist ein modularer Werkzeugkasten für den WooCommerce-Alltag geworden.

<a id="section-7"></a>

## Hilfe und Sicherheit

[Issues](https://github.com/deckerweb/tools-for-woocommerce/issues) · [Discussions](https://github.com/deckerweb/tools-for-woocommerce/discussions) · [Sicherheit](SECURITY-de.md) · [Ko-fi](https://ko-fi.com/deckerweb) · [Newsletter](https://deckerwebplugins.com/newsletter/?source=tools-for-woocommerce&platform=github&lang=de)

© 2026 David Decker – DECKERWEB. Plugin: [GPL v2 oder höher](LICENSE).

Enthaltene Drittanbieter-Dateien behalten ihre Hinweise und Lizenzen: [Lucide](assets/quicknav/LICENSE.txt), [DejaVu-Schriften](assets/fonts/LICENSE). WooCommerce und optionale Erweiterungen sind eigenständige Produkte.
