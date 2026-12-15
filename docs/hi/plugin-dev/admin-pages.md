<h1>एडमिन पेज</h1>

एडमिन शेल एक Vue सिंगल-पेज ऐप्लिकेशन है; प्लगइन के पेज अब भी **सर्वर द्वारा लौटाया गया HTML** होते हैं: फ्रंटएंड `/api/admin/plugin/<slug>` से `{title, description, tabs, body}` लेता है और `body` को पैनल में डालता है। इसलिए प्लगइन को Vue जानने की ज़रूरत नहीं है; बस HTML आउटपुट करना है।

## रजिस्ट्रेशन

मैनिफ़ेस्ट में लिखें:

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

या `boot` में कोड लिखें (समतुल्य):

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

| फ़ील्ड | विवरण |
| --- | --- |
| `title` | पेज का नाम, अंग्रेज़ी मूल वाक्य के रूप में लिखें; रेंडर करते समय `t()` से गुज़रता है |
| `description` | पेज के नाम के नीचे की विवरण पंक्ति; वह भी `t()` से गुज़रती है |
| `handler` | HTML स्ट्रिंग लौटाता है |
| `menu` | स्ट्रिंग = मेन्यू टेक्स्ट; `false` = मेन्यू में नहीं आता, केवल `/admin/<slug>` से सीधे खोला जा सकता है |
| `ability` | वैकल्पिक। पृष्ठ देखने और डेटा एंडपॉइंट कॉल करने के लिए आवश्यक क्षमता (जैसे `bookmarks.manage`); न लिखने पर केवल `admin.access` आवश्यक। मेनू, `/api/admin/plugin/<slug>` और कंट्रोलर सभी इसी से रोके जाते हैं |
| `group` | साइडबार ग्रुप का नाम; न लिखने पर कोर पेजों के साथ समतल रूप से दिखता है |
| `order` | जितना छोटा, उतना आगे; कोर पेज 10–30 इस्तेमाल करते हैं |

slug में केवल `a-z`, `0-9` और हाइफ़न हो सकते हैं; गलत लिखने पर लॉग में एक प्रविष्टि आएगी और पृष्ठ पंजीकृत नहीं होगा। फ़ॉर्म सबमिट के POST एंडपॉइंट के लिए खुद रूट पंजीकृत करते समय भी वही क्षमता मिडलवेयर लगाएँ, केवल पृष्ठ के एंडपॉइंट पर गेट न लगाएँ।

## टैब

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

जब `tabs` होता है, `handler` इस्तेमाल नहीं होता। फ्रंटएंड `?tab=<id>` बदलकर दोबारा JSON लाता है, इसलिए हर टैब का handler स्वतंत्र रूप से रेंडर करने में सक्षम होना चाहिए।

## फ़ॉर्म

फ़ॉर्म में `data-admin-ajax` जोड़ें; सबमिशन शेल संभालता है: फ़ॉर्म के `action` पर POST भेजता है, और सफल होने पर पैनल अपने आप रीफ़्रेश होता है।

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

- पहले कोई कन्फ़र्मेशन बॉक्स दिखाना हो तो: `data-admin-confirm="Delete this bookmark?"` (टेक्स्ट escape होता है, इसलिए सीधे टेक्स्ट लिखें)।
- प्रोसेस के बाद किसी एडमिन पेज पर वापस जाना हो तो: फ़ॉर्म में `<input type="hidden" name="_return" value="admin">` रखें, और कंट्रोलर में खुद जाँचें।
- **CSRF ज़रूरी है**: `Csrf::field()` एक छिपा हुआ फ़ील्ड आउटपुट करता है; हैंडलर फ़ंक्शन में `Csrf::verify()`।
- `/admin/...` की ओर जाने वाले लिंक SPA संभालता है; बाहरी लिंक में `target="_blank"` जोड़ें।

## स्टाइल

एडमिन के साथ क्लासों का एक सेट आता है; सीधे इस्तेमाल करें, अलग से कॉपी न करें:

| क्लास | उपयोग |
| --- | --- |
| `a-card` | सफ़ेद कार्ड कंटेनर |
| `a-table` | टेबल |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | बटन |
| `a-input` / `a-select` / `a-textarea` | फ़ॉर्म कंट्रोल |
| `a-field` | लेबल + कंट्रोल का रैपर |
| `a-tabs` | टैब बार |
| `a-empty` | खाली स्थिति |

अतिरिक्त CSS / JS चाहिए:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

दोनों केवल एडमिन लेआउट में आउटपुट होते हैं। पाथ साइट की जड़ के सापेक्ष हैं, प्लगइन डायरेक्टरी के नहीं।

## कोर एडमिन पेज बदलना

एडमिन की हर लिस्ट में `filter` खुला रहता है; प्लगइन डेटा में कुछ जोड़ सकते हैं (कोर फ़ील्ड का अर्थ हटाए बिना):

