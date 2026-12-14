<h1>Kompatibilitas dan Peningkatan</h1>

## Di mana nomor versi berada

Hanya ada satu tempat: kunci `version` di `config/app.php`. `build-dist.php` mengambil nama paket darinya, `/special/version` menampilkannya, `/api/version` melaporkannya.

`/api/version` **hanya melaporkan versi yang benar-benar berjalan di situs ini** (akhiran `+qb` dari quickbuild juga dikembalikan apa adanya), dan tidak lagi memisahkan "versi stabil terbaru / versi situs ini" menjadi dua tingkat.

Untuk mengetahui apakah ada versi baru, lihat feed rilis: situs resmi menyediakan `/official-api/releases/latest` melalui plugin `official` (yang membaca `data/releases.json`); situs biasa tidak memiliki endpoint ini secara bawaan — hanya menunjuk `feed` ke alamat resmi di `config/autoupdate.php`. Feed rilis berisi alamat unduhan, SHA-256, prioritas, dan versi minimum yang didukung.

## Proses peningkatan

Cara paling andal adalah membiarkan program memasang sendiri — ia mengenali file privat situs, mencadangkannya sendiri, dan menjalankan migrasi sendiri:

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy` dan pembaruan otomatis memakai `UpdatePackage` yang sama: aturan yang sama, dry-run yang sama, cadangan file yang sama. Daftar "lewati" yang dicetak `--dry-run` persis barang milik situs itu sendiri — satu byte pun tidak disentuh.

`upgrade` melakukan empat hal: menjalankan migrasi inti, melengkapi UNID (dalam batch 500 baris), memperbarui catatan versi, dan membersihkan cache sementara. Ia **tidak akan** mengubah apa pun di `config/`, dan tidak akan menyentuh plugin.

Plugin dijalankan terpisah:

```bash
php bin/nomen plugins migrate
```

### Saat mengganti file secara manual

Jangan salin daftar pengecualian dengan tangan — buat dengan perintah:

```bash
php bin/nomen deploy:exclude
```

Ia mengeluarkan satu baris argumen rsync yang siap pakai; aturannya berbagi sumber yang sama dengan logika pemasangan paket.

## File terbagi dalam tiga kategori

Saat memasang paket, setiap file ditangani menurut tiga kategori; aturannya hanya ditulis satu kali, di `src/PackageRules.php`:

| Kategori | Contoh | Saat pemasangan paket |
| --- | --- | --- |
| Privat situs | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, direktori unggahan, `public/.user.ini` | Tidak ditimpa, tidak dihapus |
| Pertahankan jika sudah ada | `vendor/`, `composer.json`, `composer.lock`, file lain di bawah `config/` selain `app.php`, `public/assets/brand/` | Yang hilang ditambahkan, yang ada dibiarkan |
| File program | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`... | Ditimpa; file yang tidak dibutuhkan lagi oleh versi baru dihapus sesuai daftar |

`config/app.php` adalah satu-satunya pengecualian: ia mengikuti versi baru — nomor versi dan kunci konfigurasi baru dikirim melaluinya.

Jika situs memiliki file yang tidak dikenal program (template beranda kustom, dependensi yang dipasang manual), tulis ke `protect` di `config/autoupdate.php`, dan pemasangan paket tidak akan menyentuhnya juga.

**Mengapa ini ditulis ke dalam kode, bukan ke dalam dokumentasi**: dulu skrip pengemasan, perintah deploy, dan dokumentasi operasional masing-masing punya daftar pengecualian sendiri, dan menambah file privat situs berarti mengubah tiga tempat. Satu tempat terlewat berarti file akan terhapus pada deploy berikutnya — bukan karena tidak tercatat; tercatat di tiga tempat, lalu salinannya melenceng satu sama lain.

## Apa yang termasuk perubahan yang memutuskan (breaking)

