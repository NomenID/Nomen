<h1>Menerbitkan skin</h1>

Skin ialah projek bebas: repositori sendiri, nombor versi sendiri, lesen sendiri, dan tidak terikat dengan rentak keluaran teras.

## Nombor versi

`major.minor.patch`, ditulis dalam `version` pada `skin.json`:

| Digit | Bila perlu dinaikkan |
| --- | --- |
| `patch` | Tukar warna, baiki susun atur, tukar teks |
| `minor` | Menambah sesuatu: override templat baharu, pilihan konfigurasi baharu, coretan baharu |
| `major` | Struktur susun atur berubah, atau susun atur yang disokong oleh teras lama tidak lagi disokong |

## Manifes

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` ialah **ayat asal dalam bahasa Inggeris**; semasa dipaparkan ia melalui `t()`, dan terjemahan diletakkan dalam `i18n/<bahasa>.json`.
- `license` ditulis sebagai pengecam SPDX dan perlu sepadan dengan teks penuh `LICENSE` dalam direktori.
- `slug` hanyalah nama direktori; tidak perlu ditulis dalam manifes.

## Peraturan pengaktifan

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` ialah skin lalai laman; pemboleh ubah persekitaran `DEFAULT_SKIN` diutamakan.
- `enabled` ialah senarai skin yang dibenarkan; halaman tetapan pengguna hanya menyenaraikan ini. Jika keseluruhan kunci tidak ditulis, tiada had.
- Apabila **`default` merujuk skin yang tidak wujud, ia secara automatik jatuh kepada skin pertama yang boleh digunakan dalam senarai**, jadi laman tidak menjadi skrin putih.
- Pilihan pengguna sendiri diutamakan: tetapan akaun → cookie → lalai laman. Jadi apabila pentadbir laman menukar skin lalai, pengguna lama masih melihat skin pilihan mereka.

## Memasang

Muat turun zip daripada Release, nyahmampat ke `skins/` laman, pastikan `skins/example/skin.json` wujud; kemudian tulis `example` ke dalam `enabled`.

CSS / JS diletakkan dalam `assets/` skin itu sendiri; teras akan menyajikannya dari `/skin-assets/example/`, tidak perlu menyalin ke `public/`. Dalam susun atur gunakan `Skins::assetUrl($self, 'file.css')` untuk menjana alamat.

## Sebelum menerbitkan

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

Kemudian klik melalui senarai semak ini secara manual:

- [ ] Laman utama (sekali bagi setiap tiga mod)
- [ ] `/login` `/register` (borang boleh dihantar)
- [ ] `/special/version` `/special/lang`
- [ ] `/dashboard` `/settings` selepas log masuk (susun atur `app`)
- [ ] `/admin` (susun atur `admin-app`)
- [ ] Lihat sekali untuk mod terang dan mod gelap
- [ ] Semak RTL sekali dalam bahasa Arab
- [ ] Semak sekali pada lebar telefon

## Komit dan terbitkan

```bash
git tag v1.0.0
git push origin main --tags
```

Tulis nota Release dalam bentuk **perubahan yang kelihatan** ("halaman log masuk diubah menjadi dua lajur yang bertindan pada skrin sempit"), jangan tulis tajuk commit. Skin tidak memerlukan laman muat turun berasingan; `git clone` ialah cara pemasangannya.

## Diedarkan bersama pakej teras

Antara skin rasmi, hanya `nomen-2026` kini diedarkan bersama pakej keluaran (`nomen-ssr` bertukar kepada pemasangan manual mulai 2026-11-25). Untuk skin pihak ketiga masuk ke dalam pakej, anda perlu mengubah `$bundledSkins` dalam `code-scripts/build-dist.php` teras dan menerima bahawa "setiap laman baharu akan membawanya". Lazimnya tidak digalakkan — skin ialah pilihan rupa; membiarkan pemilik laman clone sendiri lebih sesuai.

## Semak semula selepas peningkatan teras

Apabila teras menambah pemboleh ubah susun atur, cangkuk atau templat baharu, skin mungkin perlu diubah. Selepas peningkatan, jalankan senarai semak manual di atas, fokus pada:

- Meta di bahagian atas halaman masih ada atau tidak (adakah cangkuk `layout.head` diubah)
- Halaman pemalam masih boleh dipaparkan dengan betul atau tidak (adakah rantai carian templat pemalam berubah)
- Bahagian admin masih boleh diakses atau tidak (laluan aset dalam susun atur `admin-app`)

**Skin yang rosak biasanya kelihatan menakutkan** (ralat 500 di seluruh laman atau semua gaya hilang), jadi skin rasmi perlu diuji bersama-sama dengan peningkatan teras.
