<h1>Keserasian dan Naik Taraf</h1>

## Di mana nombor versi berada

Hanya ada satu tempat: kunci `version` dalam `config/app.php`. `build-dist.php` mengambil nama pakej daripadanya, `/special/version` memaparkannya, `/api/version` melaporkannya.

`/api/version` **hanya melaporkan versi yang sebenarnya berjalan di tapak ini** (akhiran `+qb` bagi quickbuild juga dikembalikan seadanya), dan tidak lagi membezakan "versi rasmi terkini / versi tapak ini" kepada dua peringkat.

Untuk mengetahui sama ada ada versi baharu, lihat suapan keluaran: tapak rasmi menyediakan `/official-api/releases/latest` melalui plugin `official` (yang membaca `data/releases.json`); tapak biasa tiada titik akhir ini secara lalai — hanya menunjuk `feed` ke alamat rasmi dalam `config/autoupdate.php`. Suapan keluaran membawa alamat muat turun, SHA-256, keutamaan, dan versi sokongan minimum.

## Proses naik taraf

Cara paling stabil ialah membiarkan program memasang sendiri — ia mengenali fail peribadi tapak, membuat sandaran sendiri, dan menjalankan migrasi sendiri:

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

`deploy` dan kemas kini automatik menggunakan `UpdatePackage` yang sama: peraturan yang sama, dry-run yang sama, sandaran fail yang sama. Senarai "langkau" yang dicetak oleh `--dry-run` ialah tepat barang peribadi tapak itu — satu bait pun tidak disentuh.

`upgrade` melakukan empat perkara: menjalankan migrasi teras, melengkapkan UNID (dalam kelompok 500 baris), mengemas kini rekod versi, dan membersihkan cache sementara. Ia **tidak akan** mengubah apa-apa dalam `config/`, dan tidak akan menyentuh plugin.

Plugin dijalankan secara berasingan:

```bash
php bin/nomen plugins migrate
```

### Apabila menggantikan fail secara manual

Jangan salin senarai pengecualian dengan tangan — jana dengan arahan:

```bash
php bin/nomen deploy:exclude
```

Ia mengeluarkan satu baris argumen rsync yang sedia digunakan; peraturan berkongsi sumber yang sama dengan logik pemasangan pakej.

## Fail terbahagi kepada tiga kategori

Apabila memasang pakej, setiap fail dikendalikan mengikut tiga kategori; peraturan ditulis hanya sekali, dalam `src/PackageRules.php`:

