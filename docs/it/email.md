<h1>Email e notifiche</h1>

L'email ha due usi: **questioni relative all'account** (attivazione, recupero, codice di verifica in due passaggi) e **copie via email delle notifiche del sito**. Se SMTP non è configurato, entrambi vengono saltati in silenzio: la funzione non si rompe, semplicemente l'utente non li riceve.

Come configurare SMTP e impostare SPF/DKIM è spiegato in [Email (SMTP)](integrate/smtp.nomen). Questa pagina riguarda il meccanismo interno di email e notifiche del sito.

## Modelli email

| Email | Innesco | Modello |
| --- | --- | --- |
| Attivazione | Dopo la registrazione | Integrato, il pulsante punta a `/activate` |
| Conferma del cambio email | L'utente aggiunge o modifica un'email | Integrato |
| Reimposta password | Su richiesta dell'utente | Integrato |
| Codice di verifica in due passaggi | L'accesso richiede un secondo fattore ed è scelta l'email | Integrato (testo breve) |
| Richiesta di recupero approvata | Approvazione di un amministratore | Integrato, il pulsante punta a un link monouso |
| Avviso di nuova richiesta all'amministratore | È arrivata una nuova richiesta | Integrato, riepilogo per finestra |
| Email di notifica | Dopo il salvataggio della notifica del sito | In base al contenuto della notifica |

Tutte le email passano da `EmailTemplate`: intestazione unificata (nome del sito, logo), stile dei pulsanti e piè di pagina (marchio + email di supporto). **Nome del sito, logo e indirizzo provengono tutti dalla configurazione del marchio**; non scriverli in modo fisso nel modello.

Il prefisso dell'oggetto è `EmailTemplate::subjectPrefix()` e il contenuto ha la forma `[nome del sito] oggetto`.

## Cosa può controllare l'utente

| Impostazione | Dove si trova |
| --- | --- |
| Interruttori delle categorie di notifica | `user_notification_settings` |
| Indirizzo email | `user_emails` (l'email principale determina l'indirizzo di ricezione) |

Nessuna registrazione significa comportamento predefinito (invio). L'utente lo modifica in `/settings/notifications`.

## Categorie di notifiche

Le notifiche del sito sono di tre categorie (`NotificationHelper::CATEGORY_LABELS`):

| Tipo | Descrizione |
| --- | --- |
| Notifiche di sistema importanti | Relative alla sicurezza, **non influenzate dagli interruttori dell'utente** |
| Notifiche di sistema generali | Tipo annunci del sito |
| Interazioni di sistema | Qualcuno ti menziona, qualcosa di tuo è stato elaborato, cose del genere |

Le notifiche importanti non si possono disattivare: disattivarle farebbe perdere all'utente messaggi come «la tua password è stata cambiata».

## Limitazione dell'invio

| Scenario | Limitazione |
| --- | --- |
| Reinvio dell'email di attivazione | `email_verify_last_sent_at`, al massimo una volta per indirizzo in poco tempo |
| Avviso di nuova richiesta all'amministratore | `admin_notify_window` (default 86400 secondi = al massimo uno al giorno) |

Regola degli avvisi delle richieste: alla **prima** richiesta che arriva nella finestra viene subito inviato un riepilogo; le successive nella finestra vengono solo salvate senza invio, e quando si apre la finestra successiva, vengono inviate tutte insieme.

## Indirizzi rifiutati

`config/email-policy.php` blocca i domini riservati e i TLD riservati (come `example.com`, `.test`, `.invalid`). Tutti i bloccati ricevono **lo stesso testo**, senza distinguere i motivi in base al dominio.

Per aggiungere domini da cui non vuoi ricevere email:

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Risoluzione dei problemi di email non inviate

1. `smtp.host` in `.env` / `installed.php` è vuoto?
1. Cerca `SMTP` o `mail` nel registro degli errori e controlla l'esito della connessione e i codici di errore.
1. Prova una volta separatamente dalla riga di comando con `swaks` (il comando è in [SMTP](integrate/smtp.nomen)).
1. Il messaggio finisce nello spam? Controlla SPF / DKIM / DMARC.

**La pagina mostra sempre «Inviato»**, sia che sia stato davvero inviato o no: questo impedisce di rilevare l'esistenza di un indirizzo email tramite il successo o il fallimento dell'invio. Quindi si può giudicare solo dai registri.

## Modificare i modelli email

I modelli principali sono in `src/EmailTemplate.php` (struttura) e nei corpi delle email dei controller. Modifica i testi tramite le chiavi `t()`, non cambiare direttamente le stringhe: anche l'email deve seguire la lingua.

```php
$subject = t('Your password was changed');
```

## Insidie

- **`from_email` non corrisponde all'account SMTP**: il destinatario lo rifiuta.
- **Link relativi nelle email**: l'utente aprirà `http://localhost/...`. Costruisci sempre indirizzi assoluti con `base_url`.
- **Allegati grandi**: non mettere i documenti giustificativi nell'email, invia solo il link.
- **Informazioni sensibili nelle email di notifica**: l'email può essere inoltrata; nel testo della notifica scrivi solo «cosa è successo», non i dettagli.

## Lista di controllo

- [ ] SMTP configurato e ricevuta un'email su un indirizzo reale
- [ ] Il prefisso dell'oggetto mostra il nome del sito, non un valore predefinito
- [ ] I link nelle email sono indirizzi assoluti e si aprono
- [ ] Le notifiche importanti non sono state disattivate dagli interruttori dell'utente
- [ ] I domini rifiutati sono stati aggiunti secondo necessità
- [ ] Nessun errore di autenticazione SMTP nel registro degli errori
