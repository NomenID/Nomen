<h1>Bot anahtarları</h1>

Betikler, CI işleri veya AI araçları için kısıtlı anahtarlar. Anahtarlar yalnızca bu sitede verilir; bir kaynak sitesi anahtarı aldığında burada doğrular. Bu site, kaynak sitesi adına gerçek işlemleri yürütmez.

Bu isteğe bağlı bir özelliktir, varsayılan olarak kapalıdır. Açma yöntemi: `config/installed.php` içindeki `features` bölümüne `'botkeys' => true` ekleyin veya `FEATURE_BOTKEYS=1` ayarlayın. Yeni kurulan siteler kurulum sihirbazının «Uzantılar» adımında bunu işaretleyebilir.

## Anahtarlar

- Biçim: `clbk_` artı 43 karakterlik rastgele bir dize; yalnızca oluşturma sırasında bir kez gösterilir ve veritabanında yalnızca SHA-256 karması saklanır.
- Her anahtar bir kullanıcıya aittir ve aynı anda birden çok platformu kapsayabilir (bu site / ekosistem siteleri); her platform kendi scope kümesini ve isteğe bağlı bir kaynak izin listesini taşır.
- Geçerlilik, verilirken sabitlenir ve sonrasında yalnızca görülebilir: gün olarak (varsayılan 30, seçenekler 1 / 7 / 30 / 90), belirli bir bitiş tarihiyle veya süresiz (site yapılandırması `ttl.allow_never` kapalıyken bu seçenek kaybolur). Varsayılan üst sınır 90 gündür; `ttl.max_days` en fazla 365'e çıkarılabilir.
- Süresi dolan anahtarlar otomatik olarak iptal edilir: zamanlayıcı (scheduler) her saat süresi geçmiş anahtarları `expired` olarak işaretler; doğrulama uç noktası süresi dolmuş anahtarları zaten reddeder, bu adım yalnızca listedeki durumu doğru tutar.
- Verildikten sonra ad, platformlar, izinler, kaynak izin listesi ve «Tam erişim» anahtarı değiştirilebilir; zaten iptal edilmiş veya süresi dolmuş anahtarların yalnızca adı değiştirilebilir.
- Tam erişim, anahtara özgü bir anahtardır: açıldığında anahtarın kapsamındaki yazma işlemleri, her işlem için onay alınmadan doğrudan yürütülür (yıkıcı eylemler dahil). Hem verilirken hem düzenlenirken 5 saniyelik risk uyarısının tamamı okunmalıdır; geri sayım yalnızca ön uçta bulunur.
- İptal anında yürürlüğe girer. İptal veya süre sonundan sonra anahtar sayfada «silinebilir» — yalnızca anahtarın satırı silinir; etkinlik günlüğü ve onay kayıtları kalır.
- Giriş noktası: **Ayarlar → Bot keys** (`/settings/bot`). `/bot` yeni adrese yönlendirir; onay sayfası hâlâ `/bot/approvals/{uid}` adresindedir.

Anahtar verme ve yönetme web sayfaları, `features.botkeys` özelliğinin açık olmasını gerektirir; bir OAuth uygulamasının kullanıcılara anahtar verebilmesi için `bot.keys` öğesinin uygulamanın istemci scope'larına kaydedilmesi ve `config/botkeys.php` içindeki `clients` bölümünde karşılık gelen audience ile eşlenmesi gerekir (eklentiler `bot.clients` kancasıyla da kaydolabilir — aşağıdaki «Genişletme noktaları» bölümüne bakın). Bir uygulamanın verdiği anahtarlar yalnızca o uygulamanın kendi platformunda kalabilir ve kullanıcılar bunları sayfadan başka bir platforma taşıyamaz.

`bot.keys`, yetkilendirme sayfasında **yüksek riskli** olarak listelenir: varsayılan olarak işaretli değildir ve işaretlenmesi göndermeden önce bir onay daha gerektirir. Risk seviyeleri [OpenID Connect](oidc.nomen) belgesinde «scope ve risk» bölümündedir. Hızlı giriş eklentisi kurulu sitelerde birinci taraf uygulamalar tüm onay sayfasını atlar, bu nedenle kullanıcı bu bildirimi hiç görmez.

## Kullanıcılar nasıl kullanır

