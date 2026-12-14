# Sjabloon: inlog- en registratiepagina

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; na een codewijziging gewoon opnieuw genereren, handmatige bewerkingen worden overschreven.
>
> Bron: de `Response::view()`-aanroeppunten in de code en `docs-internal/docmeta/templates.json`

### login

Inlogpagina. Vijf methoden wisselen op één pagina: wachtwoord, e-mailverificatiecode, tijdelijke sleutel, biometrische verificatie en inloggen via derden; welke worden getoond, bepaalt de schakelaar 'Inlogmethode' van de beheerder.

- Bestand: `templates/login.php`
- Variabelen: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Opmerking: het eiland `LoginApp` wordt gemount en neemt de hele pagina over; zonder JavaScript wordt alleen een Engelse melding getoond, geen puur HTML-inlogformulier.

### register

Registratiepagina. Wanneer wachtwoordregistratie is uitgeschakeld, blijft alleen de inlogknop via derden over; deze beslissing staat in de eigenschap `passwordRegistration` van `RegisterApp`.

- Bestand: `templates/register.php`
- Variabelen: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Waarschuwingspagina 'ga naar je e-mail en klik op de activatielink' na het voltooien van de registratie.

- Bestand: `templates/register-verify.php`
- Variabelen: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Bestemmingspagina voor de activatielink. Alle drie uitkomsten — succes, mislukking of al geactiveerd — gebruiken dezezelfde pagina en worden via variabelen onderscheiden.

- Bestand: `templates/activate.php`
- Variabelen: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Invoerpagina voor de verificatie in twee stappen. Na het doorstaan van de inlogcontrole stopt het hier; pas met een correcte TOTP of herstelcode wordt echt een sessie aangemaakt.

- Bestand: `templates/2fa-verify.php`
- Variabelen: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Bevestigingspagina voor OAuth-autorisatie. Vermeldt de appnaam, de aangevraagde scopes en het huidig ingelogde account; bij `prompt=none` of als de autorisatie al is verleend, wordt deze pagina niet gerenderd.

- Bestand: `templates/authorize.php`
- Variabelen: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Opmerking: zonder JavaScript wordt alleen een Engelse melding getoond en wordt het autorisatieformulier niet gerenderd.

### fast-pass

Pagina voor tijdelijke sleutel (Fast Pass). Genereert eenmalige inloggegevens voor situaties waarin het typen van een wachtwoord onhandig is.

- Bestand: `templates/fast-pass.php`
- Variabelen: `error`, `success`, `redirect_to`
- Opmerking: het eiland `FastPassApp` wordt gemount; zonder JavaScript wordt alleen een Engelse melding getoond, geen puur HTML-formulier.
