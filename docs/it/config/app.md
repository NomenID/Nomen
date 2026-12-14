# config/app.php

> Questa pagina è generata da `code-scripts/docgen.php`; dopo una modifica al codice basta rigenerarla — le modifiche manuali verranno sovrascritte.
>
> Fonte: `config/app.php`

Configurazione principale del framework: numero di versione, parametri di sicurezza, durata delle sessioni, soglie di limitazione della frequenza, interruttori delle funzioni opzionali, connessioni al database e a Redis. La maggior parte delle chiavi può essere sovrascritta tramite `.env` o il `config/installed.php` generato dall'installer; il «valore predefinito» della tabella è il valore di riserva usato quando nessuno dei due è impostato.

59 voci in totale.

## Basics

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `name` | — | ← brand.name | Preso da `name` in `config/brand.php` |
| `version` | — | 1.17.3 | Numero di versione; l'unico punto in tutto il repository. Da modificare qui al momento del rilascio; lo script di impacchettamento ricava da qui il nome del pacchetto |
| `base_url` | — | ← brand.base_url | Preso da `base_url` in `config/brand.php` |

## Security

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | ATTENZIONE: il pepper fa parte di ogni hash delle password. Una volta in produzione non deve più cambiare; cambiarlo rende ogni password esistente non verificabile, senza possibilità di rollback. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Attualmente inutilizzata; tenuta per un uso futuro. |
| `csrf_enabled` | — | true | Se il token CSRF viene verificato. In condizioni normali non disattivarlo; se lo disattivi, nessun modulo ha protezione tra siti |

## Session

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `session_lifetime` | — | 7200 | Durata del cookie per i visitatori non autenticati: 2 ore |
| `session_name` | — | ← brand.session_name | Preso da `session_name` in `config/brand.php` |
| `login_ttl` | — | 2592000 | Durata predefinita dopo l'accesso: riaccedere dopo 30 giorni di inattività; ogni visita la estende. |
| `login_max_ttl` | — | 7776000 | Limite massimo rigido dal momento dell'accesso: 90 giorni, poi è richiesto un nuovo accesso. |
| `login_captcha_threshold` | — | 5 | Protezione dell'accesso: tentativi di accesso per IP al minuto oltre i quali è richiesto un captcha |
| `login_ip_hard_limit` | — | 20 | Limite rigido dei tentativi di accesso per IP al minuto; oltre, rifiuto |
| `two_factor_pending_ttl` | — | 600 | Durata di una sessione di secondo fattore in attesa (secondi) |
| `login_failed_method_ttl` | — | 900 | Per quanto tempo la pagina di accesso ricorda che «questo metodo è già stato provato» (secondi); dopo, il suggerimento viene eliminato così che il ritorno il giorno dopo non confonda. |
| `support_email` | — | ← brand.support_email | Indirizzo di contatto pubblico mostrato agli utenti; qui non usare una casella di posta personale dell'amministrazione. |
| `admin_notify_email` | — | ← brand.admin_notify_email | Destinatario delle notifiche amministrative «nuovo ticket»: la casella di posta dell'amministratore stesso, separata da support_email. Le notifiche vengono raggruppate secondo admin_notify_window sotto; non un messaggio per ticket. |
| `recovery_ctx_ttl` | — | 7200 | Durata del contesto dell'account per il recupero account nella pagina di appello (secondi) |
| `recovery_submit_limit` | — | 5 | Invii di appello per IP |
| `recovery_submit_window` | — | 3600 | Finestra per il limite sopra (secondi) |
| `recovery_token_ttl` | — | 604800 | Durata del collegamento di accesso per il recupero (secondi) |
| `recovery_attach_max_bytes` | — | 1048576 | Limite di prova per immagine (1 MB; i file più grandi vengono rifiutati) |
| `recovery_attach_max_count` | — | 5 | Numero massimo di immagini per appello |
| `recovery_attach_tmp_ttl` | — | 7200 | Per quanto tempo vengono conservate le immagini preparate non inviate (secondi) |
| `recovery_upload_limit` | — | 40 | Caricamenti per IP all'ora |
| `recovery_upload_window` | — | 3600 | Finestra statistica per il limite di caricamenti sopra (secondi) |
| `admin_notify_window` | — | 86400 | Finestra di limitazione per le notifiche amministrative «nuovo ticket» (secondi). Una finestra è condivisa a livello di sito: il primo ticket in una finestra invia subito un messaggio riassuntivo; i ticket successivi nella stessa finestra vengono conservati senza messaggio e inclusi nella finestra successiva. 86400 = al massimo un messaggio al giorno (il predefinito richiesto); abbassala per notifiche più rapide. |

