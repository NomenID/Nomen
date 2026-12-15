# Hook: accesso e account

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice: le modifiche manuali verranno sovrascritte.
>
> Fonte: `docs-internal/docmeta/hooks.json` e i punti di chiamata di `Hooks::filter` / `Hooks::emit` nel codice

## Hook di questo gruppo

| Hook | Tipo | Argomenti | Quando |
|---|---|---|---|
| `auth.human_check` | filter | check, context | verifica umana durante il rendering e l'invio delle pagine di accesso / registrazione; `check` è `required` (se serve un CAPTCHA) / `verified` (se è già stato superato), `context` contiene page (login / register), stage (render / verify), identifier, ip, user_agent. I plugin possono sostituire il CAPTCHA aritmetico centrale con schemi come PoW: con `verified=true` il CAPTCHA non è più richiesto e con `required=false` non viene mostrato nemmeno il campo di input |
| `auth.login.accounts` | filter | accounts, identifier | Dopo che il login ha risolto gli account candidati e prima della verifica di password / codice di verifica / chiave temporanea; `accounts` contiene solo campi pubblici (id / username / display_name / email / avatar / status / role / stato di verifica email e 2FA / locale / skin / as_primary, deliberatamente senza password_hash). I plugin possono eliminare o riordinare i candidati per id; gli id sconosciuti e duplicati vengono ignorati, il core li ricompila sulla riga originale |
| `auth.login.addresses` | filter | options, userId, context | Quando l'accesso con nome utente richiede all'utente di scegliere l'indirizzo di ricezione tra più email collegate; `options` contiene solo id / indirizzo mascherato / is_primary, `context` contiene is_ajax. Restituire un array sostituisce l'elenco dei candidati |
| `auth.login.candidates` | filter | options, accounts, context | Quando un'email corrisponde a più account e si renderizzano i candidati “Scegli account”; `options` sono id / username / display_name / avatar / as_primary inviati al frontend, `accounts` sono i candidati grezzi (senza hash), `context` contiene identifier / is_ajax. Restituire un array sostituisce l'elenco dei candidati |
| `auth.login.failed` | run | message, userId, context | l'uscita unificata per il fallimento dell'accesso (dopo la scrittura della voce del registro attività); `context` porta method, identifier, ip, is_ajax e anche decision quando uno screening dei rischi respinge il tentativo |
| `auth.login.pre` | filter | screen, context | punti di ingresso di accesso basati sulle credenziali prima della verifica delle credenziali / dell'istituzione della sessione (password, codice email, accesso di terze parti). `screen` è `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` contiene method, identifier, accounts (solo id / username / email), ip, user_agent, is_ajax. `challenge` fa sì che il tentativo successivo richieda un CAPTCHA con immagine; i plugin non vedono mai la password e non possono far passare l'utente senza verifica |
| `auth.notice` | filter | html | sotto l'intestazione della pagina di accesso / registrazione; il valore restituito viene emesso così com'è e vale per entrambi i percorsi di rendering, PHP e Vue |
| `auth.page` | run | page, context | prima del rendering della pagina di accesso / registrazione / chiave temporanea; `page` è `login` / `register` / `fast-pass`, i plugin possono in questo passaggio impostare cookie del dispositivo o preconfigurare lo stato della sfida |
| `auth.register.pre` | filter | screen, context | prima che la pagina di registrazione centrale e la creazione di account di terze parti scrivano nel database; `screen` ha la stessa forma di `auth.login.pre`, `context` contiene username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | dopo la modifica dell'avatar e la sua scrittura nel database; nessuno dei due nomi file porta il prefisso `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | Prima che l'eliminazione dell'account scriva il log attività ed elimini i dati (eliminazione dal pannello, sudo `user delete`, cancellazione self-service degli account non attivati passano tutte di qui); `screen` ha la stessa forma degli hook di sicurezza password / recupero (allow / block / degraded, in caso di block message è il motivo del fallimento), `context` contiene user_id, username, email, actor_id, actor_username, source (admin / self). block interrompe l'eliminazione |
| `user.deleted` | run | userId, username, email | prima della rimozione di un account non verificato dal database; riceve l'istantanea scattata prima della rimozione |
| `user.email.changed` | run | userId, oldEmail, newEmail | dopo il successo del cambio dell'email principale |
| `user.login.succeeded` | run | userId, username | dopo l'istituzione della sessione |
| `user.logout` | run | userId, username | prima della cancellazione della sessione |
| `user.password.change.pre` | filter | screen, context | prima della scrittura del nuovo hash della password (modifica dalla pagina delle impostazioni, modifica nel flusso di recupero, reset tramite codice email, reset da amministratore). `screen` è `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` contiene user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (la nuova password in chiaro), ip, user_agent, più admin_id / admin_username per un reset da amministratore. block interrompe la scrittura e restituisce una risposta di errore |
| `user.password.changed` | run | userId, source | dopo la scrittura del nuovo hash della password; `source` è `settings` (modifica dalla pagina delle impostazioni) / `recovery` (flusso di recupero) / `email_code` (reset tramite codice email) |
| `user.profile.changed` | run | userId, profile, before | dopo il salvataggio del profilo (nome visualizzato / bio); `profile` è il nuovo valore, `before` il vecchio |
| `user.registered` | run | userId, username, email (può essere null) | dopo una registrazione riuscita e la sincronizzazione della voce email |

