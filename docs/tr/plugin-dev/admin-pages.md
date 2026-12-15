<h1>Yönetim sayfaları</h1>

Yönetim kabuğu tek sayfalık bir Vue uygulamasıdır; eklenti sayfaları hâlâ **sunucunun döndürdüğü HTML**dir: ön uç `/api/admin/plugin/<slug>` adresinden `{title, description, tabs, body}` bilgisini alır ve `body` içeriğini panele yerleştirir. Yani eklentinin Vue bilmesine gerek yoktur; yalnızca HTML üretmesi yeterlidir.

## Kayıt

Manifeste yazın:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

Ya da `boot` içinde kod yazın (eşdeğer):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Alan | Açıklama |
| --- | --- |
| `title` | Sayfa adı, İngilizce orijinal cümle olarak yazılır; oluşturulurken `t()` işlevinden geçer |
| `description` | Sayfa adının altındaki açıklama satırı; o da `t()` işlevinden geçer |
| `handler` | HTML dizesi döndürür |
| `menu` | Dize = menü metni; `false` = menüye girmez, yalnızca `/admin/<slug>` üzerinden doğrudan erişilir |
| `ability` | İsteğe bağlı. Sayfayı görüntülemek ve veri API'sini çağırmak için gereken yetenek (ör. `bookmarks.manage`); yazılmazsa yalnızca `admin.access` istenir. Menüler, `/api/admin/plugin/<slug>` ve denetleyiciler buna göre engellenir |
| `group` | Kenar çubuğu grubunun adı; yazılmazsa çekirdek sayfalarla birlikte düz sıralanır |
| `order` | Küçükse önde gelir; çekirdek sayfalar 10–30 kullanır |

slug yalnızca `a-z`, `0-9` ve tire kullanabilir; yanlış yazılırsa günlüğe bir kayıt düşer ve sayfa kaydedilmez. Formun gönderdiği POST uç noktasının rotasını kendiniz kaydederken de aynı yetenek ara yazılımını ekleyin; yalnızca sayfa API'sini kısıtlamayın.

## Sekmeler

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

`tabs` varsa `handler` artık kullanılmaz. Ön uç, `?tab=<id>` değerini değiştirip JSON'ı yeniden çekerek sekmeyi değiştirir; bu yüzden her sekmenin handler'ı bağımsız şekilde oluşturabilmelidir.

## Formlar

Forma `data-admin-ajax` ekleyin; gönderimi kabuk üstlenir: formun `action` değerine POST yapar ve başarılı olursa panel otomatik yenilenir.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Önce bir onay kutusu açılmak isteniyorsa: `data-admin-confirm="Delete this bookmark?"` (metin kaçışlanır, o yüzden metni doğrudan yazın).
- İşlem sonrası bir yönetim sayfasına dönmek isteniyorsa: forma `<input type="hidden" name="_return" value="admin">` koyun ve denetleyicide kendiniz ele alın.
- **CSRF zorunludur**: `Csrf::field()` gizli bir alan üretir; işleme fonksiyonunda `Csrf::verify()` çağırın.
- `/admin/...` yoluna giden bağlantıları SPA üstlenir; dış bağlantılara `target="_blank"` ekleyin.

## Stiller

Yönetimde hazır bir sınıf seti vardır; doğrudan kullanın, kendinize ayrı bir set kopyalamayın:

| Sınıf | Kullanım |
| --- | --- |
| `a-card` | Beyaz kart kapsayıcısı |
| `a-table` | Tablo |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Düğmeler |
| `a-input` / `a-select` / `a-textarea` | Form kontrolleri |
| `a-field` | Etiket + kontrol sarmalayıcısı |
| `a-tabs` | Sekme çubuğu |
| `a-empty` | Boş durum |

Ek CSS / JS gerekiyorsa:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

İkisi de yalnızca yönetim düzeninde üretilir. Yollar site köküne göredir, eklenti dizinine göre değil.

## Çekirdek yönetim sayfalarını değiştirmek

Yönetimdeki her liste bir `filter` açar; eklentiler verilere bir şeyler ekleyebilir (çekirdek alanların anlamını kaldıramaz):

