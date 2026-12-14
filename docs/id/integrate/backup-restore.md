<h1>Cadangkan dan Pulihkan</h1>

Cadangan terbagi dua: **database** dan **berkas**. Jika salah satunya hilang, pemulihan tetap bisa dilakukan, tetapi ada yang hilang — tanpa database semua akun hilang; tanpa berkas, avatar, berkas bukti, dan konfigurasi situs semuanya hilang.

## Isi database

Tabel yang wajib dicadangkan: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Bisa dibangun ulang: `cache_items` (cache), `plugin_migrations` (catatan migrasi; jika hilang, migrasi akan dijalankan ulang).

## Isi berkas

| Jalur | Apa jadinya jika hilang |
| --- | --- |
| `config/installed.php` | Informasi instalasi, kredensial DB, dan pepper semuanya hilang, situs langsung tidak dapat dipakai |
| `.env` | Override lingkungan hilang, kembali ke nilai bawaan (mungkin tampak seperti "konfigurasi di-reset") |
| `data/` | Kunci privat OIDC, cadangan, berkas cache; **kehilangan kunci privat OIDC berarti ganti kunci**, semua id\_token yang sudah diterbitkan tidak akan lolos verifikasi |
| `public/assets/avatars/` | Avatar pengguna |
| `public/assets/recovery/` | Berkas bukti tiket pemulihan |
| `public/assets/develops/` | Ikon situs dan ikon penyedia |
| `config/plugins/*.json` | Konfigurasi plugin (jalur titik mount, dll.) |
| `config/skins.php` | Pemilihan skin |

`vendor/` dan `public/assets/dist/` tidak perlu dicadangkan — sudah ada di paket rilis.

## Menggunakan CLI

```bash
php bin/nomen backup                  # 默认写到 data/backups/
php bin/nomen backup /tmp/nomen-bak    # 指定目录
```

Hanya database yang diekspor; dengan MySQL hasilnya berkas `.sql`, dengan SQLite berkas `.sqlite`. Berkasnya akan mengingatkan bahwa "di dalamnya ada semua akun situs dan hash kata sandi, jangan taruh di direktori web".

Pemulihan:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <文件> --yes      # 不再问确认
```

Pemulihan **akan menimpa data yang ada**, jadi hentikan dulu situsnya atau setidaknya hentikan penulisan.

## Cadangan manual (lebih aman)

CLI hanya menangani database; di host, yang lebih umum dipakai adalah rangkaian ini:

```bash
# 1. 库
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<用户> -p<pw> <库名> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. 文件（排除不用备的）
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` membuat InnoDB mengekspor snapshot yang konsisten tanpa mengunci tabel, **jangan dihapus**.
- Berkas cadangan **jangan pernah diletakkan di web root**; berkas `.sql` bisa diunduh langsung.
- Begitu selesai mengekspor, langsung lihat ukurannya: berkas `.sql` berukuran beberapa KB praktis kosong (kredensial salah, nama database salah).

## Situs SQLite

`database/nomen.sqlite` adalah **satu berkas tunggal**; tinggal menyalinnya, tetapi pastikan tidak ada penulisan:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

Gunakan `.backup` alih-alih `cp` — menyalin database yang sedang ditulis dengan `cp` bisa menghasilkan hasil yang tidak konsisten.

## Simulasi pemulihan

Cadangan tanpa simulasi pemulihan sama dengan tidak punya cadangan. **Setiap kuartal, jalankan sekali di lingkungan pengujian**:

1. Buat database kosong baru dan impor berkas `.sql`.
1. Arahkan bagian `db` di `config/installed.php` ke database itu (atau salin seluruh situs).
1. Buka halaman depan dan pastikan bisa terbuka.
1. Login sekali dengan akun yang dikenal — **langkah ini mengungkap apakah pepper cocok**. Jika pepper tidak benar, semua verifikasi kata sandi gagal.
1. Buka `/special/version` dan lihat apakah nomor versi cocok dengan hari cadangan.

Langkah 4 yang paling sering dilewatkan: database dicadangkan tetapi berkas tidak, atau pepper di `installed.php` tidak sama dengan yang dipakai untuk hash kata sandi di database, situs bisa dibuka tetapi tidak ada yang bisa login.

## Urutan pemulihan

```
1. 停站点（或维护模式）
2. 恢复文件（先不动 config/installed.php，除非它也是从备份里恢复）
3. 恢复数据库
4. 清缓存（data/cache/ 或后台清）
5. php bin/nomen upgrade        # 备份可能比代码旧，跑一遍迁移
6. 起站点，验首页 / 登录 / 版本页
```

Langkah 5 tidak boleh dilewatkan: cadangan dari minggu lalu, kode dari hari ini, bisa saja ada migrasi baru di antaranya. `upgrade` akan melengkapinya.

## Salinan di luar situs dan retensi

- Simpan minimal tiga salinan: lokal, di mesin lain, dan di object storage.
- Kebijakan retensi ditentukan dari "berapa lama sampai kasus terburuk diketahui"; yang umum adalah 7 hari cadangan harian + 4 minggu cadangan mingguan + 12 bulan cadangan bulanan.
- **Cadangan harus dienkripsi**. Isinya semua akun situs dan hash kata sandi; hash memang hash, tetapi jika bocor bersama pepper itu bencana.
- Nama berkas cadangan memuat tanggal, jangan menimpa berkas yang sama.

## Daftar periksa

- [ ] Database dan berkas sudah dicadangkan
- [ ] `config/installed.php` dan `.env` ada di dalam cadangan
- [ ] `data/` (termasuk kunci privat OIDC) ada di dalam cadangan
- [ ] Direktori unggahan ada di dalam cadangan
- [ ] Cadangan tidak di web root
- [ ] Simulasi pemulihan sudah dilakukan, bisa login
- [ ] Ada salinan cadangan di luar situs
