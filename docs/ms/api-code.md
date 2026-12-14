<h1>Log masuk dengan kod API</h1>

Log masuk dengan kod API ialah pemalam sertaan (`plugins/api-code/`), **tidak diaktifkan secara lalai**. Ia mendaftarkan kaedah log masuk baharu: pengguna mengikat pengecam (nombor telefon, e-mel, atau apa sahaja yang boleh dicapai oleh API anda); semasa log masuk, tapak menghantar kod pengesahan melalui titik akhir HTTP yang anda konfigurasikan. Masukkan kod dan anda log masuk. Gerbang SMS, perkhidmatan penghantaran e-mel melalui API, dan webhook yang dihoskan sendiri semuanya berfungsi.

## Mengaktifkan

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

Jika pemalam dipasang tetapi tiada titik akhir penghantaran dikonfigurasikan, kaedah ini **tidak akan muncul** pada halaman log masuk; ia hanya menduduki satu halaman `/api-code`. Konfigurasi ditulis dalam `config/plugins/api-code.json`:

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "你的密钥" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "短信验证码",
    "base_path": "/api-code"
}
```

| Kunci | Penerangan |
| --- | --- |
| `url` | **Wajib**. Kaedah ini hanya muncul pada halaman log masuk jika tidak kosong; mengosongkannya menutupnya |
| `method` | `POST` (lalai) atau `GET`. Dalam mod GET, letakkan sendiri `{{identifier}}` / `{{code}}` ke dalam URL; nilai akan dikodkan URL |
| `headers` | dihantar seadanya; tulis kunci rahsia di sini, jangan commit ke dalam repositori |
| `body` | templat badan POST; `{{identifier}}` dan `{{code}}` diganti seadanya; Content-Type diisytiharkan oleh anda dalam headers |
| `timeout` | saat, 1–15, lalai 5 |
| `label` | nama yang dipaparkan pada halaman log masuk, lalai daripada kamus "Kod pengesahan API" |
| `base_path` | alamat halaman pemalam, lalai `/api-code`; juga boleh diubah dalam "Titik pasang" pada panel admin |

Tindak balas 2xx daripada antara muka dikira sebagai penghantaran berjaya; pemalam tidak menghurai badan tindak balas gerbang. **API pembekal awan dengan tandatangan permintaan** (SMS bertanda HMAC daripada Alibaba Cloud atau Tencent Cloud, seumpamanya) tidak sesuai dengan templat umum ini — letakkan sahaja perkhidmatan pemajuan anda sendiri di hadapannya.

## Mengikat

Selepas log masuk, pengguna melawati `/api-code`: tambah pengecam → terima kod dan sahkan → pengikatan berjaya. Pengikatan itu sendiri juga perlu melalui satu kod pengesahan, jadi hanya pengecam yang benar-benar boleh dicapai akan diikat. Setiap akaun boleh mengikat paling banyak 5; yang pertama secara automatik menjadi pengecam utama; pengecam utama boleh ditukar, dan selepas dipadam, yang tertua yang tinggal mengambil alih secara automatik.

Satu pengecam unik di peringkat global dan menunjuk kepada tepat satu akaun — semasa log masuk tiada kekaburan "pilih akaun".

## Log masuk

Halaman log masuk memaparkan pilihan "Kod pengesahan API" (atau nama yang anda konfigurasikan). Selepas memasukinya: masukkan pengecam → terima kod → masukkan kod → log masuk. Aliran sama dengan log masuk kod e-mel: pengesahan dua langkah dikenakan apabila perlu, dan akaun yang belum diaktifkan tetap masuk ke halaman pengaktifan.

## Tingkah laku keselamatan

- Kod hanya disimpan sebagai hash, sah selama 10 minit, dan terbatal selepas 5 percubaan salah; penghantaran semula menggantikan kod lama.
- Had penghantaran: satu setiap pengecam setiap 60 saat, 10 setiap IP setiap jam (bergantung pada Redis; jika Redis tidak tersedia, permintaan dibenarkan, selaras dengan dasar teras).
- Halaman log masuk tidak membezakan "pengecam wujud atau tidak"; pengecam yang belum diikat juga menerima mesej "dihantar" yang sama, mengelakkan enumerasi akaun.
- Penghantaran yang gagal hanya ditulis ke log; status gerbang tidak pernah didedahkan dalam antara muka.

## License

Apache-2.0; lihat [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) dalam repositori pemalam.