## Punti di chiamata

### auth.human_check

- Tipo: filter
- Argomenti: check, context
- Quando: verifica umana durante il rendering e l'invio delle pagine di accesso / registrazione; `check` è `required` (se serve un CAPTCHA) / `verified` (se è già stato superato), `context` contiene page (login / register), stage (render / verify), identifier, ip, user_agent. I plugin possono sostituire il CAPTCHA aritmetico centrale con schemi come PoW: con `verified=true` il CAPTCHA non è più richiesto e con `required=false` non viene mostrato nemmeno il campo di input
- Punti di chiamata:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Tipo: filter
- Argomenti: accounts, identifier
- Quando: Dopo che il login ha risolto gli account candidati e prima della verifica di password / codice di verifica / chiave temporanea; `accounts` contiene solo campi pubblici (id / username / display_name / email / avatar / status / role / stato di verifica email e 2FA / locale / skin / as_primary, deliberatamente senza password_hash). I plugin possono eliminare o riordinare i candidati per id; gli id sconosciuti e duplicati vengono ignorati, il core li ricompila sulla riga originale
- Punti di chiamata:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Tipo: filter
- Argomenti: options, userId, context
- Quando: Quando l'accesso con nome utente richiede all'utente di scegliere l'indirizzo di ricezione tra più email collegate; `options` contiene solo id / indirizzo mascherato / is_primary, `context` contiene is_ajax. Restituire un array sostituisce l'elenco dei candidati
- Punti di chiamata:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Tipo: filter
- Argomenti: options, accounts, context
- Quando: Quando un'email corrisponde a più account e si renderizzano i candidati “Scegli account”; `options` sono id / username / display_name / avatar / as_primary inviati al frontend, `accounts` sono i candidati grezzi (senza hash), `context` contiene identifier / is_ajax. Restituire un array sostituisce l'elenco dei candidati
- Punti di chiamata:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Tipo: run
- Argomenti: message, userId, context
- Quando: l'uscita unificata per il fallimento dell'accesso (dopo la scrittura della voce del registro attività); `context` porta method, identifier, ip, is_ajax e anche decision quando uno screening dei rischi respinge il tentativo
- Punti di chiamata:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Tipo: filter
- Argomenti: screen, context
- Quando: punti di ingresso di accesso basati sulle credenziali prima della verifica delle credenziali / dell'istituzione della sessione (password, codice email, accesso di terze parti). `screen` è `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` contiene method, identifier, accounts (solo id / username / email), ip, user_agent, is_ajax. `challenge` fa sì che il tentativo successivo richieda un CAPTCHA con immagine; i plugin non vedono mai la password e non possono far passare l'utente senza verifica
- Punti di chiamata:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Tipo: filter
- Argomenti: html
- Quando: sotto l'intestazione della pagina di accesso / registrazione; il valore restituito viene emesso così com'è e vale per entrambi i percorsi di rendering, PHP e Vue
- Punti di chiamata:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Tipo: run
- Argomenti: page, context
- Quando: prima del rendering della pagina di accesso / registrazione / chiave temporanea; `page` è `login` / `register` / `fast-pass`, i plugin possono in questo passaggio impostare cookie del dispositivo o preconfigurare lo stato della sfida
- Punti di chiamata:
  - `controllers/AuthController.php` (run, 3 punti)

