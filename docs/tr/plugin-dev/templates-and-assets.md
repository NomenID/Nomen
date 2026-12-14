<h1>Şablonlar ve kaynaklar</h1>

Eklentinin HTML'i için yalnızca iki yol var: `templates/` içindeki PHP dosyaları ya da işleyici fonksiyonunda doğrudan string birleştirmek. **Yirmi satırı aşan HTML'i birleştirmeyin** şablona koyun; tema da onu geçersiz kılabilir.

## Şablonlar

```
plugins/example/
├── templates/
│   ├── status.php        面板正文
│   └── list.php          列表页
├── layouts/
│   └── wide.php          插件自带的布局（可选）
└── assets/
    └── example.css
```

Oluşturma (render):

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // 套站点默认布局
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // 套插件自己的布局
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // 只要片段，不要布局
```

`@` işaretinin ardından eklentinin slug'ı gelir. Şablonda kullanabileceğiniz değişkenler, ikinci parametre dizisinin anahtarlarıdır (`extract()` uygulanmıştır), yani:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

Dosyanın başındaki `@var` yorumu insanlar içindir, zorunlu değildir; ama PHP düzenleyicisi ona bakıp tamamlama önerir, yazmaya değer.

**Tüm çıktılar kaçışlanmalıdır (escape).** Şablonlar salt PHP'dir, otomatik kaçışlama katmanı yoktur; `<?= $row['title'] ?>` tam da XSS demektir.

### Tema geçersiz kılabilir

Arama sırası (`Skins::template()`):

1. Mevcut tema `skins/<skin>/templates/@example/list.php`
1. Varsayılan tema `skins/<skin>/templates/@example/list.php`
1. Eklentinin kendisi `plugins/example/templates/list.php`

Eklentinin kendi düzenleri için de aynı şey geçerli; tema `skins/<skin>/layouts/@example/wide.php` yoluna koyar. Yani eklenti içeriği, tema görünümü yönetir; site yöneticisi temayı değiştirdiğinde eklenti sayfaları da ona uyar.

### Ortak parçaları kendin kopyalama

Sitede hazır olan parçalar için çekirdeğin sunduklarını kullanın, eklenti içinde bir kopya daha oluşturmayın:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // 语言选择器
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // 移动端抽屉
```

`Skins::template()` bir yol döndürür; `require` ile içeri alın, değişkenleri geçerli kapsamdan alır. Tema bu parçaları da geçersiz kılabilir.

## Statik kaynaklar

`plugins/example/assets/` klasörüne koyun; çekirdeğin önceden kaydettiği `/plugin-assets/<slug>/<path>` üzerinden sunulur.

Öncelikle manifest'te bildirin; düzen bunları otomatik ekler, ayrıca bağımlılıkları ve hangi sayfalarda yükleneceğini de açıkça yazabilirsiniz:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` bir yol joker karakteridir (wildcard); boş bırakılırsa tüm site geçerli olur. Alan ayrıntıları için bkz. [manifest alanları](manifest.md#assets).

Yüklenecek şeyi çalışma zamanındaki değere göre belirlemeniz gerekiyorsa `boot` içinde kaydedin:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

İki yöntem birleştirilir ve yinelenenler ayıklanır; manifest'te bildirilenler önce gelir.

Bir kaynağın adresini almak için (şablonda `<img>` etiketini elle yazarken):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` şu adresi üretir: `/plugin-assets/example/icon.svg?v=<içerik hash'inin ilk 8 karakteri>`—dosya değişince adres de değişir, `?v=` değerini elle güncellemeniz gerekmez.

### Neler sunulabilir

| Tür | Uzantı |
| --- | --- |
| Stil | css |
| Betik | js |
| Görsel | svg png jpg jpeg gif webp ico |
| Yazı tipi | woff woff2 ttf |
| Veri | json |

Diğer tüm türler her zaman 404 döner. `.php`, `.sql`, `.env` gibi dosyalar asla sunulamaz; yol da `assets/` dışına çıkamaz.

Kaynak yanıtları `Cache-Control: public, max-age=604800` başlığını taşır (7 gün). **Dosya değiştiğinde ama sürüm numarası değişmediğinde** CDN ve tarayıcı hâlâ eski sürümü kullanabilir; `assetUrl()` içindeki mtime tabanlı sürüm numarası bunu çözer; adresi elle yazıyorsanız `?v=<8 haneli rastgele>` ekleyin.

### CSS'te sitenin değişkenlerini kullanma

Eklenti stilleri sitenin açık/koyu temasını izlemeli, renkleri sabitlemeyin (hardcode):

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

`var()` işlevinin ikinci parametresi yedek değerdir; tema bu değişkeni tanımlamamışsa onu kullanır. Tam değişken listesi için bkz. [temanın statik kaynakları](../skin-dev/assets.nomen). Marka rengi yalnızca vurgu için kullanılır, tüm alanı boyamayın.

## Başka bileşenlere yetenek ekleme

Bir durumda eklenti sayfa üretmez; çekirdekteki bir bileşene yetenek ekler. Kural şudur: **global nesne + yetenek tespiti**; çekirdek bulamazsa geriye düşer (degrade olur):

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // 核心拿这两个字段画 <svg>
    }
};
```

Çekirdek tarafı:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // 用插件给的能力
} else {
    // 降级：显示文字让用户手动输
}
```

Mevcut örnek `totp-qr` eklentisidir: iki adımlı doğrulamanın QR kodunu tarayıcıda çizer, gizli anahtar siteden çıkmaz; eklenti kurulu değilken ayarlar sayfası yalnızca anahtar metnini gösterir. Bu tür eklentileri yazarken şunu unutmayın: **çekirdek sizin varlığınızdan haberdar olmasa da çalışabilmelidir**; eklenti yokken beyaz ekran kalmasın.

## Kontrol listesi

- [ ] Şablondaki her `<?=` bir `htmlspecialchars()` çağrısıyla kaçışlanmış
- [ ] `@<slug>` klasör adıyla eşleşiyor
- [ ] Kaynaklar `Plugins::style()` / `script()` ile kayıtlı; şablonda elle `<link>` yazılmamış
- [ ] Renkler CSS değişkenlerinden geliyor; açık ve koyu tema denenmiş
- [ ] Telefonda açılıp kontrol edilmiş (eklentinin liste sayfası en kolay yatay taşan sayfadır)
