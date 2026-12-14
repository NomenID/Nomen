<h1>Piattaforma aperta</h1>

Un ingresso in self-service per le applicazioni di terze parti: gli sviluppatori si registrano, creano applicazioni OAuth, modificano l'indirizzo di callback e gli scope. **Le applicazioni possono essere create nel pannello anche senza installarlo**;  l'`OAuthClients` del nucleo non dipende dai plugin.

## Dove si attiva

`config/plugins/open-platform.json`:

```json
{"base_path": "/open"}
```

Modificabile dalla pagina «Punto di accesso» del pannello. Indirizzo predefinito `/open`.

## Cosa possono fare gli sviluppatori

| Indirizzo | Funzione |
| --- | --- |
| `/open` | Home page del portale |
| `/open/dashboard` | Le mie applicazioni |
| `/open/apps/create` | Crea applicazione |
| `/open/apps/{clientId}` | Dettagli, modifica configurazione, reset del secret, eliminazione |
| `/open/settings` | Profilo sviluppatore |

Gli amministratori vedono tutte le applicazioni nella pagina «Applicazioni» del pannello e possono attivare o disattivare account di sviluppatori nella pagina «Sviluppatori».

## Dopo la disattivazione

Le applicazioni restano e possono ancora autorizzare; solo che gli sviluppatori non vedono più l'interfaccia di gestione. I flussi di autorizzazione e token del nucleo non sono per nulla influenzati.

## Dettagli

Tabelle dati, elenco delle rotte, insidie: vedi [Plugin ufficiale / Open Platform](plugins/open-platform.nomen). Come gli integrati usano queste applicazioni per ottenere l'identità: vedi [OpenID Connect](oidc.nomen).