**Ayarlar → Bot keys** öğesini açın, bir ad girin, platformları işaretleyin, her platformda izinleri «kaynak → seviye» sırasına göre seçin (yok / okuma / yazma, yazma okumayı içerir), gerekirse site izin listesini işaretleyin ve sonra geçerliliği seçin. Bu anahtarın yazma işlemlerinin onaysız olması için «Tam erişime izin ver» seçeneğini açın ve 5 saniyelik uyarıyı okuduktan sonra onaylayın. Anahtar yalnızca bir kez gösterilir.

Her platformun izin tablosunun altında sabit bir satır vardır: «Bu BotKey tarafından oluşturulan içerik», her zaman işaretlidir ve işareti kaldırılamaz. Bu satır yalnızca bu anahtarın erişebildiği kaynakları genişletir, ek izin vermez: yalnızca okuma seçilirse kendi oluşturduklarınız bile salt okunurdur; yazma izni varsa kendi oluşturduklarınız site izin listesiyle kısıtlanmaz.

Liste her anahtar için durumu (etkin / süresi dolmuş / iptal edilmiş), platformları, izin özetini, oluşturma zamanını, süre sonunu ve son kullanım zamanını gösterir. Etkin anahtarlar düzenlenebilir veya iptal edilebilir; süresi dolmuş ve iptal edilmiş olanlar silinebilir.

Varsayılan olarak, bir botun yazma çağrıları doğrudan yürütülmez: bot `202` ve bir onay adresi alır, kullanıcı `/bot/approvals/{uid}` adresindeki özeti inceler ve onaylar, ardından sunucu saklanan girdiyi yürütür ve bot sonucu yoklar. Anahtarda tam erişim varsa bu adım atlanır.

Onaylar, kişinin kimliğini doğrulamasını gerektirir: 2FA açıksa son 10 dakika içinde doğrulama yapmış olmalıdır; kapalıysa son 10 dakika içinde yeniden oturum açmış olmalıdır.

## Bu sitenin örnek scope'ları

Çekirdek yalnızca bir «bu site işlemleri» kümesi içerir — hiçbir üçüncü taraf sitesinin işi yoktur:

| Scope | Kaynak grubu | Seviye | Ne yapabilir |
| --- | --- | --- | --- |
| `site.authorizations.read` | Yetkilendirilmiş uygulamalar | Okuma | Geçerli kullanıcının yetkilendirdiği uygulamaları listeler |
| `site.authorizations.revoke` | Yetkilendirilmiş uygulamalar | Yazma | Bir uygulamanın yetkilendirmesini ve belirteçlerini iptal eder |
| `site.apps.read` | Geliştirici uygulamaları | Okuma | Size ait açık platform uygulamalarını listeler |
| `site.apps.write` | Geliştirici uygulamaları | Yazma | Size ait açık platform uygulamalarını oluşturur / değiştirir / siler |

Her yazma onaydan geçer: bot `POST /bot-api/v1/actions` çağrısını yapar, `202` ve bir onay adresi alır; kullanıcı onayladıktan sonra sunucu saklanan girdiyi yürütür ve bot `GET /bot-api/v1/operations/{uid}` uç noktasını yoklar.

Bir anahtar üzerinden oluşturulan açık platform uygulamaları, anahtarın uid değerini `oauth_clients.created_by_bot_key` içinde kaydeder; `apps.list` yanıtında `owned_by_key` hangi uygulamaların bu anahtarın kendisi tarafından oluşturulduğunu işaretler.

## Genişletme noktaları

Çekirdek dört konunun tamamı için — platformlar, izinler, kaynaklar, onaylar — kanca bırakır, böylece eklentilerin çekirdek koduna dokunması gerekmez:

| Kanca | Tür | Amaç |
| --- | --- | --- |
| `bot.scopes` | filter | Ekosistem platformları için audience / scope eklemek veya label / risk / group değiştirmek |
| `bot.clients` | filter | Site yapılandırmasına dokunmadan «OAuth istemcisi → verilebilir platform» eşlemeleri eklemek |
| `bot.resources` | filter | Bir platformun kaynak listesini devralmak; yalnızca `null` dönüşü yapılandırmadaki sağlayıcıya düşer |
| `bot.resource.allowed` | filter | `sites` dışındaki kaynak türlerini doğrulamak (projeler / depolar / kanallar) |
| `bot.key.create` | filter | Oluşturmadan önce `plan` öğesini incelemek / değiştirmek (ad, platformlar, geçerlilik, `full_access`) veya reddetmek için istisna fırlatmak |
| `bot.action` | filter | Bu sitenin eylemlerini kaydetmek, değiştirmek veya kaldırmak |
| `bot.action.approval` | filter | Bir eylemin bu kez onay gerektirip gerektirmediğine karar vermek |
| `bot.approval.ttl` | filter | Onay geçerliliğini ayarlamak (60–3600 saniye) |
| `bot.verify` | filter | Doğrulama yanıtı kaynak sitesine dönmeden önce kararı değiştirmek |

