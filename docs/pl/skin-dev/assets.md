<h1>Zasoby statyczne</h1>

CSS / JS skórki znajdują się w katalogu `assets/` skórki i są serwowane przez trasę rdzenia `/skin-assets/<slug>/`, z hashem treści i 7-dniowym cache. Nie kopiuj więcej plików do `public/assets/skins/`.

CSS rdzenia jest w `public/css/` i jest współdzielone przez wszystkie skórki. **Skórki nie powinny modyfikować plików rdzenia** — zostaną nadpisane przy aktualizacji.

## Jako pliki

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

W układzie generuj adres za pomocą `Skins::assetUrl()`:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` to pierwsze 8 znaków md5 treści pliku — zmienia się automatycznie po zmianie pliku, nie trzeba pisać ręcznie. Zasoby są serwowane tylko, gdy skórka jest zainstalowana (istnieje `skins/<slug>/skin.json`); path traversal i rozszerzenia spoza białej listy są odrzucane. Ta funkcja wymaga Nomen 1.14.3+.

Drobne poprawki na kilkadziesiąt linii można też wstawić bezpośrednio inline w układzie, ale nie są cache'owane, a każda zmiana powiększa całą stronę; poważne skórki używają powyższego `assets/`.

## Zmienne CSS

Aby zmienić kolory skórki, nadpisz te zmienne — nie zmieniaj kolorów w selektorach. Rdzeń definiuje zestaw w `public/css/style.css` (ciemny jest domyślny, poniżej `[data-theme="light"]` jest jasny); skórce wystarczy nadpisać `:root` i `[data-theme="light"]`:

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

Dla jasnego motywu napisz `[data-theme="light"] { --color-bg: #ffffff; ... }`; **trzeba dać oba zestawy**, inaczej przy zmianie motywu połowa kolorów nie nadąży.

Użycie w komponentach:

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

Dodanie wartości zapasowej `var(--color-bg-secondary, #161b22)` jest bezpieczniejsze: jeśli skórka zapomni definicji, nie stanie się przezroczysta.

## Ciemny / jasny

- Napisanie tylko jednego zestawu kolorów = wsparcie tylko jednego motywu. Albo napisz oba, albo wszystko przez zmienne.
- Ostateczną wartość motywu zapisuje układ w `<html data-theme>`: bez preferencji użytkownika podąża za systemem, a użytkownik może też ustalić jasny / ciemny. CSS komponentów rozpoznaje tylko `[data-theme="light"]`; nie nasłuchuj sam `prefers-color-scheme`, bo będzie kłócić się z lokalną preferencją witryny.
- Ochrona przed migotaniem przy pierwszym ekranie: w układzie, przed CSS, ustaw `data-theme` skryptem inline (ten fragment jest w szkielecie).

## RTL

Arabski, hebrajski i perski wymagają odbicia lustrzanego. Rdzeń ma `public/css/rtl.css`, ładowany dla języków RTL:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

We własnym CSS skórki nie pisz właściwości kierunkowych typu `margin-left` / `padding-right`; używaj `margin-inline-start`, `padding-inline-end`,`text-align: start`. Jeśli napiszesz właściwości kierunkowe, trzeba je odbić ponownie w `rtl.css` — łatwo o tym zapomnieć.

`<html dir="...">` jest wypisywane przez układ (`I18n::dir()`); nie zapisuj na sztywno `ltr`.

## Fonty

`--font` zawiera już fallback dla chińskiego (`Noto Sans SC`). Jeśli skórka chce zmienić fonty:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Własne pliki fontów umieść w `assets/fonts/`, a w CSS używaj względnej ścieżki `url("fonts/foo.woff2")` — CSS jest serwowany z `/skin-assets/<slug>/skin.css`, więc względna ścieżka ląduje we własnym `assets/` skórki. `.woff2` ma pierwszeństwo, `.woff` jako fallback. **Nie korzystaj z zewnętrznych CDN-ów fontów**; w niektórych regionach nie wczytają się wcale, a strona mignie.

## Obrazy

- Ikony używane przez skórkę — preferuj SVG, umieszczaj w `assets/`.
- W CSS używaj względnej ścieżki `url("images/foo.svg")`, albo w PHP generuj absolutny adres przez `Skins::assetUrl($self, 'images/foo.svg')`.
- Do obrazów dekoracyjnych dodaj `alt=""`; obrazy niosące informację opisuj jasnym `alt`.

## Lista kontrolna

- [ ] Zasoby generowane przez `Skins::assetUrl()`, bez ręcznie wpisanych ścieżek `/assets/skins/`
- [ ] Sprawdzone w jasnym motywie (nie tylko test ciemnego)
- [ ] Sprawdzone w języku RTL
- [ ] Otwierane na telefonie, brak poziomego paska przewijania
- [ ] Nie zmodyfikowano żadnego pliku w `public/css/`
