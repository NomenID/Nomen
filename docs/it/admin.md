<h1>Pannello di amministrazione</h1>

`/admin` è l'ingresso del pannello di amministrazione. L'interfaccia è una single-page app Vue, i dati passano da `/api/admin/*`, ma **le pagine dei plugin sono ancora restituite come HTML dal server**, e vengono inserite nel pannello dalla shell.

## Barra laterale

| Voce di menu | Indirizzo | A cosa serve |
| --- | --- | --- |
| Panoramica | `/admin` | Statistiche, versione, attività recente, stato dei plugin |
| Permessi | `/admin/permissions` | Griglia gruppi × capacità, interruttore a tre stati: consenti / nega / predefinito |
| Homepage | `/admin/homepage` | Modalità homepage, titolo, pulsanti, link in fondo |
| Utenti | `/admin/users` | Elenco, ricerca, attiva/disattiva, cambio ruolo, assegnazione gruppi, dettagli |
| App | `/admin/apps` | App OAuth: crea, modifica, resetta il secret, elimina |
| Metodi di accesso | `/admin/identities` | Interruttori dei cinque metodi, metodo di accesso predefinito, metodo di verifica a due passaggi, gestione dei provider di terze parti |
| Mount | `/admin/mounts` | Indirizzi pubblici occupati dai plugin; il percorso è modificabile |
| Richieste di recupero | `/admin/recovery` | Revisione delle richieste |
| Registro attività | `/admin/logs` | Registrazioni di accessi e azioni, esportabile in CSV |
| Impostazioni | `/admin/settings` | Criteri di verifica a due passaggi, backend della cache e svuotamento, interruttore API del sito |
| Dai plugin | `/admin/<slug>` | Pagine registrate dai plugin, collocate sotto gruppi come "Contenuti" |

Le pagine dei plugin sono registrate tramite `adminPages` o `Admin::page()`; testo della voce di menu e gruppo li fornisce il plugin.

La voce di menu appare solo quando esiste la capacità corrispondente (ad esempio senza `users.manage` "Utenti" non si vede), ma il filtro vero è sulle API: ogni `/api/admin/*` ha il proprio middleware `can:<capacità>`. Vedi [Modello dei permessi](internals/permissions.nomen).

## Pagina permessi

Griglia di gruppi e capacità. Le righe sono i gruppi, le colonne le capacità (quelle del core ci sono già, quelle registrate dai plugin compaiono automaticamente).

- Ciclo a tre stati nella cella: predefinito → consenti → nega → predefinito. **Nega ha sempre la precedenza su consenti**, anche quando più gruppi coesistono.
- "Predefinito" viene da `config/permissions.php`; le regole impostate vengono scritte nella tabella `group_rules`; una cella con il punto è stata sovrascritta da una regola del database.
- I gruppi impliciti (`*` / `user`) sono solo visualizzati; non si possono assegnare né modificare le loro regole.
- Anche cambiare il gruppo `administrator` in "nessun permesso" si può salvare — è la libertà del proprietario del sito; in seguito si può solo `php bin/nomen group:assign <account> administrator` per rimediare.

## Pagina utenti

