<h1>Model kebenaran</h1>

Dalam Nomen, «siapa boleh buat apa» ialah sistem **kumpulan + keupayaan**: penentuan hanya bertanya tentang keupayaan, bukan peranan. Sesiapa yang mengelirukan kedua-duanya mudah menyangka «log masuk cukup untuk melihat» atau «halaman pentadbiran boleh diusik sesuka hati oleh pemalam».

Dari tiga sistem rujukan masing-masing diambil satu perkara: penentuan keupayaan cara WordPress (`current_user_can`), pengumpulan kumpulan cara MediaWiki (`$wgGroupPermissions`), dan pengisytiharan pemalam cara Flarum (ekstensi mendaftar ability sendiri).

## Struktur tiga lapisan

| Lapisan | Wujud di mana | Siapa mengubah |
| --- | --- | --- |
| Keupayaan ability | didaftar dalam kod, cth. `users.manage` | teras dan pemalam |
| Kumpulan group | Kumpulan terbina dalam diisytiharkan dalam `config/permissions.php`, kumpulan yang dicipta di panel pentadbir disimpan dalam `permission_groups`; tindihan peraturan ditulis ke jadual `group_rules` | Pemilik tapak |
| Kumpulan pengguna | jadual `user_groups` | halaman butiran pengguna dalam panel pentadbiran / CLI |

Seorang pengguna boleh berada dalam beberapa kumpulan serentak; keupayaan digabungkan. Kumpulan lalai terdapat dalam `config/permissions.php`:

- `*`: kumpulan tersirat, semua peminta (termasuk yang belum log masuk). Jangan letak keupayaan sensitif di sini.
- `user`: kumpulan tersirat; mana-mana akaun yang log masuk dan berstatus normal otomatis berada di dalamnya.
- `administrator`: pentadbir, secara lalai `*` (semua keupayaan, termasuk yang akan didaftarkan pemalam pada masa hadapan).

`users.role` masih ada, tetapi hanya sebagai syot kilat keserasian: penentuan berasaskan kumpulan; `role = 'admin'` pada pangkalan data lama yang belum dijalankan migrasi dianggap berada dalam kumpulan `administrator`. `user:promote` / `user:demote` dan «Memberi status pentadbir» dalam panel pentadbiran mengubah kedua-dua pihak serentak.

## Penentuan

```php
Gate::can('users.manage');
Gate::can('pages.edit', $page);
Gate::allows('logs.view');
Gate::userCan($userId, 'logs.view');
Gate::userCanAny($userId, ['users.view', 'users.manage']); // mana-mana satu keupayaan lulus sudah cukup
```

Peraturannya, mengikut urutan:

1. Semua kumpulan pengguna digabungkan; **jika mana-mana kumpulan menolak keupayaan itu secara eksplisit, ia ditolak**; jika tidak, lulus apabila mana-mana kumpulan membenarkannya.
1. Tiada kumpulan menyebut keupayaan ini → tolak secara lalai.
1. Keupayaan dengan checker berdaftar, selepas lulus penentuan kumpulan, tetap melalui checker («adakah rekod ini milik saya?»).
1. Hook penapis `gate.check` memberikan pemalam satu undi terakhir.

Hasil penentuan dicache setiap permintaan, tidak masuk session: **menukar kumpulan atau peraturan berkuat kuasa serta-merta dalam session semasa**, tanpa log masuk semula.

## Melihat dan privasi

Melihat juga dikira satu kebenaran; baca dan tulis dipisahkan:

| Keupayaan | Apa yang dilihat / apa yang boleh dilakukan |
| --- | --- |
| `users.view` | Senarai pengguna dan maklumat asas |
| `users.view.private` | E-mel, tarikh lahir, negara/wilayah, jantina, IP log masuk / aktif, serta kaedah log masuk, aplikasi dibenarkan, rekod pemulihan, hubungan keluarga |
| `users.manage` | Mencipta akaun, dayakan/lumpuhkan, tetapkan semula kata laluan, suis penghantaran, dasar pengesahan dua faktor |
| `users.groups` | Menukar kumpulan pengguna dan identiti administrator |
| `permissions.manage` | Melihat dan mengubah grid kebenaran serta kumpulan tersuai |

