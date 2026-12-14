# config/csp.php

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali vengono sovrascritte.
>
> Fonte: `config/csp.php`

Content Security Policy: per impostazione predefinita solo report (Content-Security-Policy-Report-Only); passa a enforce dopo che l'amministratore del sito ha consultato i log di `/csp-report`. enforce blocca gli script inline e gli attributi `onclick` senza nonce nelle skin / nei plugin.

2 elementi in totale.

## Elementi di configurazione

| Chiave | Variabile d'ambiente | Predefinito | Descrizione |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL del report di violazione. Vuoto = nessuna report-uri. |