## OAuth

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | Durata del codice di autorizzazione: 10 minuti |
| `access_token_ttl` | — | 3600 | Durata del token di accesso: 1 ora |
| `refresh_token_ttl` | — | 15552000 | Durata del token di aggiornamento: 180 giorni |
| `token_hash_algorithm` | — | sha512 | Algoritmo di hash dei token (mantiene verificabili le vecchie righe SHA-256) |

## features

Funzioni opzionali: tutte spente per impostazione predefinita, così i siti attivano solo ciò che serve. guardians — supervisione familiare e dei minori (consenso genitoriale, email del genitore, pagina famiglia); country — chiedere paese / regione alla registrazione (con precompilazione da IP). Il passaggio «Estensioni» dell'installer può attivarle; dopo, modifica la sezione features in config/installed.php o usa le variabili d'ambiente.

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `features.guardians` | — | spento (attiva con FEATURE_* o `installed.php`) | Supervisione familiare e dei minori: consenso genitoriale, email del genitore, pagina famiglia |
| `features.country` | — | spento (attiva con FEATURE_* o `installed.php`) | Compilare paese / regione alla registrazione (con precompilazione da IP) |
| `features.botkeys` | — | spento (attiva con FEATURE_* o `installed.php`) | — |

## Altro

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Lingua di riserva quando l'utente non è autenticato e la lingua del browser non corrisponde a nulla; il passaggio «Sito» dell'installer la imposta. |
| `language_allow_switch` | — | true | Se spento, il sito usa sempre la lingua predefinita: il selettore di lingua, ?lang= e la preferenza per account smettono di funzionare. |

## Database

Il driver è mysql / mariadb / sqlite; SQLite usa path, relativo alla radice del progetto; gli altri campi vengono ignorati.

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`; scrivendo `sqlite` si considera solo `path` |
| `db.host` | `DB_HOST` | 127.0.0.1 | Hostname MySQL o IP |
| `db.port` | `DB_PORT` | 3306 | Porta MySQL |
| `db.name` | `DB_NAME` | nomen | Nome del database |
| `db.user` | `DB_USER` | nomen | Account del database. Ogni database con il proprio account dedicato; non usare root |
| `db.pass` | `DB_PASS` | '' | Password del database |
| `db.path` | `DB_PATH` | database/nomen.sqlite | Percorso del file SQLite; i percorsi relativi si calcolano dalla radice del progetto |

## Redis

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Hostname Redis o IP |
| `redis.port` | `REDIS_PORT` | 6379 | Porta Redis |
| `redis.db` | `REDIS_DB` | 0 | Numero del database Redis; spostalo quando l'istanza è condivisa con altri programmi |
| `redis.password` | `REDIS_PASSWORD` | '' | Password Redis; lascia vuoto se non è impostata una password |

## Cache

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | Limite della directory di cache dei file; le voci più vecchie vengono eliminate per prime. 0 = illimitato. |

## OAuth scopes

Scope OAuth disponibili

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `scopes.openid` | — | Profilo base | Dà solo `sub`, l'identificatore di identità |
| `scopes.profile` | — | nome utente, nome visualizzato, avatar | Nome visualizzato e avatar |
| `scopes.email` | — | Email verificata | Email verificata |
| `scopes.gender` | — | Genere | — |
| `scopes.birthdate` | — | Data di nascita | — |
| `scopes.bot.keys` | — | Crea e gestisci le chiavi bot per te | — |

## scope_risks

Livelli di rischio della pagina di autorizzazione (low / medium / high). Ciò che non è scritto usa i predefiniti del core (vedi OAuthClients): identità basso, contatti e profilo medio, ciò che può agire per conto dell'utente alto. Gli scope aggiunti dai plugin sono high per impostazione predefinita.

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## Altro

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | L'RP ID di WebAuthn; deve corrispondere al sito nella barra degli indirizzi del browser |
| `webauthn_rp_name` | — | ← brand.name | Nome del sito mostrato nella finestra WebAuthn |
