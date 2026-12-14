<h1>Pemalam Rasmi</h1>

Enam disertakan dalam pakej keluaran: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` dan `api-code`. Dua lagi (`quick-central-login` dan `site-notice`) tiada dalam pakej; pasang sendiri mengikut keperluan.

Setiap pemalam ialah **repositori sendiri, Apache-2.0**, dengan rentak keluaran sendiri bebas daripada teras. Cara mengaktifkan adalah sama untuk semua: letakkan direktori ke `plugins/`, dan tambah nama ke `enabled` dalam `config/plugins.php`.

| Pemalam | Aktif secara lalai | Fungsinya | Keperluan tambahan |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Ya | Dokumentasi dalam tapak: menulis halaman Markdown dalam tapak | Tiada |
| [open-platform](open-platform.nomen) | Ya | Portal pembangun: membenarkan orang lain mencipta aplikasi OAuth sendiri | Tiada |
| [geoip](geoip.nomen) | Ya | Mencari negara / lokasi mengikut IP | **Anda perlu memasang geoip2 dan mmdb sendiri** |
| [totp-qr](totp-qr.nomen) | Ya | Melukis kod QR pengesahan dua langkah dalam pelayar | Tiada |
| [search](search.nomen) | **Tidak** | Carian dalam tapak | Enjin luaran pilihan |
| [api-code](../api-code.nomen) | **Tidak** | Pengikatan pengecam + log masuk kod melalui titik akhir HTTP | Titik akhir HTTP yang boleh menghantar kod |
| [quick-central-login](quick-central-login.nomen) | Tiada dalam pakej | Log masuk tanpa persetujuan untuk aplikasi pihak pertama | Teras ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | Tiada dalam pakej | Bar notis pada halaman log masuk | Teras ≥ 1.5.0 |

## Memasang yang tiada dalam pakej

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Kemudian tambah ke `enabled` dan jalankan:

```bash
php bin/nomen plugins list      # pastikan ia «aktif», bukan «aktif tetapi gagal dimuat»
```

## Tiga langkah umum menyelesaikan masalah

1. `php bin/nomen plugins list` — adakah ia dimuat, dan syarat apa yang melangkaunya (versi / sambungan PHP).
1. Lihat `error_log`; pemuatan pemalam yang gagal menulis satu baris sebab.
1. Lihat halaman pemalam itu: laluan `mounts` dan slug `specialPages` dalam manifesnya.

Sebab paling biasa dilangkau ialah `requires.Nomen` tidak dipenuhi. Jika pemalam tiba-tiba «tidak bertindak balas» selepas naik taraf teras, periksa ini dahulu.
