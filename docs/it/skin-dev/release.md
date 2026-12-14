<h1>Pubblicare uno skin</h1>

Uno skin è un progetto indipendente: repository proprio, numero di versione proprio, licenza propria, senza alcun legame con il ritmo di rilascio del core.

## Numero di versione

`major.minor.patch`, scritto nel campo `version` di `skin.json`:

| Posizione | Quando modificarla |
| --- | --- |
| `patch` | Cambiare i colori, sistemare la grafica, sostituire i testi |
| `minor` | Aggiungere cose: nuove sovrascritture di template, nuove opzioni di configurazione, nuovi parziali |
| `major` | La struttura del layout è cambiata, oppure un layout delle vecchie versioni del core non è più supportato |

## Manifesto

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` è il **testo originale in inglese**; al rendering passa per `t()` e la traduzione va in `i18n/<lingua>.json`.
- `license` si scrive con l'identificatore SPDX, coerente con il testo completo di `LICENSE` nella cartella.
- `slug` è semplicemente il nome della cartella; non va scritto nel manifesto.

## Regole di attivazione

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` è lo skin predefinito del sito; la variabile d'ambiente `DEFAULT_SKIN` ha la priorità.
- `enabled` è l'elenco degli skin consentiti; la pagina delle impostazioni dell'utente mostra solo questi. Se la chiave non è scritta, non ci sono limiti.
- **Quando `default` punta a uno skin inesistente, si ripiega automaticamente sul primo skin disponibile dell'elenco**; il sito non resta su una pagina bianca.
- La scelta dell'utente ha la priorità: impostazioni dell'account → cookie → predefinito del sito. Se l'amministratore cambia lo skin predefinito, gli utenti esistenti continuano a vedere quello scelto da loro.

## Installazione

Scarica lo zip da Release, estrailo in `skins/` del sito e verifica che `skins/example/skin.json` esista; poi scrivi `example` in `enabled`.

CSS / JS vanno nella cartella `assets/` dello skin; il core li serve da `/skin-assets/example/`, senza copiarli in `public/`. Nel layout l'indirizzo si genera con `Skins::assetUrl($self, 'file.css')`.

## Prima del rilascio

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

Poi ripercorri a mano questo elenco una volta:

- [ ] Home page (una volta in ciascuna delle tre modalità)
- [ ] `/login` `/register` (i moduli possono essere inviati)
- [ ] `/special/version` `/special/lang`
- [ ] `/dashboard` `/settings` dopo l'accesso (layout `app`)
- [ ] `/admin` (layout `admin-app`)
- [ ] Modalità chiara / scura, una verifica ciascuna
- [ ] Arabo, una verifica per RTL
- [ ] Una verifica a larghezza di telefono

## Commit e rilascio

```bash
git tag v1.0.0
git push origin main --tags
```

Nelle note di Release descrivi chiaramente i **cambi visibili** («la pagina di login ora ha due colonne e si impila su schermi stretti»), non i titoli dei commit. Uno skin non ha bisogno di un sito di download separato; `git clone` è il metodo di installazione.

## Distribuzione con il pacchetto del core

Tra gli skin ufficiali, al momento solo `nomen-2026` viene distribuito con il pacchetto di rilascio (`nomen-ssr` è passato all'installazione manuale dal 2026-11-25). Perché uno skin di terze parti entri nel pacchetto bisogna modificare `$bundledSkins` in `code-scripts/build-dist.php` del core e accettare che «ogni nuovo sito lo porterà con sé». In generale non è consigliato: lo skin è una scelta estetica; è più adatto che l'amministratore faccia clone da sé.

## Da ricontrollare dopo un aggiornamento del core

Quando il core aggiunge nuove variabili di layout, nuovi hook o nuovi template, lo skin potrebbe dover seguire. Dopo l'aggiornamento, ripercorri l'elenco qui sopra, verificando in particolare:

- Se la meta nell'intestazione della pagina c'è ancora (se l'hook `layout.head` è stato modificato)
- Se le pagine dei plugin si mostrano ancora correttamente (se è cambiata la catena di ricerca dei template dei plugin)
- Se l'amministrazione è ancora raggiungibile (percorsi delle risorse del layout `admin-app`)

**Uno skin rotto di solito si nota in modo spaventoso** (un 500 su tutto il sito o tutti gli stili persi), quindi lo skin ufficiale va testato insieme agli aggiornamenti del core.
