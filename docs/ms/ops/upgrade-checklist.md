<h1>Senarai semak naik taraf dan keluaran</h1>

Kod selesai, pakej dibina — langkah yang benar-benar mudah jadi masalah ialah 'penggunaan' (deployment). Ikuti senarai semak ini mengikut urutan dan ia akan menghalang kebanyakan insiden.

## 1. Sebelum keluaran

- [ ] `git status` bersih, tiada fail sementara yang tidak dikenali (`.tmp_*`, skrip debug)
- [ ] Nombor versi hanya diubah di satu tempat: `version` dalam `config/app.php`
- [ ] `php code-scripts/docgen.php --check` lulus
- [ ] `php docs-internal/i18n/extract.php --check` lulus
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` tiada ralat sintaks
- [ ] Jika frontend diubah, ia telah dibina (`npm run build`) dan hasilnya berada dalam `public/assets/dist/`
- [ ] Pembungkusan: `php code-scripts/build-dist.php --priority=normal --min-supported=<versi minimum yang disokong>` (tambah `--skip-frontend` jika frontend tidak diubah)
- [ ] `dist/release.json` telah diletakkan pada `data/releases.json` di laman rasmi (suapan kemas kini automatik membacanya)
- [ ] Pakej mengandungi `vendor/` dan `public/assets/dist/` (jika tiada, pakej jauh lebih kecil, jelas kelihatan)
- [ ] Pakej mengandungi `.nomen-package.json` (kemas kini automatik menggunakannya untuk menyemak manifes fail)
- [ ] Saiz pakej hampir sama dengan versi sebelumnya (beza terlalu besar bermakna ada yang tertinggal)

## 2. Memuat naik

### Pilihan utama: biar program memasangnya sendiri (disyorkan)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

Ia melalui `UpdatePackage` yang sama seperti kemas kini automatik: peraturan 'fail mana yang tidak boleh disentuh' yang sama, dry run yang sama, sandaran dan rollback yang sama. Senarai 'dilangkau' yang dicetak oleh `--dry-run` ialah barang milik laman itu sendiri (`config/`, `vendor/`, direktori muat naik…), satu bait pun tidak disentuh. Laluan ini **tidak memerlukan anda mengingati senarai pengecualian**.

Tambahkan `--sha256=<nilai>` untuk turut mengesahkan asal usul pakej; jika tidak diberikan, nilai yang dikira setempat digunakan dan hanya keutuhan pakej yang dijamin.

### Alternatif: rsync (hanya apabila kawalan halus diperlukan)

Satu-satunya perangkap rsync manual ialah `--delete` mengendalikan 'ada dalam pakej dan di laman tetapi versi berbeza' serta 'ada di laman tetapi tiada dalam pakej' sekaligus. **Jangan salin senarai pengecualian dengan tangan** — janakan dengan arahan:

```bash
php bin/nomen deploy:exclude
```

Outputnya mengandungi satu baris argumen rsync yang sedia digunakan. Peraturan datang daripada `src/PackageRules.php`, dikongsi dengan kemas kini automatik, jadi ia tidak akan terpesong. Terasnya satu sahaja: `config/` dikecualikan sepenuhnya, hanya `config/app.php` yang dibenarkan lalu (di situlah nombor versi dan kunci konfigurasi baharu dihantar).

Mana-mana laluan yang dipilih, sebelum memuat naik:

- [ ] Sandarkan laman langsung: pangkalan data + fail, **sandaran dalam `/tmp`, bukan dalam web root**
- [ ] Jika laman menghidupkan kemas kini automatik, sahkan dahulu `data/updates/` tiada kemas kini yang sedang berjalan (`update.lock` / `maintenance.json`), atau matikan buat sementara suis utama, supaya penggunaan manual dan kemas kini automatik tidak bertembung
- [ ] Bandingkan md5 fail langsung untuk mengesahkan tiada orang lain sedang mengubah (perubahan selari adalah biasa)

## 3. Urutan muat naik

1. **Aset dahulu, kemudian templat**. Muat naik semua CSS/JS, dan pada akhirnya sahaja muat naik templat yang merujuk `?v=` baharu. Sebaliknya akan berlaku 'templat merujuk versi baharu, aset masih lama', dan pelawat mendapat bait lama.
1. Fail yang dikeluarkan daripada pakej ialah 666; selepas muat naik, samakan semuanya:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. Selepas muat naik, sahkan md5 fail demi fail — jangan hanya percayakan kod keluar rsync.

## 4. Selepas penggunaan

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

- [ ] `/api/version` menunjukkan nombor versi baharu
- [ ] Laman utama / log masuk / dokumen / halaman versi semuanya 200
- [ ] Aset pemalam 200 (`/plugin-assets/<slug>/...`)
- [ ] Tiada `[nomen]` / `[Plugins]` baharu dalam log ralat
- [ ] Log masuk sekali (benar-benar masuk), bukan sekadar melihat halaman terbuka
- [ ] Kawasan admin boleh dibuka dan data papan pemuka kelihatan betul

## 5. CDN

- [ ] `?v=` aset statik berubah dan `cf-cache-status` bukan `HIT` lama
- [ ] Halaman HTML ialah `DYNAMIC` (tidak dicache)
- [ ] Selepas menimpa fail bernama sama (cth. `nomen-x.y.z.zip`), sha256 awam sepadan dengan asal; jika tidak, minta pengguna membersihkan URL itu dalam panel CF

## 6. Rollback

Fikirkan dahulu sebelum menyentuh apa-apa:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **Migrasi mungkin tidak boleh di-rollback** (menambah lajur boleh diterima, memadam lajur tidak). Jadi migrasi yang merosakkan dibuat versi berasingan — hantar dahulu pusingan 'hanya tambah, tiada padam'.
- Selepas rollback, jalankan `php bin/nomen upgrade` untuk menyelaraskan rekod versi, jika tidak `/api/version` akan melaporkan nombor yang salah.

## 7. Nota keluaran

Log perubahan untuk pengguna dikumpulkan mengikut 'Ditambah / Diperbaiki / Dibetulkan', setiap item satu ayat mudah yang menerangkan **perubahan yang boleh dirasai pengguna** — tiada tajuk commit, tiada nama modul dalaman.

Tamat dengan fakta artefak: nama fail, saiz, SHA-256, alamat muat turun.

## Insiden biasa dan pencegahannya

| Insiden | Pencegahan |
| --- | --- |
| Fail peribadi laman dipadam (`config/home-*.php`, kebergantungan yang dipasang manual dalam `vendor/`) | Lihat dahulu dengan `php bin/nomen deploy --dry-run`; jangan gabungkan `rsync --delete` dengan senarai salinan tangan |
| Direktori muat naik dipadam oleh `--delete` | Jika terpaksa guna rsync: janakan argumen dengan `php bin/nomen deploy:exclude` dan semak 'would delete' dahulu dalam `--dry-run` |
| `config/installed.php` / `config/plugins.php` ditimpa | Kedua-duanya dalam `PackageRules::PROTECTED_FILES`; pemasangan pakej tidak akan pernah menyentuhnya |
| Semua gaya hilang selepas penggunaan | Aset dahulu, templat kemudian; pastikan `/plugin-assets/` dibenarkan lalu |
| Migrasi gagal separuh jalan | Sandarkan dahulu; tulis migrasi yang boleh masuk semula (re-entrant) |
| Hanya kelihatan baharu dalam pelayar sendiri | Semak CDN dan `?v=` |
| Lupa menjalankan migrasi | `bin/nomen deploy` menjalankannya secara automatik; untuk muat naik manual, sentiasa tambahkan, kemudian curl nombor versi |
