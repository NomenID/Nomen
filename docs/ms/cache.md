<h1>Cache</h1>

Cache ialah lapisan pecutan, bukan storan data. **Jika cache gagal, halaman tidak sepatutnya menunjukkan ralat, cuma menjadi lebih perlahan.**

## Empat backend

Di panel admin: “Tetapan” → “Cache”:

| Nilai | Keterangan |
| --- | --- |
| `auto` (lalai) | Guna Redis jika tersedia, jika tidak guna fail |
| `redis` | Paksa Redis; jika tidak tersedia, fallback ke fail |
| `file` | Fail, disimpan dalam `data/cache/` |
| `db` | Jadual pangkalan data `cache_items` |

Nombor pangkalan data Redis diambil daripada `redis.db` dalam `config/app.php`; `REDIS_DB` dalam `.env` boleh menimpanya. Apabila beberapa program berjalan pada Redis yang sama, **berikan pangkalan data berbeza kepada setiap tapak**: jika nombor pangkalan data sama, menambah awalan pada nama kunci hanya dapat mengelakkan pemadaman silap, tetapi tidak dapat mengelakkan operasi seperti `SCAN` dan `DBSIZE` daripada melihat kunci pihak lain.

Plugin boleh mendaftar pemacu sendiri:

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

Pemacu melaksanakan `Nomen\Src\Cache\Driver` (`get` / `put` / `forget`; jika tidak kena, pulangkan `null`). Untuk menyokong pembersihan sekali klik dari panel admin, laksanakan juga `flush()` daripada `Nomen\Src\Cache\Flushable`; **padam hanya kunci sendiri**.

## Rantai fallback

```
选中的后端 → file → none
```

Setiap fallback menulis satu baris `[cache] ... 不可用` ke log ralat. `none` bukan status ralat: semua fungsi berjalan normal, cuma setiap kali benar-benar membuat kueri.

**Kenapa fallback ke fail dan bukan terus menyerah**: cache fail tiada kebergantungan luaran, hampir tidak pernah gagal. Redis gagal, tapak tidak sepatutnya ikut gagal.

## Apa yang sedang di-cache

| Kandungan | Kunci | TTL |
| --- | --- | --- |
| Halaman versi `/special/version` | `special:version:<locale>` | 60 saat |
| Semakan “versi stabil terkini” | `update_check.latest` | 30 minit |
| Senarai halaman Pages | `pages:v<代次>:all:<public\\|drafts>` | 10 minit |
| HTML isi Pages + senarai isi | `pages:md:v<版本>:<正文哈希>` | 7 hari |
| Hasil carian (jika plugin search dipasang) | `search:<sha1>` | `cache_ttl`, lalai 300 saat |

Halaman versi perlu membaca manifest dan fail lesen plugin / skin; cache 60 saat cukup untuk menghalang pengimbasan berulang. **Kunci membawa locale**: dahulu locale ini tertinggal, maka apabila menukar bahasa seluruh halaman menjadi bahasa Inggeris (dibaiki dalam 1.3.5).

Cache isi Pages menggunakan **hash isi** sebagai kunci: menukar satu aksara sahaja bermakna kunci baharu, dan entri lama luput dengan sendirinya.

## Cara invalidasikan apabila kandungan berubah

Penciptaan, penyuntingan, pemadaman, pengimportan, dan perubahan menu senarai isi Pages semuanya memanggil `Cache::bump('pages')`: nombor generasi bertambah 1, dan semua kunci lama `pages:v<代次>:*` terus tidak kena lagi, tanpa perlu dicari satu per satu. TTL hanyalah jaring keselamatan.

