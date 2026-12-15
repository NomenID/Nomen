<h1>Sayfalar ve rotalar</h1>

Bir eklenti adresleri dışarıya üç şekilde sunabilir; her birinin amacı farklıdır:

| Yöntem | Adres | Uygun olan |
| --- | --- | --- |
| Özel sayfa | `/special/<slug>` | durum sayfaları, açıklama sayfaları, yöneticiler için kontrol sayfaları |
| Bağlama noktası + rotalar | siz belirlersiniz, varsayılan `/example` | eklentinin ana girişi; site yöneticisi yolu değiştirebilir |
| Yalnızca rotalar | sabit yol | dahili uç noktalar, kaynak çıkışları, geri çağırma (callback) adresleri |

## Özel sayfa

Manifestoya kaydetmeniz yeterli; rota yazmanıza gerek yok:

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

Slug eğik çizgi içerebilir: `"pages/allpages"` demek `/special/pages/allpages` demektir. Eklentinin kendi önekini kullanması gerekmez.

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

- İşleyici bir **HTML dizesi** döndürür; çekirdek onu `templates/special.php` kabuğuna yerleştirir (başlık ve breadcrumb'lar kabuğun işidir).
- `access` `public`, `auth`, `admin` veya `can:bookmarks.manage` olabilir (birden fazla için `can:a|b` yazın). `auth` oturum açılmamışsa dönüş adresiyle giriş sayfasına 302 yapar; `admin` ayrıca yönetici olmayanları engeller; `can:` oturum açmış olmayı ve ilgili yeteneğe sahip olmayı gerektirir.
- `styles`, sayfanın head bölümünde görünen ek stil sayfalarının URL listesidir; stil sayfası dosyalarını rotalar veya bağlama noktaları üzerinden siz sunarsınız.
- `title` özgün İngilizce cümle olarak yazılır; işlenirken `t()` işlevinden geçer.

Özel sayfanın güzelliği, yönetecek hiçbir şeyin olmamasıdır: adres sabittir, gezinmede yer kaplamaz ve kabuk sitenin skin'iyle uyumludur. **Yapabildiğinizde özel sayfa kullanın; kendi rotalarınızı oluşturmak yerine.**

## Bağlama noktaları + rotalar

Bir bağlama noktası, bu eklentinin hangi genel adresi kapladığını bildirir; site yöneticisi onu paneldeki 'Bağlama noktaları' sayfasında görür ve düzenler:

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

`config`, `config/plugins/<slug>.json` içindeki bir anahtarı gösterir. Site yöneticisi yolu değiştirdiğinde bu dosyaya yazılır ve eklenti onu yeniden okur:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` eklenti yüklü değilken `null` döndürür; kendi sitenizde kullanmak için varsayılan değere geri dönmeniz yeterli.

Rotlar `boot` içinde kaydedilir; yol `basePath()` işlevinden gelir:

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

### Yol parametreleri

`{name}` tek bir bölümü eşleştirir (`/` olmadan); `{path:.*}` birden çok bölümü eşleştirir. Bağımsız değişkenler işleyiciye **adıyla** aktarılır:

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

Ad, `{}` içindekiyle birebir aynı olmalıdır. Rota `{slug}` derken `$name` yazmak bağımsız değişken hatası verir.

İki biçim:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Ara katman (middleware)

Üçüncü parametre ara yazılım dizisidir:

| Ad | Etki |
| --- | --- |
| `auth` | Oturum açmamış ziyaretçiler, geri dönüş bağlantısıyla `/login` adresine 302 alır |
| `admin` | `auth` üzerine ayrıca bir yönetici ister, aksi halde 403 |
| `can:<yetenek>` | Geçerli kullanıcının bu yeteneğe sahip olmasını gerektirir, aksi hâlde 403; birden fazla için `can:a\|b` yazın, herhangi birinin geçmesi yeterlidir |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

POST işleyicileri CSRF'yi kendileri doğrulamalıdır (`Csrf::verify()`); rota katmanı bunu yapmaz.

## İki genel kapı

İki kapı — doğrulanmamış e-posta ve "kurtarma modu" — rotalardan önce çalışır:

- Doğrulanmamış e-postası olan hesaplar `/activate` adresine 302 alır. Eklenti sayfaları beyaz listede değildir, **bu yüzden doğrulanmamış kullanıcılara sayfa sunmayı planlamayın**.
- Kurtarma modu etkinken sıradan sayfalar engellenir ama eklentinizin POST uç noktaları erişilebilir kalır. Engellemenin gerçekten gerekli olduğu yere kendiniz karar verin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Rotaların sırası

Eklenti rotaları çekirdek rotalarından **önce** kaydedilir; bu yüzden aynı adlı tam yol çekirdek tarafından geçersiz kılınır. Bu nedenle:

- Bir adresi geçersiz kılmak eklenti için mümkün değildir (bu bilinçlidir);
- Çok geniş bir joker rota (`/{path:.*}` gibi) çekirdeğin her adresini yakalar — bunu yapmayın.

## Statik kaynaklar

İki tür:

1. `assets/` dizini + `/plugin-assets/<slug>/<path>`; çekirdek bunu zaten kaydetmiştir, yalnızca stilleri bildirirsiniz:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Dosya sunmak için kendiniz bir rota kaydedin (izin denetimi gerektiğinde ya da dosyalar `assets/` altında olmadığında). Çekirdeğin `/plugin-assets/` yolu yalnızca beyaz listedeki türleri sunar (css, js, görseller, yazı tipleri, json); yollar `assets/` dışına çıkamaz.

Ayrıntılar: [Şablonlar ve kaynaklar](templates-and-assets.nomen).

## Tam bir örnek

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

`Response::view('@<slug>/<模板>', $数据, 'default')` sitenin varsayılan yerleşimini kullanır; eklentiyle birlikte bir yerleşim göndermek için `'@<slug>/<布局名>'` yazın — skin'ler yine de onu geçersiz kılabilir.
