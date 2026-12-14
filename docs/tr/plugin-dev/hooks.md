<h1>Kancalar</h1>

Kancalar, çekirdeğin bilinçli olarak açtığı bağlantı noktalarıdır ve iki türü vardır: `run` "bir şey oldu, haber ver" demektir, `filter` ise "bu değeri hâlâ değiştirebilirsin".

**Şifre doğrulama, iki adımlı doğrulama ve kurtarma incelemesi gibi "geçip geçemeyeceği" konularına hâlâ çekirdek karar verir**; eklentiler kullanıcının doğrulamayı atlamasını sağlayamaz. Bu girişin IP, cihaz veya risk puanına göre önce engellenip engellenmeyeceğine karar vermek istediğinizde `auth.login.pre` / `auth.register.pre` kancalarını kullanın: bunlar yalnızca izin verebilir, reddedebilir veya bir kez daha insan doğrulaması isteyebilir; şifreyi göremezler ve ikinci faktörü atlayamazlar.

## İki anlam

|  | Geri çağırma neyi alır | Geri çağırma ne döndürür | Kimi etkiler |
| --- | --- | --- | --- |
| `run` | Olay parametreleri | `null` / `true` devam eder, `false` kesintiye uğratır | Yalnızca sonraki geri çağırmaları |
| `filter` | Güncel değer + bağlam parametreleri | `null` değiştirmez, diğer değerler yerine geçer | Çekirdeğin aldığı sonucu |

`run` geri çağırması **yalnızca `null`, `true` veya `false` döndürebilir**. Dizi veya dizge gibi başka bir değer döndürürseniz `UnexpectedValueException` fırlatılır ve isteğin tamamı 500 olur — en kolay düşülen tuzak budur; `return $this->log(...)` gibi bir yazım tam da yanlış olandır.

`run` olayları varsayılan olarak kesintiye uğratılabilir (`false` döndüren ilk geri çağırma sonraki tüm geri çağırmaları durdurur). `abortable: false` olarak bildirilen bir olayda `false` döndürmek doğrudan `RuntimeException` fırlatır.

## Manifestte kaydetme

Üç yazım biçimi vardır; öncelik varsayılan olarak 10'dur, sayı küçüldükçe daha önce çalışır:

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

Koda da yazılabilir (`boot` içinde):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

Manifestte ifade edilebilenler için kod yazmaya gerek yok: koddaki kayıtların fark edilmesi daha zordur; sorun giderirken iki yere birden bakmak gerekir.

## Başkalarının geri çağırmalarını kaldırma, değiştirme

