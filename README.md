# MichaChildV5

Ein Zusatz-Design („Child-Theme“) für **Divi 5** in WordPress.
Farben: Schwarz, Weiß und Rot.

> **Version 0.1.0, erste Ausgabe.** Geprüft mit Divi 5.16.0. Noch früh: erst auf einer Testseite ausprobieren und vorher eine Sicherung machen.

**Download:** [neueste Version](https://github.com/MichaelGahnDESIGN/MichaThemeV5_Divi/releases/latest)

## Was ist ein Child-Theme?

WordPress braucht ein „Theme“, das ist das Aussehen deiner Seite.
Ein Child-Theme („Kind-Theme“) setzt auf einem anderen Theme auf, hier auf Divi.
Deine Anpassungen bleiben so erhalten, wenn Divi ein Update bekommt.

**Wichtig:** Divi ist **nicht** dabei. Du musst Divi selbst kaufen.

## Das brauchst du

1. Eine WordPress-Seite (Version 6.4 oder neuer)
2. PHP 8.0 oder neuer (das stellt dein Webhoster ein)
3. **Divi 5** oder neuer von [Elegant Themes](https://www.elegantthemes.com/)

## Installation Schritt für Schritt

### Teil 1: Divi 5 kaufen und installieren (zuerst!)

1. Gehe auf [elegantthemes.com](https://www.elegantthemes.com/) und kaufe eine Lizenz.
2. Lade dort in deinem Konto die Datei `Divi.zip` herunter.
3. Öffne in WordPress: **Design → Themes → Theme hinzufügen → Theme hochladen**.
4. Wähle `Divi.zip`, klicke **Jetzt installieren**, dann **Aktivieren**.
5. Prüfe unter **Design → Themes**, dass bei Divi eine Version ab 5.0 steht.

### Teil 2: Das Child-Theme

1. Lade die Datei `michachildv5.zip` unter [Releases](https://github.com/MichaelGahnDESIGN/MichaThemeV5_Divi/releases/latest) herunter.
2. Öffne wieder **Design → Themes → Theme hinzufügen → Theme hochladen**.
3. Wähle die Datei, klicke **Jetzt installieren**, dann **Aktivieren**.

Fertig.

## Einrichten

1. Öffne in WordPress: **Design → MichaChildV5**.
2. **Was baust du?** Wähle Website, Landingpage oder Shop. „Shop“ geht nur, wenn das Plugin WooCommerce aktiv ist. Die Wahl ändert nur, welche Vorlagen dir empfohlen werden.
3. **Hell und dunkel:** Am Anfang steht „Aus“, dann bleibt alles wie in Divi.
4. Klicke **Speichern**.

> **Gut zu wissen:** Der Umschalter ändert nur, was die Theme-Farben benutzt, zum Beispiel die Vorlagen unten. Selbst gesetzte Divi-Farben bleiben, wie sie sind.

### Vorlagen benutzen

1. Unter **Design → MichaChildV5** auf **„Vorlagen in die Divi-Bibliothek legen“** klicken.
2. Eine Seite mit dem Divi Builder öffnen.
3. **Abschnitt hinzufügen → Aus Bibliothek hinzufügen** und zum Beispiel „MC5 – Einstieg“ wählen.
4. Texte anpassen und speichern.

Es gibt:

- **Header** (alle mit Hell/Dunkel-Knopf): schlicht, Mitte, mit Knopf
- **Blöcke:** Einstieg, drei Karten, Zeilenliste, Fragen und Antworten, Zitat, Team
- **Footer:** Spalten, Schlussknopf, minimal

Die Einrichtungsseite zeigt dir, welche davon zu deiner Seitenart passen. Die Menünamen können je nach Divi-Version und Sprache etwas anders heißen.

### Knopf zum Umschalten für Besucher

1. Setze im Divi Builder irgendwo einen **Button**.
2. Öffne beim Button **Erweitert → CSS ID & Klassen**.
3. Trage bei „CSS Klasse“ das Wort `mc5-modus` ein.
4. Stelle unter **Design → MichaChildV5** bei „Hell und dunkel“ etwas anderes als „Aus“ ein.

Die Wahl des Besuchers bleibt nur in seinem Browser gespeichert. Sie wird nirgends hingeschickt.

Damit ein Element mitschaltet, trägst du in Divi als Farbe zum Beispiel `var(--mc5-bg)` (Hintergrund) oder `var(--mc5-text)` (Schrift) ein.

## Fehlermeldungen

| Du siehst | Das bedeutet | Das hilft |
|---|---|---|
| „Das übergeordnete Theme fehlt“ | Divi ist nicht installiert. | Erst Teil 1 machen. |
| „braucht Divi 5 oder neuer“ | Dein Divi ist zu alt. Das vorherige Theme ist wieder aktiv. | Divi aktualisieren, dann noch einmal aktivieren. |

Vor einem großen Divi-Update (von 4 auf 5) bitte eine Sicherung deiner Seite machen.

## Für Entwickler

```bash
php tests/run.php
```

```bash
node tests/farbmodus.js
```

```bash
bash tests/wp-integration.sh
```

Der zweite Test braucht Docker. Er nutzt eine leere Attrappe statt Divi.
Eine `theme.json` hat das Child-Theme absichtlich noch nicht: Divi bringt eine eigene mit, und ohne eigene Werte würde eine zweite nichts verbessern.

## Lizenz und Hinweise

- Lizenz: GPL-2.0-or-later (Version 2 oder jede neuere), Text in [LICENSE](LICENSE).
- Dieses Projekt ist nicht von Elegant Themes und wird nicht von dort unterstützt. „Divi“ ist eine Marke von Elegant Themes.
- Sicherheitslücke gefunden? Siehe [SECURITY.md](SECURITY.md).

Von [Michael Gahn DESIGN](https://michael-gahn.de)


## Lizenzvertrag und Dienste (Entwurf)

Lizenz: GPL-2.0-or-later, siehe `LICENSE`. Hinweise zu Marke, Namensnennung und dem offiziellen Update-Service: `MGD-HINWEISE.md`. Updates und Support gibt es optional über ein Konto auf https://theme.michael-gahn.de (Bedingungen: /nutzungsbedingungen, ab Veröffentlichung). Ohne Konto läuft das Produkt weiter.

_Entwurf, anwaltlich zu prüfen._
