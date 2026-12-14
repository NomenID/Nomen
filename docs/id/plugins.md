<h1>Plugin</h1>

Plugin adalah direktori `plugins/<slug>/` ditambah satu `plugin.json`. Memasang plugin tidak mengubah kode inti: direktori diletakkan di `plugins/`, dan namanya ditulis ke `enabled` pada `config/plugins.php`.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## Tiga status

| Status | Arti |
| --- | --- |
| Diaktifkan | Dimuat secara normal |
| Tidak diaktifkan | Ada di `plugins/` tetapi tidak di `enabled` |
| Diaktifkan tetapi gagal dimuat | Ada di `enabled` tetapi dilewati; baris di atas menyebutkan alasannya (versi tidak terpenuhi / ekstensi PHP hilang / kelas tidak dapat dipanggil) |

Kegagalan memuat** tidak membuat situs error**; hanya mencatat satu baris di `error_log`. Jika plugin tiba-tiba tidak merespons, periksa dulu status ini.

## Bawaan dan mandiri

- Enam bawaan: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code` (`search` dan `api-code` nonaktif secara default setelah pemasangan).
- Tidak bawaan: `quick-central-login`, `site-notice`; clone sendiri.
- Masing-masing adalah repositori independen, berlisensi Apache-2.0, dan tidak terikat ritme rilis inti.

Daftarnya ada di [plugin resmi](plugins/index.nomen).

## Inti tetap generik

Inti Nomen hanya berisi hal yang dipakai semua situs. Alur, halaman, cara masuk, dan komponen verifikasi yang khusus untuk satu situs sebaiknya dibuat sebagai plugin, bukan dengan mengubah inti — kalau tidak, situs itu harus memelihara fork setiap kali upgrade. Situs first-party juga mengikuti aturan ini: inti adalah dependensi hulu, dan kustomisasi situs diletakkan di `plugins/`. Titik ekstensi front-end untuk halaman masuk / daftar / verifikasi dua langkah ada di [slot front-end](plugin-dev/ui-slots.nomen).

## Di mana file konfigurasi diletakkan

Konfigurasi plugin ada di `config/plugins/<slug>.json`, bukan di direktori plugin. Upgrade plugin tidak menimpa pengaturan admin situs.

```json
{"base_path": "/w"}
```

Saat dibaca, konfigurasi digabungkan di atas nilai default; jika file tidak ada, nilai default yang dipakai. File inilah yang ditulis oleh pengaturan "titik akses" di panel admin saat jalurnya diubah.

## Menulis sendiri

Mulai dari kerangka: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Topik | Dokumentasi |
| --- | --- |
| Direktori, manifest, perubahan pertama | [Menulis plugin](plugin-dev/index.nomen) |
| Setiap kolom manifest | [Kolom manifest](plugin-dev/manifest.nomen) |
| Hook | [Hook](plugin-dev/hooks.nomen) |
| Halaman dan rute | [Halaman dan rute](plugin-dev/pages-and-routes.nomen) |
| Halaman admin | [Halaman admin](plugin-dev/admin-pages.nomen) |
| Templat dan aset | [Templat dan aset](plugin-dev/templates-and-assets.nomen) |
| Tabel dan perintah | [Migrasi dan perintah](plugin-dev/migrations.nomen) |
| API situs | [API situs](plugin-dev/api.nomen) |
| Multibahasa | [Multibahasa](plugin-dev/i18n.nomen) |
| Rilis | [Menerbitkan plugin](plugin-dev/release.nomen) |

Daftar lengkap hook ada di [referensi hook](hooks/index.nomen) (itu dokumen yang dibuat otomatis; CI akan error jika sebuah hook dihapus dari kode tetapi dokumentasinya tidak diperbarui).

## Hal yang jangan dilakukan

- **Jangan ALTER tabel inti**. Struktur tabel inti bukan API plugin dan akan berubah saat upgrade.
- **Jangan taruh `vendor/` di direktori plugin**. Dependensi dipasang di akar proyek.
- **Jangan tulis kunci atau token ke log aktivitas atau ke isi notifikasi**.
- **Plugin berjalan dengan PHP berhak penuh**. Pasang hanya yang bisa dipercaya.
