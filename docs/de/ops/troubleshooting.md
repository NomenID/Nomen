<h1>Fehlerbehebung</h1>

Nach Symptom vorgehen. Jeder Eintrag nennt „was man zuerst prüft" und „wie man es bestätigt" – nicht sofort neu starten.

## Site lässt sich nicht öffnen

Zuerst klären, ob es die **Netzwerkebene** oder die **Anwendungsebene** betrifft.

```bash
# 1. Ist TCP erreichbar? (je einen Test für HTTP-Port und SSH-Port)
nc -zv example.com 443
nc -zv example.com 22

# 2. Antwortet HTTP? (GET verwenden, nicht HEAD)
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Ergebnis | Einschätzung |
| --- | --- |
| TCP nicht erreichbar | Sache der Maschine oder des Netzwerks, nicht von Nomen |
| TCP erreichbar, HTTP antwortet nicht | Anwendungsebene blockiert: PHP-FPM ausgelastet, Datenbank nicht erreichbar |
| HTTP antwortet, aber 5xx | Fehlerprotokoll ansehen, siehe unten „500" |

**TCP erreichbar, aber SSH-Anmeldung hängt**: Die Maschine ist womöglich voll ausgelastet (keine CPU mehr übrig, selbst sshd antwortet nicht mehr). Nicht erneut versuchen; alle ein bis zwei Minuten nachsehen und parallel den Zugang über das Panel / die Konsole vorbereiten.

## 500

1. Auf der Seite steht eine 8-stellige Kennung (`[3f9a1c7e]`) – sie mit `grep` suchen.
1. Im Protokoll stehen Ausnahmetyp, Datei und Zeilennummer.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Häufige Ursachen:

| Im Protokoll sichtbar | Ursache |
| --- | --- |
| `SQLSTATE` | Datenbank nicht erreichbar / Datenbank fehlt / Berechtigungen |
| `Class "..." not found` | Autoload-Präfix und Namespace des Plugins passen nicht zusammen |
| `Undefined variable` / Methodenaufruf auf `null` | Template-Variablen fehlen (am häufigsten bei Skin-Übernahmen) |
| `Allowed memory size exhausted` | Zu wenig Speicher – prüfen, ob eine Abfrage zu viel lädt |

Temporär detaillierte Fehler aktivieren: in `.env` `APP_DEBUG=1` setzen und **nach der Prüfung sofort wieder auf 0**.

## 404

| Symptom | Ursache |
| --- | --- |
| Nur die Startseite öffnet, alles andere 404 | In nginx fehlt `try_files` |
| Verzeichnis-Adressen (`/w/`) 404 | In `try_files` fehlt `$uri/` |
| Plugin-Seiten 404 | Plugin nicht aktiviert oder Route nicht registriert (Status mit `plugins list` prüfen) |
| `/special/*` 404 | Slug falsch geschrieben oder Plugin nicht geladen |
| Seite hat Inhalt, Status aber 404 | Die Regeln für sensible Dateien des Panels blockieren nach Endung – die Blockregeln von nginx prüfen |
| Dienst läuft, Test ergibt aber 404 | Mit `curl -I` (HEAD) getestet: Die Route registriert nur GET, HEAD ergibt immer 404. Zum Prüfen `curl -s -o /dev/null -w '%{http_code}'` verwenden; `-I` nur für die Cache-Header statischer Ressourcen |

## Plugin-Styles / -Skripte komplett verschwunden

Symptom: Die Seite öffnet, aber CSS und JS des Plugins werden nicht geladen (Icons verrutschen, Interaktionen funktionieren nicht).

Ursache: Im vhost gibt es einen Regex-Block wie `location ~ .*\.(js|css)?$`, der vor PHP auf der Platte nach `/plugin-assets/xxx.css` sucht; wird nichts gefunden, gibt es 404.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

Der Präfix-Match `^~` hat Vorrang vor Regex. Nach dem Hinzufügen `nginx -t` und dann `reload`.

## Ständig 302 auf /activate

Das Konto hat keine verifizierte E-Mail-Adresse.

- Selbst registriert: Aktivierungsmail abrufen oder erneut senden.
- E-Mail geändert, aber nicht verifiziert: Der Eintrag in `user_emails` hat `verified = 0`.
- Kinderkonto: Die Bestätigung durch die Eltern (`consent_at`) zählt ebenfalls als durchgegangen – `family_members` prüfen.

## Ständig 302 auf /recovery/secure

Das Konto ist im „Wiederherstellungsmodus" (die Sicherheitsreparatur wurde nicht abgeschlossen).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

Sobald der Wiederherstellungsablauf durchgelaufen ist (`status = completed`), wird er aufgehoben. Hängt es, prüfen, ob der Token verbraucht wurde, ohne dass der Ablauf fertig wurde.

## Anmeldung schlägt fehl

| Symptom | Ursache |
| --- | --- |
| Passwort korrekt, Fehler wird gemeldet | Der Pepper wurde geändert (Datenbank und `installed.php` gehören nicht zusammen) |
| Passwort korrekt, ständig zurück zur Anmeldeseite | Cookies gelöscht, `session_name` geändert, Cross-Domain |
| Zweiter Faktor korrekt, springt trotzdem zurück | `two_factor_pending_ttl` zu kurz oder Sitzungsspeicher nicht beschreibbar |
| Admin kommt nicht ins Backend | `users.role` ist nicht `admin`; `php bin/nomen user:promote <Benutzername>` |
| Alle fünf Verfahren deaktiviert | `php bin/nomen auth:reset` |

## E-Mails kommen nicht an

1. Ist `smtp.host` leer? (Leer = es wird nichts versendet, und die **Seite meldet trotzdem Erfolg**).
1. Im Fehlerprotokoll nach `SMTP` suchen.
1. Auf der Kommandozeile einzeln testen: `swaks ...` (siehe [SMTP](../integrate/smtp.nomen)).
1. Spam-Ordner des Empfängers: SPF / DKIM / DMARC prüfen.

## Inhalt geändert, aber die Seite zeigt noch den alten Stand

In dieser Reihenfolge vorgehen:

1. **PHP-Ebene**: opcache aktiv und Zeitstempelprüfung deaktiviert → PHP-FPM neu laden.
1. **Cache**: `data/cache/` oder Redis (Versionsseite 60 Sekunden, Update-Prüfung 30 Minuten).
1. **CDN**: mit `curl -skI -A 'Mozilla/5.0' <url>` den `cf-cache-status` ansehen. `HIT` heißt gecacht – ein nutzloses `?v=1` anhängen, um es zu umgehen und zu prüfen.
1. **Browser**: hart neu laden (Strg+F5).

Nach Änderungen an statischen Ressourcen (CSS/JS) das `?v=` wechseln, sonst holen weder Browser noch CDN die neue Version.

## Upload schlägt fehl

| Symptom | Ursache |
| --- | --- |
| Erfolg gemeldet, Datei aber unverändert | `public/assets/...` nicht beschreibbar (Besitzer ist nicht `www`) |
| 413 | `client_max_body_size` von nginx zu klein |
| Nur Avatare schlagen fehl | GD / fileinfo fehlt; der Upload wird automatisch auf „Link angeben" herabgestuft |
| Upload von Nachweisen schlägt fehl | Limit: 1 MB pro Bild, höchstens 5 Bilder |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## Plötzlich sehr langsam

```bash
uptime                 # Last
free -m                # Speicher
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # Wer den Speicher belegt
```

| Kennzahl | Normal | Kritisch |
| --- | --- | --- |
| `full avg300` von `pressure/memory` | \< 5 | \> 10 |
| `full avg300` von `pressure/io` | \< 10 | \> 20 |
| `si` / `so` des Swap | 0 | dauerhaft ungleich 0 |

**Speicher nicht über die Summe von used oder RSS aus `free` beurteilen**: Gemeinsame Seiten werden doppelt gezählt. Für die tatsächliche Belegung die `Pss`-Werte aus `/proc/*/smaps_rollup` aufsummieren.

## Festplatte voll

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Erst einteilen, dann löschen: einmaliger Müll (alte Protokolle, alte Backups), wachsende Caches (Protokolle, temporäre Dateien), echte Daten. **Keine Vollprüfung an GB-großen Dateien durchführen** – auf langsamen Platten dauert das sehr lange.

Nicht konfigurierte Log-Rotation ist der häufigste Grund für „die Platte füllt sich langsam".

## Grundreihenfolge der Fehlersuche

1. **Nur lesen**: Protokolle, Statuscodes, `df`/`free`/`uptime`.
1. **Bestätigen**: Lässt es sich reproduzieren, sind alle betroffen?
1. **Minimale Änderung**: erst ein reload versuchen, dann einen Neustart in Betracht ziehen.
1. **Rollback-Plan**: vor dem Eingriff überlegen, wie man zurückkommt.

„Ich schätze, es stürzt gleich ab" ist kein Grund, eigenmächtig zu handeln – wer Dienste stoppen, Konfiguration ändern oder Daten verschieben will, sagt zuerst klar, was geändert wird, warum und wie zurückgerollt wird.
