<h1>Collegare provider di identità esterni</h1>

Oltre a GitHub / Google / Microsoft / CaelLabID integrati, puoi collegare qualsiasi provider OAuth2 standard. La configurazione si modifica nel pannello di amministrazione, in «Metodi di accesso», senza scrivere codice.

## Creare nel pannello di amministrazione

Pannello di amministrazione → «Metodi di accesso» → Nuovo provider. Campi:

| Campo | Descrizione |
| --- | --- |
| slug | Usato nell'indirizzo, `/auth/<slug>/redirect` |
| Nome | Testo del pulsante; scrivere la frase inglese originale (passa da `t()`) |
| Tipo | Per ora solo `oauth2` |
| URL di autorizzazione | Dove viene reindirizzato il browser |
| URL del token | Dove si scambia il token |
| URL informazioni utente | Dove si recupera il profilo |
| URL elenco e-mail | Opzionale; per recuperare più indirizzi |
| scopes | Separati da spazi, es. `read:user user:email` |
| Mappatura campi | Quale chiave del loro JSON è l'ID univoco / l'e-mail / il nome visualizzato / l'avatar |
| Metodo di autenticazione del token | `post` (predefinito) o `basic` |

**L'URL di callback ha un formato fisso interno al sito** e viene mostrata in tempo reale nella pagina di amministrazione, con pulsante di copia:

```
https://tuo-sito/auth/<slug>/callback
```

Inseriscila nel pannello dell'altra applicazione. Deve corrispondere **byte per byte**, inclusi http/https e la barra finale.

## Preimpostazioni

Gli indirizzi e la mappatura dei campi dei quattro provider sono preimpostati in `config/identity-providers.php` e vengono riportati alla creazione nel pannello. Modificare questo file influisce solo sui valori iniziali **al momento della creazione**; ciò che è già stato creato nel pannello fa fede secondo il database.

| Preimpostazione | Punti chiave della mappatura |
| --- | --- |
| GitHub | `subject_field: id`; l'e-mail va richiesta a parte tramite `emails_url` |
| Google | Ha `email_verified` |
| Microsoft | Usa `sub` come ID, non `id` |
| CaelLabID | `avatar` è un percorso relativo interno al sito; va aggiunto un prefisso |

## Cosa significa davvero la mappatura dei campi

Il JSON che restituiscono è così (esempio):

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

La mappatura si compila così:

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` è l'**ID univoco** e deve restare stabile. Usare l'e-mail come ID è sbagliato: le e-mail cambiano.
- Lasciare vuoto `email_verified_field` significa **fidarsi dell'e-mail restituita**. Se hanno un indicatore di verifica (es. `email_verified: true`), compilalo; altrimenti anche un'e-mail non verificata può essere unita automaticamente a un account esistente, aprendo la porta all'usurpazione d'identità.
- Se il campo è un **percorso puntato**, viene letto in modo annidato (come `user.email`); vedi i suggerimenti nella pagina di amministrazione.

## Solo le e-mail verificate vengono unite

Quando l'e-mail del provider è **verificata** e coincide con l'e-mail verificata di un account del sito, viene unita a quell'account; altrimenti se ne crea uno nuovo.

Questa regola decide se un'e-mail può essere usata come identità tra siti:

- Verificata → stessa persona, unire.
- Non verificata → potrebbe appartenere ad altri; creare un account separato, non unire.

## Scollegamento e conflitti

In «Impostazioni» l'utente può scollegare un'identità di terze parti. Dopo lo scollegamento l'account resta; semplicemente non si può più accedere da quella via.

Un account può essere collegato a più provider. Se due identità puntano alla stessa e-mail ma una non è mai stata verificata, ognuna avrà il proprio account: è il comportamento previsto.

## Insidie dei provider personalizzati

- **PKCE**: se il provider richiede PKCE (`S256`), va spuntato alla creazione nel pannello; Nomen genera e verifica da solo il verifier.
- **Metodo di autenticazione del token**: GitHub usa `post`; alcuni servizi accettano solo `Authorization: Basic`. Se è sbagliato, compare `invalid_client`.
- **Separatore degli scope**: quasi tutti usano gli spazi. Pochi servizi vogliono le virgole; quelli richiedono un'implementazione personalizzata.
- **L'URL informazioni utente richiede il token**: Nomen invia automaticamente `Authorization: Bearer <token>`.
- **La risposta non è JSON**: alcuni servizi restituiscono un formato modulo o richiedono un'intestazione `Accept` specifica; quelli richiedono un adattatore dedicato.

## Risoluzione dei problemi

Se il flusso di accesso si blocca, controlla prima su quale dominio si ferma il browser:

| Si ferma su | Spiegazione |
| --- | --- |
| il loro dominio | Fatti loro: account non collegato, applicazione non autorizzata, URL di callback non registrata |
| `/auth/<slug>/callback` del sito ma 500 | Mappatura dei campi o scambio del token errato; controlla il registro errori |
| Di nuovo su `/login` del sito, senza accesso | `state` nel callback non corrisponde, oppure la logica di creazione utente ha rifiutato (e-mail bloccata da una policy) |

Il registro contiene il codice di stato e il corpo dell'errore restituiti dall'altra parte; **non contiene token**.

## Lista di controllo

- [ ] L'URL di callback è stata inserita byte per byte nel loro pannello
- [ ] `subject_field` usa un campo stabile
- [ ] `email_verified_field` compilato (se lo forniscono)
- [ ] Gli scope richiedono l'e-mail (altrimenti non la ottieni)
- [ ] Il provider è abilitato nel pannello
- [ ] Accesso effettuato una volta con un nuovo account tramite loro; confermato che creare l'account e accedere funzionano
