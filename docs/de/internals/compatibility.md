<h1>Kompatibilität und Upgrade</h1>

## Wo die Versionsnummer steht

An nur einer Stelle: der Schlüssel `version` in `config/app.php`. `build-dist.php` nimmt daraus den Paketnamen, `/special/version` zeigt sie an und `/api/version` meldet sie.

`/api/version` **meldet nur die Version, die auf dieser Site tatsächlich läuft** (auch das `+qb`-Suffix von quickbuild wird unverändert zurückgegeben); es gibt keine Unterteilung mehr in zwei Stufen „neueste offizielle Version / Site-Version“.

Ob es eine neue Version gibt, zeigt die Release-Quelle: Die offizielle Site stellt `/official-api/releases/latest` über das `official`-Plugin bereit (das `data/releases.json` liest); normale Sites haben dieses Endpoint standardmäßig nicht; nur in `config/autoupdate.php` kann `feed` auf die offizielle Adresse zeigen. Die Release-Quelle enthält Download-Adresse, SHA-256, Priorität und die minimale unterstützte Version.

## Upgrade-Ablauf

Am sichersten ist es, das Programm selbst installieren zu lassen — es kennt die privaten Dateien der Site, sichert selbst und führt selbst die Migrationen aus:

```bash
# 1. Sichern (Datenbank + Dateien); Backups nicht im Webroot ablegen
mysqldump --single-transaction -u<Benutzer> -p <Datenbank> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <Site-Verzeichnis>

# 2. Paket installieren: erst Probelauf, dann ausführen
php bin/nomen deploy /tmp/nomen-<Version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<Version>.zip

# 3. Version prüfen
curl -s https://<Domain>/api/version
```

`deploy` und das automatische Update nutzen dasselbe `UpdatePackage`: dieselben Regeln, dieselbe Vorschau, dasselbe Datei-Backup. Die „übersprungen“-Liste, die `--dry-run` ausgibt, sind genau die eigenen Dateien der Site — kein Byte wird angetastet.

`upgrade` erledigt vier Dinge: Core-Migrationen ausführen, UNID auffüllen (in Stapeln von 500 Zeilen), den Versionsdatensatz aktualisieren und den temporären Cache leeren. **Es ändert** nichts in `config/` und rührt keine Plugins an.

Plugins werden separat ausgeführt:

```bash
php bin/nomen plugins migrate
```

### Beim manuellen Ersetzen von Dateien

Die Ausschlussliste nicht abtippen, sondern per Befehl erzeugen:

```bash
php bin/nomen deploy:exclude
```

Die Ausgabe ist ein bereitstehender rsync-Argumentstring; die Regeln stammen aus derselben Quelle wie die Paket-Installationslogik.

## Dateien in drei Kategorien

Beim Installieren eines Pakets wird jede Datei nach drei Kategorien behandelt; die Regeln stehen nur an einer Stelle, in `src/PackageRules.php`:

