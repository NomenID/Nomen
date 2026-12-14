<h1>Carian</h1>

Carian ialah pemalam yang disertakan dalam pakej (`plugins/search/`) dan **tidak diaktifkan secara lalai**. Ia mencari dalam halaman yang diterbitkan pemalam Pages; draf tidak muncul.

## Mengaktifkan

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

`base_path` ialah titik pemasangan; ia juga boleh diubah daripada «Titik akses» di kawasan pentadbiran.

## Enjin

| `engine` | Keterangan |
| --- | --- |
| `db` (lalai) | Menjalankan `LIKE` pada jadual `pages`; padanan tajuk diletakkan di hadapan. Tidak perlu memasang apa-apa |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Seperti OpenSearch, konfigurasi ditulis dalam bahagian `elasticsearch` |

Apabila enjin luaran tidak dapat dihubungi, **ia kembali secara automatik kepada `db`**, hanya satu baris ditulis ke log; kotak carian tidak memberi 500.

## Membina indeks

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` tidak perlu membina indeks. `--fresh` ada tetingkap (bersih dahulu, kemudian isi); bagaimana situs besar mencapai sifar gangguan, lihat [Backend carian](integrate/search-backends.nomen).

## Antara muka

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Memulangkan `total`, `engine`, `results` daripada `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Butiran

Item konfigurasi, cache, pembahagian perkataan Cina, tetingkap pembinaan semula: lihat [Pemalam rasmi / Search](plugins/search.nomen) dan [Backend carian](integrate/search-backends.nomen).
