<h1>Quick Central Login: prima parte senza conferma</h1>

Le richieste di autorizzazione delle applicazioni di prima parte (`developer_id = 1`) emettono il codice direttamente, senza mostrare una pagina di conferma; l'URL di callback porta un marcatore `spicallogin`, sulla base del quale la parte integratrice mostra «Accesso rapido riuscito».

**Non distribuito con il pacchetto di rilascio**; clonalo tu stesso se serve. Questo plugin è essenzialmente un'implementazione del «login centrale di CaelLabID»; installarlo su altri siti non ha senso.

## Installazione

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Richiede il core **≥ 1.10.2** (`oauth.authorize.quick` esiste dalla 1.3.2; `oauth.authorize.quick.settings`, usato dal plugin dalla 1.1.0, esiste dalla 1.10.2).

## Cosa fa

1. Aggancia `oauth.authorize.quick`: decide se la richiesta proviene da un'applicazione di prima parte e se l'utente non ha disattivato l'accesso rapido.
1. Se sì, restituisce una stringa marcatore e il core salta l'elenco dei permessi uno a uno:
  - L'applicazione **è già stata autorizzata**: il codice viene emesso direttamente e il callback porta `spicallogin=<标记>`;
  - **Non ancora autorizzata**: viene mostrata una pagina intermedia (animazione di spunta + invio automatico), l'utente torna subito dopo averla vista, e il callback **non porta** `spicallogin`.
1. Aggancia `oauth.authorize.quick.settings`: comunica alla pagina intermedia che la voce per «disattivare l'accesso rapido» è `/special/quick-login`.
1. Offre all'utente una pagina di interruttore su `/special/quick-login`.

La preferenza dell'utente è salvata nella tabella propria del plugin `quick_login_prefs`; **nessun record = attivo** (attivo per impostazione predefinita).

## Cosa vede l'utente

- Attivo e applicazione già autorizzata: accedendo dall'applicazione di prima parte torni direttamente, senza che la pagina lampeggi.
- Attivo, primo utilizzo: prima vedi la pagina intermedia con la spunta, che ti riporta all'applicazione automaticamente dopo 1,2 secondi.
- Disattivato: la pagina di conferma appare normalmente.
- L'utente può modificarlo su `/special/quick-login`; anche la pagina intermedia ha una voce.

## Cosa deve fare la parte integratrice

Quando il callback porta `spicallogin`, mostra un messaggio «Accesso rapido riuscito» — perché su questo percorso **una pagina di autorizzazione potrebbe non essere mai stata renderizzata**; l'utente torna senza accorgersene e, senza il messaggio, crederebbe che non abbia funzionato.

```php
$quick = isset($_GET['spicallogin']);
```

**Controlla solo se il parametro è presente; non confrontare mai il suo valore**: il valore è un marcatore di prodotto (`caellab-launch-plan-sister-project-quick-login`) che cambia e differisce tra le istanze.

## Insidie

- **`developer_id = 1` è il controllo di prima parte codificato a livello di codice**. Se l'applicazione del sito non è id 1, correggi prima il suo `developer_id` nel pannello di amministrazione; altrimenti seguirà sempre il flusso di conferma.
- **Il core ha rimosso l'accesso rapido integrato** (dalla 1.3.2). Le vecchie versioni del core avevano questa capacità integrata; non attivarle insieme al plugin.
- **Passare dalla pagina di conferma è l'impostazione predefinita sicura**. Non installare questo plugin su ogni sito solo per rendere il flusso «più scorrevole»: presuppone che «questa applicazione appartenga a questo stesso sito».
- **Dopo che l'utente lo disattiva**, `quick_login_prefs` conterrà una riga `0`; eliminare quella riga equivale a riattivarlo.

## Lista di controllo

- [ ] Core ≥ 1.3.2
- [ ] Il `developer_id` dell'applicazione di prima parte è 1
- [ ] `/special/quick-login` si apre e l'interruttore si salva
- [ ] Accesso dall'applicazione di prima parte: nessuna pagina di conferma, il callback porta `spicallogin`
- [ ] Dopo la disattivazione, la pagina di conferma ricompare
