# config/app.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; na een codewijziging gewoon opnieuw genereren — handmatige wijzigingen worden overschreven.
>
> Bron: `config/app.php`

Hoofdconfiguratie van het framework: versienummer, beveiligingsparameters, sessieduur, limietdrempels, schakelaars voor optionele functies en database- en Redis-verbindingen. De meeste sleutels kunnen worden overschreven via `.env` of het door de installer gegenereerde `config/installed.php`; de 'standaardwaarde' in de tabel is de fallback die wordt gebruikt wanneer geen van beide is ingesteld.

In totaal 59 items.

## Basics

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `name` | — | ← brand.name | Afkomstig van `name` in `config/brand.php` |
| `version` | — | 1.17.3 | Versienummer; de enige plek in de hele repository. Wijzig dit hier bij een release; het verpakkingsscript haalt hier de pakketnaam uit |
| `base_url` | — | ← brand.base_url | Afkomstig van `base_url` in `config/brand.php` |

## Security

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | WAARSCHUWING: de pepper maakt deel uit van elke wachtwoordhash. Na de livegang mag hij nooit meer veranderen; veranderen maakt elke bestaande wachtwoord onverifieerbaar, zonder terugdraaien mogelijk. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Momenteel ongebruikt; bewaard voor toekomstig gebruik. |
| `csrf_enabled` | — | true | Of het CSRF-token wordt gecontroleerd. Normaal niet uitzetten; uitgezet hebben alle formulieren geen cross-site-bescherming |

## Session

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `session_lifetime` | — | 7200 | Cookie-duur voor niet-ingelogde bezoekers: 2 uur |
| `session_name` | — | ← brand.session_name | Afkomstig van `session_name` in `config/brand.php` |
| `login_ttl` | — | 2592000 | Standaardduur na inloggen: na 30 dagen inactiviteit opnieuw inloggen; elk bezoek verlengt dit. |
| `login_max_ttl` | — | 7776000 | Harde bovengrens vanaf het moment van inloggen: 90 dagen, daarna is opnieuw inloggen vereist. |
| `login_captcha_threshold` | — | 5 | Inlogbeveiliging: inlogpogingen per IP per minuut waarboven een captcha vereist is |
| `login_ip_hard_limit` | — | 20 | Harde limiet van inlogpogingen per IP per minuut; daarboven afwijzen |
| `two_factor_pending_ttl` | — | 600 | Duur van een lopende tweede-factor-sessie (seconden) |
| `login_failed_method_ttl` | — | 900 | Hoe lang de inlogpagina onthoudt dat 'deze methode al is geprobeerd' (seconden); daarna wordt de hint verwijderd zodat terugkeren de volgende dag niet verwarrend is. |
| `support_email` | — | ← brand.support_email | Openbaar contactadres dat aan gebruikers wordt getoond; gebruik hier geen persoonlijke beheermailbox. |
| `admin_notify_email` | — | ← brand.admin_notify_email | Ontvanger van beheerwaarschuwingen voor 'nieuw ticket': de eigen mailbox van de beheerder, gescheiden van support_email. Meldingen worden gebundeld volgens admin_notify_window hieronder; niet één mail per ticket. |
| `recovery_ctx_ttl` | — | 7200 | Duur van de accountcontext voor accountherstel op de beroepspagina (seconden) |
| `recovery_submit_limit` | — | 5 | Beroepsindieningen per IP |
| `recovery_submit_window` | — | 3600 | Venster voor bovenstaande limiet (seconden) |
| `recovery_token_ttl` | — | 604800 | Duur van de herstelloginlink (seconden) |
| `recovery_attach_max_bytes` | — | 1048576 | Bewijslimiet per afbeelding (1 MB; grotere bestanden worden afgewezen) |
| `recovery_attach_max_count` | — | 5 | Maximum aantal afbeeldingen per beroep |
| `recovery_attach_tmp_ttl` | — | 7200 | Hoe lang niet-ingediende klaargezette afbeeldingen worden bewaard (seconden) |
| `recovery_upload_limit` | — | 40 | Uploads per IP per uur |
| `recovery_upload_window` | — | 3600 | Statistiekvenster voor bovenstaande uploadlimiet (seconden) |
| `admin_notify_window` | — | 86400 | Drempelvenster voor beheerwaarschuwingen 'nieuw ticket' (seconden). Eén venster wordt sitebreed gedeeld: het eerste ticket in een venster stuurt direct een samenvattingsmail; latere tickets in hetzelfde venster worden zonder mail opgeslagen en meegenomen in het volgende venster. 86400 = maximaal één mail per dag (de gevraagde standaard); verlaag dit voor snellere meldingen. |

