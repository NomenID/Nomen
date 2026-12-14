<h1>Account e accesso</h1>

Tutti i punti di ingresso e le strutture dati che un account attraversa dalla registrazione all'eliminazione. Tutto ciò che gli operatori devono sapere è qui.

## Flusso di registrazione

```
Compila il modulo → salva in pending_registrations → invia l'email di attivazione → clicca il link → crea la riga users → accesso automatico
```

- Il modulo passa prima dalla policy sulle email (`config/email-policy.php`); i domini riservati e i TLD riservati vengono rifiutati subito.
- L'età del consenso è stabilita da `config/consent-age.php`; gli account sotto la soglia hanno bisogno di un tutore.
- Un account resta in `pending_registrations` al massimo per il tempo di scadenza della tabella `pending_registrations`; le righe scadute vengono ripulite automaticamente.
- **Il link di attivazione contiene un token monouso**; l'account viene creato solo dopo la verifica.

La pagina di attivazione è `/activate`; l'invio ripetuto è `POST /activate/send`.

## Metodi di accesso

Cinque metodi principali; la pagina «Metodi di accesso» nell'amministrazione può attivare o disattivare ciascuno singolarmente. Vivono in `site_settings` come `login.method_*`:

| Metodo | Punto di ingresso | Dipendenza |
| --- | --- | --- |
| Password | `POST /login` | nessuna |
| Codice email | `POST /login/send-code` → `/login/code` | SMTP + un'email verificata |
| Chiave temporanea | `GET /fast-pass`, `POST /login/temp-key` | l'utente la genera prima nella propria pagina delle impostazioni |
| Biometria | `/biometric/auth/options` → `verify` | il browser supporta WebAuthn e l'utente ha registrato una credenziale |
| Terze parti | `/auth/<slug>/redirect` | un provider configurato nell'amministrazione |

Anche i plugin possono registrare nuovi metodi di accesso (l'hook `login.methods` — ad esempio, l'accesso con codice via endpoint di api-code). I metodi dei plugin compaiono in «Altre opzioni di accesso» nella pagina di accesso e, come i metodi principali, possono essere impostati come predefiniti; un plugin che non ha configurato il proprio punto di ingresso non viene registrato, quindi non resta un'opzione inutilizzabile.

**Metodo di accesso predefinito**: la pagina «Metodi di accesso» nell'amministrazione può indicarne uno (`login.default` in `site_settings`), e la pagina di accesso lo consiglia per primo. Quando il valore non è più valido (metodo disattivato, provider fermato, plugin disattivato), si ripiega automaticamente su «metodi principali attivi → metodi dei plugin».

**Tieni almeno un metodo utilizzabile**: se spegni tutto, il salvataggio restituisce 422. L'accesso di terze parti conta come «utilizzabile» solo se, esiste almeno un provider abilitato.

Metodi disattivati: non mostrati nella pagina, rifiutati direttamente dagli endpoint, nessun aggiramento.

## Sessioni

| Scenario | Validità |
| --- | --- |
| Visitatore non connesso | 2 ore (`session_lifetime`) |
| Accesso normale | 30 giorni a scorrimento, rinnovata a ogni visita (`login_ttl`) |
| Dal momento dell'accesso | al massimo 90 giorni (`login_max_ttl`) |
| «Questo è un dispositivo pubblico» spuntato | cookie di sessione del browser, sparito alla chiusura del browser |

**Non esiste l'opzione «Ricordami»** (dalla 1.4.1). Le sessioni a lunga durata sono il default; solo i dispositivi pubblici vengono declassati — così tutti i metodi di accesso si comportano allo stesso modo.

`last_login_at` viene scritto solo dal punto di ingresso di accesso riuscito (`AuthController::touchLogin()`); «Mai effettuato l'accesso» nell'amministrazione significa semplicemente che non è mai stato scritto.

## Pagine delle impostazioni

`/settings` reindirizza a `/settings/profile`. Quattro sottopagine in tutto, raggiungibili dopo l'accesso:

| Sottopagina | Cosa contiene |
| --- | --- |
| `/settings/profile` | profilo, avatar, informazioni dell'account, famiglia |
| `/settings/security` | email, password, reimpostazione del codice di verifica, verifica in due passaggi, TOTP, codici di recupero, biometria |
| `/settings/access` | associazioni di accesso di terze parti, dispositivi attivi, chiavi temporanee, tutti i dispositivi |
| `/settings/prefs` | lingua, aspetto, notifiche |

