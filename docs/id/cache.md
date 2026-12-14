<h1>Cache</h1>

Cache adalah lapisan percepatan, bukan penyimpanan data. **Kalau cache rusak, halaman tidak seharusnya menampilkan error, hanya menjadi lebih lambat.**

## Empat backend

Di panel admin: “Pengaturan” → “Cache”:

| Nilai | Keterangan |
| --- | --- |
| `auto` (default) | Pakai Redis jika tersedia, kalau tidak pakai file |
| `redis` | Paksa Redis; jika tidak tersedia, fallback ke file |
| `file` | File, disimpan di `data/cache/` |
| `db` | Tabel database `cache_items` |

Nomor database Redis diambil dari `redis.db` di `config/app.php`; `REDIS_DB` di `.env` bisa menimpanya. Kalau beberapa program berjalan di Redis yang sama, **berikan database berbeda untuk setiap situs**: kalau nomor database sama, memberi prefiks pada nama kunci hanya mencegah penghapusan salah, tapi tidak mencegah operasi seperti `SCAN` dan `DBSIZE` saling melihat kunci pihak lain.

Plugin bisa mendaftarkan driver sendiri:

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

Driver mengimplementasikan `Nomen\Src\Cache\Driver` (`get` / `put` / `forget`; jika tidak kena, mengembalikan `null`). Untuk mendukung pembersihan sekali klik dari panel admin, implementasikan juga `flush()` dari `Nomen\Src\Cache\Flushable`; **hanya hapus kunci milik sendiri**.

## Rantai fallback

```
选中的后端 → file → none
```

Setiap fallback menulis satu baris `[cache] ... 不可用` ke log error. `none` bukan status error: semua fungsi berjalan normal, hanya saja setiap kali benar-benar melakukan kueri.

**Kenapa fallback ke file, bukan langsung menyerah**: cache file tidak punya dependensi eksternal, hampir tidak pernah rusak. Redis rusak, situs tidak seharusnya ikut rusak.

## Apa yang sedang di-cache

| Isi | Kunci | TTL |
| --- | --- | --- |
| Halaman versi `/special/version` | `special:version:<locale>` | 60 detik |
| Pemeriksaan “versi stabil terbaru” | `update_check.latest` | 30 menit |
| Daftar halaman Pages | `pages:v<代次>:all:<public\\|drafts>` | 10 menit |
| HTML isi Pages + daftar isi | `pages:md:v<版本>:<正文哈希>` | 7 hari |
| Hasil pencarian (jika plugin search terpasang) | `search:<sha1>` | `cache_ttl`, default 300 detik |

Halaman versi harus membaca manifest dan file lisensi plugin / skin; cache 60 detik cukup untuk mencegah pemindaian berulang. **Kunci memuat locale**: dulu locale ini tertinggal, sehingga saat ganti bahasa seluruh halaman jadi bahasa Inggris (diperbaiki di 1.3.5).

Cache isi Pages memakai **hash isi** sebagai kunci: mengubah satu huruf saja berarti kunci baru, dan entri lama kedaluwarsa dengan sendirinya.

## Cara invalidasi saat isi berubah

Pembuatan, penyuntingan, penghapusan, impor, dan perubahan menu daftar isi Pages semuanya memanggil `Cache::bump('pages')`: nomor generasi bertambah 1, dan semua kunci lama `pages:v<代次>:*` langsung tidak kena lagi, tanpa perlu dicari satu per satu. TTL hanyalah jaring pengaman.

