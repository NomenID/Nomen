<h1>Kunci Bot</h1>

Kunci terbatas untuk skrip, pekerjaan CI, atau alat AI. Kunci hanya diterbitkan di situs ini; ketika situs sumber daya menerima kunci, ia memverifikasinya kembali ke sini. Situs ini tidak menjalankan operasi sebenarnya atas nama situs sumber daya.

Ini adalah fitur opsional, mati secara bawaan. Cara mengaktifkannya: tambahkan `'botkeys' => true` ke `features` di `config/installed.php`, atau setel `FEATURE_BOTKEYS=1`. Situs yang baru dipasang dapat mencentangnya di langkah «Ekstensi» pada wizard pemasangan.

## Kunci

- Format: `clbk_` ditambah string acak 43 karakter; hanya ditampilkan sekali saat pembuatan, dan hanya hash SHA-256 yang disimpan di basis data.
- Setiap kunci milik satu pengguna dan dapat mencakup beberapa platform sekaligus (situs ini / situs ekosistem); setiap platform membawa kumpulan scope-nya sendiri dan daftar sumber daya yang diizinkan (allowlist) opsional.
- Masa berlaku ditetapkan saat penerbitan dan setelahnya hanya bisa dilihat: per hari (bawaan 30, opsi 1 / 7 / 30 / 90), dengan tanggal akhir tertentu, atau tanpa kedaluwarsa (opsi itu hilang saat konfigurasi situs `ttl.allow_never` mati). Batas atas bawaan adalah 90 hari; `ttl.max_days` dapat dinaikkan hingga 365.
- Kunci kedaluwarsa dicabut otomatis: penjadwal (scheduler) menandai setiap jam kunci yang melewati kedaluwarsanya sebagai `expired`; titik akhir verifikasi memang sudah menolak kunci kedaluwarsa, jadi langkah ini hanya menjaga status daftar tetap akurat.
- Setelah diterbitkan, nama, platform, izin, daftar sumber daya yang diizinkan, dan sakelar «Akses penuh» dapat diubah; kunci yang sudah dicabut atau kedaluwarsa hanya bisa diubah namanya.
- Akses penuh adalah sakelar khusus per kunci: jika aktif, operasi tulis dalam cakupan kunci langsung dieksekusi tanpa persetujuan per operasi (termasuk tindakan destruktif). Baik saat penerbitan maupun penyuntingan, Anda harus membaca peringatan risiko 5 detik; hitung mundurnya hanya ada di frontend.
- Pencabutan berlaku seketika. Setelah dicabut atau kedaluwarsa, Anda dapat «menghapus» kunci di halaman — yang dihapus hanya baris kuncinya; log aktivitas dan catatan persetujuan tetap ada.
- Titik masuk: **Pengaturan → Bot keys** (`/settings/bot`). `/bot` mengalihkan ke alamat baru; halaman persetujuan tetap di `/bot/approvals/{uid}`.

Halaman web penerbitan dan pengelolaan kunci memerlukan `features.botkeys` aktif; agar aplikasi OAuth menerbitkan kunci kepada pengguna, `bot.keys` harus didaftarkan di scope klien aplikasi dan dipetakan ke audience yang sesuai di `clients` dalam `config/botkeys.php` (plugin juga dapat mendaftar melalui hook `bot.clients` — lihat «Titik ekstensi» di bawah). Kunci yang diterbitkan oleh sebuah aplikasi hanya bisa berada di platform aplikasi itu sendiri, dan pengguna juga tidak dapat memindahkannya ke platform lain dari halaman.

`bot.keys` terdaftar sebagai **berisiko tinggi** di halaman otorisasi: tidak dicentang secara bawaan, dan mencentangnya memerlukan satu konfirmasi lagi sebelum mengirim. Tingkat risiko ada di [OpenID Connect](oidc.nomen), bagian «scope dan risiko». Di situs dengan plugin login cepat, aplikasi pihak pertama melewati seluruh halaman konfirmasi, jadi pengguna tidak pernah melihat pemberitahuan ini.

## Cara pengguna menggunakannya

