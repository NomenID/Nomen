<h1>TOTP QR: disegnare il codice QR in locale</h1>

Il codice QR nella pagina di impostazione della verifica in due passaggi viene disegnato da questo plugin **nel browser**. Se non è installato, la pagina di impostazioni mostra solo il testo della chiave e l'utente la inserisce manualmente.

Perché un plugin separato: prima l'indirizzo `otpauth://` veniva incollato nell'URL di un servizio QR di terze parti — cioè la chiave di verifica veniva inviata all'altra parte. Ora la chiave non esce dal sito.

## Installare

Incluso nel pacchetto e attivo per impostazione predefinita; **non serve alcuna configurazione**, né creare tabelle.

## Come funziona

Il plugin fornisce un oggetto globale:

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

La pagina di impostazioni del core (componente Vue `TotpSection`) disegna un `<svg>` quando riceve `{size, path}`; altrimenti degrada a «impossibile caricare il codice QR, inserisci la chiave manualmente». Quindi:

- Plugin disattivato → degradazione della funzione, nessun errore.
- Plugin non caricato → come sopra.
- Vuoi cambiare l'implementazione (es. una libreria QR in WebAssembly) → basta mantenere questa interfaccia.

È registrato per il caricamento solo nelle due pagine `/settings` e `/recovery/secure`; da nessun'altra parte.

## Note di implementazione

Il codificatore è integrato (`assets/qr.js`): modalità byte, livello di correzione M, versioni 1–10, selezione automatica della maschera. Nessuna dipendenza esterna, nessuna richiesta di rete, e non legge nulla fuori da `window`.

## Insidie

- **Non caricare `qr.js` manualmente in altre pagine**: registra un oggetto globale; caricarlo di nuovo non ha senso.
- **Non scrivere la chiave in `console.log`**: l'errore più facile da fare durante il debug del QR; la console del browser può essere fotografata e letta dai plugin.
- **Tema scuro**: il codice QR va scansionato su fondo bianco; il core gestisce già il colore di fondo; quando tocchi gli stili, non scurire il fondo.
- **La lunghezza della chiave determina la versione**: chiavi molto lunghe (\>32 byte) usano versioni superiori; `qr.js` supporta fino alla versione 10; oltre non si disegna.

## Lista di controllo

- [ ] In `/settings` appare un codice QR
- [ ] Scansionarlo col telefono lo aggiunge all'app di autenticazione
- [ ] Dopo la disattivazione del plugin la pagina non dà errori (degradazione a inserimento manuale)
- [ ] La chiave non viene stampata in console dalla pagina
