<h1>Model izin</h1>

Di Nomen, «siapa boleh melakukan apa» adalah sistem **grup + kemampuan**: penentuan hanya bertanya soal kemampuan, bukan peran. Siapa yang mencampuradukannya gampang mengira «login saja sudah cukup untuk melihat» atau «halaman admin bisa diutak-atik sembarangan oleh plugin».

Dari tiga sistem rujukan masing-masing diambil satu hal: penentuan kemampuan ala WordPress (`current_user_can`), penumpukan grup ala MediaWiki (`$wgGroupPermissions`), dan deklarasi plugin ala Flarum (ekstensi mendaftarkan ability-nya sendiri).

## Struktur tiga lapis

| Lapisan | Ada di mana | Siapa yang mengubah |
| --- | --- | --- |
| Kemampuan ability | didaftarkan di kode, mis. `users.manage` | inti dan plugin |
| Grup group | Grup bawaan dideklarasikan di `config/permissions.php`, grup yang dibuat di panel admin disimpan di `permission_groups`; penimpaan aturan ditulis ke tabel `group_rules` | Pemilik situs |
| Grup pengguna | tabel `user_groups` | halaman detail pengguna di panel admin / CLI |

Seorang pengguna bisa berada di beberapa grup sekaligus; kemampuan digabungkan. Grup bawaan ada di `config/permissions.php`:

- `*`: grup implisit, semua peminta (termasuk yang belum masuk). Jangan taruh kemampuan sensitif di sini.
- `user`: grup implisit; akun yang sudah masuk dan berstatus normal otomatis ada di dalamnya.
- `administrator`: administrator, secara bawaan `*` (semua kemampuan, termasuk yang nanti didaftarkan plugin).

`users.role` masih ada, tetapi hanya sebagai snapshot kompatibilitas: penentuan berpatokan pada grup; `role = 'admin'` di basis data lama yang belum dijalankan migrasinya dianggap berada di grup `administrator`. `user:promote` / `user:demote` dan «Memberi status admin» di panel admin mengubah keduanya sekaligus.

## Penentuan

```php
Gate::can('users.manage');
Gate::can('pages.edit', $page);
Gate::allows('logs.view');
Gate::userCan($userId, 'logs.view');
Gate::userCanAny($userId, ['users.view', 'users.manage']); // cukup salah satu kemampuan lolos
```

Aturannya, secara berurutan:

1. Semua grup pengguna digabungkan; **jika grup mana pun secara eksplisit menolak kemampuan itu, ditolak**; jika tidak, lolos bila ada grup yang mengizinkannya.
1. Tidak ada grup yang menyebut kemampuan ini → tolak secara bawaan.
1. Kemampuan dengan checker terdaftar, setelah lolos penentuan grup, tetap harus lewat checker («apakah catatan ini punyaku?»).
1. Hook filter `gate.check` memberi plugin satu suara terakhir.

Hasil penentuan di-cache per permintaan, tidak masuk session: **mengubah grup atau aturan berlaku langsung di session saat ini**, tidak perlu login ulang.

## Melihat dan privasi

Melihat juga termasuk izin; baca dan tulis dipisahkan:

| Kemampuan | Yang terlihat / yang bisa dilakukan |
| --- | --- |
| `users.view` | Daftar pengguna dan data dasar |
| `users.view.private` | Email, tanggal lahir, negara/wilayah, jenis kelamin, IP login / aktif, serta metode login, aplikasi yang diizinkan, catatan pemulihan, hubungan keluarga |
| `users.manage` | Membuat akun, mengaktifkan/menonaktifkan, mereset kata sandi, sakelar pengiriman, kebijakan verifikasi dua langkah |
| `users.groups` | Mengubah grup pengguna dan status administrator |
| `permissions.manage` | Melihat dan mengubah kisi izin serta grup khusus |

Daftar dan detail pengguna memerlukan salah satu dari `users.view`, `users.manage`, atau `users.groups`; jika tidak memiliki `users.view.private`, server langsung menghapus kolom privat dan pencarian email juga tidak tersedia. Log tetap memerlukan `logs.view` secara terpisah; di halaman ikhtisar, log, pengguna online, kesehatan situs, Redis, dan kartu statistik ditampilkan sesuai kemampuannya masing-masing.