Senarai dan butiran pengguna memerlukan salah satu daripada `users.view`, `users.manage`, atau `users.groups`; tanpa `users.view.private`, pelayan terus membuang medan peribadi dan carian e-mel juga tidak tersedia. Log masih memerlukan `logs.view` secara berasingan; di halaman ringkasan, log, pengguna dalam talian, kesihatan tapak, Redis dan kad statistik dipaparkan mengikut keupayaan masing-masing.

## Middleware laluan

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);
```

Laluan tanpa middleware adalah awam dan boleh diakses secara anonim. Nama middleware yang salah eja akan menghasilkan 500, bukan dibenarkan secara lalai. `can:pages.view|pages.manage` bermaksud mana-mana satu keupayaan lulus sudah cukup.

Endpoint panel pentadbir sendiri dipecahkan mengikut keupayaan: senarai dan butiran pengguna memerlukan `users.view`, `users.manage`, atau `users.groups`; halaman log memerlukan `logs.view`; halaman tetapan memerlukan `settings.manage`; halaman kebenaran memerlukan `permissions.manage`… cangkerang `/admin` hanya memerlukan `admin.access`. Kumpulan `administrator` ialah `*`, jadi pentadbir melihat perkara yang sama seperti sebelum ini.

## API laman

Parameter ketiga bagi `Api::action/list/meta/prop`:

| access | siapa |
| --- | --- |
| `public` | boleh dibaca tanpa nama |
| `admin` | `admin.access`: session pentadbir, atau token OAuth Bearer milik **pentadbir** |
| nama keupayaan, cth. `users.manage` | pengguna session atau token memiliki keupayaan itu |

Nama access yang salah menghasilkan 500, tidak pernah lulus secara lalai.

## Skop OAuth / OIDC

| scope | apa yang diberi |
| --- | --- |
| `openid` | `sub` (ID peringkat aplikasi) |
| `profile` | nama paparan, avatar |
| `email` | e-mel disahkan |

**Skop untuk dilihat aplikasi, bukan kebenaran yang dilihat pengguna**; ini dimensi ortogon berbanding sistem keupayaan ini. Pengguna hanya melihat item-item ini pada halaman pengesahan; perkara seperti «bolehkah pengguna menukar kata laluan» bukan urusan skop.

`sub` dijana setiap aplikasi (`user_app_subjects`), jadi pengguna yang sama ialah identiti berbeza dalam aplikasi berbeza — aplikasi tidak boleh menggunakannya untuk menghubungkan akaun antara satu sama lain.

## Pemalam: isytiharkan keupayaan, jangan nilai pentadbir sendiri

Pemalam mendaftar keupayaan sendiri (dipanggil dalam `boot()`):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',
    'description' => 'Create and edit documentation pages',
]);

Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

Untuk «hanya mengendalikan kandungan sendiri» gunakan `Permissions::owns()` yang sedia ada, jangan tulis closure sendiri. Ia membandingkan penulis sumber mengikut medan, dan boleh juga meluluskan orang yang mempunyai hak pengurusan:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

Apabila parameter kedua diisi nama keupayaan pengurusan, pemegangnya boleh mengedit kandungan orang lain juga; jika tidak diisi, hanya penulis sendiri yang diiktiraf. `owns()` menerima tatasusunan dan objek.

Kemudian:

```php
Gate::can('pages.edit', $page)
```

Lajur ini muncul automatik dalam halaman «Kebenaran» panel pentadbiran; pentadbir laman memberikannya kepada mana-mana kumpulan pilihannya, dan kumpulan itu sahaja boleh menggunakannya — **pemalam tidak perlu mengubah teras, tidak perlu menambah suis dalam panel pentadbiran**.

Pemalam tetap perlu mengesahkan pemilikan sumbernya sendiri. `Gate` menjawab «boleh sentuh benda jenis ini», bukan «adakah rekod ini milik anda» — yang kedua sama ada melalui checker, atau dalam pertanyaan dengan `WHERE user_id = :me`:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**Cara paling biasa untuk melebihi kebenaran** ialah mengambil id lalu memadam tanpa mengesahkan pemilikan. Inti kod di atas ialah baris `$row['user_id'] !== $userId`.

Titik masuk untuk menyambungkan pemalam ke sistem kebenaran:

- Untuk halaman pentadbir, tulis `ability` (manifes `adminPages.<slug>.ability` atau `Admin::page()['ability']`); menu, laluan endpoint dan pengawal semuanya disekat berdasarkannya.
- Untuk halaman khas, `access` boleh ditulis `can:bookmarks.manage` (atau `can:a|b`); tidak perlu menulis semakan log masuk dan pentadbir sendiri.
- Dalam kod, gunakan `Gate::canAny()` / `Gate::userCanAny()` untuk menilai “mana-mana keupayaan”, dan `Permissions::canManageTarget()` / `canGrantGroup()` untuk menilai sempadan operasi.
- Cangkuk penapis `gate.groups` menambah/membuang kumpulan pengguna sebelum penilaian (pemetaan SSO, direktori luaran); `permissions.changed` dicetuskan selepas peraturan, peranan, kumpulan tersuai dan keahlian berubah, untuk membersihkan cache atau menyegerakkan sistem luaran.
- Kumpulan tersuai dan peraturan boleh menggunakan endpoint pentadbir, atau memanggil `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()` (hantar id pengendali semasa, pengesahannya sama seperti panel pentadbir).

## Peranan pratetap

Pentadbir laman tidak perlu menandakan keupayaan satu demi satu. Bahagian `roles` dalam `config/permissions.php` memberi nama pada kombinasi lazim (cth. `moderator` = urus pengguna + semak pemulihan + lihat log); dalam halaman «Kebenaran» panel pentadbiran pilih kumpulan + peranan lalu terapkan sekali klik.

Menerapkan bermaksud menulis keupayaan peranan satu demi satu sebagai peraturan allow kumpulan itu, **hanya menambah, tidak pernah memadam** — selepas itu item tertentu masih boleh diubah sendiri. Ia melalui pengesahan yang sama dengan jadual: kumpulan tersirat dan kumpulan superadmin tidak terpakai, keupayaan terlindung masih memerlukan sudo untuk diberikan. Mengubah definisi peranan hanya mempengaruhi penerapan seterusnya, tidak mengubah kumpulan yang telah diterapkan.

## Kumpulan tersuai

Halaman “Kebenaran” di panel pentadbir membolehkan kumpulan tersuai dicipta, dinamakan semula dan dipadam (disimpan dalam `permission_groups`); kumpulan terbina dalam masih ditulis dalam konfigurasi. Hanya kumpulan kosong boleh dipadam, kumpulan terbina dalam dan `superadmin` tidak boleh dipadam; peraturan ditulis dalam `group_rules` seperti biasa.

## Sempadan pendelegasian

Pentadbir bukan secara semula jadi pengurus kebenaran; setiap tindakan mesti memenuhi keupayaan dan skop serentak:

- Mengubah grid kebenaran memerlukan `permissions.manage`. Pemberian hanya boleh diberikan untuk keupayaan yang anda miliki (wildcard dikembangkan kepada keupayaan berdaftar semasa dan disemak satu per satu), dan peraturan kumpulan yang keupayaannya melebihi keupayaan anda tidak boleh diubah; keupayaan dilindungi masih hanya menerima `sudo.access`.
- Menukar kumpulan memerlukan `users.groups`. Hanya kumpulan yang anda mampu liputi boleh ditambah, akaun dengan keupayaan lebih tinggi daripada anda tidak boleh diubah (kecuali pentadbir super), kumpulan sendiri tidak boleh diubah, dan root terakhir tidak boleh dilucutkan.
- Akaun sasaran bagi pengubahsuaian akaun (tetapkan semula kata laluan, dasar pengesahan dua faktor, lumpuhkan, dsb.) tidak boleh mempunyai kebenaran lebih tinggi daripada pengendali; memadam pentadbir masih memerlukan `users.delete.any`.

## Apa yang dilihat pengguna

Dalam «Tetapan → Apa yang saya boleh buat», pengguna melihat senarai keupayaan yang diperoleh mengikut kumpulan dan tahu apa yang akaunnya boleh buat di laman ini. Keupayaan dengan semakan pemilikan ditanda «hanya kandungan anda sendiri» tanpa membuka butiran penentuan; keupayaan terlindung tidak dipaparkan.

## Baris arahan

```bash
php bin/nomen group:list
php bin/nomen group:list alice
php bin/nomen group:assign alice support
php bin/nomen group:remove alice support
php bin/nomen perms:list
php bin/nomen group:assign alice administrator
```

Jadual dalam panel pentadbiran membolehkan kumpulan `administrator` dijadikan «tidak dibenarkan apa-apa» — itu kebebasan pentadbir laman. Jika benar-benar terkunci, selamatkan diri dengan arahan terakhir.

## Keluarga dan bawah umur

Mengaktifkan ciri `guardians` menambah lapisan **hubungan**, yang bukan keupayaan:

- Akaun bawah umur tergolong dalam kumpulan keluarga; penjaga boleh melihat sebahagian maklumat kanak-kanak dan memberi persetujuan bagi pihaknya.
- Apabila akaun kanak-kanak tiada e-mel pengesahan sendiri, pengesahan ibu bapa (`consent_at`) juga dianggap lulus pintu pengesahan.
- Hubungan ini disimpan dalam `family_members`; `FamilyHelper` mempunyai fungsi semakan sedia ada.

Untuk perkara «hanya penjaga boleh melihat» dalam pemalam, gunakan `FamilyHelper`, jangan tulis SQL sendiri untuk menentukan hubungan.

## Ini bukan

- **Hook bukan kebenaran**. Hook `run` yang memulangkan `false` boleh menghentikan callback seterusnya, tetapi tidak boleh digunakan untuk menentukan «bolehkah orang ini log masuk».
- **Skin bukan kebenaran**. Skin hanya menentukan rupa; data dalam templat datang daripada pengawal; skin boleh menyembunyikan butang, tetapi tidak boleh menyembunyikan endpoin.
- **Menyembunyikan menu bukan kebenaran**. `menu => false` hanya menjadikannya tidak masuk bar sisi; alamat tetap boleh diakses; untuk menyekat perlu middleware atau `access`.
- **`users.role` bukan sumber kebenaran**. Ia syot kilat keserasian; penentuan melihat kumpulan; apabila kedua-duanya tidak sepadan, gabungan kumpulan dan `role` yang terpakai.

## Senarai semak

- [ ] Setiap laluan yang mengubah data ada `auth` (atau lebih ketat)
- [ ] Setiap POST memanggil `Csrf::verify()`
- [ ] Setiap pengambilan data mengikut id mengesahkan pemilikan
- [ ] Endpoin pengurusan menggunakan middleware (`can:xxx` / `admin`), tidak menulis `if (!isAdmin()) return 404;` manual dalam fungsi
- [ ] Endpoint untuk melihat medan peribadi memerlukan `users.view.private` secara berasingan, bukan “boleh masuk panel pentadbir bererti boleh melihat”
- [ ] Operasi pemberian memeriksa sama ada pengendali mempunyai keupayaan ini dan sama ada akaun sasaran lebih tinggi daripadanya, bukan sekadar melihat menu atau nama peranan
- [ ] Ciri baharu pemalam mendaftar keupayaan, bukannya membiarkan pentadbir laman mengaturnya sendiri
- [ ] Akses tidak sah ke sumber peribadi memulangkan 404, bukan 403
