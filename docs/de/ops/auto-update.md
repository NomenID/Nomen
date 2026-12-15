<h1>Automatische Aktualisierung</h1>

Die automatische Aktualisierung ist standardmäßig aktiviert: Die Update-Quelle zeigt auf die offizielle Release-Quelle, der globale Schalter im Adminbereich ist standardmäßig eingeschaltet, und sobald der Scheduler im Adminbereich läuft, wird alle 12 Stunden geprüft. Standardmäßig wird nur die letzte Stelle (patch) automatisch installiert; die zweite / erste Stelle wird nur als Hinweis angezeigt. `config/autoupdate.php` gehört der Site selbst; weder die automatische Aktualisierung noch ein Upgrade-Paket überschreibt eine bereits vorhandene Version.

> ⚠️ **Bei besonderen Anforderungen zuerst die automatische Aktualisierung deaktivieren.** Zum Beispiel, wenn die Site eigene Verzeichnisse, eine nicht standardmäßige Datenbank, zusätzliche Upload-Verzeichnisse oder besondere Backup-Anforderungen hat: zuerst den globalen Schalter im Adminbereich ausschalten, `config/autoupdate.php` anpassen, `php bin/nomen update check` ausführen, um zu bestätigen, dass die Release-Quelle gelesen werden kann, und dann entscheiden, ob wieder aktiviert oder der Update-Ablauf geändert wird. Nicht gleichzeitig die automatische Aktualisierung laufen lassen und die Konfiguration ändern.

## Update-Quelle

Wenn `feed` leer gelassen wird, wird die offizielle Release-Quelle verwendet; nur wenn `'off'` eingetragen wird, wird überhaupt nicht nach Updates gesucht:

```php
// config/autoupdate.php
return [
    'feed' => 'off', // Aktualisierungsprüfung deaktivieren; Eintrag entfernen oder leer lassen, dann gilt die offizielle Quelle
    // ...
];
```

Bei älteren Sites, die vor dem Upgrade in der Datei noch `'feed' => ''` haben, wird nach dem Upgrade ebenfalls gegen die offizielle Quelle geprüft; eine manuelle Änderung ist nicht nötig.

