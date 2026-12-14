<h1>Pencarian</h1>

Pencarian adalah plugin yang disertakan dalam paket (`plugins/search/`) dan **tidak aktif secara bawaan**. Yang dicari adalah halaman terbit plugin Pages; draf tidak muncul.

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

`base_path` adalah titik pemasangan; bisa juga diubah dari «Titik akses» di area admin.

## Mesin

| `engine` | Keterangan |
| --- | --- |
| `db` (bawaan) | Menjalankan `LIKE` pada tabel `pages`; yang cocok di judul diletakkan di depan. Tidak perlu menginstal apa pun |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Sama seperti OpenSearch, konfigurasi ditulis di bagian `elasticsearch` |

Saat mesin eksternal tidak dapat dihubungi, **otomatis kembali ke `db`**, hanya satu baris ditulis ke log; kotak pencarian tidak akan 500.

## Membangun indeks

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` tidak perlu membangun indeks. `--fresh` punya jendela (bersihkan dulu, lalu isi); bagaimana situs besar mencapai nol gangguan, lihat [Backend pencarian](integrate/search-backends.nomen).

## Antarmuka

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Mengembalikan `total`, `engine`, `results` dari `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Detail

Item konfigurasi, cache, pemisahan kata bahasa Mandarin, jendela pembangunan ulang: lihat [Plugin resmi / Search](plugins/search.nomen) dan [Backend pencarian](integrate/search-backends.nomen).
