<h1>GeoIP</h1>

Ermittelt Land und Ort anhand der IP, an zwei Stellen verwendet: Vorfüllen des Landes auf der Registrierungsseite (erfordert die `country`-Funktion) und Anzeige des Anmeldeorts im Aktivitätslog.

**Die Abhängigkeit und die Datenbank sind nicht im Release-Paket enthalten** — ihr müsst sie selbst installieren. Ohne sie degradiert die Funktion still; die Seiten funktionieren normal.

## Drei Schritte

```bash
# 1. 装库（别装 2.x，names 为 null 时会 fatal）
composer require geoip2/geoip2:^3.4

# 2. 下 mmdb（要 MaxMind 账号，GeoLite2 免费）
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

# 3. 看状态
# 管理员打开 /special/geoip
```

Das Plugin ist standardmäßig in `enabled`. Legt die mmdb in `data/` ab, **nicht in `public/`**.

## Degradationsverhalten

| Situation | Verhalten |
| --- | --- |
| Plugin nicht aktiviert | kein Vorfüllen; der Log zeigt „unbekannter Ort“ |
| `geoip2` nicht installiert | wie oben; `/special/geoip` zeigt die fehlende Bibliothek |
| mmdb fehlt / beschädigt | wie oben; `[GeoIP]` im Log |
| Intranet / lokale IP | „lokal“ oder „unbekannter Ort“ |

**Registrierung und Anmeldung sind nicht betroffen**; es fehlt nur eine Bequemlichkeitsfunktion.

## Details

Abhängigkeitsversionen, mmdb-Updates, echte IPs hinter einem CDN, Hinweise zur Privatsphäre: siehe [offizielles Plugin / GeoIP](plugins/geoip.nomen).
