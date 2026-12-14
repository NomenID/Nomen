<h1>Log dan pemantauan</h1>

Saat ada masalah, log adalah hal yang paling berharga. Log Nomen terdiri dari tiga lapisan: nginx, PHP-FPM, dan aplikasi.

## Di mana lokasinya

| Log | Lokasi (panel BT) | Isi |
| --- | --- | --- |
| akses nginx | `/www/wwwlogs/<domain>.log` | Per permintaan: IP, UA, kode status, waktu |
| error nginx | `/www/wwwlogs/<domain>.error.log` | Timeout upstream, PHP crash |
| PHP-FPM | Sama (`error_log` menunjuk ke sana) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Aplikasi | Sama | Keluaran `error_log()` |

Tanpa panel BT: lihat `error_log` di `php.ini` dan direktif `access_log` / `error_log` milik nginx.

## Konvensi prefiks

| Prefiks | Sumber | Perlu ditangani? |
| --- | --- | --- |
| `[nomen]` | Error inti; 500 membawa kode 8 karakter | Ya |
| `[Plugins]` | Gagal memuat plugin / mendaftarkan hook | Ya |
| `[SECURITY]` | Hal seperti pepper yang belum diatur | **Wajib** |
| `[Session]` / `[redis]` / `[cache]` | Fallback backend | Kadang-kadang |
| `[GeoIP]` | Pustaka hilang / gagal parsing | Abaikan |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## Cara menelusuri error yang dilaporkan pengguna

Pengguna memberi Anda kode 8 karakter (yang ditampilkan di halaman):

```bash
grep '3f9a1c7e' <域名>.error.log
```

Kode hanya ada untuk error di atas 500; 4xx tidak menghasilkan kode (itu penolakan normal).

Tidak ada kode? Berikan titik waktu plus alamat halaman:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## Apa yang terlihat di log akses

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**Perhatikan log\_format nginx**: format bawaan tidak menyertakan waktu; tambahkan sendiri `$request_time` di vhost.

## Apa yang tidak diharapkan dari log

- **Log error PHP bisa saja mati**: dengan `display_errors=Off` dan `log_errors=Off` tidak ada yang ditulis. Periksa dengan `php -i | grep log_errors`.
- **Log CLI dan FPM bukan tempat yang sama**: error `php bin/nomen` masuk ke stderr, bukan ke log nginx.
- **`error_log()` menulis ke error\_log PHP**, bukan ke file milik aplikasi. Untuk memisahkannya, gunakan `error_log($msg, 3, '/path')`.

## Pemantauan

Jika probe eksternal sudah cukup, jangan pasang banyak agen. Minimal:

1. **Probe HTTP**: pukul alamat yang benar-benar me-render PHP (`/special/version`), sekali per menit, peringatan setelah 3 kali gagal berturut-turut.
1. **Disk**: peringatan di atas 85%.
1. **Sertifikat**: peringatan 14 hari sebelum kedaluwarsa.
1. **Backup**: peringatan saat file tidak diperbarui lebih dari 26 jam.

Jika Anda self-host Uptime Kuma, data heartbeat ada di MySQL (bukan SQLite). Untuk menanyakan status terakhir:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

Saat ada yang down, lihat dulu **linimasa** (jam berapa, situs mana, apa penyebabnya) — lebih akurat daripada sampling sendiri berulang-ulang.

## Retensi dan privasi

- Log akses berisi IP dan UA — informasi pribadi; tuliskan periode retensi di kebijakan privasi.
- **Jangan log token, kata sandi, atau kode email**. Setelah debugging, ingat untuk menghapus baris `error_log`.
- Menyimpan log terkompresi selama 14 hari cukup untuk menemukan masalah terbaru; tren jangka panjang lihat di pemantauan, bukan di log.

## Daftar periksa

- [ ] `log_errors` aktif dan error punya tempat jatuh
- [ ] Rotasi log dikonfigurasi dan `logrotate -d` sudah dijalankan kering (dry-run)
- [ ] Kode 500 bisa dicari di log
- [ ] Ada probe HTTP yang memukul halaman dinamis
- [ ] Tidak ada nilai sensitif di log
