<h1>Hook</h1>

Hook adalah titik masuk yang sengaja dibuka oleh inti, ada dua jenis: `run` berarti «sesuatu terjadi, beri tahu saja», `filter` berarti «nilai ini masih bisa Anda ubah».

**Keputusan «boleh lewat atau tidak» untuk verifikasi kata sandi, verifikasi dua langkah, tinjauan pemulihan, dan semacamnya tetap di tangan inti**; plugin tidak bisa meloloskan pengguna tanpa verifikasi. Jika perlu memutuskan «login kali ini dicegat dulu atau tidak» berdasarkan IP, perangkat, dan skor risiko, gunakan `auth.login.pre` / `auth.register.pre`: keduanya hanya bisa mengizinkan, menolak, atau meminta satu verifikasi manusia tambahan; tidak mendapat kata sandi, dan tidak bisa melewati faktor kedua.

## Dua makna

|  | Yang bisa didapat callback | Yang dikembalikan callback | Siapa yang terpengaruh |
| --- | --- | --- | --- |
| `run` | Parameter event | `null` / `true` lanjut, `false` hentikan | Hanya memengaruhi callback berikutnya |
| `filter` | Nilai saat ini + parameter konteks | `null` tidak mengubah, nilai lain menggantikan | Hasil yang diterima inti |

Callback `run` **hanya bisa mengembalikan `null`, `true`, atau `false`**. Mengembalikan nilai lain seperti array, string, dan semacamnya akan melempar `UnexpectedValueException` dan seluruh permintaan jadi 500 — ini jebakan yang paling mudah kena; menulis seperti `return $this->log(...)` itu salah.

Event `run` secara bawaan bisa dihentikan (callback pertama yang mengembalikan `false` menghentikan semua callback setelahnya). Di event yang dideklarasikan `abortable: false`, mengembalikan `false` akan langsung melempar `RuntimeException`.

## Mendaftarkan di manifes

Tiga cara penulisan, prioritas bawaan 10; semakin kecil angkanya, semakin dulu dijalankan:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

Bisa juga ditulis di dalam kode (di `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

Yang bisa diungkapkan di manifes tidak perlu ditulis di kode: registrasi di dalam kode lebih sulit ditemukan; saat menelusuri masalah harus memeriksa dua tempat.

## Melepas dan mengganti callback orang lain

Antar plugin tidak perlu mengubah kode satu sama lain; siapa yang dimuat belakangan bisa melepas apa yang dipasang pihak lain:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` mengembalikan apakah benar-benar berhasil dilepas. Nama lama yang terdaftar lewat alias (`Hooks::alias()`) ikut terhitung; tidak perlu melepas di dua tempat.

Cara mengganti perilaku inti: pasang implementasi sendiri di `Hooks::EARLY`, lalu `remove()` callback milik inti. Sumber callback inti ditandai `core`; `php bin/nomen hooks` memperlihatkan siapa saja yang terpasang di setiap event.

Konstanta prioritas: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). Angka juga tetap boleh ditulis.

## Menilai konteks di dalam callback

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: jumlah pemicuan dalam permintaan ini, termasuk yang dihentikan.
- `Hooks::doing($event)`: apakah sedang berada di dalam tumpukan callback event ini (berguna saat pemicuan bersarang).
- `Hooks::current()`: nama event yang sedang berjalan; di luar callback mengembalikan `null`.

## all: satu hook untuk melihat semua event

Saat menelusuri masalah, melacak, atau mengumpulkan statistik, tidak perlu memasangnya satu per satu event:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Dipanggil sebelum setiap event dipicu, menerima nama event dan array parameter. **Nilai kembalian selalu diabaikan**, dan tidak bisa menghentikan — kalau mau mengubah nilai, pasang di event spesifik. `all` sendiri tidak memicu `all` lagi, tidak akan rekursif.

## Cara menulis filter

Parameter pertama adalah nilai saat ini; parameter berikutnya adalah konteks:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

Mengembalikan `null` berarti tidak mengubah. Kalau ingin «biar orang lain mengubah dulu, saya yang merapikan terakhir», buat `priority` lebih besar.

**Nilai kembalian `filter` dipakai apa adanya**, jadi saat menyelipkan string ke hook seperti `meta.tags`, `layout.head`, input pengguna di dalamnya harus Anda escape sendiri: `htmlspecialchars()`.

## Beberapa yang umum dipakai

