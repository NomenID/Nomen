<h1>OpenID Connect</h1>

Nomen offre sia OAuth 2.0 sia OpenID Connect. Ciò che riceve la parte integratrice è «chi è questo utente», senza alcun altro dato del sito:

- Ti serve solo l'identità e sei disposto a chiamare `/api/userinfo` da solo: usa il flusso del codice di autorizzazione OAuth 2.0.
- Client OIDC standard: leggi il documento di discovery e prendi l'identità direttamente da `id_token`, senza richiamare un'interfaccia.

**Nessun interruttore necessario**: è sempre disponibile quando PHP ha l'estensione openssl; senza openssl viene fornito solo OAuth normale e non viene emesso alcun `id_token`.

## Crea prima un'app

Creane una nella sezione «App» del pannello di amministrazione, oppure sulla piattaforma aperta (con `open-platform` installato) lascia che gli sviluppatori la creino da soli. Due cose da compilare:

| Campo | Descrizione |
| --- | --- |
| URL di callback | Dove va il codice di autorizzazione. **Deve corrispondere byte per byte**, nemmeno una barra in più |
| scope | Spunta gli scope consentiti |

A creazione completata ottieni `client_id` e `client_secret`. **Il secret viene mostrato una sola volta**; se lo perdi, si può solo resettare. Le app che hanno bisogno di PKCE possono spuntare «Forza PKCE» sull'app (`oauth_clients.pkce_required`).