- L'elenco è mostrato per UNID — **l'id autoincrementale non compare nell'interfaccia**.
- Si può cercare per nome utente / email / UNID.
- "Nuovo utente" crea direttamente l'account: nome utente, email, nome visualizzato, password (lasciato vuoto viene generata); paese / regione, data di nascita e genere sono tutti facoltativi. Un account creato da un admin è considerato attivo e non deve ricevere alcuna email di verifica.
- Se l'email è vuota, si usa `nome utente@0user.nomenid.org` come indirizzo segnaposto (il campo email di OAuth non può restare vuoto), e questo indirizzo viene trattato automaticamente come "mai inviare".
- Alla creazione si può spuntare "questo indirizzo è considerato attivato, ma a questo indirizzo non verrà mai inviata posta". Spuntandolo `users.email_send_disabled = 1`, **nessuna email del sito verrà più consegnata a questo indirizzo** (`Email::sendDetailed()` lo blocca in modo centralizzato), adatto a indirizzi di test inesistenti. Quando l'utente cambia e verifica da sé un nuovo indirizzo, il flag viene rimosso automaticamente; l'admin può anche attivarlo/disattivarlo manualmente nella pagina dei dettagli.
- Azioni su riga singola: disattiva / attiva, nomina admin / revoca admin. Queste due azioni emettono gli hook `admin.user.status_changed` e `admin.user.role_changed`.
- Pagina dei dettagli: profilo, elenco email, dispositivi, stato della verifica a due passaggi, collegamenti di terze parti, **gruppi di permessi** (spunta e salva, emette `admin.user.groups_changed`), attività recente.
- Nella pagina dei dettagli si può **resettare la password**: inserire una nuova password o lasciare vuoto per generarla, e spuntare "invia la nuova password alla sua email". Se l'email è marcata come mai-inviare, o l'account non ha un indirizzo disponibile, non viene inviata — l'interfaccia spiega il motivo. Il reset revoca tutti i token OAuth dell'account e le altre sessioni.
- Il menu a tendina **verifica a due passaggi** nella pagina dei dettagli può scegliere "mai attivare" (`users.two_factor_disabled = 1`). Questa voce prevale sui criteri del sito, adatta ad account il cui indirizzo è un segnaposto e che non possono ricevere il codice di verifica; quando l'utente modifica i criteri nelle impostazioni, la sovrascrittura viene annullata.
- **Elimina account** appare solo nella pagina dei dettagli ed è disponibile solo per account normali entro 7 giorni dalla creazione (non si può eliminare sé stessi né un altro admin). Prima dell'eliminazione, nome utente, email, paese, data di nascita e genere vengono scritti nel registro attività (`admin.user_delete`), poi secondo il flusso di cancellazione vengono ripulite le tabelle runtime senza chiavi esterne; l'hook `user.deleted` scatta come sempre.
- I nomi delle colonne dell'esportazione CSV sono "ID / ID operatore / ID obiettivo", e i valori sono tutti UNID.

## Pagina app

Per creare un'app si compila: nome, indirizzi di callback (più di uno, uno per riga), scopes, e se imporre PKCE.

- `client_secret` **viene mostrato una sola volta**; in seguito si può solo resettare.
- Resettare il secret rende subito non valido il vecchio secret.
- Eliminare un'app **non revoca i token già emessi** (i token scadono naturalmente).

## Registro attività

Registra accessi, cambio password, operazioni amministrative, modifiche alla verifica a due passaggi e simili. Si può filtrare per azione, categoria e tempo.

**Non scrivere valori sensibili**: password, token e chiavi sono vietati; il registro viene esportato e sottoposto a backup. In `ActivityLog` c'è una blacklist di campi, anche i plugin devono evitarli quando scrivono nel registro.

## Pagina impostazioni

| Sezione | Cosa si può modificare |
| --- | --- |
| Verifica a due passaggi all'accesso | `off` / `new_device` / `every_login` |
| Cache | `auto` / `redis` / `file` / `db`, e "svuota cache" (svuota solo il prefisso di questo sito) |
| API del sito | Interruttore principale |
| Homepage | Modalità, titolo, sottotitolo, pulsanti, link |
| Metodi di accesso | Interruttori dei cinque metodi, metodo di accesso predefinito, metodo di verifica a due passaggi |

Le modifiche hanno effetto immediato (salvate in `site_settings`, alla richiesta successiva vengono lette dal database).

## Richieste di recupero

La pagina di revisione mostra i dati compilati dall'utente, i materiali di prova, i risultati del confronto con il database e i fattori disponibili dell'account. Dopo l'approvazione viene inviato un link monouso.

Dettagli in [Recupero account](recovery.nomen).

## Punti ciechi

- **Il pannello non mostra l'id autoincrementale**: per il troubleshooting usa gli UNID, non confrontare gli id nel database.
- **Stile delle pagine plugin**: usa la famiglia di classi `a-*`, non inventare una tua (entrerebbe in conflitto con il tema del pannello).
- **Il pannello non è adattato al mobile**: sul telefono si usa a malapena; per le operazioni serie serve il desktop.
- **Multilingua del pannello**: l'interfaccia è fissata in cinese (`tIn('zh-hans', ...)`). È una scelta voluta, non una traduzione mancante.
- **Cache del pannello**: `/api/admin/*` non viene memorizzato nella cache, ogni volta dati in tempo reale.

## Lista di controllo

- [ ] Almeno due account admin (se uno viene bloccato, l'altro resta)
- [ ] Le richieste di recupero hanno un processo di revisione chiaro (chi esamina, con che rapidità)
- [ ] Il registro attività ha una politica di conservazione (non deve crescere all'infinito)
- [ ] Le pagine dei plugin vengono visualizzate correttamente nel pannello