Eklentilerin birbirinin kodunu değiştirmesine gerek yok; hangisi daha sonra yüklenirse o, diğerinin taktığı şeyi kaldırabilir:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` gerçekten kaldırılıp kaldırılmadığını döndürür. Alias (`Hooks::alias()`) ile kaydedilen eski adlar da birlikte sayılır; iki yerden de kaldırmanız gerekmez.

Çekirdek davranışını değiştirmek, kendi uygulamanızı `Hooks::EARLY` önceliğine takıp çekirdeğin o geri çağırmasını `remove()` ile kaldırmaktır. Çekirdek geri çağırmalarının kaynağı `core` olarak işaretlenir; `php bin/nomen hooks` ile her olayda kimlerin olduğunu görebilirsiniz.

Öncelik sabitleri: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). Rakam da yazılabilir.

## Geri çağırmada bağlamı değerlendirme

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

- `Hooks::did($event)`: Geçerli istek içindeki tetiklenme sayısı; kesintiye uğrayan da dahil.
- `Hooks::doing($event)`: Şu anda bu olayın geri çağırma yığınında mısınız (iç içe tetiklemede işe yarar).
- `Hooks::current()`: Şu anda çalışan olayın adı; geri çağırma dışındaysa `null` döndürür.

## all: Tüm olayları gören kanca

Hata ayıklarken, izleme noktası koyarken veya istatistik toplarken her olaya ayrı ayrı kanca takmanıza gerek yok:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Her olay tetiklenmeden önce çağrılır ve olay adıyla parametre dizisini alır. **Döndürülen değer her zaman yok sayılır** ve olayı kesintiye uğratamaz — değeri değiştirmek istiyorsanız yine de belirli olaya kanca takın. `all` kendisi tekrar `all` tetiklemez; özyineleme olmaz.

## filter nasıl yazılır

İlk parametre güncel değerdir, sonrakiler bağlamdır:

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

`null` döndürmek değiştirmediğiniz anlamına gelir. "Önce başkaları değiştirsin, ben en son toparlarım" istiyorsanız `priority` değerini büyütün.

**`filter` kancasının döndürdüğü değer aynen kullanılır**; bu yüzden `meta.tags`, `layout.head` gibi kancalara dizge koyarken içindeki kullanıcı girdilerini kendiniz kaçışlamanız gerekir: `htmlspecialchars()`.

## Sık kullanılanlar

### `auth.notice` / `homepage.sections`: Sayfaya bir şeyler ekleme

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` giriş ve kayıt sayfalarının başlığının altındadır; hem PHP hem Vue oluşturmasında geçerlidir ve "bir duyuru asmak" için en zahmetsiz konumdur. `homepage.sections` bir dizidir; HTML parçalarından oluşan bir dizi döndürür ve varsayılan ana sayfa gövdesinin sonuna eklenir.

### `nav.items`: Gezinme çubuğuna bağlantı ekleme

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

PHP yerleşimi ve Vue kabuğu bu sonucu ortak kullanır; bir kez ekleyin, iki tarafta da olur. `href` sitenin iç adresi ya da eksiksiz bir mutlak adres olmalıdır.

### `user.registered` / `user.login.succeeded`: Kendi kaydınızı tutma

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

`run` geri çağırmasının** dönüş değeri yoksa** bu `null` döndürmek demektir; `return true;` dışında bir ifade yazmayın.

### `meta.tags`: meta etiketi ekleme

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

`og:` ile başlayanlar `property` olarak, geri kalanlar `name` olarak çıkarılır. Değerler bir kez kaçışlanır.

### `oauth.authorize.quick`: Onay sayfasını atlama

Bu bir ürün politikası kancasıdır; aldığı ilk parametre `null` olur:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

Döndürülen dizge, entegratöre `spicallogin` parametresi olarak gönderilir; bu yüzden içine kullanıcı bilgisi koymayın. Karar mantığını kendiniz açıkça yazmalısınız; varsayılan olarak `null` döndürmek en güvenlisidir.

Daha önce yetkilendirilmiş uygulamalar doğrudan yönlendirilir (kullanıcı daha önce onaylamıştır); henüz yetkilendirilmemiş olanlarda önce bir ara sayfa (işaretleme animasyonu) gösterilir, ardından otomatik gönderim yapılır. Ara sayfa `spicallogin` taşımaz; böylece entegratör bir kez daha bildirim açmaz.

### `oauth.authorize.quick.settings`: Ara sayfanın ayar girişi

Ara sayfada "hızlı girişi istediğiniz zaman ayarlardan kapatabilirsiniz" yazar; bu kanca bağlantının nereye gideceğini belirler:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Yalnızca `oauth.authorize.quick` hızlı girişi onayladığında ve ara sayfa oluşturulacaksa tetiklenir. Çekirdekte hiçbir eklentinin ayar sayfası adresi sabitlenmez.

### `oauth.scopes`: Eklentinin kendi scope'unu eklemesi

Eksiksiz "scope =\> yetkilendirme sayfası açıklaması" tablosunu döndürür. Çekirdekte `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys` hazır bulunur; eklenti kendi kaydını eklemesi yeterlidir. Yetkilendirme sayfası, uygulama kaydı ve OIDC keşif belgesi bunu birlikte okur:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

