# config/report.php

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali vengono sovrascritte.
>
> Fonte: `config/report.php`

Segnalazione in uscita. Una volta dopo il completamento dell'installazione e una volta dopo ogni aggiornamento vengono segnalati il nome host del sito, la versione di Nomen e il tipo di evento (`install` / `upgrade`); gli indirizzi localhost, privati e riservati non vengono inviati. `enabled` è attivo quando viene omesso e disattivato quando è `false`; anche un `endpoint` vuoto lo disattiva.

1 elemento in totale.

## Elementi di configurazione

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | L'indirizzo che riceve le segnalazioni. Vuoto o indirizzo non valido = non inviato; il default è `/official-api/install` del sito ufficiale. |
