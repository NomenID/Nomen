<h1>Email (SMTP)</h1>

Il sito funziona anche senza SMTP configurato; semplicemente non invia email: l'attivazione della registrazione, il recupero della password e le email di notifica vengono tutti saltati in silenzio, senza errori nella pagina. **Quindi la prima cosa da verificare quando "dopo la registrazione non arriva nessuna email" è se SMTP è configurato.**

## Configurazione

`config/email.php` (oppure le voci `SMTP_*` in `.env`, oppure la sezione `smtp` che l'installer scrive in `config/installed.php`):

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

Priorità: `.env` → `installed.php` → i valori letterali qui. Un `host` vuoto significa che nessuna email viene inviata.

Combinazioni comuni:

| Porta | encryption | Descrizione |
| --- | --- | --- |
| 587 | `tls` | Porta di invio standard; prima in chiaro, poi STARTTLS. **Preferita** |
| 465 | `ssl` | TLS dall'inizio; comune con i provider più vecchi |
| 25 | vuoto | Consegna tra server; molti provider cloud bloccano la 25 in uscita |

`from_email` deve corrispondere al dominio di `host`, altrimenti l'altra parte lo rifiuta. `from_name` è il nome visualizzato; se è vuoto, viene usato il nome del sito.

## I tre record DNS del dominio mittente

SMTP configurato significa solo "si può inviare"; se arriva nella casella di posta dipende da queste tre cose:

| Record | Scopo |
| --- | --- |
| SPF | Dichiarare quali server possono inviare posta per tuo conto. `v=spf1 include:... ~all` |
| DKIM | Firma l'email per dimostrare che non è stata alterata. Il provider ti dà un record TXT; basta aggiungerlo |
| DMARC | Dice all'altra parte cosa fare quando SPF/DKIM falliscono. `v=DMARC1; p=none; rua=mailto:...` |

Inizia con `p=none`, osserva per un po' e raccogli i report, poi stringi a `quarantine` / `reject`. **Se salti SPF e invii direttamente, Gmail lo manderà praticamente dritto nello spam.**

## Politica email

`config/email-policy.php` blocca gli indirizzi chiaramente inventati:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- I domini riservati e i TLD riservati vengono da RFC 2606 / 6761 / 7686; la posta per loro non può mai essere consegnata.
- `blocked_domains` serve all'amministratore del sito per aggiungere domini che non gli piacciono.
- Gli indirizzi bloccati ricevono tutti **lo stesso messaggio** (`EmailPolicy::REJECT_MESSAGE`); le ragioni non sono divise per dominio — darle separatamente equivale a dire a chi chiama "ti manca solo un dominio per passare".

## Limitazione delle email di notifica

L'avviso "nuovo ticket" per l'amministratore viene raggruppato da `admin_notify_window`: quando arriva il primo ticket di una finestra viene inviata una email, gli altri finiscono solo nel database e vengono inviati insieme alla finestra successiva. Default 86400 secondi (al massimo una al giorno).

Gli interruttori per categoria delle notifiche lato utente stanno in `user_notification_settings`; nessuna riga significa default (invia).

## Test

Il modo più rapido è provare con "Password dimenticata":

1. Inserisci un indirizzo email che **può davvero ricevere posta**.
1. Controlla se la pagina riporta successo (inviati o no, la pagina riporta sempre successo — per impedire di sondare se un indirizzo esiste).
1. Controlla la casella di posta; se non arriva, guarda il registro degli errori.

Il registro contiene i risultati della connessione SMTP e i codici di errore. I più comuni:

| Errore | Causa |
| --- | --- |
| `Connection refused` | host / porta sbagliati, oppure l'uscita è bloccata |
| `Authentication failed` | Nome utente o password sbagliati, oppure serve un "codice di autorizzazione" invece della password di accesso |
| `Sender address rejected` | Il dominio di `from_email` non è tra quelli consentiti per questo account SMTP |
| `Certificate verify failed` | Connessione con `ssl` a un servizio che non lo supporta, oppure l'orologio del server è sbagliato |

Verifica rapida dalla riga di comando (senza passare da Nomen):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## Cosa non fare

- **Non mettere l'email di un utente in `from_email`**. Viene trattata come falsificata e finisce dritta nello spam.
- **Non reinviare la stessa email ripetutamente**. La posta di attivazione ha una limitazione (`email_verify_last_sent_at`); bypassarla significa andare incontro a dei rate limit.
- **Non mettere dati privati diversi dal token nel corpo dell'email**. Le email vengono inoltrate e archiviate.
- **Non committare la password SMTP nel repository**. `config/email.php` è un file distribuito con il pacchetto; metti la password in `.env` o `installed.php`.

## Lista di controllo

- [ ] `host` non è vuoto
- [ ] Porta e encryption combaciano (587+tls / 465+ssl)
- [ ] Il dominio di `from_email` corrisponde all'account SMTP
- [ ] SPF / DKIM / DMARC sono tutti configurati
- [ ] Hai ricevuto una email reale almeno una volta
- [ ] Nessun errore di autenticazione nel registro degli errori