## Middleware rute

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);
```

Rute tanpa middleware bersifat publik dan dapat diakses secara anonim. Jika nama middleware salah ketik akan muncul 500, bukan diizinkan secara default. `can:pages.view|pages.manage` berarti cukup salah satu kemampuan yang lolos.

Endpoint panel admin sendiri dipisah berdasarkan kemampuan: daftar dan detail pengguna memerlukan `users.view`, `users.manage`, atau `users.groups`; halaman log memerlukan `logs.view`; halaman pengaturan memerlukan `settings.manage`; halaman izin memerlukan `permissions.manage`… cangkang `/admin` hanya memerlukan `admin.access`. Grup `administrator` adalah `*`, jadi administrator melihat hal yang sama seperti sebelumnya.

## API situs

Parameter ketiga dari `Api::action/list/meta/prop`:

| access | siapa |
| --- | --- |
| `public` | dapat dibaca anonim |
| `admin` | `admin.access`: session admin, atau token OAuth Bearer milik **admin** |
| nama kemampuan, mis. `users.manage` | pengguna session atau token memiliki kemampuan itu |

Nama access yang salah menghasilkan 500, tidak pernah lolos secara bawaan.

## Scope OAuth / OIDC

| scope | memberi apa |
| --- | --- |
| `openid` | `sub` (ID tingkat aplikasi) |
| `profile` | nama tampilan, avatar |
| `email` | email terverifikasi |

**Scope untuk dilihat aplikasi, bukan izin yang dilihat pengguna**; ini dimensi yang ortogonal terhadap sistem kemampuan ini. Di halaman konfirmasi pengguna hanya melihat item-item ini; hal seperti «pengguna bisa mengganti kata sandi atau tidak» bukan urusan scope.

`sub` dibuat per aplikasi (`user_app_subjects`), jadi pengguna yang sama adalah identitas berbeda di aplikasi yang berbeda — aplikasi tidak bisa memakainya untuk menyambungkan akun satu sama lain.

## Plugin: deklarasikan kemampuan, jangan menilai admin sendiri

Plugin mendaftarkan kemampuannya sendiri (dipanggil di `boot()`):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',
    'description' => 'Create and edit documentation pages',
]);

Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

Untuk «hanya mengoperasikan konten milik sendiri» pakai `Permissions::owns()` yang sudah jadi, jangan menulis closure sendiri. Ia membandingkan penulis sumber daya berdasarkan kolom, dan bisa juga meloloskan orang yang punya hak pengelolaan:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

Jika parameter kedua diisi nama kemampuan pengelolaan, pemegangnya boleh mengedit konten orang lain juga; jika tidak diisi, hanya penulis sendiri yang diakui. `owns()` menerima array maupun objek.

Lalu:

```php
Gate::can('pages.edit', $page)
```

Kolom ini otomatis muncul di halaman «Izin» panel admin; admin situs memberikannya ke grup mana pun yang diinginkan, grup itu yang bisa memakainya — **plugin tidak perlu mengubah inti, tidak perlu menambah sakelar di panel admin**.

Plugin tetap harus memverifikasi kepemilikan sumber dayanya sendiri. `Gate` menjawab «boleh menyentuh benda jenis ini atau tidak», bukan «apakah catatan ini milikmu» — yang terakhir lewat checker, atau di kueri dengan `WHERE user_id = :me`:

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

**Cara paling umum untuk melampaui izin** adalah mengambil id lalu menghapus tanpa memeriksa kepemilikan. Inti kode di atas adalah baris `$row['user_id'] !== $userId`.

Titik masuk bagi plugin ke sistem izin:

- Tulis `ability` di halaman admin (manifes `adminPages.<slug>.ability` atau `Admin::page()['ability']`); menu, rute endpoint, dan pengendali semuanya dijaga olehnya.
- Untuk halaman khusus, `access` bisa diisi `can:bookmarks.manage` (atau `can:a|b`); tidak perlu menulis pengecekan login dan admin sendiri.
- Di kode, pakai `Gate::canAny()` / `Gate::userCanAny()` untuk menilai “kemampuan mana pun”, dan `Permissions::canManageTarget()` / `canGrantGroup()` untuk menilai batas operasi.
- Hook filter `gate.groups` menambah/menghapus grup pengguna sebelum penilaian (pemetaan SSO, direktori eksternal); `permissions.changed` dipicu setelah aturan, peran, grup khusus, dan keanggotaan berubah, untuk membersihkan cache atau menyinkronkan sistem eksternal.
- Grup khusus dan aturan bisa memakai endpoint admin, atau memanggil `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()` (kirim id operator saat ini, validasinya sama dengan panel admin).

## Peran preset

Admin situs tidak perlu mencentang kemampuan satu per satu. Bagian `roles` di `config/permissions.php` memberi nama pada kombinasi yang umum (mis. `moderator` = kelola pengguna + tinjau pemulihan + lihat log); di halaman «Izin» panel admin pilih grup + peran lalu terapkan sekali klik.

Menerapkan berarti menulis kemampuan peran satu per satu sebagai aturan allow grup itu, **hanya menambah, tidak pernah menghapus** — setelahnya item tertentu masih bisa diubah sendiri. Ia melewati verifikasi yang sama dengan tabel: grup implisit dan grup superadmin tidak berlaku, kemampuan terlindungi tetap butuh sudo untuk diberikan. Mengubah definisi peran hanya memengaruhi penerapan berikutnya, tidak mengubah grup yang sudah diterapkan.

## Grup khusus

Halaman “Izin” di panel admin dapat membuat, mengganti nama, dan menghapus grup khusus (disimpan di `permission_groups`); grup bawaan tetap ditulis di konfigurasi. Hanya grup kosong yang bisa dihapus, grup bawaan dan `superadmin` tidak bisa dihapus; aturan tetap ditulis di `group_rules`.

## Batas pendelegasian

Administrator tidak otomatis menjadi pengelola izin; setiap aksi harus memenuhi kemampuan dan cakupan sekaligus:

- Mengubah kisi izin memerlukan `permissions.manage`. Pemberian izin hanya bisa diberikan untuk kemampuan yang Anda miliki (wildcard diuraikan ke kemampuan terdaftar saat ini lalu diperiksa satu per satu), dan tidak bisa mengubah aturan grup yang kemampuannya melebihi kemampuan Anda; kemampuan terlindungi tetap hanya mengakui `sudo.access`.
- Mengubah grup memerlukan `users.groups`. Hanya grup yang bisa Anda cakup yang dapat ditambahkan, akun dengan kemampuan lebih tinggi dari Anda tidak dapat diubah (kecuali superadmin), grup sendiri tidak dapat diubah, dan root terakhir tidak boleh dicabut.
- Akun target untuk modifikasi akun (reset kata sandi, kebijakan verifikasi dua langkah, menonaktifkan, dsb.) tidak boleh memiliki izin lebih tinggi daripada operator; menghapus administrator tetap memerlukan `users.delete.any`.

## Apa yang dilihat pengguna

Di «Pengaturan → Yang bisa saya lakukan», pengguna melihat daftar kemampuan yang didapatnya menurut grup dan tahu akunnya bisa berbuat apa di situs ini. Kemampuan dengan pengecekan kepemilikan ditandai «hanya konten milikmu sendiri» tanpa membuka detail penentuan; kemampuan terlindungi tidak ditampilkan.

## Baris perintah

```bash
php bin/nomen group:list
php bin/nomen group:list alice
php bin/nomen group:assign alice support
php bin/nomen group:remove alice support
php bin/nomen perms:list
php bin/nomen group:assign alice administrator
```

Tabel di panel admin membolehkan grup `administrator` dibuat «tidak boleh apa-apa» — itu kebebasan admin situs. Kalau benar-benar terkunci, selamatkan diri dengan perintah terakhir.

## Keluarga dan anak di bawah umur

Mengaktifkan fitur `guardians` menambah lapisan **relasi**, yang bukan kemampuan:

- Akun anak di bawah umur termasuk grup keluarga; wali bisa melihat sebagian informasi anak dan menyetujui atas nama anak.
- Jika akun anak tidak punya email verifikasi sendiri, konfirmasi orang tua (`consent_at`) juga dianggap lolos gerbang verifikasi.
- Relasi ini tersimpan di `family_members`; `FamilyHelper` punya fungsi pengecekan siap pakai.

Untuk hal «hanya wali yang boleh melihat» di plugin, pakai `FamilyHelper`, jangan menulis SQL sendiri untuk menentukan relasi.

## Ini bukan

- **Hook bukan izin**. Hook `run` yang mengembalikan `false` bisa menghentikan callback berikutnya, tetapi tidak bisa dipakai untuk menentukan «apakah orang ini boleh login».
- **Skin bukan izin**. Skin hanya menentukan penampilan; data di templat datang dari kontroler; skin bisa menyembunyikan tombol, tetapi tidak bisa menyembunyikan endpoint.
- **Menyembunyikan menu bukan izin**. `menu => false` hanya membuatnya tidak masuk bilah samping; alamatnya tetap bisa diakses; untuk memblokir perlu middleware atau `access`.
- **`users.role` bukan sumber izin**. Ia snapshot kompatibilitas; penentuan melihat grup; saat keduanya tidak cocok, gabungan grup dan `role` yang berlaku.

## Daftar periksa

- [ ] Setiap rute yang mengubah data punya `auth` (atau lebih ketat)
- [ ] Setiap POST memanggil `Csrf::verify()`
- [ ] Setiap pengambilan data berdasarkan id memeriksa kepemilikan
- [ ] Endpoint pengelolaan memakai middleware (`can:xxx` / `admin`), tidak menulis `if (!isAdmin()) return 404;` manual di dalam fungsi
- [ ] Endpoint untuk melihat kolom privat memerlukan `users.view.private` tersendiri, bukan “bisa masuk panel admin berarti bisa melihat”
- [ ] Operasi pemberian izin memeriksa apakah operator memiliki kemampuan ini dan apakah akun target lebih tinggi darinya, bukan hanya melihat menu atau nama peran
- [ ] Fitur baru plugin mendaftarkan kemampuan, bukan membiarkan admin situs mengaturnya sendiri
- [ ] Akses tidak sah ke sumber daya pribadi mengembalikan 404, bukan 403
