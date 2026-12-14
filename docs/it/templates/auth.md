# Modello: pagine di accesso e registrazione

> Questa pagina è generata da `code-scripts/docgen.php`; dopo una modifica al codice basta rigenerarla; le modifiche manuali verranno sovrascritte.
>
> Fonte: i punti di chiamata di `Response::view()` nel codice e `docs-internal/docmeta/templates.json`

### login

Pagina di accesso. Cinque metodi si alternano in un'unica pagina: password, codice di verifica via email, chiave temporanea, verifica biometrica e accesso tramite terze parti; quali mostrare lo decide l'interruttore «Metodo di accesso» dell'amministratore.

- File: `templates/login.php`
- Variabili: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Nota: viene montata l'isola `LoginApp`, che prende il controllo dell'intera pagina; senza JavaScript viene mostrato solo un avviso in inglese, senza un modulo di accesso in HTML puro.

### register

Pagina di registrazione. Quando la registrazione con password è disattivata, resta solo il pulsante di accesso tramite terze parti; questa decisione sta nella proprietà `passwordRegistration` di `RegisterApp`.

- File: `templates/register.php`
- Variabili: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Pagina di avviso «vai alla tua email e clicca il link di attivazione» dopo aver completato la registrazione.

- File: `templates/register-verify.php`
- Variabili: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Pagina di destinazione del link di attivazione. Tutti e tre gli esiti — successo, fallimento o già attivato — usano questa stessa pagina e si distinguono tramite le variabili.

- File: `templates/activate.php`
- Variabili: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Pagina di inserimento per la verifica a due passaggi. Dopo aver superato il controllo di accesso ci si ferma qui; solo inserendo il TOTP o il codice di recupero corretti viene davvero creata una sessione.

- File: `templates/2fa-verify.php`
- Variabili: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Pagina di conferma dell'autorizzazione OAuth. Elenca il nome dell'app, gli scope richiesti e l'account attualmente connesso; con `prompt=none` o se l'autorizzazione è già stata concessa, questa pagina non viene renderizzata.

- File: `templates/authorize.php`
- Variabili: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Nota: senza JavaScript viene mostrato solo un avviso in inglese e il modulo di autorizzazione non viene renderizzato.

### fast-pass

Pagina della chiave temporanea (Fast Pass). Genera credenziali monouso per le situazioni in cui digitare la password è scomodo.

- File: `templates/fast-pass.php`
- Variabili: `error`, `success`, `redirect_to`
- Nota: viene montata l'isola `FastPassApp`; senza JavaScript viene mostrato solo un avviso in inglese, senza un modulo in HTML puro.
