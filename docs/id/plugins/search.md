<h1>Search：pencarian situs</h1>

Mencari halaman dokumentasi yang sudah diterbitkan berdasarkan kata kunci. Secara default memakai database dan langsung berfungsi setelah dipasang; jika halaman sudah banyak, kamu bisa menghubungkan Meilisearch / OpenSearch / Elasticsearch.

**Sudah termasuk dalam paket tetapi dinonaktifkan secara default** — tidak setiap situs perlu menaruh kotak pencarian di halaman depan.

## Pemasangan

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Tanpa plugin Pages, ia tidak bisa menemukan apa pun (yang dicari adalah tabel `pages`).

## Konfigurasi

`config/plugins/search.json` (jika file ini tidak dibuat, mesin database yang dipakai):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

Konfigurasi lengkap untuk pindah ke mesin eksternal ada di [backend pencarian](../integrate/search-backends.nomen).

## Alamat yang dibuka

| Alamat | Fungsi |
| --- | --- |
| `GET /search?q=<词>&page=<页>` | Halaman pencarian |
| `GET /nomen-api?action=query&list=search&srsearch=<词>` | Bentuk API |

Titik pemasangan (mount point) default adalah `/search`; bisa diubah di panel melalui « Titik Akses ».

## Perintah

```bash
php bin/nomen plugins search:reindex            # 补新增的页面
php bin/nomen plugins search:reindex --fresh    # 清空后全量重建
```

Dengan mesin `db`, perintah ini tidak melakukan apa-apa (database tidak perlu indeks).

## Cara kerjanya

| Mesin | Perilaku |
| --- | --- |
| `db` | Mencari judul dan isi `pages` dengan `LIKE '%词%'`, lengkap dengan indeks dan paginasi |
| `meilisearch` | Mendorong dokumen masuk dan mengurutkan berdasarkan relevansi Meilisearch |
| `opensearch` / `elasticsearch` | Sama, lewat API HTTP masing-masing |

**Jika mesin eksternal tidak bisa dihubungi, otomatis kembali ke database**; halaman pencarian tidak menampilkan error, hanya hasil dan kecepatannya mengikuti database. Jadi kalau kamu « sudah mengonfigurasi Meili tapi terasa tidak berefek », cek dulu log error.

## Cache

Hasil dicache selama `cache_ttl` detik berdasarkan « mesin + kata kunci + nomor halaman + jumlah per halaman » (default 300). Setelah mengubah isi halaman, pencarian baru mencerminkannya paling lama 5 menit kemudian. Setel `0` untuk menonaktifkan cache.

## Jebakan

- **Draf tidak masuk indeks**. Hanya halaman `published` yang didorong masuk, jadi konten yang baru ditulis tidak ditemukan adalah hal normal.
- **Tokenisasi bahasa Tionghoa**: mesin database adalah `LIKE` yang mencocokkan bahasa Tionghoa secara harfiah, tanpa perlu tokenisasi; untuk Meilisearch dengan bahasa Tionghoa harus memilih tokenizer yang tepat, kalau tidak hasilnya malah lebih buruk.
- **`--fresh` punya jeda kosong**: mengosongkan dulu lalu mengisi, dan selama itu pencarian kosong. Situs besar yang butuh nol gangguan jangan pakai `--fresh`; lihat cara menukar indeks di [backend pencarian](../integrate/search-backends.nomen).
- **Halaman pencarian harus dimasukkan ke navigasi sendiri**. Plugin tidak memasukkan entri ke navigasi utama; tambahkan dengan hook `nav.items`, atau tidak usah dimasukkan ke menu panel juga tidak apa-apa.

## Daftar periksa

- [ ] Ditambahkan ke `enabled`
- [ ] Plugin Pages juga dalam keadaan aktif
- [ ] `/search?q=测试` ada hasilnya
- [ ] Mesin eksternal sudah menjalankan `search:reindex` dan jumlahnya cocok
- [ ] Navigasi punya entri (jika diinginkan)