Auch per Umgebungsvariable kann überschrieben werden:

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` meldet nur die tatsächlich auf dieser Site laufende Version. Die offiziellen Release-Informationen stellt das `official`-Plugin auf der offiziellen Site unter `/official-api/releases/latest` bereit; es liest `data/releases.json` der offiziellen Site. Normale Sites haben diesen Endpunkt standardmäßig nicht; es genügt, `feed` auf die offizielle Adresse zu zeigen (auch jede statische JSON-Datei im selben Format ist möglich). Die offizielle Site muss das `official`-Plugin installieren und aktivieren; normale Sites brauchen es nicht. Dieses Plugin wird** nicht mit dem Kern-Releases-Paket verteilt**; Endpunkt und zurückgegebene Datei werden von Hand in das eigene `config/plugins/official.json` der offiziellen Site geschrieben:

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

Beim Veröffentlichen wird nur `data/releases.json` geändert; das Plugin selbst muss nicht angefasst werden.

## Zulässiger Bereich automatischer Aktualisierungen

`scope` ist standardmäßig `patch`: **nur Änderungen der letzten Stelle sind erlaubt** (`1.7.0 → 1.7.1`).

| Wert | Automatisch installierbar |
| --- | --- |
| `patch` (Standard) | Nur `x.y.z → x.y.z+1` erlaubt |
| `minor` | Auch die zweite Stelle erlaubt (`1.7 → 1.8`) |
| `major` | Auch die erste Stelle erlaubt (`1.x → 2.0`) |

Änderungen der zweiten / ersten Stelle werden standardmäßig nur angezeigt, nicht automatisch installiert; zum Freigeben `scope` explizit in der Konfiguration ändern oder die Umgebungsvariable `NOMEN_UPDATE_SCOPE` setzen. Das ist derselbe Ansatz wie bei WordPress („Sicherheits-/Nebenversionen automatisch, Hauptversionen per Opt-in“), nur mit konservativerem Standard.

## Priorität

Die Release-Quelle versieht jede Veröffentlichung mit einer `priority`:

| Priorität | Bedeutung | Verhalten |
| --- | --- | --- |
| `security` | Sicherheitskorrektur | Umgeht das Wartungsfenster, sofortige Installation |
| `critical` | Schwerwiegendes Problem | Umgeht das Wartungsfenster, sofortige Installation |
| `normal` (Standard) | Reguläre Korrektur | Installation innerhalb des Wartungsfensters |
| `feature` | Funktionsupdate | Standardmäßig nur Hinweis; automatische Installation nur, wenn `min_priority` auf `feature` gesetzt ist |

`min_priority` ist standardmäßig `normal`, daher wird `feature` nicht automatisch installiert.

## Eigener Zeitplan je Site

Alles wird in `config/autoupdate.php` geschrieben:

```php
'interval' => 43200,      // alle 12 Stunden prüfen (Sekunden)
'check_at' => '03:30',    // alternativ eine feste tägliche Uhrzeit; hat Vorrang vor interval
'window'   => '03:00-05:00', // Wartungsfenster; unterstützt 23:00-02:00 über Mitternacht hinweg
'window_mode' => 'allow', // allow = nur im Fenster installieren (Whitelist); deny = im Fenster nicht installieren (Blacklist)
```

Ist `window` leer, schränken beide Modi die Installationszeit nicht ein (standardmäßig ist also jederzeit installierbar). `window_mode` ist standardmäßig `allow`; für das Gegenteil `deny` eintragen, z. B. bedeutet `window => '09:00-18:00', window_mode => 'deny'`, dass während der Arbeitszeit nicht installiert wird.

Die Zeiten werden nach der PHP-Zeitzone (`date_default_timezone_get()`) berechnet. `security` / `critical` unterliegen keiner Fensterbeschränkung.

Der Scheduler ruft selbst stündlich `update.check` auf; er entscheidet, ob diesmal wirklich geprüft wird. Ohne konfigurierte cron läuft er nicht automatisch; der Adminbereich weist darauf hin.

## Backup: Bei fehlgeschlagenem Backup keine Aktualisierung

Vor der Aktualisierung werden zwei Backups erstellt; schlägt eines fehl, wird sofort abgebrochen und die Site-Dateien bleiben unberührt:

- **Datenbank**: nutzt die Logik von `php bin/nomen backup` (SQLite über `VACUUM INTO`, MySQL über `mysqldump`); die Datei landet unter `data/backups/` mit Berechtigung `0600`. Ein Timeout (Standard 300 Sekunden) bricht ebenfalls ab.
- **Dateien**: `data/updates/backup-<alte-Version>-<Zeit>.zip`, mindestens enthalten:
  - Programmdateien, die überschrieben / gelöscht werden;
  - das gesamte `config/` (inklusive `installed.php`, `plugins.php`, `skins.php`, `autoupdate.php`);
  - `.env`, `public/.user.ini`, `public/assets/brand/`;
  - `plugins/`, `skins/`, `templates/`;
  - Avatare / Nachweismaterialien / Entwickler-Icons (können über `backup.uploads` deaktiviert werden);
  - `data/oidc-key.json`, `data/build.json` usw.
- Das Backup-Paket wird erneut geöffnet und auf Integrität geprüft; Anzahl der Einträge und Dateiliste müssen übereinstimmen. Überschreitet die Größe `backup.max_mb` (Standard 512 MB), wird abgebrochen, um die Festplatte nicht vollzuschreiben.
- Zusätzliche eigene Dateien der Site werden über `backup.extra` aufgenommen und über `backup.exclude` ausgeschlossen.

### Eigene Dateien der Site schützen: `protect`

Die Aktualisierung kennt nur zwei Arten von Dateien: **Programmdateien** folgen der Version, **private Site-Dateien** werden nie angefasst. Letztere sind in `src/PackageRules.php` definiert, einschließlich `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, Upload-Verzeichnisse und `public/.user.ini`. Automatische Aktualisierung und `bin/nomen deploy` verwenden dieselben Regeln.

