# Хуки: рендеринг сторінок і навігація

> Ця сторінка генерується `code-scripts/docgen.php`; після зміни коду просто перегенеруйте її; ручні правки буде перезаписано.
>
> Джерело: `docs-internal/docmeta/hooks.json` і точки виклику `Hooks::filter` / `Hooks::emit` у коді

## Хуки цієї групи

| Хук | Тип | Параметри | Момент |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | Підсумковий HTML підвалу (після рендерингу config/footer.php або partial скіна) |
| `footer.links` | filter | links, brand, layout | Масив посилань підвалу |
| `layout.body.end` | filter | html, layout | Перед `</body>` макета |
| `layout.body.start` | filter | html, layout | Після `<body>` макета |
| `layout.head` | filter | html, layout | Перед `</head>` макета; повернене значення виводиться як є (ядро тут надає meta generator / версія / скін / мова) |
| `meta.robots` | filter | directives, layout, path | Під час збирання meta robots у head; повертає масив директив (напр., `['noindex']`); порожній масив означає, що нічого не виводиться. Макет адмінпанелі за замовчуванням використовує `noindex, nofollow`; плагіни можуть відкривати доступ за шляхами або додавати такі директиви, як `noarchive` |
| `meta.tags` | filter | tags, layout | Після збирання meta у head сторінки; ті, що починаються з `og:`, виводяться як `property`, решта — як `name` |
| `nav.items` | filter | items, userId | Після збирання навігації сайту (спільна для PHP-макета й Vue-оболонки) |
| `viewer.props` | filter | viewer, userId, user | Після збирання даних viewer для SPA |

## Точки виклику

### footer.html

- Тип: filter
- Параметри: html, layout, brand, links
- Момент: Підсумковий HTML підвалу (після рендерингу config/footer.php або partial скіна)
- Точки виклику:
  - `src/Footer.php`（filter）

### footer.links

- Тип: filter
- Параметри: links, brand, layout
- Момент: Масив посилань підвалу
- Точки виклику:
  - `src/Footer.php`（filter）

### layout.body.end

- Тип: filter
- Параметри: html, layout
- Момент: Перед `</body>` макета
- Точки виклику: спрацьовує з боку макета скіна; вихідний код знаходиться в його власному репозиторії

### layout.body.start

- Тип: filter
- Параметри: html, layout
- Момент: Після `<body>` макета
- Точки виклику: спрацьовує з боку макета скіна; вихідний код знаходиться в його власному репозиторії

### layout.head

- Тип: filter
- Параметри: html, layout
- Момент: Перед `</head>` макета; повернене значення виводиться як є (ядро тут надає meta generator / версія / скін / мова)
- Точки виклику: спрацьовує з боку макета скіна; вихідний код знаходиться в його власному репозиторії

### meta.robots

- Тип: filter
- Параметри: directives, layout, path
- Момент: Під час збирання meta robots у head; повертає масив директив (напр., `['noindex']`); порожній масив означає, що нічого не виводиться. Макет адмінпанелі за замовчуванням використовує `noindex, nofollow`; плагіни можуть відкривати доступ за шляхами або додавати такі директиви, як `noarchive`
- Точки виклику:
  - `src/Meta.php`（filter）

### meta.tags

- Тип: filter
- Параметри: tags, layout
- Момент: Після збирання meta у head сторінки; ті, що починаються з `og:`, виводяться як `property`, решта — як `name`
- Точки виклику:
  - `src/Meta.php`（filter）

### nav.items

- Тип: filter
- Параметри: items, userId
- Момент: Після збирання навігації сайту (спільна для PHP-макета й Vue-оболонки)
- Точки виклику:
  - `src/Nav.php`（filter）

### viewer.props

- Тип: filter
- Параметри: viewer, userId, user
- Момент: Після збирання даних viewer для SPA
- Точки виклику:
  - `src/AppData.php`（filter）
