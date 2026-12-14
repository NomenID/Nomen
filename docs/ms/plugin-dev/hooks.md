<h1>Cangkuk</h1>

Cangkuk ialah celah yang sengaja dibuka oleh teras, dalam dua jenis: `run` bermaksud “peristiwa telah berlaku, maklumkan sahaja”, manakala `filter` bermaksud “nilai ini masih boleh anda ubah”.

**Keputusan “boleh lulus atau tidak” bagi semakan kata laluan, pengesahan dua langkah dan semakan pemulihan kekal di tangan teras**; pemalam tidak boleh membenarkan pengguna lulus tanpa pengesahan. Apabila perlu memutuskan “patutkah log masuk ini disekat dahulu” berdasarkan IP, peranti atau skor risiko, gunakan `auth.login.pre` / `auth.register.pre`: ia hanya boleh membenarkan, menolak, atau meminta satu pengesahan manusia tambahan; ia tidak menerima kata laluan dan tidak boleh memintas faktor kedua.

## Dua jenis semantik

|  | Yang diterima panggil balik | Yang dipulangkan panggil balik | Siapa yang terjejas |
| --- | --- | --- | --- |
| `run` | Parameter peristiwa | `null` / `true` teruskan, `false` hentikan | Hanya panggil balik berikutnya |
| `filter` | Nilai semasa + parameter konteks | `null` tidak ubah, nilai lain ganti | Hasil yang diterima teras |

Panggil balik `run` **hanya boleh memulangkan `null`, `true` atau `false`**. Memulangkan nilai lain seperti tatasusunan atau rentetan akan melemparkan `UnexpectedValueException` dan keseluruhan permintaan menjadi 500 — ini ialah perangkap yang paling mudah dipijak; menulis `return $this->log(...)` ialah contoh yang salah.

Peristiwa `run` boleh dihentikan secara lalai (panggil balik pertama yang memulangkan `false` memberhentikan semua panggil balik selepasnya). Dalam peristiwa yang diisytiharkan sebagai `abortable: false`, memulangkan `false` akan terus melemparkan `RuntimeException`.

## Mendaftar dalam manifest

Ada tiga cara menulis; keutamaan lalai ialah 10, semakin kecil nombor, semakin dahulu ia dijalankan:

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

Boleh juga ditulis dalam kod (dalam `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

Apa yang boleh diungkapkan dalam manifest tidak perlu ditulis dalam kod: pendaftaran dalam kod lebih sukar ditemui, semasa menyiasat anda perlu memeriksa dua tempat.

## Menanggalkan dan menggantikan panggil balik pemalam lain

Pemalam tidak perlu mengubah kod pemalam lain; sesiapa yang dimuatkan kemudian boleh menanggalkan apa yang dipasang pihak lain:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` memulangkan sama ada ia benar-benar menanggalkannya. Nama lama yang didaftarkan melalui alias (`Hooks::alias()`) turut diambil kira, jadi tidak perlu menanggalkan kedua-dua tempat.

Menggantikan tingkah laku teras bermakna memasang implementasi sendiri pada `Hooks::EARLY`, kemudian menanggalkan panggil balik teras itu dengan `remove()`. Sumber panggil balik teras ditanda sebagai `core`; `php bin/nomen hooks` menunjukkan siapa yang ada pada setiap peristiwa.

Pemalar keutamaan: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). Nombor juga boleh ditulis terus.

## Menilai konteks dalam panggil balik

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

- `Hooks::did($event)`: bilangan kali ia dicetuskan dalam permintaan semasa, termasuk cetusan yang dihentikan.
- `Hooks::doing($event)`: sama ada anda berada dalam timbunan panggil balik peristiwa ini (berguna semasa pencetusan bersarang).
- `Hooks::current()`: nama peristiwa yang sedang dilaksanakan; di luar panggil balik ia memulangkan `null`.

## all: cangkuk yang melihat semua peristiwa