Darüber hinaus: Wenn du auf der Site etwas abgelegt hast, das das Programm nicht kennt – eigene Startseiten-Vorlagen `config/home-<slug>.php`, manuell installierte PHP-Abhängigkeiten, selbst geschriebene statische Seiten –, dann **trage sie in `protect` in `config/autoupdate.php` ein**:

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Wird ein Verzeichnis eingetragen, ist der gesamte Teilbaum geschützt. Pfade in `protect` werden bei der Aktualisierung weder überschrieben noch gelöscht.

`vendor/`, `composer.json`, `composer.lock`, weitere Dateien unter `config/` sowie `public/assets/brand/` gelten als „behalten, falls vorhanden“; nur Fehlendes wird ergänzt – so verschwinden manuell installierte Abhängigkeiten nicht durch eine Aktualisierung. Das Einzige, was der neuen Version folgt, ist `config/app.php` (darüber werden Versionsnummer und neue Konfigurationsschlüssel ausgeliefert).

**Diese Regeln gelten für die Installationslogik.** Wenn du `bin/nomen deploy` umgehst und stattdessen `rsync --delete` verwendest, kennt es `protect` nicht, und private Site-Dateien werden trotzdem gelöscht. Nutze entweder `bin/nomen deploy` oder erzeuge die rsync-Parameter mit `php bin/nomen deploy:exclude`.

**Ein Rollback stellt nur Programmdateien wieder her.** Datenbank-Migrationen sind inkrementell und werden nicht automatisch zurückgesetzt; bei einem Migrationsfehler wird aus `data/backups/` das Datenbank-Backup von vor der Aktualisierung wiederhergestellt. Backups können Passwort-Hashes und Schlüssel enthalten; nicht ins Web-Root legen und nicht nach außen weitergeben. Datenbank-Backups werden nicht automatisch aufgeräumt; `data/backups/` regelmäßig manuell leeren.

## Was eine Aktualisierung macht

1. Liest `config/autoupdate.php` und die Release-Quelle; vergleicht Version, Bereich und Priorität.
1. Holt die Update-Policy (`policy_url`, standardmäßig die offizielle Site); stellt fest, ob diese Version signiert sein muss und welchen öffentlichen Schlüsseln vertraut wird.
1. Lädt das Release-Paket nach `data/updates/` herunter und prüft SHA-256; ohne verfügbaren Hash wird abgelehnt. Falls eine Signatur erforderlich ist, wird anschließend die `.sig` aus demselben Verzeichnis zur Prüfung geholt; schlägt die Prüfung fehl, endet der Vorgang an diesem Schritt.
1. Entpackt sicher (lehnt `..`, absolute Pfade, Backslashes, symbolische Links und übergroße Pakete ab) und prüft die Version im Paket.
1. Erstellt Datei-Backup und exportiert die Datenbank; schlägt irgendein Schritt fehl, endet der Vorgang hier.
1. Wechselt in den Wartungsmodus; Besucher sehen 503. Überschreibt Dateien, führt Kern- und Plugin-Migrationen aus und leert den Cache.
1. Verlässt den Wartungsmodus und ruft `/api/version` erneut auf, um zu bestätigen, dass die neue Version aktiv ist.
1. Erfolg: Update-Manifest schreiben, Aktivitätsprotokoll eintragen, Erfolgs-E-Mail senden. Fehler: Dateien automatisch zurücksetzen (Rollback) und Fehler-E-Mail senden.

Beim Überschreiben werden die eigenen Dateien der Site übersprungen. Die vollständige Liste steht in `src/PackageRules.php`; hier nur ein Überblick – eine weitere Kopie in der Dokumentation wäre nur eine zusätzliche Stelle, die auseinanderlaufen kann:

