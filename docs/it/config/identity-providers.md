# config/identity-providers.php

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali vengono sovrascritte.
>
> Sorgente: `config/identity-providers.php`

Preset per l'accesso di terze parti. Ogni campo può essere sovrascritto nella sezione admin "Metodi di accesso"; questa tabella contiene solo i valori iniziali usati alla creazione di un provider. I nomi dei campi corrispondono alle chiavi JSON restituite dalla userinfo di ciascun provider.

56 voci in totale.

## github

| Chiave | Variabile d'ambiente | Predefinito | Descrizione |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | URL dell'icona sul pulsante; se vuoto, ricade sulla prima lettera |
| `github.name` | — | GitHub | Nome visualizzato |
| `github.type` | — | oauth2 | Tipo di protocollo; attualmente solo `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | URL della pagina di autorizzazione; dove viene reindirizzato il browser |
| `github.token_url` | — | https://github.com/login/oauth/access_token | URL per scambiare il token |
| `github.userinfo_url` | — | https://api.github.com/user | URL per recuperare i dati dell'utente |
| `github.emails_url` | — | https://api.github.com/user/emails | URL per recuperare l'elenco delle email; vuoto = non interrogato |
| `github.scopes` | — | read:user user:email | Scope richiesti, separati da spazi |
| `github.subject_field` | — | id | Campo nei dati utente usato come ID univoco |
| `github.email_field` | — | email | Campo email |
| `github.name_field` | — | name | Campo nome visualizzato |
| `github.avatar_field` | — | avatar_url | Campo avatar |
| `github.email_verified_field` | — | '' | Campo "l'email è verificata"; vuoto = fidarsi dell'email restituita dal provider |
| `github.token_auth` | — | post | Dove finiscono le credenziali durante lo scambio del token: `post` nel corpo del modulo, `basic` nell'intestazione Authorization |

## google

| Chiave | Variabile d'ambiente | Predefinito | Descrizione |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | URL dell'icona sul pulsante; se vuoto, ricade sulla prima lettera |
| `google.name` | — | Google | Nome visualizzato |
| `google.type` | — | oidc | Tipo di protocollo; attualmente solo `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | URL della pagina di autorizzazione; dove viene reindirizzato il browser |
| `google.token_url` | — | https://oauth2.googleapis.com/token | URL per scambiare il token |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | URL per recuperare i dati dell'utente |
| `google.emails_url` | — | '' | URL per recuperare l'elenco delle email; vuoto = non interrogato |
| `google.scopes` | — | openid profile email | Scope richiesti, separati da spazi |
| `google.subject_field` | — | sub | Campo nei dati utente usato come ID univoco |
| `google.email_field` | — | email | Campo email |
| `google.name_field` | — | name | Campo nome visualizzato |
| `google.avatar_field` | — | picture | Campo avatar |
| `google.email_verified_field` | — | email_verified | Campo "l'email è verificata"; vuoto = fidarsi dell'email restituita dal provider |
| `google.token_auth` | — | post | Dove finiscono le credenziali durante lo scambio del token: `post` nel corpo del modulo, `basic` nell'intestazione Authorization |

## microsoft

| Chiave | Variabile d'ambiente | Predefinito | Descrizione |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | URL dell'icona sul pulsante; se vuoto, ricade sulla prima lettera |
| `microsoft.name` | — | Microsoft | Nome visualizzato |
| `microsoft.type` | — | oidc | Tipo di protocollo; attualmente solo `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | URL della pagina di autorizzazione; dove viene reindirizzato il browser |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | URL per scambiare il token |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | URL per recuperare i dati dell'utente |
| `microsoft.emails_url` | — | '' | URL per recuperare l'elenco delle email; vuoto = non interrogato |
| `microsoft.scopes` | — | openid profile email | Scope richiesti, separati da spazi |
| `microsoft.subject_field` | — | sub | Campo nei dati utente usato come ID univoco |
| `microsoft.email_field` | — | email | Campo email |
| `microsoft.name_field` | — | name | Campo nome visualizzato |
| `microsoft.avatar_field` | — | picture | Campo avatar |
| `microsoft.email_verified_field` | — | '' | Campo "l'email è verificata"; vuoto = fidarsi dell'email restituita dal provider |
| `microsoft.token_auth` | — | post | Dove finiscono le credenziali durante lo scambio del token: `post` nel corpo del modulo, `basic` nell'intestazione Authorization |

## caellabid

| Chiave | Variabile d'ambiente | Predefinito | Descrizione |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | URL dell'icona sul pulsante; se vuoto, ricade sulla prima lettera |
| `caellabid.name` | — | CaelLabID | Nome visualizzato |
| `caellabid.type` | — | oidc | Tipo di protocollo; attualmente solo `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | URL della pagina di autorizzazione; dove viene reindirizzato il browser |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | URL per scambiare il token |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | URL per recuperare i dati dell'utente |
| `caellabid.emails_url` | — | '' | URL per recuperare l'elenco delle email; vuoto = non interrogato |
| `caellabid.scopes` | — | openid profile | Scope richiesti, separati da spazi |
| `caellabid.subject_field` | — | sub | Campo nei dati utente usato come ID univoco |
| `caellabid.email_field` | — | email | Campo email |
| `caellabid.name_field` | — | display_name | Campo nome visualizzato |
| `caellabid.avatar_field` | — | avatar | Campo avatar |
| `caellabid.email_verified_field` | — | '' | Campo "l'email è verificata"; vuoto = fidarsi dell'email restituita dal provider |
| `caellabid.token_auth` | — | post | Dove finiscono le credenziali durante lo scambio del token: `post` nel corpo del modulo, `basic` nell'intestazione Authorization |