### auth.register.pre

- Tipo: filter
- Argomenti: screen, context
- Quando: prima che la pagina di registrazione centrale e la creazione di account di terze parti scrivano nel database; `screen` ha la stessa forma di `auth.login.pre`, `context` contiene username, email, ip, user_agent, data
- Punti di chiamata:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Tipo: run
- Argomenti: userId, oldAvatar, newAvatar
- Quando: dopo la modifica dell'avatar e la sua scrittura nel database; nessuno dei due nomi file porta il prefisso `/assets/avatars/`
- Punti di chiamata:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Tipo: filter
- Argomenti: screen, context
- Quando: Prima che l'eliminazione dell'account scriva il log attività ed elimini i dati (eliminazione dal pannello, sudo `user delete`, cancellazione self-service degli account non attivati passano tutte di qui); `screen` ha la stessa forma degli hook di sicurezza password / recupero (allow / block / degraded, in caso di block message è il motivo del fallimento), `context` contiene user_id, username, email, actor_id, actor_username, source (admin / self). block interrompe l'eliminazione
- Punti di chiamata:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Tipo: run
- Argomenti: userId, username, email
- Quando: prima della rimozione di un account non verificato dal database; riceve l'istantanea scattata prima della rimozione
- Punti di chiamata:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Tipo: run
- Argomenti: userId, oldEmail, newEmail
- Quando: dopo il successo del cambio dell'email principale
- Punti di chiamata:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Tipo: run
- Argomenti: userId, username
- Quando: dopo l'istituzione della sessione
- Punti di chiamata:
  - `controllers/AuthController.php` (run)

### user.logout

- Tipo: run
- Argomenti: userId, username
- Quando: prima della cancellazione della sessione
- Punti di chiamata:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Tipo: filter
- Argomenti: screen, context
- Quando: prima della scrittura del nuovo hash della password (modifica dalla pagina delle impostazioni, modifica nel flusso di recupero, reset tramite codice email, reset da amministratore). `screen` è `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` contiene user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (la nuova password in chiaro), ip, user_agent, più admin_id / admin_username per un reset da amministratore. block interrompe la scrittura e restituisce una risposta di errore
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 punti)

### user.password.changed

- Tipo: run
- Argomenti: userId, source
- Quando: dopo la scrittura del nuovo hash della password; `source` è `settings` (modifica dalla pagina delle impostazioni) / `recovery` (flusso di recupero) / `email_code` (reset tramite codice email)
- Punti di chiamata:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 punti)

### user.profile.changed

- Tipo: run
- Argomenti: userId, profile, before
- Quando: dopo il salvataggio del profilo (nome visualizzato / bio); `profile` è il nuovo valore, `before` il vecchio
- Punti di chiamata:
  - `controllers/DashboardController.php` (run)

### user.registered

- Tipo: run
- Argomenti: userId, username, email (può essere null)
- Quando: dopo una registrazione riuscita e la sincronizzazione della voce email
- Punti di chiamata:
  - `controllers/AuthController.php` (run, 2 punti)
  - `controllers/IdentityController.php` (run)
