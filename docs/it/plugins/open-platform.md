<h1>Open Platform: portale per sviluppatori</h1>

Un punto d'accesso self-service per le applicazioni di terze parti: registrarsi come sviluppatore, creare app OAuth, vedere le proprie app, modificare l'URL di callback e gli scope. Anche senza attivare questo plugin, gli amministratori possono comunque creare app nella pagina «App» del pannello di amministrazione: il nucleo `OAuthClients` non dipende dal plugin.

## Installazione

Incluso nel pacchetto e attivo per impostazione predefinita. Se non lo vuoi, rimuovilo da `enabled`: `/open` scompare subito e le app esistenti continuano ad autorizzare normalmente.

## Configurazione

`config/plugins/open-platform.json`:

```json
{
    "base_path": "/open"
}
```

Modificabile dalla pagina «Punti di accesso» del pannello di amministrazione.

## Quali indirizzi apre

| Indirizzo | Per chi | Cosa fa |
| --- | --- | --- |
| `GET /open` | Pubblico | Home page del portale, presenta cosa si può fare |
| `GET /open/dashboard` | Con accesso | Elenco delle mie app |
| `GET /open/settings` | Con accesso | Profilo dello sviluppatore |
| `POST /open/register` | Con accesso | Registrarsi come sviluppatore |
| `POST /open/profile` | Con accesso | Modificare il profilo dello sviluppatore |
| `GET/POST /open/apps/create` | Con accesso | Creare una nuova app |
| `GET /open/apps/{clientId}` | Con accesso | Dettagli dell'app |
| `POST /open/apps/{clientId}/update` | Con accesso | Modificare URL di callback, scope e nome |
| `POST /open/apps/{clientId}/reset-secret` | Con accesso | Reimpostare il secret (il vecchio decade immediatamente) |
| `POST /open/apps/{clientId}/delete` | Con accesso | Eliminare l'app |

Nel pannello di amministrazione c'è anche la pagina «Sviluppatori» (`/admin/developers`), dove l'amministratore può vedere tutti gli sviluppatori e attivare o disattivare qualsiasi account.

## Dati

| Tabella | Cosa contiene |
| --- | --- |
| `developers` | Profili degli sviluppatori: account proprietario, nome, icona, hash del token API, stato |
| `oauth_clients` | L'app stessa (tabella del nucleo); `developer_id` punta allo sviluppatore |

Gli sviluppatori vedono solo le app il cui `developer_id` è il loro. **Questo controllo di appartenenza vive nel plugin**, il nucleo non c'entra.

## Divisione dei compiti con il nucleo

| Compito | Chi lo fa |
| --- | --- |
| Creare / modificare / eliminare app | Il plugin (possibile anche dal pannello di amministrazione) |
| Pagina di autorizzazione, emissione del codice, scambio con il token | Nucleo `OAuthController` |
| Registro delle autorizzazioni dell'utente | Nucleo `user_authorizations` |
| Colonna «Sviluppatore» nell'elenco delle app | Il plugin la aggiunge tramite l'hook `admin.apps.list` |

Quindi, disattivando il plugin, le app restano e possono ancora autorizzare; solo gli sviluppatori non vedono più l'interfaccia di gestione.

## Insidie

- **Il secret viene mostrato una sola volta**. Dopo la reimpostazione, il vecchio secret decade immediatamente e l'integratore perde la connessione: avvisa l'utente prima di reimpostarlo.
- **L'URL di callback deve corrispondere byte per byte**. Dopo la modifica nel portale, informa l'integratore di modificarlo a sua volta; altrimenti `invalid_grant`.
- **Sviluppatore ≠ amministratore**. Gli sviluppatori possono creare app, ma non entrare nel pannello di amministrazione; l'amministratore può modificare la configurazione di qualsiasi app.
- **Eliminare un'app non revoca i token già emessi**. Anche dopo l'eliminazione, gli access\_token già ottenuti dagli utenti restano validi fino alla scadenza.

## Lista di controllo

- [ ] `base_path` non entra in conflitto con altre route
- [ ] La home page del portale si apre
- [ ] Con un account normale, completare «Registrarsi come sviluppatore → Creare un'app → Ottenere il secret»
- [ ] La pagina di autorizzazione della nuova app conferma normalmente
