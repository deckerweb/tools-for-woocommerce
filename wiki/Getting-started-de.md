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
