<h1>Kunci Bot</h1>

Kunci terhad untuk skrip, kerja CI atau alat AI. Kunci hanya dikeluarkan di tapak ini; apabila tapak sumber menerima kunci, ia mengesahkannya semula di sini. Tapak ini tidak melaksanakan operasi sebenar bagi pihak tapak sumber.

Ini ialah ciri pilihan, dimatikan secara lalai. Cara mengaktifkannya: tambah `'botkeys' => true` pada `features` dalam `config/installed.php`, atau tetapkan `FEATURE_BOTKEYS=1`. Tapak yang baru dipasang boleh menandakannya pada langkah «Sambungan» dalam wizard pemasangan.

## Kunci

- Format: `clbk_` ditambah rentetan rawak 43 aksara; hanya dipaparkan sekali semasa penciptaan, dan hanya hash SHA-256 yang disimpan dalam pangkalan data.
- Setiap kunci kepunyaan seorang pengguna dan boleh meliputi beberapa platform sekaligus (tapak ini / tapak ekosistem); setiap platform membawa set skop sendiri dan senarai sumber dibenarkan yang pilihan.
- Tempoh sah ditetapkan semasa penerbitan dan selepas itu hanya boleh dilihat: mengikut hari (lalai 30, pilihan 1 / 7 / 30 / 90), dengan tarikh tamat tertentu, atau tanpa tamat (pilihan itu hilang apabila konfigurasi tapak `ttl.allow_never` dimatikan). Had atas lalai ialah 90 hari; `ttl.max_days` boleh dinaikkan sehingga 365.
- Kunci yang tamat tempoh ditarik balik secara automatik: penjadual (scheduler) menandakan setiap jam kunci yang melepasi tempoh tamatnya sebagai `expired`; titik akhir pengesahan memang menolak kunci tamat tempoh, jadi langkah ini hanya memastikan status senarai tepat.
- Selepas penerbitan, nama, platform, kebenaran, senarai sumber dibenarkan dan suis «Akses penuh» boleh diubah; kunci yang sudah ditarik balik atau tamat tempoh hanya boleh diubah namanya.
- Akses penuh ialah suis khusus setiap kunci: apabila dihidupkan, operasi tulis dalam skop kunci dilaksanakan terus, tanpa kelulusan untuk setiap operasi (termasuk tindakan destruktif). Semasa penerbitan dan penyuntingan, anda perlu membaca amaran risiko 5 saat; kiraan detik hanya wujud di frontend.
- Penarikan balik berkuat kuasa serta-merta. Selepas ditarik balik atau tamat tempoh, anda boleh «padam» kunci di halaman — hanya baris kunci yang dipadam; log aktiviti dan rekod kelulusan kekal.
- Titik masuk: **Tetapan → Bot keys** (`/settings/bot`). `/bot` mengalihkan ke alamat baharu; halaman kelulusan masih berada di `/bot/approvals/{uid}`.

Halaman web penerbitan dan pengurusan kunci memerlukan `features.botkeys` dihidupkan; untuk aplikasi OAuth mengeluarkan kunci kepada pengguna, `bot.keys` mesti didaftarkan dalam skop klien aplikasi dan dipetakan kepada audience yang sepadan dalam `clients` di `config/botkeys.php` (plugin juga boleh mendaftar melalui hook `bot.clients` — lihat «Titik sambungan» di bawah). Kunci yang dikeluarkan oleh aplikasi hanya boleh kekal di platform aplikasi itu sendiri, dan pengguna juga tidak boleh memindahkannya ke platform lain dari halaman.

`bot.keys` disenaraikan sebagai **berisiko tinggi** di halaman kebenaran: tidak ditanda secara lalai, dan menandakannya memerlukan satu pengesahan lagi sebelum menghantar. Tahap risiko ada dalam [OpenID Connect](oidc.nomen), di bawah «skop dan risiko». Di tapak yang memasang plugin log masuk pantas, aplikasi pihak pertama melangkau keseluruhan halaman pengesahan, jadi pengguna tidak akan melihat notis ini.

## Cara pengguna menggunakannya

