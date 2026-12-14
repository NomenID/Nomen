<h1>Problemen oplossen</h1>

Zoek op symptoom. Elke regel geeft aan «waar je eerst naar kijkt» en «hoe je het bevestigt» — niet meteen opnieuw opstarten.

## De site is niet bereikbaar

Eerst bepalen of het de **netwerklaag** of de **toepassingslaag** is.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Resultaat | Oordeel |
| --- | --- |
| TCP werkt nergens | Het is een kwestie van de machine of het netwerk, niet van Nomen |
| TCP werkt, HTTP reageert niet | De toepassingslaag zit verstopt: PHP-FPM is vol, database niet bereikbaar |
| HTTP reageert maar met 5xx | Bekijk de foutlogboeken, zie «500» hieronder |

**TCP werkt maar SSH-authenticatie blijft hangen**: de machine kan overbelast zijn (de CPU is niet meer te krijgen, zelfs sshd kan niet reageren). Niet opnieuw proberen; kijk elke minuut of twee, en bereid intussen voor om via het paneel / de console binnen te komen.

## 500

1. Er staat een 8-cijferige code op de pagina (`[3f9a1c7e]`), `grep` die.
1. In de logboeken staan het uitzonderingstype, het bestand en het regelnummer.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Veelvoorkomende oorzaken:

| Wat je in het logboek ziet | Oorzaak |
| --- | --- |
| `SQLSTATE` | Database niet bereikbaar / database bestaat niet / rechten |
| `Class "..." not found` | Het autoload-voorvoegsel van de plugin en de namespace komen niet overeen |
| `Undefined variable` / methode aanroepen op `null` | Er ontbreekt een templatevariabele (gebeurt het makkelijkst bij een skin-override) |
| `Allowed memory size exhausted` | Niet genoeg geheugen; kijk of een query te veel ophaalt |

Tijdelijk gedetailleerde foutmeldingen aanzetten: `APP_DEBUG=1` in `.env`, en **meteen terugzetten naar 0 na het testen**.

## 404

| Symptoom | Oorzaak |
| --- | --- |
| Alleen de startpagina werkt, al het andere is 404 | nginx mist `try_files` |
| Adres van een directory (`/w/`) is 404 | `try_files` mist `$uri/` |
| Pluginpagina is 404 | Plugin niet ingeschakeld, of route niet geregistreerd (status via `plugins list`) |
| `/special/*` is 404 | slug verkeerd gespeld, of plugin niet geladen |
| Pagina heeft inhoud maar status 404 | De regel voor gevoelige bestanden van het paneel blokkeert op basis van de extensie; bekijk de blokkeerregels van nginx |
| Test geeft 404 terwijl de site leeft | Getest met `curl -I` (HEAD): de route registreert alleen GET, HEAD is altijd 404. Gebruik voor het verifiëren `curl -s -o /dev/null -w '%{http_code}'`; `-I` mag alleen voor de cache-headers van statische bestanden |

## Stylesheets / scripts van plugins allemaal weg

Symptoom: de pagina werkt, maar de CSS en JS van de plugin worden niet geladen (pictogrammen staan scheef, interactie werkt niet).

Oorzaak: de vhost bevat een regex-blok zoals `location ~ .*\.(js|css)?$` dat vóór PHP op de schijf naar `/plugin-assets/xxx.css` zoekt; als het het niet vindt, geeft het 404.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

De prefix-match `^~` gaat vóór regex. Na het toevoegen eerst `nginx -t` en dan `reload`.

## Altijd 302 naar /activate

Het account heeft geen enkel geverifieerd e-mailadres.

- Zelf geregistreerd: ga naar de activeringsmail, of verstuur hem opnieuw.
- E-mailadres gewijzigd maar niet geverifieerd: de rij in `user_emails` heeft `verified = 0`.
- Kinderaccount: ouderlijke bevestiging (`consent_at`) geldt ook als goedgekeurd; controleer `family_members`.

## Altijd 302 naar /recovery/secure

Het account staat in de «herstelmodus» (de beveiligingsherstelprocedure is niet afgerond).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

Het wordt opgeheven zodra de herstelprocedure is doorlopen (`status = completed`). Blijft het hangen, kijk dan of de token is verbruikt maar de procedure niet is afgerond.

