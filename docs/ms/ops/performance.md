<h1>Prestasi dan Kapasiti</h1>

Kos satu permintaan terutamanya tertumpu pada empat perkara: permulaan PHP dan pemuatan rangka kerja, pertanyaan pangkalan data, templat dan hook, serta perkhidmatan luaran (Redis / carian / SMTP). Optimumkan mengikut susunan ini: pulangannya daripada tertinggi ke terendah.

## Ukur dahulu

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Log pertanyaan perlahan pangkalan data (MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP perlu menghurai semua fail pada setiap permintaan. opcache mengekalkan hasil kompilasi dalam memori — **ini item dengan pulangan paling tinggi berbanding kosnya**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` bermaksud perubahan fail berkuat kuasa dalam masa 2 saat; **tiada reload diperlukan semasa penggunaan**. Mematikannya (`=0`) memberikan prestasi yang sedikit lebih baik, tetapi setiap perubahan kod perlu reload PHP-FPM — jika terlupa, itulah kes "dah ubah tapi tak jadi".

```bash
php -i | grep opcache
```

## Redis

Sesi dan cache boleh disimpan dalam Redis. Jika Redis jatuh, ia akan berundur kepada fail, tetapi tulis serentak cache fail akan saling menunggu kunci, dan perbezaannya ketara pada konkurensi tinggi.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

Jika kadar hit kekal di bawah 80% untuk masa yang lama, reka bentuk kunci cache bermasalah (TTL terlalu pendek, kunci terlalu berpecah); menambah cache tidak membantu.

Apabila berkongsi satu instans Redis, tetapkan `maxmemory-policy` kepada `volatile-lru`. `noeviction` terus menolak tulis apabila memori penuh: cache yang tidak dapat ditulis hanyalah miss, **tetapi sesi yang tidak dapat ditulis bermakna log keluar**. Setiap tapak guna `REDIS_DB` yang berbeza; jangan sesakkan dalam pangkalan data yang sama.

## Pangkalan data

| Masalah | Simptom | Penyelesaian |
| --- | --- | --- |
| Indeks tiada | Halaman senarai semakin perlahan bila menatal | Bina indeks mengikut `WHERE` / `ORDER BY` |
| `LIKE '%perkataan%'` | Carian perlahan (enjin lalai plugin carian) | Bila halaman melebihi sepuluh ribu, tukar kepada Meilisearch |
| `COUNT(*)` pada jadual besar | Jumlah halaman perlahan | Cache jumlahnya, atau tukar kepada "masih ada lagi" |
| Pertanyaan N+1 | Beratus pertanyaan pada halaman senarai | Ambil semuanya sekali dengan satu `IN (...)` |

Semak sama ada indeks benar-benar digunakan:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

Jika `type` ialah `ALL`, itu imbasan penuh jadual.

## Cakera: bacaan rawak dan baca/tulis jujukan adalah dua perkara berbeza

Pada dua cakera dalam mesin yang sama, tulis jujukan mungkin sama-sama pantas, **tetapi bacaan rawak boleh berbeza berpuluh kali ganda**:

| Senario | Sesuai diletak di mana |
| --- | --- |
| Log, sandaran, arkib | Cakera perlahan tidak mengapa (tulis jujukan) |
| Pangkalan data, indeks carian | Mesti cakera pantas (bacaan rawak padat) |

Data sebenar: meletakkan indeks Meilisearch pada cakera perlahan membuat pertanyaan yang sama bertukar daripada **60ms kepada 9645ms**; dipindah semula ke cakera pantas, terus kembali kepada 46ms.

Untuk mengukur kelajuan sebenar cakera (**`iflag=direct` wajib ada**; jika tidak ia hanya membaca cache halaman dan kedua-dua cakera kelihatan pantas):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

Jangan percaya `/sys/block/*/queue/rotational`: pada mesin maya nilai ini sering terbalik.

## Memori

**Jangan nilai menggunakan `used` dalam `free` atau jumlah RSS dalam `ps`**: pustaka kongsi dan opcache dikira berulang, menjadikan jumlah kelihatan 2–3 kali lebih tinggi.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` melebihi 10 baharu dikira benar-benar sesak. Jika penggunaan swap tinggi tetapi `so` dalam `vmstat` ialah 0, itu cuma halaman sejuk yang tinggal daripada puncak sejarah; **jangan gunakan `swapoff -a` untuk membersihkannya** — apabila memori tersedia tidak dapat menampung halaman-halaman itu, ia terus OOM.

## Konkurensi

`pm.max_children` PHP-FPM menentukan had konkurensi. Nilai pengalaman:

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

Penggunaan sebenar setiap proses dikira mengikut Pss (bukan RSS). Terlalu besar → memori habis; terlalu kecil → permintaan beratur (502 / 504).

## Hasil binaan hadapan

`public/assets/dist/` ialah JS/CSS yang telah dibina. Ia disertakan dalam pakej keluaran; tiada perlu bina di tempat.

- Mengubah kod sumber `frontend/` memerlukan `npm run build`.
- Aset statik ada `?v=`; selepas mengubahnya, tukar nombor versi.
- Jangan kecualikan `dist/` daripada sandaran dengan alasan "boleh dibina semula, jadi tak perlu dijaga" — pelayan tiada node dipasang, tidak dapat dibina semula.

## Rujukan kapasiti

| Skala | Cadangan |
| --- | --- |
| Beberapa ratus pengguna, beberapa ribu halaman | Satu mesin 2C4G + SQLite atau MySQL, cache fail mencukupi |
| Puluhan ribu pengguna, ratus ribu halaman | 4C8G + MySQL + Redis, carian guna Meilisearch (cakera pantas) |
| Lebih tinggi lagi | Pangkalan data dan carian asingkan mesin, CDN di hadapan |

**Ukur dahulu, baharu tambah kapasiti**. Menambah memori dan menukar kepada cakera pantas selalunya lebih berkesan daripada menukar seni bina, manakala "naik ke microservice" pada skala ini tiada pulangan.
