<h1>Halaman dan Rute</h1>

Ada tiga cara plugin menyediakan alamat ke luar, dengan kegunaan yang berbeda:

| Cara | Alamat | Cocok untuk |
| --- | --- | --- |
| Halaman khusus | `/special/<slug>` | Halaman status, halaman penjelasan, halaman pemeriksaan untuk administrator |
| Titik mount + rute | Anda sendiri yang menentukan; bawaan `/example` | Pintu masuk resmi plugin; administrator situs mungkin mengubah jalurnya |
| Hanya mendaftarkan rute | Jalur tetap | API internal, keluaran aset, alamat callback |

## Halaman khusus

Cukup didaftarkan di manifes; tidak perlu menulis rute:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

slug boleh memuat garis miring; `"pages/allpages"` menjadi `/special/pages/allpages`, dan tidak diwajibkan memakai prefiks milik plugin sendiri.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- Fungsi penangan mengembalikan **string HTML**; inti memasukkannya ke dalam kerangka `templates/special.php` (judul dan breadcrumb ditangani oleh kerangka).
- `access` adalah `public`, `auth`, `admin`, atau `can:bookmarks.manage` (untuk beberapa, tulis `can:a|b`). `auth` yang belum login akan 302 ke halaman login dengan alamat kembali; `admin` juga menolak non-administrator; `can:` mengharuskan sudah login dan memiliki kemampuan terkait.
- `styles` adalah daftar alamat stylesheet tambahan yang muncul di head halaman; berkas gaya dikirim sendiri lewat rute atau titik mount.
- `title` ditulis apa adanya dalam kalimat asli bahasa Inggris; saat dirender melewati `t()`.

Keunggulan halaman khusus: tidak perlu mengurus apa pun. Alamatnya tetap, tidak memakan tempat di navigasi, dan kerangkanya serasi dengan skin situs. **Kalau halaman khusus sudah cukup, jangan membuat rute sendiri.**

## Titik mount + rute

Titik mount menyatakan "alamat publik mana yang ditempati plugin ini"; administrator situs dapat melihat dan mengubahnya di halaman "titik akses" di panel admin:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` merujuk ke nama kunci di dalam `config/plugins/<slug>.json`. Saat administrator mengubah jalurnya, nilai itu ditulis ke berkas tersebut dan plugin membacanya ulang:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` mengembalikan `null` jika plugin belum terpasang; untuk penggunaan di dalam situs sendiri, boleh langsung memakai nilai bawaan.

Rute didaftarkan di dalam `boot`, dengan jalur diambil dari `basePath()`:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### Parameter jalur

`{name}` mencocokkan satu segmen (tanpa `/`); `{path:.*}` mencocokkan beberapa segmen. Parameter diteruskan ke fungsi penangan berdasarkan **nama**:

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

Nama harus persis sama dengan yang ada di dalam `{}`. Menulis `$name` padahal rutenya memakai `{slug}` akan memunculkan kesalahan parameter.

Ada dua cara penulisan:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Middleware

Parameter ketiga adalah array middleware:

| Nama | Efek |
| --- | --- |
| `auth` | Mengarahkan pengguna yang belum masuk ke `/login` dengan 302, beserta alamat kembali |
| `admin` | Di atas `auth`, juga mewajibkan administrator; jika tidak, 403 |
| `can:<kemampuan>` | Mengharuskan pengguna saat ini memiliki kemampuan tersebut, jika tidak 403; untuk beberapa tulis `can:a\|b`, cukup salah satu lolos |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

Di dalam fungsi penangan POST, Anda harus memverifikasi CSRF sendiri (`Csrf::verify()`); lapisan rute tidak melakukan hal ini.

## Dua gerbang global

Dua gerbang — email belum diverifikasi dan "mode pemulihan" — dijalankan sebelum rute:

- Akun dengan email belum diverifikasi akan di-302 ke `/activate`. Halaman plugin tidak ada dalam daftar putih, **jadi jangan berharap menyediakan halaman bagi pengguna yang belum diverifikasi**.
- Saat mode pemulihan aktif, halaman biasa diblokir, tetapi endpoint POST plugin tetap bisa diakses. Tempat yang benar-benar perlu diblokir, nilai sendiri:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Urutan rute

Rute plugin didaftarkan **sebelum** rute inti; jalur presisi dengan nama yang sama akan ditimpa oleh inti. Jadi:

- Ingin menimpa sebuah alamat? Plugin tidak bisa (ini disengaja);
- Membuat rute wildcard yang terlalu lebar (misalnya `/{path:.*}`) akan menyadap semua alamat inti; jangan lakukan itu.

## Aset statis

Ada dua macam:

1. Direktori `assets/` + `/plugin-assets/<slug>/<path>` — inti sudah mendaftarkannya; cukup daftarkan gaya:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Mendaftarkan rute sendiri untuk mengirim berkas (saat perlu pemeriksaan izin, atau berkasnya tidak berada di bawah `assets/`). `/plugin-assets/` dari inti hanya mengirim tipe yang ada dalam daftar putih (css, js, gambar, font, json); jalur tidak boleh keluar dari `assets/`.

Rincian lihat [Template dan Aset](templates-and-assets.nomen).

## Satu contoh lengkap

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')` memakai tata letak bawaan situs; jika ingin plugin membawa tata letak sendiri, tulis `'@<slug>/<布局名>'`, dan skin tetap bisa menimpanya.
