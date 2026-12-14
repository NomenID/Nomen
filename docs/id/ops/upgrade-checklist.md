<h1>Daftar periksa peningkatan dan rilis</h1>

Kode selesai, paket sudah dibuat — langkah yang paling sering menimbulkan masalah adalah 'penerapan' (deployment). Ikuti daftar periksa ini secara berurutan dan sebagian besar insiden bisa dicegah.

## 1. Sebelum rilis

- [ ] `git status` bersih, tidak ada file sementara yang asing (`.tmp_*`, skrip debug)
- [ ] Nomor versi hanya diubah di satu tempat: `version` pada `config/app.php`
- [ ] `php code-scripts/docgen.php --check` lolos
- [ ] `php docs-internal/i18n/extract.php --check` lolos
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` tidak melaporkan kesalahan sintaks
- [ ] Jika frontend diubah, sudah di-build (`npm run build`) dan hasilnya ada di `public/assets/dist/`
- [ ] Pengemasan: `php code-scripts/build-dist.php --priority=normal --min-supported=<versi minimum yang didukung>` (tambahkan `--skip-frontend` jika frontend tidak diubah)
- [ ] `dist/release.json` sudah diletakkan di `data/releases.json` situs resmi (feed pembaruan otomatis membacanya)
- [ ] Paket berisi `vendor/` dan `public/assets/dist/` (jika tidak ada, paket jauh lebih kecil, terlihat jelas)
- [ ] Paket berisi `.nomen-package.json` (pembaruan otomatis menggunakannya untuk memeriksa manifes file)
- [ ] Ukuran paket hampir sama dengan versi sebelumnya (selisih besar berarti ada yang tertinggal)

## 2. Mengunggah

### Pilihan utama: biarkan program memasangnya sendiri (disarankan)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

Ini melewati `UpdatePackage` yang sama seperti pembaruan otomatis: aturan 'file mana yang tidak boleh disentuh' yang sama, dry run yang sama, cadangan dan pemulihan yang sama. `--dry-run` mencetak daftar 'dilewati' yang persis berisi barang milik situs itu sendiri (`config/`, `vendor/`, direktori unggahan…), tidak satu byte pun yang disentuh. Jalur ini **tidak mengharuskan Anda mengingat daftar pengecualian**.

Tambahkan `--sha256=<nilai>` untuk sekaligus memverifikasi asal paket; jika tidak diberikan, nilai yang dihitung lokal dipakai dan hanya keutuhan paket yang dijamin.

### Alternatif: rsync (hanya saat perlu kendali yang presisi)

Satu-satunya jebakan rsync manual adalah `--delete` memperlakukan 'ada di paket dan di situs tetapi versinya berbeda' serta 'ada di situs tetapi tidak ada di paket' sekaligus. **Jangan menyalin daftar pengecualian secara manual** — buat dengan perintah:

```bash
php bin/nomen deploy:exclude
```

Outputnya berisi satu baris argumen rsync yang siap pakai. Aturannya berasal dari `src/PackageRules.php`, dipakai bersama dengan pembaruan otomatis, jadi tidak akan melenceng. Intinya satu: `config/` dikecualikan seluruhnya, hanya `config/app.php` yang dibolehkan lewat (dari situlah nomor versi dan kunci konfigurasi baru dikirim).

Jalur mana pun yang dipilih, sebelum mengunggah:

- [ ] Cadangkan situs produksi: basis data + file, **cadangan di `/tmp`, bukan di web root**
- [ ] Jika situs mengaktifkan pembaruan otomatis, pastikan dulu `data/updates/` tidak sedang ada pembaruan yang berjalan (`update.lock` / `maintenance.json`), atau matikan sementara sakelar utama, agar penerapan manual dan pembaruan otomatis tidak bertabrakan
- [ ] Bandingkan md5 file di produksi untuk memastikan tidak ada orang lain yang sedang mengubah (perubahan paralel itu umum)

## 3. Urutan unggah

1. **Aset dulu, baru template**. Unggah semua CSS/JS, dan baru di akhir unggah template yang mereferensikan `?v=` baru. Kebalikannya akan terjadi 'template mereferensikan versi baru, aset masih lama', dan pengunjung mendapat byte lama.
1. File yang diekstrak dari paket berizin 666; setelah diunggah, samakan semuanya:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. Setelah diunggah, periksa md5 file per file — jangan hanya percaya kode keluar rsync.

## 4. Setelah penerapan

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` menampilkan nomor versi baru
- [ ] Beranda / masuk / dokumen / halaman versi semuanya 200
- [ ] Aset plugin 200 (`/plugin-assets/<slug>/...`)
- [ ] Tidak ada `[nomen]` / `[Plugins]` baru di log kesalahan
- [ ] Masuk sekali (benar-benar masuk), bukan sekadar melihat halamannya terbuka
- [ ] Area admin bisa dibuka dan data dasbor terlihat benar

## 5. CDN

- [ ] `?v=` aset statis sudah berubah dan `cf-cache-status` bukan `HIT` lama
- [ ] Halaman HTML adalah `DYNAMIC` (tidak di-cache)
- [ ] Setelah menimpa file bernama sama (misalnya `nomen-x.y.z.zip`), sha256 publik cocok dengan sumber; jika tidak cocok, minta pengguna membersihkan URL itu di panel CF

## 6. Pemulihan (rollback)

Pikirkan dulu sebelum menyentuh apa pun:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **Migrasi belum tentu bisa di-rollback** (menambah kolom masih bisa ditoleransi, menghapus kolom tidak). Jadi migrasi destruktif dibuat versi tersendiri — kirim ronde 'hanya menambah, tidak menghapus' lebih dulu.
- Setelah rollback, jalankan `php bin/nomen upgrade` agar catatan versi sejajar; jika tidak, `/api/version` akan melaporkan nomor yang salah.

## 7. Catatan rilis

Changelog untuk pengguna dikelompokkan menurut 'Ditambahkan / Disempurnakan / Diperbaiki', tiap item satu kalimat sederhana yang menjelaskan **perubahan yang bisa dirasakan pengguna** — tanpa judul commit, tanpa nama modul internal.

Akhiri dengan fakta artefak: nama file, ukuran, SHA-256, alamat unduhan.

## Insiden umum dan pencegahannya

| Insiden | Pencegahan |
| --- | --- |
| File privat situs terhapus (`config/home-*.php`, dependensi yang dipasang manual di `vendor/`) | Lihat dulu dengan `php bin/nomen deploy --dry-run`; jangan padukan `rsync --delete` dengan daftar salinan manual |
| Direktori unggahan terhapus oleh `--delete` | Jika terpaksa pakai rsync: buat argumen dengan `php bin/nomen deploy:exclude`, dan cek 'would delete' dulu di `--dry-run` |
| `config/installed.php` / `config/plugins.php` tertimpa | Keduanya ada di `PackageRules::PROTECTED_FILES`; pemasangan paket tidak akan pernah menyentuhnya |
| Semua gaya hilang setelah penerapan | Aset dulu, baru template; pastikan `/plugin-assets/` diizinkan lewat |
| Migrasi gagal di tengah jalan | Cadangkan dulu; tulis migrasi yang re-entrant |
| Hanya terlihat baru di browser sendiri | Periksa CDN dan `?v=` |
| Lupa menjalankan migrasi | `bin/nomen deploy` menjalankannya otomatis; untuk unggahan manual, selalu tambahkan, lalu curl nomor versi |
