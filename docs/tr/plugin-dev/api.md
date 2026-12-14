<h1>Site API</h1>

`/nomen-api` dış programların veri çekmesi için salt okunur bir arayüzdür; parametreler MediaWiki alışkanlığını izler: `action=query` artı `meta` / `list` / `titles`. Çekirdek yalnızca site bilgilerini sağlar; sayfalarla ilgili modülleri Pages eklentisi kaydeder — diğer eklentiler de kendi modüllerini `boot` içinde bağlayabilir.

## Kayıt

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

Dört kayıt yönteminin imzası aynıdır: `(isim, geri çağrı, izin, açıklama)`. İzinin üç değeri vardır:

| Değer | Kim okuyabilir |
| --- | --- |
| `public` | Anonim okuyabilir |
| `admin` | Yönetici oturumu veya yönetici OAuth token'ı taşıyan `Authorization: Bearer` |
| Yetenek adı, örn. `users.manage` | Oturum veya token'ın karşılığı olan hesap bu yeteneğe sahiptir (önce `Permissions::register()` ile kaydedin) |

**Yanlış izin adı yazmak doğrudan 500 verir** ve asla public gibi sessizce geçirilmez. Bu bilinçli bir seçimdir: izin denetimindeki hatalar yüksek ses çıkarmalıdır.

Yetenek adı eklentinin `boot()` içinde kaydedilir; yönetim panelindeki «İzinler» sayfasına bir sütun eklenir ve hangi gruba verileceğine site sahibi karar verir:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## Dört modül türü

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

Döndürülen dizi doğrudan yanıt gövdesi olarak kullanılır.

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

Döndürülen dizi `query` içine birleştirilir. `continue` anahtarı varsa en üst düzeye taşınır (MediaWiki'deki gibi) ve istemci onunla sayfalama yapar.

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

Çekirdek `query.pages` öğesini `titles` sırasına göre birleştirir ve sonucunuzda olmayan girdileri `missing` olarak işaretler. **Sıralama çekirdek tarafından garanti edilir** — siz yalnızca diziyi döndürün.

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

`query` ile aynı düzeye birleşir; «site düzeyinde küçük istatistikler» için uygundur.

## Parametreler

`$params` çözümlenmiş sorgu parametrelerini tutar: `action` / `format` dışında `limit`, `offset` ve `titles` de ayrıştırılıp size verilir — `titles` bir dizi olarak gelir (`|` ile ayrılır). **Gönderilmeyen anahtarların var olduğunu varsaymayın**; her zaman varsayılan değer verin.

`limit` için üst sınırı kendiniz koyun. Tek bir isteğin tüm tabloyu çekmesine izin vermeyin — API herkese açıktır ve taranır.

## Hatalar

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Çıktı tek biçimlidir:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` doğrudan `exit` çağırır, bu yüzden sonrasında `return` gerekmez.

## Yazma işlemleri

Çekirdek yalnızca **okuma** iznini yönetir. Yazma uç noktaları sunacaksanız bunları kendiniz güvene alın:

- Oturum + CSRF: `Api::requireAdmin()` izni yönetir; CSRF'yi kendiniz `Csrf::verify()` ile doğrulayın
- Bearer token'ları: kendiniz tasarlayın; `oauth_access_tokens` içindeki başkalarının token'larını yeniden kullanmayın

Yazma uç noktalarını `/nomen-api` üzerine koymadan önce iki kez düşünün: buranın ana anahtarı salt okunur veri için tasarlanmıştır, site sahibi kapattığında yazma uç noktalarınız onunla birlikte kaybolur. Yazma işlemleri için genellikle ayrı, normal bir rota açmak daha nettir.

## Ana anahtar

Yönetim panelindeki «Ayarlar» alanında `api.nomen_api` vardır; varsayılan olarak açıktır. Kapalıyken `/nomen-api` tümüyle 404 döndürür; kaydettiğiniz modüller dahil.

`action=help` o anda kurulu tüm modülleri listeler — **açıklama metnini (dördüncü parametre) açıkça yazın**; insanların modülünüzü keşfetmesinin tek yolu budur.

## Deneyin

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Yerelde pretty URL yokken yol `/index.php?page=nomen-api&action=...` olur (bkz. [Pretty URL'siz mod](../config.nomen)).

## Kontrol listesi

- [ ] Her modülün `action=help` içinde okunabilen bir açıklaması var
- [ ] `limit` için bir üst sınır var
- [ ] `titles` değeri 200'lük gruplar hâlinde geçilince patlamıyor (parça parça sorgulanıyor)
- [ ] Açık modüller kullanıcı gizliliği ifşa etmiyor (e-posta, IP veya iç id'ler yok)