| Perubahan | Memutuskan? | Mengapa |
| --- | --- | --- |
| Tambah tabel / tambah kolom (nullable) | Tidak | Data lama tidak perlu diubah |
| Tambah hook / tambah parameter (ditambahkan di akhir) | Tidak | Callback lama mengabaikan parameter tambahan |
| Mengubah urutan parameter hook / menghapus hook | Ya | Callback plugin akan menerima data yang tidak sejajar |
| Mengubah struktur tabel inti (hapus kolom, ubah tipe) | Ya | Plugin mungkin membaca kolom itu |
| Mengubah field wajib di `plugin.json` | Ya | Plugin lama tidak bisa dimuat |
| Mengubah nama variabel template | Ya | Template yang ditimpa skin akan mendapat undefined |
| Menambah variabel template | Tidak (tapi skin tidak akan memakainya) | Template lama mengabaikan variabel baru |
| Mengubah nama kunci di `config/` | Ya | Konfigurasi situs lama menjadi tidak berlaku dan senyap jatuh ke nilai bawaan |

Perubahan yang memutuskan harus jatuh di posisi `major`, dan dokumentasi peningkatan harus menjelaskan dengan jelas cara bermigrasi.

## Perbedaan senyap saat meningkatkan situs lama

Yang lebih merepotkan daripada crash adalah "tidak ada error, tetapi perilaku berubah":

- Kunci baru yang hilang di `config/installed.php` akan memakai nilai bawaannya. Biasanya tidak masalah, tetapi perhatikan kunci seperti `pretty_urls`, yang mana **tidak menulisnya sama dengan true**.
- Ketika `requires.Nomen` plugin tidak terpenuhi, plugin itu **dilewati secara senyap**, hanya satu baris yang dicatat di `error_log`. Setelah peningkatan, pastikan menjalankan `php bin/nomen plugins list` dan periksa apakah ada yang berstatus `未启用`.
- Ketika skin tidak punya layout, ia kembali ke skin bawaan — tampak "gayanya aneh" alih-alih error.
- `data/build.json` adalah penanda quickbuild; paket resmi tidak membawanya. Saat beralih dari quickbuild ke paket resmi, hapus file itu, jika tidak halaman versi akan terus menampilkan info build.

## Mode tanpa pretty URL

`app.pretty_urls` di `config/installed.php`:

| Nilai | Perilaku |
| --- | --- |
| `true` / tidak ditulis | Path normal (`/login`) |
| `false` | Mode query string (`index.php?page=login`) |

Di situs tanpa pretty URL, `Router` mengambil path dari `$_GET['page']`, dan `Response::redirect()` serta tautan internal di template ditulis ulang oleh `Url::filterHtml()`. **Plugin dan skin tidak perlu mengubah kode untuk ini**, tetapi alamat absolut yang ditulis tangan harus melewati `Url::to()`:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

`<a href="/example">` yang ditulis tangan akan diubah oleh `filterHtml()` dalam mode query string (hanya alamat yang tidak memiliki file nyata di bawah `public/` yang diubah), jadi biasanya tidak perlu diurus; tetapi alamat yang dirangkai dengan JS tidak bisa diubah, jadi harus memanggil `window.Nomen.url()` sendiri.

## Lingkungan runtime

| Item | Syarat |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3 (CI menjalankan ketiganya) |
| Ekstensi | `openssl`, `pdo_mysql` atau `pdo_sqlite`; opsional `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

Tanpa `openssl`, OIDC hanya menerbitkan OAuth biasa (tanpa id\_token); tanpa `gd`, unggah avatar turun menjadi mengisi tautan; tanpa `fileinfo`, unggahan memakai deteksi berdasarkan ekstensi; tanpa `redis`, sesi dan cache jatuh ke file / database.

**Semua penurunan ini bersifat senyap**; `php bin/nomen doctor` akan mendaftar kemampuan lingkungan saat ini.

## Cara penulisan migrasi yang kompatibel

Saat menulis migrasi, asumsikan "versi situs ini mungkin sangat tua":

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Perubahan yang tidak dapat dibalik (hapus kolom, ubah tipe) memerlukan versi tersendiri, dan pertama-tama buat semua kode yang membaca hal itu berhenti membacanya, baru hapus.

## Daftar periksa

- [ ] Mencadangkan database dan file sebelum peningkatan; cadangan tidak berada di web root
- [ ] `upgrade` dan `plugins migrate` sudah dijalankan
- [ ] Tidak ada plugin yang dilewati secara senyap di `plugins list`
- [ ] `/api/version` mengembalikan versi baru
- [ ] Halaman versi tidak menyisakan `data/build.json`
- [ ] Tautan internal pada situs tanpa pretty URL sudah dicek acak