Buka **Tetapan → Bot keys**, isi nama, tandakan platform, pilih dalam setiap platform kebenaran mengikut «sumber → tahap» (tiada / baca / tulis, tulis termasuk baca), tandakan senarai tapak dibenarkan jika perlu, kemudian pilih tempoh sah. Untuk operasi tulis kunci ini dikecualikan daripada kelulusan, hidupkan «Benarkan akses penuh» dan sahkan selepas membaca amaran 5 saat. Kunci hanya dipaparkan sekali.

Di bawah jadual kebenaran setiap platform terdapat baris tetap, «Kandungan yang dicipta oleh BotKey ini», sentiasa ditanda dan tidak boleh dinyah-tanda. Ia hanya meluaskan sumber yang boleh dicapai oleh kunci ini, tanpa memberi kebenaran tambahan: jika hanya baca dipilih, walaupun ciptaan sendiri hanya boleh dibaca; dengan kebenaran tulis, ciptaan sendiri tidak dihadkan oleh senarai tapak dibenarkan.

Senarai memaparkan untuk setiap kunci status (aktif / tamat tempoh / ditarik balik), platform, ringkasan kebenaran, masa ciptaan, masa tamat dan masa penggunaan terakhir. Kunci aktif boleh disunting atau ditarik balik; kunci tamat tempoh dan ditarik balik boleh dipadam.

Secara lalai, panggilan tulis bot tidak dilaksanakan terus: ia menerima `202` dan alamat kelulusan, pengguna menyemak ringkasan di `/bot/approvals/{uid}` lalu meluluskan, kemudian pelayan melaksanakan input yang disimpan dan bot membuat tinjauan (poll) pada hasilnya. Dengan akses penuh pada kunci, langkah ini dilangkau.

Kelulusan memerlukan orang itu mengesahkan identitinya: dengan 2FA dihidupkan, dia mesti telah disahkan dalam 10 minit terakhir; tanpanya, dia mesti telah log masuk semula dalam 10 minit terakhir.

## Contoh skop tapak ini

Teras hanya membekalkan satu set «operasi tapak ini» — tiada perniagaan tapak pihak ketiga:

| Skop | Kumpulan sumber | Tahap | Apa yang boleh dilakukan |
| --- | --- | --- | --- |
| `site.authorizations.read` | Aplikasi dibenarkan | Baca | Menyenaraikan aplikasi yang telah dibenarkan oleh pengguna semasa |
| `site.authorizations.revoke` | Aplikasi dibenarkan | Tulis | Menarik balik kebenaran dan token sesebuah aplikasi |
| `site.apps.read` | Aplikasi pembangun | Baca | Menyenaraikan aplikasi platform terbuka milik sendiri |
| `site.apps.write` | Aplikasi pembangun | Tulis | Mencipta / mengubah / memadam aplikasi platform terbuka milik sendiri |

Setiap tulis melalui kelulusan: bot memanggil `POST /bot-api/v1/actions`, menerima `202` dan alamat kelulusan; selepas pengguna meluluskan, pelayan melaksanakan input yang disimpan dan bot membuat tinjauan pada `GET /bot-api/v1/operations/{uid}`.

Aplikasi platform terbuka yang dicipta melalui kunci merekodkan uid kunci dalam `oauth_clients.created_by_bot_key`; dalam respons `apps.list`, `owned_by_key` menandakan aplikasi mana yang dicipta oleh kunci ini sendiri.

## Titik sambungan

Teras meninggalkan hook untuk keempat-empat perkara — platform, kebenaran, sumber, kelulusan — jadi plugin tidak perlu menyentuh kod teras:

| Hook | Jenis | Kegunaan |
| --- | --- | --- |
| `bot.scopes` | filter | Menambah audience / skop untuk platform ekosistem, atau mengubah label / risk / group |
| `bot.clients` | filter | Menambah pemetaan «klien OAuth → platform boleh terbit» tanpa menyentuh konfigurasi tapak |
| `bot.resources` | filter | Mengambil alih senarai sumber sesebuah platform; hanya pulangan `null` jatuh kepada provider dalam konfigurasi |
| `bot.resource.allowed` | filter | Mengesahkan jenis sumber selain `sites` (projek / repositori / saluran) |
| `bot.key.create` | filter | Memeriksa / mengubah `plan` sebelum penciptaan (nama, platform, tempoh sah, `full_access`), atau membuang pengecualian untuk menolak |
| `bot.action` | filter | Mendaftar, mengganti atau membuang operasi tapak ini |
| `bot.action.approval` | filter | Menentukan sama ada operasi memerlukan kelulusan kali ini |
| `bot.approval.ttl` | filter | Melaraskan tempoh sah kelulusan (60–3600 saat) |
| `bot.verify` | filter | Mengubah keputusan sebelum respons pengesahan kembali kepada tapak sumber |

