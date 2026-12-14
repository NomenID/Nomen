<h1>Geplande taken</h1>

Eén crontab-regel op de server roept elke minuut de core aan; wat er werkelijk draait, wordt bepaald door het interval dat elke taak voor zichzelf declareert.

## Instellen

Voeg een regel toe aan crontab en vervang het pad door de site-root:

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

BT-paneel: Geplande taken → Shell-script → één keer per minuut, opdracht `php /www/wwwroot/.../bin/nomen schedule run`. De in het paneel gekozene PHP-versie moet overeenkomen met die van de site; als de opdracht `php` niet in het PATH staat, schrijf dan het volledige pad (`/www/server/php/83/bin/php`).

Na het instellen een minuut wachten — in het beheerscherm, "Instellingen → Geplande taken", is de heartbeat-tijd te zien; als het niet heeft gedraaid, toont het wanneer de laatste heartbeat was.

## Wat gebeurt er zonder instellen

De site blijft gewoon werken. Zonder cron draaien taken niet op tijd: de sitemap van Pages valt terug op berekening bij de aanvraag, en door plugins geregistreerde taken vereisen dat de site-eigenaar in het beheerscherm op "Nu uitvoeren" klikt. Functionaliteit verdwijnt niet zonder cron — ze wordt alleen verouderd.

## Waar taken vandaan komen

- Core: `core.tick`, één keer per minuut, doet zelf niets — zijn `last_run_at` is het gezondheidssignaal voor cron.
- Core: `update.check` wordt elk uur aangeroepen, maar of er werkelijk wordt gecontroleerd, bepaalt `config/autoupdate.php` (`interval` / `check_at`) in [Automatische updates](auto-update.nomen); met de beheerschakelaar uit wordt er alleen gecontroleerd, niet geïnstalleerd.
- Plugins: registreren een `schedule.tasks`-hook; zie [Hook-referentie](../hooks/index.nomen).

Taak-id's bevatten punten (`pages.sitemap`); bij dezelfde id geldt de eerst geregistreerde, en core-taken kunnen niet door plugins worden verdrongen.

## Status bekijken / handmatig uitvoeren

```bash
php bin/nomen schedule list
```

Het vermeldt het interval van elke taak, de laatste / volgende uitvoeringstijd, het aantal fouten en de toe te voegen crontab-regel. Het beheerscherm "Instellingen → Geplande taken" toont dezelfde gegevens; "Nu uitvoeren" zet de taak alleen in de wachtrij voor de volgende heartbeat — het voert de taak niet uit binnen de webaanvraag.

## Gedrag

- Voordat het draait, neemt het een slotregel in `scheduled_tasks`, maximaal 10 minuten vastgehouden; als er twee processen in dezelfde minuut starten, voert er maar één uit.
- Eén `schedule run` draait maximaal 45 seconden; resterende taken wachten op de volgende minuut (`NOMEN_SCHEDULE_BUDGET` is aanpasbaar).
- Een mislukte taak registreert alleen `last_error` en het aantal fouten — hij wordt niet automatisch uitgeschakeld en laat de site geen fout vertonen.
- Gemiste taken worden niet ingehaald: na een dag stilstand draait een taak één keer en rekent dan opnieuw af volgens het eigen interval.
- `daily_at` wordt berekend in de PHP-tijdzone (`date_default_timezone_get()`), niet in UTC.

## De tabel

`scheduled_tasks`, aangemaakt door `php bin/nomen upgrade`. De tijdkolommen zijn Unix-tijdstempels. Om een taak tijdelijk te stoppen, zet je zijn `next_run_at` ver in de toekomst (zeg een jaar) — de heartbeat vult alleen ontbrekende rijen in en verandert deze waarde niet; als je de hele rij verwijderd, maakt de volgende heartbeat hem opnieuw aan, behandeld als "nu vervallen".

## Relatie met de e-mailwachtrij

Retries van notificatie-e-mails verlopen nog steeds via het residente proces `scripts/mail-drain.php` (zie de sectie "E-mail" van [de installatiedocumentatie](../install.nomen)), niet via deze planner.
