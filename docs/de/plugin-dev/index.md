<h1>Ein Plugin schreiben</h1>

Ein Plugin ist ein Verzeichnis `plugins/<slug>/` mit einer `plugin.json`. Zum Installieren muss kein Kerncode geändert werden: Lege es in `plugins/` ab und aktiviere es mit `php bin/nomen plugins enable <slug>` (das schreibt den Verzeichnisnamen in das `enabled` von `config/plugins.php`).

Diese Seite startet mit dem Skelett-Repository und baut daraus Schritt für Schritt ein funktionsfähiges Plugin. Die folgenden Seiten behandeln das Manifest, Hooks, Seiten, Admin-Seiten, Vorlagen, Frontend-Slots, Migrationen, die API und Mehrsprachigkeit.

## 1. Das Skelett holen

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

Oder kopiere einfach das Verzeichnis. Das Skelett bringt bereits eine Spezialseite, einen Hook und ein Stylesheet mit:

```
example/
├── plugin.json            Manifest
├── src/Plugin.php         boot + Hook-Handler
├── templates/status.php   Inhalt von /special/example
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

Aktivieren:

```bash
php bin/nomen plugins enable example
```

Dieser Schritt führt die eigenen Migrationen des Plugins aus, ruft die `install`- und `enable`-Rückrufe aus dem Manifest auf und schreibt dann `config/plugins.php`. Du kannst auch das `enabled`-Array in dieser Datei direkt ändern — gleicher Effekt, nur die Rückrufe werden übersprungen.

Rufe `/special/example` auf, um die kleine Tabelle zu sehen, die das Skelett mitbringt; die Anmeldeseite erhält oben eine zusätzliche Hinweiszeile.

```bash
php bin/nomen plugins list
```

listet alle Plugins und ihre drei Zustände auf: `aktiviert` / `nicht aktiviert` / `aktiviert, aber Laden fehlgeschlagen`. Über einer fehlgeschlagenen Zeile steht meist eine Begründung, etwa `erfordert Nomen >=1.5.0, aktuell 1.3.10`.

## 2. Was passiert, wenn eine Anfrage eintrifft

1. `public/index.php` ruft `Plugins::boot()` auf.
1. Liest `enabled` aus `config/plugins.php`, sortiert die Reihenfolge nach `requires.plugins` und liest dann jedes `plugins/<slug>/plugin.json`.
1. Validiert `requires` (die Nomen-Version, PHP-Erweiterungen, abhängige Plugins). Was nicht erfüllt ist, überspringt das Plugin; eine Zeile geht in `error_log` und auf der Seite ist nichts zu sehen.
1. Registriert das `autoload`-PSR-4-Präfix, hängt `hooks`, `provides`, `permissions`, `settings`, Seiten, Mount-Punkte, `assets` und `schedule` an und ruft `boot` als letztes auf.
1. Kernrouten werden nach den Plugin-Routen registriert, daher können Plugins Einstiege wie `/login` oder `/oauth/*` nicht überschreiben.

`boot` läuft einmal pro Prozess und eignet sich zum Registrieren von Routen, Admin-Seiten und CLI-Befehlen. **Unterlass** Datenbankabfragen, E-Mail-Versand und Logs in `boot` — es wird bei jeder Anfrage ausgeführt.

## 3. Erste Änderung: den Slug umbenennen

Der Slug im Skelett ist `example`; das Umbenennen auf deinen eigenen (etwa `bookmarks`) betrifft vier Stellen:

| Stelle | Was zu ändern ist |
| --- | --- |
| Der Verzeichnisname | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, das `autoload`-Präfix und die Klassennamen in `boot` und den Hooks |
| `src/Plugin.php` | Die Zeile `namespace Nomen\Plugin\Bookmarks;` |
| Die `Assets`-Registrierung | `Plugins::style('bookmarks', 'bookmarks.css')`, dazu der Name der Ressourcendatei |

Das übliche Namespace-Präfix ist `Nomen\Plugin\<Slug mit Großbuchstaben am Anfang>`, das Verzeichnis `src/`. Klassennamen und Dateinamen müssen übereinstimmen, sonst findet sie PSR-4 nicht.

## 4. Diese Seite ändern

`renderStatus()` aus `src/Plugin.php` gibt eine HTML-Zeichenkette zurück, und der Kern legt sie in das Spezialseiten-Gerüst:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<Vorlage>', $daten)` rendert `templates/status.php` und liefert das Ergebnis als Zeichenkette zurück. Die Daten werden als assoziatives Array übergeben und in der Vorlage direkt als Variablen verwendet (sie wurden durch `extract()` geholt).

Jede Ausgabe in Vorlagen muss maskiert werden — das ist eine harte Anforderung:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Text ändern heißt, das Wörterbuch ändern

Die Schlüssel von `t()` sind **englische Originalsätze**, keine kurzen Bezeichner. `t('Bookmarks')` gibt auf einer englischen Seite unverändert aus; auf einer chinesischen Seite sucht es die Übersetzung für `"Bookmarks"` in `i18n/zh-hans.json` und fällt auf den englischen Satz zurück, wenn es keine gibt.

Einen neuen Text hinzuzufügen bedeutet also zwei Dinge: Schreibe `t('English sentence.')` in den Code und füge den Satz danach zu `i18n/en.json` (Schlüssel = Wert) und `i18n/zh-hans.json` (Schlüssel = chinesische Übersetzung) hinzu. Fehlende Sprachen fallen einfach auf Englisch zurück, ohne Fehler.

## 6. Debuggen

- **Weiße Seite / 500**: prüfe das PHP-Fehlerprotokoll (`/www/wwwlogs/<Domäne>.error.log`; lokal sieh dir die Ausgabe von `php -S` an). Ein fehlgeschlagenes Laden ist nicht unbedingt ein fataler Fehler; `plugins list` markiert es.
- **Änderungen wirken nicht**: bei aktiviertem opcache und deaktivierter Zeitstempelprüfung PHP-FPM neu laden; reine PHP-Dateien greifen nach dem Speichern und Aktualisieren meist sofort.
- **Route liefert 404**: `Plugins::route()` funktioniert nur innerhalb von `boot`; selbst wenn ein Mount-Punkt in `plugin.json` deklariert ist, musst du die Routen selbst registrieren.
- **Hooks laufen nicht**: bestätige zuerst mit `php bin/nomen plugins list`, dass das Plugin `aktiviert` ist, und prüfe dann, ob Klassen- und Methodennamen im `hooks` des Manifests richtig geschrieben sind.

## 7. Was du nicht tun solltest

- **Keine ALTER-Anweisungen auf Kern-Tabellen.** Die Struktur der Kern-Tabellen ist keine Plugin-API und ändert sich bei Upgrades. Zum Speichern von Daten verwende eigene Tabellen (siehe [Migrationen und Befehle](migrations.nomen)).
- **Stecke `vendor/` nicht in das Plugin-Verzeichnis.** Installiere Abhängigkeiten im Projektstamm; das Plugin nutzt einfach den Autoloader.
- **Schreibe keine Geheimnisse, Tokens oder Passwörter in `ActivityLog` oder in Benachrichtigungstexte.** Der Admin-Bereich und CSV-Exporte führen sie beide mit hinaus.
- **Plugins laufen als PHP mit vollen Rechten**, gleichbedeutend mit Site-Code. Installiere nur Plugins, denen du vertraust.

## Was kommt als Nächstes

| Was du sehen willst | Gehe zu |
| --- | --- |
| Jedes Feld von `plugin.json` | [Manifest-Felder](manifest.nomen) |
| Beschreibungen schreiben, Syntax registrieren | [NomenCode](../nomencode.nomen) |
| Einhängen und Verhalten ändern | [Hooks](hooks.nomen) |
| Seiten, Routen und öffentliche Einstiege hinzufügen | [Seiten und Routen](pages-and-routes.nomen) |
| Admin-Seiten hinzufügen | [Admin-Seiten](admin-pages.nomen) |
| UI an Frontend-Seiten anbringen | [Frontend-Slots](ui-slots.nomen) |
| Vorlagen und statische Ressourcen | [Vorlagen und Ressourcen](templates-and-assets.nomen) |
| Tabellen erstellen, Migrationen ausführen, Befehle registrieren | [Migrationen und Befehle](migrations.nomen) |
| Aktivieren, deaktivieren, deinstallieren, upgraden | [Lebenszyklus](lifecycle.nomen) |
| Module zu `/nomen-api` hinzufügen | [Site-API](api.nomen) |
| Mehrsprachigkeit | [Mehrsprachigkeit](i18n.nomen) |
| Mobiler Statusabruf | [Mobiler Status und Bestätigung auf dem Smartphone](mobile-status.nomen) |
| Veröffentlichen | [Veröffentlichung](release.nomen) |