Scope yalnızca "alınıp alınamayacağını" belirler; verileri `userinfo.claims` (`/api/userinfo`) veya `oidc.claims` (id\_token) içinde kendiniz eklemeniz gerekir. Uygulama tarafı ayrıca kayıt sırasında bu scope'u işaretlemelidir; aksi halde yetkilendirme isteğindeki scope atılır.

## Giriş / kayıt risk kontrolü: `auth.login.pre` / `auth.register.pre`

Bu ikisi "önce engelle" kancalarıdır; bir dizi döndürürler:

| Anahtar | Açıklama |
| --- | --- |
| `decision` | `allow` (izin ver), `block` (reddet), `challenge` (insan doğrulaması iste), `degraded` (bağımlı hizmet kullanılamıyor) |
| `message` | Kullanıcıya gösterilecek hazır metin; boş bırakılırsa çekirdek kendi yedek metnini kullanır |
| `payload` | Yalnızca AJAX hata yanıtına eklenir; ön uç kendisi işlesin (örneğin iş kanıtı tetikleme) |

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

`auth.login.pre` şifre, e-posta doğrulama kodu ve üçüncü taraf girişini kapsar; `auth.register.pre` çekirdek kayıt sayfasını ve üçüncü taraf üzerinden ilk hesap oluşturmayı kapsar. `context` içinde `identifier`, `accounts` (yalnızca `id` / `username` / `email`), `ip`, `user_agent` verilir; **şifre yoktur**. `challenge` döndürmek, bu istemcinin bir sonraki denemesinde resim doğrulaması istenmesini sağlar.

Risk kontrol hizmeti kendisi kullanılamadığında açıkça bir politika seçin: `allow` (izin ver) ya da `degraded` (reddet ve hizmetin kullanılamadığını bildir) döndürün. İstisnaların kancanın dışına taşmasına izin vermeyin — bu, herkesin girişini 500 yapar.

Başarısızlık sayısını kaydetmek ya da risk kontrol sonucunu bildirmek için `auth.login.failed` (`message, userId, context`) kullanın. Başarılı giriş için `user.login.succeeded`, başarılı kayıt için `user.registered` kullanın.

`auth.page` (`page, context`) giriş / kayıt / geçici anahtar sayfası oluşturulmadan önce tetiklenir; cihaz çerezi koymak veya doğrulama durumunu önceden hazırlamak için uygundur. Yalnızca bu sayfalar gerçekten oluşturulduğunda çalışır, her istekte değil.

## Şifre / kurtarma akışını engelleme: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Bu üç kanca, giriş risk kontrolüyle aynı karar biçimini kullanır; ancak **`challenge` yoktur** — şifre ve kurtarma akışlarında insan doğrulama girişi yoktur. `decision` yalnızca `allow` (izin ver), `block` (bu işlemi durdur) veya `degraded` (bağımlı hizmet kullanılamıyor) olabilir; `message` hazır metindir, `payload` yalnızca AJAX hata yanıtına eklenir.

`user.password.change.pre`, şifre yeni karmaya yazılmadan önce tetiklenir ve dört girişi kapsar; `context.source` değerine bakarak ayırt edin: `settings` (ayarlar sayfasında şifre değiştirme), `recovery` (kurtarma akışında şifre değiştirme), `email_code` (e-posta doğrulama koduyla sıfırlama), `admin` (yönetici sıfırlaması; ayrıca `admin_id` / `admin_username` verir). `context.new_password`** düz metin yeni şifredir**; zayıf şifre / sızan veritabanı karşılaştırması için uygundur; eklenti bunu günlüğe yazmamaya dikkat etmelidir. Çekirdeğin uzunluk, şifre onayı ve eski şifre denetimleri tümüyle bundan önce tamamlanır; eklenti, "doğrulama geçti ama politika izin vermiyor" durumunu engeller.

`recovery.submit.pre`, kurtarma itirazı veritabanına yazılıp bildirim gönderilmeden önce tetiklenir; `context` içinde `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip`, `user_agent` bulunur. Engellenirse itiraz sayfasına geri dönülür ve doldurulmuş içerik korunur; iş talebi oluşmaz.

