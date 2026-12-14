<h1>Geplante Aufgaben</h1>

Eine crontab-Zeile auf dem Server ruft den Core jede Minute auf; was tatsächlich läuft, entscheidet das Intervall, das jede Aufgabe für sich selbst deklariert.

## Einrichtung

Fügen Sie crontab eine Zeile hinzu und ersetzen Sie den Pfad durch das Site-Verzeichnis:

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

BT-Panel: Geplante Aufgaben → Shell-Skript → einmal pro Minute, Befehl `php /www/wwwroot/.../bin/nomen schedule run`. Die im Panel gewählte PHP-Version muss mit der Site übereinstimmen; wenn der Befehl `php` nicht im PATH steht, den vollständigen Pfad angeben (`/www/server/php/83/bin/php`).

Nach der Einrichtung eine Minute warten — im Admin unter „Einstellungen → Geplante Aufgaben“ ist die Heartbeat-Zeit sichtbar; wenn nichts läuft, wird angezeigt, wann der letzte Heartbeat war.

## Was passiert ohne Einrichtung

Die Site funktioniert normal weiter. Ohne cron laufen Aufgaben nicht nach Plan: Pages' sitemap fällt zurück auf Berechnung bei Anfrage, und plugin-registrierte Aufgaben verlangen, dass der Site-Inhaber im Admin „Jetzt ausführen“ anklickt. Funktionen verschwinden ohne cron nicht — sie werden nur veraltet.

## Woher die Aufgaben kommen

- Core: `core.tick`, einmal pro Minute, macht selbst nichts — sein `last_run_at` ist das Health-Signal für cron.
- Core: `update.check` wird stündlich aufgerufen, aber ob tatsächlich geprüft wird, entscheidet `config/autoupdate.php` (`interval` / `check_at`) in [Automatische Updates](auto-update.nomen); bei ausgeschaltetem Admin-Schalter wird nur geprüft, nicht installiert.
- Plugins: registrieren einen `schedule.tasks`-Hook; siehe [Hook-Referenz](../hooks/index.nomen).

Aufgaben-IDs enthalten Punkte (`pages.sitemap`); bei gleicher ID gewinnt der zuerst Registrierte, und Core-Aufgaben lassen sich nicht von Plugins verdrängen.

## Status ansehen / manuell ausführen

```bash
php bin/nomen schedule list
```

Listet Intervall, letzte / nächste Ausführungszeit, Fehlerzahl und die hinzuzufügende crontab-Zeile jeder Aufgabe auf. Im Admin zeigt „Einstellungen → Geplante Aufgaben“ dieselben Daten; „Jetzt ausführen“ stellt die Aufgabe nur für den nächsten Heartbeat in die Warteschlange — sie läuft nicht innerhalb der Web-Anfrage.

## Verhalten

- Vor dem Laufen nimmt es eine Lock-Zeile in `scheduled_tasks`, höchstens 10 Minuten lang; starten zwei Prozesse in derselben Minute, führt nur einer aus.
- Ein `schedule run` läuft höchstens 45 Sekunden; restliche Aufgaben warten auf die nächste Minute (`NOMEN_SCHEDULE_BUDGET` ist anpassbar).
- Eine fehlgeschlagene Aufgabe protokolliert nur `last_error` und die Fehlerzahl — sie wird nicht automatisch deaktiviert und lässt die Site nicht fehlschlagen.
- Verpasste Aufgaben werden nicht nachgeholt: nach einem Tag Ausfall läuft eine Aufgabe einmal und stellt dann ihren Timer nach eigenem Intervall neu.
- `daily_at` wird in der PHP-Zeitzone berechnet (`date_default_timezone_get()`), nicht UTC.

## Die Tabelle

`scheduled_tasks`, erstellt von `php bin/nomen upgrade`. Die Zeit-Spalten sind Unix-Zeitstempel. Um eine Aufgabe vorübergehend zu stoppen, `next_run_at` weit in die Zukunft setzen (z. B. ein Jahr) — der Heartbeat füllt nur fehlende Zeilen auf und ändert diesen Wert nicht; wird die ganze Zeile gelöscht, erstellt der nächste Heartbeat sie neu, behandelt als „jetzt fällig“.

## Beziehung zur Mail-Warteschlange

E-Mail-Retries für Benachrichtigungen laufen weiterhin über den `scripts/mail-drain.php`-Dauerprozess (siehe Abschnitt „Mail“ in [der Installationsdokumentation](../install.nomen)), nicht über diesen Scheduler.