- **Nie überschreiben, nie löschen**: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, Verzeichnisse für Avatare / Nachweismaterialien / Entwickler-Icons
- **Behalten, falls vorhanden**: `vendor/`, `composer.json`, `composer.lock`, weitere Dateien unter `config/` außer `app.php`, `public/assets/brand/`
- **Folgen der neuen Version**: `config/app.php` sowie alle übrigen Programmdateien außerhalb der oben genannten

## Signierung von Release-Paketen

Neben dem Release-Paket kann eine Datei `<Paketname>.sig` abgelegt werden, deren Inhalt eine Ed25519-Signatur ist:

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64, 64 Bytes>"}
```

Signiert wird die SHA-256-Prüfsumme des Pakets, nicht die gesamte zip. Die öffentlichen Schlüssel stammen aus zwei Quellen: dem im Kern eingebauten offiziellen Schlüssel und `trusted_keys` in `config/autoupdate.php` (ein 32-Byte-Schlüssel im Format `key_id => base64`).

Offiziell sind zwei eingebaut: `nomen-2026` (primär, Fingerabdruck `9e806c401ddbb82a`) und `nomen-2027` (Ersatz, Fingerabdruck `a03b4a1b6818728c`); als Fingerabdruck gelten die ersten 16 Zeichen des SHA-256 des öffentlichen Schlüssels. Der Ersatzschlüssel wird normalerweise nicht verwendet; bei einem Leak des Hauptschlüssels greift der Abschnitt „Schlüssel wechseln / widerrufen“ im nächsten Abschnitt.

- Ist kein einziger öffentlicher Schlüssel konfiguriert, wird die Signaturprüfung übersprungen und nur eine Logzeile geschrieben – so bleibt eine selbst betriebene Quelle nicht stecken.
- Sind öffentliche Schlüssel konfiguriert, liefert die Update-Quelle aber kein `.sig` oder die Prüfung schlägt fehl, wird diese Aktualisierung abgebrochen, ohne die Site-Dateien anzufassen.
- Komplett ausschalten: `verify_signature` auf `false` setzen (oder die Umgebungsvariable `NOMEN_UPDATE_VERIFY_SIGNATURE=0`). Danach wird nur noch SHA-256 geprüft; das Vertrauen liegt damit vollständig bei der Update-Quelle.
- Welche Versionen eine Signatur benötigen und welche öffentlichen Schlüssel zählen, kann zusätzlich über die „Update-Policy“ im nächsten Abschnitt angepasst werden (auch die Policy ist signiert – nicht änderbar heißt nicht änderbar).

Die Signierung durch den Herausgeber, zwei Wege:

```bash
# Beim Packen gleich mit signieren (ohne NOMEN_SIGNING_KEY_ID wird nomen-2026 verwendet)
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# Oder ein bereits gebautes Paket nachträglich signieren
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

Bekommt `build-dist.php` kein `NOMEN_SIGNING_KEY`, weist es auf „nicht signiert“ hin und packt trotzdem weiter; wird ein solches Paket veröffentlicht, lehnen Sites mit konfigurierten öffentlichen Schlüsseln die Aktualisierung ab.

Der private Schlüssel kommt aus der Datei, auf die `NOMEN_SIGNING_KEY` zeigt (ein 64-Byte-privater Schlüssel in base64); nicht ins Repository und nicht in die CI legen. Ein neues Schlüsselpaar erzeugen:

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

Der öffentliche Schlüssel wird in `trusted_keys` eingetragen (oder im Kern eingebaut), der private Schlüssel in die Datei gespeichert, auf die `NOMEN_SIGNING_KEY` zeigt.

## Update-Policy: ob signiert werden muss und welchen Schlüsseln vertraut wird

Manche Dinge sollten sich nicht erst durch ein Upgrade der Nutzer ändern lassen: eine Version soll etwa auf „keine Signatur erforderlich“ gelockert oder ein geleakter privater Schlüssel sofort deaktiviert werden. Deshalb wird vor der Aktualisierung eine sehr kleine, **ebenfalls signierte** Policy geladen:

