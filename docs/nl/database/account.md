# Databasetabellen: accounts en identiteit

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw na het wijzigen van de code — handmatige bewerkingen worden overschreven.
>
> Bron: `database/schema.sql` en `docs-internal/docmeta/tables.json`

## Accounts en identiteit

### users

Hoofdtabel van accounts. Eén rij per account; de wachtwoordhash, status, rol en TOTP-schakelaar staan allemaal hier.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `unid` | CHAR(26) | Nee | — | Publieke identificatie (ULID van 26 tekens; dit is de enige die in de UI wordt getoond) |
| `oauth_id` | VARCHAR(100) | Ja | NULL | Externe ID die overbleef van een vroegere aanmelding via derden; latere integraties lopen via `user_identities` |
| `username` | VARCHAR(32) | Nee | — | Aanmeldnaam, uniek; de UI geeft de voorkeur aan `display_name` |
| `email` | VARCHAR(255) | Ja | NULL | Primair e-mailadres (legacy-kolom; de echte multi-e-mailgegevens staan in `user_emails`) |
| `country` | CHAR(2) | Ja | NULL | Land-/regiocode; alleen verzameld als de optionele functie `country` is ingeschakeld |
| `birth_date` | DATE | Ja | NULL | Geboortedatum; gebruikt bij de bepaling van de toestemmingsleeftijd |
| `gender` | VARCHAR(30) | Ja | NULL | Geslacht; de toegestane waarden zijn gedefinieerd in `config/genders.php` |
| `locale` | VARCHAR(16) | Ja | NULL | Taalvoorkeur van het account; heeft voorrang op de browsertaal |
| `skin` | VARCHAR(32) | Ja | NULL | Skin die het account koos; niet-ingelogde apparaten gebruiken de standaardskin van de site |
| `timezone` | VARCHAR(64) | Ja | NULL | Persoonlijke tijdzone (IANA-naam); als deze leeg is, volgt hij de tijdzone van de site uit `config/time.php` |
| `dashboard_order` | TEXT | Ja | — | — |
| `admin_columns` | TEXT | Ja | — | Kolomvoorkeur voor de gebruikerslijst in het beheerderspaneel (JSON-array); alleen gelezen in het beheergedeelte, zonder effect op de frontend |
| `password_hash` | VARCHAR(255) | Nee | '' | Wachtwoordhash (met de pepper uit `config/app.php`) |
| `display_name` | VARCHAR(64) | Ja | NULL | Weergavenaam; als deze leeg is, valt de UI terug op de gebruikersnaam |
| `avatar` | VARCHAR(512) | Ja | NULL | Avatar-URL; geüploade avatars worden opgeslagen onder `public/assets/avatars/` |
| `bio` | TEXT | Ja | — | Persoonlijke bio |
| `email_verified` | TINYINT(1) | Nee | 0 | Of het primaire e-mailadres is geverifieerd; niet-geverifieerde accounts worden gestopt bij `/activate` |
| `email_send_disabled` | TINYINT(1) | Nee | 0 | — |
| `email_verify_token` | VARCHAR(64) | Ja | NULL | Registratie-activatietoken (eenmalig) |
| `email_verify_token_expires_at` | DATETIME | Ja | NULL | Vervaltijd van het activatietoken |
| `email_verify_last_sent_at` | DATETIME | Ja | NULL | Wanneer de activatiemail voor het laatst opnieuw is verzonden; gebruikt voor throttling |
| `pending_email` | VARCHAR(255) | Ja | NULL | Het nieuwe adres dat tijdelijk wordt bewaard bij het wisselen van e-mailadres; pas na verificatie naar `user_emails` geschreven |
| `pending_email_token` | VARCHAR(64) | Ja | NULL | Bevestigingstoken voor het wisselen van e-mailadres |
| `pending_email_token_expires_at` | DATETIME | Ja | NULL | Vervaltijd van het token voor e-mailwissel |
| `status` | TINYINT(1) | Nee | 1 | 1 ingeschakeld, 0 uitgeschakeld; uitgeschakelde accounts worden altijd geweigerd bij aanmelding |
| `role` | ENUM('USER','ADMIN') | Nee | user | `user` of `admin` |
| `created_by` | INT | Ja | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Nee | new_device | Beleid voor twee-stapsverificatie: `every_login` vereist het bij elke aanmelding, `new_device` alleen op nieuwe apparaten |
| `two_factor_disabled` | TINYINT(1) | Nee | 0 | — |
| `last_login_at` | DATETIME | Ja | NULL | Tijd van laatste aanmelding; alleen geschreven bij succesvolle aanmelding |
| `last_login_ip` | VARCHAR(45) | Ja | NULL | IP van laatste aanmelding |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |
| `updated_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Laatst gewijzigd op |
| `password_reset_code` | VARCHAR(6) | Ja | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Ja | NULL | Tijd |

Indexen: uniek `uk_unid` (unid); primaire sleutel `PRIMARY` (id); uniek `username` (username); uniek `email` (email); uniek `uk_oauth_id` (oauth_id); gewoon `idx_email` (email); gewoon `idx_username` (username); gewoon `idx_email_verify_token` (email_verify_token); gewoon `idx_pending_email_token` (pending_email_token); gewoon `idx_created_by` (created_by)

### user_activity

Laatste actieve tijd en IP. Geschreven door ingelogde verzoeken volgens het throttle-interval in `config/activity.php`; de online-lijst in het beheerderspaneel leest deze tabel ook en raakt `users.updated_at` niet aan.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `user_id` | INT | Nee | — | Bijbehorend account (`users.id`) |
| `last_active_at` | DATETIME | Nee | — | Tijd |
| `last_active_ip` | VARCHAR(45) | Ja | NULL | IP bij laatste activiteit; alleen getoond op de beheerders-detailpagina |

Indexen: primaire sleutel `PRIMARY` (user_id); gewoon `idx_last_active` (last_active_at)

### user_emails

E-mailadressen van een account. Een account kan meerdere e-mailadressen hebben, waarvan één primair; aanmelding, meldingen en herstel raadplegen allemaal de verificatiestatus hier.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `user_id` | INT | Nee | — | Bijbehorend account (`users.id`) |
| `email` | VARCHAR(255) | Nee | — | — |
| `is_primary` | TINYINT(1) | Nee | 0 | — |
| `verified` | TINYINT(1) | Nee | 0 | — |
| `verify_token` | VARCHAR(64) | Ja | NULL | — |
| `verify_token_expires_at` | DATETIME | Ja | NULL | Tijd |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |
| `verified_at` | DATETIME | Ja | NULL | Tijd |
| `secondary_email` | VARCHAR(255) | Ja | — | — |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uniq_user_email` (user_id, email); uniek `uniq_secondary_email` (secondary_email); gewoon `idx_email` (email)

