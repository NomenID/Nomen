<h1>Marka ve görünüm</h1>

Site adı, logo, telif hakkı, yasal bağlantılar, alt bilgi ve ana sayfa iki yerden gelir: `config/brand.php` içindeki varsayılanlar ve yönetim panelindeki "Ayarlar" bölümündeki gerçek değerler. **Bu değerleri düzen ve şablonlara sabit kodlamayın** — yoksa site adını değiştirmek bir yığın dosyayı düzenlemek demek olur.

## brand.php anahtarlarının tümü

| Anahtar | Ortam değişkeni | Açıklama |
| --- | --- | --- |
| `name` | `BRAND_NAME` | site adı; başlıklar, üst bilgi, alt bilgi ve e-posta konu önekinde kullanılır |
| `base_url` | `APP_URL` | mutlak adres (`https://example.com`, sonunda eğik çizgi yok) |
| `support_email` | `SUPPORT_EMAIL` | herkese açık destek e-postası, sayfalarda gösterilir |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | yönetici bilet bildirimlerinin alıcısı, yukarıdakinden ayrı |
| `session_name` | `SESSION_NAME` | oturum çerezinin adı |
| `logo` | `BRAND_LOGO` | site logosu; üst bilgi / favicon / alt bilgi tarafından kullanılır; boşsa paketteki simge kullanılır |
| `copyright` | `BRAND_COPYRIGHT` | alt bilgideki telif satırı; boşsa gizlenir |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | kendi ortam değişkenleri | politika sayfaları; boşsa gizlenir |
| `policies` | — | en fazla üç politika; `role` değeri `privacy` / `terms` / `other` olur |
| `additional_terms` | — | ek koşullar, sınırsız, ayrı bir grup olarak gösterilir |
| `legal_links` | — | kimlik doğrulama sayfalarındaki yasal bildirim bağlantıları listesi |
| `support_name` | `BRAND_SUPPORT_NAME` | destek ekibi adı; boşsa "destek ekibi" yazar |
| `footer_links` | — | alt bilgi bağlantıları dizisi |
| `powered_by` | — | alt bilgideki `Powered by Nomen`; `false` kapatır |

## Telif satırı bağlantı taşıyabilir

```php
'copyright' => '© 2026 [CaelLab](https://www.caellab.com)',
```

`[metin](bağlantı)` bir `<a>` öğesine dönüştürülür; gerisi kaçışlanır. Yalnızca bu sözdizimi desteklenir — içine HTML koymayın.

## Üç tür yasal bağlantı

| Anahtar | Nerede görünür | Adet |
| --- | --- | --- |
| `policies` | kayıt sayfasındaki onay kutusu, alt bilgi | en fazla 3, `role` amacı belirler |
| `additional_terms` | ayrı bir grup | sınırsız |
| `legal_links` | oturum açma / geçici anahtar sayfalarının altı | sınırsız; boşsa `privacy_url` üçlüsüne döner |

Bir `policies` kaydının `label` alanı boş olduğunda `privacy` / `terms` sözlük anahtarlarını kullanır (bunlar çevrilir) ve `other` kendi label'ını yazmak zorundadır.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**Yönetim panelinde değiştirilen kazanır**; `brand.php` yalnızca varsayılanları tutar.

## Logo

İki yol:

1. Yönetim panelindeki "Ayarlar" bölümünden yükleyin (135×135, 2 MB sınırı, `public/assets/develops/` içine düşer).
1. Doğrudan bir adres verin: `BRAND_LOGO=/assets/brand/icon.svg`.

Sunucuda GD yoksa veya dizin yazılabilir değilse, yükleme otomatik olarak "bağlantı gir" biçimine düşer. **favicon da aynı dosyayı kullanır**, bu yüzden en iyisi kare bir SVG veya PNG olmasıdır.

## Ana sayfanın üç modu

Yönetim panelindeki "Ana Sayfa" bölümünden seçilir:

| Mod | Oluşturma | Ne zaman kullanılır |
| --- | --- | --- |
| Varsayılan | `templates/home.php` | çoğu site |
| Bir Pages sayfası | `templates/home-page.php` | ana sayfa bir belgedir |
| Özel şablon | `templates/home-custom.php` + `config/home-*.php` | tamamen özel düzen |

Özel şablon örneği (`config/home-example.php`):

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => 'Bunun ne için olduğunu açıklayan bir cümle',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

Şablon dosyasının döndürdüğü dizide `sections` bir HTML parçası dizisidir. **Bu HTML kaçışlanmaz**, bu yüzden yalnızca kontrol ettiğiniz dizeleri yazın.

## Ana sayfa başlığı / alt başlığı / düğmeleri

Varsayılan ana sayfadaki bu öğeler yönetim panelinden okunur; boş olduklarında sözlükteki varsayılanlara dönerler:

| Ayar | Boş olduğunda |
| --- | --- |
| Başlık | site adı |
| Alt başlık | "Özgür hesap galaksisi" (dile göre çevrilir) |
| Birincil düğme | "İndir", `/w/download` adresine işaret eder |
| İkincil düğme | "Demo", `/login` adresine işaret eder |

Alttaki bağlantı satırı (belgeler / sürüm bilgisi / GitHub) tek tek gizlenebilir ve özel bağlantılar eklenebilir.

## Alt bilgi

Her şey `Footer::render()` üzerinden gider: önce `config/footer.php` arar, yoksa geçerli temanın `partials/footer.php` dosyasını kullanır.

```bash
cp config/footer.example.php config/footer.php
```

Parça içinde `$brand` / `$links` / `$layout` kullanılabilir. Eklentiler `footer.links` ile bağlantı ekler ve `footer.html` ile son HTML'i değiştirir.

`config/footer.php` **git'te değildir** (içinde siteye özgü şeyler vardır) ve yükseltmelerde üzerine yazılmaz.

## Markanın kullanıldığı diğer yerler

`Brand` değerleri şu yerlerde de kullanılır:

- e-posta konu öneki (`EmailTemplate::subjectPrefix()`)
- TOTP issuer'ı (doğrulayıcı uygulamalarda görünen ad)
- WebAuthn RP adı (biyometrik penceredeki ad)
- site içi bildirim başlık öneki

Site adı değiştirildikten sonra bunların hepsi kendiliğinden değişir; tek tek düzenlemeye gerek yok.

## Tuzaklar

- **`base_url` sonunda eğik çizgi varsa**: birleştirilen bağlantılar `//login` olur ve OAuth geri çağırmaları da uyuşmaz.
- **Yönetim panelinde site adı değiştirildi ama e-postalar hâlâ eski adı gösteriyor**: e-posta öneki aynı marka yapılandırmasını okur — `installed.php` içindeki `app.name` değerini kontrol edin.
- **Telif satırına HTML yazılmış**: yalnızca `[metin](bağlantı)` desteklenir; `<br>` gibi şeyler olduğu gibi metin olarak görünür.
- **`powered_by` kapatıldıktan sonra**: alt bilgide sürüm sayfası girişi kalmaz, bu yüzden düz HTML'de `/special/version` bağlantısı olmaz.

## Kontrol listesi

- [ ] Site adı, `base_url` ve destek e-postası dolduruldu
- [ ] Logo kare ve favicon doğru görünüyor
- [ ] Yasal bağlantıların hepsi gerçek sayfa açıyor
- [ ] Ana sayfanın üç modu da birer kez denenmiş
- [ ] Alt bilgideki telif satırı ve bağlantılar doğru
- [ ] Telefonda açılıp bakılmış
