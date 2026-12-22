# Anleitung

[English](User-guide)

### Aufgeräumter Shop


![Aufgeräumter Shop](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/de/tidy-shop.png)


Werbeempfehlungen, Marketing-/Umfragenotizen, Einrichtungsaufgaben und Bewertungsaufforderungen einzeln reduzieren. Die Standardkonfiguration erhält reguläre Käufe, Zahlungsarten und alle Admin-Einstiege. Menüausblendung ist separat: ein ausgeblendetes Zahlungsmenü schaltet keine Zahlungsart ab. Kundenverwaltung und gemeinsame WooCommerce-App bleiben verfügbar.

Optional teilt **Aufgeräumter Shop → Navigation** das WooCommerce-Menü. Bestellungen, Kunden, verfügbare Zahlungen und Abonnements, Analysen und Produkte liegen im Kernmenü. Shop-Einstellungen, klassische Berichte und weitere Werkzeuge stehen unter Verwaltung.

### E-Mail-Designer


![E-Mail-Designer](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/de/email-designer.png)


Den Designer über die Karte oberhalb der TfWC-Einstellungen öffnen. E-Mail-Vorlage und Grundstil auswählen, Texte mit Dynamic Tags anpassen und unter **Branding** Kopf- und Fußbereich gestalten. Die Vorschau zeigt je nach Vorlage Beispieldaten oder Bestelldaten. Den Entwurf speichern, am Desktop und in der Smartphone-Vorschau prüfen und bei Bedarf eine Testmail senden. **Design veröffentlichen** aktiviert die Gestaltung für die im Designer ausgewählten Vorlagen. WooCommerce steuert weiterhin, welche Benachrichtigungen aktiviert sind und wann sie verschickt werden.

Unter **Branding → Aus WooCommerce übernehmen** lassen sich gespeicherte Farben, Kopfzeilenlogo, Logobreite, Ausrichtung und Fußzeilentext auswählen und in den Entwurf kopieren. Kopf- und Fußlogo haben getrennte Breiten. **Palette auf Grundstil zurücksetzen** entfernt die eigenen Farbwerte des Entwurfs. Die Vorschau zeigt die in WooCommerce hinterlegten Absenderdaten. Bei der E-Mail-Adressbestätigung verwendet die Vorschau Beispieldaten. Im regulären Versand erzeugt WooCommerce den Bestätigungslink.

### WordPress-Integration

Die WordPress-Befehlspalette findet die TfWC-Einstellungen und den E-Mail-Designer, wenn das zugehörige Menü für das angemeldete Konto verfügbar ist. Unter **Werkzeuge → Website-Zustand → Bericht** zeigt der TfWC-Abschnitt Versionen, Anbindungsstatus, aktive Shop-Funktionen und den Veröffentlichungsstatus des E-Mail-Designs.

### Einstellungen übertragen


![Einstellungen übertragen](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/de/transfer.png)


Unter **Verwaltung → Einstellungen übertragen** wählen, ob alle TfWC-Einstellungen, nur die allgemeinen Einstellungen oder nur der E-Mail-Designer übertragen werden. Die JSON-Datei in der Zielinstallation einfügen und die Importvorschau prüfen. Übertragene E-Mail-Designs im Designer prüfen und bei Bedarf bewusst veröffentlichen. Logos und feste Links auf der Zielwebsite kontrollieren. Die Übernahmehilfe für cxThemes steht im Designer zur Verfügung, wenn eine passende Quelle erkannt wird.

### Kostenlose Angebote


![Kostenlose Angebote](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/de/free-offers.png)


Die Voreinstellung „Kostenlose Angebote“ hat die Varianten physischer Versand und Downloads. Sie setzt alle Plugin-Schalter bewusst neu; „Individuell“ erhält gespeicherte Werte. Der Admin-Name lässt sich beispielsweise an einen Materialversand anpassen.

Physische Produkte benötigen expliziten Preis 0, die Produkttypen physisch/nicht herunterladbar und eine echte kostenlose Versandart ohne Bedingungen. Lieferadresse und Versandposition werden geprüft; Telefon und bestehende Kontoeinstellungen bleiben erhalten. WooCommerce setzt solche Bestellungen normalerweise auf „In Bearbeitung“, bis der Versand abgeschlossen wird.

Downloads benötigen Preis 0, die Merkmale virtuell und herunterladbar sowie konfigurierte Dateien. Die native Downloadverwaltung bleibt erreichbar. WooCommerce übernimmt Abschluss, Downloadberechtigungen und Auslieferung. Dateischutz, Anmeldepflicht, Downloadlimits und Ablauf werden in WooCommerce eingerichtet. Die kostenlosen Varianten erlauben keine gemischten Warenkörbe.