Kalau plugin ingin me-cache sekelompok data yang “begitu diubah langsung semuanya invalid”, lakukan juga seperti ini:

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// 数据改动后
Cache::bump('bookmarks');
```

## Membersihkan cache

Di panel admin: “Pengaturan” → “Cache” → “Bersihkan cache”. Hanya kunci di bawah **prefiks situs ini** yang dibersihkan:

- File: hapus `data/cache/*.cache`
- Database: kosongkan `cache_items`
- Redis: cari dengan `SCAN` kunci `nomen:cache:<站点哈希>:*` lalu hapus; **bukan `FLUSHDB`**——di database yang sama mungkin ada program lain

Jika backend dari driver plugin tidak mengimplementasikan `Flushable`, panel admin akan memberi tahu bahwa tidak didukung, tidak berpura-pura sudah membersihkan.

Operasi setara lewat baris perintah:

```bash
# 文件缓存
rm -rf data/cache/*

# Redis：只清本站前缀（库编号在 .env 的 REDIS_DB）
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<站点哈希>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

Kapan perlu membersihkan:

- Setelah upgrade, halaman versi masih menunjukkan nomor lama (menunggu 60 detik juga boleh).
- Manifest plugin / skin diubah tetapi halaman versi tidak berubah.
- Backend cache diganti dan cache file lama tidak dibaca lagi (bisa hapus `data/cache/` secara manual).

## Kapasitas dan peremajaan

Cache tidak seharusnya menjatuhkan situs hanya karena “penuh”. Ketiga lapisan masing-masing punya batas:

| Backend | Cara peremajaan |
| --- | --- |
| `file` | Setiap penulisan punya peluang 1/50 untuk merapikan: hapus dulu file kedaluwarsa; jika melebihi `file_max_mb`, hapus dari yang paling lama sampai 80% |
| `db` | Saat menulis, hapus baris kedaluwarsa; entri tunggal di atas 8 MB tidak di-cache |
| `redis` | Setiap entri punya TTL, kedaluwarsa ditangani Redis sendiri; entri tunggal di atas 8 MB tidak di-cache |

**`maxmemory-policy` Redis adalah parameter tingkat instans: tidak melihat prefiks maupun database.** Jika instans disetel ke `noeviction`, saat memori penuh semua penulisan gagal (penulisan cache gagal hanya miss, tapi sesi yang gagal ditulis berarti keluar login). Prefiks menjamin “saat kita membersihkan, hanya kunci kita yang dihapus”, tapi tidak menjamin “saat penuh, hanya kunci kita yang diusir”. Pada instans bersama, setel kebijakan ke `volatile-lru` (hanya mengusir kunci ber-TTL), atau jalankan instans Redis terpisah untuk situs ini.

## Item konfigurasi

| Item | Lokasi |
| --- | --- |
| Pilihan backend | `site_settings.cache.backend`, “Pengaturan” di panel admin |
| Batas cache file | `cache.file_max_mb` di `config/app.php` (default 64), atau variabel lingkungan `CACHE_FILE_MAX_MB` |
| Koneksi Redis | bagian `redis` di `config/app.php`, `REDIS_*` di `.env` |
| Direktori cache file | `data/cache/` |

Jika koneksi Redis gagal, sesi juga ikut fallback (`[Session] Redis 不可用，回退文件存储`); keduanya dinilai secara independen.

## Pemakaian di plugin

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Empat aturan:

- **Kunci punya prefiks dan dimensi yang memadai** (`bookmarks:top`, bukan `top`). Banyak plugin berbagi ruang cache yang sama.
- **TTL ditentukan dari “berapa lama data lama masih bisa diterima”**, bukan makin lama makin baik.
- **Jangan taruh hal yang “harus real-time” ke cache**: saldo, pemeriksaan izin, dan hitungan rate limit tidak seharusnya lewat cache.
- **Kalau sekelompok data invalid bersamaan, pakai `generation` / `bump`**, jangan `forget` satu per satu saat menyimpan——satu terlewat berarti data kotor berkepanjangan.

## Jebakan

- **locale tertinggal dari kunci**: di situs multibahasa muncul “seluruh halaman berbahasa Inggris”; bug macam ini sulit direproduksi (perlu ganti bahasa untuk melihatnya).
- **Redis dan file dicampur**: setelah ganti backend, kunci lama tidak dibaca; jangan berharap “ganti balik masih kena”.
- **Memperlakukan cache sebagai penyimpanan**: hal yang hilang sekali bersihkan jangan dijadikan sumber data.
- **Dua cache menulis masing-masing satu salinan**: data yang sama jangan di-cache dua kali, sekali di inti dan sekali di plugin; logika invalidasi lama-lama pasti tidak cocok.

## Daftar periksa

- [ ] Di produksi pakai Redis atau `auto`
- [ ] Setiap program di Redis yang sama memakai database berbeda
- [ ] Pada instans Redis bersama, kebijakan bukan `noeviction`
- [ ] Saat membersihkan cache, hanya prefiks situs ini yang dihapus
- [ ] Kunci yang ditulis plugin semuanya punya prefiks dan TTL
- [ ] Direktori cache dipantau (cache file punya batas, tapi disk-nya sendiri juga perlu dilihat)
