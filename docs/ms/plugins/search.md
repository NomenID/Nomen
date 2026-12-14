<h1>Search：carian dalam laman</h1>

Mencari halaman dokumentasi yang telah diterbitkan mengikut kata kunci. Secara lalai ia menyemak pangkalan data dan berfungsi sebaik sahaja dipasang; apabila halaman bertambah, anda boleh sambungkan Meilisearch / OpenSearch / Elasticsearch.

**Disertakan dalam pakej tetapi dilumpuhkan secara lalai** — bukan semua laman perlu meletakkan kotak carian di halaman utama.

## Pemasangan

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Tanpa plugin Pages, ia tidak dapat mencari apa-apa (yang dicari ialah jadual `pages`).

## Konfigurasi

`config/plugins/search.json` (jika fail ini tidak dibuat, enjin pangkalan data digunakan):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

Konfigurasi penuh untuk bertukar ke enjin luaran ada dalam [backend carian](../integrate/search-backends.nomen).

## Alamat yang dibuka

| Alamat | Kegunaan |
| --- | --- |
| `GET /search?q=<词>&page=<页>` | Halaman carian |
| `GET /nomen-api?action=query&list=search&srsearch=<词>` | Bentuk API |

Titik pelekap lalai ialah `/search`; ia boleh diubah dalam panel melalui « Titik Akses ».

## Perintah

```bash
php bin/nomen plugins search:reindex            # 补新增的页面
php bin/nomen plugins search:reindex --fresh    # 清空后全量重建
```

Dengan enjin `db`, perintah ini tidak melakukan apa-apa (pangkalan data tidak memerlukan indeks).

## Cara ia mencari

| Enjin | Perilaku |
| --- | --- |
| `db` | Mencari tajuk dan isi `pages` dengan `LIKE '%词%'`, lengkap dengan indeks dan penomboran halaman |
| `meilisearch` | Mendorong dokumen masuk dan menyusun mengikut kerelevanan Meilisearch |
| `opensearch` / `elasticsearch` | Sama, melalui API HTTP masing-masing |

**Apabila enjin luaran tidak dapat dihubungi, ia automatik kembali ke pangkalan data**; halaman carian tidak memaparkan ralat, hanya hasil dan kelajuan mengikut pangkalan data. Jadi jika anda « mengonfigurasi Meili tetapi terasa tidak berkesan », semak dahulu log ralat.

## Cache

Hasil dicache selama `cache_ttl` saat berdasarkan « enjin + kata kunci + nombor halaman + jumlah setiap halaman » (lalai 300). Selepas mengubah isi halaman, carian akan memaparkannya selewat-lewatnya 5 minit kemudian. Set `0` untuk melumpuhkan cache.

## Perangkap

- **Draf tidak masuk indeks**. Hanya halaman `published` yang didorong masuk, jadi kandungan yang baharu ditulis tidak dijumpai adalah perkara biasa.
- **Pembahagian perkataan Cina**: enjin pangkalan data ialah `LIKE` yang memadankan bahasa Cina secara literal, tanpa perlu pembahagian perkataan; untuk bahasa Cina, Meilisearch perlu memilih tokenizer yang betul, jika tidak hasilnya menjadi lebih buruk.
- **`--fresh` ada jurang kosong**: ia mengosongkan dahulu kemudian mengisi, dan dalam tempoh itu carian kosong. Laman besar yang mahu sifar gangguan jangan gunakan `--fresh`; lihat kaedah pertukaran indeks dalam [backend carian](../integrate/search-backends.nomen).
- **Halaman carian perlu dimasukkan ke navigasi sendiri**. Plugin tidak meletakkan entri dalam navigasi utama; tambahkannya dengan hook `nav.items`, atau tidak perlu dimasukkan ke menu panel pun tiada masalah.

## Senarai semak

- [ ] Ditambah ke `enabled`
- [ ] Plugin Pages juga dalam keadaan diaktifkan
- [ ] `/search?q=测试` ada hasil
- [ ] Enjin luaran telah menjalankan `search:reindex` dan bilangannya sepadan
- [ ] Navigasi ada entri (jika diingini)