### pending_registrations

Registraties die op activatie wachten. Hier tijdelijk bewaard nadat het registratieformulier is ingevuld maar voordat op de activatielink is geklikt; gewist na activatie of vervaldatum.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | BIGINT | Nee | — | Automatisch oplopende primaire sleutel |
| `email` | VARCHAR(255) | Nee | — | — |
| `username` | VARCHAR(32) | Nee | — | — |
| `password_hash` | VARCHAR(255) | Nee | — | Wachtwoordhash (met de pepper uit `config/app.php`) |
| `country` | CHAR(2) | Ja | NULL | — |
| `birth_date` | DATE | Ja | NULL | — |
| `gender` | VARCHAR(30) | Ja | NULL | — |
| `is_under_16` | TINYINT(1) | Nee | 0 | — |
| `code_hash` | CHAR(128) | Nee | — | — |
| `attempts` | TINYINT | Nee | 0 | — |
| `last_sent_at` | DATETIME | Ja | NULL | Tijd |
| `expires_at` | DATETIME | Nee | — | Tijd |
| `ip_address` | VARCHAR(45) | Ja | NULL | Client-IP |
| `user_agent` | VARCHAR(500) | Ja | NULL | User-agent van de client |
| `created_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |
| `updated_at` | DATETIME | Nee | CURRENT_TIMESTAMP | Laatst gewijzigd op |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uk_email` (email); gewoon `idx_expires` (expires_at)

### user_devices

