# Hooks: aanmelden en accounts

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw na codewijzigingen — handmatige bewerkingen worden overschreven.
>
> Bron: `docs-internal/docmeta/hooks.json` en de aanroeppunten van `Hooks::filter` / `Hooks::emit` in de code

## Hooks in deze groep

| Hook | Type | Argumenten | Wanneer |
|---|---|---|---|
| `auth.human_check` | filter | check, context | menselijke verificatie bij het renderen en verzenden van de aanmeld- / registratiepagina; `check` is `required` (of een CAPTCHA nodig is) / `verified` (of deze al is doorlopen), `context` heeft page (login / register), stage (render / verify), identifier, ip, user_agent. Plugins kunnen het centrale reken-CAPTCHA vervangen door schema's zoals PoW: bij `verified=true` is geen CAPTCHA meer nodig en bij `required=false` wordt zelfs het invoerveld niet getoond |
| `auth.login.accounts` | filter | accounts, identifier | Nadat de login kandidaataccounts heeft bepaald en vóór de controle van wachtwoord / verificatiecode / tijdelijke sleutel; `accounts` bevat alleen openbare velden (id / username / display_name / email / avatar / status / role / e-mailverificatie en 2FA-status / locale / skin / as_primary, bewust zonder password_hash). Plug-ins kunnen kandidaten op id verwijderen of herordenen; onbekende en dubbele id's worden genegeerd, de kern vult aan volgens de oorspronkelijke rij |
| `auth.login.addresses` | filter | options, userId, context | Wanneer inloggen met gebruikersnaam vereist dat de gebruiker uit meerdere gekoppelde e-mailadressen een ontvangstadres kiest; `options` bevat alleen id / gemaskeerd adres / is_primary, `context` bevat is_ajax. Een array retourneren vervangt de kandidatenlijst |
| `auth.login.candidates` | filter | options, accounts, context | Wanneer een e-mailadres op meerdere accounts matcht en de kandidaten “Kies account” worden gerenderd; `options` zijn de id / username / display_name / avatar / as_primary die naar de frontend gaan, `accounts` zijn de ruwe kandidaten (zonder hash), `context` bevat identifier / is_ajax. Een array retourneren vervangt de kandidatenlijst |
| `auth.login.failed` | run | message, userId, context | de uniforme uitgang voor mislukte aanmeldingen (nadat de vermelding in het activiteitenlogboek is geschreven); `context` draagt method, identifier, ip, is_ajax en ook decision wanneer een risicoscreening de poging afwijst |
| `auth.login.pre` | filter | screen, context | op inloggegevens gebaseerde aanmeldpunten voordat de inloggegevens worden geverifieerd / de sessie wordt opgezet (wachtwoord, e-mailcode, aanmelding via derden). `screen` is `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` heeft method, identifier, accounts (alleen id / username / email), ip, user_agent, is_ajax. `challenge` zorgt dat de volgende poging een afbeeldings-CAPTCHA vereist; plugins zien het wachtwoord nooit en kunnen de gebruiker niet zonder verificatie doorlaten |
| `auth.notice` | filter | html | onder de kop van de aanmeld- / registratiepagina; de retourwaarde wordt ongewijzigd uitgevoerd en geldt voor beide renderpaden, PHP en Vue |
| `auth.page` | run | page, context | voordat de aanmeld- / registratie- / tijdelijke-sleutelpagina rendert; `page` is `login` / `register` / `fast-pass`, plugins kunnen in deze stap apparaatcookies instellen of de challenge-status vooraf instellen |
| `auth.register.pre` | filter | screen, context | voordat de centrale registratiepagina en het aanmaken van accounts van derden naar de database schrijven; `screen` heeft dezelfde vorm als `auth.login.pre`, `context` heeft username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | nadat de avatar is gewijzigd en naar de database is geschreven; geen van beide bestandsnamen draagt het voorvoegsel `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | Voordat het verwijderen van een account de activiteitenlog schrijft en gegevens verwijdert (verwijderen vanuit het beheerpaneel, sudo `user delete`, zelfservice-verwijdering van niet-geactiveerde accounts lopen hier allemaal doorheen); `screen` heeft dezelfde vorm als de wachtwoord- / herstelbeveiligingshook (allow / block / degraded, bij block is message de faalreden), `context` bevat user_id, username, email, actor_id, actor_username, source (admin / self). block breekt het verwijderen af |
| `user.deleted` | run | userId, username, email | voordat een niet-geverifieerd account uit de database wordt verwijderd; ontvangt de momentopname die vóór het verwijderen is gemaakt |
| `user.email.changed` | run | userId, oldEmail, newEmail | nadat het wisselen van het primaire e-mailadres is geslaagd |
| `user.login.succeeded` | run | userId, username | nadat de sessie is opgezet |
| `user.logout` | run | userId, username | voordat de sessie wordt gewist |
| `user.password.change.pre` | filter | screen, context | voordat de nieuwe wachtwoordhash wordt geschreven (wijziging via de instellingenpagina, wijziging in het herstelproces, reset via e-mailcode, reset door beheerder). `screen` is `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` heeft user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (het nieuwe wachtwoord in platte tekst), ip, user_agent, plus admin_id / admin_username bij een reset door beheerder. block breekt het schrijven af en retourneert een foutrespons |
| `user.password.changed` | run | userId, source | nadat de nieuwe wachtwoordhash is geschreven; `source` is `settings` (wijziging via de instellingenpagina) / `recovery` (herstelproces) / `email_code` (reset via e-mailcode) |
| `user.profile.changed` | run | userId, profile, before | nadat het profiel (weergavenaam / bio) is opgeslagen; `profile` is de nieuwe waarde, `before` de oude |
| `user.registered` | run | userId, username, email (kan null zijn) | na een geslaagde registratie en het synchroniseren van het e-mailrecord |

## Aanroeppunten

### auth.human_check

- Type: filter
- Argumenten: check, context
- Wanneer: menselijke verificatie bij het renderen en verzenden van de aanmeld- / registratiepagina; `check` is `required` (of een CAPTCHA nodig is) / `verified` (of deze al is doorlopen), `context` heeft page (login / register), stage (render / verify), identifier, ip, user_agent. Plugins kunnen het centrale reken-CAPTCHA vervangen door schema's zoals PoW: bij `verified=true` is geen CAPTCHA meer nodig en bij `required=false` wordt zelfs het invoerveld niet getoond
- Aanroeppunten:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Type: filter
- Argumenten: accounts, identifier
- Wanneer: Nadat de login kandidaataccounts heeft bepaald en vóór de controle van wachtwoord / verificatiecode / tijdelijke sleutel; `accounts` bevat alleen openbare velden (id / username / display_name / email / avatar / status / role / e-mailverificatie en 2FA-status / locale / skin / as_primary, bewust zonder password_hash). Plug-ins kunnen kandidaten op id verwijderen of herordenen; onbekende en dubbele id's worden genegeerd, de kern vult aan volgens de oorspronkelijke rij
- Aanroeppunten:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Type: filter
- Argumenten: options, userId, context
- Wanneer: Wanneer inloggen met gebruikersnaam vereist dat de gebruiker uit meerdere gekoppelde e-mailadressen een ontvangstadres kiest; `options` bevat alleen id / gemaskeerd adres / is_primary, `context` bevat is_ajax. Een array retourneren vervangt de kandidatenlijst
- Aanroeppunten:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Type: filter
- Argumenten: options, accounts, context
- Wanneer: Wanneer een e-mailadres op meerdere accounts matcht en de kandidaten “Kies account” worden gerenderd; `options` zijn de id / username / display_name / avatar / as_primary die naar de frontend gaan, `accounts` zijn de ruwe kandidaten (zonder hash), `context` bevat identifier / is_ajax. Een array retourneren vervangt de kandidatenlijst
- Aanroeppunten:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Type: run
- Argumenten: message, userId, context
- Wanneer: de uniforme uitgang voor mislukte aanmeldingen (nadat de vermelding in het activiteitenlogboek is geschreven); `context` draagt method, identifier, ip, is_ajax en ook decision wanneer een risicoscreening de poging afwijst
- Aanroeppunten:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Type: filter
- Argumenten: screen, context
- Wanneer: op inloggegevens gebaseerde aanmeldpunten voordat de inloggegevens worden geverifieerd / de sessie wordt opgezet (wachtwoord, e-mailcode, aanmelding via derden). `screen` is `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` heeft method, identifier, accounts (alleen id / username / email), ip, user_agent, is_ajax. `challenge` zorgt dat de volgende poging een afbeeldings-CAPTCHA vereist; plugins zien het wachtwoord nooit en kunnen de gebruiker niet zonder verificatie doorlaten
- Aanroeppunten:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Type: filter
- Argumenten: html
- Wanneer: onder de kop van de aanmeld- / registratiepagina; de retourwaarde wordt ongewijzigd uitgevoerd en geldt voor beide renderpaden, PHP en Vue
- Aanroeppunten:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Type: run
- Argumenten: page, context
- Wanneer: voordat de aanmeld- / registratie- / tijdelijke-sleutelpagina rendert; `page` is `login` / `register` / `fast-pass`, plugins kunnen in deze stap apparaatcookies instellen of de challenge-status vooraf instellen
- Aanroeppunten:
  - `controllers/AuthController.php` (run, 3 punten)

### auth.register.pre

- Type: filter
- Argumenten: screen, context
- Wanneer: voordat de centrale registratiepagina en het aanmaken van accounts van derden naar de database schrijven; `screen` heeft dezelfde vorm als `auth.login.pre`, `context` heeft username, email, ip, user_agent, data
- Aanroeppunten:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Type: run
- Argumenten: userId, oldAvatar, newAvatar
- Wanneer: nadat de avatar is gewijzigd en naar de database is geschreven; geen van beide bestandsnamen draagt het voorvoegsel `/assets/avatars/`
- Aanroeppunten:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Type: filter
- Argumenten: screen, context
- Wanneer: Voordat het verwijderen van een account de activiteitenlog schrijft en gegevens verwijdert (verwijderen vanuit het beheerpaneel, sudo `user delete`, zelfservice-verwijdering van niet-geactiveerde accounts lopen hier allemaal doorheen); `screen` heeft dezelfde vorm als de wachtwoord- / herstelbeveiligingshook (allow / block / degraded, bij block is message de faalreden), `context` bevat user_id, username, email, actor_id, actor_username, source (admin / self). block breekt het verwijderen af
- Aanroeppunten:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Type: run
- Argumenten: userId, username, email
- Wanneer: voordat een niet-geverifieerd account uit de database wordt verwijderd; ontvangt de momentopname die vóór het verwijderen is gemaakt
- Aanroeppunten:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Type: run
- Argumenten: userId, oldEmail, newEmail
- Wanneer: nadat het wisselen van het primaire e-mailadres is geslaagd
- Aanroeppunten:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Type: run
- Argumenten: userId, username
- Wanneer: nadat de sessie is opgezet
- Aanroeppunten:
  - `controllers/AuthController.php` (run)

### user.logout

- Type: run
- Argumenten: userId, username
- Wanneer: voordat de sessie wordt gewist
- Aanroeppunten:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Type: filter
- Argumenten: screen, context
- Wanneer: voordat de nieuwe wachtwoordhash wordt geschreven (wijziging via de instellingenpagina, wijziging in het herstelproces, reset via e-mailcode, reset door beheerder). `screen` is `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` heeft user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (het nieuwe wachtwoord in platte tekst), ip, user_agent, plus admin_id / admin_username bij een reset door beheerder. block breekt het schrijven af en retourneert een foutrespons
- Aanroeppunten:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 punten)

### user.password.changed

- Type: run
- Argumenten: userId, source
- Wanneer: nadat de nieuwe wachtwoordhash is geschreven; `source` is `settings` (wijziging via de instellingenpagina) / `recovery` (herstelproces) / `email_code` (reset via e-mailcode)
- Aanroeppunten:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 punten)

### user.profile.changed

- Type: run
- Argumenten: userId, profile, before
- Wanneer: nadat het profiel (weergavenaam / bio) is opgeslagen; `profile` is de nieuwe waarde, `before` de oude
- Aanroeppunten:
  - `controllers/DashboardController.php` (run)

### user.registered

- Type: run
- Argumenten: userId, username, email (kan null zijn)
- Wanneer: na een geslaagde registratie en het synchroniseren van het e-mailrecord
- Aanroeppunten:
  - `controllers/AuthController.php` (run, 2 punten)
  - `controllers/IdentityController.php` (run)