Buka **Pengaturan → Bot keys**, isi nama, centang platform, pilih di setiap platform izin menurut «sumber daya → tingkat» (tidak ada / baca / tulis, tulis mencakup baca), centang daftar situs yang diizinkan jika perlu, lalu pilih masa berlaku. Agar operasi tulis kunci ini bebas persetujuan, aktifkan «Izinkan akses penuh» dan konfirmasi setelah membaca peringatan 5 detik. Kunci hanya ditampilkan sekali.

Di bawah tabel izin setiap platform ada baris tetap, «Konten yang dibuat oleh BotKey ini», selalu dicentang dan tidak bisa dicopot. Baris itu hanya memperluas sumber daya yang dapat dijangkau kunci ini, tanpa memberi izin tambahan: jika hanya baca yang dipilih, bahkan buatan Anda sendiri hanya bisa dibaca; dengan izin tulis, buatan Anda sendiri tidak dibatasi oleh daftar situs yang diizinkan.

Daftar menampilkan untuk setiap kunci status (aktif / kedaluwarsa / dicabut), platform, ringkasan izin, waktu pembuatan, waktu kedaluwarsa, dan waktu penggunaan terakhir. Kunci aktif dapat disunting atau dicabut; kunci kedaluwarsa dan dicabut dapat dihapus.

Secara bawaan, panggilan tulis bot tidak langsung dieksekusi: bot menerima `202` dan alamat persetujuan, pengguna meninjau ringkasan di `/bot/approvals/{uid}` lalu menyetujui, kemudian server mengeksekusi masukan tersimpan dan bot menanyakan hasilnya. Dengan akses penuh pada kunci, langkah ini dilewati.

Persetujuan menuntut orang tersebut mengonfirmasi identitasnya: dengan 2FA aktif, ia harus telah terverifikasi dalam 10 menit terakhir; tanpa itu, ia harus masuk kembali dalam 10 menit terakhir.

## Contoh scope situs ini

Inti hanya menyertakan satu kumpulan «operasi situs ini» — tanpa bisnis situs pihak ketiga:

| Scope | Grup sumber daya | Tingkat | Yang dapat dilakukannya |
| --- | --- | --- | --- |
| `site.authorizations.read` | Aplikasi yang diotorisasi | Baca | Mencantumkan aplikasi yang telah diotorisasi pengguna saat ini |
| `site.authorizations.revoke` | Aplikasi yang diotorisasi | Tulis | Mencabut otorisasi dan token sebuah aplikasi |
| `site.apps.read` | Aplikasi pengembang | Baca | Mencantumkan aplikasi platform terbuka milik Anda |
| `site.apps.write` | Aplikasi pengembang | Tulis | Membuat / mengubah / menghapus aplikasi platform terbuka milik Anda |

Setiap tulis melalui persetujuan: bot memanggil `POST /bot-api/v1/actions`, mendapat `202` dan alamat persetujuan; setelah pengguna menyetujui, server mengeksekusi masukan tersimpan dan bot menanyakan `GET /bot-api/v1/operations/{uid}`.

Aplikasi platform terbuka yang dibuat melalui sebuah kunci mencatat uid kunci di `oauth_clients.created_by_bot_key`; dalam respons `apps.list`, `owned_by_key` menandai aplikasi mana yang dibuat oleh kunci ini sendiri.

## Titik ekstensi

Inti menyediakan hook untuk keempat hal — platform, izin, sumber daya, persetujuan — sehingga plugin tidak perlu menyentuh kode inti:

| Hook | Jenis | Kegunaan |
| --- | --- | --- |
| `bot.scopes` | filter | Menambahkan audience / scope untuk platform ekosistem, atau mengubah label / risk / group |
| `bot.clients` | filter | Menambahkan pemetaan «klien OAuth → platform yang dapat menerbitkan» tanpa menyentuh konfigurasi situs |
| `bot.resources` | filter | Mengambil alih daftar sumber daya sebuah platform; hanya kembalian `null` yang jatuh ke provider di konfigurasi |
| `bot.resource.allowed` | filter | Memvalidasi jenis sumber daya selain `sites` (proyek / repositori / kanal) |
| `bot.key.create` | filter | Memeriksa / mengubah `plan` sebelum pembuatan (nama, platform, masa berlaku, `full_access`), atau melempar pengecualian untuk menolak |
| `bot.action` | filter | Mendaftarkan, mengganti, atau menghapus operasi situs ini |
| `bot.action.approval` | filter | Memutuskan apakah sebuah operasi perlu persetujuan kali ini |
| `bot.approval.ttl` | filter | Menyesuaikan masa berlaku persetujuan (60–3600 detik) |
| `bot.verify` | filter | Mengubah keputusan sebelum respons verifikasi kembali ke situs sumber daya |

