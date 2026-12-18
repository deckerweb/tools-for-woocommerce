# Erste Schritte

[English](Getting-started)

![Shop-Einstellungen im Überblick](../blob/main/docs/screenshots/matrix.png?raw=true)

1. PHP ab 8.3, WordPress ab 7.0 und WooCommerce ab 11.1.2 verwenden.
2. Ein bisheriges Bereinigungs-Snippet oder die frühere Purify-WooCommerce-Testfassung deaktivieren.
3. Das ZIP unter Plugins → Installieren → Plugin hochladen installieren und aktivieren.
4. WooCommerce → Tools for WooCommerce öffnen. Ohne aktives WooCommerce liegt die Seite unter Einstellungen; die Shop-Funktionen pausieren, Einstellungen bleiben vorbereitbar.
5. Einen passenden Ausgangspunkt anwenden und die einzelnen Schalter anschließend speichern.

Beim manuellen Wechsel auf den neuen Pluginordner werden vorhandene alte Website-Einstellungen gelesen, solange noch keine neue Konfiguration gespeichert wurde. Es werden keine Produkte oder Bestellungen migriert. Alte und neue Implementierung nicht gleichzeitig betreiben.

## Warenkorb-Hinweise

Das optionale Modul **Warenkorb-Hinweise** in der Modulübersicht konfigurieren. Administratoren und Shopmanager erstellen zunächst pausierte Hinweise aus sechs Vorlagen, suchen, duplizieren oder löschen sie und prüfen Musterwarenkörbe. Bedingungen und Aktivierung werden gemeinsam gespeichert. Als Auslöser stehen Warenkorbwert, Produkte, Kategorien, eine tägliche Frist oder der aktuelle Herkunfts-Hostname zur Verfügung; außerdem ein allgemeiner Hinweis. Produkte und Kategorien werden nach Namen gewählt, Unterkategorien sind eingeschlossen.

Warenkorb, Kasse oder Shortcode als Platzierung wählen, bei Bedarf Beginn/Ende in Shop-Zeit, Priorität (kleinere Zahl zuerst) und eine exklusive Gruppe festlegen. Pro Platzierung erscheinen höchstens drei Hinweise; innerhalb einer Gruppe nur der erste passende. Die Vorschau simuliert die ausgewählten Produkte/Kategorien, Betrag und Menge ohne echten Warenkorb. Platzhalter ergänzen Rest-/Zielbetrag, Produkt-/Kategorienamen, Mengen und verbleibende Zeit. Eine optionale Schaltfläche öffnet einen normalen Link.

Klassischer Warenkorb und klassische Kasse sowie die jeweiligen WooCommerce-Blöcke werden unterstützt. Die Ausgabe wird nach Warenkorbänderungen aus der aktuellen WooCommerce-Sitzung neu berechnet. Für eigene Platzierungen dienen `[tfwc_cart_notices]` oder `[tfwc_cart_notices id="hinweis-id"]`; bei diesen Hinweisen muss die Platzierung Shortcode ausgewählt sein. Eigene Platzierungen laden dynamisch, damit keine warenkorbspezifische HTML-Ausgabe im Seitencache landet.

Beträge sind der Warenwert nach Rabatten, mit Steuer entsprechend der Warenkorbanzeige, ohne Versand und Gebühren. Schwellen bewusst festlegen: Hinweise vergeben keine Rabatte, konfigurieren keinen Versand und garantieren keinen Versandtermin. Die Herkunftsprüfung gilt nur beim direkten Einstieg, hängt von der Referrer-Richtlinie des Browsers ab und setzt keine Tracking-Cookies. Leere Warenkörbe zeigen keine Hinweise. Regeln bleiben beim Abschalten des Moduls oder von WooCommerce erhalten und sind im JSON-Einstellungstransfer enthalten. Nach einem Transfer Produkt-/Kategorie-IDs und Links im Zielshop prüfen.

