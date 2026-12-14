<h1>Dayakan, nyahdayakan, nyahpasang, naik taraf</h1>

Meletakkan direktori plugin ke dalam `plugins/` hanya bermaksud "sudah dipasang". Bila logik pemasangan dijalankan dan bila konfigurasi dibersihkan ditentukan oleh empat arahan berikut:

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` akan mengubah tatasusunan `enabled` dalam `config/plugins.php`; sebelum mengubah, ia menyimpan satu salinan `config/plugins.php.bak`. Komen dan konfigurasi lain dalam fail kekal seperti asal. Mengedit fail itu secara manual juga boleh mendayakan plugin, tetapi migrasi dan panggil balik kitaran hayat akan dilangkau.

## Apa yang dilakukan oleh enable

1. Menyemak `requires`: versi Nomen, sambungan PHP, dan kebergantungan dalam `requires.plugins` mesti sudah didayakan.
1. Menjalankan `plugins/<slug>/database/migrations/*.sql`.
1. Pada pendayaan pertama, panggil `lifecycle.install` daripada manifes, kemudian panggil `lifecycle.enable`.
1. Menulis slug ke dalam `config/plugins.php`.
1. Mencatat versi pemasangan dan masa dalam `config/plugins/state.json`.

Jika mana-mana langkah gagal, proses dihentikan dan `enabled` tidak akan ditulis. Jika migrasi gagal, ralat SQL akan dicetak seperti asal; betulkan SQL dahulu kemudian cuba semula.

## Apa yang dilakukan oleh disable

Panggil `lifecycle.disable`, kemudian keluarkan slug daripada `enabled`. **Data dan tetapan semuanya dikekalkan**; `enable` semula tidak akan menjalankan `install` sekali lagi (nombor versi masih ada dalam `state.json`).

## Apa yang dilakukan oleh uninstall

Mesti `disable` dahulu, jika tidak arahan akan ditolak. Panggil `lifecycle.uninstall($purge)`. Arahan ini **tidak memadam direktori plugin**; direktori kod dipadam sendiri oleh anda (atau dibersihkan melalui proses penggelaran/pembungkusan):

- Secara lalai hanya kod plugin dipadam; `config/plugins/<slug>.json` dan `<slug>.settings.json` kedua-duanya dikekalkan.
- Hanya dengan menambah `--purge` kedua-dua fail konfigurasi tapak ini dipadam, dan rekodnya dikeluarkan daripada `state.json`.
- **Jadual data tidak akan pernah dipadam secara automatik.** Satu pelaksanaan tersilap tidak sepatutnya membawa pergi data bertahun-tahun; untuk membersihkan jadual, tulis SQL sendiri.

## Apa yang dilakukan oleh upgrade

Bandingkan satu per satu versi yang dicatat dalam `state.json` dengan `version` dalam `plugin.json`:

1. Hanya diproses jika versi lebih tinggi; penurunan versi dan versi yang sama dilangkau.
1. Menjalankan migrasi yang baru ditambah.
1. Panggil `lifecycle.upgrade($from, $to)`.
1. Kemas kini `state.json` dan cetuskan `plugin.upgraded`.

Tanpa slug, semua plugin yang didayakan akan dinaik taraf. Kemas kini automatik teras turut menjalankan migrasi plugin, tetapi tidak memanggil panggil balik `lifecycle.upgrade`; apabila plugin perlu memindahkan data antara versinya sendiri, jalankan `php bin/nomen plugins upgrade` sekali lagi selepas kemas kini.

## Fail keadaan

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

Fail ini mengikuti tapak, bukan dalam direktori plugin; plugin tidak akan kehilangannya walaupun ditimpa atau dipasang semula. Memadam fail ini sama dengan "melupakan apa yang telah dipasang"; pada `enable` berikutnya, `install` akan dijalankan semula.

## Cangkuk kitaran hayat

Tindakan seperti mendayakan/nyahdayakan juga merupakan peristiwa kepada dunia luar; plugin lain boleh bertindak mengikutinya:

| Cangkuk | Bila | Parameter |
| --- | --- | --- |
| `plugin.installed` | Selepas pendayaan pertama, selepas panggil balik `install` | `slug, manifest` |
| `plugin.enabled` | Pendayaan selesai, `enabled` telah ditulis semula | `slug, manifest, firstTime` |
| `plugin.disabled` | Nyahdaya selesai | `slug, manifest` |
| `plugin.uninstalled` | Selepas nyahpasang | `slug, purge` |
| `plugin.upgraded` | Naik taraf versi selesai | `slug, from, to, manifest` |

Perhatian semasa menulis panggil balik: cangkuk ini hanya dicetuskan dalam baris arahan (atau operasi latar belakang yang akan disambungkan kemudian); jangan andaikan ada pengguna yang log masuk.

## Guling balik

- Pendayaan merosakkan sesuatu: jalankan `php bin/nomen plugins disable <slug>`, atau timpa semula dengan `plugins.php.bak`.
- Migrasi merosakkan sesuatu: fail migrasi sudah direkodkan dalam jadual `plugin_migrations`, jadi mengubah SQL tidak akan menjalankannya semula. Guling balik struktur jadual secara manual dahulu, kemudian padam baris yang sepadan dalam `plugin_migrations` dan jalankan `enable` semula.
- Naik taraf merosakkan sesuatu: tukar semula ke direktori plugin versi lama, ubah `installed_version` dalam `state.json` kembali ke nombor versi lama, kemudian jalankan `plugins upgrade` sekali lagi (ia akan dilangkau terus jika versi lama tiada migrasi yang sepadan).
