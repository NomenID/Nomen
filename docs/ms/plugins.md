<h1>Pemalam</h1>

Pemalam ialah direktori `plugins/<slug>/` ditambah satu fail `plugin.json`. Memasang pemalam tidak mengubah kod teras: direktori diletakkan dalam `plugins/`, dan nama ditulis ke dalam `enabled` dalam `config/plugins.php`.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## Tiga keadaan

| Keadaan | Maksud |
| --- | --- |
| Diaktifkan | Dimuat secara normal |
| Tidak diaktifkan | Ada dalam `plugins/` tetapi tidak dalam `enabled` |
| Diaktifkan tetapi gagal dimuat | Ada dalam `enabled` tetapi diskip; baris di atas menyatakan sebabnya (versi tidak dipenuhi / sambungan PHP tiada / kelas tidak boleh dipanggil) |

Kegagalan memuat** tidak menyebabkan laman ralat**; hanya mencatat satu baris dalam `error_log`. Jika pemalam "tiba-tiba tidak berfungsi", semak keadaan ini dahulu.

## Dibungkus dan berdiri sendiri

- Enam dibungkus: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code` (`search` dan `api-code` dimatikan secara lalai selepas pemasangan).
- Tidak dibungkus: `quick-central-login`, `site-notice` – clone sendiri.
- Setiap satu ialah repositori berasingan, Apache-2.0, dan tidak terikat dengan rentak versi teras.

Senarainya ada dalam [pemalam rasmi](plugins/index.nomen).

## Teras kekal generik

Teras Nomen hanya mengandungi perkara yang digunakan oleh semua laman. Aliran, halaman, kaedah log masuk, dan komponen pengesahan khusus sesebuah laman sepatutnya dijadikan pemalam, bukan dengan mengubah teras – jika tidak, laman itu terpaksa menyelenggara fork pada setiap naik taraf. Laman pihak pertama juga mengikut peraturan ini: teras ialah kebergantungan huluan, dan penyesuaian laman diletakkan dalam `plugins/`. Titik sambungan front-end untuk halaman log masuk / daftar / pengesahan dua langkah ada dalam [slot front-end](plugin-dev/ui-slots.nomen).

## Tempat fail konfigurasi

Konfigurasi pemalam ada dalam `config/plugins/<slug>.json`, bukan dalam direktori pemalam. Naik taraf pemalam tidak menimpa tetapan admin laman.

```json
{"base_path": "/w"}
```

Semasa dibaca, ia digabungkan di atas nilai lalai; jika fail tiada, nilai lalai digunakan. Fail inilah yang ditulis oleh tetapan "titik akses" dalam panel admin apabila laluan diubah.

## Menulis sendiri

Mulakan daripada rangka: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Topik | Dokumentasi |
| --- | --- |
| Direktori, manifest, perubahan pertama | [Menulis pemalam](plugin-dev/index.nomen) |
| Setiap medan manifest | [Medan manifest](plugin-dev/manifest.nomen) |
| Hook | [Hook](plugin-dev/hooks.nomen) |
| Halaman dan laluan | [Halaman dan laluan](plugin-dev/pages-and-routes.nomen) |
| Halaman admin | [Halaman admin](plugin-dev/admin-pages.nomen) |
| Templat dan aset | [Templat dan aset](plugin-dev/templates-and-assets.nomen) |
| Jadual dan arahan | [Migrasi dan arahan](plugin-dev/migrations.nomen) |
| API laman | [API laman](plugin-dev/api.nomen) |
| Pelbagai bahasa | [Pelbagai bahasa](plugin-dev/i18n.nomen) |
| Keluaran | [Menerbitkan pemalam](plugin-dev/release.nomen) |

Senarai lengkap hook ada dalam [rujukan hook](hooks/index.nomen) (dokumen itu dijana; CI akan melaporkan ralat jika hook dibuang daripada kod tetapi dokumentasi tidak dikemas kini).

## Perkara yang tidak boleh dilakukan

- **Jangan ALTER jadual teras**. Struktur jadual teras bukan API pemalam dan berubah apabila naik taraf.
- **Jangan masukkan `vendor/` ke dalam direktori pemalam**. Kebergantungan dipasang di akar projek.
- **Jangan tulis kunci atau token ke dalam log aktiviti atau ke dalam badan notifikasi**.
- **Pemalam berjalan dengan PHP berkuasa penuh**. Pasang hanya yang boleh dipercayai.
