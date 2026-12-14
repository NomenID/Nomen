<h1>API Tapak</h1>

`/nomen-api` ialah antara muka baca sahaja untuk program luaran mengambil data; parameternya mengikut kebiasaan MediaWiki: `action=query` ditambah `meta` / `list` / `titles`. Teras hanya menyediakan maklumat tapak; modul berkaitan halaman didaftarkan sendiri oleh plugin Pages—plugin lain juga boleh mendaftarkan modul sendiri dalam `boot`.

## Pendaftaran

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

Keempat-empat kaedah pendaftaran mempunyai tandatangan yang sama: `(nama, panggilan balik, kebenaran, keterangan)`. Kebenaran mempunyai tiga nilai:

| Nilai | Siapa yang boleh baca |
| --- | --- |
| `public` | Boleh dibaca tanpa log masuk |
| `admin` | Sesi pentadbir, atau `Authorization: Bearer` dengan token OAuth pentadbir |
| Nama keupayaan, cth. `users.manage` | Akaun yang sepadan dengan sesi atau token memiliki keupayaan ini (daftar dahulu dengan `Permissions::register()`) |

**Nama kebenaran yang salah akan terus menyebabkan 500**, tidak akan dianggap public. Ini disengajakan: ralat semakan kebenaran mesti berbunyi lantang.

Nama keupayaan didaftarkan dalam `boot()` plugin; halaman «Kebenaran» di panel pentadbir akan bertambah satu lajur, dan pentadbir tapak yang menentukan kumpulan mana yang diberi:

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

Array yang dipulangkan terus menjadi badan respons.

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

Array yang dipulangkan digabungkan ke dalam `query`. Kunci `continue` akan diangkat ke lapisan teratas (sama seperti MediaWiki), dan klien menggunakannya untuk menukar halaman.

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

Teras menyusun `query.pages` mengikut urutan `titles`; yang tiada dalam hasil ditandai `missing`. **Urutan dijamin oleh teras**, anda hanya perlu memberikan array.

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

Digabungkan ke lapisan yang sama dengan `query`, sesuai untuk «statistik kecil peringkat tapak».

## Parameter

`$params` ialah parameter pertanyaan yang telah dihuraikan: selain `action` / `format`, `limit`, `offset`, `titles` dan sebagainya telah dipecahkan dan dihantar; `titles` ialah array (dipisahkan dengan `|`). **Jangan andaikan kunci yang tidak dihantar itu wujud**, berikan nilai lalai untuk semuanya.

`limit` hadkan sendiri had atasnya. Jangan biarkan satu permintaan menarik keluar seluruh jadual—API ini awam, akan diimbas.

## Ralat

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Output seragam:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` terus memanggil `exit`, jadi tidak perlu lagi `return`.

## Operasi tulis

Teras hanya mengurus kebenaran **baca**. Untuk menyediakan antara muka tulis, sahkan sendiri:

- Sesi + CSRF: `Api::requireAdmin()` mengurus kebenaran; CSRF sahkan sendiri dengan `Csrf::verify()`
- Token Bearer: reka sendiri, jangan guna semula token orang lain dalam `oauth_access_tokens`

Meletakkan antara muka tulis di `/nomen-api` perlu difikirkan masak-masak: suis utamanya direka untuk «data baca sahaja», dan apabila pentadbir mematikannya antara muka tulis anda turut hilang. Operasi tulis biasanya lebih jelas jika dibuka sebagai laluan biasa yang berasingan.

## Suis utama

Dalam «Tetapan» panel pentadbir ada `api.nomen_api`, lalai dihidupkan. Setelah dimatikan, keseluruhan `/nomen-api` mengembalikan 404, termasuk modul yang anda daftarkan.

`action=help` akan menyenaraikan semua modul yang sedang dipasang—**tulis teks keterangan (parameter keempat) dengan jelas**, itulah satu-satunya cara orang lain menemui modul anda.

## Cuba

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Jika tiada mod URL mesra di tempatan, laluannya ialah `/index.php?page=nomen-api&action=...` (lihat [mod tanpa URL mesra](../config.nomen)).

## Senarai semak

- [ ] Setiap modul ada keterangan, boleh difahami dalam `action=help`
- [ ] `limit` ada had atas
- [ ] `titles` tidak ranap apabila diberi 200 sekali gus (kueri berperingkat)
- [ ] Modul awam tidak mendedahkan privasi pengguna (e-mel, IP, id dalaman jangan dibocorkan)