```
GET https://nomenid.org/api/update-policy
```

Zurückgegeben wird genau jene signierte Datei, mit `Cache-Control: public, max-age=1800` und ETag; hat die Site noch nie eine Policy signiert, wird 404 zurückgegeben und der Client verhält sich nach den lokalen Standardwerten. Zum Adresswechsel `policy_url` in `config/autoupdate.php` ändern (leer lassen oder `off` = nicht abrufen).

### Was in der Policy steht

`php bin/nomen policy:sign` liest `data/update-policy.source.json` und schreibt `data/update-policy.json`:

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| Feld | Wirkung |
| --- | --- |
| `signed_from` | Ab dieser Version muss `.sig` mitgeliefert werden; ältere niedrigere Versionen werden nicht nachträglich verlangt |
| `unsigned` | Ausnahme: Versionen, die ausdrücklich ohne Signatur erlaubt sind (z. B. Snapshots, die nicht mehr rechtzeitig signiert wurden) |
| `revoked_keys` | Widerrufene `key_id`; deren signierte Pakete und Policies werden nicht mehr akzeptiert |
| `add_keys` | Neue öffentliche Schlüssel `key_id => base64`; können ohne neue Release-Version hinzugefügt werden |
| `expires_at` | Ablaufzeit; ohne Angabe standardmäßig ein Jahr; nach Ablauf wird nach lokalen Standardwerten entschieden |

Signiert wird der `payload` (ein kanonisches JSON in base64); außen herum liegt `{"payload": "...", "sig": {...}}`. Zur Signaturprüfung werden nur** eingebaute Schlüssel + `trusted_keys`** verwendet, nicht die in der Policy neu hinzugefügten Schlüssel – Vertrauen kann sich nicht selbst ausstellen.

### Wie die Site sie nutzt

- Abgerufen, verifiziert und nicht abgelaufen: Anhand von `signed_from` / `unsigned` wird entschieden, ob diese Version signiert sein muss; die öffentlichen Schlüssel werden nach `add_keys` / `revoked_keys` ergänzt oder entfernt.
- Nicht abrufbar, nicht verifizierbar oder abgelaufen: Rückfall auf lokale Standardwerte (mit konfigurierten öffentlichen Schlüsseln wird eine Signatur verlangt); eine Zeile im Log bleibt. **Nur weil die Schnittstelle ausfällt, wird die Prüfung nicht abgeschaltet.**
- Lokale Zwischenspeicherung für 6 Stunden (`data/updates/policy.json`); nicht bei jeder Prüfung wird die offizielle Site kontaktiert.

### Schlüssel wechseln / widerrufen

1. Neuen Schlüssel erzeugen (siehe vorheriger Abschnitt), den neuen öffentlichen Schlüssel in `add_keys` eintragen und eine neue Policy mit dem** noch nicht widerrufenen alten Schlüssel** signieren.
1. Sobald die Site sie abgerufen hat, ist der neue Schlüssel in der Vertrauensliste; das nächste Paket kann mit dem neuen Schlüssel signiert werden.
1. Bei einem Leak des alten Schlüssels eine weitere mit dem neuen Schlüssel signieren und die alte `key_id` in `revoked_keys` eintragen. Pakete und Policies, die der alte Schlüssel signiert hat, werden fortan nicht mehr akzeptiert.

Die Reihenfolge darf nicht umgekehrt werden: erst neuen Schlüssel hinzufügen, dann mit dem neuen Schlüssel signierte Pakete veröffentlichen, zuletzt den alten Schlüssel widerrufen. Umgekehrt könnten Sites, die noch auf der alten Policy stehen, das neue Paket nicht verifizieren.

### Selbst betriebene Quelle

Ein selbst betriebener Mirror verwendet offizielle Pakete; der eingebaute öffentliche Schlüssel genügt zur Prüfung, nichts muss geändert werden. Werden Pakete komplett selbst gebaut und veröffentlicht, gibt es zwei Vorgehensweisen:

