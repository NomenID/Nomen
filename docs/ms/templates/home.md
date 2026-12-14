# Templat: Laman utama

> Halaman ini dijana oleh `code-scripts/docgen.php`; janakan semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: titik panggilan `Response::view()` dalam kod dan `docs-internal/docmeta/templates.json`

### home

Laman utama lalai. Output PHP tulen; tajuk, subtajuk dan butang dibaca daripada tetapan laman web, dan bahagian badan ditentukan oleh cangkuk `homepage.sections`.

- Fail: `templates/home.php`
- Pemboleh ubah: `home`, `brand`, `urls`, `links`

### home-page

Pembungkus apabila laman utama menunjuk ke halaman Pages. Meletakkan badan halaman ke dalam cengkerang laman web tanpa reka letak tambahan.

- Fail: `templates/home-page.php`
- Pemboleh ubah: `page`, `html`

### home-custom

Pembungkus untuk templat laman utama tersuai. HTML yang dikembalikan oleh `config/home-*.php` disematkan terus; laman web rasmi menggunakannya untuk memasang `home-nomenid.php`.

- Fail: `templates/home-custom.php`
- Pemboleh ubah: `body`
