<h1>Scrivere un plugin</h1>

Un plugin è una directory `plugins/<slug>/` che contiene un `plugin.json`. Installare un plugin non richiede di modificare il codice del nucleo: basta metterlo in `plugins/` e attivarlo con `php bin/nomen plugins enable <slug>` (che scrive il nome della directory in `enabled` di `config/plugins.php`).

Questa pagina parte dal repository scheletro e lo trasforma passo dopo passo in un plugin funzionante. Le pagine successive trattano rispettivamente il manifest, gli hook, le pagine, le pagine di amministrazione, i template, gli slot front-end, le migrazioni, l'API e il supporto multilingue.

## 1. Ottenere lo scheletro

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

Oppure copia direttamente la directory. Lo scheletro contiene già una pagina speciale, un hook e un foglio di stile:

```
example/
├── plugin.json            清單
├── src/Plugin.php         boot + 鉤子處理函數
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

Attivalo:

```bash
php bin/nomen plugins enable example
```

Questo passaggio esegue le migrazioni del plugin stesso, chiama i callback `install` / `enable` del manifest, poi scrive `config/plugins.php`. Puoi anche modificare direttamente l'array `enabled` di quel file — stesso effetto, solo che i callback vengono saltati.

Visita `/special/example` per vedere la piccola tabella inclusa nello scheletro; sopra la pagina di accesso comparirà una riga di avviso in più.

```bash
php bin/nomen plugins list
```

elenca tutti i plugin e i loro tre stati: `attivato` / `non attivato` / `attivato ma caricamento fallito`. Sopra la riga che non si carica di solito c'è anche una riga con il motivo, ad esempio `richiede Nomen >=1.5.0, attuale 1.3.10`.

## 2. Cosa succede quando arriva una richiesta

1. `public/index.php` chiama `Plugins::boot()`.
1. Legge `enabled` da `config/plugins.php`, ordina la sequenza in base a `requires.plugins`, poi legge ogni `plugins/<slug>/plugin.json`.
1. Convalida `requires` (la versione di Nomen, le estensioni PHP, i plugin da cui dipende). Se qualcosa non è soddisfatto, il plugin viene saltato, una riga finisce in `error_log` e sulla pagina non viene mostrato nulla.
1. Registra il prefisso PSR-4 di `autoload`, aggancia `hooks`, `provides`, `permissions`, `settings`, pagine, punti di montaggio, `assets`, `schedule`, e per ultimo chiama `boot`.
1. Le route del nucleo vengono registrate dopo quelle dei plugin, quindi i plugin non possono sovrascrivere voci come `/login` o `/oauth/*`.

`boot` viene eseguito una sola volta ed è adatto a registrare route, pagine di amministrazione e comandi CLI. **Non** fare query al database, inviare email o scrivere log dentro `boot` — viene eseguito a ogni richiesta.

## 3. Primo cambiamento: rinominare lo slug

Lo slug dello scheletro è `example`; rinominarlo con il tuo nome (per esempio `bookmarks`) tocca quattro punti:

| Punto | Cosa cambiare |
| --- | --- |
| Il nome della directory | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, il prefisso di `autoload` e i nomi delle classi in `boot` e negli hook |
| `src/Plugin.php` | La riga `namespace Nomen\Plugin\Bookmarks;` |
| La registrazione di `Assets` | `Plugins::style('bookmarks', 'bookmarks.css')`, più il nome del file dell'asset |

Il prefisso di namespace consueto è `Nomen\Plugin\<slug con l'iniziale maiuscola>`, con la directory `src/`. Nome della classe e nome del file devono corrispondere, altrimenti PSR-4 non li trova.

## 4. Modificare questa pagina

`renderStatus()` di `src/Plugin.php` restituisce una stringa HTML e il nucleo la inserisce nella cornice della pagina speciale:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<template>', $data)` renderizza `templates/status.php` e restituisce il risultato come stringa. I dati vengono passati come array associativo e nel template si usano direttamente come variabili (dopo `extract()`).

Ogni output nei template va eseguito con escape — è un requisito rigido:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Cambiare i testi significa cambiare il dizionario

Le chiavi di `t()` sono**frasi inglesi originali**, non identificatori brevi. `t('Bookmarks')` su un sito in inglese viene restituito così com'è; su un sito in cinese cerca la traduzione di `"Bookmarks"` in `i18n/zh-hans.json`; se non la trova, ripiega sulla frase inglese originale.

Quindi aggiungere un nuovo testo richiede due cose: scrivere `t('English sentence.')` nel codice e poi aggiungere la frase a `i18n/en.json` (chiave = valore) e `i18n/zh-hans.json` (chiave = traduzione cinese). Le altre lingue mancanti ripiegano semplicemente sull'inglese, senza errori.

## 6. Debug

- **Schermata bianca / 500**: controlla il log degli errori PHP (`/www/wwwlogs/<dominio>.error.log`; in locale, l'output di `php -S`). Un plugin che non si carica non è necessariamente un errore fatale; `plugins list` lo segnala.
- **Le modifiche non hanno effetto**: se opcache è attivo e il controllo dei timestamp è disattivato, fai reload di PHP-FPM; i normali file PHP di solito hanno effetto dopo il salvataggio e l'aggiornamento della pagina.
- **La route restituisce 404**: `Plugins::route()` funziona solo dentro `boot`; anche se il punto di montaggio è dichiarato in `plugin.json`, devi registrare tu le route.
- **Gli hook non girano**: prima conferma con `php bin/nomen plugins list` che il plugin sia `attivato`, poi controlla che i nomi di classe e metodo in `hooks` del manifest siano scritti correttamente.

## 7. Cosa non fare

- **Non fare ALTER sulle tabelle del nucleo.** La struttura delle tabelle del nucleo non è un'API di plugin e cambia con gli upgrade. Per conservare dati usa le tue tabelle (vedi [Migrazioni e comandi](migrations.nomen)).
- **Non infilare `vendor/` nella directory del plugin.** Installa le dipendenze nella radice del progetto; il plugin usa semplicemente l'autoloader.
- **Non scrivere segreti, token o password in `ActivityLog` o nel corpo delle notifiche.** Sia l'area di amministrazione sia l'esportazione CSV li tireranno fuori.
- **I plugin girano con PHP a pieni privilegi**, equivalenti al codice del sito. Installa solo plugin di cui ti fidi.

## Passi successivi

| Cosa vuoi vedere | Dove andare |
| --- | --- |
| Ogni campo di `plugin.json` | [Campi del manifest](manifest.nomen) |
| Scrivere descrizioni, registrare la sintassi | [NomenCode](../nomencode.nomen) |
| Agganciare hook per cambiare il comportamento | [Hook](hooks.nomen) |
| Aggiungere pagine, route e voci pubbliche | [Pagine e route](pages-and-routes.nomen) |
| Aggiungere pagine di amministrazione | [Pagine di amministrazione](admin-pages.nomen) |
| Agganciare UI alle pagine front-end | [Slot front-end](ui-slots.nomen) |
| Template e risorse statiche | [Template e risorse](templates-and-assets.nomen) |
| Creare tabelle, eseguire migrazioni, registrare comandi | [Migrazioni e comandi](migrations.nomen) |
| Attivare, disattivare, disinstallare, aggiornare | [Ciclo di vita](lifecycle.nomen) |
| Aggiungere moduli a `/nomen-api` | [API del sito](api.nomen) |
| Multilingue | [Multilingue](i18n.nomen) |
| Polling dello stato mobile | [Stato mobile e conferma sul telefono](mobile-status.nomen) |
| Release | [Release](release.nomen) |
