<h1>Sandaran dan pemulihan</h1>

Sandaran terbahagi kepada dua bahagian: **pangkalan data** dan **fail**. Dengan hanya satu daripadanya pun anda boleh memulihkan, tetapi ada yang akan hilang — tanpa pangkalan data semua akaun hilang; tanpa fail, avatar, bahan bukti dan konfigurasi tapak semuanya hilang.

## Apakah yang ada dalam pangkalan data

Jadual yang mesti disandarkan: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Yang boleh dibina semula: `cache_items` (cache) dan `plugin_migrations` (rekod migrasi; jika hilang, migrasi akan dijalankan semula).

## Apakah yang ada dalam fail

| Laluan | Apakah akibatnya jika hilang |
| --- | --- |
| `config/installed.php` | Maklumat pemasangan, bukti kelayakan DB dan pepper semuanya hilang; tapak terus tidak dapat digunakan |
| `.env` | Ganti-ikut persekitaran hilang dan kembali kepada nilai lalai (mungkin kelihatan seperti "konfigurasi telah ditetapkan semula") |
| `data/` | Kunci peribadi OIDC, sandaran dan fail cache; **kehilangan kunci peribadi OIDC sama seperti menukar kunci** — semua id\_token yang telah diterbitkan gagal pengesahan |
| `public/assets/avatars/` | Avatar pengguna |
| `public/assets/recovery/` | Bahan bukti untuk tiket pemulihan |
| `public/assets/develops/` | Ikon tapak dan ikon pembekal |
| `config/plugins/*.json` | Konfigurasi plugin (laluan titik lekap, dsb.) |
| `config/skins.php` | Pemilihan kulit |

`vendor/` dan `public/assets/dist/` tidak perlu disandarkan — sudah ada dalam pakej keluaran.

## Menggunakan CLI

```bash
php bin/nomen backup                  # lalai: menulis ke data/backups/
php bin/nomen backup /tmp/nomen-bak    # tentukan direktori
```

Hanya pangkalan data yang dieksport: MySQL menghasilkan fail `.sql` dan SQLite fail `.sqlite`. Fail itu akan memberi amaran bahawa "ia mengandungi semua akaun dan cincang kata laluan tapak — jangan letak dalam direktori web".

Pemulihan:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <fail> --yes      # tidak lagi bertanya pengesahan
```

Pemulihan akan**menimpa data sedia ada**, jadi hentikan tapak dahulu — atau sekurang-kurangnya hentikan penulisan.

## Sandaran manual (lebih selamat)

CLI hanya mengendalikan pangkalan data; ini set yang lebih biasa digunakan pada hos:

```bash
# 1. pangkalan data
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<pengguna> -p<pw> <nama pangkalan data> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. fail (mengecualikan yang tidak perlu disandarkan)
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` membolehkan InnoDB mengeksport snapshot yang konsisten tanpa mengunci jadual — **jangan buangnya**.
- Fail sandaran**tidak boleh sesekali diletakkan dalam web root** — fail `.sql` boleh dimuat turun terus.
- Periksa saiz sejurus selepas mengeksport: fail `.sql` yang beberapa KB itu pada dasarnya kosong (salah bukti kelayakan atau nama pangkalan data).

## Tapak SQLite

`database/nomen.sqlite` ialah**satu fail tunggal** — salin sahaja, tetapi pastikan tiada penulisan sedang berlaku:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

Gunakan `.backup` dan bukan `cp` — menyalin pangkalan data yang sedang ditulis dengan `cp` boleh menghasilkan hasil yang tidak konsisten.

## Latihan pemulihan

Sandaran tanpa latihan sama seperti tiada sandaran. **Jalankan sekali pada persekitaran ujian setiap suku tahun**:

1. Cipta pangkalan data kosong baharu dan import fail `.sql`.
1. Halakan bahagian `db` dalam `config/installed.php` kepadanya (atau salin keseluruhan tapak).
1. Buka halaman utama dan sahkan ia boleh dibuka.
1. Log masuk sekali dengan akaun yang diketahui — **langkah ini dapat mendedahkan sama ada pepper sepadan**. Jika pepper tidak sepadan, semua kata laluan gagal pengesahan.
1. Buka `/special/version` dan semak nombor versi sepadan dengan hari sandaran.

Langkah 4 ialah yang paling kerap diabaikan: pangkalan data disandarkan tetapi fail tidak, atau pepper dalam `installed.php` bukan yang digunakan untuk cincang kata laluan dalam pangkalan data — tapak boleh dibuka tetapi tiada sesiapa dapat log masuk.

## Urutan pemulihan

```
1. Hentikan tapak (atau mod penyelenggaraan)
2. Pulihkan fail (jangan sentuh config/installed.php dahulu, kecuali ia juga dipulihkan daripada sandaran)
3. Pulihkan pangkalan data
4. Kosongkan cache (data/cache/ atau melalui bahagian pentadbiran)
5. php bin/nomen upgrade        # sandaran mungkin lebih lama daripada kod; jalankan migrasi
6. Mulakan tapak; sahkan halaman utama / log masuk / halaman versi
```

Langkah 5 tidak boleh ditinggalkan: sandaran itu dari minggu lepas, kod itu dari hari ini, dan mungkin ada migrasi baharu di antaranya. `upgrade` akan menampalnya.

## Salinan luar tapak dan pengekalan

- Simpan sekurang-kurangnya tiga salinan: setempat, mesin lain dan storan objek.
- Tetapkan polisi pengekalan mengikut "berapa lama masa yang diambil dalam kes terburuk untuk menyedarinya"; susunan biasa ialah 7 sandaran harian + 4 mingguan + 12 bulanan.
- **Sandaran mesti disulitkan**. Ia mengandungi semua akaun dan cincang kata laluan tapak; walaupun cincang kata laluan itu hanyalah cincang, jika bocor bersama pepper ia adalah bencana.
- Letakkan tarikh dalam nama fail sandaran; jangan timpa salinan yang sama.

## Senarai semak

- [ ] Pangkalan data dan fail kedua-duanya disandarkan
- [ ] `config/installed.php` dan `.env` ada dalam sandaran
- [ ] `data/` (termasuk kunci peribadi OIDC) ada dalam sandaran
- [ ] Direktori muat naik ada dalam sandaran
- [ ] Sandaran tidak berada dalam web root
- [ ] Latihan pemulihan telah dijalankan dan log masuk berfungsi
- [ ] Sandaran mempunyai salinan luar tapak