Beberapa konvensyen:

- **Senarai sumber**: nilai awal `bot.resources` ialah `null`. Plugin yang memulangkan tatasusunan mengambil alih (tatasusunan kosong bermakna platform tiada sumber boleh dipilih dan provider tidak akan diminta); hanya pulangan `null` jatuh kepada `provider` dalam `config/botkeys.php`. Platform baharu plugin hanya perlu `resources.label` dalam `bot.scopes` untuk halaman penerbitan memaparkan blok itu.
- **Sumber bukan sites**: `bot.resource.allowed` menerima boolean yang dikira oleh teras dan boleh membenarkan atau menolak. Tapak sumber tetap hanya menghantar satu rentetan `resource` apabila memanggil `/bot-api/verify`; cara mentafsirkannya dipersetujui antara plugin dan tapak sumber.
- **Pemeriksaan sebelum penciptaan**: `plan` yang dipulangkan oleh `bot.key.create` disahkan semula oleh teras — plugin tidak boleh menggunakannya untuk menambah skop yang tidak wujud, melampirkan platform lain kepada klien, atau memanjangkan tempoh sah melebihi had tapak.
- **Dasar kelulusan**: hujah ke-6 `BotActions::register()` boleh berupa `'always'` / `'never'` / panggil balik (callback). Secara lalai ia mengikut risiko (baca dilaksanakan terus; tulis dan tindakan destruktif memerlukan kelulusan). `bot.action.approval` ialah pintu terakhir — pulangan `false` membolehkan tindakan destruktif pun dilaksanakan terus, jadi fikir dahulu sebelum menyambungkannya.
- **Akses penuh**: dengan `full_access` pada kunci, kelulusan lalai dilangkau sepenuhnya (termasuk destruktif); plugin masih boleh memulangkan `true` daripada `bot.action.approval` untuk menghantar operasi semula kepada kelulusan. Suis ini tidak meluaskan skop kunci — ia hanya berhenti bertanya kepada manusia setiap kali.
- **Pengekalan peristiwa**: penjadual membersihkan `bot_events` setiap jam mengikut `events.retention_days` (lalai 90 hari; `0` bermaksud tidak pernah dibersihkan).

## Konfigurasi untuk tapak sumber

Fail khusus tapak, `config/botkeys.php` (tidak ditimpa oleh naik taraf):

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- Kunci `scopes` ialah skop yang difahami oleh tapak sumber; tapak sumber menyimpan katalog yang sama, dan kedua-dua pihak berpandukan respons `/bot-api/scopes?audience=...` tapak ini.
- `group` / `level` ialah pilihan: jika ditulis, ia bergabung menjadi satu baris jadual kebenaran, dengan `level` sama ada `read` atau `write`; jika tidak ditulis, setiap skop mendapat baris sendiri — susunan lama. `own` ditambah secara automatik oleh teras, tidak perlu diisytiharkan di sini.
- `resources` hanya ditulis untuk audience yang memerlukan «pemilihan mengikut tapak». `provider` ialah titik akhir senarai baca-sahaja tapak sumber; permintaan membawa `X-Bot-Key` (nilainya daripada pemboleh ubah persekitaran yang ditunjuk oleh `provider_key_env`).
- `clients` menentukan aplikasi OAuth mana yang boleh mengeluarkan kunci untuk audience mana; klien yang tidak didaftarkan tidak akan mendapat `bot.keys`.

## Titik akhir pengesahan

Tapak sumber mengesahkan identiti dengan `client_id` / `client_secret` OAuth sendiri melalui autentikasi Basic:

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

