# MGD Infobanner für WooCommerce und WordPress

Ein Plugin von Michael Gahn DESIGN. Du brauchst WordPress ab Version 6.5 und PHP ab Version 8.1.
WooCommerce ist möglich, aber keine Pflicht.

## Was ist das?

Eine **farbige Hinweis-Zeile** für deinen Shop: ein fetter Anfang, ein Text und auf Wunsch ein Knopf.

Beispiel: **Neues System:** Da können noch Fehler passieren. Ist dir etwas aufgefallen, sag uns kurz Bescheid. `[Support]`

![So sieht das Banner aus](docs/vorschau.png)

Du kannst einstellen:

- Text und fetten Anfang
- Knopf: Beschriftung und Link (ohne Beschriftung gibt es keinen Knopf)
- Hintergrundfarbe (auch als Verlauf), Schriftfarbe und Knopf-Farben, oder eine fertige Farbvorlage
- Anordnung: mittig, links, Text links und Knopf rechts, oder untereinander
- ob Besucher das Banner schließen dürfen

## Infotext bei Produkten und im Warenkorb

Aktiviere ein Banner und wähle unter **Position** den Platz vor oder nach dem Kaufbereich auf einer Artikelseite oder oberhalb oder unterhalb des Warenkorbinhalts. Du kannst Text, Gestaltung und Zeitfenster wie bei den übrigen Bannern einstellen. Für beide Seiten legst du zwei Banner an. Die Erweiterung verwendet klassische WooCommerce-Hooks und Einbaupunkte der WooCommerce-Produkt- und Warenkorbblöcke.

## Neu in 1.3.4

- Neue Seite **MGD Tools → Konfiguration**: Einstellungen als Datei sichern, wieder einspielen (mit Vorschau, jede Änderung einzeln annehmen) und per Snapshot zurückgehen. Lizenzschlüssel und Zugangsdaten sind nie in der Datei.
- Gesichert werden in dieser ersten Stufe nur die Einstellungen "eigene Stelle" für Header und Footer, die Banner selbst noch nicht.

## Installieren

1. Lade die Datei `mgd-infobanner-1.3.4.zip` herunter: https://github.com/MichaelGahnDESIGN/MGD-Infobanner-WooCommerce/releases
2. Öffne im WordPress-Admin **Plugins → Neues Plugin hinzufügen → Plugin hochladen**.
3. Wähle die ZIP-Datei aus, klicke auf **Jetzt installieren** und dann auf **Aktivieren**.

## Weg 1: Banner auf allen Seiten

1. Öffne **MGD Tools → MGD Infobanner**.
2. Klicke beim Banner auf **Bearbeiten** (beim ersten Mal auf **Banner hinzufügen**). Das Beispiel ist schon ausgefüllt: Ändere Text und Link.
3. Setze den Haken bei **Banner anzeigen**, wähle den Platz und klicke auf **Speichern**.

Du kannst bis zu 25 Banner anlegen.

## Die Banner-Übersicht

- Jede Zeile zeigt eine kleine Vorschau, den Status, den Platz, die Seiten und den Zeitraum.
- **Bearbeiten** öffnet das Banner. Mit **Zurück zur Übersicht** kommst du wieder zurück.
- **Duplizieren** legt eine Kopie an. Die Kopie ist zuerst ausgeschaltet.
- **Löschen** fragt vorher nach.
- Oben kannst du **suchen** und nach Status oder Platz **filtern**.
- Mehrere auf einmal: Haken bei **Auswählen** setzen, dann unten **Einschalten**, **Ausschalten** oder **Ausgewählte löschen**.
- Die **Live-Vorschau** beim Bearbeiten zeigt jede Änderung sofort. Im Shop gilt sie erst nach **Speichern**.

## Auf welchen Seiten erscheint das Banner?

1. Links bei **Hier zeigen** hakst du an, was du willst. Mehrere Haken sind erlaubt: Startseite, Artikel-Seiten, Kategorie-Seiten, Inhaltsseiten, Kundenkonto, Warenkorb und Kasse.
2. Nur auf bestimmten Seiten? Hake **Alle Seiten** ab und schreibe die Adressen untereinander, zum Beispiel `/kontakt`.
3. Alles unter einem Ordner: Stern ans Ende, zum Beispiel `/sale/*`.
4. Bei **Hier nie zeigen** schließt du Seiten aus. Ausschließen gewinnt immer.

## Weg 2: Banner an einer bestimmten Stelle (Shortcode)

Ein Shortcode ist ein kurzer Befehl in eckigen Klammern, den du in eine Seite schreibst.

Ein gespeichertes (aktives) Banner:

```
[mgd_infobanner id="1"]
```

Ein eigenes Banner direkt im Befehl:

```
[mgd_infobanner titel="Neu:" text="Wir liefern jetzt auch samstags." button="Mehr" link="/lieferung" vorlage="blau"]
```

