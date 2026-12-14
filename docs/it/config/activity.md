# config/activity.php

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali vengono sovrascritte.
>
> Sorgente: `config/activity.php`

Tracciamento dell'ultima attività ed elenco online: limitazione delle scritture, l'interruttore della scheda «Utenti online» nel pannello di amministrazione e la finestra di determinazione online (secondi). La tabella `user_activity` memorizza solo l'ultima ora di attività e l'IP; non modifica il timestamp nei profili utente.

3 elementi in totale.

## Voci di configurazione

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Secondi tra le scritture dell'ultima attività per gli utenti connessi. 0 = ogni richiesta; predefinito 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Mostrare la scheda «Utenti online» nella dashboard di amministrazione. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Secondi entro cui un heartbeat conta come online; predefinito 900 = 15 minuti. |
