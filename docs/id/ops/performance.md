<h1>Performa dan Kapasitas</h1>

Biaya satu permintaan terutama berasal dari empat hal: startup PHP dan pemuatan framework, kueri basis data, template dan hook, serta layanan eksternal (Redis / pencarian / SMTP). Optimalkan sesuai urutan ini; manfaatnya menurun dari atas ke bawah.

## Ukur dulu

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Log kueri lambat basis data (MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP harus mem-parsing semua file setiap permintaan. Dengan opcache, hasil kompilasi tetap berada di memori; **ini yang paling hemat biaya**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` berarti perubahan file berlaku paling lambat 2 detik; **tidak perlu reload saat deploy**. Jika dimatikan (`=0`), performa sedikit lebih baik, tetapi setiap perubahan kode harus reload PHP-FPM — kalau lupa, jadinya «sudah diubah tapi tidak berefek».

```bash
php -i | grep opcache
```

## Redis

Sesi dan cache sama-sama bisa disimpan di Redis. Jika Redis mati, akan fallback ke file, tetapi penulisan konkuren pada cache file saling menunggu kunci; pada konkurensi tinggi perbedaannya terasa.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

Rasio hit yang terus-menerus di bawah 80% menandakan ada masalah pada desain kunci cache (TTL terlalu pendek, kunci terlalu terpecah); menambah cache tidak ada gunanya.

Saat berbagi instance Redis, setel `maxmemory-policy` ke `volatile-lru`. `noeviction` menolak penulisan begitu memori penuh: cache yang tidak bisa ditulis hanya sekadar miss; **sesi yang tidak bisa ditulis berarti pengguna terlogout**. Setiap situs memakai `REDIS_DB` yang berbeda; jangan berdesakan di database yang sama.

## Basis data

| Masalah | Gejala | Penanganan |
| --- | --- | --- |
| Kurang indeks | Halaman daftar makin lambat di halaman-halaman belakang | Buat indeks sesuai `WHERE` / `ORDER BY` |
| `LIKE '%kata%'` | Pencarian lambat (mesin bawaan plugin pencarian) | Di atas 10 ribu halaman, ganti ke Meilisearch |
| `COUNT(*)` pada tabel besar | Total paginasi lambat | Cache totalnya, atau ganti ke «masih ada lagi» |
| Kueri N+1 | Ratusan kueri di halaman daftar | Ambil sekaligus dengan satu `IN (...)` |

Periksa apakah indeks benar-benar terpakai:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

`type` bernilai `ALL` berarti full table scan.

## Disk: baca acak dan baca/tulis sekuensial itu dua hal berbeda

Dua disk di mesin yang sama: tulis sekuensial bisa sama-sama cepat, **tapi baca acak bisa berbeda puluhan kali lipat**:

| Skenario | Cocok ditaruh di mana |
| --- | --- |
| Log, backup, arsip | Disk lambat tidak masalah (tulis sekuensial) |
| Basis data, indeks pencarian | Harus di disk cepat (baca acak intensif) |

Data terukur: saat indeks Meilisearch ditaruh di disk lambat, kueri yang sama berubah dari **60ms menjadi 9645ms**; dipindah kembali ke disk cepat langsung kembali ke 46ms.

Untuk mengukur kecepatan asli sebuah disk (**`iflag=direct` wajib ada**; kalau tidak, yang dibaca adalah page cache dan kedua disk terlihat sama cepatnya):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

Jangan percaya `/sys/block/*/queue/rotational`: di mesin virtual nilainya sering terbalik.

## Memori

**Jangan menilai dari `used` milik `free` atau penjumlahan RSS dari `ps`**: library bersama dan opcache dihitung dua kali, angkanya menggelembung dua-tiga kali lipat.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` di atas 10 baru benar-benar tegang. Penggunaan swap tinggi tapi `so` di `vmstat` adalah 0, itu hanya page dingin sisa puncak historis; **jangan bersihkan dengan `swapoff -a`** — jika memori yang tersedia tidak muat untuk page-page itu, langsung OOM.

## Konkurensi

`pm.max_children` PHP-FPM menentukan batas konkurensi. Nilai pengalaman:

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

Pemakaian nyata per proses dihitung dengan Pss (bukan RSS). Terlalu besar → memori habis; terlalu kecil → permintaan mengantre (502 / 504).

## Artefak frontend

`public/assets/dist/` berisi JS/CSS hasil build. Sudah ada di paket rilis, tidak perlu build di tempat.

- Mengubah kode sumber `frontend/` harus `npm run build`.
- Aset statis memakai `?v=`; jika diubah, ganti nomor versinya.
- Jangan mengecualikan `dist/` dari backup dengan alasan «bisa di-build ulang jadi tak apa» — server tidak memasang node, tidak bisa di-build ulang.

## Referensi kapasitas

| Skala | Saran |
| --- | --- |
| Ratusan pengguna, ribuan halaman | Satu mesin 2C4G + SQLite atau MySQL, cache file sudah cukup |
| Puluhan ribu pengguna, seratus ribu halaman | 4C8G + MySQL + Redis, pencarian pakai Meilisearch (di disk cepat) |
| Di atasnya | Basis data dan pencarian dipisah ke mesin berbeda, depan diberi CDN |

**Ukur dulu, baru tambah kapasitas**. Menambah memori dan ganti ke disk cepat sering lebih efektif daripada ganti arsitektur, dan «naik microservices» tidak ada gunanya di skala ini.