### Freiwillige Unterstützung

Optional einen Spenden-/Trinkgeldhinweis und einen externen Link eintragen. Klassische Shop-, Produkt-, Warenkorb-, Checkout- und Bestätigungsseiten können ihn anzeigen. Native Warenkorb-/Checkout-Blöcke erhalten die gewählten Hinweise ebenfalls; in eigenen Layouts steht `[twc_support_notice]` für einen Shortcode-Block bereit. Das Plugin erhebt keine Zahlung und fügt keine Gebühr hinzu.

### Katalog


![Katalog](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/de/catalog.png)


Katalogbetrieb zeigt Produkte und sperrt neue Käufe im Shop, auch über die Store API und für Administratoren. Preise können sichtbar bleiben oder ausgeblendet werden. Eigener Erklärungstext und Kontaktlink können auf eine vorhandene Kontaktseite oder ein Anfrageformular verweisen. `[twc_catalog_notice]` ist für eigene Layouts verfügbar. Es wird kein eigenes Anfrageformular oder Anfragearchiv angelegt. Bestehende Bestellungen und Kundenkonten bleiben erhalten. Nach einem Wechsel Seiten-Caches leeren.

### Warenkorb-Regeln


![Warenkorb-Regeln](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/de/cart-rules.png)


„Grenzen für Warenkorb und Bestellung aktivieren“ einschalten. Für genau ein Exemplar zusätzlich „Genau ein Artikel“ wählen. Dann ist insgesamt ein Stück zulässig; alle anderen Mengen-/Wertregeln sind nachrangig.

Alternativ Mindest-/Höchstmenge der gesamten Bestellung, Mindest-/Höchstmenge je Produkt oder Variante, Mengenschritt und Mindest-/Höchstproduktwert einstellen. 0 bedeutet keine Grenze, ein Mengenschritt beginnt bei 1. Gleiche Varianten in mehreren Warenkorbzeilen werden für Produktgrenzen zusammengezählt. Beträge beziehen sich auf den Produktwert nach Rabatten ohne Steuern, Versand und Gebühren in der Shop-Währung. Mindestwerte werden beim Checkout geprüft; Höchstmengen und Mengenschritte zusätzlich beim Hinzufügen/Ändern. Native Mengenfelder können sich nach den ausgewählten Grenzen richten.

### Mehrere Websites und Daten

Einstellungen gelten pro Website, auch bei Netzwerkaktivierung. Der JSON-Export überträgt nur Plugin-Einstellungen, keine WooCommerce-Einrichtung, Produkte oder Bestellungen. Import ersetzt die aktuelle Konfiguration; Berechtigung und Sicherheitsprüfung sind erforderlich. Deaktivierung erhält alle Daten. Deinstallation erhält Plugin-Einstellungen standardmäßig; die eigene Löschoption kann sie je Website entfernen. Produkte, Bestellungen und Daten anderer Plugins bleiben immer erhalten.

Die neuen Bestellregeln greifen im klassischen WooCommerce-Checkout und in der Store API. Admin-Importe, individuelle Bestell-APIs und Abonnements-/Bundle-Erweiterungen sind keine allgemeine Schutzgrenze dieses Plugins. Komplexe zusammengesetzte Produkte sind gesondert zu testen.

Firmenfeld und angepasste Checkout-Überschriften betreffen den klassischen Checkout. Block-Felder/-Beschriftungen und besondere Builder-Layouts können eigene Einstellungen benötigen. Drittanbieter-Werbung und sämtliche Remote-Anfragen werden nicht pauschal blockiert. Ein später durch ein Fremdplugin ausgelöster Bestellfehler kann bereits eine offene Bestellung oder Reservierung hinterlassen.

Das Add-on bleibt ohne WooCommerce aktivierbar: abhängige Shop-Funktionen pausieren, die sichere Einstellungsseite bleibt erreichbar. Die Voraussetzungen und modulspezifischen Grenzen vor dem Einsatz prüfen.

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

## Kundenübersicht


![Kundenübersicht](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/de/customers.png)


Unter Tools for WooCommerce → Module → Kundenübersicht aktivieren. Anschließend ist die Seite im WooCommerce-Untermenü und über QuickNav → Kunden erreichbar, auch für Shopmanager mit den passenden Bestellberechtigungen.

