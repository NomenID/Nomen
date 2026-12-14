<h1>Merilis skin</h1>

Skin adalah proyek independen: repositori sendiri, nomor versi sendiri, lisensi sendiri, tidak terikat dengan ritme rilis inti.

## Nomor versi

`major.minor.patch`, ditulis pada `version` di `skin.json`:

| Digit | Kapan diubah |
| --- | --- |
| `patch` | Mengubah warna, memperbaiki tata letak, mengganti teks |
| `minor` | Menambah sesuatu: override templat baru, opsi konfigurasi baru, parsial baru |
| `major` | Struktur tata letak berubah, atau tata letak tertentu dari inti versi lama tidak lagi didukung |

## Manifest

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` adalah **teks asli dalam bahasa Inggris**; saat dirender melewati `t()`, dan terjemahannya diletakkan di `i18n/<bahasa>.json`.
- `license` ditulis dengan pengenal SPDX dan harus sesuai dengan teks lengkap `LICENSE` di direktori.
- `slug` adalah nama direktori itu sendiri; tidak perlu ditulis ke manifest.

## Aturan pengaktifan

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` adalah skin bawaan situs; variabel lingkungan `DEFAULT_SKIN` lebih diutamakan.
- `enabled` adalah daftar skin yang diizinkan; halaman pengaturan pengguna hanya menampilkan ini. Jika kunci ini tidak ditulis sama sekali, berarti tanpa batasan.
- **Jika `default` menunjuk ke skin yang tidak ada, otomatis jatuh ke skin pertama yang tersedia di daftar**; situs tidak akan menjadi layar putih.
- Pilihan pengguna sendiri yang diutamakan: pengaturan akun → cookie → bawaan situs. Jadi jika admin mengganti skin bawaan, pengguna lama tetap melihat skin yang mereka pilih.

## Memasang

Unduh zip dari Release, ekstrak ke `skins/` situs, pastikan `skins/example/skin.json` ada; lalu tulis `example` ke `enabled`.

CSS / JS diletakkan di `assets/` milik skin; inti mengirimkannya dari `/skin-assets/example/`, tidak perlu disalin ke `public/`. Di tata letak, gunakan `Skins::assetUrl($self, 'file.css')` untuk membuat alamatnya.

## Sebelum rilis

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

Lalu telusuri daftar ini satu per satu secara manual:

- [ ] Beranda (sekali untuk masing-masing tiga mode)
- [ ] `/login` `/register` (formulir bisa dikirim)
- [ ] `/special/version` `/special/lang`
- [ ] `/dashboard` `/settings` setelah masuk (`app` layout)
- [ ] `/admin` (`admin-app` layout)
- [ ] Mode terang / gelap, periksa sekali masing-masing
- [ ] Bahasa Arab sekali untuk RTL
- [ ] Lebar ponsel sekali

## Komit dan rilis

```bash
git tag v1.0.0
git push origin main --tags
```

Di catatan Release, tuliskan dengan jelas **perubahan yang terlihat** (contoh: «halaman login diubah menjadi dua kolom, dan menumpuk di layar sempit»), jangan tulis judul commit. Skin tidak perlu situs unduhan terpisah; `git clone` adalah cara pemasangannya.

## Distribusi dengan paket inti

Dari skin resmi, saat ini hanya `nomen-2026` yang dikirim bersama paket rilis (`nomen-ssr` sejak 2026-11-25 diubah menjadi pemasangan manual). Agar skin pihak ketiga masuk paket, harus mengubah `$bundledSkins` di `code-scripts/build-dist.php` inti dan menerima bahwa «setiap situs baru akan membawanya». Umumnya tidak disarankan — skin adalah pilihan tampilan; lebih cocok jika admin sendiri yang clone.

## Periksa ulang setelah upgrade inti

Saat inti menambah variabel tata letak baru, hook baru, atau templat baru, skin mungkin perlu diubah mengikutinya. Setelah upgrade, jalankan kembali daftar manual di atas, perhatikan khusus:

- Apakah meta di bagian atas halaman masih ada (apakah hook `layout.head` diubah)
- Apakah halaman plugin masih tampil normal (apakah rantai pencarian templat plugin berubah)
- Apakah admin masih bisa diakses (jalur aset layout `admin-app`)

**Skin yang rusak biasanya kelihatan sangat menakutkan** (seluruh situs 500 atau semua gaya hilang), jadi saat upgrade inti, skin resmi harus diuji bersamaan.
