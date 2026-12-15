<h1>Manifest alanları</h1>

`plugin.json` katı JSON'dur (`//` yorumu yazılamaz — tek bir bozuk satır ve eklentinin tamamı yüklenmez). En az `name`, `version` ve `autoload` / `boot` öğelerinden en az biri gerekir; gerisini ihtiyaca göre ekleyin.

Skeleton (iskelet) eklentisinin manifesti:

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## Alanlara genel bakış

| Alan | Tür | Açıklama |
| --- | --- | --- |
| `name` | Dize | Görünen ad, `/special/version` sayfasında listelenir |
| `version` | Dize | Eklentinin kendi sürüm numarası, çekirdek sürümüyle ilgisiz |
| `description` | Dize | **İngilizce kaynak cümle olarak yazın**; render edilirken `t()` işlevinden geçer; çeviriler `i18n/<dil>.json` içine konur |
| `license` | Dize | SPDX tanımlayıcısı, örneğin `Apache-2.0`, `GPL-3.0-only` |
| `author` | Dizi | Yazar adı, bir veya daha fazla |
| `homepage` | Dize | Eklenti tanıtım sayfasının adresi, `/special/version` sayfasından bağlanır |
| `requires.Nomen` | Dize | `>=1.2.0`, `>=1.5` gibi sürüm kısıtı; sağlanmazsa eklentinin tamamı atlanır |
| `requires.php` | Dizi | Gerekli PHP uzantıları; biri eksikse atlanır, örn. `["curl", "fileinfo"]` |
| `autoload` | Nesne | PSR-4: ad alanı öneki → dizin, eklenti köküne göre |
| `boot` | Dizi | `[sınıf, yöntem]`, tüm kayıtlar tamamlandıktan sonra bir kez çağrılır |
| `hooks` | Nesne | Olay adı → geri çağırma, bkz. [Hook'lar](hooks.nomen) |
| `nomenCode` | Nesne | Manifest içinde NomenCode etiketlerini / fonksiyonlarını / direktiflerini kaydetme |
| `provides` | Nesne | Kendi tetikleyeceğiniz hook'lar → açıklama; eklenti slug'ı artı nokta ile başlamalı; bkz. [Kendi hook'larınız](hooks.md#kendi-hooklariniz) |
| `specialPages` | Nesne | `/special/<slug>` sayfaları |
| `adminPages` | Nesne | `/admin/<slug>` sayfaları |
| `mounts` | Nesne | Genel bağlantı noktası bildirimleri; yönetim panelindeki «Eklenti bağlama noktaları» sayfası yolları gösterir ve değiştirir |
| `requires.plugins` | Nesne | Bağımlı olduğunuz diğer eklentiler; yükleme sırasını belirler; yoksa yüklenmez |
| `requires.message` | Dize | Ön koşulları NomenCode ile açıklayın; yazılmazsa yönetim paneli durumu bağımlılıklardan otomatik olarak listeler |
| `permissions` | Nesne | Yetenekleri (ability) ve varsayılan izinleri bildirme |
| `settings` | Nesne | Ayar alanlarını bildirme; doğrulama ve kaydetmeyi çekirdek yapar |
| `assets` | Nesne | Bağımlılıklar ve sayfa koşullarıyla stil / betik bildirme |
| `schedule` | Nesne | Zamanlanmış görevleri bildirme |
| `lifecycle` | Nesne | Etkinleştirme / devre dışı bırakma / yükseltme / kaldırma geri çağırmaları |

## requires'un iki türü

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

Sürüm karşılaştırması PHP'nin `version_compare` işlevini kullanır; `>=`, `<`, `^` gibi tüm yazımlar tanınır. quick-build sürüm numaralarında (`1.5.0+qb.20261112`) karşılaştırmadan önce `+` sonrası kısım atılır, bu yüzden qb sürümüne karşı geliştirme yapmak kısıt değişikliği gerektirmez.

**Karşılanmayan bir gereksinim hata sayfası üretmez** — yalnızca `error_log` içinde bir satır, ve `php bin/nomen plugins list` `etkin değil` veya `etkinleştirildi ancak yüklenemedi` gösterir. Bir eklentinin neden tepki vermediğini merak ediyorsanız buradan başlayın.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

Önek `\\` ile bitmeli (JSON içinde kaçışlanmış ters bölü). `Nomen\Plugin\Example\Hooks` sınıfı `src/Hooks.php` ile eşleşir. Dosya adı ve sınıf adı, büyük/küçük harf dahil, birebir aynı olmalı — Linux büyük/küçük harfe duyarlıdır ve Windows'taki küçük harf testleri yanıltır.

Bir eklenti birden çok önek kaydedebilir veya hiç `src/` dizinine ihtiyaç duymayan bir tane yazabilir (`boot` içine yazılan saf hook fonksiyonları).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Kayıt sırası: `autoload` → `hooks` → `provides` (yalnızca kayıt) → `specialPages` → `adminPages` → `mounts` → **`boot`**. Yani `boot` zaten kaydedilmiş her şeyi doğrudan kullanabilir, ama hook içindeki kod `boot` öğesinin çalıştığını varsayamaz (`boot` en son çalışır).

`boot` şunlar için uygundur: rota kaydetme (`Plugins::route()`), yönetim sayfası kaydetme (`Admin::page()`), komut kaydetme (`Plugins::command()`) ve önbellek sürücüsü kaydetme (`Cache::registerDriver()`).

Şunlar için uygun değil: veritabanı sorguları, e-posta gönderme, log yazma. `boot` her istekte çalışır.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- Adres `/special/<slug>`'dir; slug buradaki anahtardır.
- `title` İngilizce kaynak cümle olarak yazılır ve render edilirken `t()` işlevinden geçer.
- `access` `public`, `auth`, `admin` veya `can:bookmarks.manage` olabilir (herhangi biri için `can:a|b` yazın). `admin` oturum açmış ve yönetici olmayı; `can:` oturum açmış ve o yeteneğe sahip olmayı gerektirir; aksi hâlde giriş sayfasına 302 veya 403.
- `handler` bir HTML dizesi döndürür; çekirdek bunu özel sayfanın kabuğuna koyar (`templates/special.php`).

Ayrıntılar: [Sayfalar ve rotalar](pages-and-routes.nomen).

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` dize ise menü metnidir; `false` ise sayfa menüye girmez (yalnızca `/admin/<slug>` adresinden doğrudan erişilebilir).
- `ability`, sayfayı görüntülemek ve veri API'sini çağırmak için gereken yetenektir; yazılmazsa yalnızca `admin.access` istenir. Menüler, sayfa API'si ve denetleyiciler buna göre engellenir.
- `group` kenar çubuğu grup adıdır; yazılmazsa sayfa çekirdek sayfalarının yanında düz durur.
- `order` küçüldükçe sayfa daha önde görünür.

Ayrıntılar: [Yönetim sayfaları](admin-pages.nomen).

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

Bağlantı noktası bir **genel giriş noktası bildirimidir**, rota değildir. Görevi: yönetim panelindeki «Eklenti bağlama noktaları» sayfası eklentinin hangi adresi kapladığını listeler ve site sahibi yolu değiştirebilir; değişiklik `config/plugins/<slug>.json` içine geri yazılır ve eklenti bunu `Plugins::config()` ile yeniden okur.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

Gerçek rotalar yine `boot` içinde `Plugins::route()` ile kaydedilir ve yol `mountUrl()`'dan alınır — sabit kodlamayın.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- Başlangıçta sıralama bu tabloya göre yapılır; kendisine bağımlı olunan eklentiler önce yüklenir.
- Bir bağımlılığın kurulu olmaması, etkin olmaması veya sürümü karşılamaması şu anlama gelir: **bu eklenti hiç yüklenmez**; nedeni `error_log` ve `plugins list` içinde görülür.
- Kısıt yazımı `requires.Nomen` ile aynı: `>=1.4`, `^1.4`, `~1.4.2`; boş dize herhangi bir sürüm anlamına gelir.
- «Varsa kullanılır, yoksa da çalışır» türündeki bütünleştirmeler buraya yazılmaz; `class_exists` / hook'lar ile karar verin.

## requires.message

İsteğe bağlıdır; bu eklentilerin neden gerekli olduğunu açıklayan bir NomenCode parçası. Yönetim panelindeki `/special/plugins` sayfası bunu açıklayıcı metin olarak render eder; yazılmazsa: bağımlılık varsa durum etiketleri listelenir (etkin / kurulu değil / sürüm çok eski / yükleme başarısız), bağımlılık yoksa «Eklenti ön koşulu yok» gösterilir.

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` İngilizce kaynak cümle olarak yazılır ve render öncesinde `t()` işlevinden geçer; çevirmek için cümlenin tamamını (`{}` sözdizimi dahil) eklentinin kendi `i18n/<dil>.json` dosyasına kopyalayın. Sözdizimi için bkz. [NomenCode](../nomencode.nomen).

## nomenCode

Bir eklenti, çekirdeğe dokunmadan kendi NomenCode sözdizimini kaydedebilir. Kurulduktan, etkinleştirildikten ve autoload bağlandıktan sonra çekirdek bunu bu tablodan kaydeder:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`, geri çağırma `($inner, $context)`.
- `functions`: `{references}` / `{references:arg|arg}`, geri çağırma `($args, $context)`.
- `directives`: `@cite|...`, değerler `NomenCode::registerDirective()` seçenekleriyle aynı; çıplak kullanım için `"bare": true` yazın.
- Dize döndüren geri çağırma düz metin olarak kaçışlanır; `['html' => ...]` döndürmek onu olduğu gibi çıkarır.
- `boot` içinde `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` işlevlerini doğrudan çağırabilirsiniz; etkisi aynı. Sözdizimi için bkz. [NomenCode](../nomencode.nomen).

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- Yetenek adları küçük harf, rakam ve nokta kullanır; çekirdek veya diğer eklentilerle çakışmaması için eklenti öneki (`bookmarks.`) önerilir.
- `label` / `description` sözlük anahtarlarıdır, render edilirken `t()` işlevinden geçer.
- `defaults` yalnızca kimsenin kural koymadığı boşlukları doldurur: yönetim panelinde yazılan kurallar ve `config/permissions.php` ikisi de onu ezer. Varsayılan değerleri değiştiren bir eklenti yükseltmesi, site sahibinin değişikliklerini sessizce geri almaz.
- Değerlendirme yine yalnızca yetenekleri esas alır: rota ara yazılımına `['can:bookmarks.manage']` yazın veya kodda `Gate::can('bookmarks.manage')` kullanın. Herhangi bir yetenek için `Gate::canAny()` / `Gate::userCanAny()` ya da `can:a|b` ara yazılımını kullanın.
- Sahiplik denetimi `boot` içinde `Permissions::register('bookmarks.edit', [...], $checker)` çağrısıyla ya da doğrudan `Permissions::owns()` ile kaydedilir.
- `gate.groups` filtre kancası harici kaynaklara göre kullanıcıya grup ekleyebilir/çıkarabilir; `permissions.changed` kural, rol, özel grup ve üyelik değişikliklerinden sonra tetiklenir; önbelleği temizlemek veya harici sistemlerle eşitlemek içindir. İkisi de yalnızca sunucu tarafındaki eklenti kodunda kullanılır.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| Anahtar | Açıklama |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Hiç değer kaydedilmemişse kullanılır; geçersiz bir değer türün varsayılanına döner ve loglanır |
| `label` / `description` | Sözlük anahtarları |
| `required` | Boş gönderildiğinde kaydetmeyi reddeder |
| `secret` | Yönetim panelinden dışa aktarımda geri gösterilmez; yalnızca maske görünür |
| `min` / `max` | Sayısal alanlar için aralık |
| `max_length` | Dizeler için kırpma uzunluğu |
| `pattern` | Dizenin eşleşmesi gereken regex, örn. `/^[a-z0-9-]+$/` |
| `options` | `enum` için aday değerler |

Değerler `config/plugins/<slug>.settings.json` içinde yaşar, eklenti dizininde değil; bu yüzden eklenti yükseltmesi onları üzerine yazmaz. Okuma ve yazma:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

Komut satırı da bunları değiştirebilir:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- Yollar eklentinin `assets/` dizinine göredir; `styles` yalnızca `.css`, `scripts` yalnızca `.js` alır.
- `deps` aynı türden başka bir dosyayı göstererek sırayı garanti eder; yanlış yazım yalnızca loglanır, kaynak kaybolmaz.
- `when` bir yol joker karakteridir, `*` herhangi bir karakterle eşleşir; yazılmazsa tüm sitede yüklenir. `/admin*` hem `/admin` hem `/admin/users` ile eşleşir.
- `priority` küçüldükçe daha önce çıkar; karşılaştırma yalnızca bağımlılık ilişkisi olmayan kaynaklar arasında yapılır.
- `boot` içinde `Plugins::style()` / `Plugins::script()` ile dinamik kayıt yapmaya devam edebilirsiniz; ikisi birleştirilir ve tekrarlar temizlenir.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- Nokta içermeyen görev kimlikleri otomatik olarak `<slug>.` öneki alır; `every` saniye cinsindendir, en az 30.
- `daily_at` sitenin zaman dilimindeki `HH:MM` kullanır; ya o ya `every` seçilir.
- Görevler yönetim ayar sayfasındaki görev listesinde görünür ve `php bin/nomen schedule run` ile de çalıştırılır.
- Daha fazla kontrol gerekirse (dinamik kayıt, koşullu görev ekleme), `schedule.tasks` hook'u hâlâ kullanılabilir.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- Yalnızca `php bin/nomen plugins enable/disable/upgrade/uninstall` komutlarından çalışır; normal istekler onlara dokunmaz.
- Sıra: geçişler (migration) → `install` (yalnızca ilk kez) → `enable`. `enable` ilk kurulum olup olmadığını söyleyen bir argüman alır.
- `upgrade($from, $to)` yalnızca manifest sürüm numarası değiştiğinde çağrılır; `uninstall($purge)` içindeki `$purge`, site sahibinin site yapılandırmasının temizlenmesini istediği anlamına gelir.
- Bir geri çağırma istisna fırlatırsa etkinleştirme / devre dışı bırakma durur; `enabled` listesi yazılmaz.
- Ayrıntılar ve geri alma: [Yaşam döngüsü](lifecycle.nomen).

## Sık karşılaşılan hatalar

| Belirti | Neden |
| --- | --- |
| Eklenti listesi `etkinleştirildi ancak yüklenemedi` gösterir ve log «çağrılamıyor» der | `hooks` içindeki sınıf veya yöntem adı yanlış yazılmış ya da `autoload` öneki `namespace` ile uyuşmuyor |
| Değişiklikler etki etmiyor | Dosyalar var ama `enabled` içine eklenmedi; ya da opcache yenilenmedi |
| `plugin.json` `specialPages` bildirdiği hâlde 404 | Anahtarın büyük/küçük harfleri doğruysa `handler` çağrılabilir mi bakın; özel sayfa slug'ları küçük harfle eşleşir |
| Çin sitesinde açıklama hâlâ İngilizce | `i18n/zh-hans.json` içinde bu kayıt yok; `description` anahtarı İngilizce kaynak cümlenin kendisidir |

Yapılandırma / ortam değişkenlerini okurken, 0 değerinin geçerli olduğu anahtarlarda (bir anahtarın üst sınırı gibi) **`?:` ile geri dönüş yapmayın** — PHP'de `"0"` falsy'dır, bu yüzden kullanıcının ayarladığı 0 sessizce varsayılan değere döner ve hiçbir hata görünmez. Diziler için `??` kullanın, ortam değişkenleri için açık boşluk kontrolü yapın:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