Nach Name, E-Mail oder Ort suchen und nach Kundenkonten/Gästen filtern. Spalten über „Sichtbare Spalten“ wählen; die Auswahl bleibt für diesen Benutzer in diesem Browser gespeichert. Ein Klick auf den Namen öffnet die direkt verlinkbare Einzelansicht.

Bei Kundenkonten „Adressen bearbeiten“ wählen und ausdrücklich speichern. Das betrifft nur die gespeicherten Kontoadressen, nicht frühere Bestellungen. Bei zwischenzeitlicher Änderung zunächst neu laden. Gastbestellungen werden nach Rechnungs-E-Mail gebündelt; das bestätigt keine gemeinsame Identität. Die gezeigten Gastadressen stammen aus der neuesten zugänglichen Bestellung. Korrekturen erfolgen über deren Bestelllink.

Die Liste verwendet den nativen WooCommerce-Kundenindex, keine zusätzliche Kundendatenbank. Bei fehlenden Einträgen gegebenenfalls die nativen Analytics-Kundendaten aktualisieren. Deaktivieren des Moduls erhält Kunden, Bestellungen und Adressen.

### Kundenübersicht: Sortieren und Bearbeiten

Ein Klick auf eine Spaltenüberschrift sortiert den gesamten gefundenen Kundenbestand; ein weiterer Klick kehrt die Richtung um. Pfeile und die obere Sortierauswahl zeigen denselben Zustand. Bestellanzahl und letzte Bestellung werden vor der Seitenauswahl ausgewertet. Konten und Gäste sind zusätzlich zur Beschriftung durch matte blaue beziehungsweise sandfarbene Badges erkennbar. Kunden- und Bestellzeilen erhalten dezente Wechsel-, Hover- und Fokus-Hintergründe.

„Link kopieren“ bestätigt den Erfolg sichtbar. Falls der Browser den Zugriff auf die Zwischenablage verhindert, steht ein markierbares Feld zum manuellen Kopieren bereit. E-Mail und Telefon sind beschriftet. Telefonlinks normalisieren eindeutig deutsche Nummern bei deutschem Rechnungsland; die angezeigte Schreibweise bleibt erhalten. Unklare Nummern erhalten keine erratene Landesvorwahl.

Beim Bearbeiten bleiben Speichern und Abbrechen in einer beim Scrollen sichtbaren Aktionsleiste erreichbar. Ungespeicherte Änderungen werden angezeigt; Verwerfen erfordert eine Bestätigung. Kurze zusammengehörige Felder stehen bei ausreichender Breite nebeneinander. Adressfehler erscheinen am betroffenen Feld, das den Tastaturfokus erhält.

### Versandnavigation und Herkunft der Einstellungen

QuickNav → Shiptastic (Versand) bietet die tatsächlich verfügbaren nativen Unterseiten und bei überschaubaren Listen deren Abschnitte als dritte Ebene. Fehlende/inaktive Erweiterungen werden nicht als verfügbare Unterseiten angeboten. Die Shop-Einstellungsübersicht kennzeichnet jede Card oben rechts mit Paket (WooCommerce-Standard) oder Puzzle (Erweiterung); Hinweis auch per Tastatur erreichbar. Die Herkunft betrifft die Card, nicht jeden einzelnen darin enthaltenen Link.

## Shop-Menüs verwalten

Unter Tools for WooCommerce → Module → Shop-Menüs → Konfigurieren die zentrale Belegung öffnen. Die Auswahl gilt für diese Website und alle Benutzer; sie wird nicht im Benutzerprofil gepflegt. Erfasst werden WooCommerce-Menüs, ihre eingehängten Unterpunkte und die von TfWC unterstützten Shop-Erweiterungen. Andere WordPress-Menüs bleiben unverändert.

Bei aktivierter Menüaufteilung jeden Punkt Shop, Verwaltung oder Ausgeblendet zuordnen. Analyse-Unteransichten können weiterhin unter Analysen gebündelt bleiben. Ohne Aufteilung bleiben die ursprünglichen Menübereiche erhalten; Anzeigen/Ausblenden und Reihenfolge innerhalb dieser Bereiche funktionieren weiterhin. Die Shop-/Verwaltungszuordnung wird für einen späteren Moduswechsel behalten.

Einträge ziehen oder die Hoch-/Runter-Schaltflächen verwenden. Die Vorschau zeigt vor dem Speichern die entstehende Struktur. Herkunft und Zweck helfen insbesondere beim Unterscheiden von Bestellverwaltung und Analyseberichten sowie ursprünglichem Kundenbericht und TfWC-Kundenübersicht. Der Zugang zu den TfWC-Einstellungen bleibt geschützt. Ausblenden in diesem Editor ändert weder Seitenberechtigungen noch QuickNav oder direkte Links.

