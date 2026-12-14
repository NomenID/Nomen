<h1>Accesso con terze parti</h1>

Gli utenti possono accedere con GitHub, Google, Microsoft, CaelLabID o qualsiasi provider compatibile con OAuth2 / OIDC.

I provider sono memorizzati nel database `identity_providers`; `config/identity-providers.php` è solo un «predefinito al momento della creazione».

## Crearne uno nuovo

Pannello di amministrazione → «Metodi di accesso» → Aggiungi:

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

Il significato dei campi è illustrato in [Integrazione di un provider di identità esterno](integrate/oauth-provider.nomen).

**L'URL di callback è fissa**: `https://你的站点/auth/<slug>/callback` — nel modulo di amministrazione viene mostrato in tempo reale con un pulsante di copia. Quando viene inserito nel pannello del provider deve corrispondere byte per byte.

## Dettagli del protocollo

- Flusso del codice di autorizzazione, `state` contro CSRF, **PKCE S256** (attivato se il provider lo supporta).
- Limite di frequenza per IP del richiedente: `/auth/<slug>/redirect` 120 volte al minuto.
- `type` assume `oauth2` o `oidc`; `oidc` ricava gli endpoint dal documento di discovery (se il provider lo fornisce).
- `token_auth` assume `post` o `basic` e determina dove collocare le credenziali durante lo scambio del token.

## Regole di collegamento degli account

| Situazione | Comportamento |
| --- | --- |
| Il provider restituisce un'email **verificata** e sul sito esiste già un account con la stessa email | Collega automaticamente a quell'account |
| Email non verificata / nessuna email fornita | Crea un nuovo account (i conflitti di nome utente ricevono automaticamente un suffisso) |
| Lo stesso account esterno accede ripetutamente | Usa il collegamento esistente |

**Lasciare vuoto `email_verified_field` significa fidarsi dell'email restituita dal provider**. È un compromesso di sicurezza: se lasciato vuoto, anche un'email non verificata può essere unita a un account esistente, il che potrebbe consentire la sostituzione di identità. Se il provider fornisce un indicatore di verifica, va assolutamente compilato.

## Predefiniti

| Identificatore | Tipo | scope predefinito | Note |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | L'email nelle informazioni utente può essere vuota; in tal caso viene consultato `/user/emails` |
| `google` | oidc | `openid profile email` | Controlla `email_verified` |
| `microsoft` | oidc | `openid profile email` | Usa `sub` come ID, non `id` |
| `caellabid` | oidc | `openid profile` | `avatar` è un percorso relativo al sito; lo scope email non è attivo per impostazione predefinita |

## Rapporto con l'interruttore generale dei metodi di accesso

- «Accesso con terze parti» nella pagina «Metodi di accesso» del pannello è l'**interruttore generale**; se è spento, tutte le route `/auth/*` restituiscono 404.
- «Attiva» per un singolo provider controlla solo se il pulsante viene mostrato e se è possibile avviare l'autorizzazione.
- Quando l'interruttore generale è spento, il controllo di disponibilità non considera l'accesso con terze parti come un metodo disponibile.

## Risoluzione dei problemi

| Sintomo | Causa |
| --- | --- |
| 400 `invalid_client` | client\_id / secret errati, o `token_auth` compilato male |
| La pagina di callback restituisce 500 | Mappatura dei campi errata o scambio del token fallito; controlla i log |
| Dopo l'accesso non è stato unito all'account esistente | L'email del provider non è verificata |
| Il pulsante non viene mostrato | Il provider non è attivato, o l'interruttore generale è spento |
| Reindirizza sempre alla pagina di accesso | `state` non corrisponde (cookie cancellati? cross-domain?) |

## Lista di controllo

- [ ] URL di callback inserita byte per byte nel pannello del provider
- [ ] `subject_field` è un campo stabile
- [ ] `email_verified_field` compilato (se il provider lo fornisce)
- [ ] Email richiesta nello scope
- [ ] Un accesso completo effettuato una volta con un account nuovo