`recovery.review.pre`, yönetici kurtarma bağlantısını onaylamadan / reddetmeden / yeniden göndermeden önce tetiklenir; `context.action` değeri `approve` / `reject` / `resend` olur; ayrıca `request` (iş talebi satırı), `user` (hesap satırı), `admin_id`, `admin_username`, `note` verir. "Yüksek riskli iş talepleri iki kişi tarafından onaylanmalı" gibi site politikaları için uygundur.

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

## İnsan doğrulaması: `auth.human_check`

Siteniz çekirdeğin aritmetik doğrulaması yerine PoW, üçüncü taraf doğrulama gibi yöntemler kullanmak istiyorsa bu filter'ı kullanın:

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

- `required`: Bu sefer doğrulama gerekli mi; `false` olduğunda sayfa giriş kutusunu göstermez.
- `verified`: Eklenti insan doğrulamasını tamamlamış; `true` olduğunda çekirdek doğrulamayı yeniden denetlemez.
- `context.page` değeri `login` / `register` olur; `context.stage` ise `render` (sayfa oluşturma) / `verify` (gönderim sırasında) olur.
- Varsayılan değer, çekirdeğin önceki davranışıdır: girişte IP sıklığına göre karar verilir, kayıtta her zaman istenir. Dizi olmayan bir değer döndürülürse veya istisna oluşursa varsayılan değer uygulanır.

## SEO ve yanıt başlıkları

### `meta.robots`: noindex'i kontrol etme

Bir yönerge dizisi döndürür. Yönetim paneli yerleşimi varsayılan olarak zaten `noindex, nofollow` içerir; diğer sayfalar için yola göre karar verilebilir:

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

Yönergeler `<meta name="robots" content="noindex, nofollow">` şeklinde birleştirilir; boş bir dizi, bu satırın çıktılanmaması demektir. `meta.tags` da `robots` değerini değiştirebilir, ancak `meta.robots` daha açıktır; yola göre karar verirken onu öncelikli kullanın.

### `http.headers`: CSP, HSTS gibi yanıt başlıkları

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` değeri `view` / `json` / `redirect` olur. Değerler bir dizi ise aynı adlı birden çok başlık olarak gönderilir; başlık adı ve değerlerindeki satır sonları temizlenir.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): Tüm sayfanın HTML'i çıktılanmadan önce; analiz betiği enjekte etmek veya bağlantıları topluca değiştirmek için uygundur.
- `robots.txt` (`body`): Eksiksiz gövdeyi döndürür; `Disallow` eklenebilir.
- `sitemap.xml` (`xml`): Eksiksiz XML döndürür.

## İstek yaşam döngüsü

Bu kancalar belirli bir işlevle ilgilenmez; **isteğin kendisi** için bağlantı noktaları sunar:

| Kanca | Tür | Parametreler | Kullanım |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | Rota eşleştirmeden önce; `false` döndürmek yanıtı zaten gönderdiğiniz anlamına gelir, eşleştirme yapılmaz |
| `route.not_found` | run | `method, path` | Hiçbir rota eşleşmediğinde, ortak 404'ten önce; `false` döndürmek sizin ilgilendiğiniz anlamına gelir |
| `api.request` | filter | `params` | `/nomen-api` parametreleri birleştirildikten sonra, doğrulamadan önce; parametreleri değiştirebilir |
| `api.response` | filter | `data` | `/nomen-api` normal yanıtı kodlanmadan önce |

`request.before` bakım sayfası, IP engelleme ve tüm siteyi yönlendirme için uygundur; `route.not_found` özel kalıcı bağlantılar ve eski adres yönlendirmeleri için uygundur. İkisi de `false` döndürdüğünde **yanıtı kendiniz göndermek zorundasınız** (`Response::redirect()` / `Response::view()` / `echo` fark etmez), aksi halde ziyaretçi boş bir 200 görür.

## Hesap değişikliği bildirimleri

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`), `user.deleted` (`userId, username, email`) ilgili işlem başarılı olduktan sonra tetiklenir. `source` değeri `settings` / `recovery` / `email_code` olur; şifre değişikliğinin kaynağını ayırt etmek gerektiğinde kullanılır. Avatar kancası dosya adını verir, `/assets/avatars/` öneki olmadan. Bu kancalar veritabanına yazımdan sonra çalışır; hesap silme kancası silmeden önce çalışır.