CaelLabID è una di queste istanze, con la sua piattaforma aperta su [https://id.caellab.com/open](https://id.caellab.com/open); le altre istanze di Nomen sostituiscono il dominio degli esempi con il proprio.

## Scope e rischi

La pagina di autorizzazione è organizzata per livello di rischio: gli scope a basso rischio sono spuntati per impostazione predefinita, quelli a rischio medio e alto no e l'utente deve spuntarli; se viene spuntato un rischio medio o alto, prima dell'invio appare un'altra conferma.

| scope | Rischio | Cosa concede |
| --- | --- | --- |
| `openid` | basso | Concesso sempre, solo `sub` |
| `profile` | basso | Nome utente, nome visualizzato, avatar |
| `email` | medio | L'email verificata |
| `gender` | medio | Sesso |
| `birthdate` | medio | Data di nascita, `YYYY-MM-DD` |
| `country` | medio | Paese / Regione (`ISO 3166-1 alpha-2`) |
| `bot.keys` | alto | Emette chiavi Bot per conto dell'utente; le chiavi possono scrivere per suo conto |

I livelli si modificano in `scope_risks` di `config/app.php` e accettano solo `low` / `medium` / `high`; gli scope aggiunti dai plugin contano come `high` se non dichiarano un rischio. Se dopo una modifica l'elenco degli scope nel documento di discovery non si aggiorna, la mancanza è qui.

Sui siti con `quick-central-login` installato, le app di prima parte saltano del tutto la conferma — è progettato sul principio «questa app appartiene al sito stesso»; come unico indizio per l'utente resta `spicallogin` nel callback.

## Endpoint

| Indirizzo | Scopo |
| --- | --- |
| `/.well-known/openid-configuration` | Documento di discovery: endpoint, scope, algoritmi di firma; i client standard di solito leggono solo questo |
| `/oidc/jwks.json` | Chiavi pubbliche di firma dell'`id_token` (RS256), con `kid` |
| `/oauth/authorize` | La pagina di autorizzazione (condivisa tra OAuth e OIDC) |
| `/oauth/token` | Scambiare il codice di autorizzazione con token, aggiornare i token |
| `/api/userinfo` | Leggere le informazioni utente (Bearer) |
| `/api/token-info` | Verificare se un token è valido |
| `/oauth/revoke` | Revocare un token |

L'`issuer` del documento di discovery proviene da `base_url`; la parte integratrice valida `iss` in base a quello.

**nginx deve far passare `/.well-known/`**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Il sintomo della mancanza: «il documento di discovery dà 404, tutti gli altri endpoint funzionano» — facile da scambiare per OIDC non implementato.

## Flusso del codice di autorizzazione

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

Dopo la conferma dell'utente, si viene reindirizzati indietro:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state` va assolutamente validato**, altrimenti è CSRF.
- **`spicallogin` è solo un marcatore di «accesso rapido»**; non confrontare il suo valore (differisce tra i siti), trattalo come un indizio quando lo vedi.
- `code` è valido **10 minuti** e viene invalidato subito dopo un solo utilizzo.

Scambio con un token:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

Puoi anche mettere `client_id` / `client_secret` nel form; entrambe le modalità sono supportate. Risposta:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## Token

| Tipo | Validità |
| --- | --- |
| Codice di autorizzazione | 10 minuti |
| access\_token | 1 ora |
| refresh\_token | 180 giorni; **un solo aggiornamento invalida subito il vecchio** |

I token sono memorizzati solo come hash; una volta emessi, nemmeno il sito può recuperare il testo in chiaro. La revoca si fa con `POST /oauth/revoke` (`token` + opzionalmente `token_type_hint=access_token|refresh_token`); risponde sempre 200. Autenticazione del client: `client_id` + `client_secret` (client riservati) o solo `client_id` (client pubblici), anche con Basic.

All'aggiornamento, la validità del nuovo `refresh_token` ricomincia da 180 giorni.

## id\_token

L'`id_token` è un JWT firmato con RS256, il cui `kid` corrisponde al JWKS.

| claim | Quando c'è | Descrizione |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | sempre | `aud` è il client\_id; `exp` segue `access_token_ttl` |
| `nonce` | quando la richiesta di autorizzazione portava un `nonce` | Riscritto così com'è; il client lo confronta da solo |
| `preferred_username` / `name` / `picture` | quando lo scope include `profile` | `picture` è un indirizzo assoluto |
| `email` / `email_verified` | quando lo scope include `email` |  |
| `gender` | quando lo scope include `gender` | I valori li decide `config/genders.php` |
| `birthdate` | quando lo scope include `birthdate` | `YYYY-MM-DD`; se non compilato, questo claim non esce |
| `country` | quando lo scope include `country` | `ISO 3166-1 alpha-2` |

**Il `sub` è a livello di app**: la stessa persona riceve `sub` diversi in app diverse, ed è lo stesso valore restituito da `/api/userinfo`. Per collegare tra app servono altri mezzi.

All'aggiornamento del token viene emesso di nuovo anche l'`id_token`, ma il `nonce` non viene più riscritto (la specifica lo richiede solo al passo del codice di autorizzazione).

## Chiavi di firma

Al primo utilizzo viene generata una RSA 2048 e salvata in `data/oidc-key.json` (0600, non entra nel repository né nel pacchetto di release).

- **Eliminare questo file equivale a cambiare chiave**: gli integratori che hanno messo in cache il JWKS devono riscaricarlo, e ogni id\_token già emesso fallisce la validazione.
- Condividere la chiave tra più macchine richiede di condividere `data/`.
- Senza openssl, `jwks.json` restituisce una lista vuota e `/oauth/token` non emette `id_token`; il resto procede normalmente.

## Validare id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**Non limitarti a leggere il payload senza verificare la firma**: l'`id_token` è un JWT, il payload è base64 — chiunque può modificarlo.

## Informazioni utente

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

I campi sono concessi in base allo scope: `openid` dà `sub`; `profile` dà `username` / `display_name` / `avatar`; `email` dà `email` / `email_verified`; `gender` dà `gender`; `birthdate` dà `birthdate` (`YYYY-MM-DD`). Quando gli ultimi due non sono compilati, viene restituito `null` e l'integratore può pulire i vecchi valori in base a quello. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` può essere un percorso relativo al sito**; anteponi l'indirizzo del sito prima di usarlo.
- **Il `sub` è a livello di app**; non usarlo per riconoscere la stessa persona tra app diverse.

|  | id\_token | userinfo |
| --- | --- | --- |
| Forma | Token firmato monouso | Va chiamato con Bearer ogni volta |
| `picture` | Indirizzo assoluto | `avatar` è un percorso relativo al sito |
| Personalizzazione dei claim | Hook `oidc.claims` | Hook `userinfo.claims` |

I due hook non comunicano: `oidc.claims` influisce solo sull'id\_token.

## Limite di frequenza

| Endpoint | Limite (per IP richiedente) |
| --- | --- |
| `/oauth/token` | 30 al minuto |
| `/api/userinfo` | 60 al minuto |
| `/api/token-info` | 30 al minuto |

Oltre il limite risponde 429, con l'intestazione `Retry-After`. **Per le chiamate tra server non scambiare un token per ogni utente**; tieni l'access\_token in cache fino alla scadenza.

## Errori

Formato unificato:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Cause comuni |
| --- | --- |
| `invalid_client` | client\_id / secret errati, o metodo di autenticazione sbagliato |
| `invalid_grant` | Codice scaduto, già usato, o redirect\_uri non corrispondente |
| `invalid_request` | Parametri mancanti o `response_type` errato |
| `invalid_scope` | Richiesto uno scope non spuntato |
| `rate_limited` | Attivato il limite di frequenza |

La mancata corrispondenza del `redirect_uri` è la più comune. Durante il debug stampa i due indirizzi e confrontali carattere per carattere, prestando attenzione alla barra finale, a http/https e al numero di porta.

## Test

Senza un account reale puoi verificare gran parte:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

Se la struttura è corretta e `kid` corrisponde alla chiave pubblica, la catena di firma funziona. Un login reale richiede comunque che l'utente approvi l'autorizzazione (forse più una verifica in due passaggi).

## Insidie

- **Il proxy inverso fa passare solo `/oauth/*`**: il documento di discovery dà 404.
- **Cloudflare ha messo in cache `/.well-known/*`**: dopo la rotazione della chiave, gli integratori ricevono ancora il vecchio. Dai a questo percorso una cache breve.
- **`iss` e `base_url` non concordano**: il dominio è cambiato ma `base_url` no, quindi la validazione di `iss` di tutti gli integratori fallisce.
- **Permessi del file della chiave privata**: `data/oidc-key.json` deve essere 0600 e appartenere a `www`.
- **Una barra in più nel `redirect_uri`**: lo scambio del codice di autorizzazione con un token fallisce subito con `invalid_grant`.

## Lista di controllo

- [ ] Il documento di discovery risponde 200 e `issuer` è l'indirizzo corretto
- [ ] `jwks.json` ha un `kid`
- [ ] nginx fa passare `/.well-known/`
- [ ] `data/oidc-key.json` è nei backup
- [ ] `state` è stato validato
- [ ] Firma verificata e `iss` / `aud` / `exp` / `nonce` validati
- [ ] `sub` è usato come chiave primaria dell'utente, non l'email
- [ ] `refresh_token` è salvato e gestito «il vecchio è invalidato»
- [ ] I token sono in cache fino alla scadenza, non scambiati a ogni richiesta
