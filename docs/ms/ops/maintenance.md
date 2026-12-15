<h1>Penyelenggaraan harian</h1>

Disenaraikan mengikut kekerapan. Setiap perkara boleh disahkan dengan satu arahan, tidak bergantung pada ingatan.

## Setiap hari (atau apabila amaran dicetuskan)

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

df -h /
```

## Mingguan

```bash
ls -lh /backup/nomen-*.sql.gz | tail -3

mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

du -sh /www/wwwlogs/
```

Kriteria penilaian sandaran ialah «boleh dipulihkan», bukan «fail wujud». Lakukan latihan sekurang-kurangnya sekali sebulan (lihat [Sandaran dan pemulihan](../integrate/backup-restore.nomen)).

## Bulanan

| Perkara | Cara menyemak |
| --- | --- |
| Tempoh sah sijil | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| Kemas kini pangkalan data GeoIP | Muat turun semula mmdb (GeoLite2 dikemas kini setiap minggu; tanpa kemas kini, lokasi bandar akan terpesong) |
| Pertumbuhan log aktiviti | `SELECT COUNT(*) FROM activity_logs;` — jika terlalu besar, arkibkan mengikut masa |
| Keselamatan kebergantungan | `composer audit` (jika ada composer) |
| Pertanyaan perlahan | Semak sama ada ada perkara baharu dalam `slow_query_log` |

## Suku tahunan

- **Latihan pemulihan**: Pulihkan sekali daripada sandaran dalam persekitaran ujian; dikira lulus hanya jika boleh log masuk.
- **Semakan kebenaran**: `SELECT id, unid, username, role FROM users WHERE role='admin';` Cabut yang perlu dicabut.
- **Pembersihan token**: `oauth_access_tokens` / `oauth_refresh_tokens` yang tamat tempoh boleh dipadam.
- **Kemas kini plugin**: Gunakan `php bin/nomen plugins list` untuk melihat sama ada ada yang dilangkau kerana keperluan versi.

## Putaran log

Tanpa putaran, log akhirnya akan memenuhi cakera.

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

Log ralat PHP-FPM dan log nginx kedua-duanya perlu diliputi. **Selepas mengubah, jalankan dry run dengan `logrotate -d`** untuk memastikan fail dipadankan.

## Apa yang perlu dipantau

| Metrik | Normal | Ambang amaran |
| --- | --- | --- |
| Kod status HTTP | 2xx/3xx | 5xx muncul berturut-turut |
| Masa tindak balas | \< 500ms | \> 2s selama 1 minit |
| Tekanan memori `full avg300` | \< 5 | \> 10 |
| Tekanan IO `full avg300` | \< 10 | \> 20 |
| Penggunaan cakera | \< 80% | \> 90% |
| Bilangan sambungan pangkalan data | Stabil | Menghampiri had |

Untuk prob luaran, disyorkan menyasarkan alamat **yang benar-benar merender PHP** (contohnya `/special/version`), kerana ia lebih mencerminkan keadaan sebenar daripada halaman utama statik.

## Mengemas kini program

```bash
git fetch && git log --oneline HEAD..origin/main
```

Untuk prosedur lengkap dan pengecualian, lihat [Pemasangan / Naik taraf](../install.nomen) dan [Keserasian dan naik taraf](../internals/compatibility.nomen).

## Perkara bermusim

- Semak kapasiti sebelum sesi persekolahan / sesuatu acara; jangan tambah pada hari acara itu sendiri.
- Catat tarikh tamat tempoh domain dan sijil dalam kalendar.
- Sebelum menyerahkan operasi (termasuk kepada ingatan anda sendiri tiga bulan kemudian), tuliskan «mesin mana, direktori mana, sandaran di mana».
