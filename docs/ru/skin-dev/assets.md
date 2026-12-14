<h1>Статические ресурсы</h1>

CSS / JS скина лежат в каталоге `assets/` самого скина и раздаются маршрутом ядра `/skin-assets/<slug>/` с хешем содержимого и кешем на 7 дней. Больше не копируйте файлы в `public/assets/skins/`.

CSS ядра лежит в `public/css/` и общий для всех скинов. **Скины не должны менять файлы ядра** — при обновлении они будут перезаписаны.

## Как файлы

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

В макете генерируйте адрес с помощью `Skins::assetUrl()`:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` — это первые 8 символов md5 содержимого файла: при изменении файла он меняется автоматически, вручную писать не нужно. Ресурсы раздаются, только если скин установлен (существует `skins/<slug>/skin.json`); path traversal и расширения не из белого списка отклоняются. Эта возможность требует Nomen 1.14.3+.

Мелкие правки на несколько десятков строк можно встроить прямо в макет, но они не кешируются, и любое изменение увеличивает всю страницу; для настоящих скинов используйте `assets/` выше.

## CSS-переменные

Чтобы поменять цвета скина, переопределите эти переменные — не трогайте цвета в селекторах. Ядро определяет набор в `public/css/style.css` (тёмная тема по умолчанию, ниже `[data-theme="light"]` — светлая); скину достаточно переопределить `:root` и `[data-theme="light"]`:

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

Для светлой темы напишите `[data-theme="light"] { --color-bg: #ffffff; ... }`; **нужны оба набора**, иначе при переключении темы половина цветов не подхватится.

Использование в компонентах:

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

Добавление запасного значения `var(--color-bg-secondary, #161b22)` надёжнее: если скин пропустит определение, цвет не станет прозрачным.

## Тёмная / светлая

- Написать только один набор цветов = поддержка только одной темы. Либо пишите оба, либо всё через переменные.
- Итоговое значение темы макет пишет в `<html data-theme>`: без предпочтения пользователя — следует системе, а пользователь может зафиксировать светлую / тёмную. CSS компонентов понимает только `[data-theme="light"]`; не слушайте сами `prefers-color-scheme`, иначе будет конфликт с локальным предпочтением сайта.
- Защита от мигания при первом экране: в макете перед CSS установите `data-theme` встроенным скриптом (этот фрагмент есть в скелете).

## RTL

Арабский, иврит и персидский нужно зеркалировать. В ядре есть `public/css/rtl.css`, который подключается для RTL-языков:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

В собственном CSS скина не пишите направленные свойства вроде `margin-left` / `padding-right`; используйте `margin-inline-start`, `padding-inline-end`,`text-align: start`. Если написали направленные свойства, их придётся зеркалировать ещё и в `rtl.css` — легко пропустить.

`<html dir="...">` выводит макет (`I18n::dir()`); не зашивайте `ltr`.

## Шрифты

В `--font` уже есть запасной шрифт для китайского (`Noto Sans SC`). Если скин хочет сменить шрифт:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Собственные файлы шрифтов кладите в `assets/fonts/`, а в CSS используйте относительный путь `url("fonts/foo.woff2")` — CSS раздаётся из `/skin-assets/<slug>/skin.css`, поэтому относительный путь попадает в собственный `assets/` скина. Приоритет у `.woff2`, `.woff` — как запасной. **Не подключайте внешние CDN шрифтов**: в некоторых регионах они вообще не загрузятся, и страница мигнёт.

## Изображения

- Иконки скина — предпочитайте SVG, кладите в `assets/`.
- В CSS используйте относительный путь `url("images/foo.svg")`, либо в PHP генерируйте абсолютный адрес через `Skins::assetUrl($self, 'images/foo.svg')`.
- Декоративным изображениям добавляйте `alt=""`; для информативных пишите осмысленный `alt`.

## Чек-лист

- [ ] Ресурсы генерируются через `Skins::assetUrl()`, без рукописных путей `/assets/skins/`
- [ ] Просмотрено в светлой теме (не только тест тёмной)
- [ ] Просмотрено на языке RTL
- [ ] Открывалось на телефоне, нет горизонтальной полосы прокрутки
- [ ] Ни один файл в `public/css/` не изменён
