<h1>Templat dan Aset</h1>

HTML pemalam hanya ada dua jalan keluar: fail PHP dalam `templates/`, atau bina rentetan terus dalam fungsi pengendali. **Jangan bina HTML yang melebihi dua puluh baris**— letakkan dalam templat, dan kulit pun boleh menimpanya.

## Templat

```
plugins/example/
├── templates/
│   ├── status.php        isi panel
│   └── list.php          halaman senarai
├── layouts/
│   └── wide.php          susun atur bawaan pemalam (pilihan)
└── assets/
    └── example.css
```

Render:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // guna susun atur lalai tapak
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // guna susun atur pemalam sendiri
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // hanya serpihan, tanpa susun atur
```

Selepas `@` ialah slug pemalam. Pemboleh ubah yang tersedia dalam templat ialah kekunci dalam tatasusunan parameter kedua (sudah melalui `extract()`), maka:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

Komen `@var` pada awal fail itu untuk manusia, bukan wajib, tetapi editor PHP menggunakannya untuk autolengkap, jadi berbaloi ditulis.

**Semua output mesti diescape.** Templat ialah PHP tulen tanpa lapisan escape automatik; `<?= $row['title'] ?>` ialah XSS.

### Kulit boleh menimpa

Urutan carian (`Skins::template()`):

1. Kulit semasa `skins/<skin>/templates/@example/list.php`
1. Kulit lalai `skins/<skin>/templates/@example/list.php`
1. Pemalam itu sendiri `plugins/example/templates/list.php`

Susun atur bawaan pemalam sama sahaja; kulit meletakkannya dalam `skins/<skin>/layouts/@example/wide.php`. Jadi pemalam mengurus kandungan, kulit mengurus rupa; apabila pentadbir menukar kulit, halaman pemalam turut berubah.

### Jangan salin serpihan kongsi sendiri

Untuk serpihan yang sedia ada di tapak, guna yang disediakan oleh teras, jangan salin satu salinan ke dalam pemalam:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // pemilih bahasa
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // laci mudah alih
```

`Skins::template()` memulangkan laluan; buat `require`, dan pemboleh ubah diambil daripada skop semasa. Kulit juga boleh menimpa serpihan ini.

## Aset statik

Letakkan dalam `plugins/example/assets/`, disajikan melalui `/plugin-assets/<slug>/<laluan>` yang telah didaftarkan oleh teras.

Utamakan pengisytiharan dalam manifes; susun atur akan mengeluarkannya secara automatik, dan anda boleh menyatakan kebergantungan serta halaman mana sahaja yang memuatkannya:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` ialah kad bebas laluan; jika kosong, terpakai untuk seluruh tapak. Butiran medan lihat [medan manifes](manifest.md#assets).

Jika perlu menentukan apa yang dimuat berdasarkan nilai masa jalan, daftarkan dalam `boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

Kedua-dua cara digabung dan dinyahduplikasi; yang diisytiharkan dalam manifes didahulukan.

Mendapatkan alamat sesebuah aset (dipakai apabila menulis `<img>` sendiri dalam templat):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` menjana `/plugin-assets/example/icon.svg?v=<8 aksara pertama hash kandungan>`—tukar fail, alamat pun berubah, tidak perlu ubah `?v=` secara manual.

### Apa yang boleh disajikan

| Jenis | Sambungan |
| --- | --- |
| Gaya | css |
| Skrip | js |
| Imej | svg png jpg jpeg gif webp ico |
| Fon | woff woff2 ttf |
| Data | json |

Jenis lain sentiasa 404. `.php`, `.sql`, `.env` dan seumpamanya tidak akan pernah disajikan, dan laluan tidak boleh keluar daripada `assets/`.

Respons aset membawa `Cache-Control: public, max-age=604800` (7 hari). **Apabila fail diubah tetapi nombor versi tidak berubah**, CDN dan pelayar mungkin masih mengambil yang lama; nombor versi mtime daripada `assetUrl()` dapat menyelesaikannya—jika menulis alamat sendiri, tambah `?v=<8 aksara rawak>`.

### CSS guna pemboleh ubah tapak

Gaya pemalam mesti mengikut warna terang/gelap tapak, jangan tulis warna tetap:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

Parameter kedua `var()` ialah nilai sandaran, digunakan apabila kulit tidak mentakrifkan pemboleh ubah itu. Jadual pemboleh ubah lengkap lihat [aset statik kulit](../skin-dev/assets.nomen). Warna jenama hanya sebagai aksen, jangan tutup seluruh blok.

## Menambah keupayaan kepada komponen lain

Ada satu keadaan pemalam tidak mengeluarkan halaman, tetapi menambah keupayaan kepada sesetengah komponen teras. Konvensinya ialah **objek global + pengesanan keupayaan**; jika teras tidak memperolehnya, ia turun taraf:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // teras guna dua medan ini untuk melukis <svg>
    }
};
```

Sisi teras:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // guna keupayaan yang diberikan pemalam
} else {
    // turun taraf: papar teks supaya pengguna memasukkan secara manual
}
```

Contoh sedia ada ialah pemalam `totp-qr`: ia melukis kod QR pengesahan dua langkah dalam pelayar, rahsia tidak keluar daripada tapak; tanpa pemalam ini, halaman tetapan hanya memaparkan teks rahsia. Menulis pemalam sebegini, ingat **teras mesti berjalan walaupun tidak mengetahui kewujudan anda**; jangan biarkan skrin putih hanya kerana pemalam tiada.

## Senarai semak

- [ ] Setiap `<?=` dalam templat ada `htmlspecialchars()`
- [ ] `@<slug>` sepadan dengan nama direktori
- [ ] Semua aset didaftarkan melalui `Plugins::style()` / `script()`, tiada `<link>` ditulis sendiri dalam templat
- [ ] Warna guna pemboleh ubah CSS; terang dan gelap kedua-duanya dicuba
- [ ] Dibuka pada telefon (halaman senarai pemalam paling mudah melimpah melintang)
