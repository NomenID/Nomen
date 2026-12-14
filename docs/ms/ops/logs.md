<h1>Log dan pemantauan</h1>

Apabila masalah timbul, log adalah perkara yang paling berharga. Log Nomen terbahagi kepada tiga lapisan: nginx, PHP-FPM, dan aplikasi.

## Di mana ia berada

| Log | Lokasi (panel BT) | Kandungan |
| --- | --- | --- |
| akses nginx | `/www/wwwlogs/<域名>.log` | Setiap permintaan: IP, UA, kod status, masa diambil |
| ralat nginx | `/www/wwwlogs/<域名>.error.log` | Time out upstream, ranap PHP |
| PHP-FPM | Sama (`error_log` menunjuk ke situ) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Aplikasi | Sama | Output `error_log()` |

Tanpa panel BT: lihat `error_log` dalam `php.ini` dan arahan `access_log` / `error_log` nginx.

## Konvensyen awalan

| Awalan | Sumber | Perlu diambil tindakan? |
| --- | --- | --- |
| `[nomen]` | Ralat teras; ralat 500 membawa kod 8 aksara | Perlu dilihat |
| `[Plugins]` | Kegagalan pemuatan plugin / pendaftaran hook | Perlu dilihat |
| `[SECURITY]` | Perkara seperti pepper tidak ditetapkan | **Mesti dilihat** |
| `[Session]` / `[redis]` / `[cache]` | Fallback backend | Kadang-kadang |
| `[GeoIP]` | Pustaka hilang / kegagalan menghurai | Abaikan |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## Cara menyiasat ralat pengguna

Pengguna memberi anda kod 8 aksara (yang dipaparkan pada halaman):

```bash
grep '3f9a1c7e' <域名>.error.log
```

Kod hanya wujud untuk ralat di atas 500; 4xx tidak menjananya (itu ialah penolakan biasa).

Tiada kod? Berikan satu titik masa dan alamat halaman:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## Apa yang log akses perlihatkan

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**Perhatikan log\_format nginx**: format lalai tidak mengandungi masa; anda perlu menambah `$request_time` sendiri dalam vhost.

## Jangan harap perkara berikut daripada log

- **Log ralat PHP mungkin dimatikan**: dengan `display_errors=Off` dan `log_errors=Off` tiada apa-apa yang ditulis. Semak dengan `php -i | grep log_errors`.
- **Log CLI dan FPM bukan di tempat yang sama**: ralat `php bin/nomen` pergi ke stderr, bukan ke log nginx.
- **`error_log()` menulis ke error\_log PHP**, bukan fail milik aplikasi. Untuk memisahkannya, gunakan `error_log($msg, 3, '/path')`.

## Pemantauan

Jika prob luaran sudah mencukupi, jangan pasang sekumpulan agen. Sekurang-kurangnya:

1. **Prob HTTP**: lawati alamat yang benar-benar merender PHP (`/special/version`), sekali seminit, amaran selepas 3 kegagalan berturut-turut.
1. **Cakera**: amaran melebihi 85%.
1. **Sijil**: amaran 14 hari sebelum tamat tempoh.
1. **Sandaran**: amaran apabila fail tidak dikemas kini selama lebih 26 jam.

Jika anda mengehos sendiri Uptime Kuma, data degupan jantung berada dalam MySQL (bukan SQLite). Untuk menyemak status terakhir:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

Apabila berlaku gangguan, lihat **garis masa** dahulu (bila, laman mana, sebab apa) — lebih tepat daripada persampelan berulang sendiri.

## Penyimpanan dan privasi

- Log akses mengandungi IP dan UA, yang merupakan maklumat peribadi; tulis tempoh penyimpanan dalam dasar privasi.
- **Jangan log token, kata laluan, atau kod e-mel**. Selepas nyahpepijat, ingat untuk membuang baris `error_log` itu.
- Log yang dimampatkan disimpan selama 14 hari cukup untuk mencari masalah terkini; untuk trend jangka panjang lihat pemantauan, bukan log.

## Senarai semak

- [ ] `log_errors` dihidupkan dan ralat ada tempat untuk mendarat
- [ ] Rotasi log telah dikonfigurasi dan `logrotate -d` telah dijalankan secara dry-run
- [ ] kod 500 boleh dicari dalam log
- [ ] ada prob HTTP dan ia menyasarkan halaman dinamik
- [ ] tiada nilai sensitif dalam log
