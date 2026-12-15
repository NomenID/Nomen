<h1>Installation</h1>

Zwei Installationswege: der Web-Assistent (empfohlen) und die Kommandozeile. Nach der Installation sind ein paar Dinge Pflicht; wer sie überspringt, hinterlässt Probleme.

## Voraussetzungen

| Punkt | Voraussetzung | Prüfbefehl |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Erweiterungen | `openssl`, `mbstring`, `pdo_mysql` oder `pdo_sqlite` | `php -m` |
| Optionale Erweiterungen | `gd`, `fileinfo`, `curl`, `redis` | wie oben |
| Datenbank | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Webserver | nginx (Apache geht auch; die Beispiele sind für nginx) | — |

Fehlende optionale Erweiterungen führen zu einer **Herabstufung**, nicht zu einem Fehler: ohne `gd` wird der Avatar-Upload zu einem Link-Feld; ohne `fileinfo` entscheidet die Dateierweiterung; ohne `redis` fallen Sitzungen und Cache auf Dateien zurück. `php bin/nomen doctor` listet auf, was aktuell verfügbar ist.

Argon2 ist ebenfalls optional: Wenn PHP nicht mit Argon2 kompiliert wurde, wechseln Passwörter automatisch auf bcrypt, mit einer Zeile `[SECURITY] Passwort-Hash-Konfiguration herabgestuft` im Log. Auf speicherknappen Hosts kannst du `memory_cost` in `config/passwords.php` auf 19456 (19 MiB) setzen und Argon2id weiterverwenden.

## 1. Dateien ablegen

```bash
cd /www/wwwroot
unzip nomen-<version>.zip -d nomenid
```

**Das Web-Root muss auf `public/` zeigen, nicht auf das Projektverzeichnis.** Bei falscher Angabe sind `config/` und `data/` komplett herunterladbar.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Ohne `try_files` öffnet nur die Startseite; ohne `/plugin-assets/` verschwinden alle Plugin-Styles; ohne `/.well-known/` liefert das OIDC-Discovery-Dokument 404.

## 2. Berechtigungen

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

Aus dem Release-Paket entpackte Dateien sind oft 666; **sie müssen auf 644**, sonst können Panel und Skripte sie nicht ändern und sie werden womöglich als ausführbar behandelt.

## 3. Installationsassistent ausführen

Die Site-Root im Browser öffnen; sie leitet (302) auf `/nomen-install/` weiter. Die Schritte:

1. **Umgebungsprüfung**: Erweiterungen, Schreibrechte der Verzeichnisse, PHP-Version. Erst das Rote beheben.
1. **Datenbank**: Host, Datenbankname, Konto, Passwort eintragen. **Ein eigenes Konto für diese Datenbank verwenden, nicht root**.
1. **Site-Informationen**: Site-Name, Adresse (beginnt mit `https://`, ohne abschließenden Schrägstrich), Standardsprache, ob Sprachwechsel erlaubt ist. Dieser Schritt hat auch den Schalter „kurze Adressen" — aus, wenn der Server kein URL-Rewriting hat.
1. **Administrator**: Konto, E-Mail, Passwort.
1. **Erweiterungen**: die zu aktivierenden Plugins anhaken.
1. **E-Mail**: SMTP. Kann leer bleiben und später im Admin ergänzt werden.
1. **Bestätigen**: einmal durchsehen, dann auf installieren klicken.

Nach der Installation `public/nomen-install/` löschen oder umbenennen (optional, aber bei öffentlichen Sites empfohlen).

## 4. Pflicht nach der Installation

### 1. Pepper setzen

```env
APP_PEPPER=<64 zufällige Zeichen>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**Sobald es Nutzer gibt, darf der Pepper nie wieder geändert werden**: Er fließt in jeden Passwort-Hash ein — eine Änderung sperrt alle aus, ohne Rückweg. Der Installer erzeugt einen, aber **beim Umzug einer alten Site von einem anderen Programm prüfen, dass er gesetzt ist**. Ist er nicht gesetzt, erscheint im Fehlerlog `[SECURITY] APP_PEPPER nicht konfiguriert`.

### 2. Debugging ausschalten

```env
APP_DEBUG=0
```

### 3. SMTP konfigurieren

Ohne Konfiguration läuft es auch, nur wird nichts versendet (Registrierungsaktivierung, Passwort-Wiederherstellung und Benachrichtigungen werden alle still übersprungen).

### 4. Alles durchprüfen

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://deine-site.example/api/version
```

