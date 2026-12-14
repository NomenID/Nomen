# config/identity-providers.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw na het wijzigen van de code — handmatige bewerkingen worden overschreven.
>
> Bron: `config/identity-providers.php`

Voorinstellingen voor aanmelding via derden. Elk veld kan worden overschreven in het admin-gedeelte "Aanmeldmethoden"; deze tabel bevat alleen de beginwaarden die worden gebruikt bij het aanmaken van een provider. Veldnamen komen overeen met de JSON-sleutels die de userinfo van elke provider retourneert.

In totaal 56 items.

## github

| Sleutel | Omgevingsvariabele | Standaard | Beschrijving |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | URL van het pictogram op de knop; leeg valt terug op de eerste letter |
| `github.name` | — | GitHub | Weergavenaam |
| `github.type` | — | oauth2 | Protocoltype; momenteel alleen `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | URL van de autorisatiepagina; waar de browser naartoe wordt omgeleid |
| `github.token_url` | — | https://github.com/login/oauth/access_token | URL om de token in te wisselen |
| `github.userinfo_url` | — | https://api.github.com/user | URL om gebruikersgegevens op te halen |
| `github.emails_url` | — | https://api.github.com/user/emails | URL om de e-maillijst op te halen; leeg = niet opgevraagd |
| `github.scopes` | — | read:user user:email | Aangevraagde scopes, gescheiden door spaties |
| `github.subject_field` | — | id | Veld in de gebruikersgegevens dat als unieke ID wordt gebruikt |
| `github.email_field` | — | email | E-mailveld |
| `github.name_field` | — | name | Weergavenaamveld |
| `github.avatar_field` | — | avatar_url | Avatarveld |
| `github.email_verified_field` | — | '' | Het veld "is het e-mailadres geverifieerd"; leeg = het door de provider geretourneerde e-mailadres vertrouwen |
| `github.token_auth` | — | post | Waar de referenties terechtkomen bij het inwisselen van de token: `post` in de formulierbody, `basic` in de Authorization-header |

## google

| Sleutel | Omgevingsvariabele | Standaard | Beschrijving |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | URL van het pictogram op de knop; leeg valt terug op de eerste letter |
| `google.name` | — | Google | Weergavenaam |
| `google.type` | — | oidc | Protocoltype; momenteel alleen `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | URL van de autorisatiepagina; waar de browser naartoe wordt omgeleid |
| `google.token_url` | — | https://oauth2.googleapis.com/token | URL om de token in te wisselen |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | URL om gebruikersgegevens op te halen |
| `google.emails_url` | — | '' | URL om de e-maillijst op te halen; leeg = niet opgevraagd |
| `google.scopes` | — | openid profile email | Aangevraagde scopes, gescheiden door spaties |
| `google.subject_field` | — | sub | Veld in de gebruikersgegevens dat als unieke ID wordt gebruikt |
| `google.email_field` | — | email | E-mailveld |
| `google.name_field` | — | name | Weergavenaamveld |
| `google.avatar_field` | — | picture | Avatarveld |
| `google.email_verified_field` | — | email_verified | Het veld "is het e-mailadres geverifieerd"; leeg = het door de provider geretourneerde e-mailadres vertrouwen |
| `google.token_auth` | — | post | Waar de referenties terechtkomen bij het inwisselen van de token: `post` in de formulierbody, `basic` in de Authorization-header |

## microsoft

| Sleutel | Omgevingsvariabele | Standaard | Beschrijving |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | URL van het pictogram op de knop; leeg valt terug op de eerste letter |
| `microsoft.name` | — | Microsoft | Weergavenaam |
| `microsoft.type` | — | oidc | Protocoltype; momenteel alleen `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | URL van de autorisatiepagina; waar de browser naartoe wordt omgeleid |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | URL om de token in te wisselen |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | URL om gebruikersgegevens op te halen |
| `microsoft.emails_url` | — | '' | URL om de e-maillijst op te halen; leeg = niet opgevraagd |
| `microsoft.scopes` | — | openid profile email | Aangevraagde scopes, gescheiden door spaties |
| `microsoft.subject_field` | — | sub | Veld in de gebruikersgegevens dat als unieke ID wordt gebruikt |
| `microsoft.email_field` | — | email | E-mailveld |
| `microsoft.name_field` | — | name | Weergavenaamveld |
| `microsoft.avatar_field` | — | picture | Avatarveld |
| `microsoft.email_verified_field` | — | '' | Het veld "is het e-mailadres geverifieerd"; leeg = het door de provider geretourneerde e-mailadres vertrouwen |
| `microsoft.token_auth` | — | post | Waar de referenties terechtkomen bij het inwisselen van de token: `post` in de formulierbody, `basic` in de Authorization-header |

## caellabid

| Sleutel | Omgevingsvariabele | Standaard | Beschrijving |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | URL van het pictogram op de knop; leeg valt terug op de eerste letter |
| `caellabid.name` | — | CaelLabID | Weergavenaam |
| `caellabid.type` | — | oidc | Protocoltype; momenteel alleen `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | URL van de autorisatiepagina; waar de browser naartoe wordt omgeleid |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | URL om de token in te wisselen |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | URL om gebruikersgegevens op te halen |
| `caellabid.emails_url` | — | '' | URL om de e-maillijst op te halen; leeg = niet opgevraagd |
| `caellabid.scopes` | — | openid profile | Aangevraagde scopes, gescheiden door spaties |
| `caellabid.subject_field` | — | sub | Veld in de gebruikersgegevens dat als unieke ID wordt gebruikt |
| `caellabid.email_field` | — | email | E-mailveld |
| `caellabid.name_field` | — | display_name | Weergavenaamveld |
| `caellabid.avatar_field` | — | avatar | Avatarveld |
| `caellabid.email_verified_field` | — | '' | Het veld "is het e-mailadres geverifieerd"; leeg = het door de provider geretourneerde e-mailadres vertrouwen |
| `caellabid.token_auth` | — | post | Waar de referenties terechtkomen bij het inwisselen van de token: `post` in de formulierbody, `basic` in de Authorization-header |
