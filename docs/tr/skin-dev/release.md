<h1>Tema yayımlamak</h1>

Tema bağımsız bir projedir: kendi deposu, kendi sürüm numarası, kendi lisansı vardır ve çekirdeğin yayın temposuyla ilgisi yoktur.

## Sürüm numaraları

`major.minor.patch`, `skin.json` içindeki `version` alanına yazılır:

| Basamak | Ne zaman artırılır |
| --- | --- |
| `patch` | Renk değişiklikleri, düzen düzeltmeleri, metin değişiklikleri |
| `minor` | Yeni şeyler eklemek: yeni şablon override'ları, yeni yapılandırma seçenekleri, yeni parçalar |
| `major` | Düzen yapısı değişti ya da eski bir çekirdeğin desteklediği bir düzen artık desteklenmiyor |

## Manifest

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` alanında **İngilizce özgün cümle** durur; görüntülenirken `t()` işlevinden geçer, çeviriler ise `i18n/<dil>.json` içindedir.
- `license` bir SPDX tanımlayıcısıdır ve dizindeki `LICENSE` dosyasının tam metniyle aynı olmalıdır.
- `slug` sadece dizin adıdır; manifeste yazılması gerekmez.

## Etkinleştirme kuralları

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` sitenin varsayılan temasıdır; `DEFAULT_SKIN` ortam değişkeni önceliklidir.
- `enabled` kullanımına izin verilen temaların listesidir; kullanıcı ayarları sayfası yalnızca bunları listeler. Anahtarın tamamı yazılmazsa kısıtlama yok demektir.
- **`default` var olmayan bir temayı gösterdiğinde otomatik olarak listedeki ilk kullanılabilir temaya düşer**, böylece site bembeyaz kalmaz.
- Kullanıcının kendi seçimi önceliklidir: hesap ayarları → cookie → sitenin varsayılanı. Bu yüzden site yöneticisi varsayılan temayı değiştirse de eski kullanıcılar kendi seçtikleri temayı görmeye devam eder.

## Kurulum

Release'den zip indirin, sitenin `skins/` klasörüne açın, `skins/example/skin.json` dosyasının var olduğunu doğrulayın; ardından `example` değerini `enabled` içine yazın.

CSS / JS dosyaları temanın kendi `assets/` klasöründe durur; çekirdek bunları `/skin-assets/example/` altından sunar, `public/` içine kopyalamaya gerek yoktur. Düzende adresleri `Skins::assetUrl($self, 'file.css')` ile üretin.

## Yayımlamadan önce

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

Ardından bu kontrol listesini elle tek tek tıklayın:

- [ ] Ana sayfa (üç modun her biri için birer kez)
- [ ] `/login` `/register` (formlar gönderilebiliyor)
- [ ] `/special/version` `/special/lang`
- [ ] Giriş yaptıktan sonra `/dashboard` `/settings` (`app` düzeni)
- [ ] `/admin` (`admin-app` düzeni)
- [ ] Açık ve koyu temayı birer kez inceleyin
- [ ] RTL'yi Arapça ile bir kez kontrol edin
- [ ] Telefon genişliğinde bir kez kontrol edin

## Commit ve yayımlama

```bash
git tag v1.0.0
git push origin main --tags
```

Release notlarını **görünür değişiklikler** cinsinden yazın ("giriş sayfası iki sütuna dönüştü, dar ekranlarda alt alta diziliyor"), commit başlıkları yazmayın. Temanın ayrı bir indirme sitesine ihtiyacı yoktur; `git clone` kurulum yöntemidir.

## Çekirdek paketiyle birlikte dağıtım

Resmi temalardan şu anda yalnızca `nomen-2026` sürüm paketiyle birlikte gelir (`nomen-ssr` 2026-11-25'ten itibaren elle kuruluma geçti). Üçüncü taraf bir temanın pakete girmesi için çekirdeğin `code-scripts/build-dist.php` dosyasındaki `$bundledSkins` değerini değiştirmeniz ve "her yeni site onu beraberinde taşır" durumunu kabul etmeniz gerekir. Genelde önerilmez — tema bir görünüm tercihidir; site sahibinin kendisinin clone etmesi daha uygundur.

## Çekirdek yükseltmesinden sonra tekrar kontrol

Çekirdek yeni düzen değişkenleri, kancalar veya şablonlar eklediğinde temanın da güncellenmesi gerekebilir. Yükseltmeden sonra yukarıdaki elle kontrol listesini çalıştırın, özellikle şunlara bakın:

- Sayfa başındaki meta etiketleri hâlâ duruyor mu (`layout.head` kancası değiştirilmiş mi)
- Eklenti sayfaları hâlâ düzgün görüntüleniyor mu (eklenti şablonu arama zinciri değişmiş mi)
- Yönetim alanına hâlâ girilebiliyor mu (`admin-app` düzenindeki statik dosya yolları)

**Bozuk bir tema genellikle korkutucu görünür** (tüm sitede 500 hatası ya da tüm stillerin kaybolması), bu yüzden resmi temalar çekirdek yükseltmesiyle birlikte test edilmelidir.
