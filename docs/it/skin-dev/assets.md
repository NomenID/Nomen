<h1>Risorse statiche</h1>

Il CSS / JS della skin sta nella directory `assets/` della skin stessa, servito dalla route `/skin-assets/<slug>/` del core, con hash del contenuto e cache di 7 giorni. Non copiare più file in `public/assets/skins/`.

Il CSS del core sta in `public/css/` ed è condiviso da tutte le skin. **Le skin non devono modificare i file del core**: verrebbero sovrascritti dall'aggiornamento.

## Come file

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

Nel layout genera gli indirizzi con `Skins::assetUrl()`:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` sono i primi 8 caratteri dell'md5 del contenuto del file: cambiano da soli quando modifichi il file, non serve scriverli a mano. Le risorse vengono servite solo se la skin è installata (esiste `skins/<slug>/skin.json`); i path traversal e le estensioni fuori whitelist vengono rifiutati. Questa funzionalità richiede Nomen 1.14.3+.

Piccole regolazioni di qualche decina di righe possono anche stare inline nel layout, ma non sono cacheabili e ogni modifica ingrandisce l'intera pagina; per skin serie usa la `assets/` qui sopra.

## Variabili CSS

Per cambiare i colori della skin sovrascrivi queste variabili, senza toccare i colori nei selettori. Il core ne definisce un set in `public/css/style.css` (il tema scuro è quello predefinito, sotto `[data-theme="light"]` ci sono i colori chiari); alla skin basta sovrascrivere `:root` e `[data-theme="light"]`:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

Per il tema chiaro scrivi `[data-theme="light"] { --color-bg: #ffffff; ... }`; **servono entrambi i set**, altrimenti quando l'utente cambia tema metà dei colori non seguono.

Uso nei componenti:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

Aggiungere un valore di fallback `var(--color-bg-secondary, #161b22)` è più stabile: se la skin dimentica una definizione non diventa trasparente.

## Scuro / chiaro

- Scrivere un solo set di colori = supportare un solo tema. O scrivi entrambi, o fai tutto con le variabili.
- Il valore finale del tema è scritto dal layout in `<html data-theme>`: senza preferenze utente segue il sistema, e l'utente può anche fissare chiaro / scuro. Il CSS dei componenti riconosce solo `[data-theme="light"]`; non ascoltare tu stesso `prefers-color-scheme`, altrimenti confligge con la preferenza locale del sito.
- Evita il flash al primo caricamento: nel layout, prima del CSS, imposta `data-theme` con uno script inline (lo snippet c'è nello skeleton).

## RTL

Arabo, ebraico e persiano vanno specchiati. Il core ha `public/css/rtl.css`, caricato per le lingue RTL:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Nel CSS della skin non usare proprietà direzionali come `margin-left` / `padding-right`; usa `margin-inline-start`, `padding-inline-end`,`text-align: start`. Se scrivi proprietà direzionali devi rispecchiarle anche in `rtl.css` — è facile dimenticarsene.

`<html dir="...">` è emesso dal layout (`I18n::dir()`); non fissarlo a `ltr`.

## Font

`--font` include già un fallback per il cinese (`Noto Sans SC`). Se la skin vuole cambiare font:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

I file font propri vanno in `assets/fonts/`; nel CSS usa un percorso relativo `url("fonts/foo.woff2")` — il CSS viene servito da `/skin-assets/<slug>/skin.css`, quindi il percorso relativo cade nella `assets/` della skin. `.woff2` ha la precedenza, `.woff` come fallback. **Non usare CDN esterni per i font**: in alcune regioni non si caricano proprio e la pagina lampeggia.

## Immagini

- Per le icone usate dalla skin preferisci SVG, dentro `assets/`.
- Nel CSS usa un percorso relativo `url("images/foo.svg")`, oppure in PHP genera l'indirizzo assoluto con `Skins::assetUrl($self, 'images/foo.svg')`.
- Alle immagini decorative aggiungi `alt=""`; per le immagini informative scrivi un `alt` chiaro.

## Checklist

- [ ] Le risorse sono generate con `Skins::assetUrl()`, senza percorsi `/assets/skins/` scritti a mano
- [ ] Controllato anche in tema chiaro (non solo in scuro)
- [ ] Controllato in una lingua RTL
- [ ] Aperto sul telefono, senza barra di scorrimento orizzontale
- [ ] Nessun file in `public/css/` modificato