## Eklentinin kendi kancaları

Eklentiler başka eklentilerin bağlanabilmesi için kendi kancalarını da açabilir. Önce `plugin.json` içinde bildirin:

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

Değer olarak dizge yazmak tek cümlelik bir açıklama olur; nesne yazmak `type` (`run` / `filter`), `args` ve `since` alanlarını içerebilir.

Kurallar:

- Kanca adı, eklenti slug'ı ve nokta ile başlamalıdır (`bookmarks.`); kurallara uymayan adlar için çekirdek bir günlük kaydı düşer ve onu atlar.
- Bildirim yalnızca kayıttır; gerçek tetikleme yine `Hooks::run()` / `Hooks::filter()` çağrısıyla olur:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- `boot` içinde kodla da kaydedebilirsiniz, etkisi aynıdır:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Diğer eklentiler sıradan bir kanca gibi abone olur; manifest'teki `hooks` bölümüne ya da `boot` içine yazabilirler.
- `php bin/nomen hooks` çekirdek kanca kataloğunu (tür, parametreler), **çalışma zamanındaki** dinleyicileri, eklentilerin hangi kancaları bildirdiğini, hangilerinin kullanımdan kaldırıldığını listeler; `php bin/nomen hooks bookmarks.saved` ile tek bir kancanın türünü, parametrelerini ve dinleyicilerini görebilirsiniz. Çekirdek kataloğu `src/HookCatalog.php` tarafından sağlanır; docgen bunu `hooks.json` üzerinden üretir ve CI, güncelliğini yitirip yitirmediğini denetler.

### Yeniden adlandırma ve kullanımdan kaldırma: `Hooks::alias()`

Kanca adını değiştireceğinizde eski adı doğrudan silmeyin — eski eklentiler sessizce çalışmayı durdurur. Bir alias ekleyin:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

İki yönde de geçerlidir: yeni ad tetiklendiğinde eski dinleyiciler çalışmaya devam eder, eski ad tetiklendiğinde yeni dinleyiciler de çalışır; eski ad ilk kez kullanıldığında `error_log` içine bir kullanımdan kaldırma uyarısı yazılır. **Parametreler uyumlu kalmalıdır**; alias yalnızca adı değiştirir, parametre sırasını ve anlamını değiştirmez.

## Tüm kancalar

Alana göre gruplanmış eksiksiz liste (tür, parametreler, zamanlama, tetikleyen dosya) [Kanca referansı](../hooks/index.nomen) içindedir; bu belge üretilir, kodda bir kanca silinip belge güncellenmezse CI hata verir.

## Hata ayıklama

Önce eklentinin yüklendiğini doğrulayın:

```bash
php bin/nomen plugins list
```

Sonra kancanın kaydedilip kaydedilmediğine bakın. En hızlı yol, kendi geri çağırmanızın ilk satırına geçici olarak şunu yazmaktır:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` sunucu hata günlüğüne yazar, sayfada görünmez. Hata ayıklamayı bitirince silmeyi unutmayın.

Kanca, Vue ile oluşturulan sayfalarda çalışmıyorsa önce hangi oluşturma yolunun söz konusu olduğunu ayırt edin: `auth.notice` her iki yolu da kullanır; `admin.*` grubu yalnızca `/api/admin/*` tarafından döndürülen verileri etkiler. Sayfadaki önbellek veya ön uç durumu, kancanın çalışmadığı izlenimi verebilir.