I vecchi link `/settings#sec-xxx` vengono mappati sull'ancora della sottopagina corrispondente; il collegamento OAuth torna a `/settings/access#sec-identities`.

Gli endpoint sono sempre gli stessi, raggruppati per funzione:

| Funzione | Indirizzo |
| --- | --- |
| Profilo (nome visualizzato, bio) | `POST /settings/profile` |
| Avatar | `POST /settings/avatar` |
| Password | `POST /settings/password` (si può inviare un codice di verifica al posto della vecchia password) |
| Gestione delle email | `/settings/emails/{add,primary,remove,resend,verify}` |
| Dispositivi | `POST /settings/devices/revoke`, `revoke-all` |
| Biometria | `/settings/biometrics`, `/delete` |
| Chiavi temporanee | `/settings/temp-keys`, `/generate`, `/delete` |
| Verifica in due passaggi | `/settings/two-factor/policy`, `/2fa/*` |
| Interruttori delle notifiche | `POST /settings/notifications` |
| Lingua | `POST /settings/locale` |
| Skin | `POST /settings/skin` |
| Associazioni di terze parti | `POST /settings/identities/unlink` |

## Più email

Un account può contenere più email, una delle quali principale:

- L'email principale decide l'indirizzo predefinito per l'accesso e le notifiche.
- `users.email` è il **campo legacy**; i dati veri vivono in `user_emails`.
- Cambiare l'email principale richiede la verifica del nuovo indirizzo; il passaggio avviene solo dopo la verifica.
- Il cambio di email avviene in due passaggi: `pending_email` tiene il nuovo indirizzo, che viene scritto in `user_emails` dopo la verifica.

**Valutare «ha un'email verificata» richiede di guardare a entrambi**: `users.email_verified` copre solo l'email principale — un account figlio può non averne affatto.

## Dispositivi

I dispositivi con cui si è effettuato l'accesso sono registrati in `user_devices`: `device_id`, nome, IP, UA, prima/ultima volta visti, e se sono attendibili.

- Gli utenti possono revocare un singolo dispositivo o tutti dalla pagina delle impostazioni.
- Un `trusted_at` non vuoto significa che il dispositivo è stato considerato attendibile — quando la policy di verifica in due passaggi è `new_device`, ai dispositivi attendibili non viene chiesto un secondo fattore.

## Eliminazione dell'account

`POST /activate/delete-account`: elimina l'account e pulisce le sessioni. **I dati correlati sono gestiti per tabella**:

- Email, dispositivi, verifica in due passaggi, codici di recupero, chiavi temporanee: eliminati insieme.
- Registro attività, notifiche: conservati (servono per l'audit), ma non più legati a una persona specifica.
- Associazioni di terze parti: eliminate.
- Le tabelle proprie dei plugin: gestite dal plugin (il core non le conosce).

I siti che vogliono una «pulizia totale» devono anche ripulire i riferimenti `user_id` nelle tabelle dei plugin dopo l'eliminazione.

## Risoluzione dei problemi

| Sintomo | Causa |
| --- | --- |
| Rimbalzato subito su `/activate` dopo l'accesso | nessuna email verificata |
| Password giusta ma accesso fallito | il pepper è cambiato (il database e `installed.php` non corrispondono) |
| Il codice di verifica non arriva | SMTP non configurato, o l'email è stata bloccata dalla policy |
| Lo stesso browser appare più volte nell'elenco dei dispositivi | `device_id` vive in un cookie; pulire i cookie lo rende un nuovo dispositivo |
| L'amministrazione mostra «Mai effettuato l'accesso» | l'account non è mai passato da `touchLogin()` (i percorsi che accedono subito dopo la registrazione e quello del link di attivazione lo scrivono) |

## Lista di controllo

- [ ] Almeno un metodo di accesso attivo
- [ ] SMTP funzionante (i codici email e l'attivazione dipendono entrambi da esso)
- [ ] Gli account senza email verificata vengono bloccati alla pagina di attivazione (non subito utilizzabili)
- [ ] Le sessioni dei dispositivi pubblici non restano a lungo
- [ ] Il flusso di eliminazione rimuove la verifica in due passaggi e i codici di recupero