## OAuth

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | Duur van de autorisatiecode: 10 minuten |
| `access_token_ttl` | — | 3600 | Duur van het toegangstoken: 1 uur |
| `refresh_token_ttl` | — | 15552000 | Duur van het vernieuwingstoken: 180 dagen |
| `token_hash_algorithm` | — | sha512 | Hash-algoritme voor tokens (houdt oude SHA-256-rijen verifieerbaar) |

## features

Optionele functies: allemaal standaard uitgeschakeld, zodat sites alleen inschakelen wat ze nodig hebben. guardians — gezins- en minderjarigenbegeleiding (ouderlijke toestemming, e-mail van ouder, familiapagina); country — bij aanmelding vragen om land / regio (met IP-voorinvulling). De stap 'Extensies' van de installer kan ze inschakelen; daarna de sectie features in config/installed.php bewerken of de omgevingsvariabelen gebruiken.

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `features.guardians` | — | uit (inschakelen met FEATURE_* of `installed.php`) | Gezins- en minderjarigenbegeleiding: ouderlijke toestemming, e-mail van ouder, familiapagina |
| `features.country` | — | uit (inschakelen met FEATURE_* of `installed.php`) | Land / regio invullen bij aanmelding (met IP-voorinvulling) |
| `features.botkeys` | — | uit (inschakelen met FEATURE_* of `installed.php`) | — |

## Overige

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Taalfallback wanneer uitgelogd en de browsertaal op niets aansluit; de stap 'Site' van de installer stelt deze in. |
| `language_allow_switch` | — | true | Uitgeschakeld gebruikt de site altijd de standaardtaal: de taalkiezer, ?lang= en de voorkeur per account werken niet meer. |

## Database

De driver is mysql / mariadb / sqlite; SQLite gebruikt path, relatief aan de projectroot; de andere velden worden genegeerd.

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`; bij `sqlite` wordt alleen `path` bekeken |
| `db.host` | `DB_HOST` | 127.0.0.1 | MySQL-hostnaam of IP |
| `db.port` | `DB_PORT` | 3306 | MySQL-poort |
| `db.name` | `DB_NAME` | nomen | Naam van de database |
| `db.user` | `DB_USER` | nomen | Databaseaccount. Elke database met zijn eigen toegewijde account; gebruik geen root |
| `db.pass` | `DB_PASS` | '' | Databasewachtwoord |
| `db.path` | `DB_PATH` | database/nomen.sqlite | Pad van het SQLite-bestand; relatieve paden worden gerekend vanaf de projectroot |

## Redis

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Redis-hostnaam of IP |
| `redis.port` | `REDIS_PORT` | 6379 | Redis-poort |
| `redis.db` | `REDIS_DB` | 0 | Redis-database nummer; opschuiven wanneer de instantie met andere programma's wordt gedeeld |
| `redis.password` | `REDIS_PASSWORD` | '' | Redis-wachtwoord; leeg laten als er geen wachtwoord is ingesteld |

## Cache

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | Limiet van de bestandscache-directory; oudste items worden eerst verwijderd. 0 = onbeperkt. |

## OAuth scopes

Beschikbare OAuth-scopes

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `scopes.openid` | — | Basispagina profiel | Geeft alleen `sub`, de identiteitsaanduiding |
| `scopes.profile` | — | gebruikersnaam, weergavenaam, avatar | Weergavenaam en avatar |
| `scopes.email` | — | Geverifieerd e-mailadres | Geverifieerd e-mailadres |
| `scopes.gender` | — | Geslacht | — |
| `scopes.birthdate` | — | Geboortedatum | — |
| `scopes.bot.keys` | — | Bot-sleutels voor jou maken en beheren | — |

## scope_risks

Risiconiveaus van de autorisatiepagina (low / medium / high). Wat niet is ingevuld gebruikt de kernstandaarden (zie OAuthClients): identiteit laag, contact- en profielgegevens middel, wat namens de gebruiker kan handelen hoog. Door plugins toegevoegde scopes zijn standaard high.

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## Overige

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | De RP-ID van WebAuthn; moet overeenkomen met de site in de adresbalk van de browser |
| `webauthn_rp_name` | — | ← brand.name | Sitenaam die in het WebAuthn-venster wordt getoond |
