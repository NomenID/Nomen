<h1>API Situs</h1>

`/nomen-api` adalah antarmuka baca-saja untuk mengambil data oleh program eksternal; parameternya mengikuti kebiasaan MediaWiki: `action=query` ditambah `meta` / `list` / `titles`. Inti menyediakan modul informasi situs dan versi; modul terkait halaman didaftarkan oleh plugin Pages sendiri — plugin lain juga bisa memasang modulnya di `boot` dengan cara yang sama.

## Registrasi

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

Keempat metode pendaftaran memakai tanda tangan yang sama: `(name, callback, access, description, parameters)`. `parameters` memetakan nama parameter ke deskripsi bahasa Inggris dan tampil apa adanya di `action=help`; tulis deskripsi dan pesan galat dalam bahasa Inggris — keluaran API tidak diterjemahkan. Akses punya tiga nilai:

| Nilai | Siapa yang bisa membaca |
| --- | --- |
| `public` | Anonim bisa membaca |
| `admin` | Sesi admin, atau `Authorization: Bearer` dengan token OAuth admin |
| Nama kemampuan, mis. `users.manage` | Akun yang terkait dengan sesi atau token memiliki kemampuan ini (daftarkan dulu dengan `Permissions::register()`) |

**Nama izin yang salah akan langsung menghasilkan 500**, tidak akan dianggap public. Ini disengaja: kesalahan dalam pengecekan izin harus terdengar nyaring.

Nama kemampuan didaftarkan di `boot()` plugin; halaman «Izin» di panel admin akan bertambah satu kolom, dan admin situs yang menentukan grup mana yang mendapatkannya:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## Empat jenis modul

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

Array yang dikembalikan langsung dijadikan badan respons.

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

Array yang dikembalikan digabungkan ke `query`. Kunci `continue` akan diangkat ke lapisan teratas (sama seperti MediaWiki), dan klien menggunakannya untuk berpindah halaman.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

Inti menyusun `query.pages` sesuai urutan `titles`; yang tidak ada di hasil ditandai `missing`. **Urutan dijamin oleh inti**, Anda cukup memberikan array.

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

Digabungkan ke lapisan yang sama dengan `query`, cocok untuk «statistik kecil tingkat situs».

## Parameter

`$params` berisi parameter string mentah yang digabung (`$_GET` + `$_POST`); uraikan dan batasi sendiri `limit`, `offset`, dan lainnya. **Jangan menganggap kunci yang tidak dikirim ada** — beri nilai bawaan untuk semuanya. Hanya callback `prop` yang menerima array `titles` yang sudah dipecah (pada `|`).

`limit` batasi sendiri batas atasnya. Jangan biarkan satu permintaan menarik seluruh tabel—API ini publik, akan dipindai.

## Kesalahan

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Output seragam:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` langsung memanggil `exit`, jadi tidak perlu lagi `return`.

## Operasi tulis

Inti hanya menangani izin **baca**. Untuk menyediakan antarmuka tulis, validasi sendiri:

- Sesi + CSRF: `Api::requireAdmin()` mengurus izin; CSRF sendiri dengan `Csrf::verify()`
- Token Bearer: rancang sendiri, jangan pakai ulang token milik orang lain di `oauth_access_tokens`

Menempatkan antarmuka tulis di `/nomen-api` perlu dipertimbangkan: saklar utamanya dirancang untuk «data baca-saja», saat admin mematikannya antarmuka tulis Anda ikut hilang. Operasi tulis umumnya lebih jelas dibuka sebagai rute biasa tersendiri.

## Saklar utama

Di «Pengaturan» panel admin ada `api.nomen_api`, bawaan aktif. Setelah dimatikan, seluruh `/nomen-api` mengembalikan 404, termasuk modul yang Anda daftarkan.

`action=help` menampilkan setiap modul terpasang beserta deskripsi, akses, dan dokumentasi parameternya — **tulis deskripsi (argumen keempat) dan dokumentasi parameter (argumen kelima) dalam bahasa Inggris**; deskripsi dan pesan galat tidak melalui `t()`.

## Coba

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Jika tidak ada mode URL ramah di lokal, jalurnya adalah `/index.php?page=nomen-api&action=...` (lihat [mode tanpa URL ramah](../config.nomen)).

## Daftar periksa

- [ ] Setiap modul memiliki deskripsi, bisa dipahami di `action=help`
- [ ] `limit` memiliki batas atas
- [ ] `titles` tidak crash saat diberi 200 sekaligus (query bertahap)
- [ ] Modul publik tidak memuat privasi pengguna (email, IP, id internal jangan dibocorkan)