### `auth.notice` / `homepage.sections`: menyelipkan sesuatu ke halaman

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` muncul di bawah header halaman masuk dan halaman pendaftaran, berlaku di dua jalur render (PHP dan Vue), dan merupakan tempat termudah untuk «memasang satu pengumuman». `homepage.sections` berupa array; kembalikan array fragmen HTML, yang akan ditambahkan ke isi beranda bawaan.

### `nav.items`: menambahkan tautan ke navigasi

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

Layout PHP dan kerangka Vue sama-sama memakai hasil ini; tambah sekali, dua-duanya dapat. `href` harus berupa alamat internal situs atau alamat absolut lengkap.

### `user.registered` / `user.login.succeeded`: membuat catatan sendiri

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

Callback `run` yang **tidak mengembalikan nilai** berarti mengembalikan `null`; jangan menulis ekspresi selain `return true;`.

### `meta.tags`: menambahkan tag meta

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Yang diawali `og:` dikeluarkan sebagai `property`, sisanya sebagai `name`. Nilainya di-escape sekali.

### `oauth.authorize.quick`: melewati halaman konfirmasi

Ini hook kebijakan produk; parameter pertama yang diterimanya adalah `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

String yang dikembalikan dikirim ke integrator sebagai parameter `spicallogin`, jadi jangan taruh informasi pengguna di dalamnya. Logika penentuannya harus Anda tulis sendiri dengan jelas; mengembalikan `null` secara bawaan adalah yang paling aman.

Aplikasi yang sudah diotorisasi akan langsung diarahkan (pengguna sebelumnya sudah menyetujui); yang belum diotorisasi akan menampilkan halaman perantara dulu (animasi centang) lalu otomatis mengirim, halaman perantara tidak membawa `spicallogin`, agar integrator tidak memunculkan prompt lagi.

### `oauth.authorize.quick.settings`: pintu masuk pengaturan di halaman perantara

Di halaman perantara ada kalimat «login cepat bisa dimatikan kapan saja di pengaturan»; hook ini menentukan ke mana tautan itu mengarah:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Hanya terpicu saat `oauth.authorize.quick` menyetujui login cepat dan halaman perantara akan dirender. Inti tidak menulis mati alamat halaman pengaturan plugin mana pun.

### `oauth.scopes`: plugin menambahkan scope sendiri

Kembalikan tabel lengkap «scope =\> deskripsi halaman otorisasi». Inti sudah memiliki `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`; plugin cukup menambahkan entrinya sendiri; halaman otorisasi, pendaftaran aplikasi, dan dokumen discovery OIDC semuanya ikut membacanya:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

Scope hanya mengurus «bisa didapat atau tidak»; datanya harus Anda tambahkan sendiri di `userinfo.claims` (`/api/userinfo`) atau `oidc.claims` (id\_token). Sisi aplikasi juga harus mencentang scope ini saat pendaftaran; kalau tidak, scope itu akan dibuang dari permintaan otorisasi.

## Kontrol risiko masuk / pendaftaran: `auth.login.pre` / `auth.register.pre`

Keduanya adalah hook «pencegat»; mengembalikan sebuah array:

