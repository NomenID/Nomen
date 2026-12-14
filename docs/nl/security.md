<h1>Beveiligingsbeleid</h1>

Deze pagina gaat over "welke fabrieksinstellingen beveiligingsrelevant zijn en niet aangeraakt mogen worden". Zaken op implementatieniveau (nginx, rechten, back-ups) staan in [Reverse proxy](integrate/reverse-proxy.nomen) en [Back-up en herstel](integrate/backup-restore.nomen).

## Wachtwoord-hashing

Het algoritme en de parameters staan in `config/passwords.php`, standaard `auto`: als de host Argon2id heeft en `memory_limit` het aankan (PHP heeft standaard 64 MiB nodig), wordt Argon2id gebruikt; anders valt het automatisch terug op bcrypt.

- Hosts met weinig geheugen hoeven niet meteen over te stappen op bcrypt: Argon2id verlagen naar OWASP's minimumparameters, `'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1`, is goedkoper. Let op: dit geldt alleen voor nieuwe hashes; bestaande Argon2id-hashes reserveren bij verificatie nog steeds geheugen op basis van hun eigen `memory_cost`.
- PHP dat volledig zonder Argon2 is gebouwd, valt terug op bcrypt, met een `[SECURITY] 密码哈希配置已降级`-regel in het logboek; sitemonitoring markeert dit als `recommended`.
- Op het bcrypt-traject wordt de pepper door een HMAC-SHA-384 pre-hash gehaald, waardoor de 72-byte-afkapping van bcrypt wordt vermeden.
- Het algoritme / de parameters wijzigen**sluit bestaande gebruikers niet buiten**: verificatie volgt het algoritme van de opgeslagen hash in de database.
- Oude hashes worden bij een geslaagde aanmelding automatisch herschreven (`upgrade => 'on_login'`); oudere hashes zonder pepper volgen hetzelfde traject. Op `off` zetten wacht gewoon tot gebruikers zelf hun wachtwoord wijzigen.
- **Roep `password_hash` niet direct aan in controllers**; ga altijd uniform via `Nomen\Src\Password`, anders worden sommige hashes gemist wanneer het algoritme wijzigt.

## Pepper

De pepper wordt achter de plaintext geplaatst (Argon2id) of gebruikt als HMAC-sleutel (bcrypt); hij wordt nooit in de database opgeslagen.

- Hij staat in `APP_PEPPER` in `.env` (of `pepper` in `installed.php`).
- **Wijzig hem nooit meer zodra er gebruikers zijn**: wijzigen laat elke wachtwoordcontrole falen en kan niet ongedaan worden gemaakt.
- Is hij niet ingesteld, dan schrijft het opstarten `[SECURITY] APP_PEPPER 未配置` naar het logboek.

## CSRF

Elk POST-formulier draagt een token, gegenereerd door `Csrf::field()` en gecontroleerd door `Csrf::verify()`.

- De eigen POST-handlers van een plugin moeten zelf `Csrf::verify()` aanroepen; de routinglaag doet dat niet.
- Ook de schrijfmodules van de site-API moeten valideren (de kern handhaaft alleen leesrechten).
- Wanneer beheerdersformulieren `data-admin-ajax` gebruiken, neemt de buitenste laag het token over, maar**het formulier heeft `Csrf::field()` nog steeds nodig**.

## Aanmeldbeveiliging

| Instelling | Standaard | Doel |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Captcha vereist zodra de aanmeldpogingen van één IP per minuut deze waarde overschrijden |
| `login_ip_hard_limit` | 20 | Harde limiet per IP per minuut; daarboven worden verzoeken zonder meer geweigerd |
| `login_failed_method_ttl` | 900 | Hoe lang de herinnering "die methode is net mislukt" wordt bewaard |
| `two_factor_pending_ttl` | 600 | Geldigheidsduur van de lopende sessie voor verificatie in twee stappen |

Rate limiting geldt per**IP**. Staat er een CDN voor, dan moet het echte IP worden doorgegeven; anders deelt een heel kantoor één rate-limit-emmer.

## API-rate limits

| Eindpunt | Limiet |
| --- | --- |
| `POST /oauth/token` | 30 per minuut per IP |
| `GET /api/userinfo` | 60 per minuut per IP |
| `GET /api/token-info` | 30 per minuut per IP |
| `GET /api/version` | 60 per minuut per IP |
| `GET /auth/<slug>/redirect` | 120 per minuut per IP |

Boven de limiet wordt 429 teruggegeven met `Retry-After`.

## Sessies

| Onderdeel | Waarde |
| --- | --- |
| Niet-ingelogde bezoekers | `session_lifetime` (2 uur) |
| Schuivende geldigheid na aanmelding | `login_ttl` (30 dagen, verlengd bij elk bezoek) |
| Harde limiet na aanmelding | `login_max_ttl` (90 dagen, gerekend vanaf het moment van aanmelding) |
| Openbare apparaten | Browsersessiecookie, ongeldig wanneer de browser wordt gesloten |

PHP's `gc_maxlifetime` is verhoogd naar 90 dagen (PHP kan het alleen globaal instellen), dus ook server-side data voor anonieme sessies wordt 90 dagen bewaard.

## Tokens

- Access-/refresh-tokens worden**alleen als hash opgeslagen**; de plaintext wordt alleen op het enige moment van uitgifte teruggegeven.
- Autorisatiecodes 10 minuten, access 1 uur, refresh 180 dagen.
- Eén refresh maakt het oude token direct ongeldig (rotatie).
- `sub` wordt per applicatie gegenereerd; accounts kunnen niet tussen applicaties worden gekruist.

## Response headers

Globaal ingesteld in `public/index.php`:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS wordt uniform door nginx toegevoegd en niet herhaald in de code. **Zet de CSP niet zo strak dat inline scripts worden verboden** — de layout bevat inline scripts die flikkering voorkomen, en ze blokkeren veroorzaakt een witte pagina.

## Uploads

- Avatars: 135×135, limiet 2MB, komen terecht in `public/assets/avatars/`.
- Ondersteunende documenten komen terecht in `public/assets/recovery/`, 1MB per stuk, maximaal 5.
- Statische assets van plugins bedienen alleen whitelist-types (css/js/afbeeldingen/fonts/json) en paden kunnen `assets/` niet verlaten.
- **Uploadmappen mogen geen PHP uitvoeren**: `.php` onder `public/assets/*` moet door nginx worden geweigerd.

## Debugschakelaar

`APP_DEBUG` in `.env`: staat hij aan, dan bevatten 500-pagina's het uitzonderingstype, de bestandsregel en de stacktrace.

**Houd hem in productie uit. Altijd.** Controleer vóór oplevering:

```bash
grep -i '^APP_DEBUG' .env
```

## Plugins en skins

Plugins draaien met PHP met volledige rechten, en skintemplates worden direct ge-`require`d. **Een extensie van een derde partij installeren betekent dat je de code-niveau rechten van de site overdraagt**; installeer alleen wat je vertrouwt. De invarianten van de kern (wachtwoord, verificatie in twee stappen, herstelbeoordeling)**worden niet als hooks aangeboden die de uitkomst kunnen veranderen**.

## Wachtwoordbeleid

Er is geen afgedwongen complexiteitsregel (lengte, karakterklassen) — zulke regels leveren weinig echt voordeel op en kweken `Password1!`. Wat er echt toe doet:

- Argon2id (bcrypt wanneer de host het niet ondersteunt) + een pepper;
- rate limiting bij aanmelding + captcha;
- optionele verificatie in twee stappen;
- het accounthersteltraject vereist handmatige beoordeling.

Om eigen regels toe te voegen, voeg validatie toe in `handleRegister`; hashing gaat uniform via `Nomen\Src\Password`, roep `password_hash` niet direct aan in controllers.

## Zelfcontrolelijst

- [ ] `APP_PEPPER` is willekeurig, heeft een back-up en is nooit gewijzigd
- [ ] `APP_DEBUG` staat uit in productie
- [ ] De CDN geeft het echte IP door (zodat rate limiting betekenis heeft)
- [ ] Uploadmappen voeren geen PHP uit
- [ ] Er zijn alleen vertrouwde plugins / skins geïnstalleerd
- [ ] Verificatie in twee stappen is waar nodig ingeschakeld en SMTP werkt
- [ ] Back-upbestanden staan niet in de web root