## Kan niet inloggen

| Symptoom | Oorzaak |
| --- | --- |
| Wachtwoord klopt, maar melding zegt fout | De pepper is veranderd (database en `installed.php` zijn niet één geheel) |
| Wachtwoord klopt, maar het springt steeds terug naar de inlogpagina | Cookies gewist, `session_name` veranderd, cross-domein |
| Tweestapsverificatie klopt, maar springt weer terug | `two_factor_pending_ttl` is te kort, of de sessieopslag is niet beschrijfbaar |
| Beheerder kan de adminomgeving niet in | `users.role` is niet `admin`; `php bin/nomen user:promote <用户名>` |
| Alle vijf methoden uitgeschakeld | `php bin/nomen auth:reset` |

## Geen e-mails ontvangen

1. Is `smtp.host` leeg (leeg = er wordt niets verzonden, en **de pagina meldt toch succes**).
1. Zoek in de foutlogboeken naar `SMTP`.
1. Test apart vanaf de commandoregel: `swaks ...` (zie [SMTP](../integrate/smtp.nomen)).
1. Spam van de ontvanger: controleer SPF / DKIM / DMARC.

## Inhoud gewijzigd maar de pagina is nog steeds oud

Doorzoek in deze volgorde:

1. **PHP-laag**: opcache aan met timestamp-controle uit → reload PHP-FPM.
1. **Cache**: `data/cache/` of Redis (versiepagina 60 seconden, updatecontrole 30 minuten).
1. **CDN**: `curl -skI -A 'Mozilla/5.0' <url>` en kijk naar `cf-cache-status`. `HIT` betekent cache; voeg een waardeloze `?v=1` toe om het te omzeilen en te verifiëren.
1. **Browser**: harde verversing (Ctrl+F5).

Statische bestanden (CSS/JS) die gewijzigd zijn, moeten een andere `?v=` krijgen, anders halen browser én CDN de nieuwe niet op.

## Upload mislukt

| Symptoom | Oorzaak |
| --- | --- |
| Melding succes maar bestand ongewijzigd | `public/assets/...` niet beschrijfbaar (eigenaar is niet `www`) |
| 413 | `client_max_body_size` van nginx is te klein |
| Alleen de avatar mislukt | GD / fileinfo ontbreekt; upload degradeert automatisch naar «link invullen» |
| Upload van bewijsstukken mislukt | Limiet van 1 MB per stuk, maximaal 5 stuks |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## Opeens heel traag

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| Metriek | Normaal | Krap |
| --- | --- | --- |
| `full avg300` van `pressure/memory` | \< 5 | \> 10 |
| `full avg300` van `pressure/io` | \< 10 | \> 20 |
| `si` / `so` van swap | 0 | aanhoudend niet 0 |

**Beoordeel geheugen niet aan de hand van de used- of RSS-totalen van `free`**: gedeelde pagina's worden dubbel geteld. Gebruik voor het werkelijke verbruik de opgetelde `Pss` van `/proc/*/smaps_rollup`.

## Schijf vol

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Eerst categoriseren, dan pas verwijderen: eenmalig afval (oude logboeken, oude back-ups), groeiende caches (logboeken, tijdelijke bestanden), echte gegevens. **Doe geen volledige controle over GB-grote bestanden**; dat is op langzame schijven erg traag.

Geen logrotatie ingesteld is de meest voorkomende oorzaak van een «langzaam voller wordende schijf».

## Basisvolgorde van het uitzoeken

1. **Alleen lezen**: logboeken, statuscodes, `df`/`free`/`uptime`.
1. **Bevestigen**: is het reproduceerbaar, heeft iedereen er last van.
1. **Minimale wijziging**: eerst reload proberen, pas daarna herstarten overwegen.
1. **Rollback-plan**: bedenk vóór je iets doet hoe je teruggaat.

«Ik denk dat het gaat crashen» is geen reden om zelf in te grijpen — als je een service wilt stoppen, configuratie wilt wijzigen of gegevens wilt verplaatsen, zeg dan eerst duidelijk wat je wijzigt, waarom en hoe je terugrolt.
