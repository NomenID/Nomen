<h1>Statik kaynaklar</h1>

Skinin CSS / JS'i, skinin kendi `assets/` dizininde bulunur ve çekirdeğin `/skin-assets/<slug>/` rotası üzerinden sunulur; içerik karması ve 7 günlük önbellek içerir. `public/assets/skins/` içine dosya kopyalamayı bırakın.

Çekirdeğin CSS'i `public/css/` içindedir ve tüm skinler tarafından paylaşılır. **Skinler çekirdek dosyalarını değiştirmemelidir**; yükseltmede üzerine yazılır.

## Dosya olarak koyma

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

Düzende adresi `Skins::assetUrl()` ile üretin:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=`, dosya içeriğinin md5'inin ilk 8 karakteridir; dosyayı değiştirince otomatik değişir, elle yazmanız gerekmez. Kaynaklar yalnızca skin kuruluysa (`skins/<slug>/skin.json` mevcutsa) sunulur; path traversal ve beyaz listede olmayan uzantılar reddedilir. Bu özellik Nomen 1.14.3+ gerektirir.

Birkaç on satırlık küçük ayarlamalar doğrudan düzene inline da yazılabilir, ancak önbelleğe alınmaz ve her değişiklik tüm sayfayı büyütür; ciddi skinler yukarıdaki `assets/` kullanır.

## CSS değişkenleri

Skinin renklerini değiştirmek için bu değişkenleri ezmeniz yeterli; seçicilerdeki renkleri değiştirmeyin. Çekirdek `public/css/style.css` içinde bir set tanımlar (koyu varsayılandır, `[data-theme="light"]` altı açıktır); skinin `:root` ve `[data-theme="light"]` olmak üzere iki yeri ezmesi yeterlidir:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

Açık tema için `[data-theme="light"] { --color-bg: #ffffff; ... }` yazın; **iki seti de vermelisiniz**, yoksa kullanıcı temayı değiştirdiğinde renklerin yarısı yetişemez.

Bileşenlerde kullanım:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

Geri dönüş değeri eklemek `var(--color-bg-secondary, #161b22)` daha sağlamdır: skin tanımı kaçırırsa renk şeffaf olmaz.

## Koyu / açık

- Yalnızca bir renk seti yazmak = yalnızca bir temayı desteklemek. Ya ikisini de yazın, ya da hepsini değişkenlerle yapın.
- Temanın son değeri düzen tarafından `<html data-theme>` içine yazılır: kullanıcı tercihi yoksa sistemi takip eder, kullanıcı ayrıca açık / koyu sabitleyebilir. Bileşen CSS'i yalnızca `[data-theme="light"]` tanır; kendiniz `prefers-color-scheme` dinlemeyin, yoksa sitenin yerel tercihiyle çakışır.
- İlk ekranda parlama önleme: düzende, CSS'ten önce `data-theme` değerini inline bir komut dosyasıyla ayarlayın (bu parça iskelette vardır).

## RTL

Arapça, İbranice ve Farsça yansıtılmalıdır. Çekirdekte `public/css/rtl.css` vardır; RTL dillerinde yüklenir:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Skinin kendi CSS'inde `margin-left` / `padding-right` gibi yönlü özellikler yazmayın; `margin-inline-start`, `padding-inline-end`,`text-align: start` kullanın. Yönlü özellik yazarsanız `rtl.css` içinde tekrar yansıtmanız gerekir, unutması kolaydır.

`<html dir="...">` düzen tarafından üretilir (`I18n::dir()`); `ltr` olarak sabitlemeyin.

## Fontlar

`--font` zaten Çince için bir geri dönüş içerir (`Noto Sans SC`). Skin fontları değiştirmek isterse:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Kendi font dosyalarınızı `assets/fonts/` içine koyun ve CSS'te göreli yol `url("fonts/foo.woff2")` kullanın — CSS `/skin-assets/<slug>/skin.css` üzerinden sunulur, bu yüzden göreli yol skinin kendi `assets/` içine düşer. `.woff2` önceliklidir, `.woff` geri dönüştür. **Harici font CDN'i kullanmayın**; bazı bölgelerde hiç yüklenmez ve sayfa parlar.

## Görseller

- Skinin kullandığı simgeler için SVG'yi tercih edin, `assets/` içine koyun.
- CSS'te göreli yol `url("images/foo.svg")` kullanın ya da PHP'de `Skins::assetUrl($self, 'images/foo.svg')` ile mutlak adres üretin.
- Dekoratif görsellere `alt=""` ekleyin; bilgi içeren görsellerde `alt` değerini açıkça yazın.

## Kontrol listesi

- [ ] Kaynaklar `Skins::assetUrl()` ile üretildi, elle yazılmış `/assets/skins/` yolu yok
- [ ] Açık temada da kontrol edildi (yalnızca koyu test edilmedi)
- [ ] Bir RTL dilinde kontrol edildi
- [ ] Telefonda açıldı, yatay kaydırma çubuğu yok
- [ ] `public/css/` içindeki hiçbir dosya değiştirilmedi