- Eigene Policy signieren: `policy_url` auf die eigene Site zeigen lassen, `trusted_keys` mit dem eigenen öffentlichen Schlüssel füllen und mit `php bin/nomen policy:sign` signieren;
- Ganz einfach nicht abrufen: `policy_url` auf `off` setzen; zurück zur lokalen Entscheidung „mit öffentlichem Schlüssel wird eine Signatur verlangt“.

## Protokoll und Status

Alles unter `data/updates/`:

| Datei | Inhalt |
| --- | --- |
| `state.json` | Letzter Check, ausstehende Version, Fehlerprotokoll, Hinweis auf Ende der Unterstützung, die letzten 10 Ergebnisse |
| `update.log` | JSON-Zeilenprotokoll jedes Schritts; über 2 MB wird zu `.1` rotiert |
| `manifest.json` | Welche Dateien die letzte automatische Aktualisierung installiert hat (darauf basierend werden alte Dateien später aufgeräumt) |
| `backup-*.zip` | Datei-Backups; standardmäßig werden die letzten 5 behalten |
| `update.lock` | Erlaubt nur einen Aktualisierungsprozess zur gleichen Zeit |

„Einstellungen → Update-Protokoll“ im Adminbereich ist eine eigene Karte: Filtern nach ERROR / WARNING / INFO (die Labels tragen die Anzahl), Stichwortsuche (durchsucht Schrittname und Inhalt zugleich), 100 Einträge pro Seite, neueste zuerst; „Download“ liefert das rohe `update.log` (einschließlich des rotierten `.1`) – wenn die Filter auf der Seite nicht weiterhelfen, direkt dort greppen. Während eine Aktualisierung läuft, aktualisiert sich das Panel automatisch; das Protokoll stoppt, wenn zwei Minuten lang nichts mehr geschrieben wurde, statt endlos zu laufen.

In der CLI: `php bin/nomen update status` zeigt die letzten 10 Einträge.

## Hinweis auf Ende der Unterstützung

Die Release-Quelle kann `min_supported` (globale Untergrenze), `support` (pro Branch) sowie `active_until` / `security_until` (Stichtage für Funktions- bzw. Sicherheitsunterstützung) mitgeben. Liegt die aktuelle Version unter `min_supported` oder ist der eigene Branch bei `eol` angelangt, weisen sowohl die Einstellungs-Karte als auch die „Site-Gesundheit“ darauf hin. Branches in der Sicherheitsunterstützungsphase werden bei „Nomen-Unterstützung“ in der „Site-Gesundheit“ gelb mit Stichtag angezeigt; in der Funktionsunterstützungsphase grün. Wenn die Update-Quelle nicht erreichbar ist, es sich um eine selbst gebaute Version handelt oder der Site-Betreiber die Update-Quelle abgeschaltet hat, wird „nicht bestimmbar“ angezeigt und nicht rot markiert.

Ein Branch mit beendeter Unterstützung wird nicht direkt auf die neueste Version umgestellt:

- Gibt es im eigenen Branch noch eine höhere Version (normalerweise der letzte Patch) → zuerst diese Version installieren; erst bei der nächsten Prüfung nach der Installation wird der Branchwechsel angezeigt.
- Upgrades über Branches hinweg** werden nie automatisch installiert**; der Adminbereich gibt einen empfohlenen Pfad vor, z. B. `1.7.3 → 1.8.5`; der Administrator klickt „Jetzt aktualisieren“ oder führt `php bin/nomen update run` aus.

## Fehler und Wiederholung