Standardbelegung wiederherstellen setzt nur Zuordnungen, Reihenfolge und ausgeblendete Einträge dieser Menüverwaltung zurück. Neue Einträge werden mit Standardzuordnung angezeigt und bei vorhandener eigener Belegung als neu markiert. Vorgaben vorübergehend nicht verfügbarer Erweiterungen bleiben gespeichert. Die Belegung wird mit den übrigen TfWC-Einstellungen als JSON übertragen und folgt deren Deinstallations-Löschoption.

Bereits aktivierte Menü-Unterdrückungen im Modul Aufgeräumter Shop bleiben erhalten. Solche nicht mehr registrierten Einträge werden erst nach Änderung der dortigen Optionen in der Menüverwaltung verfügbar; ein entsprechender Hinweis erscheint bei aktivierten Unterdrückungen. Diese älteren Optionen können zusätzlich Weiterleitungen beeinflussen, während die neue Menüverwaltung ausschließlich die Navigation verändert.

## System & Diagnose

Für Administratoren bietet die Toolbar System & Diagnose die registrierten WooCommerce-Statusseiten: Systemstatus, Werkzeuge, Protokolle und verfügbare Erweiterungsseiten. Geplante Aktionen enthalten eine weitere Ebene mit nativen Filteransichten einschließlich Überfällig. Die Shop-Einstellungsübersicht bietet dieselben Einstiege als eigene Card.

Unter Toolbar & QuickNav lässt sich nur dieser Toolbar-Einstieg separat abschalten; die Card bleibt für Administratoren erreichbar. Die Links öffnen die nativen Ansichten. Sie führen keine Werkzeuge oder geplanten Aktionen unmittelbar aus. Die bestehenden Zugriffsrechte der Zielseiten bleiben unverändert.

### Menüeinträge verschieben und umbenennen

Bei aktivierter Menüaufteilung bilden Shop und Verwaltung getrennte Bereiche. Am Ziehgriff einen Eintrag aufnehmen und über die Bereichsgrenze ziehen: Die Zuordnung wird damit geändert. Eine Einfügelinie zeigt die neue Position. Alternativ die Zuordnungsauswahl und Hoch-/Runter-Schaltflächen verwenden. Ausgeblendete Menüpunkte liegen in einem einklappbaren Bereich. Ohne Aufteilung werden die ursprünglichen Menübereiche angezeigt; Einträge lassen sich innerhalb ihres Bereichs sortieren.

Unter Umbenennen einen eigenen Namen (bis 80 Zeichen) eingeben. Er gilt ausschließlich für das linke Admin-Menü, nicht für Seitentitel oder die Toolbar. Der Originalname bleibt im Umbenennungsbereich sichtbar. Originalname verwenden leert das Feld. Alle Änderungen werden erst mit Shop-Menüs speichern wirksam. Standardbelegung wiederherstellen entfernt auch eigene Namen.

Unter Analysen gebündelte Berichte folgen dem Analysen-Haupteintrag in Shop oder Verwaltung. Die Bündelung ändert nicht dessen Bereich.

### Bestelldaten und Adresshinweise in der Mailvorschau

Ohne die gespeicherte Freigabe echter Bestelldaten verwendet die Vorschau vollständige fiktive Musternamen und Musteranschriften. Nach Freigabe zeigt sie bei ausreichender Berechtigung die vorhandenen Namen, Anschriften und Positions-/Variantenangaben der gewählten Bestellung. Fehlende erforderliche Adressfelder werden mit Feldnamen außerhalb der E-Mail angezeigt. Diese Editorhinweise erscheinen nicht in Kundenmails. Fehlende Bestelldaten werden weder ergänzt noch verändert. Die Vorschau-Links bleiben inaktiv; die Vorschau versendet keine E-Mail.

Die Menüverwaltung führt über den Zurück-Pfeil neben „Shop-Menüs“ zur Modulübersicht. Zusätzliche Erklärungen stehen unter „Hinweise zur Menüverwaltung“. Eine separate Hinweisbox verlinkt bei bereits unterdrückten Bereichen zu den Aufräum-Optionen.


### Kunden- und Kaufauswertungen exportieren