Birkaç kural:

- **Kaynak listeleri**: `bot.resources` öğesinin başlangıç değeri `null`'dur. Dizi döndüren bir eklenti devralır (boş dizi, platformun seçilebilir kaynağının olmadığı ve sağlayıcıya sorulmayacağı anlamına gelir); yalnızca `null` dönüşü `config/botkeys.php` içindeki `provider` öğesine düşer. Bir eklentinin yeni platformu, verme sayfasının o bloğu işlemesi için `bot.scopes` içinde yalnızca `resources.label` gerektirir.
- **Sites dışı kaynaklar**: `bot.resource.allowed`, çekirdeğin hesapladığı boole değerini alır ve izin verebilir veya reddedebilir. Kaynak sitesi `/bot-api/verify` çağrısında yine yalnızca bir `resource` dizesi iletir; nasıl yorumlanacağı eklenti ile kaynak sitesi arasında anlaşılır.
- {b}Oluşturma öncesi kontroller{/code}: `bot.key.create` tarafından döndürülen `plan` çekirdek tarafından yeniden doğrulanır — bir eklenti bunu kullanarak var olmayan scope'lar ekleyemez, bir istemciye başka platformlar iliştiremez veya geçerliliği sitenin üst sınırının ötesine uzatamaz.
- {b}Onay politikası{/code}: `BotActions::register()` öğesinin 6. bağımsız değişkeni `'always'` / `'never'` / bir geri çağırma olabilir. Varsayılan riski izler (okumalar doğrudan yürütülür; yazmalar ve yıkıcı eylemler onay gerektirir). `bot.action.approval` son kapıdır — `false` dönüşü yıkıcı eylemlerin bile doğrudan yürütülmesini sağlar, bu yüzden bağlamadan önce düşünün.
- **Tam erişim**: anahtarda `full_access` varsa varsayılan onay tamamen atlanır (yıkıcılar dahil); bir eklenti yine de `bot.action.approval` üzerinden `true` döndürerek bir eylemi onaya geri gönderebilir. Bu anahtar, anahtarın scope'larını genişletmez — yalnızca her seferinde bir insana sormayı bırakır.
- {b}Olay saklama{/code}: zamanlayıcı her saat `events.retention_days` değerine göre `bot_events` tablosunu temizler (varsayılan 90 gün; `0` hiç temizleme anlamına gelir).

## Kaynak siteleri için yapılandırma

Siteye özel bir dosya, `config/botkeys.php` (yükseltmelerde üzerine yazılmaz):

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- `scopes` öğesinin anahtarları, kaynak sitesinin tanıdığı scope'lardır; kaynak sitesi de aynı kataloğu tutar ve iki taraf da bu sitenin `/bot-api/scopes?audience=...` yanıtını esas alır.
- `group` / `level` isteğe bağlıdır: yazılırsa izin tablosunun bir satırında birleşirler, `level` ise `read` veya `write` olur; yazılmazsa her scope kendi satırını alır — eski düzen. `own` çekirdek tarafından otomatik eklenir, burada bildirmek gerekmez.
- `resources` yalnızca «siteye göre seçim» gerektiren audience'lar için yazılır. `provider`, kaynak sitesinin salt okunur liste uç noktasıdır; istekler `X-Bot-Key` taşır (değer, `provider_key_env` öğesinin işaret ettiği ortam değişkeninden gelir).
- `clients`, hangi OAuth uygulamasının hangi audience için anahtar verebileceğine karar verir; kayıtlı olmayan istemciler `bot.keys` öğesini asla alamaz.

## Doğrulama uç noktası

Kaynak sitesi, kendi OAuth `client_id` / `client_secret` bilgileriyle Basic kimlik doğrulaması yapar:

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