`doctor` meldet Datenbankverbindung, Verzeichnisberechtigungen, Pepper und optionale Erweiterungen.

Plugins wie GeoIP und Suche brauchen zusätzliche Abhängigkeiten (geoip2 / mmdb, eine externe Suchmaschine); ohne sie laufen sie, nur mit leerlaufenden Funktionen; die Installation steht in [offizielle Plugins](plugins/index.nomen).

## 5. Installation per Kommandozeile

Keine Lust auf den Web-Assistenten:

```bash
php bin/nomen install
```

Er fragt interaktiv dieselben Dinge ab. Geeignet für skriptgesteuerte Deployments; danach gelten dieselben vier Punkte wie oben.

## 6. Upgrade

Seit 1.9.1 ist `bin/nomen deploy` empfohlen: Es teilt sich die Regeln mit dem Auto-Update — erst eine Vorschau, nach Bestätigung automatisches Backup, Überspringen der Site-privaten Dateien, Migrationslauf.

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<version>.zip
```

Manuelles Überschreiben:

```bash
# 1. Backup
mysqldump --single-transaction -u<benutzer> -p <db> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. Dateien ersetzen, diese ausgenommen
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini (mit chattr +i gesperrt)
#    config/autoupdate.php (wenn du Update-Quelle / Backups / Plan geändert hast)
#
#    Die enabled-Listen in plugins.php und skins.php sind Site-Konfiguration, keine Paket-Vorlagen —
#    wenn das Paket sie überschreibt, werden deine aktivierten Plugins / Skins auf die Standardwerte zurückgesetzt.

# 3. Migrieren
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. Prüfen
curl -s https://deine-site.example/api/version
```

Die Site kann auch selbst [Auto-Update](ops/auto-update.nomen) laufen lassen: Sie sichert zuerst Datenbank und Dateien, überschreibt dann, migriert und besucht die Site erneut.

Upgrade-Details und „was als breaking change gilt" stehen in [Kompatibilität und Upgrades](internals/compatibility.nomen).

## 7. Lokal eine Instanz betreiben

Es läuft auch ohne nginx; der eingebaute PHP-Server reicht:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` simuliert das `try_files` von nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// Der eingebaute PHP-Server setzt SCRIPT_NAME bei Adressen mit Erweiterung auf den angeforderten Pfad selbst;
// unter echtem nginx ist es /index.php. Ohne diese Korrektur liefern /plugin-assets/*.css und /sitemap.xml 404.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Fehlerbehebung

| Symptom | Ursache |
| --- | --- |
| Alle Seiten 404, nur die Startseite öffnet | `try_files` fehlt |
| Verzeichnisadressen (`/w/`) 404 | `try_files` ohne `$uri/` |
| Alle Plugin-Styles weg, Seiten öffnen | der vhost hat ein `location ~ .*\.(js\|css)?$`, das vor PHP greift; `^~ /plugin-assets/` ergänzen |
| 500 mit `[nomen] [xxxxxxxx]` im Log | mit dieser Nummer das Fehlerlog greppen |
| Endlos 302 auf `/nomen-install/` | `config/installed.php` nicht erzeugt; Installation unvollständig |
| Niemand kann sich anmelden | der Pepper hat sich geändert, oder Datenbank und `installed.php` passen nicht zusammen |
| Chinesisch wird zu Fragezeichen | die Datenbankverbindung ist nicht utf8mb4 |

## Checkliste

- [ ] root zeigt auf `public/`
- [ ] `try_files` enthält `$uri/`; `/plugin-assets/` und `/.well-known/` durchgelassen
- [ ] Dateien gehören `www:www`, 644; beschreibbare Verzeichnisse 775
- [ ] `APP_PEPPER` ist ein Zufallswert, sicher aufbewahrt
- [ ] `APP_DEBUG` ist aus
- [ ] SMTP konfiguriert (oder bewusst kein Versand)
- [ ] `/api/version` antwortet
- [ ] Backup-Skript eingeplant
