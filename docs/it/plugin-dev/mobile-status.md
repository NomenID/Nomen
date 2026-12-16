<h1>Stato mobile e conferma sul telefono</h1>

Lo stato che i client mobili interrogano (per esempio le richieste di accesso in attesa di conferma) arriva da un unico endpoint, `GET /api/mobile/status`. I plugin aggiungono le proprie sezioni tramite l'hook `mobile.status`. Il core definisce solo l'involucro e non dipende da alcun plugin.

## Endpoint

| Endpoint | Scopo |
| --- | --- |
| `GET /api/mobile/status` | Aggrega lo stato mobile; i plugin restituiscono le sezioni |
| `POST /api/mobile/device-token` | Il server di un'app scambia il proprio token di accesso OAuth con un token dispositivo di lunga durata |

`/api/mobile/status` accetta due tipi di autenticazione:

- `Authorization: Bearer <access token>`: un token di accesso OAuth o un token dispositivo che porta lo scope `mobile.status`.
- Sessione del browser sulla stessa origine: usata da una pagina di conferma; controllata solo quando non è presente un token Bearer.

Il parametro di query `access_token` non è accettato. Un token mancante restituisce 401; un token senza `mobile.status` restituisce 403 con `missing_scope: ["mobile.status"]` così il client può riautorizzare. Le risposte portano `Cache-Control: no-store` e hanno un limite di frequenza per token/sessione; oltre il limite restituiscono 429 con `poll_after`.

## Risposta

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` è in secondi. Il valore di primo livello è il suggerimento a riposo (15 di default); una sezione può chiedere un valore più piccolo quando ha lavoro (per esempio 1–2 mentre ci sono richieste in attesa), e i client usano il valore più piccolo presente. I plugin omettono la propria sezione quando non c'è nulla da segnalare; senza listener `mobile.status` la risposta ha comunque `ok` e `sections` vuoto. Se un callback lancia un'eccezione, manca solo la sua sezione. Se l'intera risposta supera 64 KB, le sezioni vengono scartate dalla fine e viene aggiunto `truncated: true`.

## Scope

La tabella degli scope del core contiene `mobile.status` (rischio medio). I plugin registrano i propri scope tramite `oauth.scopes`; una sezione che legge dati sensibili deve controllare `context.scopes` per il proprio scope, non solo lo scope di base `mobile.status` — altrimenti un token rilasciato prima dell'installazione del plugin vedrebbe automaticamente i nuovi dati.

## L'hook mobile.status

Con il normale `Hooks::filter`, un'eccezione in un callback interromperebbe l'intera catena; l'aggregazione dello stato isola ogni callback. Equivale a `Hooks::filterIsolated('mobile.status', [], $context)`:

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` contiene `user_id`, `scopes` (gli scope concessi al token; tutti gli scope con l'autenticazione di sessione), `via` (`token` / `session`), `client_id`, `user_agent` e `ip`. Regole:

- Sola lettura, senza effetti collaterali, serializzabile in JSON; la chiave della sezione è lo slug del plugin.
- Non mettere scritture nell'endpoint di stato (approva/annulla usano ancora gli endpoint POST del plugin).
- La risposta di stato non viene mai messa in cache tra diverse richieste.

## Token dispositivo

Un'app mobile di solito non può chiamare direttamente il sito ID dopo l'accesso. Il suo server può scambiare il proprio token di accesso con un token dispositivo a durata maggiore che porta scope specifici:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

Restituisce `token` (usato allo stesso modo in `Authorization: Bearer`), `token_type`, `expires_in` e `scope`. Se `scope` viene omesso, vengono usati tutti gli scope del token principale; gli scope richiesti devono già appartenere al token principale, e quelli mancanti restituiscono 403 + `missing_scope`. La durata è controllata da `device_token_ttl` in `config/app.php` (30 giorni di default); i token dispositivo vivono nella stessa tabella dei token di accesso normali e possono essere revocati allo stesso modo.

## Disciplina del polling

- Esegui il polling solo in primo piano; fermati quando la pagina è nascosta o l'app va in background, e controlla una volta al ritorno.
- A riposo usa `poll_after` di primo livello (15 secondi di default). Mentre ci sono richieste in attesa, usa il valore della sezione (di solito 1–2 secondi).
- Su 429 fai backoff in base a `poll_after` / `Retry-After`; fai backoff anche sugli errori.
- Non c'è push. Un telefono senza né la pagina né l'app aperta non riceve nulla; tieni l'accesso tramite QR o un altro fallback nella pagina di accesso del computer.

## Implementazione di riferimento

Il plugin `device-login` incluso è un esempio completo: sul computer, `/device-login/start` prende l'account e mostra un codice a due cifre; sul telefono, `/device-login/confirm` o un'app esegue il polling con un token che porta gli scope `mobile.status` + `device-login` e approva o annulla tramite `POST /device-login/approve` / `deny`.
