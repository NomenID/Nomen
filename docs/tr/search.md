<h1>Arama</h1>

Arama, paketle birlikte gelen bir eklentidir (`plugins/search/`) ve **varsayılan olarak etkin değildir**. Pages eklentisinin yayınlanmış sayfalarını arar; taslaklar görünmez.

## Etkinleştirme

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

`base_path` bağlantı noktasıdır; yönetim alanındaki «Erişim noktaları» bölümünden de değiştirilebilir.

## Motorlar

| `engine` | Açıklama |
| --- | --- |
| `db` (varsayılan) | `pages` tablosunda `LIKE` çalıştırır; başlık eşleşmeleri öne gelir. Hiçbir şey kurmak gerekmez |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | OpenSearch ile aynı; yapılandırma `elasticsearch` bölümüne yazılır |

Dış motor bağlanamadığında **otomatik olarak `db` kapsamına döner**, günlüğe yalnızca bir satır yazılır; arama kutusu 500 döndürmez.

## Dizin oluşturma

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` dizin oluşturma gerektirmez. `--fresh` bir pencereye sahiptir (önce temizle, sonra doldur); büyük siteler sıfır kesintiye nasıl ulaşır, [Arama arka uçları](integrate/search-backends.nomen) bölümüne bakın.

## Arayüz

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

`query.search` içinden `total`, `engine`, `results` döndürür (`slug` / `title` / `summary` / `excerpt` / `url`).

## Ayrıntılar

Yapılandırma öğeleri, önbellek, Çince sözcük bölümleme, yeniden oluşturma penceresi: [Resmî eklenti / Search](plugins/search.nomen) ve [Arama arka uçları](integrate/search-backends.nomen) bölümlerine bakın.