Respons:

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` dan `key.resources` hanya mengandungi platform pemanggil; `key.uid` ialah asas untuk tapak sumber merekodkan «kunci mana yang membina ini», dan `can_manage_own` hanyalah sama ada `own` berada dalam senarai. Kunci tidak sah / tamat tempoh / ditarik balik memulangkan `200` + `{"active": false}`; kelayakan klien salah memulangkan `401`. `sub` dan `id` kedua-duanya ialah subjek terhad aplikasi yang dijana bagi setiap klien pemanggil, selaras dengan `/api/userinfo`.

## Senarai semakan integrasi tapak sumber

1. Dalam pentadbiran Nomen / ID, tambah `bot.keys` kepada klien OAuth tapak sumber.
1. Takrifkan katalog skop di bawah `audiences` dalam `config/botkeys.php`, dan petakan klien kepada audience dalam `clients`.
1. Tapak sumber menyimpan `client_id` / `client_secret` hanya dalam konfigurasi sisi pelayan.
1. Panggil `/bot-api/verify` dahulu pada setiap permintaan, dengan skop dan sumber.
1. Petakan `user.sub` kepada akaun setempat tapak sumber; jika tiada akaun setempat, minta pengguna log masuk sekali.
1. Simpan `key.uid` sebagai pencipta semasa mencipta sumber; semasa menentukan sama ada boleh diubah / dipadam, semak «adakah ia dibina oleh kunci ini» di samping `scope_ok`.
1. Masukkan operasi tulis ke dalam baris gilir dan pulangkan `202` + alamat kelulusan; sahkan semula kunci dan hash muatan sebelum melaksanakan.
1. Halaman kelulusan memaparkan ringkasan operasi, IP sumber dan awalan kunci; wajibkan log masuk baru-baru ini sebelum meluluskan.
1. Catat peristiwa, tetapi jangan sekali-kali mencatat kunci mentah.

## Penyelesaian masalah

| Simptom | Periksa dahulu |
| --- | --- |
| `active:false` | Kunci tamat tempoh atau ditarik balik, atau platform ini tiada pada kunci |
| `scope_ok:false` | Skop yang diminta tiada dalam kebenaran kunci untuk platform itu |
| `resource_ok:false` | Sumber tiada dalam senarai dibenarkan yang ditanda semasa penerbitan, dan tidak dicipta oleh kunci ini |
| 401 | `client_id` / `client_secret` tapak sumber salah |
| 503 | Tapak sumber tidak dapat mencapai titik akhir pengesahan, atau konfigurasinya sendiri tidak lengkap |
| Pengguna tidak padan | Pengguna tidak pernah log masuk ke tapak sumber, atau pemetaan `sub` tiada |
| Status senarai salah | Penjadual tidak berjalan: crontab sepatutnya memanggil `php bin/nomen schedule run` setiap minit |

## Hook plugin

- `bot.scopes`: menambah atau mengubah audience / skop.
- `bot.clients`: menambah pemetaan klien OAuth → platform.
- `bot.resources`: mengambil alih senarai sumber halaman penerbitan; pulangan `null` jatuh kepada provider.
- `bot.resource.allowed`: mengesahkan jenis sumber selain `sites`.
- `bot.key.create`: mengesahkan / memperketat sebelum penciptaan; boleh menolak dengan membuang pengecualian.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: selepas penerbitan, penyuntingan, penarikan balik atau pemadaman.
- `bot.verify`: boleh mengubah keputusan sebelum respons pengesahan dipulangkan.
- `bot.action`: mendaftar atau mengganti operasi tapak ini.
- `bot.action.approval`: menentukan sama ada operasi ini memerlukan kelulusan.
- `bot.approval.ttl`: melaraskan tempoh sah kelulusan.
- `bot.approval.decide`: selepas pengguna meluluskan atau menolak.
- `bot.event`: selepas peristiwa dicatat.

## Sempadan keselamatan

- Kunci mentah muncul tepat sekali; ia tidak pernah dicatat dalam log atau rekod aktiviti.
- BotKey bukan token OAuth; `/api/userinfo`, perubahan kata laluan, 2FA dan titik akhir pentadbiran tidak menerimanya.
- Platform, kebenaran dan senarai sumber dibenarkan boleh diperketat selepas penerbitan; tempoh sah tidak boleh dipanjangkan — keluarkan kunci baharu.
- Semua operasi tulis memerlukan kelulusan, dan kelulusan terikat pada hash SHA-256 input; menukar kandungan selepas kelulusan tidak memberi kesan.
- Beri setiap alat AI kunci sendiri, keluarkan dengan skop terkecil dan tempoh sah terpendek, dan tarik balik apabila selesai.
