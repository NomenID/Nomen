# Хуки: рендеринг страниц и навигация

> Эта страница генерируется `code-scripts/docgen.php`; после изменения кода просто перегенерируйте её; ручные правки будут перезаписаны.
>
> Источник: `docs-internal/docmeta/hooks.json` и точки вызова `Hooks::filter` / `Hooks::emit` в коде

## Хуки этой группы

| Хук | Тип | Параметры | Момент |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | Итоговый HTML подвала (после рендеринга config/footer.php или partial скина) |
| `footer.links` | filter | links, brand, layout | Массив ссылок подвала |
| `layout.body.end` | filter | html, layout | Перед `</body>` макета |
| `layout.body.start` | filter | html, layout | После `<body>` макета |
| `layout.head` | filter | html, layout | Перед `</head>` макета; возвращаемое значение выводится как есть (ядро здесь выдаёт meta generator / версия / скин / язык) |
| `meta.robots` | filter | directives, layout, path | При сборке meta robots в head; возвращает массив директив (например, `['noindex']`); пустой массив означает, что ничего не выводится. Макет панели управления по умолчанию использует `noindex, nofollow`; плагины могут разрешать по путям или добавлять такие директивы, как `noarchive` |
| `meta.tags` | filter | tags, layout | После сборки meta в head страницы; начинающиеся с `og:` выводятся как `property`, остальные — как `name` |
| `nav.items` | filter | items, userId | После сборки навигации сайта (общая для PHP-макета и Vue-оболочки) |
| `viewer.props` | filter | viewer, userId, user | После сборки данных viewer для SPA |

## Точки вызова

### footer.html

- Тип: filter
- Параметры: html, layout, brand, links
- Момент: Итоговый HTML подвала (после рендеринга config/footer.php или partial скина)
- Точки вызова:
  - `src/Footer.php`（filter）

### footer.links

- Тип: filter
- Параметры: links, brand, layout
- Момент: Массив ссылок подвала
- Точки вызова:
  - `src/Footer.php`（filter）

### layout.body.end

- Тип: filter
- Параметры: html, layout
- Момент: Перед `</body>` макета
- Точки вызова: срабатывает со стороны макета скина; исходный код находится в его собственном репозитории

### layout.body.start

- Тип: filter
- Параметры: html, layout
- Момент: После `<body>` макета
- Точки вызова: срабатывает со стороны макета скина; исходный код находится в его собственном репозитории

### layout.head

- Тип: filter
- Параметры: html, layout
- Момент: Перед `</head>` макета; возвращаемое значение выводится как есть (ядро здесь выдаёт meta generator / версия / скин / язык)
- Точки вызова: срабатывает со стороны макета скина; исходный код находится в его собственном репозитории

### meta.robots

- Тип: filter
- Параметры: directives, layout, path
- Момент: При сборке meta robots в head; возвращает массив директив (например, `['noindex']`); пустой массив означает, что ничего не выводится. Макет панели управления по умолчанию использует `noindex, nofollow`; плагины могут разрешать по путям или добавлять такие директивы, как `noarchive`
- Точки вызова:
  - `src/Meta.php`（filter）

### meta.tags

- Тип: filter
- Параметры: tags, layout
- Момент: После сборки meta в head страницы; начинающиеся с `og:` выводятся как `property`, остальные — как `name`
- Точки вызова:
  - `src/Meta.php`（filter）

### nav.items

- Тип: filter
- Параметры: items, userId
- Момент: После сборки навигации сайта (общая для PHP-макета и Vue-оболочки)
- Точки вызова:
  - `src/Nav.php`（filter）

### viewer.props

- Тип: filter
- Параметры: viewer, userId, user
- Момент: После сборки данных viewer для SPA
- Точки вызова:
  - `src/AppData.php`（filter）