| Kategorie | Beispiele | Beim Installieren des Pakets |
| --- | --- | --- |
| Site-privat | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, Upload-Verzeichnis, `public/.user.ini` | nicht überschreiben, nicht löschen |
| Erhalten, wenn vorhanden | `vendor/`, `composer.json`, `composer.lock`, andere Dateien unter `config/` außer `app.php`, `public/assets/brand/` | Fehlendes ergänzen, Bestehendes unangetastet lassen |
| Programmdateien | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`… | überschreiben; was die neue Version nicht mehr braucht, wird anhand der Liste gelöscht |

`config/app.php` ist die einzige Ausnahme: Es folgt der neuen Version; darüber werden Versionsnummer und neue Konfigurationsschlüssel ausgeliefert.

Hat die Site Dateien, die das Programm nicht kennt (eigene Startseiten-Templates, manuell installierte Abhängigkeiten), schreibt man sie in `protect` in `config/autoupdate.php` — auch sie werden beim Installieren des Pakets nicht angetastet.

**Warum steht das im Code statt in der Dokumentation?**: Früher hatten das Paketierungs-Skript, der Deploy-Befehl und die Betriebsdokumentation jeweils eine eigene Ausschlussliste; eine neue site-private Datei bedeutete Änderungen an drei Stellen. Wurde eine Stelle übersehen, wurde die Datei beim nächsten Deploy gelöscht — nicht, weil nichts dokumentiert war, sondern weil sie dreifach dokumentiert war und die Listen dann auseinanderdrifteten.

## Was gilt als Breaking Change

| Änderung | Breaking? | Warum |
| --- | --- | --- |
| Tabelle / Spalte hinzufügen (nullable) | Nein | Alte Daten müssen nicht angepasst werden |
| Hook / Parameter hinzufügen (am Ende angefügt) | Nein | Alte Callbacks ignorieren die zusätzlichen Parameter |
| Hook-Parameterreihenfolge ändern / Hook entfernen | Ja | Plugin-Callbacks bekommen verschobene Daten |
| Kern-Tabellenstruktur ändern (Spalte löschen, Typ ändern) | Ja | Plugins könnten die Spalte lesen |
| Pflichtfelder von `plugin.json` ändern | Ja | Alte Plugins lassen sich nicht laden |
| Template-Variablennamen ändern | Ja | Vom Skin überschriebene Templates bekommen undefined |
| Template-Variable hinzufügen | Nein (aber Skins nutzen sie nicht) | Alte Templates ignorieren die neue Variable |
| Schlüsselnamen in `config/` ändern | Ja | Alte Site-Konfiguration wird ungültig und fällt still auf Standardwerte zurück |

Breaking Changes gehören in die `major`-Stelle, und in der Upgrade-Dokumentation muss klar beschrieben werden, wie man migriert.

## Stille Unterschiede beim Upgrade alter Sites

Mühsamer als ein Absturz ist „keine Fehlermeldung, aber das Verhalten hat sich geändert“:

- Neue Schlüssel, die in `config/installed.php` fehlen, werden mit Standardwerten belegt. Meist ist das kein Problem, aber bei Schlüsseln wie `pretty_urls`, bei denen **nicht gesetzt gleich true** bedeutet, sollte man aufpassen.
- Wird `requires.Nomen` eines Plugins nicht erfüllt, wird es **stillschweigend übersprungen**; es steht nur eine Zeile in `error_log`. Nach dem Upgrade unbedingt `php bin/nomen plugins list` ausführen und prüfen, ob es `nicht aktivierte` Plugins gibt.
- Fehlt einem Skin ein Layout, fällt er auf den Standard-Skin zurück; es sieht dann „irgendwie seltsam aus“, statt eine Fehlermeldung zu geben.
- `data/build.json` ist die Markierung einer quickbuild-Version; das offizielle Paket enthält sie nicht. Beim Wechsel von quickbuild zum offiziellen Paket muss sie gelöscht werden, sonst zeigt die Versionsseite dauerhaft Build-Informationen an.

## Modus ohne Pretty URLs

`app.pretty_urls` in `config/installed.php`:

| Wert | Verhalten |
| --- | --- |
| `true` / nicht gesetzt | Normale Pfade (`/login`) |
| `false` | Query-String-Modus (`index.php?page=login`) |

Sites ohne Pretty URLs: `Router` liest den Pfad aus `$_GET['page']`; `Response::redirect()` und interne Links in Templates werden von `Url::filterHtml()` umgeschrieben. **Plugins und Skins müssen dafür keinen Code ändern**, aber handgeschriebene absolute Adressen müssen durch `Url::to()` laufen:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

Ein selbst geschriebenes `<a href="/example">` wird im Query-String-Modus von `filterHtml()` umgeschrieben (es ändert nur Adressen, für die unter `public/` keine echte Datei existiert), daher muss man sich meist nicht darum kümmern; Adressen, die per JS zusammengesetzt werden, lassen sich aber nicht umschreiben — dafür muss man selbst `window.Nomen.url()` aufrufen.

## Laufzeitumgebung

| Punkt | Anforderung |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Erweiterungen | `openssl`, `mbstring`, `pdo_mysql` oder `pdo_sqlite`; optional `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

Ohne `openssl` sendet OIDC nur normales OAuth (kein id\_token); ohne `gd` wird der Avatar-Upload auf „Link angeben“ herabgestuft; ohne `fileinfo` entscheidet beim Upload die Dateiendung; ohne `redis` fallen Sessions und Cache auf Datei / Datenbank zurück.

**Diese Degradierungen sind alle still**; `php bin/nomen doctor` listet die Fähigkeiten der aktuellen Umgebung auf.

## Kompatible Schreibweise für Migrationen

Beim Schreiben von Migrationen davon ausgehen, dass „die Version dieser Site sehr alt sein könnte“:

```sql
-- Gut: Spalte darf NULL sein, alte Daten müssen nicht nachgetragen werden
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- Schlecht: NOT-NULL-Spalte ohne Standardwert, alte Daten verletzen sofort die Bedingung
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Nicht umkehrbare Änderungen (Spalte löschen, Typ ändern) gehören in eine eigene Version; zuerst muss aller Code, der sie liest, damit aufhören, bevor sie gelöscht wird.

## Checkliste

- [ ] Vor dem Upgrade wurden Datenbank und Dateien gesichert, das Backup liegt nicht im web root
- [ ] `upgrade` und `plugins migrate` wurden beide ausgeführt
- [ ] In `plugins list` gibt es keine stillschweigend übersprungenen Plugins
- [ ] `/api/version` zeigt die neue Nummer
- [ ] Auf der Versionsseite liegt kein `data/build.json` mehr herum
- [ ] Bei Sites ohne Pretty URLs wurden interne Links stichprobenartig geprüft