| Kunci | Keterangan |
| --- | --- |
| `decision` | `allow` (izinkan), `block` (tolak), `challenge` (minta verifikasi manusia), `degraded` (layanan yang diandalkan tidak tersedia) |
| `message` | Teks jadi yang ditampilkan ke pengguna; jika dikosongkan, inti memakai teks cadangan bawaan |
| `payload` | Hanya digabungkan ke respons gagal AJAX, untuk ditangani sendiri oleh frontend (misalnya memicu proof of work) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` mencakup kata sandi, kode email, dan login pihak ketiga; `auth.register.pre` mencakup halaman pendaftaran inti dan pembuatan akun pertama via pihak ketiga. `context` berisi `identifier`, `accounts` (hanya `id` / `username` / `email`), `ip`, `user_agent`; **tidak ada kata sandi**. Mengembalikan `challenge` akan membuat percobaan berikutnya dari klien ini meminta captcha gambar.

Jika layanan kontrol risiko sendiri tidak tersedia, pilih satu strategi secara jelas: kembalikan `allow` (izinkan) atau `degraded` (tolak dan beri tahu layanan tidak tersedia). Jangan biarkan exception bocor keluar hook — itu akan membuat login semua orang jadi 500.

Untuk mencatat jumlah kegagalan atau melaporkan hasil kontrol risiko, gunakan `auth.login.failed` (`message, userId, context`). Login sukses gunakan `user.login.succeeded`, pendaftaran sukses gunakan `user.registered`.

`auth.page` (`page, context`) terpicu sebelum halaman masuk / pendaftaran / kunci sementara dirender; cocok untuk memasang cookie perangkat, menyiapkan status challenge. Hanya berjalan saat halaman-halaman ini benar-benar dirender, bukan setiap permintaan.

## Intersepsi alur kata sandi / pemulihan: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Ketiga hook ini memakai bentuk keputusan yang sama dengan kontrol risiko login, tetapi **tidak ada `challenge`** — alur kata sandi dan pemulihan tidak punya pintu verifikasi manusia. `decision` hanya bisa `allow` (izinkan), `block` (hentikan operasi ini), `degraded` (layanan yang diandalkan tidak tersedia); `message` adalah teks jadi, `payload` hanya digabungkan ke respons gagal AJAX.

`user.password.change.pre` terpicu sebelum kata sandi ditulis ke hash baru, mencakup empat pintu masuk; bedakan lewat `context.source`: `settings` (ganti kata sandi di halaman pengaturan), `recovery` (ganti kata sandi di alur pemulihan), `email_code` (reset lewat kode email), `admin` (reset oleh admin, sekalian diberi `admin_id` / `admin_username`). `context.new_password` berupa **kata sandi baru dalam teks polos**, cocok untuk membandingkan dengan kata sandi lemah / basis data bocor; plugin harus berhati-hati jangan menuliskannya ke log. Pemeriksaan panjang, konfirmasi kata sandi, dan kata sandi lama dari inti semuanya selesai sebelum ini; plugin mencegat kasus «lolos verifikasi tetapi tidak diizinkan kebijakan».

`recovery.submit.pre` terpicu sebelum pengajuan pemulihan ditulis ke database dan notifikasi dikirim; `context` berisi `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip`, `user_agent`. Jika dicegat, pengguna kembali ke halaman pengajuan dengan isian yang tetap dipertahankan; tidak ada tiket yang dibuat.

`recovery.review.pre` terpicu sebelum admin menyetujui / menolak / mengirim ulang tautan pemulihan; `context.action` berupa `approve` / `reject` / `resend`; selain itu diberi `request` (baris tiket), `user` (baris akun), `admin_id`, `admin_username`, `note`. Cocok untuk kebijakan situs seperti «tiket berisiko tinggi wajib ditinjau dua orang».

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## Verifikasi manusia: `auth.human_check`

Jika situs ingin mengganti captcha aritmetika inti dengan skema seperti PoW atau challenge pihak ketiga, gunakan filter ini:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: apakah kali ini perlu captcha; saat `false`, halaman tidak menampilkan kotak input.
- `verified`: plugin sudah menyelesaikan verifikasi manusia; saat `true`, inti tidak memeriksa captcha lagi.
- `context.page` adalah `login` / `register`; `context.stage` adalah `render` (merender halaman) / `verify` (saat submit).
- Nilai bawaan adalah perilaku asli inti: login ditentukan oleh frekuensi IP, pendaftaran selalu wajib. Mengembalikan non-array atau exception diproses sesuai nilai bawaan.

## SEO dan header respons

### `meta.robots`: mengontrol noindex

Kembalikan array direktif. Layout admin secara bawaan sudah `noindex, nofollow`; halaman lain bisa ditentukan berdasarkan jalur:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

Direktif dirangkai menjadi `<meta name="robots" content="noindex, nofollow">`; array kosong berarti baris ini tidak dikeluarkan. `meta.tags` juga bisa mengubah `robots`, tetapi `meta.robots` lebih eksplisit; saat menentukan berdasarkan jalur, utamakan itu.

### `http.headers`: header respons seperti CSP, HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` adalah `view` / `json` / `redirect`. Array nilai dikirim sebagai beberapa header bernama sama; baris baru di nama header dan nilai akan dibersihkan.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): sebelum HTML seluruh halaman dikeluarkan; cocok untuk menyuntik skrip analitik, mengubah tautan secara seragam.
- `robots.txt` (`body`): kembalikan isi lengkap; bisa menambahkan `Disallow`.
- `sitemap.xml` (`xml`): kembalikan XML lengkap.

## Siklus hidup permintaan