| Kanca | Aldığı | Eklediği |
| --- | --- | --- |
| `admin.menu.items` | Kenar çubuğu menü öğeleri | Özel menü öğeleri (`pages` kaydına girmeyen tür) |
| `admin.dashboard.stats` | Özet sayfasının istatistik rakamları | Site ölçütlerine göre özel hesapları çıkarmak |
| `admin.dashboard.cards` | Özet sayfasının istatistik kartları | Eklentinin kendi sayaç kartları |
| `admin.dashboard.online` | Çevrimiçi kullanıcılar | Çevrimiçi listesini filtrelemek |
| `admin.dashboard.recent_logs` | Son etkinlikler | Son günlükleri filtrelemek |
| `admin.dashboard.site` | Özet sayfasındaki site bilgi bloğu | Çalışma durumu, sürüm gibi eklemeler |
| `admin.dashboard.news` | Özet sayfasındaki haber kartı | Eklentinin kendi duyuruları / güncel haberleri |
| `admin.dashboard.data` | Özetin tüm veri paketi | Son çare: alanları veya sayfalama yapısını değiştirmek |
| `admin.site_health.tests` | Site sağlık testleri listesi | Eklentinin kendi sağlık kontrolleri |
| `admin.users.query` | Kullanıcı listesi sorgusu | `where` / `from` / `order` eklemek |
| `admin.users.filters` | Kullanıcı listesi filtre seçenekleri | Filtre seçeneği eklemek |
| `admin.users.sorts` | Kullanıcı listesi sıralama seçenekleri | Sıralama yöntemi eklemek |
| `admin.users.rows` | Kullanıcı listesi satırları | Her kullanıcıya bir veri sütunu eklemek |
| `admin.users.data` | Kullanıcı listesinin tüm veri paketi | Son çare: alanları veya sayfalama yapısını değiştirmek |
| `admin.user.detail` | Kullanıcı detayı payload'ı | Detay sayfasına bir blok eklemek |
| `admin.apps.list` / `admin.apps.detail` | Uygulama listesi / detayı | Yukarıdakiyle aynı |
| `admin.logs.rows` | Etkinlik günlüğü satırları | Yukarıdakiyle aynı |
| `admin.settings.data` | Ayarlar sayfası verileri | Ayarlar sayfasına bir bölüm eklemek |
| `admin.settings.saved` | Kaydedilen ayar değerleri | Buna göre kaydetmek veya önbelleği temizlemek |
| `admin.plugin.page.body` | Eklenti yönetim sayfasının HTML'i | Başka eklentilerin sayfalarına bir şeyler eklemek (az kullanılır) |

### Kullanıcı listesi sorgusu

`admin.users.query` `select`, `from`, `where`, `params`, `order`, `limit`, `offset` ve `search` / `filter` / `sort` / `page` değerlerini alır ve aynı yapıyı döndürür. `where` bir SQL parçası dizisidir, `params` adlandırılmış yer tutuculardır; `from` ve `order` SQL'e olduğu gibi eklenir, güvenliği eklenti kendisi sağlar. İlişkili bir tabloyla filtrelemek için `EXISTS` kullanın, bire-çok JOIN yapmayın, yoksa sayfalama toplamı ikiye katlanır. Filtre seçeneklerini `admin.users.filters` içine ekleyin ve sorguda `filter` değerine göre ilgili `where` bölümünü ekleyin.

### Site sağlık testlerinin biçimi

`admin.site_health.tests` içine eklenen her öğe:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` eklenti kendisi çevirir; çekirdek yalnızca sınıflandırır ve gösterir.

Özet sayfasındaki haber öğeleri (`admin.dashboard.news`) `{id, title, date, url, priority, summary}` kullanır; `priority` `security` / `critical` / `normal` / `feature` değerlerini alır ve yalnızca rozet rengini etkiler.

`admin.users.rows` alanına alan eklerken dikkat: **hassas değerler koymayın**; yönetim listeleri CSV olarak dışa aktarılır.

## Tam bir örnek

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

`save` adresi bir `/admin/...` sayfası değil, `boot` içinde kaydedilen normal bir POST rotasıdır:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

Yönetim formunun POST hedefi herhangi bir adres olabilir; `data-admin-ajax` yalnızca JSON döndürülmesini ister.