Semasa menyahpepijat, membuat instrumentasi atau mengumpul statistik, tidak perlu memasang satu per satu pada setiap peristiwa:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Ia dipanggil sebelum setiap peristiwa dicetuskan, menerima nama peristiwa dan tatasusunan parameter. **Nilai pulangan sentiasa diabaikan** dan ia juga tidak boleh menghentikan — untuk mengubah nilai, pasang pada peristiwa khusus. `all` sendiri tidak mencetuskan `all` lagi, jadi tiada rekursi.

## Cara menulis filter

Parameter pertama ialah nilai semasa, parameter berikutnya ialah konteks:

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

Memulangkan `null` bermaksud tidak mengubah. Jika mahu “orang lain mengubah dahulu, saya kemas terakhir”, tulis `priority` lebih besar.

**Nilai pulangan `filter` akan digunakan seadanya**. Jadi apabila memasukkan rentetan ke dalam cangkuk seperti `meta.tags` atau `layout.head`, input pengguna di dalamnya mesti diescape sendiri: `htmlspecialchars()`.

## Beberapa cangkuk yang biasa digunakan

### `auth.notice` / `homepage.sections`: menyelitkan sesuatu ke dalam halaman

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` berada di bawah pengepala halaman log masuk dan halaman pendaftaran, berkesan pada kedua-dua laluan render PHP dan Vue; ini kedudukan paling mudah untuk “menampal satu notis”. `homepage.sections` ialah tatasusunan; memulangkan tatasusunan serpihan HTML akan menambahkannya pada badan halaman utama lalai.

### `nav.items`: menambah pautan ke navigasi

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

Susun atur PHP dan kerangka Vue berkongsi hasil ini; tambah sekali sahaja, kedua-dua belah mendapatnya. `href` mestilah alamat dalam laman atau alamat mutlak yang lengkap.

### `user.registered` / `user.login.succeeded`: simpan rekod anda sendiri

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

Panggil balik `run` yang **tiada nilai pulangan** bermaksud memulangkan `null`; jangan tulis ungkapan selain `return true`.

### `meta.tags`: menambah tag meta

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Yang bermula dengan `og:` dikeluarkan sebagai `property`, yang lain sebagai `name`. Nilai diescape sekali.

### `oauth.authorize.quick`: melangkau halaman pengesahan

Ini cangkuk dasar produk; parameter pertama yang diterima ialah `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

Rentetan yang dipulangkan akan dihantar kepada pihak penyambung sebagai parameter `spicallogin`, jadi jangan letakkan maklumat pengguna di dalamnya. Logik penilaian mesti ditulis sendiri dengan jelas, memulangkan `null` secara lalai ialah pilihan paling selamat.

Aplikasi yang telah diberi kebenaran akan terus dialihkan (pengguna pernah mengklik persetujuan); aplikasi yang belum diberi kebenaran akan memaparkan halaman perantaraan (animasi tanda semak) dahulu, kemudian menyerah secara automatik; halaman perantaraan tidak membawa `spicallogin`, supaya pihak penyambung tidak memaparkan peringatan sekali lagi.

### `oauth.authorize.quick.settings`: pintu masuk tetapan pada halaman perantaraan

Halaman perantaraan memaparkan ayat “anda boleh mematikan log masuk pantas dalam tetapan pada bila-bila masa”; cangkuk ini menentukan ke mana pautan itu menunjuk:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Ia hanya dicetuskan apabila `oauth.authorize.quick` meluluskan log masuk pantas dan halaman perantaraan perlu dirender. Teras tidak menulis mati alamat halaman tetapan mana-mana pemalam.

### `oauth.scopes`: pemalam menambah scope sendiri

Memulangkan jadual lengkap “scope =\> penerangan pada halaman kebenaran”. Teras sudah terbina dalam `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`; pemalam hanya perlu menambah entri sendiri. Halaman kebenaran, pendaftaran aplikasi dan dokumen penemuan OIDC akan membacanya bersama:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

