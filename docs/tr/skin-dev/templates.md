<h1>Şablon geçersiz kılma</h1>

Temanın görünümü değiştirme yöntemi **aynı adlı bir dosya koymaktır**. Çekirdek `login` öğesini işlerken önce tema dizinine bakar; bulursa sizinkini, bulamazsa çekirdeğinkini kullanır.

## Arama sırası

`Response::view('login', $data)`:

1. Geçerli temanın `skins/<skin>/templates/login.php`
1. Varsayılan temanın `skins/<default>/templates/login.php`
1. Çekirdeğin `templates/login.php`

Eklenti şablonları (`@<slug>/<name>`) bir katman daha içerir:

1. Geçerli tema `skins/<skin>/templates/@example/list.php`
1. Varsayılan tema `skins/<default>/templates/@example/list.php`
1. Eklentinin kendi `plugins/example/templates/list.php`

Bu sayede **eklenti şablonları da tema tarafından tek bir görünüme kavuşturulabilir** — eklentilerin ve temaların ayrı ayrı bakımının yapılabilmesinin anahtarı budur.

## Neler geçersiz kılınmalı

| Değiştirmek istediğiniz | Geçersiz kılma | Açıklama |
| --- | --- | --- |
| Giriş sayfası düzeni | `templates/login.php` | Form alan adları ve `action` değiştirilemez; değiştirirseniz giriş bozulur |
| Kayıt sayfası | `templates/register.php` | Yukarıdakiyle aynı |
| Ana sayfa | `templates/home.php` | Sadece düzense, başlığı ve butonları yönetim panelindeki "Ana Sayfa" bölümünden değiştirmek daha kolaydır |
| Özel sayfa kabuğu | `templates/special.php` | Sürüm sayfaları ve lisans sayfaları bunu kullanır |
| Hesap kurtarmanın dört sayfası | `templates/recovery*.php` | Dördü bir grup; birini değiştirirsen hepsini değiştir |

Her şablonun hangi değişkenleri kullanabileceğini [şablon başvurusundan](../templates/index.nomen) öğrenin — o belge tüm `Response::view()` çağrı noktalarından üretilir, elle yazılmış listeden daha güvenilirdir.

## Değişkenleri çağıran taraf verir

Şablondaki değişkenler `Response::view('login', [...])` içindeki diziden gelir; tema boşuna fazladan bir tane isteyemez. Şablona fazladan değişken eklemek için tek yol çekirdek kodunu değiştirmektir — bu yüzden **şablonu geçersiz kılarken orijinal değişkenleri aynen kullanın**, kendiniz eklemeyin.

Gerçek bir örnek (`templates/login.php` değişkenleri):

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

Görünümü değiştirirken bu değişkenlerin hepsini koruyun; yalnızca HTML yapısına ve class'lara dokunun.

## Sayfa kabuğu ve içerik hiyerarşisi

Düzenler (`layouts/`) kabuktan, şablonlar (`templates/`) içerikten sorumludur. İki iş ayrıdır:

- Sadece başlık/alt bilgi değişecek → düzeni değiştirin
- Sadece bir sayfanın içini değiştireceksiniz → şablonu değiştirin
- Renkleri değiştireceksiniz → CSS değişkenlerini değiştirin (bkz. [Statik kaynaklar](assets.nomen))

Sayfanın tüm HTML'ini şablona kopyalayıp düzeni yalnızca `$content` ile bırakmak da çalışır; ancak bu durumda çekirdek düzeni güncellediğinde (örneğin yeni bir meta eklediğinde) geri kalırsınız. **Yalnızca düzeni değiştirebiliyorsanız şablonu kopyalamayın.**

## Ana sayfanın üç modu

Ana sayfa sabit bir şablon değildir; yönetim panelindeki "Ana Sayfa" ayarına bağlıdır:

| Mod | İşleme |
| --- | --- |
| Varsayılan | `templates/home.php` |
| Belirtilen Pages sayfası | `templates/home-page.php` (içerik sayfa içeriğinden gelir) |
| `config/home-*.php` | `templates/home-custom.php` (kabuk; içeriği o dosya döndürür) |

`home.php` öğesini geçersiz kılmak yalnızca ilk modu etkiler. Site sahibi modu değiştirirse sizin geçersiz kılmanız artık işlemez — bu beklenen davranıştır, hata değildir.

## Temanın kendi parçaları

Tema kendi `partials/` dizinine sahip olabilir ve düzen içinde doğrudan `require` edebilir:

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**Geçersiz kılınması düşünülmeyen parçaları böyle yazmak sorun değildir**; bu parçanın da "geçerli tema" yerine başka bir tema tarafından değiştirilebilmesini istiyorsanız (örneğin bir tema ailesi yaptıysanız), `templates/` içine koyun ve `Skins::template()` ile alın:

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

Çekirdeğin iki genel parçası (`_lang_picker`, `_mobile_menu`) tam olarak bu yöntemi kullanır; temalar bunları geçersiz kılabilir, eklentiler de yeniden kullanabilir.

## Çekirdek dosyalarını değiştirmeyin

`templates/` ve `public/css/` çekirdeğe aittir; tema bunları değiştirirse bir sonraki yükseltme değişiklikleri ezer. Tüm değişiklikleri tema dizininde yapın:

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## Kontrol listesi

- [ ] Geçersiz kılınan şablondaki değişkenlerin hiçbiri eksik değil
- [ ] Formun `method` / `action` / alan adları / CSRF alanı hiçbirine dokunulmadı
- [ ] Ana sayfanın üç modu birer kez değiştirilip kontrol edildi
- [ ] Varsayılan temaya dönüldüğünde site hâlâ çalışıyor (geçersiz kılmanın çekirdeği kirletmediğini gösterir)