Jika plugin ingin me-cache sekumpulan data yang “sekali diubah semuanya tidak sah”, lakukan juga seperti ini:

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// 数据改动后
Cache::bump('bookmarks');
```

## Membersihkan cache

Di panel admin: “Tetapan” → “Cache” → “Kosongkan cache”. Hanya kunci di bawah **awalan tapak ini** yang dibersihkan:

- Fail: padam `data/cache/*.cache`
- Pangkalan data: kosongkan `cache_items`
- Redis: cari dengan `SCAN` kunci `nomen:cache:<站点哈希>:*` lalu padam; **bukan `FLUSHDB`**——dalam pangkalan data yang sama mungkin ada program lain

Jika backend pemacu plugin tidak melaksanakan `Flushable`, panel admin akan memberitahu bahawa ia tidak disokong, tidak berpura-pura sudah membersihkan.

Operasi setara dari baris arahan:

```bash
# 文件缓存
rm -rf data/cache/*

# Redis：只清本站前缀（库编号在 .env 的 REDIS_DB）
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<站点哈希>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

Bila perlu membersihkan:

- Selepas naik taraf, halaman versi masih menunjukkan nombor lama (menunggu 60 saat pun boleh).
- Manifest plugin / skin diubah tetapi halaman versi tidak berubah.
- Backend cache ditukar dan fail cache lama tidak dibaca lagi (boleh padam `data/cache/` secara manual).

## Kapasiti dan peremajaan

Cache tidak sepatutnya menjatuhkan tapak kerana “penuh”. Ketiga-tiga lapisan masing-masing ada had:

| Backend | Cara peremajaan |
| --- | --- |
| `file` | Setiap penulisan ada kebarangkalian 1/50 untuk mengemaskan: mula-mula padam fail luput; jika melebihi `file_max_mb`, padam daripada yang paling lama sehingga 80% |
| `db` | Semasa menulis, padam baris luput; entri tunggal melebihi 8 MB tidak di-cache |
| `redis` | Setiap entri ada TTL, luput dikendalikan oleh Redis sendiri; entri tunggal melebihi 8 MB tidak di-cache |

**`maxmemory-policy` Redis ialah parameter peringkat instans: ia tidak melihat awalan mahupun pangkalan data.** Jika instans ditetapkan kepada `noeviction`, apabila memori penuh semua penulisan gagal (penulisan cache gagal hanya miss, tetapi sesi yang gagal ditulis bermakna keluar log masuk). Awalan menjamin “apabila kita membersihkan, hanya kunci kita yang dipadam”, tetapi tidak menjamin “apabila penuh, hanya kunci kita yang disingkirkan”. Pada instans kongsi, tetapkan dasar kepada `volatile-lru` (hanya menyingkirkan kunci ber-TTL), atau jalankan instans Redis berasingan untuk tapak ini.

## Item konfigurasi

| Item | Lokasi |
| --- | --- |
| Pilihan backend | `site_settings.cache.backend`, “Tetapan” di panel admin |
| Had cache fail | `cache.file_max_mb` dalam `config/app.php` (lalai 64), atau pemboleh ubah persekitaran `CACHE_FILE_MAX_MB` |
| Sambungan Redis | bahagian `redis` dalam `config/app.php`, `REDIS_*` dalam `.env` |
| Direktori cache fail | `data/cache/` |

Jika sambungan Redis gagal, sesi turut fallback (`[Session] Redis 不可用，回退文件存储`); kedua-duanya dinilai secara bebas.

## Penggunaan dalam plugin

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Empat peraturan:

- **Kunci mempunyai awalan dan dimensi yang mencukupi** (`bookmarks:top`, bukan `top`). Banyak plugin berkongsi ruang cache yang sama.
- **TTL ditentukan daripada “berapa lama data lama masih boleh diterima”**, bukan semakin lama semakin baik.
- **Jangan letak perkara yang “mesti masa nyata” ke dalam cache**: baki, semakan kebenaran, dan kiraan had kadar tidak sepatutnya melalui cache.
- **Apabila sekumpulan data tidak sah serentak, guna `generation` / `bump`**, jangan buat `forget` satu per satu semasa menyimpan——terlepas satu sahaja bermakna data kotor berpanjangan.

## Perangkap

- **locale tertinggal daripada kunci**: di tapak pelbagai bahasa muncul “seluruh halaman berbahasa Inggeris”; bug macam ini sukar direproduksi (perlu tukar bahasa untuk melihatnya).
- **Redis dan fail dicampur**: selepas menukar backend, kunci lama tidak dibaca; jangan harap “tukar balik masih kena”.
- **Memperlakukan cache sebagai storan**: perkara yang hilang sekali dibersihkan jangan dijadikan sumber data.
- **Dua cache masing-masing menulis satu salinan**: data yang sama jangan di-cache dua kali, sekali dalam teras dan sekali dalam plugin; logik invalidasikan lambat laun pasti tidak sepadan.

## Senarai semak

- [ ] Di pengeluaran guna Redis atau `auto`
- [ ] Setiap program pada Redis yang sama memakai pangkalan data berbeza
- [ ] Pada instans Redis kongsi, dasar bukan `noeviction`
- [ ] Semasa membersihkan cache, hanya awalan tapak ini yang dipadam
- [ ] Kunci yang ditulis plugin semuanya ada awalan dan TTL
- [ ] Direktori cache dipantau (cache fail ada had, tetapi cakera itu sendiri juga perlu diperhatikan)
