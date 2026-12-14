<h1>Bir isteğin izlediği yol</h1>

Ziyaretçinin bağlantıya tıklamasından tarayıcının HTML'i almasına kadar, arada sabit on kadar adım vardır. «Neden burada çalışmıyor» veya «Neden başka bir sayfaya yönlendiriliyorum» gibi sorunları incelerken bu sırayla gözden geçirmek, her yere `var_dump` eklemekten daha hızlıdır.

## Aşamalar

| # | Nerede | Ne yapar |
| --- | --- | --- |
| 1 | nginx | Statik dosyalar doğrudan gönderilir; `try_files` diğer istekleri `public/index.php` dosyasına iletir |
| 2 | `public/index.php` | Kurulu olup olmadığını kontrol eder; kurulu değilse `/nomen-install/` adresine 302 yapar |
| 3 | Aynı yer | `src/I18n.php` dosyasını yükler; genel `t()` burada tanımlanır |
| 4 | Aynı yer | Güvenlik yanıt başlıklarını (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) çıkarır |
| 5 | `Session::start()` | Çerezi okur, oturumu geri yükler, `login_ttl` / `login_max_ttl` değerlerine göre yenilenip yenilenmeyeceğine karar verir |
| 6 | `I18n::init()` | Dili belirler: `?lang` \> hesap tercihi \> çerez \> tarayıcı \> site varsayılanı |
| 7 | `Plugins::boot()` | `config/plugins.php` dosyasını okur, `requires` bölümünü doğrular, autoload / hook / özel sayfa / yönetim sayfası / mount noktalarını kaydeder, ardından her eklentinin `boot` yöntemini çağırır |
| 8 | Çekirdek `Nav::add()` vb. | Çekirdek gezinmesini ve yönetim menüsünü kaydeder |
| 9 | İki kapı | E-posta doğrulanmamış → `/activate`; kurtarma modu → `/recovery/secure` |
| 10 | `new Router()` | Eklenti rotaları önce yüklenir, çekirdek rotaları sonra yüklenir (aynı adlı çekirdek rotası üstüne yazar); yönetim eklentisi sayfa rotaları çekirdekten önce gelir |
| 11 | `Router::dispatch()` | Tam eşleşme → parametreli eşleşme → hiçbiri eşleşmezse 404 |
| 12 | Kontrolör | Veritabanını sorgular, CSRF'yi doğrular, verileri hazırlar |
| 13 | `Response::view()` | `Skins::template()` şablonu bulur → `$content` olarak işler → `Skins::layoutFile()` Layout'u bulur → çıktıyı verir |
| 14 | `Url::filterHtml()` | Pseudo-static olmayan modda site içi bağlantıları yeniden yazar ve tarayıcıya iletir |

## İki kapı (9. adım)

Bu iki bölüm, **rotalamadan önce** çalışır; bu yüzden eklenti sayfaları da onların kapsamındadır.

**E-posta doğrulama kapısı**: Oturum açmış ancak hiçbir alıcı adresi doğrulanmamış hesaplar, etkinleştirme akışının kendi sayfaları dışında her zaman `/activate` adresine 302 yapar. Beyaz liste `/activate*`, `/logout` ve `/settings/emails/verify*` adresleridir.

İki istisna engellenmez:

- `/nomen-api*`: Site API'si yetkiyi kendi jetonuyla (token) değerlendirir; etkinleştirme sayfasına yönlendirilirse programatik erişim imkânsız olur.
- `/.well-known/openid-configuration` ve `/oidc/*`: OIDC keşif belgesi ve açık anahtarı anonim olarak erişilebilir olmalıdır.

**Kurtarma modu kapısı**: Hesap güvenlik onarım akışına girdikten sonra **sayfa tipi GET** isteklerinin tümü `/recovery/secure` adresine çekilir; yalnızca şunlara izin verilir: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`. POST / AJAX engellenmez — onarım eyleminin kendisi POST'tur; engellenirse arayüz kullanılamaz hâle gelir.

Bu iki durumu eklentinin içinde kendiniz denetleyin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## Rota sırası

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

Eklenti rotaları önce kaydedilir; ancak çekirdek daha sonra kaydolurken **aynı adlı tam yol** ile onları ezer. Dolayısıyla:

- Eklenti, `/login` ve `/oauth/*` gibi çekirdek girişlerini ezemez; bu bilinçli bir tercihtir;
- Tersine, eklenti çok geniş bir joker (wildcard) rota ile çok sayıda adresi yakalayabilir; bunu yapmayın.

## İşleme (render)

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: geçerli tema → varsayılan tema → çekirdek `templates/` dizini.
1. `extract($data)` çağrısından sonra şablon `require` edilir ve `$content` olarak arabelleğe alınır.
1. `Skins::layoutFile('default')`: geçerli tema → **varsayılan tema** (çekirdekte bir yedek yoktur, bu yüzden temanın üç Layout'u kendisinde bulunmalıdır).
1. Layout çıktısı arabelleğe alınır ve tamamı `Url::filterHtml()` üzerinden geçer — site içi bağlantılar yalnızca pseudo-static olmayan modda değiştirilir.

`Response::viewPartial()` birinci ve ikinci adımları uygular, Layout ile sarmalamaz ve doğrudan bir dize döndürür. Eklenti kendine parça oluştururken bunu kullanır.

## Hook hangi adımda çalışır

| Hook | Zamanlama |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | Kontrolörde, oturum değişikliğinden önce ve sonra |
| `nav.items` | Layout, `Nav::items()` çağırdığında |
| `layout.head` / `layout.body.start` / `layout.body.end` | Layout işlenirken (tema tarafından çağrılır) |
| `footer.links` / `footer.html` | `Footer::render()` |
| `homepage.sections` / `homepage.links` | Ana sayfa işlenirken |
| `admin.*` | `/api/admin/*` veri döndürmeden önce |
| `meta.tags` | head içindeki meta birleştirildikten sonra |

Tam liste için [hook referansına](../hooks/index.nomen) bakın.

## Sorun giderme sırası

Bir sorun oluştuğunda önce hangi adımda olduğunu bulun:

| Belirti | Yaklaşık hangi adım |
| --- | --- |
| Sürekli `/activate` adresine 302 | 9. adım, e-posta kapısı |
| Sürekli `/recovery/secure` adresine 302 | 9. adım, kurtarma modu |
| 404 ama adres doğru | 11. adımda eşleşme yok (eklenti rotası kayıtlı değil mi? pseudo-static ayarlanmamış mı?) |
| 500 ve sayfa yalnızca düz metin | `ErrorPage` devreye girer; hata günlüğüne bakın |
| Stiller yüklenmiyor | 1. adım (nginx, `/plugin-assets/` yolunu engelliyor) veya 13. adım (kaynak kaydedilmemiş) |
| Site içi bağlantıların tümü `?page=` biçimine dönüştü | Pseudo-static olmayan mod açık; bu normaldir |