Beberapa konvensi:

- **Daftar sumber daya**: nilai awal `bot.resources` adalah `null`. Plugin yang mengembalikan larik mengambil alih (larik kosong berarti platform tidak punya sumber daya yang dapat dipilih dan provider tidak akan diminta); hanya kembalian `null` yang jatuh ke `provider` di `config/botkeys.php`. Platform baru dari plugin hanya perlu `resources.label` di `bot.scopes` agar halaman penerbitan merender blok itu.
- **Sumber daya non-sites**: `bot.resource.allowed` menerima boolean yang dihitung inti dan dapat mengizinkan atau menolak. Situs sumber daya tetap hanya mengirim satu string `resource` saat memanggil `/bot-api/verify`; bagaimana menafsirkannya disepakati antara plugin dan situs sumber daya.
- **Pemeriksaan sebelum pembuatan**: `plan` yang dikembalikan `bot.key.create` divalidasi ulang oleh inti — plugin tidak dapat menggunakannya untuk menambah scope yang tidak ada, melampirkan platform lain ke klien, atau memperpanjang masa berlaku melewati batas situs.
- **Kebijakan persetujuan**: argumen ke-6 `BotActions::register()` dapat berupa `'always'` / `'never'` / callback. Bawaan mengikuti risiko (baca langsung dieksekusi; tulis dan tindakan destruktif perlu persetujuan). `bot.action.approval` adalah gerbang terakhir — kembalian `false` membuat tindakan destruktif pun langsung dieksekusi, jadi pikirkan dulu sebelum memasangnya.
- **Akses penuh**: dengan `full_access` pada kunci, persetujuan bawaan dilewati sepenuhnya (termasuk destruktif); plugin tetap dapat mengembalikan `true` dari `bot.action.approval` untuk mengirim sebuah operasi kembali ke persetujuan. Sakelar ini tidak memperluas scope kunci — hanya berhenti bertanya kepada manusia setiap kali.
- **Retensi peristiwa**: penjadwal membersihkan `bot_events` setiap jam menurut `events.retention_days` (bawaan 90 hari; `0` berarti tidak pernah dibersihkan).

## Konfigurasi untuk situs sumber daya

File privat situs, `config/botkeys.php` (tidak ditimpa oleh pembaruan):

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

- Kunci dari `scopes` adalah scope yang dikenali situs sumber daya; situs sumber daya juga memelihara katalog yang sama, dan kedua pihak berpatokan pada respons `/bot-api/scopes?audience=...` situs ini.
- `group` / `level` opsional: jika ditulis, keduanya bergabung menjadi satu baris tabel izin, dengan `level` bernilai `read` atau `write`; jika tidak ditulis, setiap scope mendapat barisnya sendiri — tata letak lama. `own` ditambahkan otomatis oleh inti, tidak perlu dideklarasikan di sini.
- `resources` hanya ditulis untuk audience yang butuh «pemilihan per situs». `provider` adalah titik akhir daftar hanya-baca situs sumber daya; permintaan membawa `X-Bot-Key` (nilainya dari variabel lingkungan yang ditunjuk `provider_key_env`).
- `clients` menentukan aplikasi OAuth mana yang boleh menerbitkan kunci untuk audience mana; klien yang tidak terdaftar tidak pernah mendapat `bot.keys`.

## Titik akhir verifikasi

Situs sumber daya melakukan autentikasi dengan `client_id` / `client_secret` OAuth miliknya sendiri melalui autentikasi Basic:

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

`key.scopes` dan `key.resources` hanya memuat platform pemanggil; `key.uid` adalah dasar bagi situs sumber daya untuk mencatat «kunci mana yang membangun ini», dan `can_manage_own` hanyalah apakah `own` ada di daftar. Kunci tidak valid / kedaluwarsa / dicabut mengembalikan `200` + `{"active": false}`; kredensial klien salah mengembalikan `401`. Baik `sub` maupun `id` adalah subjek terbatas-aplikasi yang dihasilkan per klien pemanggil, konsisten dengan `/api/userinfo`.

