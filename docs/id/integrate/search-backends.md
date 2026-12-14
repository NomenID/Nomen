<h1>Backend pencarian</h1>

Plugin pencarian (`search`) menanyai database secara langsung secara bawaan dan langsung berfungsi setelah dipasang. Ketika halaman sudah banyak, Anda bisa pindah ke Meilisearch, OpenSearch, atau Elasticsearch.

**Pastikan benar-benar membutuhkannya sebelum mengganti backend**: backend database masih berfungsi pada skala puluhan ribu halaman (kueri `LIKE` + indeks); pindah ke backend eksternal berarti satu layanan lagi yang harus dirawat, dibackup, dan bisa mati.

## Konfigurasi

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<kunci-pencarian>",
        "index": "nomen_pages"
    }
}
```

| Kunci | Keterangan |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Hasil per halaman, 1–50, bawaan 10 |
| `cache_ttl` | Cache hasil dalam detik, bawaan 300; `0` menonaktifkan cache |
| `<engine>` | Parameter koneksi backend yang bersangkutan |

Parameter setiap backend:

| Backend | Kunci |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` boleh tanpa garis miring di akhir; kode yang menanganinya. `index` bawaan adalah `nomen_pages`.

**Jika backend salah dikonfigurasi atau tidak dapat dijangkau, otomatis kembali ke database**; halaman pencarian tidak menampilkan error, hanya lebih lambat. Jadi jika "Meili sudah dikonfigurasi tapi sepertinya tidak berpengaruh", lihat dulu log error.

## Membangun indeks

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- Tanpa `--fresh`: hanya dokumen baru yang ditambahkan (ditulis dengan menimpa sesuai slug).
- Dengan `--fresh`: **semua dokumen di indeks senama dikosongkan dulu**, lalu seluruh kumpulan didorong.

Ketika `engine` adalah `db`, perintah ini tidak melakukan apa pun dan langsung memberi tahu bahwa tidak perlu indeks.

## Jendela pembangunan ulang penuh

`--fresh` berarti "mengosongkan di tempat lalu mengisi lagi": antara pengosongan dan selesai, pencarian tidak mengembalikan apa pun. Dengan hanya beberapa ratus halaman butuh hitungan detik; dengan puluhan ribu bisa memakan puluhan detik.

**Jika situsnya besar dan Anda tidak ingin gangguan**, jangan pakai `--fresh`; lakukan dalam dua langkah:

1. Buat manual nama indeks baru di Meilisearch (mis. `nomen_pages_new`), arahkan `index` di `config/plugins/search.json` ke sana, dan jalankan sekali `search:reindex` tanpa `--fresh` (indeks baru memang sudah kosong).
1. Setelah selesai, kembalikan `index` ke nama asli, tukar secara atomik dengan `POST /swap-indexes` milik Meilisearch, lalu hapus indeks lama.

**Situs yang disknya tidak memuat kedua salinan "lama + baru" harus memutuskan sendiri**: `--fresh` menyisakan celah kosong, dan swap butuh ruang ekstra.

## Di mana Meilisearch berada

Di mesin dengan disk mekanis, **indeks harus ditaruh di disk cepat**. Terukur: meletakkan indeks LMDB milik Meilisearch di disk lambat membuat latensi pencarian naik dari 60 ms ke 9,6 detik. Log dan backup dengan akses sekuensial aman di disk lambat; data yang banyak baca acak tidak.

```bash
# konfirmasi direktori data
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

Di produksi, berikan Meilisearch setidaknya proses sendiri dan satu `master_key`; untuk `api_key` pakai kunci pencarian read-only dan jangan pernah taruh admin key di konfigurasi plugin — plugin hanya perlu menulis dokumen dan mencari.

## Apa yang masuk ke indeks

Plugin mendorong **halaman Pages yang dipublikasikan**: judul, ringkasan, isi teks polos, slug, dan waktu pembaruan. Jika halaman pencarian tidak menemukan apa pun setelah `--fresh`, periksa dengan urutan ini:

1. Apakah halamannya `published` (draf tidak pernah masuk indeks).
1. Apakah jumlah baris di keluaran `search:reindex` cocok dengan jumlah halaman di area admin.
1. Apakah nama `index` di backend cocok dengan konfigurasi (huruf besar/kecil, dan ada spasi ekstra yang menyusup atau tidak).

## Halaman pencarian

Titik pasang bawaan adalah `/search` dan bisa diubah di "Titik koneksi" area admin. String kueri adalah `?q=` dan nomor halaman `?page=`.

Anda juga bisa memakai API situs:

```
GET /nomen-api?action=query&list=search&srsearch=<kata-kunci>
```

Hasilnya membawa kolom `engine` yang menunjukkan backend mana yang menjawab kali ini — berguna saat memecahkan masalah.

## Caching

`cache_ttl` bawaan 300 detik. Hasil pencarian di-cache berdasarkan "backend + kata kunci + nomor halaman + jumlah per halaman", jadi:

- Setelah mengedit konten halaman, pencarian baru mencerminkannya paling lambat dalam 5 menit; bersihkan cache untuk melihatnya segera.
- Backend cache adalah yang satu untuk seluruh situs (Redis / file / database); tanpa Redis, jatuh ke file.

## Daftar periksa

- [ ] `engine` ejaannya benar
- [ ] `host` dapat dijangkau dari situs ini (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` adalah kunci pencarian, bukan master key
- [ ] `search:reindex` sudah dijalankan dan angkanya cocok
- [ ] Untuk situs besar, ruang disk dan celah kosong dikonfirmasi dapat diterima sebelum membangun ulang
- [ ] Waktu cache disesuaikan dengan frekuensi pembaruan konten
