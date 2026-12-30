<h1>NomenCode 3.7</h1>

Pelaksanaan PHP NomenCode disertakan bersama teras (core) dan tidak boleh dipasang secara berasingan; parser C ialah daemon atau fail boleh laksana pilihan. Teras hanya memahami bentuk asli `{}` / `::`; keserasian Markdown dikendalikan oleh pemalam Pages, dan HTML boleh ditulis terus selepas melalui penapis senarai putih. 2.0 menambahkan pengembangan templat dan jadual asli; 3.0 menambahkan HTML selamat. Secara lalai, penghuraian dilakukan oleh PHP, dan pemilik laman juga boleh memasang daemon atau fail boleh laksana NomenCode untuk bertukar kepada parser C yang lebih pantas. 3.7: pautan yang tidak dapat diselesaikan mengekalkan sasaran sebagai href dengan penanda `?nc-redlink=1`, `@redirect` lalai 301, dan tag serta fungsi yang tidak diketahui memberi amaran; lapisan bahasa ada di <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a> dan perbezaan penuh di <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>.

## Sebaris

| Sintaks | Hasil |
| --- | --- |
| `{b}tebal{/b}` | **tebal** |
| `{i}condong{/i}` | *condong* |
| `{u}garis bawah{/u}` | <u>garis bawah</u> |
| `{s}coret{/s}` | ~~coret~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | subskrip / superskrip |
| `{mark}sorotan{/mark}` | <mark>sorotan</mark> |
| `{small}teks kecil{/small}` | <small>teks kecil</small> |
| `{link:/w/start\|Mula}` | [Mula](/w/start) |
| `{url:https://example.com\|Laman web}` | [Laman web](https://example.com) |
| `{img:https://example.com/a.png\|Ilustrasi}` | ![Ilustrasi](https://example.com/a.png) |
| `{br}` | Baris baharu |

- Tag boleh disarangkan: `{b}tebal dengan {i}condong{/i}{/b}`. - Tag yang tidak didaftarkan `{...}` dipaparkan seadanya; tidak menyebabkan ralat dan tidak dilaksanakan. - Untuk memaparkan `{b}` literal, letakkan garis miring ke belakang sebelum kurungan kerinting untuk melarikan diri (escape); kandungan dalam blok `::code` tidak dihurai. - Sasaran pautan menyokong `plugin:slug`, `/laluan`, `#jangkar`, dan `?kueri`; sasaran lain diselesaikan oleh cangkuk (hook) `nomencode.link`, dan yang tidak dapat diselesaikan dipaparkan sebagai pautan merah.

## Blok

Binaan aras blok asli semuanya bermula dengan `::`:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- Tahap sarang senarai ditentukan oleh bilangan `*` / `#`. - Blok kod ditulis dalam tiga bahagian: `::code php`, kandungan, dan `::end`; tag NomenCode dalam kandungan tidak dihurai.

## Jadual

Jadual dibalut dengan `::table` dan `::end`, dengan baris dipisahkan oleh `|`. Baris pertama ialah pengepala; baris kedua boleh menjadi baris jajaran: `:---` jajaran kiri, `---:` jajaran kanan, `:---:` jajaran tengah. Baris jajaran tidak dipaparkan pada halaman.

| Kunci | Penerangan |
| :--- | ---: |
| `engine` | Pelaksanaan parser |
| `html` | Sama ada HTML dibenarkan (`::html` dan tag terdedah) |

- `{link:...|...}` dalam sel, atau `|` dalam tag kod, tidak memecahkan lajur. - Untuk garis menegak literal, letakkan garis miring ke belakang di hadapannya; parser jadual memulihkannya sebagai garis menegak. - Baris jadual mesti ditulis dalam blok `::table`; baris yang bermula dengan `|` di luar blok sedemikian masih perenggan biasa.

## HTML selamat

HTML boleh ditulis terus dalam kandungan; sebelum output ia melalui senarai putih. Tag aras blok pada barisnya sendiri dikira sebagai blok HTML:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

Tag sebaris dibenamkan dalam teks seperti biasa; kandungan templat juga begitu:

```text
温度 <b>26°C</b>，适合出门。
```

Anda juga boleh membalut struktur secara eksplisit dengan `::html` dan `::end`, sesuai untuk kes yang mempunyai baris kosong di dalam atau apabila anda mahu jelas:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- Tag yang dikekalkan termasuk perenggan, tajuk, senarai, jadual, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd`, dan `time`. - `script`, `style`, `iframe`, `object`, kawalan borang, SVG, dan MathML dibuang; atribut peristiwa (seperti `onclick`) dan alamat `javascript:` / `data:` juga tidak dikekalkan. - Gaya sebaris hanya membenarkan sifat seperti warna, sempadan, jarak, lebar/tinggi, dan jajaran; nilai yang membawa `url()` atau `expression` dibuang. - Blok HTML terdedah berjalan sehingga baris kosong; `pre` sehingga `</pre>` dan ulasan sehingga `-->`. Kandungannya diserahkan kepada senarai putih seadanya dan tidak lagi dihurai sebagai Markdown atau NomenCode. - Laman boleh mematikan HTML dengan menetapkan `html` kepada `false` dalam `config/nomencode.php`; apabila dimatikan, `::html` dan tag terdedah dipaparkan sebagai kod. - Senarai lengkap tag, atribut, nilai, dan contoh ada dalam [dokumentasi HTML NomenCode](https://nomenid.org/w/nomencode/html). - Parser C baris arahan menggunakan penapis senarai putih yang sama; tambahkan `--allow-html` semasa memproses fail tempatan yang anda tulis sendiri untuk mengeluarkan kandungan `::html` seadanya. Apabila Nomen menggunakan enjin C, kandungan dengan HTML masih ditapis oleh PHP, supaya output konsisten dengan halaman Pages.

## Arahan

Baris kawalan masih sebahagian asli NomenCode:

```text
@redirect|target=/w/start
```

`@redirect` ialah arahan terbina dalam teras. Ditulis pada barisnya sendiri, ia menentukan cara alamat ini dihidangkan tanpa meninggalkan kesan dalam kandungan. Sasaran boleh ditulis sebagai `target=` atau hujah kedudukan pertama; kod status menerima bentuk berikut:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

Apabila tiada kod status ditulis, `redirect_status` daripada `config/nomencode.php` digunakan, dengan lalai 301. Halaman Pages menggunakan `NomenCode::redirect()` untuk mendapatkan sasaran dan status yang dinormalkan; sasaran yang tidak sah dianggap seperti tidak ditulis, dan `way=temporary` daripada halaman terdahulu masih diiktiraf.

Arahan yang mungkin dikelirukan dengan kandungan teks mesti membawa `@`. Arahan yang tidak kabur boleh didaftarkan dengan penulisan terdedah diaktifkan:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

Penulisan terdedah hanya terpakai kepada nama yang didaftarkan secara eksplisit; arahan seperti `redirect` mengekalkan `@`.

## Templat

Templat dipanggil dengan kurungan kerinting berganda; hujah dipisahkan oleh `|` dan boleh ditulis sebagai `键=值` atau hujah kedudukan:

```text
{{Notice|type=warning|正文}}
```

Dalam kandungan templat, `{{{name}}}` membaca hujah panggilan, dan `{{{name|默认值}}}` menggunakan nilai lalai apabila tiada diberikan:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- Kandungan templat disediakan oleh cangkuk `nomencode.template`; teras sendiri tidak membaca fail atau melaksanakan apa-apa. - Pemalam Pages menganggap halaman yang diterbitkan di bawah `templates/` sebagai templat: `{{Notice}}` membaca halaman `templates/notice`. - Templat boleh memanggil templat lain; kedalaman 1–32 (lalai 16), input dan output terhad kepada 1 MiB, paling banyak 512 pengembangan, dan bajet pengembangan keseluruhan 4 MiB; melebihi itu, teks asal dikekalkan dan entri log ditulis. - Hujah templat dinilai semasa pengembangan; arahan seperti `@redirect` yang ditulis dalam templat juga dijana dahulu kemudian dihurai. - `{{{name}}}` hanya bermakna dalam kandungan templat; dalam kandungan biasa ia kekal literal.

## Menggunakan keseluruhan halaman dalam Pages

Halaman boleh ditulis dalam Markdown atau NomenCode, dan Pages mengesan format daripada isi. `@nomencode` sendirian pada satu baris ialah pengisytiharan dan keseluruhan halaman dirender dengan NomenCode; tajuk secara automatik mendapat jangkar dan jadual kandungan di sebelah kanan mengikutinya. Tanpa pengisytiharan, ciri Markdown atau NomenCode pertama dalam isi menentukan. Templat masih diambil daripada `templates/`.

## Parser

Penghuraian menggunakan PHP secara lalai dan berfungsi sejurus selepas pemasangan. **Disarankan juga memasang parser C**: dengan sintaks yang sama, penghuraian dan rendering jauh lebih pantas, paling ketara di laman dokumentasi yang keseluruhan halamannya NomenCode; apabila C tidak tersedia atau ralat, teras kembali kepada PHP untuk panggilan itu, tanpa menjejaskan output halaman.

Cara terpantas ialah mengekalkan `nomencode daemon` berjalan: dengan proses hidup dan konfigurasinya sudah dibaca, satu rendering hanyalah satu perjalanan ulang-alik tempatan. Serahkan kepada pengurus perkhidmatan seperti systemd, kemudian minta Nomen bersambung ke soket Unix:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Tanpa daemon, anda juga boleh melancarkan subproses `nomencode` setiap kali:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Pada Windows, atau apabila daemon berjalan pada mesin lain, gunakan `endpoint` dengan `host:port`; `socket` diutamakan. Apabila `engine` ialah `auto`, mempunyai mana-mana satu daripada `socket` / `endpoint` / `binary` mengaktifkan C.

- Halaman versi memaparkan pelaksanaan semasa: edisi PHP melaporkan versi bahasa, cth. `3.7 (PHP Edition)`; edisi C membaca versi terus daripada daemon atau binari, cth. `3.7 (C Edition)`, mengikut perubahan, dan hasilnya dicache selama satu hari. - Jika daemon tidak dapat disambungkan, atau mengembalikan status 1 (ralat penghuraian dalam kandungan), panggilan itu bertukar kepada `binary`; jika itu juga gagal, kembali kepada PHP. - Pada hos seperti panel BaoTa yang menyekat `open_basedir` kepada direktori laman, tambahkan direktori yang mengandungi soket atau direktori binari ke senarai dibenarkan; jika tidak, teras tidak dapat melihat fail dan mengendalikan semuanya sebagai PHP. - Proses C hanya digunakan untuk penghuraian dan rendering; templat, penyelesaian pautan, dan cache tetap tanggungjawab PHP. - Apabila pemalam mendaftarkan tag atau fungsi, Nomen secara automatik menggunakan PHP, kerana proses C tidak dapat menjalankan callback PHP. - HTML terdedah dan blok `::html` sentiasa dikendalikan oleh PHP, memastikan penapis senarai putih terpakai. - Kedua-dua daemon dan subproses berjalan dengan `--safe`: konfigurasi laman tidak dibaca, templat fail tidak dikembangkan, dan Module tidak dilaksanakan. - Teras tidak menyediakan Module. Laman yang memerlukan Module menggunakan baris arahan NomenCode sendiri dan menulis `"modules_enabled": true` dalam konfigurasi mereka, atau menambahkan `--allow-modules` semasa berjalan; Module tidak bermula apabila kedua-duanya tiada.

## Sambungan pemalam

### Pengisytiharan dalam manifest

Pemalam boleh mendaftar terus dalam `plugin.json` tanpa mengubah teras:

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

Sebaik pemalam diaktifkan dan autoloadernya dipasang, teras mendaftarkan ini. Callback tag ialah `($inner, $context)` dan callback fungsi ialah `($args, $context)`; fungsi tanpa hujah boleh ditulis sebagai `{references}` atau `{references:}`. Penerangan medan ada dalam [medan manifest](/w/local-docs/plugin-dev/manifest#nomencode).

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

Tulis `{ref}来源一{/ref}` dalam kandungan dan `{references}` pada penghujung. Tag yang mempunyai keadaan harus mengembalikan `0` daripada `nomencode.render.cache.ttl`, atau meletakkan halaman / permintaan ke dalam `context` dan kunci cache; jika tidak, rendering kedua terus menggunakan cache dan senarai rujukan tidak pernah dikemas kini.

### Mendaftarkan tag

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Penggunaan: `{badge}新{/badge}`.

- Mengembalikan rentetan: dikeluarkan selepas dilari (escape) sebagai teks biasa. - Mengembalikan `['html' => '...']`: dikeluarkan seadanya; pemalam bertanggungjawab untuk melarikan (escape). - Nama tag hanya boleh mengandungi huruf kecil, digit, dan tanda sempang.

### Mendaftarkan fungsi

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Penggunaan: `{upper:abc}`. Hujah dipecahkan oleh `|` dan ruang putih di sekelilingnya dipangkas.

### Cangkuk

| Cangkuk | Kegunaan |
| --- | --- |
| `nomencode.link` | Menyelesaikan sasaran pautan dalaman kepada URL; mengembalikan `null` bermaksud tidak dapat diselesaikan |
| `nomencode.template` | Menyediakan kandungan templat; hujah ialah nama templat dan konteks, mengembalikan `null` bermaksud templat tidak wujud |
| `nomencode.template.signature` | Versi kandungan templat; apabila berubah, cache penghuraian / rendering lama menjadi tidak sah |
| `nomencode.tags` | Menambah ke jadual tag, mengembalikan `name => callable` |
| `nomencode.functions` | Menambah ke jadual fungsi, mengembalikan `name => callable` |
| `nomencode.render` | Mengubah hasil sebelum keseluruhan HTML dikeluarkan |
| `nomencode.render.cache.ttl` / `.key` | Cache rendering; mengembalikan `0` melumpuhkannya, dan kunci mesti mengandungi konteks yang mempengaruhi output |
| `nomencode.link.cache.ttl` / `.key` | Cache penyelesaian pautan, peraturan sama seperti di atas |
| `nomencode.parse` | Menulis semula hasil penghuraian arahan selepas ia dihasilkan |
| `nomencode.directives` | Menambah ke jadual arahan `@` |

## Keselamatan

- Output tag, fungsi, dan pautan asli dilari (escape) secara lalai; hanya apabila pemalam secara eksplisit mengembalikan `['html' => ...]` ia dikeluarkan seadanya. - Pautan luaran hanya membenarkan `http` / `https` / `mailto` dan alamat relatif laman; `javascript:` dan `data:` tidak pernah menjadi pautan. - `{...}` yang tidak didaftarkan dan tag HTML dianggap sebagai teks; HTML hanya masuk melalui `::html` dan melalui senarai putih.

## Cache

- Hasil penghuraian arahan dan pengembangan templat dicache mengikut hash kandungan, satu jam secara lalai; versi templat masuk ke kunci cache. - Hasil rendering dan penyelesaian pautan dicache secara berasingan, satu jam secara lalai; konteks masuk ke kunci cache. - Jika tag anda mengembalikan kandungan berbeza bagi setiap pengguna / permintaan, kembalikan `0` daripada `nomencode.render.cache.ttl`, atau tambahkan konteks anda sendiri ke `nomencode.render.cache.key`.