- **Download-Fehler, falscher Hash, Entpackfehler, voller Datenträger**: vorübergehende Fehler; beim ersten Mal wird keine E-Mail gesendet, nach einer Stunde wird automatisch erneut versucht; erst nach zwei Fehlversuchen in Folge wird eine Fehler-E-Mail gesendet.
- **Backup-Fehler / Backup zu groß / Datenbank-Export fehlgeschlagen**: sofortiger Abbruch, Dateien bleiben unberührt.
- **Überschreiben fehlgeschlagen, Migration fehlgeschlagen, beim erneuten Abruf stellt sich heraus, dass die Site nicht läuft**: automatisches Entpacken des Backups als Rollback und Senden einer Fehler-E-Mail.
- **Auch der Rollback schlägt fehl**: eine Notfall-E-Mail wird gesendet; der Adminbereich behält den Fehlereintrag und pausiert die automatischen Wiederholungen derselben Version.
- Nach der Bearbeitung kann im Adminbereich „Fehlereinträge löschen“ geklickt oder `php bin/nomen update reset` ausgeführt werden.

## Manuelle Vorgänge

Nach dem Entdecken einer neuen Version zeigt „Einstellungen → Automatische Aktualisierung“ im Adminbereich „Jetzt auf x.y.z aktualisieren“ an. Darauf zu klicken **reiht nur in die Warteschlange ein**; ausgeführt wird der Vorgang in der nächsten Minute durch den Scheduler (Kern-Task `update.manual`); die Seite fragt den Fortschritt wiederholt ab. Eine manuelle Installation durch den Administrator umgeht den automatischen Schalter, `scope`, `min_priority` und das Wartungsfenster, durchläuft aber weiterhin Preflight, Datei-/Datenbank-Backup und Fehlerspeicher; bei einer zuvor fehlgeschlagenen Version muss zuerst „Fehlereinträge löschen“ ausgeführt werden. Ein in der Warteschlange stehender Auftrag verfällt, wenn der Scheduler ihn nicht innerhalb von 10 Minuten aufnimmt.

```bash
php bin/nomen update status   # Status, letztes Ergebnis, letzte Protokolleinträge anzeigen
php bin/nomen update check    # nur Version prüfen, nicht installieren
php bin/nomen update run      # sofort prüfen und installieren (weiterhin durch Auto-Schalter, scope, Priorität und Fenster eingeschränkt)
php bin/nomen update reset    # Fehlerprotokoll zurücksetzen
```

## PHP ohne CA / Server erreicht die Update-Quelle nicht

Manche PHP-Umgebungen haben keine CA-Zertifikate installiert; dann schlägt der eigene Anfrageversuch des Servers an die Release-Quelle fehl (in `update.log` steht `Update-Quelle nicht erreichbar`). „Mit Browser prüfen“ unter „Einstellungen → Automatische Aktualisierung“ lässt den Browser die Release-Quelle direkt lesen: Es wird nur ein GET gesendet und die Versionsnummer auf der Seite angezeigt. **Das Ergebnis bleibt nur im Seitenspeicher; es wird nichts an diese Site zurückgeschrieben, und „Jetzt aktualisieren“ wird auch nicht aktiviert** – für die Installation muss der Server die Update-Quelle weiterhin erreichen können. Für eine dauerhafte Lösung die CA von PHP reparieren: die Systempakete `ca-certificates` aktualisieren oder in `php.ini` `openssl.cafile` / `curl.cainfo` setzen.

Die Release-Quelle (das `official`-Plugin der offiziellen Site) liefert auf diesen GET `Access-Control-Allow-Origin: *` zurück; auch Drittanbieter-Quellen müssen Cross-Origin erlauben, damit der Browser sie lesen kann.

## Format der Release-Quelle

Beide Formen werden erkannt; der Client entscheidet anhand des Vorhandenseins von `support`, welcher Regelsatz gilt.