| Kategori | Contoh | Semasa pemasangan pakej |
| --- | --- | --- |
| Peribadi tapak | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, direktori muat naik, `public/.user.ini` | Tidak ditimpa, tidak dipadam |
| Kekalkan jika sudah wujud | `vendor/`, `composer.json`, `composer.lock`, fail lain di bawah `config/` selain `app.php`, `public/assets/brand/` | Yang tiada ditambah, yang ada dibiarkan |
| Fail program | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`... | Ditimpa; fail yang tidak diperlukan lagi oleh versi baharu dipadam mengikut senarai |

`config/app.php` ialah satu-satunya pengecualian: ia mengikuti versi baharu — nombor versi dan kunci konfigurasi baharu dihantar melaluinya.

Jika tapak ada fail yang tidak diketahui program (templat laman utama tersuai, kebergantungan yang dipasang manual), tuliskannya ke dalam `protect` dalam `config/autoupdate.php`, dan pemasangan pakej tidak akan menyentuhnya juga.

**Mengapa ini ditulis ke dalam kod dan bukan ke dalam dokumentasi**: dahulu skrip pembungkusan, arahan deploy, dan dokumentasi operasi masing-masing ada senarai pengecualian sendiri, dan menambah fail peribadi tapak bermakna mengubah tiga tempat. Terlepas satu tempat bermakna fail itu akan dipadam pada deploy berikutnya — bukan kerana tidak direkod; ia direkod di tiga tempat, lalu salinannya menyimpang antara satu sama lain.

## Apa yang dikira perubahan memecahkan (breaking)

| Perubahan | Memecahkan? | Mengapa |
| --- | --- | --- |
| Tambah jadual / tambah lajur (boleh nul) | Tidak | Data lama tidak perlu diubah |
| Tambah hook / tambah parameter (ditambah di hujung) | Tidak | Callback lama mengabaikan parameter tambahan |
| Ubah susunan parameter hook / padam hook | Ya | Callback plugin akan menerima data yang tidak sejajar |
| Ubah struktur jadual teras (buang lajur, ubah jenis) | Ya | Plugin mungkin membaca lajur itu |
| Ubah medan wajib dalam `plugin.json` | Ya | Plugin lama tidak boleh dimuatkan |
| Ubah nama pemboleh ubah templat | Ya | Templat yang ditimpa kulit akan menerima undefined |
| Tambah pemboleh ubah templat | Tidak (tetapi kulit tidak akan menggunakannya) | Templat lama mengabaikan pemboleh ubah baharu |
| Ubah nama kunci dalam `config/` | Ya | Konfigurasi tapak lama menjadi tidak sah dan senyap jatuh ke nilai lalai |

Perubahan yang memecahkan mesti jatuh pada kedudukan `major`, dan dokumentasi naik taraf mesti menulis dengan jelas cara bermigrasi.

## Perbezaan senyap semasa menaik taraf tapak lama

Lebih menyusahkan daripada ranap ialah "tiada ralat, tetapi tingkah laku berubah":

- Kunci baharu yang tiada dalam `config/installed.php` akan menggunakan nilai lalainya. Kebanyakan kes tiada masalah, tetapi berhati-hati dengan kunci seperti `pretty_urls`, yang mana **tidak menulisnya bermaksud true**.
- Apabila `requires.Nomen` plugin tidak dipenuhi, plugin itu **dilangkau secara senyap**, hanya satu baris direkod dalam `error_log`. Selepas naik taraf, pastikan menjalankan `php bin/nomen plugins list` dan periksa sama ada ada yang berstatus `未启用`.
- Apabila kulit tiada layout, ia jatuh balik ke kulit lalai — kelihatan "gaya pelik" dan bukannya ralat.
- `data/build.json` ialah penanda quickbuild; pakej rasmi tidak membawanya. Apabila bertukar dari quickbuild ke pakej rasmi, padamkannya, jika tidak halaman versi akan terus memaparkan maklumat binaan.

## Mod tanpa pretty URL

`app.pretty_urls` dalam `config/installed.php`:

| Nilai | Tingkah laku |
| --- | --- |
| `true` / tidak ditulis | Laluan biasa (`/login`) |
| `false` | Mod rentetan pertanyaan (`index.php?page=login`) |

Pada tapak tanpa pretty URL, `Router` mengambil laluan daripada `$_GET['page']`, dan `Response::redirect()` serta pautan dalam tapak dalam templat ditulis semula oleh `Url::filterHtml()`. **Plugin dan kulit tidak perlu mengubah kod untuk ini**, tetapi alamat mutlak yang ditulis tangan mesti melalui `Url::to()`:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

`<a href="/example">` yang ditulis tangan akan diubah oleh `filterHtml()` dalam mod rentetan pertanyaan (hanya alamat yang tiada fail sebenar di bawah `public/` diubah), jadi biasanya tidak perlu diuruskan; tetapi alamat yang disusun dengan JS tidak boleh diubah, jadi anda perlu memanggil `window.Nomen.url()` sendiri.

## Persekitaran runtime

| Perkara | Keperluan |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3 (CI menjalankan ketiga-tiganya) |
| Sambungan | `openssl`, `pdo_mysql` atau `pdo_sqlite`; pilihan `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

Tanpa `openssl`, OIDC hanya mengeluarkan OAuth biasa (tanpa id\_token); tanpa `gd`, muat naik avatar merosot kepada mengisi pautan; tanpa `fileinfo`, muat naik menggunakan pengesanan berdasarkan sambungan fail; tanpa `redis`, sesi dan cache jatuh balik ke fail / pangkalan data.

**Semua kemerosotan ini adalah senyap**; `php bin/nomen doctor` akan menyenaraikan keupayaan persekitaran semasa.

## Cara penulisan migrasi yang serasi

Apabila menulis migrasi, anggapkan "versi tapak ini mungkin sangat lama":

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Perubahan yang tidak boleh diterbalikkan (buang lajur, ubah jenis) memerlukan versi berasingan, dan mula-mula buat semua kod yang membaca perkara itu berhenti membacanya, kemudian padam.

## Senarai semak

- [ ] Sandaran pangkalan data dan fail sebelum naik taraf; sandaran tidak berada dalam web root
- [ ] Kedua-dua `upgrade` dan `plugins migrate` telah dijalankan
- [ ] Tiada plugin yang dilangkau secara senyap dalam `plugins list`
- [ ] `/api/version` mengembalikan nombor baharu
- [ ] Halaman versi tiada baki `data/build.json`
- [ ] Pautan dalam tapak pada tapak tanpa pretty URL telah diperiksa secara sampel