[Newsletter](https://deckerwebplugins.com/newsletter/?source=tools-for-woocommerce&platform=github&lang=de)

## Produktkäufer, CSV-Exporte und Shop-Zusammenfassung

**Shop-Werkzeuge** in der TfWC-Modulübersicht öffnen. Produkt-Käuferansicht, CSV-Exporte und Shop-Zusammenfassung haben unabhängige Schalter und sind zunächst aus. Die Konfiguration bleibt ohne unterstützte WooCommerce-Version verfügbar; Shop-Funktionen pausieren dann.

**Produktkäufer:** Zeilenaktion in der Produktliste oder Seitenbox im Produkteditor verwenden. Die REST-Ansicht zeigt eine passende Bestellung pro Zeile, einschließlich Varianten. Standard sind „In Bearbeitung“ und „Abgeschlossen“, ein bestimmter Status ist auswählbar. Links führen zur Bestellung oder zum unabhängig indexierten Kunden in der vorhandenen Kundenübersicht. Eine gleiche E-Mail macht Gastbestellungen nicht zu Kontobestellungen. Die Ansicht benötigt den nativen Analytics-Index; fehlende Einträge erfordern gegebenenfalls dessen Aktualisierung. Ohne eigenen Kundeneintrag bleibt der Bestelllink erreichbar.

**CSV-Exporte:** Vorlage Bestellungen/Kunden, Zeitraum (einschließlich, Shop-Zeit), Status, Trennzeichen und Spalten wählen. Die CSV-Aktion der Kundenübersicht übernimmt Suche nach Name/E-Mail/Ort, Kontotyp und Sortierung in das Exportformular. Kundenexporte enthalten Kunden mit passenden Bestellungen, getrennt nach Konto beziehungsweise Gast-E-Mail und Währung. Kontaktdaten von Konten kommen soweit verfügbar aus dem aktuellen Kundenindex, Gastdaten aus den passenden Bestellungen. Spalten umfassen Name/E-Mail/Ort, Bestellanzahl, Summe sowie erste/letzte Bestellung im Zeitraum. Bestellexporte enthalten Produkte und eine Zeile pro Bestellung. Standard sind „In Bearbeitung“ und „Abgeschlossen“. Summen enthalten Steuer und Versand abzüglich Erstattungen. Dateien nutzen UTF-8 mit BOM und schützen vor Formelausführung in Textzellen. Höchstens 5.000 Quellbestellungen und 20 Sekunden pro Export; größere Auswahlen durch Zeitraum/Filter verkleinern. Fehler liefern keine unvollständige CSV-Datei. Bestellungen bleiben unverändert, Rechnungen werden nicht erzeugt.

**Shop-Zusammenfassung:** Dashboard-Widget und Shop-Werkzeuge zeigen die heutigen passenden Bestellungen, Summen getrennt nach Währung und eine aktuelle Liste geringer Bestände (erste 50 Produkte/Varianten). Grundlage sind Erstelldatum sowie „In Bearbeitung“/„Abgeschlossen“. Summen enthalten Steuer und Versand abzüglich Erstattungen: eine operative Übersicht, kein Buchhaltungsbericht. Die optionale E-Mail ist zunächst aus und benötigt Empfänger plus bewusste Aktivierung. Sie fasst den vorherigen vollständigen Tag oder die Woche Montag–Sonntag gegen 08:00 Uhr Shop-Zeit zusammen; WP-Cron kann die Zustellung verzögern. Enthalten sind Kennzahlen und Produktbestände, keine Kundenidentitäten. Vorschau/Speichern versenden keine E-Mail. Ein Einstellungsimport schaltet geplante E-Mails aus, bis sie ausdrücklich erneut aktiviert werden.

**Hinweis-Fortschritt:** Betragshinweise können einen zugänglichen Balken und einen eigenen Text bei Zielerreichung zeigen. Ein leerer Zieltext erhält das bisherige Verhalten (am Ziel ausblenden). Das native Versandfrei-Ziel ignoriert den manuell eingegebenen Betrag und nutzt eine einzelne passende native Versandart samt bekannter Lieferadresse. Native Gutschein-/Rabattbedingungen werden berücksichtigt. Bei unbekannter Adresse, uneindeutigen Versandarten/Paketen oder nicht unterstützten Erweiterungsfiltern erscheint eine neutrale Erklärung ohne Zusage. Eine Bestätigung besagt, dass eine kostenlose Versandrate verfügbar ist; sie wählt diese nicht aus und verändert keine Versandkosten. Ein nativer Versandanspruch lässt sich nicht allein mit dem Musterwarenkorb prüfen.
