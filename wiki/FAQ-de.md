# Fragen nach Themen

[English](FAQ)

## Einstieg und Shop-Alltag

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

## Gestaltung, Daten und Erweiterungen

### Ändert ein Entwurf veröffentlichte E-Mails?

Nein. Zuerst speichern und vorschauen, dann ausgewählte Vorlagen bewusst veröffentlichen. Testmails nutzen WordPress-Mail und aktivieren keine WooCommerce-Benachrichtigungen.

### Erzeugt ein Export Rechnungen?

Nein. CSV- und Druck-/PDF-Kaufberichte sind Arbeitsberichte. Native Rechnungserweiterungen behalten Nummerierung und Finalisierung.

### Ist der Feed sofort nach der Einrichtung öffentlich?

Nein. Zuerst speichern und aufbauen, vollständiges privates XML prüfen und öffentlichen Zugriff ausdrücklich aktivieren. Ein Einstellungsimport deaktiviert die Veröffentlichung wieder.

### Sind kostenlose Downloads und Versandprodukte mischbar?

Kostenlose Betriebsarten sind getrennt. Der normale Bestellbetrieb erhält das reguläre WooCommerce-Produktverhalten.

### Kann ich QuickNav-Links ergänzen?

Die Filter tfwc_quicknav_products_links und tfwc_quicknav_taxonomies_links nehmen eindeutig benannte Einträge mit Klartextlabel, absoluter URL derselben Website und benötigter Berechtigung an. Das Ziel muss eigene Berechtigungen prüfen.
