<h1>API Situs</h1>

`/nomen-api` adalah antarmuka baca-saja untuk mengambil data oleh program eksternal; parameternya mengikuti kebiasaan MediaWiki: `action=query` ditambah `meta` / `list` / `titles`. Inti hanya menyediakan informasi situs; modul terkait halaman didaftarkan sendiri oleh plugin Pages—plugin lain juga dapat memasang modulnya sendiri di `boot`.

## Registrasi

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

Keempat metode registrasi memiliki tanda tangan yang sama: `(nama, callback, izin, deskripsi)`. Izin memiliki tiga nilai:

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
        $out[$title] = Store::fields($title);   // slug => 字段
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

`$params` adalah parameter kueri yang sudah diurai: selain `action` / `format`, `limit`, `offset`, `titles` dan sebagainya sudah dipecah dan diteruskan; `titles` adalah array (dipisahkan dengan `|`). **Jangan berasumsi kunci yang tidak dikirim itu ada**, berikan nilai bawaan semuanya.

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

`action=help` akan mencantumkan semua modul yang terpasang saat ini—**tulislah teks deskripsi (parameter keempat) dengan jelas**, itu satu-satunya cara orang lain menemukan modul Anda.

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
