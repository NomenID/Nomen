<h1>Mengaktifkan, menonaktifkan, menghapus pemasangan, memutakhirkan</h1>

Menaruh direktori plugin di `plugins/` hanya berarti «terpasang». Kapan logika pemasangan dijalankan dan kapan konfigurasi dibersihkan ditentukan oleh empat perintah berikut:

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` mengubah larik `enabled` di `config/plugins.php`; sebelum mengubah, ia menyimpan salinan `config/plugins.php.bak`. Komentar dan konfigurasi lain di dalam berkas tetap dipertahankan apa adanya. Mengedit berkas itu secara manual juga bisa mengaktifkan, tetapi migrasi dan panggilan balik siklus hidup akan dilewati.

## enable 做了什么

1. Memeriksa `requires`: versi Nomen, ekstensi PHP, dan dependensi dalam `requires.plugins` harus sudah diaktifkan.
1. Menjalankan `plugins/<slug>/database/migrations/*.sql`.
1. Saat pertama diaktifkan, memanggil `lifecycle.install` pada manifes, lalu `lifecycle.enable`.
1. Menulis slug ke `config/plugins.php`.
1. Mencatat versi yang terpasang dan waktu di `config/plugins/state.json`.

Kegagalan pada langkah mana pun akan menghentikan proses dan `enabled` tidak ditulis. Jika migrasi gagal, galat SQL dicetak apa adanya; perbaiki dulu SQL-nya, lalu coba lagi.

## disable 做了什么

Memanggil `lifecycle.disable`, lalu mengeluarkan slug dari `enabled`. **Data dan pengaturan tetap tersimpan**; `enable` berikutnya tidak akan menjalankan ulang `install` (nomor versi masih ada di `state.json`).

## uninstall 做了什么

`disable` harus dijalankan lebih dulu; jika tidak, perintah ditolak. Memanggil `lifecycle.uninstall($purge)`. Perintah ini **tidak menghapus direktori plugin**; direktori kode Anda hapus sendiri (atau dibersihkan oleh alur penerapan/pengemasan):

- Secara bawaan hanya kode plugin yang dihapus; `config/plugins/<slug>.json` dan `<slug>.settings.json` keduanya dipertahankan.
- Hanya dengan `--purge` kedua berkas konfigurasi situs ini dihapus dan catatannya dikeluarkan dari `state.json`.
- **Tabel data tidak pernah dihapus otomatis.** Sekali terjalankan karena keliru, ia tidak boleh membawa data bertahun-tahun; untuk membersihkan tabel, tulis SQL sendiri.

## upgrade 做了什么

Membandingkan satu per satu versi yang tercatat di `state.json` dengan `version` di `plugin.json`:

1. Hanya diproses jika versinya lebih tinggi; penurunan versi dan versi yang sama dilewati.
1. Menjalankan migrasi yang baru ditambahkan.
1. Memanggil `lifecycle.upgrade($from, $to)`.
1. Memperbarui `state.json` dan memicu `plugin.upgraded`.

Tanpa slug, semua plugin yang diaktifkan dimutakhirkan. Pembaruan otomatis inti menjalankan migrasi plugin sambil lalu, tetapi tidak memanggil panggilan balik `lifecycle.upgrade`; jika sebuah plugin perlu memindahkan data antar-versinya sendiri, jalankan `php bin/nomen plugins upgrade` sekali setelah pembaruan.

## 状态文件

`config/plugins/state.json`:

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

Berkas ini mengikuti situs, tidak ada di dalam direktori plugin; ia tidak hilang saat plugin ditimpa atau dipasang ulang. Menghapus berkas ini berarti «lupa apa yang pernah terpasang»; `enable` berikutnya akan menjalankan ulang `install`.

## 生命周期钩子

Tindakan seperti mengaktifkan/menonaktifkan juga merupakan peristiwa ke luar; plugin lain dapat ikut bereaksi:

| Kait | Waktu | Parameter |
| --- | --- | --- |
| `plugin.installed` | Saat pertama diaktifkan, setelah panggilan balik `install` | `slug, manifest` |
| `plugin.enabled` | Setelah pengaktifan selesai, `enabled` sudah ditulis | `slug, manifest, firstTime` |
| `plugin.disabled` | Setelah penonaktifan selesai | `slug, manifest` |
| `plugin.uninstalled` | Setelah penghapusan pemasangan | `slug, purge` |
| `plugin.upgraded` | Setelah pemutakhiran versi selesai | `slug, from, to, manifest` |

Perhatikan saat menulis panggilan balik: kait-kait ini hanya dipicu di baris perintah (atau dalam operasi latar yang akan disambungkan kemudian); jangan berasumsi ada pengguna yang masuk.

## 回滚

- Pengaktifan rusak: jalankan `php bin/nomen plugins disable <slug>`, atau timpa berkas dengan `plugins.php.bak`.
- Migrasi rusak: berkas migrasi sudah tercatat di tabel `plugin_migrations`; mengubah SQL tidak akan menjalankannya ulang. Pertama, kembalikan struktur tabel secara manual; lalu hapus baris yang bersangkutan dari `plugin_migrations` dan jalankan ulang `enable`.
- Pemutakhiran rusak: kembalikan direktori plugin versi lama, kembalikan `installed_version` di `state.json` ke nomor versi lama, lalu jalankan sekali lagi `plugins upgrade` (jika versi lama tidak memiliki migrasi yang sesuai, ia langsung dilewati).
