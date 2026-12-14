# config/nomencode.php

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice; le modifiche manuali verranno sovrascritte.
>
> Fonte: `config/nomencode.php`

Impostazioni del parser NomenCode: usare PHP o un daemon residente / l'eseguibile C installato localmente, espandere o meno i modelli di file, l'interruttore della whitelist HTML e il valore predefinito usato quando `@redirect` non specifica un codice di stato.

9 elementi in totale.

## Elementi di configurazione

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `engine` | — | php | Parser: `php` usa l'implementazione inclusa nel core (predefinita), `c` usa il daemon residente o l'eseguibile NomenCode indicato da `binary`, e `auto` usa C se è disponibile una delle due. |
| `socket` | — | '' | Percorso del socket Unix di `nomencode daemon --socket`, ad esempio `/run/nomencode/render.sock`. Se impostato, viene usato prima il processo residente; un singolo rendering costa solo un viaggio locale di andata e ritorno; se la connessione fallisce, si ripiega automaticamente su `binary` e PHP. |
| `endpoint` | — | '' | `host:port` del daemon, per Windows o un'altra macchina; `socket` ha la priorità. |
| `binary` | — | '' | Percorso assoluto del parser C; viene usato per avviare un sottoprocesso quando non c'è un daemon. Lasciarlo vuoto equivale a non usare C. Sugli host BaoTa, questa directory va aggiunta a `open_basedir`. |
| `templates` | — | true | Se espandere `{{Name\|arg}}` tramite l'hook `nomencode.template`. Il core non legge i file da solo; i modelli sono forniti da Pages. |
| `template_depth` | — | 16 | Profondità massima di annidamento dei modelli; se superata, il testo originale viene conservato e viene scritto un log. |
| `html` | — | true | Se consentire HTML grezzo e blocchi `::html`. Se disattivato, entrambe le forme vengono mostrate come codice e tutto il contenuto viene sottoposto a escaping. |
| `timeout` | — | 1 | Quanti secondi può attendere al massimo un singolo rendering C (daemon o sottoprocesso); se superato, quel rendering ripiega su PHP. |
| `redirect_status` | — | 301 | Codice di stato usato quando `@redirect` non specifica `code=` / `status=` / `permanent` / `temporary`; può essere solo 301 o 302. Pages usa 301 per impostazione predefinita; scrivi 302 per allinearti alla versione C da riga di comando. |