Apparaten die zijn aangemeld. Onderscheiden via `device_id`; IP en UA worden geregistreerd, en een niet-lege `trusted_at` betekent dat de sitebeheerder of de gebruiker dit apparaat heeft vertrouwd.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `user_id` | INT | Nee | — | Bijbehorend account (`users.id`) |
| `device_id` | VARCHAR(64) | Nee | — | — |
| `device_name` | VARCHAR(200) | Nee | '' | — |
| `ip_address` | VARCHAR(45) | Nee | '' | Client-IP |
| `user_agent` | TEXT | Ja | — | User-agent van de client |
| `first_seen_at` | TIMESTAMP | Ja | CURRENT_TIMESTAMP | Tijd |
| `last_seen_at` | TIMESTAMP | Ja | NULL | Tijd |
| `trusted_at` | TIMESTAMP | Ja | NULL | Tijd |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uk_device` (user_id, device_id)

### user_biometrics

WebAuthn-/biometrische referenties. De publieke sleutel wordt hier opgeslagen, de privésleutel blijft op het apparaat van de gebruiker, en aanmelding voert één handtekeningverificatie uit.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | BIGINT | Nee | — | Automatisch oplopende primaire sleutel |
| `user_id` | INT | Nee | — | Bijbehorend account (`users.id`) |
| `credential_id` | TEXT | Nee | — | — |
| `public_key` | TEXT | Nee | — | — |
| `sign_count` | INT | Ja | 0 | — |
| `transports` | TEXT | Ja | — | — |
| `device_type` | VARCHAR(50) | Ja | NULL | — |
| `revoked` | TINYINT | Ja | 0 | — |
| `created_at` | DATETIME | Ja | CURRENT_TIMESTAMP | Aanmaaktijd |

Indexen: primaire sleutel `PRIMARY` (id); gewoon `idx_user_id` (user_id)

### user_totp_secrets

Geheimen en ingeschakelde status van twee-stapsverificatie (TOTP). De geheimen staan in een aparte tabel; een rij verwijderen staat gelijk aan het uitschakelen van de twee-stapsverificatie van dat account.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `user_id` | INT | Nee | — | Bijbehorend account (`users.id`) |
| `secret` | VARCHAR(64) | Nee | — | — |
| `verified` | TINYINT(1) | Nee | 0 | — |
| `created_at` | TIMESTAMP | Ja | CURRENT_TIMESTAMP | Aanmaaktijd |
| `updated_at` | TIMESTAMP | Ja | CURRENT_TIMESTAMP | Laatst gewijzigd op |

Indexen: primaire sleutel `PRIMARY` (id); uniek `uk_user` (user_id)

### user_recovery_codes

Reserve-herstelcodes. Elke code werkt één keer; na gebruik wordt de tijd gemarkeerd, en als ze allemaal op zijn, moeten nieuwe worden gegenereerd.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `user_id` | INT | Nee | — | Bijbehorend account (`users.id`) |
| `code_hash` | VARCHAR(255) | Nee | — | — |
| `batch_id` | VARCHAR(32) | Nee | — | — |
| `used_at` | TIMESTAMP | Ja | NULL | Tijd |
| `created_at` | TIMESTAMP | Ja | CURRENT_TIMESTAMP | Aanmaaktijd |

Indexen: primaire sleutel `PRIMARY` (id); gewoon `idx_user` (user_id); gewoon `idx_user_used` (user_id, used_at); gewoon `idx_batch` (batch_id)

### user_temp_keys

Tijdelijke sleutels. Eenmalige referenties voor situaties waarin het typen van een wachtwoord onhandig is; ze vervallen en stoppen met werken.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `id` | INT | Nee | — | Automatisch oplopende primaire sleutel |
| `user_id` | INT | Nee | — | Bijbehorend account (`users.id`) |
| `key_hash` | VARCHAR(255) | Nee | — | — |
| `label` | VARCHAR(50) | Ja | NULL | — |
| `expires_at` | DATETIME | Nee | — | Tijd |
| `last_used_at` | DATETIME | Ja | NULL | Tijd |
| `created_at` | DATETIME | Ja | CURRENT_TIMESTAMP | Aanmaaktijd |

Indexen: primaire sleutel `PRIMARY` (id); gewoon `idx_user_temp_keys_user` (user_id); gewoon `idx_user_temp_keys_expires` (expires_at)

### user_groups

Lidmaatschap van gebruikers in rechten-groepen. Een gebruiker kan tegelijk in meerdere groepen zitten en mogelijkheden worden samengevoegd; impliciete groepen (`*` / `user`) worden hier niet geschreven.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `user_id` | INT | Nee | — | Account-ID, komt overeen met `users.id` |
| `grp` | VARCHAR(64) | Nee | — | Groepsnaam. Groepen en hun standaardverleningen zijn gedefinieerd in `config/permissions.php` |
| `granted_by` | INT | Nee | 0 | ID van het account dat de verlening deed; 0 betekent dat de installer of de opdrachtregel het schreef |
| `granted_at` | TIMESTAMP | Nee | CURRENT_TIMESTAMP | Verleningstijd |

Indexen: primaire sleutel `PRIMARY` (user_id, grp); gewoon `idx_user_groups_grp` (grp)

### group_rules

Overschrijfregels die op de pagina «Rechten» in het beheerderspaneel worden geschreven; ze hebben voorrang op de standaardwaarden in `config/permissions.php`, en het verwijderen van een rij valt terug op de configuratie.

> `allowed` = 0 is een expliciete weigering en gaat boven de toestemming van elke andere groep.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Nee | — | Groepsnaam |
| `ability` | VARCHAR(128) | Nee | — | Naam van de mogelijkheid, bijv. `users.manage`; ook jokertekens `*` en `users.*` worden ondersteund |
| `allowed` | TINYINT | Nee | 1 | 1 toestaan, 0 weigeren |
| `updated_at` | TIMESTAMP | Nee | CURRENT_TIMESTAMP | Laatst gewijzigd op |

Indexen: primaire sleutel `PRIMARY` (grp, ability)

### permission_groups

Aangepaste rechtengroepen die op de pagina “Rechten” van het beheerpaneel zijn aangemaakt; ingebouwde groepen worden nog steeds in `config/permissions.php` gedefinieerd.

> Lidmaatschappen staan in `user_groups`, capaciteitsregels in `group_rules`; alleen lege groepen kunnen worden verwijderd.

| Kolom | Type | Nullbaar | Standaard | Beschrijving |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Nee | — | Groepsnaam, uniek; kleine letters, cijfers en koppeltekens |
| `label` | VARCHAR(191) | Nee | — | Groepsnaam die in het beheerpaneel wordt getoond |
| `created_by` | INT | Nee | 0 | id van het account van de maker |
| `created_at` | TIMESTAMP | Nee | CURRENT_TIMESTAMP | Aanmaaktijd |

Indexen: primaire sleutel `PRIMARY` (name)
