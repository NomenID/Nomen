<h1>Template dan Aset</h1>

HTML plugin hanya punya dua jalan keluar: file PHP di dalam `templates/`, atau merangkai string langsung di fungsi penanganan. **Jangan merangkai HTML lebih dari dua puluh baris**, taruh di template, skin pun bisa menimpanya.

## Template

```
plugins/example/
├── templates/
│   ├── status.php        isi panel admin
│   └── list.php          halaman daftar
├── layouts/
│   └── wide.php          layout bawaan plugin (opsional)
└── assets/
    └── example.css
```

Render:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // pakai layout default situs
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // pakai layout milik plugin
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // hanya fragmen, tanpa layout
```

Setelah `@` adalah slug plugin. Variabel yang tersedia di template adalah kunci pada array parameter kedua (sudah lewat `extract()`), jadi:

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

Komentar `@var` di awal file itu untuk manusia, tidak wajib, tetapi editor PHP memakainya untuk pelengkapan otomatis, jadi layak ditulis.

**Semua keluaran harus di-escape.** Template adalah PHP murni, tanpa lapisan escape otomatis; `<?= $row['title'] ?>` adalah XSS.

### Skin bisa menimpa

Urutan pencarian (`Skins::template()`):

1. Skin saat ini `skins/<skin>/templates/@example/list.php`
1. Skin default `skins/<skin>/templates/@example/list.php`
1. Plugin itu sendiri `plugins/example/templates/list.php`

Layout bawaan plugin juga begitu; skin meletakkannya di `skins/<skin>/layouts/@example/wide.php`. Jadi plugin mengurus konten, skin mengurus tampilan, saat admin mengganti skin, halaman plugin ikut berubah.

### Jangan salin fragmen umum sendiri

Gunakan fragmen yang sudah ada di situs dari inti, jangan salin sendiri ke plugin:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // pemilih bahasa
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // laci menu seluler
```

`Skins::template()` mengembalikan path; `require` langsung file itu, variabel diambil dari cakupan saat ini. Skin juga bisa menimpa fragmen-fragmen ini.

## Aset statis

Letakkan di `plugins/example/assets/`, dilayani lewat `/plugin-assets/<slug>/<path>` yang sudah didaftarkan inti.

Utamakan mendeklarasikannya di manifest; layout akan mengeluarkannya otomatis, dan Anda bisa menuliskan dependensi serta di halaman mana saja dimuat:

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

`when` adalah wildcard path; jika kosong berarti seluruh situs. Detail kolom lihat [kolom manifest](manifest.md#assets).

Jika perlu menentukan apa yang dimuat berdasarkan nilai saat runtime, daftarkan di `boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

Kedua cara digabung dan dideduplikasi; yang dideklarasikan di manifest diurutkan lebih dulu.

Mengambil URL suatu aset (dipakai saat menulis `<img>` manual di template):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` menghasilkan `/plugin-assets/example/icon.svg?v=<8 karakter pertama hash konten>`—begitu file berubah, URL ikut berubah, tak perlu mengganti `?v=` manual.

### Apa yang bisa dikirim

| Jenis | Ekstensi |
| --- | --- |
| Gaya | css |
| Skrip | js |
| Gambar | svg png jpg jpeg gif webp ico |
| Font | woff woff2 ttf |
| Data | json |

Tipe lainnya selalu 404. `.php`, `.sql`, `.env` dan sejenisnya tidak akan pernah terkirim, dan path tidak bisa keluar dari `assets/`.

Respons aset membawa `Cache-Control: public, max-age=604800` (7 hari). **Saat file diubah tetapi nomor versi tidak berubah**, CDN dan browser mungkin masih mengambil yang lama; nomor versi mtime dari `assetUrl()` bisa mengatasinya—kalau menulis URL manual, tambahkan sendiri `?v=<8 karakter acak>`.

### CSS memakai variabel situs

Gaya plugin harus mengikuti mode terang/gelap situs, jangan tulis warna mati:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

Parameter kedua dari `var()` adalah nilai fallback, dipakai saat skin tidak mendefinisikan variabel itu. Tabel variabel lengkap lihat [aset statis skin](../skin-dev/assets.nomen). Warna merek hanya sebagai aksen, jangan menutupi seluruh blok.

## Menambahkan kemampuan untuk komponen lain

Ada satu kasus di mana plugin tidak menampilkan halaman, melainkan menambah kemampuan untuk salah satu komponen inti. Konvensinya adalah **objek global + deteksi kemampuan**; jika inti tidak mendapatkannya, ia menurunkan:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // inti memakai dua kolom ini untuk menggambar <svg>
    }
};
```

Sisi inti:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // pakai kemampuan dari plugin
} else {
    // turunkan: tampilkan teks agar pengguna memasukkannya manual
}
```

Contoh yang ada adalah plugin `totp-qr`: ia menggambar kode QR autentikasi dua langkah di peramban, kunci rahasia tidak keluar dari situs; jika plugin ini tidak terpasang, halaman pengaturan hanya menampilkan teks kunci rahasia. Saat menulis plugin semacam ini, ingat bahwa **inti harus tetap berjalan tanpa mengetahui keberadaan Anda**; jangan sampai layar putih hanya karena pluginnya tidak ada.

## Daftar periksa

- [ ] Setiap `<?=` di template punya `htmlspecialchars()`
- [ ] `@<slug>` sama dengan nama direktori
- [ ] Aset semuanya didaftarkan lewat `Plugins::style()` / `script()`, tidak menulis `<link>` manual di template
- [ ] Warna memakai variabel CSS; mode terang dan gelap sama-sama dicoba
- [ ] Dibuka di ponsel (halaman daftar plugin paling mudah meluap ke samping)
