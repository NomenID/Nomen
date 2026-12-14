<h1>Plugin</h1>

Un plugin è una directory `plugins/<slug>/` più un file `plugin.json`. Installare un plugin non modifica il codice del core: la directory va in `plugins/`, e il nome viene scritto in `enabled` di `config/plugins.php`.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## Tre stati

| Stato | Significato |
| --- | --- |
| Abilitato | Viene caricato normalmente |
| Non abilitato | È in `plugins/` ma non in `enabled` |
| Abilitato ma caricamento fallito | È in `enabled` ma viene saltato; la riga sopra indica il motivo (versione non soddisfatta / estensione PHP mancante / classe non invocabile) |

Un caricamento fallito** non causa errori al sito**; viene solo scritta una riga in `error_log`. Se un plugin «improvvisamente non risponde», controlla per prima cosa questo stato.

## Inclusi e autonomi

- Sei sono inclusi: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code` (`search` e `api-code` sono disabilitati per impostazione predefinita dopo l'installazione).
- Non inclusi: `quick-central-login`, `site-notice`: li cloni tu.
- Ognuno è un repository indipendente, con licenza Apache-2.0, e non segue il ritmo delle versioni del core.

L'elenco è in [plugin ufficiali](plugins/index.nomen).

## Il core resta generico

Il core di Nomen contiene solo ciò che tutti i siti useranno. Flussi, pagine, metodi di accesso e componenti di verifica specifici di un sito vanno realizzati come plugin, non modificando il core: altrimenti quel sito deve mantenere un fork a ogni aggiornamento. Anche i siti di prima parte seguono questa regola: il core è una dipendenza a monte, e la personalizzazione del sito sta in `plugins/`. I punti di estensione front-end per le pagine di accesso, registrazione e verifica in due passaggi sono in [slot front-end](plugin-dev/ui-slots.nomen).

## Dove va il file di configurazione

La configurazione del plugin sta in `config/plugins/<slug>.json`, non nella directory del plugin. Aggiornare un plugin non sovrascrive le impostazioni dell'amministratore del sito.

```json
{"base_path": "/w"}
```

Alla lettura viene unita sopra i valori predefiniti; se il file non esiste, valgono quelli predefiniti. È questo il file che la voce «punto di accesso» del pannello di amministrazione scrive quando si cambia il percorso.

## Scrivere il tuo

Parti dallo scheletro: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Argomento | Documentazione |
| --- | --- |
| Directory, manifest, prima modifica | [Scrivere un plugin](plugin-dev/index.nomen) |
| Ogni campo del manifest | [Campi del manifest](plugin-dev/manifest.nomen) |
| Hook | [Hook](plugin-dev/hooks.nomen) |
| Pagine e rotte | [Pagine e rotte](plugin-dev/pages-and-routes.nomen) |
| Pagine di amministrazione | [Pagine di amministrazione](plugin-dev/admin-pages.nomen) |
| Template e risorse | [Template e risorse](plugin-dev/templates-and-assets.nomen) |
| Tabelle e comandi | [Migrazioni e comandi](plugin-dev/migrations.nomen) |
| API del sito | [API del sito](plugin-dev/api.nomen) |
| Multilingua | [Multilingua](plugin-dev/i18n.nomen) |
| Pubblicazione | [Pubblicare un plugin](plugin-dev/release.nomen) |

L'elenco completo degli hook è in [il riferimento degli hook](hooks/index.nomen) (quella è generata; la CI segnala un errore se un hook viene rimosso dal codice senza aggiornare la documentazione).

## Cosa non fare

- **Non eseguire ALTER sulle tabelle del core**. La struttura delle tabelle del core non è un'API per plugin e cambia con gli aggiornamenti.
- **Non mettere `vendor/` nella directory del plugin**. Le dipendenze si installano nella radice del progetto.
- **Non scrivere chiavi o token nel registro attività o nel corpo delle notifiche**.
- **I plugin girano con PHP con pieni privilegi**. Installa solo ciò di cui ti fidi.
