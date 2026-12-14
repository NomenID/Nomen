<h1>Template e risorse</h1>

L'HTML di un plugin ha solo due strade: un file PHP in `templates/`, oppure stringhe costruite direttamente nella funzione di gestione. **Oltre venti righe di HTML non vanno costruite a mano**, mettile in un template, così anche lo skin può sovrascriverle.

## Template

```
plugins/example/
├── templates/
│   ├── status.php        corpo del pannello
│   └── list.php          pagina elenco
├── layouts/
│   └── wide.php          layout del plugin (facoltativo)
└── assets/
    └── example.css
```

Rendering:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // applica il layout predefinito del sito
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // applica il layout del plugin
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // solo il frammento, senza layout
```

Dopo `@` c'è lo slug del plugin. Le variabili disponibili nel template sono le chiavi dell'array del secondo parametro (passato a `extract()`), quindi:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

Il commento `@var` all'inizio del file è per le persone, non è obbligatorio, ma l'editor PHP lo usa per il completamento, quindi vale la pena scriverlo.

**Tutti gli output vanno escapati.** Il template è PHP puro, senza livello di escape automatico; `<?= $row['title'] ?>` è XSS.

### Lo skin può sovrascrivere

Ordine di ricerca (`Skins::template()`):

1. Skin corrente `skins/<skin>/templates/@example/list.php`
1. Skin predefinito `skins/<skin>/templates/@example/list.php`
1. Il plugin stesso `plugins/example/templates/list.php`

Lo stesso vale per il layout del plugin: lo skin lo mette in `skins/<skin>/layouts/@example/wide.php`. Quindi il plugin gestisce il contenuto e lo skin l'aspetto; quando l'amministratore cambia skin, le pagine del plugin cambiano insieme.

### Non copiare i frammenti comuni

Per i frammenti già presenti nel sito usa quelli forniti dal core, non copiarne una versione nel plugin:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // selettore lingua
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // drawer per dispositivi mobili
```

`Skins::template()` restituisce un percorso; fai `require` e le variabili vengono prese dallo scope corrente. Anche questi frammenti possono essere sovrascritti dallo skin.

## Risorse statiche

Mettile in `plugins/example/assets/`, servite tramite `/plugin-assets/<slug>/<percorso>` già registrato dal core.

Meglio dichiararle nel manifest: il layout le emette da solo, e puoi specificare le dipendenze e in quali pagine caricarle:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` è un wildcard per i percorsi; se è vuoto vale per tutto il sito. I dettagli dei campi sono in [campi del manifest](manifest.md#assets).

Se devi decidere cosa caricare in base a valori a runtime, registralo in `boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

I due modi vengono uniti e deduplicati; quelli dichiarati nel manifest vengono prima.

Ottenere l'URL di una risorsa (quando scrivi `<img>` a mano nel template):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` genera `/plugin-assets/example/icon.svg?v=<primi 8 caratteri dell'hash del contenuto>`: cambiando il file cambia l'URL, niente `?v=` da aggiornare a mano.

### Cosa si può servire

| Tipo | Estensione |
| --- | --- |
| Stili | css |
| Script | js |
| Immagini | svg png jpg jpeg gif webp ico |
| Font | woff woff2 ttf |
| Dati | json |

Qualsiasi altro tipo è sempre 404. `.php`, `.sql`, `.env` e simili non verranno mai serviti, e il percorso non può uscire da `assets`.

La risposta della risorsa include `Cache-Control: public, max-age=604800` (7 giorni). **Se cambi il file ma non il numero di versione**, CDN e browser potrebbero ancora usare quello vecchio; la versione mtime di `assetUrl()` risolve il problema — per gli URL scritti a mano aggiungi da solo `?v=<8 caratteri casuali>`.

### CSS con le variabili del sito

Lo stile del plugin deve seguire il tema chiaro/scuro del sito, niente colori fissi:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

Il secondo parametro di `var()` è il valore di fallback, usato quando lo skin non definisce quella variabile. La tabella completa delle variabili è in [risorse statiche degli skin](../skin-dev/assets.nomen). Il colore del marchio va usato solo come accento, non a blocchi interi.

## Estendere altri componenti

C'è un caso in cui il plugin non produce una pagina, ma aggiunge una capacità a un componente del core. La convenzione è **oggetto globale + rilevamento delle capacità**; se il core non lo trova, degrada:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // il core usa questi due campi per disegnare <svg>
    }
};
```

Lato core:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // usa la capacità fornita dal plugin
} else {
    // degrada: mostra del testo per l'inserimento manuale
}
```

L'esempio esistente è il plugin `totp-qr`: disegna nel browser il codice QR per la verifica in due passaggi, il segreto non esce mai dal sito; senza il plugin, la pagina delle impostazioni mostra solo il testo del segreto. Scrivendo plugin del genere ricorda: **il core deve funzionare anche senza sapere che esisti**; non far sì che la mancanza del plugin causi una pagina bianca.

## Elenco di controllo

- [ ] Ogni `<?=` nel template ha `htmlspecialchars()`
- [ ] `@<slug>` coincide con il nome della directory
- [ ] Le risorse sono tutte registrate con `Plugins::style()` / `script()`, niente `<link>` scritto a mano nei template
- [ ] I colori usano variabili CSS; provati sia chiaro che scuro
- [ ] Aperto su cellulare (le pagine elenco dei plugin sono le più soggette a overflow orizzontale)
