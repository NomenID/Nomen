<h1>Politica di sicurezza</h1>

Questa pagina spiega "quali impostazioni di fabbrica sono legate alla sicurezza e non vanno toccate". Gli aspetti a livello di distribuzione (nginx, permessi, backup) sono in [Reverse proxy](integrate/reverse-proxy.nomen) e [Backup e ripristino](integrate/backup-restore.nomen).

## Hash delle password

Algoritmo e parametri sono in `config/passwords.php`, con predefinito `auto`: se l'host ha Argon2id e `memory_limit` lo consente (PHP richiede 64 MiB di default), viene usato Argon2id; altrimenti si ripiega automaticamente su bcrypt.

- Gli host con poca memoria non devono passare subito a bcrypt: abbassare Argon2id ai parametri minimi di OWASP, `'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1`, è più conveniente. Nota: vale solo per i nuovi hash; gli hash Argon2id esistenti, in verifica, allocano comunque memoria in base al proprio `memory_cost`.
- Un PHP compilato del tutto senza Argon2 ripiega su bcrypt, con una riga `[SECURITY] 密码哈希配置已降级` nel log; la salute del sito lo segnala come `recommended`.
- Nel percorso bcrypt il pepper passa da un pre-hash HMAC-SHA-384, evitando il troncamento a 72 byte di bcrypt.
- Cambiare algoritmo / parametri**non blocca gli utenti esistenti**: la verifica segue l'algoritmo dell'hash salvato nel database.
- Gli hash vecchi vengono riscritti automaticamente all'accesso riuscito (`upgrade => 'on_login'`); anche gli hash storici senza pepper seguono lo stesso percorso. Impostarlo su `off` si limita ad attendere che gli utenti cambino la propria password.
- **Non chiamare `password_hash` direttamente nei controller**; passare sempre da `Nomen\Src\Password`, altrimenti al cambio di algoritmo qualche hash viene perso.

## Pepper

Il pepper viene aggiunto dopo il testo in chiaro (Argon2id) oppure usato come chiave HMAC (bcrypt); non viene mai salvato nel database.

- Vive in `APP_PEPPER` in `.env` (o in `pepper` in `installed.php`).
- **Non cambiarlo mai quando esistono utenti**: cambiarlo fa fallire ogni controllo della password e non si può annullare.
- Se non impostato, all'avvio il log scrive `[SECURITY] APP_PEPPER 未配置`.

## CSRF

Ogni modulo POST porta un token, emesso da `Csrf::field()` e verificato da `Csrf::verify()`.

- I gestori POST di un plugin devono chiamare `Csrf::verify()` da soli; il livello di routing non lo fa.
- Anche i moduli di scrittura delle API del sito devono validare (il core applica solo i permessi di lettura).
- Quando i moduli admin usano `data-admin-ajax`, il livello esterno subentra sul token, ma**il modulo deve comunque contenere `Csrf::field()`**.

## Protezione dell'accesso

| Impostazione | Predefinito | Scopo |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Captcha richiesto quando i tentativi di accesso di un singolo IP al minuto superano questo valore |
| `login_ip_hard_limit` | 20 | Limite rigido per IP al minuto; oltre, le richieste vengono rifiutate del tutto |
| `login_failed_method_ttl` | 900 | Per quanto tempo viene conservato il promemoria "quel metodo è appena fallito" |
| `two_factor_pending_ttl` | 600 | Validità della sessione di verifica in due passaggi in attesa |

Il rate limiting è per**IP**. Con un CDN davanti, l'IP reale deve essere trasmesso, altrimenti un intero ufficio condivide un unico bucket di rate limiting.

## Limiti di rate delle API

| Endpoint | Limite |
| --- | --- |
| `POST /oauth/token` | 30 al minuto per IP |
| `GET /api/userinfo` | 60 al minuto per IP |
| `GET /api/token-info` | 30 al minuto per IP |
| `GET /api/version` | 60 al minuto per IP |
| `GET /auth/<slug>/redirect` | 120 al minuto per IP |

Oltre il limite si restituisce 429 con `Retry-After`.

## Sessioni

| Voce | Valore |
| --- | --- |
| Visitatori non autenticati | `session_lifetime` (2 ore) |
| Validità scorrevole dopo l'accesso | `login_ttl` (30 giorni, rinnovata a ogni visita) |
| Limite rigido dopo l'accesso | `login_max_ttl` (90 giorni, contati dal momento dell'accesso) |
| Dispositivi pubblici | Cookie di sessione del browser, non valido alla chiusura del browser |

Il `gc_maxlifetime` di PHP è alzato a 90 giorni (PHP può impostarlo solo globalmente), quindi anche i dati lato server delle sessioni anonime vengono conservati per 90 giorni.

## Token

- I token access / refresh sono**salvati solo come hash**; il testo in chiaro viene restituito solo nel momento unico dell'emissione.
- Codici di autorizzazione 10 minuti, access 1 ora, refresh 180 giorni.
- Un refresh invalida subito il token vecchio (rotazione).
- `sub` è generato per applicazione; gli account non possono essere incrociati tra applicazioni.

## Header di risposta

Impostati globalmente in `public/index.php`:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

L'HSTS viene aggiunto in modo uniforme da nginx e non ripetuto nel codice. **Non stringere la CSP fino a vietare gli script inline** — il layout ha script inline che prevengono il flash, e bloccarli causa una pagina bianca.

## Upload

- Avatar: 135×135, massimo 2MB, finiscono in `public/assets/avatars/`.
- I documenti di supporto finiscono in `public/assets/recovery/`, 1MB ciascuno, fino a 5.
- Gli asset statici dei plugin servono solo i tipi in whitelist (css/js/immagini/font/json) e i percorsi non possono uscire da `assets/`.
- **Le directory di upload non devono eseguire PHP**: i `.php` sotto `public/assets/*` devono essere rifiutati da nginx.

## Interruttore di debug

`APP_DEBUG` in `.env`: quando è attivo, le pagine 500 includono tipo di eccezione, riga del file e stack trace.

**Tienilo spento in produzione. Sempre.** Controlla prima della consegna:

```bash
grep -i '^APP_DEBUG' .env
```

## Plugin e skin

I plugin girano con PHP a pieni privilegi, e i template delle skin sono `require`ati direttamente. **Installare un'estensione di terze parti significa consegnarle i privilegi a livello di codice del sito**; installa solo quelle di cui ti fidi. Gli invarianti del core (password, verifica in due passaggi, revisione del recupero)**non sono esposti come hook che possono cambiare l'esito**.

## Politica delle password

Non esiste una regola di complessità imposta (lunghezza, classi di caratteri) — regole del genere danno poco beneficio reale e generano `Password1!`. Ciò che conta davvero:

- Argon2id (bcrypt quando l'host non lo supporta) + un pepper;
- rate limiting dell'accesso + captcha;
- verifica in due passaggi opzionale;
- il flusso di recupero dell'account richiede una revisione manuale.

Per aggiungere le tue regole, aggiungi la validazione in `handleRegister`; l'hashing passa sempre da `Nomen\Src\Password`, non chiamare `password_hash` direttamente nei controller.

## Checklist di autoverifica

- [ ] `APP_PEPPER` è casuale, con backup e mai cambiato
- [ ] `APP_DEBUG` è spento in produzione
- [ ] Il CDN trasmette l'IP reale (così il rate limiting ha senso)
- [ ] Le directory di upload non eseguono PHP
- [ ] Sono installati solo plugin / skin di cui ti fidi
- [ ] La verifica in due passaggi è attiva dove serve e SMTP funziona
- [ ] I file di backup non sono nella web root
