# Modelli: Pagine di recupero account

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali verranno sovrascritte.
>
> Fonte: punti di chiamata `Response::view()` nel codice e `docs-internal/docmeta/templates.json`

### recovery

Il punto di ingresso per le richieste di recupero. Compila le informazioni dell'account, i dati di contatto e le prove; l'invio genera un ticket.

- File: `templates/recovery.php`
- Variabili: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

La pagina di recupero relativa ai gruppi familiari. Si usa nel percorso del tutore, separata dalla richiesta normale.

- File: `templates/recovery-family.php`
- Variabili: `username`, `maskedGuardian`, `error`

### recovery-secure

La pagina di impostazione e visualizzazione delle credenziali di recupero. I codici di recupero e i nuovi collegamenti di verifica a due fattori vengono completati qui; il codice QR di `TotpSection` è disegnato localmente dal plugin totp-qr.

- File: `templates/recovery-secure.php`
- Variabili: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

La pagina di avviso dopo l'invio riuscito della richiesta. Non rivela se esiste un ticket, per evitare che venga usata per sondare gli account.

- File: `templates/recovery-sent.php`
- Variabili: `title`, `contact`