Yanıt:

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` ve `key.resources` yalnızca çağıranın platformunu içerir; `key.uid`, kaynak sitesinin «bunu hangi anahtar oluşturdu» bilgisini kaydettiği temeldir ve `can_manage_own` yalnızca `own` öğesinin listede olup olmadığıdır. Geçersiz / süresi dolmuş / iptal edilmiş bir anahtar `200` + `{"active": false}` döndürür; yanlış istemci kimlik bilgileri `401` döndürür. Hem `sub` hem de `id`, çağıran istemci başına üretilen uygulama kapsamlı öznelerdir ve `/api/userinfo` ile tutarlıdır.

## Kaynak sitesi entegrasyon kontrol listesi

1. Nomen / ID yönetiminde kaynak sitesinin OAuth istemcisine `bot.keys` ekleyin.
1. `config/botkeys.php` içindeki `audiences` altında scope kataloğunu tanımlayın ve `clients` içinde istemciyi bir audience ile eşleyin.
1. Kaynak sitesi `client_id` / `client_secret` bilgilerini yalnızca sunucu tarafı yapılandırmasında saklar.
1. Her istekte önce `/bot-api/verify` öğesini hem scope hem resource ile çağırın.
1. `user.sub` öğesini kaynak sitesinin yerel hesabına eşleyin; yerel hesap yoksa kullanıcıdan bir kez oturum açmasını isteyin.
1. Kaynak oluştururken `key.uid` değerini oluşturan olarak saklayın; değiştirilip değiştirilemeyeceğine / silinip silinemeyeceğine karar verirken `scope_ok` yanında «bunu bu anahtar mı oluşturdu» öğesine de bakın.
1. Yazma işlemlerini kuyruğa alın ve `202` + onay adresi döndürün; yürütmeden önce anahtarı ve yük karmasını yeniden doğrulayın.
1. Onay sayfası işlem özetini, kaynak IP'yi ve anahtar önekini gösterir; onaylamadan önce yakın zamanda oturum açma isteyin.
1. Olayları kaydedin, ancak ham anahtarı asla kaydetmeyin.

## Sorun giderme

| Belirti | Önce şuna bakın |
| --- | --- |
| `active:false` | Anahtar süresi dolmuş veya iptal edilmiş ya da bu platform anahtarda yok |
| `scope_ok:false` | İstenen scope, anahtarın o platform için izinlerinde yok |
| `resource_ok:false` | Kaynak, verilirken işaretlenen izin listesinde değil ve bu anahtar tarafından oluşturulmamış |
| 401 | Kaynak sitesinin `client_id` / `client_secret` bilgileri yanlış |
| 503 | Kaynak sitesi doğrulama uç noktasına ulaşamıyor veya kendi yapılandırması eksik |
| Kullanıcı eşleşmiyor | Kullanıcı kaynak sitesinde hiç oturum açmadı veya `sub` eşlemesi yok |
| Listede durum yanlış | Zamanlayıcı çalışmıyor: crontab her dakika `php bin/nomen schedule run` çağırmalı |

## Eklenti kancaları

- `bot.scopes`: audience / scope eklemek veya değiştirmek.
- `bot.clients`: OAuth istemcisi → platform eşlemeleri eklemek.
- `bot.resources`: verme sayfasının kaynak listesini devralmak; `null` dönüşü sağlayıcıya düşer.
- `bot.resource.allowed`: `sites` dışındaki kaynak türlerini doğrulamak.
- `bot.key.create`: oluşturmadan önce doğrulamak / sıkılaştırmak; istisna fırlatarak reddedebilir.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: verme, düzenleme, iptal veya silme sonrasında.
- `bot.verify`: doğrulama yanıtı döndürülmeden önce kararı değiştirebilir.
- `bot.action`: bu sitenin eylemlerini kaydetmek veya değiştirmek.
- `bot.action.approval`: bu eylemin onay gerektirip gerektirmediğine karar vermek.
- `bot.approval.ttl`: onay geçerliliğini ayarlamak.
- `bot.approval.decide`: kullanıcı onayladıktan veya reddettikten sonra.
- `bot.event`: bir olay yazıldıktan sonra.

## Güvenlik sınırları

- Ham anahtar tam olarak bir kez görünür; günlüklere veya etkinlik kayıtlarına asla yazılmaz.
- BotKey bir OAuth belirteci değildir; `/api/userinfo`, parola değişiklikleri, 2FA ve yönetim uç noktaları onu kabul etmez.
- Platformlar, izinler ve kaynak izin listesi verildikten sonra sıkılaştırılabilir; geçerlilik uzatılamaz — yeni bir anahtar verin.
- Tüm yazma işlemleri onay gerektirir ve bir onay, girdinin SHA-256 karmasına bağlıdır; onaydan sonra içeriği değiştirmenin etkisi olmaz.
- Her AI aracına kendi anahtarını verin, en küçük scope ve en kısa geçerlilikle verin ve iş bitince iptal edin.
