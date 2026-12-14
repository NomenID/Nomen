<h1>Accesso con codice API</h1>

L'accesso con codice API è un plugin incluso (`plugins/api-code/`), **non abilitato per impostazione predefinita**. Registra un nuovo metodo di accesso: l'utente associa un identificativo (numero di telefono, e-mail o qualsiasi cosa raggiungibile dalla tua API); all'accesso, il sito invia il codice di verifica tramite l'endpoint HTTP che configuri. Inserisci il codice e sei dentro. Funzionano i gateway SMS, i servizi di invio e-mail via API e i webhook self-hosted.

## Attivazione

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

Se il plugin è installato ma non è configurato alcun endpoint di invio, questo metodo **non appare** nella pagina di accesso; occupa solo una pagina `/api-code`. La configurazione si trova in `config/plugins/api-code.json`:

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "你的密钥" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "短信验证码",
    "base_path": "/api-code"
}
```

| Chiave | Descrizione |
| --- | --- |
| `url` | **Obbligatoria**. Il metodo appare nella pagina di accesso solo se non è vuota; svuotarla lo disattiva |
| `method` | `POST` (predefinito) o `GET`. In modalità GET metti tu stesso `{{identifier}}` / `{{code}}` nell'URL; i valori vengono codificati nell'URL |
| `headers` | inviati così come sono; scrivi qui la chiave segreta, non committarla nel repository |
| `body` | modello del corpo POST; `{{identifier}}` e `{{code}}` vengono sostituiti così come sono; il Content-Type lo dichiari tu in headers |
| `timeout` | secondi, 1–15, predefinito 5 |
| `label` | nome mostrato nella pagina di accesso; per impostazione predefinita «Codice di verifica API» dal dizionario |
| `base_path` | indirizzo della pagina del plugin, predefinito `/api-code`; modificabile anche in «Mount» nell'amministrazione |

Una risposta 2xx dell'interfaccia conta come invio riuscito; il plugin non analizza il corpo della risposta del gateway. **Le API dei provider cloud con firma della richiesta** (SMS firmati HMAC di Alibaba Cloud o Tencent Cloud, quel genere) non si adattano a questo modello generico: mettici davanti un tuo servizio di inoltro.

## Associazione

Dopo l'accesso, l'utente visita `/api-code`: aggiungi un identificativo → ricevi il codice e conferma → associazione riuscita. Anche l'associazione richiede di superare un codice di verifica, quindi vengono associati solo identificativi davvero raggiungibili. Ogni account può associarne al massimo 5; il primo diventa automaticamente l'identificativo principale; l'identificativo principale si può cambiare e, una volta eliminato, il più vecchio rimasto subentra automaticamente.

Un identificativo è unico a livello globale e punta a un solo account: all'accesso non c'è ambiguità di «scelta dell'account».

## Accesso

La pagina di accesso mostra l'opzione «Codice di verifica API» (o il nome che configuri). Dopo: inserisci l'identificativo → ricevi il codice → inserisci il codice → accesso effettuato. Il flusso corrisponde all'accesso con codice e-mail: la verifica in due passaggi scatta quando prevista e gli account non attivati arrivano comunque alla pagina di attivazione.

## Comportamento di sicurezza

- I codici sono memorizzati solo come hash, validi 10 minuti e invalidati dopo 5 tentativi errati; un nuovo invio sostituisce il vecchio codice.
- Limite di invio: uno per identificativo ogni 60 secondi, 10 per IP all'ora (dipende da Redis; se Redis non è disponibile, la richiesta passa, in linea con la politica del nucleo).
- La pagina di accesso non distingue se l'identificativo esiste o meno; un identificativo non associato riceve lo stesso messaggio «inviato», evitando l'enumerazione degli account.
- Un invio fallito scrive solo nel log; lo stato del gateway non viene mai esposto nell'interfaccia.

## License

Apache-2.0; vedi [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) nel repository del plugin.
