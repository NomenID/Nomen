<h1>Halaman dan Rute</h1>

Pemalam menyediakan alamat kepada dunia luar melalui tiga cara, dengan kegunaan yang berbeza:

| Cara | Alamat | Sesuai untuk |
| --- | --- | --- |
| Halaman khas | `/special/<slug>` | Halaman status, halaman penerangan, halaman pemeriksaan untuk pentadbir |
| Titik mount + rute | Anda sendiri yang tentukan; lalai `/example` | Pintu masuk rasmi pemalam; pentadbir laman mungkin menukar laluan |
| Hanya mendaftar rute | Laluan tetap | API dalaman, saluran keluar aset, alamat callback |

## Halaman khas

Cukup daftar dalam manifes; tidak perlu menulis rute:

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

slug boleh mengandungi garis miring; `"pages/allpages"` menjadi `/special/pages/allpages`, dan tidak diwajibkan memakai awalan pemalam sendiri.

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

- Fungsi pengendali memulangkan **rentetan HTML**; teras memasukkannya ke dalam kerangka `templates/special.php` (tajuk dan breadcrumb diuruskan oleh kerangka).
- `access` ialah `public`, `auth`, `admin`, atau `can:bookmarks.manage` (untuk berbilang, tulis `can:a|b`). `auth` yang belum log masuk akan 302 ke halaman log masuk bersama alamat kembali; `admin` turut menghalang bukan pentadbir; `can:` memerlukan sudah log masuk dan memiliki keupayaan berkaitan.
- `styles` ialah senarai alamat helaian gaya tambahan yang muncul dalam head halaman; fail gaya dihantar sendiri melalui rute atau titik mount.
- `title` ditulis sebagai ayat asal dalam bahasa Inggeris; semasa dirender ia melalui `t()`.

Kelebihan halaman khas: tiada apa yang perlu diuruskan. Alamatnya tetap, tidak mengambil tempat dalam navigasi, dan kerangkanya sepadan dengan skin laman. **Kalau halaman khas sudah memadai, jangan bina rute sendiri.**

## Titik mount + rute

Titik mount mengisytiharkan "alamat awam yang manakah diduduki oleh pemalam ini"; pentadbir laman boleh melihat dan menukarnya di halaman "titik akses" dalam panel pentadbir:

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

`config` merujuk kepada nama kunci di dalam `config/plugins/<slug>.json`. Apabila pentadbir menukar laluan, nilai itu ditulis ke dalam fail tersebut dan pemalam membacanya semula:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` memulangkan `null` apabila pemalam belum dipasang; untuk kegunaan dalam laman sendiri, boleh terus kembali kepada nilai lalai.

Rute didaftarkan dalam `boot`, dengan laluan diambil daripada `basePath()`:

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

### Parameter laluan

`{name}` padan dengan satu segmen (tanpa `/`); `{path:.*}` padan dengan beberapa segmen. Parameter dihantar ke fungsi pengendali mengikut **nama**:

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

Nama mesti sama tepat dengan yang di dalam `{}`. Menulis `$name` sedangkan rute menggunakan `{slug}` akan menyebabkan ralat parameter.

Dua cara menulis:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Middleware

Parameter ketiga ialah tatasusunan middleware:

| Nama | Kesan |
| --- | --- |
| `auth` | Mengalihkan pengguna yang belum log masuk ke `/login` dengan 302, berserta alamat kembali |
| `admin` | Di atas `auth`, turut mewajibkan pentadbir; jika tidak, 403 |
| `can:<keupayaan>` | Memerlukan pengguna semasa memiliki keupayaan itu, jika tidak 403; untuk berbilang tulis `can:a\|b`, mana-mana satu lulus sudah cukup |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

Dalam fungsi pengendali POST, anda perlu mengesahkan CSRF sendiri (`Csrf::verify()`); lapisan rute tidak melakukan perkara ini.

## Dua get global

Dua get — e-mel belum disahkan dan "mod pemulihan" — berjalan sebelum rute:

- Akaun dengan e-mel belum disahkan akan di-302 ke `/activate`. Halaman pemalam tidak berada dalam senarai putih, **jadi jangan harap dapat menyediakan halaman kepada pengguna yang belum disahkan**.
- Apabila mod pemulihan aktif, halaman biasa disekat, tetapi titik akhir POST pemalam masih boleh dicapai. Tempat yang benar-benar perlu disekat, nilai sendiri:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Urutan rute

Rute pemalam didaftarkan **sebelum** rute teras; laluan tepat dengan nama yang sama akan ditimpa oleh teras. Jadi:

- Mahu menimpa sesuatu alamat? Pemalam tidak boleh (ini disengajakan);
- Membina rute wildcard yang terlalu luas (contohnya `/{path:.*}`) akan memintas semua alamat teras; jangan buat begitu.

## Aset statik

Dua jenis:

1. Direktori `assets/` + `/plugin-assets/<slug>/<path>` — teras sudah mendaftarkannya; cuma perlu mendaftar gaya:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Mendaftar rute sendiri untuk menghantar fail (apabila perlu semakan kebenaran, atau fail tidak berada di bawah `assets/`). `/plugin-assets/` teras hanya menghantar jenis dalam senarai putih (css, js, imej, fon, json); laluan tidak boleh keluar daripada `assets/`.

Butiran lihat [Templat dan Aset](templates-and-assets.nomen).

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

`Response::view('@<slug>/<模板>', $数据, 'default')` menggunakan reka letak lalai laman; jika mahu pemalam membawa reka letak sendiri, tulis `'@<slug>/<布局名>'`, dan skin masih boleh menimpanya.
