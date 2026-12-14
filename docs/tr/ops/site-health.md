<h1>Site Sağlığı</h1>

Yönetim panelindeki "Site Sağlığı" (`/admin/site-health`) bölümü PHP, eklentiler, veritabanı, geçişler, dizin izinleri, zamanlanmış görevler, e-posta, site adresi, önbellek, otomatik güncelleme, Nomen desteği, Opcache, disk, parola karmaları ve eklenti bağımlılıklarını tek bir listede toplar. "PHP sürümü" maddesi ayrıca PHP2Shell'i de denetler (CVE-2026-109618 / CVE-2026-109619); etkilenme durumunda güncelleme ya da siteyi kapatma uyarısı ve başvuru bağlantısı gösterilir. "Parola karmaları" gerçekten bir karma hesaplayıp doğrular ve bu sırada eski algoritmada kaç hesap kaldığını da sayar; sunucuda Argon2 yoksa ya da bellek yetersiz kalıp otomatik olarak bcrypt'e düşülüyorsa bir uyarı verir. Her sonuç üç seviyeden birine ayrılır:

| Durum | Anlamı |
| --- | --- |
| `critical` | Kullanımı zaten etkiliyor, önce bunu çözün |
| `recommended` | Kullanımı engellemez ama düzeltilmesi önerilir |
| `good` | Normal |

Sayfada istediğiniz zaman "Tekrar kontrol et" tıklanabilir; genel bakış sayfasında da bir özet kartı bulunur. Her kontrol varsayılan olarak kapalıdır; açıldığında tam açıklama, başvuru bağlantıları ve "Bu maddeyi yoksay" görünür.

## Kontrolleri yoksayma

Yoksayılan kontroller genel duruma katılmaz ve gruplu listede görünmez; yalnızca sayfanın altındaki "Yoksayılan kontroller" bölümünde kalır ve istediğiniz zaman geri alınabilir. Yoksayma kuralı `site_settings` tablosundaki `health.ignored` içinde saklanır (JSON dizisi). Bir eklenti devre dışı bırakıldığında kontrolleri artık çalışmaz, ancak geri alınması kolay olsun diye yoksayma listesinde kalır.

Yoksayma yalnızca bildirimi durdurur, hiçbir şeyi değiştirmez. PHP sürümü, veritabanı geçişleri gibi kontrollerde sorun yoksayıldıktan sonra da sürer.

## Eklentiyle kontrol ekleme

`admin.site_health.tests` filtresiyle eklenir; biçim:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` yalnızca küçük harfle başlayabilir ve `a-z0-9._-` içerebilir, en fazla 64 karakter; `status` üç seviyeden biri değilse `good` olarak işlenir. `label` / `description` doğrudan son metin olarak verilir, çevirisini eklenti kendisi yapar. `links` açılan madde içinde gösterilir.

## Genel bakış sayfası kartları

Genel bakış sayfasındaki "Site Sağlığı", "Redis", "Eklentiler", "Haberler" ve "Etkinlik" kartları yukarı aşağı taşınabilir; sıra yöneticinin kaydettiği şekilde `users.dashboard_order` içinde saklanır, üstteki sayı istatistikleri sabit kalır. Eklentiler haber kartına madde ekleyebilir:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