| हुक | क्या मिलता है | क्या जोड़ता है |
| --- | --- | --- |
| `admin.menu.items` | साइडबार मेन्यू आइटम | कस्टम मेन्यू आइटम (वे जो `pages` रजिस्ट्री में नहीं जाते) |
| `admin.dashboard.stats` | ओवरव्यू पेज के आँकड़े | साइट के मानदंडों के अनुसार विशेष खाते घटाना |
| `admin.dashboard.cards` | ओवरव्यू पेज के आँकड़ा कार्ड | प्लगइन के अपने काउंटर कार्ड |
| `admin.dashboard.online` | ऑनलाइन उपयोगकर्ता | ऑनलाइन सूची फ़िल्टर करना |
| `admin.dashboard.recent_logs` | हाल की गतिविधि | हाल के लॉग फ़िल्टर करना |
| `admin.dashboard.site` | ओवरव्यू पेज का साइट जानकारी ब्लॉक | चालू स्थिति, वर्शन जैसे पूरक |
| `admin.dashboard.news` | ओवरव्यू पेज का न्यूज़ कार्ड | प्लगइन के अपने नोटिस / अपडेट |
| `admin.dashboard.data` | ओवरव्यू का पूरा डेटा | अंतिम सहारा: फ़ील्ड या पेजिनेशन बदलना |
| `admin.site_health.tests` | साइट हेल्थ टेस्ट की सूची | प्लगइन के अपने हेल्थ चेक |
| `admin.users.query` | उपयोगकर्ता सूची क्वेरी | `where` / `from` / `order` जोड़ना |
| `admin.users.filters` | उपयोगकर्ता सूची फ़िल्टर विकल्प | फ़िल्टर विकल्प जोड़ना |
| `admin.users.sorts` | उपयोगकर्ता सूची सॉर्ट विकल्प | सॉर्टिंग तरीके जोड़ना |
| `admin.users.rows` | उपयोगकर्ता सूची की पंक्तियाँ | हर उपयोगकर्ता के लिए एक कॉलम डेटा |
| `admin.users.data` | उपयोगकर्ता सूची का पूरा डेटा | अंतिम सहारा: फ़ील्ड या पेजिनेशन बदलना |
| `admin.user.detail` | उपयोगकर्ता विवरण payload | विवरण पेज में एक ब्लॉक जोड़ना |
| `admin.apps.list` / `admin.apps.detail` | ऐप सूची / विवरण | ऊपर जैसा |
| `admin.logs.rows` | गतिविधि लॉग की पंक्तियाँ | ऊपर जैसा |
| `admin.settings.data` | सेटिंग्स पेज का डेटा | सेटिंग्स पेज में सेक्शन जोड़ना |
| `admin.settings.saved` | सहेजी गई सेटिंग्स की वैल्यू | उसी के अनुसार सेव करना या कैश साफ़ करना |
| `admin.plugin.page.body` | प्लगइन एडमिन पेज का HTML | दूसरे प्लगइन के पेज में चीज़ें जोड़ना (कम इस्तेमाल) |

### उपयोगकर्ता सूची क्वेरी

`admin.users.query` को `select`, `from`, `where`, `params`, `order`, `limit`, `offset` और `search` / `filter` / `sort` / `page` मिलते हैं, और वही संरचना लौटाता है। `where` SQL टुकड़ों की ऐरे है, `params` नामांकित प्लेसहोल्डर हैं; `from` और `order` ज्यों के त्यों SQL में जुड़ते हैं, सुरक्षा प्लगइन खुद सुनिश्चित करता है। संबंधित टेबल से फ़िल्टर करने के लिए `EXISTS` इस्तेमाल करें, एक-से-कई JOIN न करें, वरना पेजिनेशन का कुल योग दोहरा हो जाएगा। फ़िल्टर विकल्प `admin.users.filters` में जोड़ें, और क्वेरी में `filter` के अनुसार संबंधित `where` लगाएँ।

### साइट हेल्थ टेस्ट का फ़ॉर्मेट

`admin.site_health.tests` में जोड़ा जाने वाला हर आइटम:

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

`label` / `description` प्लगइन खुद अनुवाद करता है; कोर केवल वर्गीकृत और प्रदर्शित करता है।

ओवरव्यू पेज के न्यूज़ आइटम (`admin.dashboard.news`) `{id, title, date, url, priority, summary}` इस्तेमाल करते हैं; `priority` में `security` / `critical` / `normal` / `feature` होता है, जो केवल बैज का रंग बदलता है।

`admin.users.rows` में फ़ील्ड जोड़ते समय ध्यान दें: **संवेदनशील मान न डालें**; एडमिन की सूचियाँ CSV में एक्सपोर्ट होती हैं।

## एक पूरा उदाहरण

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

`save` का पता `/admin/...` पेज नहीं है, बल्कि एक साधारण POST रूट है, जो `boot` में रजिस्टर होता है:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

एडमिन फ़ॉर्म का POST लक्ष्य कोई भी पता हो सकता है; `data-admin-ajax` केवल JSON लौटाने की माँग करता है।