scope hanya mengurus “sama ada ia boleh diperoleh”; data mesti ditambah sendiri dalam `userinfo.claims` (`/api/userinfo`) atau `oidc.claims` (id\_token). Pihak aplikasi juga perlu menandakan scope ini semasa mendaftar; jika tidak, ia akan dibuang daripada permintaan kebenaran.

## Kawalan risiko log masuk / pendaftaran: `auth.login.pre` / `auth.register.pre`

Kedua-duanya ialah cangkuk “sekat dahulu”; ia memulangkan satu tatasusunan:

| Kekunci | Penerangan |
| --- | --- |
| `decision` | `allow` (benarkan), `block` (tolak), `challenge` (minta pengesahan manusia), `degraded` (perkhidmatan bergantung tidak tersedia) |
| `message` | Teks siap yang dipaparkan kepada pengguna; jika dibiarkan kosong, teras menggunakan teks gantian terbina dalam |
| `payload` | Hanya digabung ke dalam respons gagal AJAX, untuk dikendalikan sendiri oleh bahagian hadapan (cth. mencetuskan bukti kerja) |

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

`auth.login.pre` meliputi kata laluan, kod pengesahan e-mel dan log masuk pihak ketiga; `auth.register.pre` meliputi halaman pendaftaran teras dan penciptaan akaun pertama pihak ketiga. `context` menyediakan `identifier`, `accounts` (hanya `id` / `username` / `email`), `ip` dan `user_agent`; **tiada kata laluan**. Memulangkan `challenge` akan menyebabkan percubaan seterusnya pada klien ini meminta CAPTCHA imej.

Apabila perkhidmatan kawalan risiko sendiri tidak tersedia, pilih satu strategi dengan jelas: pulangkan `allow` (benarkan) atau `degraded` (tolak dan maklumkan perkhidmatan tidak tersedia). Jangan biarkan pengecualian terkeluar dari cangkuk — itu akan menjadikan log masuk semua orang 500.

Untuk merekod bilangan kegagalan dan melaporkan hasil kawalan risiko, gunakan `auth.login.failed` (`message, userId, context`). Log masuk berjaya menggunakan `user.login.succeeded`; pendaftaran berjaya menggunakan `user.registered`.

`auth.page` (`page, context`) dicetuskan sebelum halaman log masuk / pendaftaran / kunci sementara dirender; sesuai untuk meletakkan cookie peranti dan menyediakan status cabaran lebih awal. Ia hanya berjalan apabila halaman tersebut benar-benar dirender, bukan pada setiap permintaan.

## Pemintasan aliran kata laluan / pemulihan: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Ketiga-tiga cangkuk ini menggunakan bentuk keputusan yang sama seperti kawalan risiko log masuk, tetapi **tiada `challenge`** — aliran kata laluan dan pemulihan tidak mempunyai pintu masuk pengesahan manusia. `decision` hanya boleh menjadi `allow` (benarkan), `block` (hentikan operasi ini) atau `degraded` (perkhidmatan bergantung tidak tersedia); `message` ialah teks siap dan `payload` hanya digabung ke dalam respons gagal AJAX.

`user.password.change.pre` dicetuskan sebelum kata laluan ditulis ke hash baharu, meliputi empat pintu masuk; bezakan dengan `context.source`: `settings` (tukar kata laluan pada halaman tetapan), `recovery` (tukar kata laluan dalam aliran pemulihan), `email_code` (set semula dengan kod pengesahan e-mel), `admin` (set semula pentadbir, dengan `admin_id` / `admin_username` tambahan). `context.new_password` ialah **kata laluan baharu dalam teks biasa**, sesuai untuk semakan kata laluan lemah / pangkalan data bocor; pemalam sendiri perlu berhati-hati supaya tidak menulisnya ke log. Semakan panjang, pengesahan kata laluan dan semakan kata laluan lama semuanya selesai sebelum ini; yang disekat pemalam ialah kes “lulus semakan tetapi tidak dibenarkan dasar”.

