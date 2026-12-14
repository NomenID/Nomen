<h1>Foutafhandeling</h1>

Er geldt maar één principe: **de foutmelding zelf mag nooit meer crashen**. Daarom leest de foutpagina geen taalpakket, geen skin en geen database — als een van deze drie stuk is, zie je nog steeds een leesbare zin in plaats van een wit scherm.

## Foutpagina

`src/ErrorPage.php` verzorgt alle uitgangen:

| Ingang | Trigger |
| --- | --- |
| `Response::error($code, $message)` | Controller meldt zelf een fout |
| `set_exception_handler` | Niet-afgevangen uitzondering |
| `register_shutdown_function` | Echte fatale fout (geheugen uitgeput, parsefout) |

Het gooit eerst alle halve HTML in de buffer weg en rendert dan pas, dus je krijgt nooit "pagina half gerenderd + daaronder rode tekst".

`Response::error()` ondersteunt deze codes: `400` `403` `404` `405` `429` `500` `503`. Roep het gewoon aan vanuit een plugin:

```php
Response::error(404);                                  // 最常用：不告诉对方这条存不存在
Response::error(403, 'You cannot edit this page.');    // 明确拒绝
```

**Toegang buiten je rechten is altijd 404, niet 403**: 403 bevestigt dat "dit record bestaat", en kan worden gebruikt om te sonderen.

## Nummer voor 500

Bij 500 en hoger wordt een 8-cijferig hexadecimaal nummer gegenereerd, dat zowel in het foutlogboek als op de pagina terechtkomt:

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Laat de gebruiker dit nummer aan jou doorgeven; met `grep 3f9a1c7e` kun je die ene keer terugvinden. 4xx genereert geen nummer (dat is een normale weigering, geen storing).

## APP\_DEBUG

Wanneer `APP_DEBUG=1` in `.env` staat, toont de 500-pagina het uitzonderingstype, het bericht, het regelnummer in het bestand en de call stack; uitgeschakeld toont hij alleen het nummer.

**Nooit aanzetten in productie.** Het stelt bestandspaden en interne structuur bloot. Lokaal debuggen is er prettig mee, maar controleer vóór oplevering:

```bash
grep -i '^APP_DEBUG' .env    # 线上应该没有这一行，或者 =0
```

## Logboek

Alles loopt via `error_log()` en wordt geschreven naar het foutlogboek van PHP-FPM (bij 宝塔 is dat `/www/wwwlogs/<域名>.error.log`). Met een prefix tussen vierkante haken, handig voor grep:

| Prefix | Bron |
| --- | --- |
| `[nomen]` | Kernfout |
| `[Plugins]` | Plugin laden, hook registreren |
| `[SECURITY]` | Configuratieproblemen zoals pepper niet ingesteld |
| `[Session]` / `[redis]` | Fallback van de sessie-backend |

Schrijf je debug in een plugin ook op deze manier:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**Schrijf geen gebruikersgegevens naar het logboek**: e-mail, privacy naast IP, tokens en wachtwoordhashes allemaal niet. Logs worden door beheerders gezien, worden geback-upt en kunnen worden rondgestuurd.

## Veelvoorkomende foutcodes

| Code | Wanneer gebruiken |
| --- | --- |
| 400 | Parameters ongeldig (niet het ontbreken van CSRF; dat heeft zijn eigen 419/403-semantiek) |
| 403 | Duidelijk wie de tegenpartij is, maar geen rechten |
| 404 | Resource bestaat niet, of je wilt niet laten weten of die bestaat |
| 405 | Verkeerde methode (GET-interface met POST aangeroepen) |
| 429 | Rate limiting (responsheader met `Retry-After`) |
| 500 | Probleem met code/configuratie |
| 503 | In onderhoud, afhankelijkheid niet beschikbaar |

## Wit scherm / halve pagina

| Symptoom | Waar eerst naar kijken |
| --- | --- |
| Helemaal wit, geen enkele output | Fatale PHP-fout is door shutdown opgevangen, maar er hoort `[nomen] [xxxx]` in het logboek te staan |
| Halve pagina + daarna afgebroken | De template `require`t een niet-bestaand bestand, of `exit` beëindigt het script vroegtijdig |
| 500 maar geen `[nomen]` in het logboek | Mogelijk een fout op nginx / php-fpm-niveau (502, verbinding geweigerd), niet PHP |
| Tekens worden allemaal vraagtekens | De databaseverbinding heeft geen utf8mb4, of het bestand zelf is geen UTF-8 |

`php -l` controleert alleen de syntax; runtimefouten (een niet-bestaande methode aanroepen, type mismatch) moet je via het logboek opsporen. PHP 8 is streng op types, dus een fallback als `$x ?? ''` moet er staan waar dat nodig is.

## Aanpassen van de foutpagina

De stijl en tekst van `ErrorPage` zijn ingebouwd en gaan **niet via de skin** (hij wordt ook getoond als de skin kapot is). Wil je het veranderen, dan kan dat alleen in `src/ErrorPage.php` — in publiek uitgebrachte projecten is dat af te raden, want een upgrade overschrijft het. Voor echte branding pas je de statische strings daar aan; koppel geen database aan.

## Controlelijst

- [ ] `APP_DEBUG` staat uit in productie
- [ ] Nieuwe `Response::error()` gebruikt een passende code (niet overal 500)
- [ ] Toegang buiten je rechten geeft 404
- [ ] Het 500-nummer is terug te vinden in het logboek
- [ ] Geen wachtwoorden, tokens of privésleutels in het logboek