**Einzeln** (altes Format, nur eine „neueste Version“):

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 Zeichen>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**Nach Branches gelistet** (wenn mehrere Branches parallel gepflegt werden):

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 Zeichen>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 Zeichen>", "priority": "security" }
  ]
}
```

`status` hat nur drei Werte: `active` (normale Releases), `maintenance` (nur Sicherheitskorrekturen), `eol` (Unterstützung beendet; `last` kann auf die letzte Version zeigen). Ab 1.20 kann ein Branch nur `active_until` / `security_until` (`YYYY-MM-DD`) angeben; der Client berechnet die Phase aus dem Datum: nach Ablauf der Sicherheitsfrist gilt `eol`, nach Ablauf der Funktionsfrist `maintenance`; am Stichtag selbst gilt noch Unterstützung. Ein explizites `status: eol` kann früher beenden; nur ohne Datum wird `status` verwendet. `until` ist gleichbedeutend mit `security_until` und bleibt für alte Clients. Nicht aufgeführte Branches werden als `eol` behandelt.

Wie der Client auswählt:

| Aktuelle Lage | Was installiert wird | Automatische Installation? |
| --- | --- | --- |
| Eigener Branch hat eine höhere Version | Höchste des eigenen Branches | Nach `scope` (Standard: nur letzte Stelle) |
| Branch `active` / `maintenance`, keine höhere Version | Nichts | — |
| Branch `eol` oder nicht in `support` | Nächsthöherer unterstützter Branch, mit Upgrade-Pfad | **Nein**, nur Hinweis |
| Keine `support`-Tabelle (altes Format) | Global höchste Version | Nach `scope` |

Beim Veröffentlichen `build-dist.php --feed=<vorhandene releases.json>` verwenden: es führt diesen Eintrag in `releases` zusammen, behält `support` und versieht jeden Release mit `min_supported`. Sind die Daten vorbei, muss keine Datei geändert werden; der Client stuft nach Datum ab. Soll ein Branch früher enden, `status: eol` von Hand eintragen.

Alte Clients (1.9.0 und älter) nehmen beim Lesen der Liste nur den Eintrag mit der höchsten Version; das Verhalten entspricht dem Einzelformat und wird vom neuen Format nicht gestört.

## Zwei Hinweise zur Umgebung

- **cron darf auch als root laufen**: überschriebene Dateien werden automatisch auf den Eigentümer von `public/index.php` zurückgesetzt und werden nicht zu root-Eigentum.
- **Wenn opcache die Zeitstempelprüfung deaktiviert hat** (`opcache.validate_timestamps=0`), läuft FPM nach der Dateiaktualisierung noch mit dem alten Code; der erneute Abruf sieht die alte Version und löst ein Rollback aus. Entweder die Zeitstempelprüfung aktivieren (empfohlen) oder nach der Aktualisierung PHP-FPM manuell neu laden.

## Fehlerbehebung

- **Der Adminbereich meldet, dass die Update-Prüfung deaktiviert ist**: `feed` in `config/autoupdate.php` wurde auf `'off'` gesetzt, oder die eingetragene Adresse ist keine http(s)-Adresse. Einfach auf die offizielle Adresse zurückstellen (oder den Eintrag `feed` entfernen).
- **Ständig „bereits aktuell“, aber offiziell wurde schon eine Version veröffentlicht**: prüfen, ob der feed erreichbar ist, oder `update check` ausführen, um den konkreten Fehler zu sehen.
- **Der Server meldet „Update-Quelle nicht erreichbar“, der Browser öffnet sie aber**: PHP fehlt CA; zuerst die CA reparieren. Vorübergehend kann im Adminbereich „Mit Browser prüfen“ die Version anzeigen, aber es kann nur hinweisen, nicht installieren.
- **Keine E-Mails kommen an**: der E-Mail-Status unter „Einstellungen“ im Adminbereich zeigt, ob konfiguriert ist; auch in `update.log` gibt es den Schritt `email`.
- **Site zeigt nach der Aktualisierung 503**: zuerst prüfen, ob `data/maintenance.json` noch existiert (nach einem normalen Update wird es gelöscht; es läuft nach höchstens 15 Minuten automatisch ab); dann PHP-Fehlerprotokoll und `data/updates/update.log` ansehen.
- **Komplett abschalten möchten**: den globalen Schalter im Adminbereich ausschalten oder `feed` auf `'off'` setzen; bereits installierte Versionen werden nicht zurückgesetzt.