`recovery.submit.pre` dicetuskan sebelum rayuan pemulihan ditulis ke pangkalan data dan pemberitahuan dihantar; `context` mengandungi `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip` dan `user_agent`. Jika disekat, anda kembali ke halaman rayuan dengan kandungan yang diisi kekal, dan tiada tiket dihasilkan.

`recovery.review.pre` dicetuskan sebelum pentadbir meluluskan / menolak / menghantar semula pautan pemulihan; `context.action` ialah `approve` / `reject` / `resend`, dan ia turut memberikan `request` (baris tiket), `user` (baris akaun), `admin_id`, `admin_username` dan `note`. Sesuai untuk dasar laman seperti “tiket berisiko tinggi mesti disemak oleh dua orang”.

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

## Pengesahan manusia: `auth.human_check`

Jika laman ingin menggunakan PoW, cabaran pihak ketiga atau seumpamanya sebagai ganti CAPTCHA aritmetik teras, gunakan filter ini:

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

- `required`: sama ada CAPTCHA diperlukan kali ini; apabila `false`, halaman tidak memaparkan kotak input.
- `verified`: pemalam telah melengkapkan pengesahan manusia; apabila `true`, teras tidak lagi mengesahkan CAPTCHA.
- `context.page` ialah `login` / `register`; `context.stage` ialah `render` (render halaman) / `verify` (semasa penyerahan).
- Nilai lalai ialah tingkah laku asal teras: log masuk diputuskan mengikut kekerapan IP, pendaftaran sentiasa dikehendaki. Memulangkan bukan tatasusunan atau melemparkan pengecualian semuanya dikendalikan mengikut nilai lalai.

## SEO dan pengepala respons

### `meta.robots`: mengawal noindex

Memulangkan tatasusunan arahan. Susun atur pentadbir sudah menjadi `noindex, nofollow` secara lalai; halaman lain boleh diputuskan mengikut laluan:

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

Arahan akan dipasang menjadi `<meta name="robots" content="noindex, nofollow">`; tatasusunan kosong bermakna baris ini tidak dikeluarkan. `meta.tags` juga boleh mengubah `robots`, tetapi `meta.robots` lebih jelas; gunakannya dahulu apabila menilai mengikut laluan.

### `http.headers`: pengepala respons seperti CSP, HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` ialah `view` / `json` / `redirect`. Tatasusunan nilai dihantar sebagai beberapa pengepala dengan nama yang sama; baris baharu dalam nama dan nilai pengepala akan dibuang.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): sebelum HTML seluruh halaman dikeluarkan; sesuai untuk menyuntik skrip analitik atau mengubah pautan secara pukal.
- `robots.txt` (`body`): memulangkan seluruh kandungan; boleh menambah `Disallow`.
- `sitemap.xml` (`xml`): memulangkan seluruh XML.

## Kitaran hayat permintaan

Cangkuk ini tidak mengurus fungsi khusus; ia menyediakan jahitan bagi **permintaan itu sendiri**:

| Cangkuk | Jenis | Parameter | Kegunaan |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | Sebelum pemadanan laluan; memulangkan `false` bermaksud anda telah mengeluarkan respons, tidak akan dipadankan lagi |
| `route.not_found` | run | `method, path` | Tiada laluan dipadankan, sebelum 404 bersatu; memulangkan `false` bermaksud anda telah mengendalikannya |
| `api.request` | filter | `params` | Selepas parameter `/nomen-api` digabung, sebelum pengesahan; parameter boleh diubah |
| `api.response` | filter | `data` | Sebelum respons normal `/nomen-api` dikodkan |