| Angabe | Bedeutung |
|---|---|
| `titel` | fetter Anfang |
| `text` | Text |
| `button`, `link` | Knopf-Beschriftung und Ziel |
| `neuertab`, `schliessbar` | `ja` oder `nein` |
| `layout` | `mittig`, `links`, `geteilt`, `untereinander` |
| `vorlage` | `orange`, `anthrazit`, `blau`, `gruen`, `rot`, `hell` |
| `verlauf` | `kein`, `mitte`, `quer`, `schraeg`, `hoch` |
| `farbe`, `farbe2`, `schrift`, `knopf`, `knopfschrift` | eigene Farben, zum Beispiel `#ff7a00` |

## Zeitraum: dauerhaft oder von bis

Du kannst mehrere Banner anlegen. Jedes hat seinen eigenen Zeitraum.

- **Beide Felder leer:** Das Banner bleibt dauerhaft.
- **Nur „ab“:** Es erscheint ab diesem Zeitpunkt.
- **Nur „bis“:** Es verschwindet nach diesem Zeitpunkt.
- Auf der Banner-Seite gibt es je Banner die Felder **Zeigen ab** und **Zeigen bis**.
- Im Shortcode geht das so: `[mgd_infobanner text="Winteraktion" von="05.12.2026 10:00" bis="31.12.2026"]`
- Nur ein Datum ohne Uhrzeit: **von** beginnt um 0:00 Uhr, **bis** endet um 23:59 Uhr.
- Ist ein Datum falsch geschrieben, zeigt der Shortcode nichts.
- Die Uhrzeit ist die aus den WordPress-Einstellungen (Zeitzone).

Nutzt dein Shop einen Zwischenspeicher, der Seiten länger als einen Tag aufhebt, leere ihn, wenn ein neues Banner pünktlich erscheinen soll.

## Welche Links sind erlaubt?

| Das schreibst du | Beispiel |
|---|---|
| ganze Adresse | `https://www.dein-shop.de/kontakt` |
| Seite im eigenen Shop | `/kontakt` |
| E-Mail | `mailto:info@dein-shop.de` |
| Telefon | `tel:+49123456789` |

Alles andere wird aus Sicherheitsgründen nicht übernommen. Dann erscheint kein Knopf.

<!-- MGD-USAGE-SUPPORT:START -->
> [!CAUTION]
> **Nutzung auf eigene Gefahr**
>
> Die Nutzung dieses Projekts erfolgt auf eigene Verantwortung. Prüfe Funktionen, Anleitungen und Ergebnisse für deinen konkreten Einsatzzweck und sichere betroffene Daten vor Änderungen. Tests und Beispiele können nicht alle Systemumgebungen und Anwendungsfälle abdecken.

> [!TIP]
> **Support durch Michael Gahn DESIGN**
>
> Unterstützung bei Einrichtung, individuellen Anpassungen und Fehleranalyse erhältst du bei [Michael Gahn DESIGN](https://michael-gahn.de/kontakt/) oder per E-Mail an [Anfrage@Michael-Gahn.de](mailto:Anfrage@Michael-Gahn.de). Der Support kann kostenpflichtig sein; Umfang und Kosten werden vorab abgestimmt.
<!-- MGD-USAGE-SUPPORT:END -->

## Lizenz: kostenlos

MGD Infobanner kostet nichts. Du findest in WordPress unter **MGD Tools → Lizenz** eine **Free-Lizenz**:

1. Dort stehen deine Domain und deine Installations-ID.
2. Den **Free-Schlüssel** siehst du erst nach einem Klick auf **Anzeigen** oder **Kopieren**.
3. Steht da „Noch kein Schlüssel“? Dann schalte **Installation melden** ein. Der Schlüssel kommt bei der ersten Meldung.

Du brauchst den Schlüssel nur, wenn wir dir bei einer Frage helfen sollen. Gib ihn nicht öffentlich weiter.

## Aktualisieren

Neue Versionen zeigt WordPress unter **Plugins** an. Klicke auf **Jetzt aktualisieren**.
Vor der Installation wird die Datei geprüft (Größe und Prüfsumme).

## Datenschutz

Das Plugin meldet sich einmal bei theme.michael-gahn.de an und danach höchstens einmal am Tag.
Gesendet werden nur: Plugin-Name, Version, Shopsystem, die Domain deines Shops und eine zufällige Installations-ID.
Du kannst das jederzeit abschalten (Schalter „Installation melden“ unter MGD Tools → Übersicht und Updates). Das Plugin funktioniert dann genauso weiter.

Schließt ein Besucher ein Banner, merkt sich das nur sein eigener Browser. Es wird kein Cookie gesetzt und nichts gesendet.

Löschst du das Plugin, werden seine Banner und der Eintrag auf theme.michael-gahn.de gelöscht.

## Änderungen

Alle Änderungen stehen in [CHANGELOG.md](CHANGELOG.md). Mehr zur Update-Seite: [docs/HANDBUCH.md](docs/HANDBUCH.md).
