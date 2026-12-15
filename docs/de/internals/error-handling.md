<h1>Fehlerbehandlung</h1>

Es gibt nur ein Prinzip: **der Schritt, der den Fehler meldet, darf selbst nicht noch einmal explodieren**. Deshalb liest die Fehlerseite kein Sprachpaket, keinen Skin und keine Datenbank — wenn eine dieser drei Komponenten kaputt ist, siehst du immer noch einen verständlichen Satz statt eines weißen Bildschirms.

## Die Fehlerseite

`src/ErrorPage.php` ist für alle Ausgänge zuständig:

| Einstieg | Auslöser |
| --- | --- |
| `Response::error($code, $message)` | Der Controller meldet selbst einen Fehler |
| `set_exception_handler` | Nicht abgefangene Ausnahme |
| `register_shutdown_function` | Echter fataler Fehler (Speicher erschöpft, Parse-Fehler) |

Zuerst verwirft es das halb gerenderte HTML aus dem Puffer komplett und rendert dann, daher gibt es kein „Seite halb gerendert + roter Textblock darunter".

`Response::error()` unterstützt diese Codes: `400` `403` `404` `405` `429` `500` `503`. Aus Plugins einfach direkt aufrufen:

```php
Response::error(404);                                  // Am häufigsten: nicht verraten, ob dieser Eintrag existiert
Response::error(403, 'You cannot edit this page.');    // ausdrückliche Ablehnung
```

**Unbefugter Zugriff: immer 404, nicht 403**: 403 bestätigt „dieser Datensatz existiert" und kann zum Ausprobieren missbraucht werden.

## Die 500-Nummer

Ab 500 wird eine 8-stellige Hexadezimalnummer erzeugt, die sowohl ins Fehlerprotokoll als auch auf die Seite geschrieben wird:

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Lass dir diese Nummer vom Benutzer melden; `grep 3f9a1c7e` findet genau diesen Vorfall. 4xx erzeugt keine Nummer (das sind normale Ablehnungen, keine Störungen).

## APP\_DEBUG

Steht in `.env` `APP_DEBUG=1`, zeigt die 500-Seite Ausnahmetyp, Meldung, Datei und Zeilennummer sowie den Aufrufstapel; ausgeschaltet wird nur die Nummer angezeigt.

**Im Produktivbetrieb niemals einschalten.** Es legt Dateipfade und die interne Struktur offen. Fürs lokale Debuggen praktisch; vor der Auslieferung einmal prüfen:

```bash
grep -i '^APP_DEBUG' .env    # In der Produktion sollte diese Zeile fehlen oder =0 sein
```

## Protokollierung

Alles läuft über `error_log()` ins Fehlerprotokoll von PHP-FPM (bei BaoTa: `/www/wwwlogs/<Domain>.error.log`). Mit Präfix in eckigen Klammern, damit grep einfach ist:

| Präfix | Quelle |
| --- | --- |
| `[nomen]` | Fehler des Kerns |
| `[Plugins]` | Plugin-Laden, Hook-Registrierung |
| `[SECURITY]` | Konfigurationsprobleme wie nicht gesetztes pepper |
| `[Session]` / `[redis]` | Fallback des Sitzungs-Backends |

Zum Debuggen in Plugins genauso schreiben:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**Keine Benutzerdaten ins Protokoll schreiben**: keine E-Mails, keine über die IP hinausgehende Privatsphäre, keine Tokens und keine Passwort-Hashes. Protokolle werden von Betreibern gesehen, gesichert und weitergegeben.

## Häufige Fehlercodes

| Code | Wann verwenden |
| --- | --- |
| 400 | Parameter ungültig (kein fehlendes CSRF — das folgt der selbst festgelegten 419/403-Semantik) |
| 403 | Man weiß genau, wer anfragt, aber er hat keine Berechtigung |
| 404 | Die Ressource existiert nicht, oder man will nicht verraten, ob sie existiert |
| 405 | Falsche Methode (GET-Endpoint per POST aufgerufen) |
| 429 | Rate-Limit (der Antwort-Header trägt `Retry-After`) |
| 500 | Problem im Code / in der Konfiguration |
| 503 | Wartung, Abhängigkeit nicht verfügbar |

## Weißer Bildschirm / halbe Seite

| Symptom | Was zuerst prüfen |
| --- | --- |
| Komplett weiß, keine Ausgabe | Der fatale PHP-Fehler wurde vom Shutdown-Handler abgefangen, aber im Protokoll sollte ein `[nomen] [xxxx]` stehen |
| Halbe Seite, dann bricht es ab | Im Template wurde eine nicht existierende Datei per `require` geladen, oder `exit` hat vorzeitig beendet |
| 500, aber kein `[nomen]` im Protokoll | Möglicherweise ein Fehler auf nginx-/php-fpm-Ebene (502, Verbindung abgelehnt), nicht PHP |
| Chinesische Zeichen werden zu Fragezeichen | Die Datenbankverbindung ist nicht auf utf8mb4 gestellt, oder die Datei selbst ist nicht UTF-8 |

`php -l` prüft nur die Syntax; Laufzeitfehler (Aufruf nicht existierender Methoden, Typkonflikte) hängen am Protokoll. PHP 8 ist bei Typen sehr streng, Absicherungen wie `$x ?? ''` müssen da sein, wo sie nötig sind.

## Die Fehlerseite anpassen

Stil und Texte von `ErrorPage` sind eingebaut und **laufen nicht über den Skin** (sie werden auch angezeigt, wenn der Skin kaputt ist). Ändern lässt sich das nur in `src/ErrorPage.php` — in einem öffentlich veröffentlichten Projekt nicht empfehlenswert, da Upgrades es überschreiben. Für echte Anpassung ändert man die statischen Strings dort; keine Datenbank anbinden.

## Checkliste

- [ ] `APP_DEBUG` im Produktivbetrieb ausgeschaltet
- [ ] Neue `Response::error()`-Aufrufe verwenden passende Codes (nicht alles 500)
- [ ] Unbefugter Zugriff gibt 404 zurück
- [ ] Die 500-Nummer ist im Protokoll auffindbar
- [ ] Keine Passwörter, Tokens oder privaten Schlüssel im Protokoll