`request.before` sesuai untuk halaman penyelenggaraan, sekatan IP dan pengalihan seluruh laman; `route.not_found` sesuai untuk pautan kekal tersuai dan pengalihan alamat lama. Apabila kedua-duanya memulangkan `false`, **anda mesti menghantar respons sendiri** (`Response::redirect()` / `Response::view()` / `echo` semuanya boleh); jika tidak, pelawat akan melihat 200 kosong.

## Pemberitahuan perubahan akaun

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`), `user.deleted` (`userId, username, email`) dicetuskan selepas tindakan masing-masing berjaya. `source` ialah `settings` / `recovery` / `email_code`; gunakannya apabila perlu membezakan sumber perubahan kata laluan. Cangkuk avatar memberikan nama fail tanpa awalan `/assets/avatars/`. Cangkuk ini berjalan selepas tulis pangkalan data; yang untuk pemadaman akaun berjalan sebelum pemadaman.

## Cangkuk milik pemalam sendiri

Pemalam juga boleh membuka cangkuk sendiri untuk disambungkan pemalam lain. Mula-mula isytiharkan dalam `plugin.json`:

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

Menulis rentetan sebagai nilai bermakna satu ayat penerangan; menulis objek membolehkan `type` (`run` / `filter`), `args` dan `since` disertakan.

Peraturan:

- Nama cangkuk mesti bermula dengan slug pemalam dan titik (`bookmarks.`); teras akan merekod log untuk nama yang tidak mematuhi peraturan dan melangkaunya.
- Isytihar hanya pendaftaran; pencetusan sebenar tetap memanggil `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- Anda juga boleh mendaftar dengan kod dalam `boot`; kesannya sama:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Pemalam lain melanggan seperti cangkuk biasa, sama ada dalam medan `hooks` manifest atau dalam `boot`.
- `php bin/nomen hooks` menyenaraikan katalog cangkuk teras (jenis, parameter), pendengar **masa jalan**, cangkuk yang diisytiharkan pemalam dan yang sudah usang; `php bin/nomen hooks bookmarks.saved` menunjukkan jenis, parameter dan pendengar satu cangkuk. Katalog teras disediakan oleh `src/HookCatalog.php`; docgen menjananya daripada `hooks.json`, dan CI menyemak sama ada ia sudah lapuk.

### Menamakan semula dan menandakan usang: `Hooks::alias()`

Apabila nama cangkuk perlu diubah, jangan terus memadam nama lama — pemalam lama akan gagal secara senyap. Tambah satu alias:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Kedua-dua arah berfungsi: mencetuskan nama baharu tetap menjalankan pendengar lama, mencetuskan nama lama turut menjalankan pendengar baharu; penggunaan pertama nama lama akan menulis satu peringatan usang ke `error_log`. **Parameter mesti kekal serasi**; alias hanya menukar nama, bukan susunan dan makna parameter.

## Semua cangkuk

Senarai lengkap yang dikumpulkan mengikut domain (jenis, parameter, masa, fail pencetus) ada dalam [Rujukan cangkuk](../hooks/index.nomen). Dokumen itu dijana; apabila cangkuk dipadam dalam kod tetapi dokumentasi tidak dikemas kini, CI akan melaporkan ralat.

## Nyahpepijat

Mula-mula sahkan pemalam telah dimuatkan:

```bash
php bin/nomen plugins list
```

Kemudian semak sama ada cangkuk telah didaftarkan. Cara terpantas ialah menulis buat sementara pada baris pertama panggil balik anda:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` ditulis ke log ralat pelayan dan tidak muncul pada halaman. Ingat untuk memadamkannya selepas selesai menyahpepijat.

Jika cangkuk tidak berkesan pada halaman yang dirender Vue, bezakan dahulu laluan render: `auth.notice` melalui kedua-dua laluan, manakala kumpulan `admin.*` hanya mempengaruhi data yang dipulangkan oleh `/api/admin/*`. Cache halaman atau keadaan bahagian hadapan mungkin membuatkannya kelihatan tidak berkesan.
