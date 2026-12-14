# Kancalar: sayfa işleme ve gezinme

> Bu sayfa `code-scripts/docgen.php` tarafından oluşturulur; kodu değiştirdikten sonra yeniden oluşturmanız yeterlidir; elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `docs-internal/docmeta/hooks.json` ve kod içindeki `Hooks::filter` / `Hooks::emit` çağrı noktaları

## Bu gruptaki kancalar

| Kanca | Tür | Parametreler | Zaman |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | Alt bilginin son HTML'i (config/footer.php veya skin partial işlendikten sonra) |
| `footer.links` | filter | links, brand, layout | Alt bilgi bağlantıları dizisi |
| `layout.body.end` | filter | html, layout | Yerleşimin `</body>` kapanışından önce |
| `layout.body.start` | filter | html, layout | Yerleşimin `<body>` açılışından sonra |
| `layout.head` | filter | html, layout | Yerleşimin `</head>` kapanışından önce; dönüş değeri olduğu gibi çıktılanır (çekirdek burada generator / sürüm / skin / dil meta etiketlerini verir) |
| `meta.robots` | filter | directives, layout, path | head içindeki robots meta etiketi derlenirken; direktif dizisi döndürür (örn. `['noindex']`); boş dizi hiçbir şeyin çıktılanmadığı anlamına gelir. Yönetim yerleşimi varsayılan olarak `noindex, nofollow` kullanır; eklentiler yola göre serbest bırakabilir veya `noarchive` gibi direktifler ekleyebilir |
| `meta.tags` | filter | tags, layout | Sayfa head'indeki meta etiketleri derlendikten sonra; `og:` ile başlayanlar `property` olarak, diğerleri `name` olarak çıktılanır |
| `nav.items` | filter | items, userId | Site gezinmesi derlendikten sonra (PHP yerleşimi ve Vue kabuğu tarafından ortak kullanılır) |
| `viewer.props` | filter | viewer, userId, user | SPA'nın viewer verileri derlendikten sonra |

## Tetikleme noktaları

### footer.html

- Tür: filter
- Parametreler: html, layout, brand, links
- Zaman: Alt bilginin son HTML'i (config/footer.php veya skin partial işlendikten sonra)
- Tetikleme noktaları:
  - `src/Footer.php`（filter）

### footer.links

- Tür: filter
- Parametreler: links, brand, layout
- Zaman: Alt bilgi bağlantıları dizisi
- Tetikleme noktaları:
  - `src/Footer.php`（filter）

### layout.body.end

- Tür: filter
- Parametreler: html, layout
- Zaman: Yerleşimin `</body>` kapanışından önce
- Tetikleme noktaları: skin yerleşimi tarafından tetiklenir; kaynak kodu kendi deposundadır

### layout.body.start

- Tür: filter
- Parametreler: html, layout
- Zaman: Yerleşimin `<body>` açılışından sonra
- Tetikleme noktaları: skin yerleşimi tarafından tetiklenir; kaynak kodu kendi deposundadır

### layout.head

- Tür: filter
- Parametreler: html, layout
- Zaman: Yerleşimin `</head>` kapanışından önce; dönüş değeri olduğu gibi çıktılanır (çekirdek burada generator / sürüm / skin / dil meta etiketlerini verir)
- Tetikleme noktaları: skin yerleşimi tarafından tetiklenir; kaynak kodu kendi deposundadır

### meta.robots

- Tür: filter
- Parametreler: directives, layout, path
- Zaman: head içindeki robots meta etiketi derlenirken; direktif dizisi döndürür (örn. `['noindex']`); boş dizi hiçbir şeyin çıktılanmadığı anlamına gelir. Yönetim yerleşimi varsayılan olarak `noindex, nofollow` kullanır; eklentiler yola göre serbest bırakabilir veya `noarchive` gibi direktifler ekleyebilir
- Tetikleme noktaları:
  - `src/Meta.php`（filter）

### meta.tags

- Tür: filter
- Parametreler: tags, layout
- Zaman: Sayfa head'indeki meta etiketleri derlendikten sonra; `og:` ile başlayanlar `property` olarak, diğerleri `name` olarak çıktılanır
- Tetikleme noktaları:
  - `src/Meta.php`（filter）

### nav.items

- Tür: filter
- Parametreler: items, userId
- Zaman: Site gezinmesi derlendikten sonra (PHP yerleşimi ve Vue kabuğu tarafından ortak kullanılır)
- Tetikleme noktaları:
  - `src/Nav.php`（filter）

### viewer.props

- Tür: filter
- Parametreler: viewer, userId, user
- Zaman: SPA'nın viewer verileri derlendikten sonra
- Tetikleme noktaları:
  - `src/AppData.php`（filter）
