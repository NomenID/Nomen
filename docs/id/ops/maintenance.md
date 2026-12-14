<h1>Pemeliharaan harian</h1>

Disusun berdasarkan frekuensi. Setiap item dapat dipastikan dengan satu perintah, tidak bergantung pada ingatan.

## Setiap hari (atau saat alarm terpicu)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## Mingguan

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

Standar penilaian cadangan adalah «dapat dipulihkan», bukan «file ada». Lakukan latihan setidaknya sebulan sekali (lihat [Cadangan dan pemulihan](../integrate/backup-restore.nomen)).

## Bulanan

| Item | Cara memeriksa |
| --- | --- |
| Masa berlaku sertifikat | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| Pembaruan basis data GeoIP | Unduh ulang mmdb (GeoLite2 diperbarui setiap minggu; tanpa pembaruan, lokasi kota akan melenceng) |
| Pertumbuhan log aktivitas | `SELECT COUNT(*) FROM activity_logs;` — jika terlalu besar, arsipkan menurut waktu |
| Keamanan dependensi | `composer audit` (jika ada composer) |
| Kueri lambat | Periksa apakah ada yang baru muncul di `slow_query_log` |

## Triwulanan

- **Latihan pemulihan**: Pulihkan sekali dari cadangan di lingkungan uji; dianggap berhasil hanya jika bisa masuk.
- **Peninjauan izin**: `SELECT id, unid, username, role FROM users WHERE role='admin';` Cabut yang perlu dicabut.
- **Pembersihan token**: `oauth_access_tokens` / `oauth_refresh_tokens` yang kedaluwarsa dapat dihapus.
- **Pembaruan plugin**: Gunakan `php bin/nomen plugins list` untuk melihat apakah ada yang dilewati karena persyaratan versi.

## Rotasi log

Tanpa rotasi, log pada akhirnya akan memenuhi disk.

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

Baik log kesalahan PHP-FPM maupun log nginx harus tercakup. **Setelah mengubah, lakukan dry run dengan `logrotate -d`** untuk memastikan file cocok.

## Yang perlu dipantau

| Metrik | Normal | Ambang alarm |
| --- | --- | --- |
| Kode status HTTP | 2xx/3xx | 5xx muncul berturut-turut |
| Waktu respons | \< 500ms | \> 2s selama 1 menit |
| Tekanan memori `full avg300` | \< 5 | \> 10 |
| Tekanan IO `full avg300` | \< 10 | \> 20 |
| Penggunaan disk | \< 80% | \> 90% |
| Jumlah koneksi basis data | Stabil | Mendekati batas |

Untuk probe eksternal, disarankan menargetkan alamat **yang benar-benar me-render PHP** (misalnya `/special/version`), karena lebih mencerminkan keadaan nyata daripada halaman depan statis.

## Memperbarui program

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

Untuk prosedur lengkap dan pengecualian, lihat [Instalasi / Peningkatan](../install.nomen) dan [Kompatibilitas dan peningkatan](../internals/compatibility.nomen).

## Hal musiman

- Periksa kapasitas sebelum tahun ajaran / sebuah acara; jangan menambah di hari acara itu sendiri.
- Catat tanggal kedaluwarsa domain dan sertifikat di kalender.
- Sebelum menyerahkan operasi (termasuk kepada ingatan Anda sendiri tiga bulan kemudian), tuliskan «mesin mana, direktori mana, cadangan di mana».
