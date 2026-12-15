<h1>GeoIP: Standort anhand der IP ermitteln</h1>

Die Registrierungsseite füllt das Land anhand der IP vor und das Aktivitätsprotokoll zeigt den Anmeldeort. Verwendet wird die GeoLite2-Datenbank von MaxMind; **Datenbank und PHP-Abhängigkeit müsst ihr selbst installieren** — sie sind nicht im Release-Paket enthalten.

## Installation

Wird mit dem Paket mitgeliefert und ist standardmäßig aktiviert, aber **ohne die Abhängigkeit läuft es ins Leere**:

- `class_exists(\GeoIp2\Database\Reader::class)` ist false → es wird nur „Datenbank nicht installiert" angezeigt, kein Fehler.
- Die mmdb-Datei fehlt → dasselbe.

„Installiert, aber es passiert nichts" ist also normales Verhalten, kein Defekt.

## Abhängigkeit installieren

```bash
cd /www/wwwroot/<Site>
composer require geoip2/geoip2:^3.4
```

- **Installiert nicht 2.x**: Bei 2.x wird ein `TypeError` geworfen, wenn `names` null ist, und es endet direkt fatal.
- Mit einem lokalen Mirror geht es viel schneller: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **Standorte ohne composer**: Ladet die drei Pakete `geoip2/geoip2`, `maxmind-db/reader` und `maxmind/web-service-common` von GitHub herunter und legt sie manuell in `vendor/` ab, oder lasst das Plugin einfach weg — es ist nicht zwingend erforderlich.

Danach die Datenbank herunterladen (MaxMind-Konto erforderlich; GeoLite2 ist kostenlos):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<dein-key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**Legt sie in `data/`** ab (das ist der Standardort), nicht in `public/` — das sind kostenpflichtige Daten, die nicht öffentlich herunterladbar sein sollten.

## Status anzeigen

Admins rufen `/special/geoip` auf: Es listet auf, ob die PHP-Bibliothek vorhanden ist, den mmdb-Pfad, die Dateigröße, die Datenbankversion und das Copyright-Datum.

## Was es konkret ändert

| Verhalten | Beschreibung |
| --- | --- |
| Land bei der Registrierung vorausfüllen | Betrifft nur Standorte mit der optionalen Funktion `country` (`features.country`) |
| Ort im Aktivitätsprotokoll anzeigen | Fügt den Anmeldedatensätzen eine Spalte Land / Stadt hinzu |
| Blockiert die Anmeldung nicht | Eine fehlgeschlagene Abfrage ist einfach leer; eine kaputte Datenbank sperrt niemanden aus |

**Es ändert das Länderfeld des Kontos nicht** — Nutzer können es weiterhin manuell ändern; die Vorausfüllung ist nur Komfort.

## Fallstricke

- **Haltet die Datenbank aktuell**. GeoLite2 wird wöchentlich aktualisiert; lässt man sie liegen, driftet die stadtgenaue Ortung nach einem halben Jahr. Schreibt einen Cron-Job, der sie monatlich zieht.
- **Hinter einer CDN sind alle IPs die der CDN**. Steht Cloudflare davor, müsst ihr `real_ip_header CF-Connecting-IP` setzen, sonst erscheinen alle Besucher am Cloudflare-Standort.
- **IPv6**: Die mmdb unterstützt es, aber die Spalte `ip_address` der Log-Tabelle ist `varchar(45)` — ändert sie nicht auf 15.
- **Datenschutz**: Die IP-basierte Ortung gilt in manchen Rechtsräumen als personenbezogene Daten; erwähnt das in der Datenschutzerklärung.

## Checkliste

- [ ] `composer require geoip2/geoip2:^3.4` ausgeführt
- [ ] `data/GeoLite2-City.mmdb` existiert und ist nicht 0 Byte groß
- [ ] `/special/geoip` zeigt „Bereit"
- [ ] Die CDN reicht die echte IP durch
- [ ] Es gibt eine Möglichkeit, die Datenbank regelmäßig zu aktualisieren
