<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

Das freie Universum für Konten.

Nomen ist eine freie Software für das Kontosystem deiner Website: Registrierung, Anmeldung und Autorisierung übernimmt es komplett. Du stellst eine Instanz bereit und alle deine Websites nutzen dieselben Konten – die Nutzer merken sich nur eine Identität und müssen sich nicht auf jeder Website neu registrieren.

Die Kontodaten liegen auf deinem eigenen Server und laufen nicht über Dritte. Der Code wird unter GPL-3.0-only veröffentlicht und kann selbst bereitgestellt, geändert und weitergegeben werden.

Der Technik-Stack ist PHP + MySQL / MariaDB / SQLite.

## Offizielle Instanzen

- [nomenid.org](https://nomenid.org/): die offizielle Website mit In-Site-Dokumentation (`/w`), Downloads und Versionsinformationen
- [id.caellab.com](https://id.caellab.com/)

Beide Instanzen nutzen denselben Kern.

## So funktioniert es

Nomen kümmert sich nur um Konten und Identitäten; die angebundenen Websites verwalten ihr eigenes Geschäft. Klickt ein Nutzer auf Website A auf „Anmelden", wird er zu Nomen weitergeleitet, wo die Authentifizierung stattfindet, und kehrt mit dem Ergebnis zu Website A zurück. Auf Website B kann er die bereits angemeldete Identität direkt verwenden.

Websites verbinden sich über OAuth 2.0 mit Nomen. Ein standardkonformer OIDC-Client kann das Discovery-Dokument (`/.well-known/openid-configuration`) lesen und sich ebenfalls direkt anbinden.

```
            Nomen
        (Konto / Identität)
             │
     ┌───────┼───────┐
   Site A   Site B   App C
```

Ob eine Website Nomen verwendet und ob sie Konten mit anderen Websites teilt, entscheidet der jeweilige Betreiber der Website.

## Schnellstart

1. Lade die passende Version vom [Veröffentlichungspaket](https://dl.caellab.com/file/nomen/) herunter und entpacke sie in das Website-Verzeichnis
1. Richte das Web-Root auf `public/`
1. Rufe die Website auf und folge dem Installationsassistenten

Die Installation ist auch über die Befehlszeile möglich: `php bin/nomen install`.

Nach der Installation und nach jedem Upgrade wird nomenid.org jeweils einmal der Hostname der Website, die Versionsnummer und der Ereignistyp (Installation / Upgrade) gemeldet; Websites, die lokal oder im internen Netzwerk installiert sind, senden nichts. Wenn du nichts melden möchtest, setze `enabled` in `config/report.php` auf `false` – das geht sowohl vor der Installation als auch vor einem Upgrade.

Nginx benötigt eine URL-Umschreibungsregel; Serverumgebung, geplante Aufgaben und Upgrades findest du weiter unten unter [Bereitstellung](#bereitstellung), die übrigen Details in [INSTALL.nomen](INSTALL.nomen).

## Funktionen

**Konten**

- Ein Benutzername kann bis zu 5 E-Mail-Adressen binden, eine davon wird als bevorzugt festgelegt
- Sechs Anmeldeverfahren: Passwort, E-Mail-Code, temporärer Schlüssel, Passkey (WebAuthn), Anmeldung über Dritte und Anmeldung per QR-Code
- Die Drittanbieter-Anmeldung unterstützt GitHub, Google, Microsoft und CaelLabID und kann auch jeden standardkonformen OAuth-2.0-Anbieter anbinden
- Die Anmeldung bleibt standardmäßig 30 Tage aktiv und verlängert sich bei jeder Nutzung, maximal 90 Tage. Wird „Dies ist ein öffentliches Gerät" angehakt, gilt sie nur für die Browser-Sitzung
- Aktive Geräte können eingesehen und einzelne Sitzungen gezielt beendet werden
- Avatar, Sprache, Skin-Präferenzen, E-Mail-Verwaltung, Passwort ändern und Konto löschen

**Sicherheit**

- Passkey-Anmeldung ohne Passwort; für die Zwei-Faktor-Verifizierung stehen TOTP, E-Mail-Code, Kontopasswort oder eine aktivierte Drittanbieter-Anmeldung zur Verfügung; Wiederherstellungscodes sind immer nutzbar
- Anmeldeverfahren und Zwei-Faktor-Verfahren lassen sich im Backend einzeln ein- und ausschalten; für Websites kann ein Standard-Anmeldeverfahren festgelegt werden, und Plugins können neue Anmeldeverfahren registrieren
- Bei vergessenen Zugangsdaten läuft ein Antragsverfahren: Der Nutzer reicht einen Antrag ein, der Administrator prüft ihn, und nach der Genehmigung wird ein Einmal-Wiederherstellungslink versendet
- Arithmetische Captchas, Rate-Limiting für Anmeldung und Schnittstellen, CSP und weitere Sicherheits-Response-Header

**Identität und Schnittstellen nach außen**

- OAuth-2.0-Autorisierungscode-Ablauf; PKCE akzeptiert nur S256
- OpenID Connect: `/oidc/jwks.json`, das id\_token enthält einen Nonce
- `/api/userinfo` liefert je nach Scope `sub`, Benutzername, Anzeigename, Avatar und E-Mail
- Entwickler können auf der offenen Plattform eigene Anwendungen erstellen und die Callback-Adresse sowie Scopes konfigurieren
- Nur-lesende Website-API: `/nomen-api`
- Bot-Schlüssel (optional): eingeschränkte Schlüssel für Skripte, CI und angebundene Websites, autorisiert nach Plattform und Scope; Website-Whitelist und Gültigkeitsdauer sind möglich, jederzeit widerrufbar

**Familien- und Jugendschutz (optional)**

- Ein Mechanismus für die Einwilligung der Eltern, der deren E-Mail-Adresse verlangt
- Eltern können das Passwort des Kindes zurücksetzen und das Konto vorübergehend sperren, sehen aber keine weiteren persönlichen Daten des Kindes
- Je nach bei der Registrierung gewähltem Land oder Region gelten die dortigen Regeln für das Einwilligungsalter

**Dokumentation und Suche**

- Integrierte Dokumentationsseiten: Inhalte können in Markdown oder NomenCode verfasst werden; mit Inhaltsverzeichnis, Seitenbaum-Sidebar und vorherige/nächste Seite. Alle Änderungen werden als Schnappschüsse gespeichert und können zeilenweise verglichen werden. Dokumente lassen sich importieren; eine sitemap wird automatisch erzeugt
- Die In-Site-Suche durchsucht standardmäßig die Datenbank, kann aber auf Meilisearch, OpenSearch oder Elasticsearch umgestellt werden
- In-Site-Benachrichtigungen

**Verwaltung und Betrieb**

- Ein Vue-Single-Page-Backend: Seiten für Nutzer, Anwendungen, Anbindungen, Wiederherstellungsanträge, Berechtigungen, Logs, Terminal, Website-Einstellungen und Plugins
- Backend-Berechtigungen werden über Gruppen vergeben: Auf der Seite „Berechtigungen" werden Gruppen Fähigkeiten zugewiesen, in den Nutzerdetails Gruppen angehakt; Menü und Schnittstellen greifen gemeinsam
- Die Fähigkeiten Updates installieren, geplante Aufgaben ausführen, Logs leeren, beliebige Konten löschen und Terminal öffnen kann der `*`-Platzhalter nicht abdecken; sie müssen Gruppen einzeln zugewiesen werden. Die Gruppe `superadmin` besitzt alle; der bei der Installation angelegte Administrator gehört dazu
- Administratoren mit Terminal-Berechtigung können auf der Seite „Terminal" im Backend `sudo` eingeben, um den Nomen Sudo Mode zu betreten: Öffne den Verifizierungslink; Passkey, TOTP, E-Mail-Code oder Passwort sind möglich. Auf dem Server gelangt man über `php bin/nomen sudo` in dieselbe Befehlsreihe
- Das Backend kann Konten direkt anlegen, Passwörter zurücksetzen und die Zwei-Faktor-Verifizierung eines Kontos abschalten; selbst angelegte Konten, die noch keine 3 Tage alt sind, können gelöscht werden, alle übrigen werden im Nomen Sudo Mode gelöscht
- Das Aktivitätsprotokoll ist nach Schweregrad in vier Stufen unterteilt; gefiltert werden kann nach Stufe, Typ, Ausführendem und Ziel; Feld-Vorher/Nachher-Vergleiche sind möglich, ebenso ein CSV-Export
- Website-Gesundheitscheck: PHP und Erweiterungen, Datenbank, Verzeichnisberechtigungen, cron, E-Mail, Cache, Updates, Festplatte usw.; Plugins können weitere Prüfungen hinzufügen
- Die Aktivitäts-/News-Karten der Übersichtsseite lassen sich nach oben und unten sortieren, gespeichert pro Administrator
- Für geplante Aufgaben genügt eine einzige cron-Zeile. Ohne cron bleibt alles nutzbar, nur laufen geplante Aufgaben nicht zeitgerecht
- Automatische Updates im Backend: standardmäßig aktiviert; installiert werden automatisch nur Patch-Versionen; vor dem Update werden Datenbank und Dateien gesichert, bei Fehlern wird automatisch zurückgerollt, und offizielle Veröffentlichungspakete werden signaturgeprüft
- Der Cache unterstützt Redis, Dateien und Datenbank; wenn Redis nicht erreichbar ist, wird automatisch herabgestuft
- Titel, Schaltflächen und Vorlagen der Startseite lassen sich im Backend ändern; auch eine In-Site-Seite kann direkt als Startseite festgelegt werden

**Oberfläche und Erweiterungen**

- 25 Oberflächensprachen; die Standardsprache und ob Nutzer wechseln dürfen, legt der Website-Betreiber fest
- Skins sind austauschbar; zwei sind im Paket enthalten, eigene können geschrieben werden; in den Einstellungen können Nutzer wählen, welchen sie verwenden
- Funktionen werden über Plugins erweitert
- Website-Name, Icon, Copyright, Footer und Rechtslinks sind konfigurierbar

Einige Funktionen sind standardmäßig deaktiviert; sie können bei der Installation gewählt oder nach der Installation über `config/installed.php` geändert werden.

---

## Bereitstellung

### Umgebung

| Komponente | Anforderung |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Datenbank | MySQL 8+, MariaDB 10.6+ oder SQLite 3.35+ – eines davon |
| Composer | Nur bei Bereitstellung aus dem Quellcode nötig; das Veröffentlichungspaket enthält `vendor/` bereits |
| Redis | Optional, für Rate-Limiting, Cache und das Beenden von Sitzungen auf anderen Geräten |
| Node.js | 20.19+ oder 22.12+, nur nötig, wenn das Frontend geändert wird |

### Nginx

Eine URL-Umschreibungsregel ist nötig:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Fehlt diese Regel, ist meist nur die Startseite erreichbar. Kann der Server keine Umschreibung, kann im Installationsassistenten „Kurze URLs" deaktiviert und auf Adressen der Form `index.php?page=…` umgestellt werden.

Datenbankvorbereitung, Verzeichnisberechtigungen, E-Mail, GeoIP und Fehlerbehebung findest du in [INSTALL.nomen](INSTALL.nomen).

### Geplante Aufgaben

Auch ohne cron ist alles nutzbar, aber die Vorabgenerierung der sitemap von Pages, die geplanten Aufgaben der Plugins und die automatischen Update-Prüfungen hängen davon ab. Eine Zeile genügt:

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

Im BaoTa-Panel fügst du sie unter „Geplante Aufgaben → Shell-Skript" hinzu und wählst als Zeitraum „jede Minute".

Ohne cron wird die sitemap bei Anfragen spontan berechnet; Plugin-Aufgaben können im Backend manuell ausgeführt werden.

### Upgrades

Seit 1.9.1 wird empfohlen, ein lokales Paket mit `bin/nomen deploy` zu installieren: Es führt zuerst eine Vorschau aus, sichert nach Bestätigung automatisch, überspringt site-private Dateien und führt Migrationen aus.

```bash
php bin/nomen deploy /tmp/nomen-<Version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<Version>.zip
```

Manuelles Überschreiben ist ebenfalls möglich; dabei solltest du Folgendes erhalten:

- `config/installed.php`
- `.env`
- `data/`
- Das Upload-Verzeichnis

Bei Git-basierter Bereitstellung genügt `git pull`. Führe nach dem Aktualisieren des Codes Folgendes aus:

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

Bei einer Quellcode-Bereitstellung muss zuvor einmal `composer install --no-dev` ausgeführt werden. `upgrade` führt die Datenbank-Migrationen von Kern und Plugins aus; die Backup-Anforderungen vor einem Upgrade findest du in [der Upgrade-Dokumentation](INSTALL.nomen#upgrade).

Bei Websites mit aktivierten automatischen Updates erledigt das Backend diese Schritte von selbst.

### Versionsunterstützung

Seit 1.20 hat jede Nebenversion (x.y) einen festen Unterstützungszeitraum, gerechnet ab dem Veröffentlichungstag von x.y.0:

| Phase | Erhaltene Updates | Dauer |
| --- | --- | --- |
| Funktionsunterstützung | Fixes, kleine Funktionen, Sicherheits-Fixes | 1 Monat |
| Sicherheitsunterstützung | nur Sicherheits-Fixes | bis 6 Monate nach Veröffentlichung |

Die Daten werden bei der Veröffentlichung festgelegt; sie können sich nur nach hinten, nie nach vorne verschieben. Nebenversionen erscheinen etwa einmal im Monat.

Die Funktionsunterstützung für 1.11 bis 1.17 ist beendet; die Sicherheitsunterstützung läuft bis 6 Monate nach der jeweiligen Veröffentlichung. Versionen vor 1.11 werden vollständig nicht mehr unterstützt. Die Daten je Linie findest du in [der Versionslebenszyklus-Seite](docs/ops/version-lifecycle.nomen).

Wer auf einer nicht mehr unterstützten Version bleibt, erhält keine Sicherheits-Fixes. Im Bereich „Website-Gesundheit" des Backends zeigt der Eintrag „Nomen-Unterstützung" den Status der aktuellen Version.

---

## Betrieb

`bin/nomen` ist der Befehlszeilen-Einstieg und hängt nicht von der Web-Umgebung ab. Die vollständige Dokumentation findest du in [docs/cli.nomen](docs/cli.nomen); hier die häufig genutzten Befehle:

| Befehl | Funktion |
| --- | --- |
| `install` | Interaktive Installation: Datenbank anlegen, Tabellen importieren, Administrator anlegen, `config/installed.php` schreiben |
| `upgrade` | Nach dem Überschreiben der Dateien der neuen Version ausführen: Kern-Migrationen + Plugin-Migrationen |
| `plugins enable <Plugin>` | Plugin aktivieren: Migrationen ausführen, Installations-Callbacks ausführen, `config/plugins.php` schreiben |
| `deploy <Paket.zip> [--dry-run]` | Lokales Veröffentlichungspaket installieren: Vorschau, Backup, site-private Dateien überspringen, Migrationen ausführen |
| `doctor` | Selbstprüfung: Erweiterungen, beschreibbare Verzeichnisse, Konfiguration, Datenbankverbindung, ausstehende Migrationen |
| `backup [Verzeichnis]` | Datenbank sichern, standardmäßig in `data/backups/` |
| `restore <Datei>` | Aus einem Backup wiederherstellen; vorher wird die aktuelle Datenbank nochmals gesichert |
| `user:passwd <Konto>` | Passwort direkt ändern; die Tokens des Nutzers werden dabei widerrufen |
| `auth:reset` | Wenn alle Anmeldeverfahren deaktiviert sind und das Backend nicht erreichbar ist, damit die Standardwerte wiederherstellen |
| `sudo [--as <Konto>]` | Befehlszeilen-Terminal für den Nomen Sudo Mode; nutzt dieselben Befehle wie das Backend-Terminal |
| `schedule run` / `schedule list` | Fällige Aufgaben ausführen / Aufgaben und nächste Ausführungszeit anzeigen |
| `hooks [Ereignis]` | Anzeigen, wer Hooks abonniert hat und welche Hooks Plugins deklarieren |
| `update status` / `check` / `run` / `reset` | Automatische Updates: Status prüfen, neue Version prüfen, sofort installieren, fehlgeschlagene Einträge löschen |

Außerdem gibt es `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list` und weitere; siehe die Befehlszeilen-Dokumentation.

Die Datenbank wird mit `php bin/nomen backup` exportiert; Dateien sicherst du, indem du das Website-Verzeichnis direkt kopierst, wobei Cache- und temporäre Dateien ausgenommen werden können. Den vollständigen Ablauf findest du in [Sichern und Wiederherstellen](docs/integrate/backup-restore.nomen).

Der Gesundheitscheck befindet sich auf der Seite „Website-Gesundheit" im Backend; auch `GET /api/admin/site-health` kann aufgerufen werden. Die Log-Standorte und Probe-Adressen findest du in [Täglicher Betrieb](docs/ops/maintenance.nomen) und [Protokolle und Überwachung](docs/ops/logs.nomen).

---

## Entwicklung und Erweiterungen

Funktionen erweiterst du mit Plugins, die Oberfläche wechselst du mit Skins – beides ohne Änderungen am Kerncode.

### Plugins

Plugins liegen in `plugins/<slug>/` und werden über `plugin.json` beschrieben. Nach dem Ablegen des Verzeichnisses führt `php bin/nomen plugins enable <slug>` die Migrationen aus, ruft die Installations-Callbacks auf und schreibt in `config/plugins.php`; `plugins list`, `plugins disable` und `plugins uninstall` funktionieren entsprechend.

Plugins greifen über Hooks in den Kern ein; im Manifest lassen sich Berechtigungen, Einstellungen, statische Ressourcen, geplante Aufgaben und Lebenszyklus-Callbacks deklarieren. `php bin/nomen hooks` zeigt die aktuellen Abonnements.

Das Veröffentlichungspaket enthält sieben:

| Plugin | Standardmäßig bei Installation angehakt | Zweck |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Ja | In-Site-Dokumentation |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Ja | Offene Entwicklerplattform |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Ja | Anmeldung per QR-Code: Mit dem bereits auf dem Handy angemeldeten Konto den QR-Code auf dem Computer scannen |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Ja, außer bei Installation über die Befehlszeile | Erzeugt den Zwei-Faktor-QR-Code lokal |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | Nein | Land und Ort anhand der IP ermitteln (geoip2 und mmdb müssen selbst installiert werden) |
| [`search`](https://github.com/NomenID/plugin-search) | Nein | In-Site-Suche |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | Nein | Kennungsbindung: Anmeldung über einen per HTTP-Schnittstelle versendeten Code |

Drei weitere werden nicht mit dem Paket verteilt und müssen bei Bedarf selbst installiert werden: `attribution` (Registrierungsquelle aufzeichnen), `quick-central-login` (Anmeldung von Erstanbieter-Apps ohne Bestätigung) und `site-notice` (Hinweiszeile auf der Anmelde-/Registrierungsseite).

Entwicklerdokumentation: [Plugin-Entwicklung](docs/plugin-dev/index.nomen)

### Skins

Skins liegen in `skins/<slug>/` und werden über `skin.json` beschrieben; sie können jede Vorlage überschreiben, sodass das gesamte Erscheinungsbild des Kontosystems austauschbar ist. Offizielle Skins werden separat veröffentlicht; das Veröffentlichungspaket enthält zwei:

| Skin | Beschreibung |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Standardskin (im Paket enthalten) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Im Paket enthalten; nach der Installation in den Einstellungen wählbar; hell/dunkel folgt dem System, mit Sternenhimmel-Hintergrund |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Leichter Skin (manuelle Installation nötig) |

Entwicklerdokumentation: [Skin-Entwicklung](docs/skin-dev/index.nomen)

### Frontend und Tests

Das Frontend nutzt Vue 3 + Vite; der Quellcode liegt in `frontend/`, die Build-Ausgabe geht nach `public/assets/dist/`. Bei Bereitstellung aus dem Veröffentlichungspaket ist kein eigener Build nötig.

```bash
cd frontend
npm install
npm run build
```

Für die Tests sind keine Composer-Abhängigkeiten nötig; abgedeckt werden Kernlogiken wie TOTP, UNID, Captchas und OIDC:

```bash
php tests/run.php
```

### Verzeichnisstruktur

| Pfad | Inhalt |
| --- | --- |
| `src/` | Kernklassen: Routing, Sitzungen, Datenbank, E-Mail, i18n, Cache, Aktivitätsprotokoll |
| `controllers/` `templates/` | Anfragebehandlung und PHP-Vorlagen |
| `frontend/` | Vue + Vite-Frontend-Quellcode |
| `public/` | Web-Root-Verzeichnis |
| `bin/nomen` | Befehlszeilenwerkzeug |
| `database/` | Tabellenstrukturen, Migrationen, Seed-Daten |
| `config/` | Konfiguration für Anwendung, Marke, E-Mail, offene Plattform usw. |
| `locales/` | Die 25 Sprachfassungen des Kerns (die Begriffe von Plugins und Skins liegen in deren jeweiligem `i18n/`) |
| `plugins/` `skins/` | Plugins und Skins |
| `docs/` | Im Paket enthaltene Dokumentation |
| `tests/` | Tests |
| `code-scripts/` | Build- und Dokumentgenerierungs-Skripte (nicht im Veröffentlichungspaket) |
| `scripts/` | Hintergrundskripte: Benachrichtigungs-E-Mail-Warteschlange, Session-Index-Nachfüllung |

---

## Dokumentation

- [In-Site-Dokumentation](https://nomenid.org/w): Installation, Konfiguration, Erweiterungsentwicklung, Betrieb
- [docs/README.nomen](docs/README.nomen): Inhaltsverzeichnis und Lesereihenfolge der mitgelieferten Dokumentation
- [INSTALL.nomen](INSTALL.nomen): Installation, Bereitstellung, Upgrade
- [Bot-Schlüssel](docs/ops/bot-keys.nomen): eingeschränkte Schlüssel für Skripte und externe Websites ausstellen
- [Änderungsprotokoll](https://nomenid.org/w/changelog) und [GitHub Releases](https://github.com/NomenID/Nomen/releases): was sich in jeder Version geändert hat, sowie die Downloads
- [SECURITY.nomen](SECURITY.nomen): Sicherheitslücken melden

Die Quelldateien der Dokumentation sind in NomenCode verfasst (`README.nomen` und `docs/**/*.nomen`); die `.md`-Dateien im Repository werden von `php code-scripts/docs-build.php` erzeugt.

## Feedback und Mitwirkung

Fragen, Vorschläge und Dokumentationskorrekturen kannst du direkt als Issue einreichen oder über [diese Seite](https://caellab.org/who-we-are/contact/) mit uns Kontakt aufnehmen.

Bei Sicherheitsproblemen lies bitte zuerst [SECURITY.nomen](SECURITY.nomen) und veröffentliche nichts öffentlich.

---

## Lizenz

| Umfang | Lizenz |
| --- | --- |
| Code, Vorlagen, Konfiguration und Sprachbegriffe (Kern-Repository und Veröffentlichungspaket) | [GPL-3.0-only](LICENSE) |
| Dokumentation und Hilfetexte (`docs/`, `README.md`, `INSTALL.md` usw.) | [CZS v1](LICENSES/CZS-v1.txt) |
| Seiteninhalte der offiziellen Website [nomenid.org](https://nomenid.org/) (sofern nicht anders angegeben) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

Die Software steht unter GPL-3.0-only, ausschließlich Version 3, ohne „oder jede neuere Version". Dokumentation und Hilfetexte stehen unter der CaelLab Zero Subject License, Version 1 (CZS v1); auch die In-Site-Dokumentation der offiziellen Website (`/w`) ist entsprechend lizenziert.

Code, Plugins, Skins, Dokumentation und Sprachbegriffe wurden vom NomenID Team und weiteren Mitwirkenden gemeinsam erstellt. Die Copyright-Zeile nennt den Rechteinhaber, nicht die vollständige Autorenliste.

### Über NOTICE

[NOTICE](NOTICE) ist keine Lizenz und fügt keine Bedingungen hinzu – es sind lediglich Empfehlungen:

- Copyright-Hinweise, Lizenzhinweise und Autorenangaben beibehalten. Bei Weiterverbreitung verlangt GPLv3 dies ohnehin; bei eigener Bereitstellung ist es nur eine Empfehlung.
- Die Versionsseite `/special/version` beibehalten; sie listet die Zuschreibungen von Programm, PHP, Datenbank, abhängigen Bibliotheken, Plugins und Skins. Die Lizenzen einzelner Plugins und Skins können die Anzeige von Hinweisen verlangen – das musst du selbst prüfen.
- Unverändertes Nomen darf weiterhin Nomen heißen; bei einem Fork mit geändertem Code wird ein anderer Name empfohlen. Name und Logo fallen nicht unter die GPLv3-Lizenz; das ist eine Bitte, keine Markenlizenz.
- Sobald du etwas weiterverbreitest, gelten alle Anforderungen von GPLv3 erneut: Quellcode bereitstellen, Copyright- und Lizenzhinweise beibehalten, Änderungen kennzeichnen. Eine Umbenennung ist keine Weiterverbreitung und befreit auch nicht von diesen Pflichten.

„Powered by Nomen" auf der Seite kann in `config/brand.php` deaktiviert werden – ganz wie du möchtest.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