Hook-hook ini tidak mengurus fungsi spesifik; yang diberikan adalah sambungan **permintaan itu sendiri**:

| Hook | Tipe | Parameter | Penggunaan |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | Sebelum pencocokan rute; mengembalikan `false` berarti Anda sudah mengeluarkan respons, tidak akan dicocokkan lagi |
| `route.not_found` | run | `method, path` | Tidak ada rute yang cocok, sebelum 404 seragam; mengembalikan `false` berarti Anda yang menangani |
| `api.request` | filter | `params` | Setelah parameter `/nomen-api` digabung, sebelum validasi; parameter bisa diubah |
| `api.response` | filter | `data` | Sebelum respons normal `/nomen-api` dienkode |

`request.before` cocok untuk halaman pemeliharaan, intersepsi IP, pengalihan seluruh situs; `route.not_found` cocok untuk tautan permanen kustom, pengalihan alamat lama. Saat keduanya mengembalikan `false`, **Anda sendiri yang harus mengirim respons** (`Response::redirect()` / `Response::view()` / `echo` semuanya boleh), kalau tidak pengunjung akan melihat 200 kosong.

## Notifikasi perubahan akun

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`), `user.deleted` (`userId, username, email`) terpicu setelah aksi terkait berhasil. `source` adalah `settings` / `recovery` / `email_code`; pakai itu jika perlu membedakan sumber perubahan kata sandi. Hook avatar memberi nama file, tanpa prefiks `/assets/avatars/`. Hook-hook ini berjalan setelah penulisan ke database; yang menghapus akun berjalan sebelum penghapusan.

## Hook milik plugin sendiri

Plugin juga bisa membuka hook-nya sendiri untuk disambungkan plugin lain. Deklarasikan dulu di `plugin.json`:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

Menulis string sebagai nilai berarti satu kalimat keterangan; menulis objek bisa menyertakan `type` (`run` / `filter`), `args`, `since`.

Aturan:

- Nama hook harus diawali slug plugin ditambah titik (`bookmarks.`); inti akan mencatat satu log untuk nama yang tidak sesuai aturan dan melewatinya.
- Deklarasi hanya pendaftaran; yang benar-benar memicu adalah memanggil `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- Bisa juga didaftarkan lewat kode di dalam `boot`, efeknya sama:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Plugin lain berlangganan seperti hook biasa; tulis di `hooks` manifes atau di `boot`, keduanya boleh.
- `php bin/nomen hooks` mencantumkan katalog hook inti (tipe, parameter), pendengar **saat runtime**, hook apa saja yang dideklarasikan plugin, dan mana yang sudah usang; `php bin/nomen hooks bookmarks.saved` memperlihatkan tipe, parameter, dan pendengar satu hook. Katalog inti disediakan `src/HookCatalog.php`, docgen membuatnya dari `hooks.json`, dan CI memeriksa apakah sudah kedaluwarsa.

### Ganti nama dan usang: `Hooks::alias()`

Saat nama hook perlu diganti, jangan langsung hapus nama lama — plugin lama akan diam-diam tidak berfungsi. Tambahkan satu alias:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Berlaku dua arah: saat nama baru dipicu, pendengar lama tetap berjalan; saat nama lama dipicu, pendengar baru juga ikut berjalan; pemakaian pertama nama lama akan menulis satu peringatan usang ke `error_log`. **Parameter harus tetap kompatibel** — alias hanya mengganti nama, bukan urutan dan makna parameter.

## Semua hook

Daftar lengkap yang dikelompokkan per domain (tipe, parameter, waktu, file pemicu) ada di [Referensi hook](../hooks/index.nomen). Itu dibuat otomatis; jika hook dihapus dari kode tetapi dokumen tidak mengikutinya, CI akan melaporkan error.

## Debugging

Pertama pastikan plugin sudah dimuat:

```bash
php bin/nomen plugins list
```

Lalu periksa apakah hook sudah terdaftar. Cara tercepat: tulis sementara di baris pertama callback Anda sendiri:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` menulis ke log error server, tidak muncul di halaman. Setelah selesai debug, ingat hapus.

Jika hook tidak berefek di halaman yang dirender Vue, bedakan dulu jalur render mana: `auth.notice` berjalan di dua jalur; kelompok `admin.*` hanya memengaruhi data yang dikembalikan `/api/admin/*`; cache halaman atau status frontend bisa membuat Anda mengira tidak berefek.