**Kunden exportieren** in der Kundenübersicht übernimmt die aktuellen Filter ins Exportformular. **Diesen Kunden exportieren** im Kundendetail beschränkt den Export auf diese Identität. Die Ausgabe enthält Kunden mit passenden Bestellungen, keine Konten ohne passende Käufe. Spalten und Hilfen passen sich der Vorlage an; beim Vorlagenwechsel bleibt deren jeweilige Spaltenauswahl erhalten.

Produkt-/Kundenauswertungen bieten CSV für alle gefilterten Ergebnisgruppen, unabhängig von der sichtbaren Seite. **Drucken / als PDF sichern** öffnet eine private Druckansicht; der Druckdialog des Browsers ermöglicht das Speichern als PDF. Der Bericht ist keine Rechnung und benötigt keine Rechnungserweiterung. Es werden keine Dateien mit Kundendaten auf dem Server gespeichert.

Shop-Werkzeuge trennt Einrichtung und tägliche Nutzung: gewünschte Werkzeuge aktivieren, speichern und anschließend **Werkzeug öffnen** verwenden. Jedes Werkzeug erklärt seinen Nutzen und bietet einen Rückkehrpfeil zur Einrichtung.


## Bestellprüfung und geführte Einrichtung

Unter **Shop-Werkzeuge** die Funktion **Bestellungen mit Handlungsbedarf** aktivieren. Separate Stundenschwellen für ausstehende Zahlung, Zurückstellung und laufende Bearbeitung einstellen, speichern und die Prüfliste öffnen. Sie liest die 200 ältesten Kandidaten und zeigt bis zu 20 Treffer; das Dashboard-Widget führt zur vollständigen Ansicht. Grundlage ist die Erstellung oder bei laufender Bearbeitung der Zahlungszeitpunkt. Gründe und nächste Prüfschritte sind Hinweise: Es werden keine Bestellungen storniert, Zahlungen erstattet, Bestände geändert oder Nachrichten versendet. „In Bearbeitung“ allein sagt nichts über einen bereits erfolgten Versand aus.

**Warenkorbregeln**, **Kostenlose Angebote** und **Katalog** verwenden denselben Ablauf: konfigurieren, aktuelle Eingaben prüfen, bewusst aktivieren und speichern. Die Beispieldaten-Vorschau speichert und aktiviert nichts. Regelbeispiele verwenden dieselbe Prüfung wie die Kasse; Mengen werden je Produkt/Variante zusammengefasst, Werte gelten nach Rabatten ohne Steuer/Versand/Gebühren. „Genau ein Artikel“ überschreibt die übrigen Grenzen. Native Bestands-, Zahlungs-, Versand- und Drittanbieterregeln gelten weiterhin. Die Vorschau der Warenkorb-Hinweise erklärt die geprüften Bedingungen; ein Beispiel behandelt den Hinweis als aktiviert und bestätigt keine tatsächliche Versandfreiheit.

Kostenlose Betriebsarten unterstützen optionale Texte für Produkte zum Nullpreis, Produktschaltflächen und die Schaltfläche der klassischen Kasse. Leer bleiben bisherige Texte erhalten; der Kassentext benötigt aktivierte passende Kassentexte. Im Katalogbetrieb kann ein kurzer Text ausgeblendete Preise ersetzen. Beschriftungen verändern nur die Darstellung. Blöcke/Builder können eigene Texte verwenden; die tatsächliche Ausgabe im Shop prüfen.

## Google-Produktfeed


![Google-Produktfeed](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/de/google-feed.png)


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


## Adressen, große Kundenlisten und sichere PDF-Entwürfe

In Multisite stammen Adressen und Telefonnummern aus autorisierten Bestellungen dieses Shops. Gemeinsame Kontoadressen können hier auch von Superadministratoren nicht bearbeitet werden. In Einzelinstallationen bleibt die berechtigte Kontoadressbearbeitung möglich; historische Bestellungen bleiben unverändert.

Normale Kundenlisten laden Bestellkennzahlen für die angezeigte Seite gebündelt. Bei Datenbanklimits erscheint ein Fehler statt einer unvollständigen Liste. Große Bestände bei Bedarf durch Suche oder Kaufkriterien eingrenzen. Globale Sortierung nach Bestellzahl oder Datum bleibt vom Datenbestand abhängig.

PDF-Designs prüfen Hauptvorlage, erste Seite und Profil gemeinsam. Fehlgeschlagene Speicherungen werden nach Möglichkeit zurückgerollt. Ein unterbrochener, nicht bestätigter Entwurf wird gegen Verwendung und Veröffentlichung gesperrt: eine neue Kopie der Originalvorlage erstellen. Transaktionaler Vorlagenspeicher ist erforderlich.
