<h1>Konfigurationsübersicht</h1>

Die Konfiguration hat drei Schichten, von höchster Priorität absteigend:

```
.env  →  config/installed.php  →  Literalwerte in config/*.php
```

Dateien wie `config/app.php` lesen zuerst `.env`, dann `installed.php`, und verwenden nur die im File geschriebenen Standardwerte, wenn keines von beiden existiert. Was im Admin-Bereich auf der Seite „Einstellungen“ geändert wird, geht in die Datenbanktabelle `site_settings` und hat eine **höhere** Priorität als die drei Schichten oben (es ist eine Laufzeit-Überschreibung).

## Was die drei Stellen jeweils verwalten

| Ort | Wer ändert | Geht in git |
| --- | --- | --- |
| `.env` | Betrieb (Ops), von Hand | nein (durch `.gitignore` blockiert) |
| `config/installed.php` | vom Installer erzeugt, danach von Hand geändert | nein (beim Deployment ausgenommen) |
| `config/*.php` | Entwickler / Site-Betreiber ändern Standardwerte | ja |
| `config/autoupdate.php` | Site-Betreiber konfiguriert Update-Quelle / Backups / Zeitplan | die Vorlage schon; eine site-eigene Version bleibt beim Upgrade erhalten |
| `config/passwords.php` | Passwort-Hash-Algorithmus / Parameter / Upgrade-Richtlinie | die Vorlage schon; eine site-eigene Version bleibt beim Upgrade erhalten |
| „Einstellungen“ im Admin-Bereich | Site-Betreiber | in die Datenbank |

**Schließen Sie `config/installed.php` und `.env` beim Upgrade aus**, sonst ist es eine Neuinstallation; Sites, die `config/autoupdate.php` geändert haben, sollten es ebenfalls ausschließen (das automatische Update überschreibt es selbst nicht).

Optionale Konfigurationsdateien (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) verwenden **bei Fehlen eingebaute Standardwerte** ohne Fehlermeldung; `config/app.php` (einschließlich der Datenbankverbindung) und `installed.php` sind weiterhin erforderlich.

## Site-lokale Änderungen: `config/NomenModification.php`

Wenn Sie für eine kleine Änderung kein Plugin schreiben möchten, legen Sie den Code in diese Datei. Sie wird nach dem Laden der Plugins ausgeführt und kann `Nomen\Src\Hooks::add()` und `Nomen\Src\Nav::add()` direkt verwenden — Hooks und Navigation funktionieren genau wie in Plugins. Upgrades überschreiben sie nicht (wie bei anderen `config/*.php`-Dateien bleibt die Site-Version erhalten).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

Navigationseinträge werden vor der Kern-Navigation registriert; Einträge mit demselben Namen wie Kern-Einträge übernimmt der Kern. Um Beschriftung / Sichtbarkeit eines Kern-Navigationseintrags zu ändern, verwenden Sie den `nav.items`-Hook. Diese Datei läuft früh im Request; legen Sie keine Ausgaben, schwere Arbeit oder Logik hinein, die vom Anmeldestatus abhängt.

## Externe Domain für Upload-Ressourcen

Avatare, App- und Anmelde-Icons sowie Anhänge von Kontowiederherstellungen laufen standardmäßig über `/assets/...` dieser Site. Sollen Browser diese Dateien von einer anderen Domain laden, konfiguriere sie in `config/assets.php`:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` tauscht nur die Domain aus und behält den Pfad `/assets/<type>/...`; `types` ersetzt den ganzen Präfix für einen Typ (sonst gilt `base_url`). Nomen ändert nur die ausgegebenen Links; **die Dateien bleiben weiterhin auf dieser Site**: Spiegele, proxy oder synchronisiere die passenden Ordner unter `public/assets/` selbst auf diese Domain — auch neue Uploads, sonst gibt es 404. Für die externe Domain wird HTTPS empfohlen: Das Standard-CSP `img-src` erlaubt nur `https:`; eine http-Domain wird im enforce-Modus vom Browser blockiert. Avatare, die bereits `http(s)://`-Links sind, bleiben unverändert und nutzen die externe Domain nicht. Plugins können URLs über die `asset.*`-Hooks überschreiben; siehe Hook-Referenz.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 Zufallszeichen>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<Passwort>
# Für SQLite diese Zeile verwenden, driver auf sqlite setzen
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<Passwort>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**Ein `.env` mit CRLF ist in Ordnung** (wird beim Parsen getrimmt), aber keine Leerzeichen in Werten außerhalb von Anführungszeichen.

