<h1>Plugin ufficiali</h1>

Sei sono inclusi nel pacchetto di release: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` e `api-code`. Gli altri due (`quick-central-login` e `site-notice`) non sono nel pacchetto; installali tu stesso se serve.

Ogni plugin è **un repository proprio, Apache-2.0**, con un proprio ritmo di release indipendente dal nucleo. L'attivazione funziona allo stesso modo per tutti: metti la directory in `plugins/` e aggiungi il nome a `enabled` in `config/plugins.php`.

| Plugin | Attivo di default | Cosa fa | Requisiti aggiuntivi |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Sì | Documentazione sul sito: scrivere pagine Markdown dentro il sito | Nessuno |
| [open-platform](open-platform.nomen) | Sì | Portale sviluppatori: lasciare che altri creino app OAuth in autonomia | Nessuno |
| [geoip](geoip.nomen) | Sì | Cercare paese / località per IP | **Devi installare geoip2 e il mmdb da solo** |
| [totp-qr](totp-qr.nomen) | Sì | Disegna il codice QR di verifica in due passaggi nel browser | Nessuno |
| [search](search.nomen) | **No** | Ricerca nel sito | Motore esterno facoltativo |
| [api-code](../api-code.nomen) | **No** | Binding dell'identificatore + accesso tramite codice via endpoint HTTP | Un endpoint HTTP in grado di inviare codici |
| [quick-central-login](quick-central-login.nomen) | Non nel pacchetto | Accesso senza consenso per le app di prima parte | Nucleo ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | Non nel pacchetto | Barra di avviso nella pagina di accesso | Nucleo ≥ 1.5.0 |

## Installarne uno che non è nel pacchetto

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Poi aggiungilo a `enabled` ed esegui:

```bash
php bin/nomen plugins list      # conferma che è «attivo», non «attivo ma caricamento fallito»
```

## Tre passaggi generali di risoluzione dei problemi

1. `php bin/nomen plugins list` — si è caricato e quale condizione l'ha saltato (versione / estensione PHP).
1. Guarda `error_log`; un caricamento di plugin fallito scrive una riga con il motivo.
1. Guarda le pagine del plugin: i percorsi `mounts` e gli slug `specialPages` nel suo manifest.

Il motivo di salto più comune è che `requires.Nomen` non è soddisfatto. Se un plugin improvvisamente «non risponde più» dopo un aggiornamento del nucleo, controlla prima questo.
