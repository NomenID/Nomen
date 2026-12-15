<h1>Logs und Überwachung</h1>

Wenn etwas schiefgeht, sind Logs am wertvollsten. Die Logs von Nomen gibt es in drei Ebenen: nginx, PHP-FPM und die Anwendung.

## Wo sie liegen

| Log | Speicherort (BT-Panel) | Inhalt |
| --- | --- | --- |
| nginx-Zugriff | `/www/wwwlogs/<domain>.log` | Pro Anfrage: IP, UA, Statuscode, Dauer |
| nginx-Fehler | `/www/wwwlogs/<domain>.error.log` | Upstream-Timeouts, PHP-Abstürze |
| PHP-FPM | Derselbe (`error_log` verweist darauf) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Anwendung | Derselbe | Ausgabe von `error_log()` |

Ohne BT-Panel: Schauen Sie in `php.ini` auf `error_log` sowie auf die `access_log` / `error_log`-Direktiven von nginx.

## Präfix-Konventionen

| Präfix | Quelle | Handlungsbedarf? |
| --- | --- | --- |
| `[nomen]` | Kernfehler; 500er haben eine 8-stellige Kennung | Ja |
| `[Plugins]` | Fehler beim Laden von Plugins / Registrieren von Hooks | Ja |
| `[SECURITY]` | Dinge wie ein nicht gesetztes pepper | **Unbedingt** |
| `[Session]` / `[redis]` / `[cache]` | Backend-Fallbacks | Gelegentlich |
| `[GeoIP]` | Fehlende Bibliothek / Parsing-Fehler | Ignorieren |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <Domain>.error.log | tail -30
```

## Fehler eines Nutzers nachschlagen

Der Nutzer gibt dir eine 8-stellige Kennung (diejenige, die auf der Seite angezeigt wird):

```bash
grep '3f9a1c7e' <Domain>.error.log
```

Kennungen gibt es nur bei Fehlern über 500; 4xx erzeugt keine (das ist eine normale Ablehnung).

Keine Kennung? Dann einen Zeitpunkt plus die Seitenadresse angeben:

```bash
grep 'GET /admin/users' <Domain>.log | tail -20
grep '07:5[0-9]' <Domain>.error.log | tail -20
```

## Was das Zugriffslog zeigt

```bash
# 5xx-Anfragen von heute
awk '$9 >= 500' <Domain>.log | tail -20

# IP mit den meisten Anfragen
awk '{print $1}' <Domain>.log | sort | uniq -c | sort -rn | head

# Langsamste Anfragen ($request_time ist die letzte Spalte, Format siehe dein log_format)
awk '{print $NF, $7}' <Domain>.log | sort -rn | head
```

**Achtung bei nginx' log\_format**: Das Standardformat enthält keine Dauer; füge `$request_time` selbst im vhost hinzu.

## Was man von Logs nicht erwarten sollte

- **Das PHP-Fehlerlog kann aus sein**: Mit `display_errors=Off` und `log_errors=Off` wird nichts geschrieben. Prüfe mit `php -i | grep log_errors`.
- **CLI- und FPM-Logs sind nicht derselbe Ort**: Fehler von `php bin/nomen` gehen nach stderr, nicht in die nginx-Logs.
- **`error_log()` schreibt in das error\_log von PHP**, nicht in eine eigene Datei der Anwendung. Zur Trennung benutze `error_log($msg, 3, '/path')`.

## Überwachung

Wenn externe Sonden reichen, installiere keinen Haufen Agenten. Mindestens empfohlen:

1. **HTTP-Sonde**: Eine Adresse abfragen, die wirklich PHP rendert (`/special/version`), einmal pro Minute, Alarm nach 3 Fehlschlägen in Folge.
1. **Festplatte**: Alarm über 85 %.
1. **Zertifikate**: Alarm 14 Tage vor Ablauf.
1. **Backups**: Alarm, wenn eine Datei länger als 26 Stunden nicht aktualisiert wurde.

Wenn du Uptime Kuma selbst hostest, liegen die Heartbeat-Daten in MySQL (nicht in SQLite). Abfrage des letzten Status:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

Bei Ausfällen zuerst die **Zeitlinie** ansehen (wann, welche Sites, welcher Grund) — zuverlässiger als ständiges eigenes Abtasten.

## Aufbewahrung und Privatsphäre

- Zugriffslogs enthalten IPs und UAs — persönliche Daten; trage die Aufbewahrungsdauer in die Datenschutzerklärung ein.
- **Logge keine Tokens, Passwörter oder E-Mail-Codes**. Nach dem Debuggen daran denken, die `error_log`-Zeile zu entfernen.
- Komprimierte Logs 14 Tage aufzubewahren reicht, um aktuelle Probleme zu finden; langfristige Trends sieht man in der Überwachung, nicht in Logs.

## Checkliste

- [ ] `log_errors` ist aktiviert und Fehler haben einen Platz
- [ ] Log-Rotation ist konfiguriert und `logrotate -d` wurde trocken ausgeführt
- [ ] 500-Kennungen sind in den Logs zu finden
- [ ] Es gibt eine HTTP-Sonde, die eine dynamische Seite abfragt
- [ ] Keine sensiblen Werte in den Logs