## installed.php

Was der Installer schreibt, ungefähr:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 Zufallszeichen>',
    'secret' => '<Zufallswert>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

Ein paar leicht zu übersehende Schlüssel:

| Schlüssel | Beschreibung |
| --- | --- |
| `app.base_url` | canonical, OAuth `redirect_uri` und Mail-Links verwenden alle diesen Wert — **bei einem Domainwechsel muss er hier geändert werden** |
| `app.pretty_urls` | `false` verwendet `index.php?page=`; setzen Sie es, wenn keine Pretty-URLs konfiguriert sind |
| `app.features` | die optionalen Funktionen `guardians` / `country`, standardmäßig aus |
| `pepper` | beteiligt sich am Passwort-Hashing; **niemals ändern, wenn erst einmal Nutzer existieren** |
| `redis.db` | wenn mehrere Programme einen Redis teilen, geben Sie jeder Site ihre eigene Datenbank |

## config/\*.php

Die schlüsselweise Erklärung jeder Datei hat eigene Seiten im [Konfigurationsreferenz](config/index.nomen). Hier nur, wie man sie ändert:

```php
// config/brand.php: Standardwerte ändern
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

Das Ändern der Literale hier betrifft nur den Fall „keine der ersten beiden Schichten existiert“. Bereits im Admin-Bereich gesetzte Werte werden nicht zurücküberschrieben.

## Admin-Einstellungen

Admin → Seite „Einstellungen“, geschrieben in `site_settings`:

| Schlüssel | Beschreibung |
| --- | --- |
| `security.login_2fa` | Site-weite Zwei-Schritte-Verifizierungsrichtlinie |
| `cache.backend` | Cache-Backend |
| `api.nomen_api` | Hauptschalter für die Site-API |
| `homepage.*` | Startseiten-Modus, Titel, Buttons, Links |
| `login.method_*` | Schalter für die fünf Anmeldeverfahren |
| `security.2fa_method_*` | Schalter für Zwei-Schritte-Verifizierungsverfahren (`oauth_<slug>` entspricht Drittanbietern) |

Admin-Änderungen gelten **sofort** (der nächste Request liest die Datenbank); kein PHP-Reload nötig.

## Wann Änderungen wirken

| Was geändert | Wie es wirkt |
| --- | --- |
| `.env` / `config/*.php` | nächster Request. Bei aktivem opcache und deaktivierter Zeitstempel-Prüfung PHP-FPM neu laden |
| Admin-Einstellungen | nächster Request |
| Frontend `frontend/` | neu bauen (`npm run build`); bei Deployment aus einem Release-Paket nichts nötig |
| Skin / Plugin | nächster Request |
| nginx | erst `nginx -t`, dann `reload` |

## Prüfen, dass die Konfiguration wirkt

```bash
# Die auf dieser Site tatsächlich laufende Version
curl -s https://your-site.example/api/version

# Die offizielle Release-Quelle (official-Plugin; nur die offizielle Site hat es)
curl -s https://nomenid.org/official-api/releases/latest

# Die Versionsseite zeigt Site-Name, Skin und Sprache
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

Wenn eine Fehlkonfiguration die Site am Starten hindert, aktivieren Sie `APP_DEBUG=1` vorübergehend (**nach der Prüfung sofort wieder aus**), um exakt zu sehen, welche Datei und Zeile.

## Fallstricke

- **`config/app.php` geändert, aber keine Wirkung**: ein gleichnamiger Schlüssel in `.env` oder `installed.php` gewinnt (höhere Priorität).
- **Domain nur in nginx geändert**: `base_url` unverändert, daher zeigen Anmelde-Callbacks und Mail-Links alle auf die alte Domain.
- **`config('app.pepper')` liefert nichts**: Die Konfigurationsdateien werden komplett per `require` eingebunden; Schlüssel mit `$config['pepper']` lesen.
- **`installed.php` durch ein Upgrade-Paket überschrieben**: das ist eine Neuinstallation — die Datenbank verbindet nicht, und der `pepper` hat sich geändert.

## Checkliste

- [ ] `.env` und `installed.php` sind beide in den Backups
- [ ] `base_url` entspricht der echten Adresse (inklusive https)
- [ ] `APP_PEPPER` ist an einem sicheren Ort gespeichert
- [ ] `APP_DEBUG` ist in Produktion aus
- [ ] Nach Konfig-Änderungen mit `/api/version` geprüft