## Daftar periksa integrasi situs sumber daya

1. Di admin Nomen / ID, tambahkan `bot.keys` ke klien OAuth situs sumber daya.
1. Definisikan katalog scope di bawah `audiences` dalam `config/botkeys.php`, dan petakan klien ke sebuah audience di `clients`.
1. Situs sumber daya menyimpan `client_id` / `client_secret` hanya di konfigurasi sisi server.
1. Panggil `/bot-api/verify` lebih dulu pada setiap permintaan, dengan scope dan resource.
1. Petakan `user.sub` ke akun lokal situs sumber daya; jika tidak ada akun lokal, minta pengguna masuk sekali.
1. Simpan `key.uid` sebagai pembuat saat membuat sumber daya; saat memutuskan apakah dapat diubah / dihapus, periksa «apakah dibuat oleh kunci ini» di samping `scope_ok`.
1. Antrekan operasi tulis, kembalikan `202` + alamat persetujuan; validasi ulang kunci dan hash muatan sebelum mengeksekusi.
1. Halaman persetujuan menampilkan ringkasan operasi, IP sumber, dan prefiks kunci; wajibkan masuk baru-baru ini sebelum menyetujui.
1. Catat peristiwa, tetapi jangan pernah mencatat kunci mentah.

## Pemecahan masalah

| Gejala | Periksa dulu |
| --- | --- |
| `active:false` | Kunci kedaluwarsa atau dicabut, atau platform ini tidak ada pada kunci |
| `scope_ok:false` | Scope yang diminta tidak ada di izin kunci untuk platform itu |
| `resource_ok:false` | Sumber daya tidak ada di daftar izin yang dicentang saat penerbitan, dan tidak dibuat oleh kunci ini |
| 401 | `client_id` / `client_secret` situs sumber daya salah |
| 503 | Situs sumber daya tidak dapat menjangkau titik akhir verifikasi, atau konfigurasinya sendiri belum lengkap |
| Pengguna tidak cocok | Pengguna belum pernah masuk ke situs sumber daya, atau pemetaan `sub` belum dibuat |
| Status di daftar salah | Penjadwal tidak berjalan: crontab harus memanggil `php bin/nomen schedule run` setiap menit |

## Hook plugin

- `bot.scopes`: menambah atau mengubah audience / scope.
- `bot.clients`: menambah pemetaan klien OAuth → platform.
- `bot.resources`: mengambil alih daftar sumber daya halaman penerbitan; kembalian `null` jatuh ke provider.
- `bot.resource.allowed`: memvalidasi jenis sumber daya selain `sites`.
- `bot.key.create`: memvalidasi / memperketat sebelum pembuatan; dapat menolak dengan melempar pengecualian.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: setelah penerbitan, penyuntingan, pencabutan, atau penghapusan.
- `bot.verify`: dapat mengubah keputusan sebelum respons verifikasi dikembalikan.
- `bot.action`: mendaftarkan atau mengganti operasi situs ini.
- `bot.action.approval`: memutuskan apakah operasi ini perlu persetujuan.
- `bot.approval.ttl`: menyesuaikan masa berlaku persetujuan.
- `bot.approval.decide`: setelah pengguna menyetujui atau menolak.
- `bot.event`: setelah sebuah peristiwa ditulis.

## Batas keamanan

- Kunci mentah muncul tepat satu kali; tidak pernah dicatat di log atau catatan aktivitas.
- BotKey bukan token OAuth; `/api/userinfo`, perubahan kata sandi, 2FA, dan titik akhir admin tidak menerimanya.
- Platform, izin, dan daftar sumber daya yang diizinkan dapat diperketat setelah penerbitan; masa berlaku tidak dapat diperpanjang — terbitkan kunci baru.
- Semua operasi tulis memerlukan persetujuan, dan persetujuan terikat pada hash SHA-256 masukan; menukar konten setelah persetujuan tidak berpengaruh.
- Beri setiap alat AI kunci sendiri, terbitkan dengan scope terkecil dan masa berlaku terpendek, lalu cabut setelah selesai.
