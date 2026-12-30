<h1>NomenCode 3.7</h1>

Implementasi PHP NomenCode dikirim bersama inti (core) dan tidak dapat dipasang terpisah; parser C adalah daemon atau berkas eksekusi opsional. Inti hanya memahami bentuk asli `{}` / `::`; kompatibilitas Markdown ditangani oleh plugin Pages, dan HTML dapat ditulis langsung setelah melewati filter daftar putih. 2.0 menambahkan ekspansi templat dan tabel asli; 3.0 menambahkan HTML yang aman. Penguraian dilakukan oleh PHP secara default, dan pemilik situs juga dapat memasang daemon atau berkas eksekusi NomenCode untuk beralih ke parser C yang lebih cepat. 3.7: tautan yang tidak terselesaikan mempertahankan target sebagai href dengan penanda `?nc-redlink=1`, `@redirect` bawaannya 301, dan tag serta fungsi yang tidak dikenal mengeluarkan peringatan; lapisan bahasa ada di <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a> dan perbedaan lengkap di <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>.

## Sebaris

| Sintaks | Hasil |
| --- | --- |
| `{b}tebal{/b}` | **tebal** |
| `{i}miring{/i}` | *miring* |
| `{u}garis bawah{/u}` | <u>garis bawah</u> |
| `{s}coret{/s}` | ~~coret~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | subskrip / superskrip |
| `{mark}sorotan{/mark}` | <mark>sorotan</mark> |
| `{small}teks kecil{/small}` | <small>teks kecil</small> |
| `{link:/w/start\|Mulai}` | [Mulai](/w/start) |
| `{url:https://example.com\|Situs web}` | [Situs web](https://example.com) |
| `{img:https://example.com/a.png\|Ilustrasi}` | ![Ilustrasi](https://example.com/a.png) |
| `{br}` | Baris baru |

- Tag dapat disarangkan: `{b}tebal dengan {i}miring{/i}{/b}`. - Tag yang tidak terdaftar `{...}` ditampilkan apa adanya; tidak menimbulkan kesalahan dan tidak dieksekusi. - Untuk menampilkan `{b}` literal, beri garis miring terbalik sebelum kurung kurawal untuk meng-escape-nya; konten di dalam blok `::code` tidak diurai. - Target tautan mendukung `plugin:slug`, `/jalur`, `#jangkar`, dan `?kueri`; target lain dipecahkan oleh hook `nomencode.link`, dan yang tidak terpecahkan ditampilkan sebagai tautan merah.

## Blok

Konstruksi asli tingkat blok semuanya diawali dengan `::`:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- Tingkat sarang daftar ditentukan oleh jumlah `*` / `#`. - Blok kode ditulis dalam tiga bagian: `::code php`, isi, dan `::end`; tag NomenCode di dalam isi tidak diurai.

## Tabel

Tabel dibungkus dengan `::table` dan `::end`, dengan baris dipisahkan oleh `|`. Baris pertama adalah kepala; baris kedua dapat berupa baris perataan: `:---` rata kiri, `---:` rata kanan, `:---:` rata tengah. Baris perataan tidak ditampilkan di halaman.

| Kunci | Deskripsi |
| :--- | ---: |
| `engine` | Implementasi parser |
| `html` | Apakah HTML diizinkan (`::html` dan tag telanjang) |

- `{link:...|...}` di dalam sel, atau `|` di dalam tag kode, tidak memecah kolom. - Untuk garis vertikal literal, escape dengan garis miring terbalik di depannya; parser tabel mengembalikannya sebagai garis vertikal. - Baris tabel harus ditulis di dalam blok `::table`; baris yang diawali `|` di luar blok semacam itu tetap paragraf biasa.

## HTML aman

HTML dapat ditulis langsung di isi; sebelum keluaran ia melewati daftar putih. Tag tingkat blok pada barisnya sendiri dihitung sebagai blok HTML:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

Tag sebaris disisipkan dalam teks seperti biasa; begitu pula isi templat:

```text
温度 <b>26°C</b>，适合出门。
```

Anda juga dapat membungkus struktur secara eksplisit dengan `::html` dan `::end`, cocok untuk kasus dengan baris kosong di dalamnya atau saat Anda ingin jelas:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- Tag yang dipertahankan meliputi paragraf, judul, daftar, tabel, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd`, dan `time`. - `script`, `style`, `iframe`, `object`, kontrol formulir, SVG, dan MathML dibuang; atribut peristiwa (seperti `onclick`) dan alamat `javascript:` / `data:` juga tidak dipertahankan. - Gaya sebaris hanya mengizinkan properti seperti warna, batas, jarak, lebar/tinggi, dan perataan; nilai yang membawa `url()` atau `expression` dibuang. - Blok HTML telanjang berjalan hingga baris kosong; `pre` hingga `</pre>` dan komentar hingga `-->`. Isinya diserahkan ke daftar putih apa adanya dan tidak lagi diurai sebagai Markdown atau NomenCode. - Situs dapat mematikan HTML dengan menetapkan `html` ke `false` di `config/nomencode.php`; saat mati, `::html` dan tag telanjang ditampilkan sebagai kode. - Daftar lengkap tag, atribut, nilai, dan contoh ada di [dokumentasi HTML NomenCode](https://nomenid.org/w/nomencode/html). - Parser C baris perintah menerapkan filter daftar putih yang sama; tambahkan `--allow-html` saat memproses berkas lokal yang Anda tulis sendiri untuk mengeluarkan konten `::html` apa adanya. Saat Nomen menggunakan mesin C, isi dengan HTML tetap difilter oleh PHP, agar keluarannya konsisten dengan halaman Pages.

## Arahan

Baris kontrol masih bagian asli NomenCode:

```text
@redirect|target=/w/start
```

`@redirect` adalah arahan bawaan inti. Ditulis pada barisnya sendiri, ia menentukan bagaimana alamat ini dilayani tanpa meninggalkan jejak di isi. Target dapat ditulis sebagai `target=` atau argumen posisional pertama; kode status menerima bentuk berikut:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

Jika kode status tidak ditulis, `redirect_status` dari `config/nomencode.php` digunakan, dengan default 301. Halaman Pages menggunakan `NomenCode::redirect()` untuk mendapatkan target dan status yang dinormalisasi; target yang tidak valid diperlakukan seolah-olah tidak ada, dan `way=temporary` dari halaman lama masih dikenali.

Arahan yang berpotensi membingungkan dengan isi teks harus membawa `@`. Arahan yang tidak ambigu dapat didaftarkan dengan penulisan telanjang diaktifkan:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

Penulisan telanjang hanya berlaku untuk nama yang didaftarkan secara eksplisit; arahan seperti `redirect` mempertahankan `@`.

## Templat

Templat dipanggil dengan kurung kurawal ganda; argumen dipisahkan oleh `|` dan dapat ditulis sebagai `键=值` atau argumen posisional:

```text
{{Notice|type=warning|正文}}
```

Di isi templat, `{{{name}}}` membaca argumen panggilan, dan `{{{name|默认值}}}` menggunakan nilai default saat tidak ada yang diberikan:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- Isi templat disediakan oleh hook `nomencode.template`; inti sendiri tidak membaca berkas atau mengeksekusi apa pun. - Plugin Pages memperlakukan halaman yang diterbitkan di bawah `templates/` sebagai templat: `{{Notice}}` membaca halaman `templates/notice`. - Templat dapat memanggil templat lain; kedalaman 1–32 (bawaan 16), input dan output dibatasi 1 MiB, maksimal 512 ekspansi, dan anggaran ekspansi total 4 MiB; lebih dari itu, teks asli dipertahankan dan entri log ditulis. - Argumen templat dievaluasi selama ekspansi; arahan seperti `@redirect` yang ditulis di templat juga dibuat dahulu lalu diurai. - `{{{name}}}` hanya bermakna di dalam isi templat; di teks biasa ia tetap literal.

## Menggunakan satu halaman penuh di Pages

Halaman dapat ditulis dalam Markdown atau NomenCode, dan Pages mendeteksi format dari isinya. `@nomencode` sendirian di satu baris adalah deklarasi dan seluruh halaman dirender dengan NomenCode; judul otomatis mendapat jangkar dan daftar isi di kanan mengikutinya. Tanpa deklarasi, fitur Markdown atau NomenCode pertama dalam isi yang menentukan. Templat tetap diambil dari `templates/`.

## Parser

Penguraian menggunakan PHP secara default dan berfungsi langsung setelah pemasangan. **Disarankan juga memasang parser C**: dengan sintaks yang sama, penguraian dan rendering jauh lebih cepat, terutama di situs dokumentasi yang seluruh halamannya NomenCode; saat C tidak tersedia atau error, inti kembali ke PHP untuk panggilan itu, tanpa memengaruhi keluaran halaman.

Cara tercepat adalah menjaga `nomencode daemon` tetap berjalan: dengan proses hidup dan konfigurasinya sudah terbaca, satu rendering hanya satu perjalanan lokal. Serahkan ke manajer layanan seperti systemd, lalu minta Nomen terhubung ke Unix socket:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Tanpa daemon, Anda juga dapat memunculkan subproses `nomencode` setiap kali:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Di Windows, atau saat daemon berjalan di mesin lain, gunakan `endpoint` dengan `host:port`; `socket` diutamakan. Saat `engine` adalah `auto`, memiliki salah satu dari `socket` / `endpoint` / `binary` mengaktifkan C.

- Halaman versi menampilkan implementasi saat ini: edisi PHP melaporkan versi bahasa, mis. `3.7 (PHP Edition)`; edisi C membaca versi langsung dari daemon atau biner, mis. `3.7 (C Edition)`, mengikuti perubahan, dan hasilnya di-cache selama satu hari. - Jika daemon tidak dapat dihubungkan, atau mengembalikan status 1 (kesalahan penguraian di isi), panggilan itu beralih ke `binary`; jika itu juga gagal, kembali ke PHP. - Di host seperti panel BaoTa yang membatasi `open_basedir` ke direktori situs, tambahkan direktori yang berisi socket atau direktori biner ke daftar yang diizinkan; jika tidak, inti tidak dapat melihat berkas dan menangani semuanya sebagai PHP. - Proses C hanya digunakan untuk penguraian dan rendering; templat, resolusi tautan, dan caching tetap tanggung jawab PHP. - Saat plugin mendaftarkan tag atau fungsi, Nomen otomatis menggunakan PHP, karena proses C tidak dapat menjalankan callback PHP. - HTML telanjang dan blok `::html` selalu ditangani oleh PHP, memastikan filter daftar putih berlaku. - Baik daemon maupun subproses berjalan dengan `--safe`: konfigurasi situs tidak dibaca, templat berkas tidak diekspansi, dan Module tidak dieksekusi. - Inti tidak menyediakan Module. Situs yang membutuhkan Module menggunakan baris perintah NomenCode sendiri dan menulis `"modules_enabled": true` di konfigurasinya, atau menambahkan `--allow-modules` saat berjalan; Module tidak mulai jika keduanya tidak ada.

## Ekstensi plugin

### Deklarasi di manifest

Plugin dapat mendaftar langsung di `plugin.json` tanpa mengubah inti:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

Setelah plugin diaktifkan dan autoloader-nya terpasang, inti mendaftarkan ini. Callback tag adalah `($inner, $context)` dan callback fungsi adalah `($args, $context)`; fungsi tanpa argumen dapat ditulis sebagai `{references}` atau `{references:}`. Deskripsi bidang ada di [bidang manifest](/w/local-docs/plugin-dev/manifest#nomencode).

### Contoh Cite

```php
final class Refs
{
    /** @var array<string, array<int, string>> */
    private static array $items = [];

    public static function tag(string $inner, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        self::$items[$page][] = $inner;

        return ['html' => '<sup class="cite">' . count(self::$items[$page]) . '</sup>'];
    }

    public static function list(array $args, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        $html = '<ol class="cite-list">';
        foreach (self::$items[$page] ?? [] as $item) {
            $html .= '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
        }

        return ['html' => $html . '</ol>'];
    }
}
```

Tulis `{ref}来源一{/ref}` di isi dan `{references}` di akhir. Tag yang memiliki status harus mengembalikan `0` dari `nomencode.render.cache.ttl`, atau menaruh halaman / permintaan ke `context` dan kunci cache; jika tidak, rendering kedua langsung memakai cache dan daftar referensi tidak pernah diperbarui.

### Mendaftarkan tag

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Penggunaan: `{badge}新{/badge}`.

- Mengembalikan string: dikeluarkan setelah di-escape sebagai teks biasa. - Mengembalikan `['html' => '...']`: dikeluarkan apa adanya; plugin bertanggung jawab atas escape. - Nama tag hanya boleh berisi huruf kecil, angka, dan tanda hubung.

### Mendaftarkan fungsi

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Penggunaan: `{upper:abc}`. Argumen dipecah oleh `|` dan spasi di sekitarnya dihapus.

### Hook

| Hook | Tujuan |
| --- | --- |
| `nomencode.link` | Memecahkan target tautan internal menjadi URL; mengembalikan `null` berarti tidak terpecahkan |
| `nomencode.template` | Menyediakan isi templat; argumen adalah nama templat dan konteks, mengembalikan `null` berarti templat tidak ada |
| `nomencode.template.signature` | Versi konten templat; saat berubah, cache penguraian / rendering lama menjadi tidak valid |
| `nomencode.tags` | Menambahkan ke tabel tag, mengembalikan `name => callable` |
| `nomencode.functions` | Menambahkan ke tabel fungsi, mengembalikan `name => callable` |
| `nomencode.render` | Mengubah hasil sebelum seluruh HTML dikeluarkan |
| `nomencode.render.cache.ttl` / `.key` | Cache rendering; mengembalikan `0` menonaktifkannya, dan kunci harus menyertakan konteks yang memengaruhi keluaran |
| `nomencode.link.cache.ttl` / `.key` | Cache resolusi tautan, aturan sama seperti di atas |
| `nomencode.parse` | Menulis ulang hasil penguraian arahan setelah dihasilkan |
| `nomencode.directives` | Menambahkan ke tabel arahan `@` |

## Keamanan

- Keluaran tag, fungsi, dan tautan asli di-escape secara default; hanya saat plugin secara eksplisit mengembalikan `['html' => ...]` keluaran apa adanya. - Tautan eksternal hanya mengizinkan `http` / `https` / `mailto` dan alamat relatif situs; `javascript:` dan `data:` tidak pernah menjadi tautan. - `{...}` yang tidak terdaftar dan tag HTML diperlakukan sebagai teks; HTML hanya masuk melalui `::html` dan melewati daftar putih.

## Caching

- Hasil penguraian arahan dan ekspansi templat di-cache berdasarkan hash isi, satu jam secara default; versi templat masuk ke kunci cache. - Hasil rendering dan resolusi tautan di-cache terpisah, satu jam secara default; konteks masuk ke kunci cache. - Jika tag Anda mengembalikan konten berbeda per pengguna / permintaan, kembalikan `0` dari `nomencode.render.cache.ttl`, atau tambahkan konteks Anda sendiri ke `nomencode.render.cache.key`.
