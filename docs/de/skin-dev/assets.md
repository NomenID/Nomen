<h1>Statische Assets</h1>

Die CSS-/JS-Dateien eines Skins liegen im eigenen `assets/`-Verzeichnis des Skins und werden über die Route `/skin-assets/<slug>/` des Kerns ausgeliefert – mit Inhalts-Hash und 7-Tage-Cache. Lege keine Dateien mehr in `public/assets/skins/` ab.

Das CSS des Kerns liegt in `public/css/` und wird von allen Skins geteilt. **Ändere keine Kerndateien im Skin** – sie werden bei einem Upgrade überschrieben.

## Als Dateien ablegen

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

Im Layout werden die Adressen mit `Skins::assetUrl()` erzeugt:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` sind die ersten 8 Zeichen des md5 des Dateiinhalts; es ändert sich automatisch, wenn die Datei geändert wird – kein Handschreiben nötig. Assets werden nur ausgeliefert, wenn der Skin installiert ist (`skins/<slug>/skin.json` existiert); Pfad-Traversal und nicht in der Whitelist stehende Erweiterungen werden abgelehnt. Diese Funktion erfordert Nomen 1.14.3+.

Auch Feinabstimmungen von ein paar Dutzend Zeilen können direkt ins Layout eingebaut werden, aber sie können nicht gecacht werden, und jede Änderung bläht die gesamte Seite auf; ein ordentlicher Skin nutzt das `assets/`-Verfahren von oben.

## CSS-Variablen

Zum Umfärben eines Skins überschreibt man diese Variablen – man ändert nicht die Farben in den Selektoren. Der Kern definiert einen Satz in `public/css/style.css` (dunkel ist Standard, unter `[data-theme="light"]` das helle); es reicht, im Skin `:root` und `[data-theme="light"]` zu überschreiben:

```css
:root {
    --color-bg: #0d1117;              /* Seitenhintergrund */
    --color-bg-secondary: #161b22;    /* Karten, Panels */
    --color-bg-tertiary: #21262d;     /* eine Ebene heller */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* sekundärer Text */
    --color-text-subtle: #6e7681;     /* schwächere Hinweise */
    --color-primary: #2f81f7;         /* Markenfarbe / Hauptbutton */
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

Für das helle Theme schreibt man `[data-theme="light"] { --color-bg: #ffffff; ... }`. **Beide Sätze müssen vorhanden sein**, sonst sieht der Nutzer beim Theme-Wechsel halb umgestellte Farben.

Anwendung in Komponenten:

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

Ein Fallback-Wert `var(--color-bg-secondary, #161b22)` macht es stabiler: Wenn der Skin eine Definition vergisst, wird nichts transparent.

## Dunkel / Hell

- Nur einen Farbsatz schreiben bedeutet, nur ein Theme zu unterstützen. Entweder beide Sätze schreiben oder durchgehend Variablen verwenden.
- Den endgültigen Theme-Wert schreibt das Layout auf `<html data-theme>`: Gibt es keine Nutzer-Präferenz, folgt es dem System; Nutzer können auch Hell/Dunkel festlegen. Komponenten-CSS kennt nur `[data-theme="light"]`; lausche nicht selbst auf `prefers-color-scheme`, sonst kollidiert das mit der lokalen Präferenz der Site.
- Flackern beim ersten Aufruf verhindern: Im Layout vor dem CSS per Inline-Skript `data-theme` setzen (das Skelett enthält diesen Abschnitt).

## RTL

Arabisch, Hebräisch und Persisch müssen gespiegelt werden. Der Kern hat `public/css/rtl.css`, das bei RTL-Sprachen geladen wird:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Schreibe im CSS des Skins keine Richtungseigenschaften wie `margin-left` / `padding-right`; verwende `margin-inline-start`, `padding-inline-end` und `text-align: start`. Schreibt man Richtungseigenschaften, muss man sie in `rtl.css` noch einmal spiegeln – das übersieht man leicht.

`<html dir="...">` wird vom Layout ausgegeben (`I18n::dir()`); nicht fest auf `ltr` schreiben.

## Schriften

`--font` enthält bereits einen chinesischen Fallback (`Noto Sans SC`). Will der Skin die Schrift wechseln:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Eigene Schriftdateien legt man in `assets/fonts/` ab und referenziert sie im CSS über relative Pfade wie `url("fonts/foo.woff2")` – das CSS wird von `/skin-assets/<slug>/skin.css` ausgeliefert, also landen relative Pfade im eigenen `assets/` des Skins. `.woff2` hat Vorrang, `.woff` als Fallback. **Verweise nicht auf externe Font-CDN** – in manchen Regionen laden sie gar nicht, und die Seite flackert.

## Bilder

- Für Icons im Skin bevorzugt SVG verwenden; sie gehören in `assets/`.
- Im CSS relative Pfade `url("images/foo.svg")` verwenden oder in PHP mit `Skins::assetUrl($self, 'images/foo.svg')` absolute Adressen erzeugen.
- Dekorative Bilder bekommen `alt=""`; informative Bilder einen klaren `alt`.

## Checkliste

- [ ] Assets werden mit `Skins::assetUrl()` erzeugt; keine handgeschriebenen `/assets/skins/`-Pfade
- [ ] Unter dem hellen Theme geprüft (nicht nur dunkel)
- [ ] Unter einer RTL-Sprache geprüft
- [ ] Auf dem Handy geöffnet; kein horizontaler Scrollbalken
- [ ] Keine Dateien in `public/css/` geändert
