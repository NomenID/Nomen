<h1>Site Notice: oturum açma sayfası bildirim çubuğu</h1>

Oturum açma sayfasının ve kayıt sayfasının başlığının altına bir bildirim çubuğu asar. Resmî demo sitesi bunu «bu sitenin hesapları yalnızca bu siteye aittir, CaelLabID'e değil» açıklaması için kullanır.

**Sürüm paketiyle dağıtılmaz**. Metin kodun içine yazılmıştır ve demo sitesi içindir; diğer siteler metni değiştirmeli ya da kendine bir tane yazmalı.

## Kurulum

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Çekirdek **≥ 1.5.0** gerekir.

## Ne yapar

`auth.notice` kapsamına bağlanır: oturum açma / kayıt sayfalarının başlığının altına bir HTML parçası çıkarır. Birisi zaten içerik yazdıysa üzerine yazmaz (özgün değeri döndürür).

Ayrıca `homepage.notice` kancasını kaydeder, ancak **çekirdek şu anda bu olayı göndermez**, yani uykudadır — ana sayfa bildirimi başka bir yoldan gelir (yönetim alanındaki «Ana sayfa» ayar öğesi); bu eklentinin ana sayfada bir şey göstermesini beklemeyin.

## Metni değiştirme

Metin `src/Plugin.php` içinde, bir `t()` anahtarıdır:

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Değiştirmek için `i18n/` altındaki 25 girdiyi de birlikte değiştirmek gerekir (anahtar tam olarak o İngilizce cümledir). Değiştirdikten sonra çalıştırın:

```bash
php docs-internal/i18n/extract.php --check
```

## Stil

`assets/notice.css`: renkleri site değişkenlerinden alır, açık ve koyu temaları takip eder. Görünümü değiştirmek için bu dosyayı düzenleyin; sayfalar arasında farklı görünüm istiyorsanız iletilen sınıflar `site-notice` ve `site-notice--plain`'dir.

## Tuzaklar

- **Bunu gerçek bir duyuru sistemi olarak kullanmayın**. Yalnızca oturum açma / kayıt sayfalarında görünür, «kapat» düğmesi yoktur ve «okundu» takibi yapmaz. Duyurular için kendi `auth.notice` kancanızı yazın ya da yönetim alanındaki ana sayfa ayar öğesini kullanın.
- **Eklenti devre dışı bırakıldığında bildirim hemen kaybolur**, önbellek temizlemeye gerek yoktur.
- **Metindeki alan adı** (`id.caellab.com`) sabit yazılmıştır; site alan adı değişirse değiştirilmesi gerekir.

## Şablon olarak kullanma

Kendi bildirim eklentinizi yazmak istiyorsanız, bu eklenti en küçük eksiksiz örnektir: bir kanca + bir CSS + 25 girdi, yol yok, tablo yok. Kopyalayıp metni değiştirmek iskeletten başlamaktan daha hızlıdır.
