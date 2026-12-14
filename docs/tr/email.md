<h1>E-posta ve Bildirimler</h1>

E-postanın iki kullanım amacı vardır: **hesapla ilgili** (etkinleştirme, kurtarma, iki faktörlü doğrulama kodu) ve **site içi bildirimlerin e-posta kopyaları**. SMTP yapılandırılmamışsa ikisi de sessizce atlanır——işlev bozuk değildir, sadece kullanıcı almaz.

SMTP'nin nasıl yapılandırılacağı ve SPF/DKIM'in nasıl ayarlanacağı için [E-posta (SMTP)](integrate/smtp.nomen) bölümüne bakın. Bu sayfa sitenin dahili e-posta ve bildirim mekanizmasını anlatır.

## E-posta şablonları

| E-posta | Tetikleyici | Şablon |
| --- | --- | --- |
| Etkinleştirme | Kayıttan sonra | Dahili, buton `/activate` adresini gösterir |
| E-posta değişikliği onayı | Kullanıcı e-posta ekler/değiştirir | Dahili |
| Parola sıfırlama | Kullanıcı isteği | Dahili |
| İki faktörlü doğrulama kodu | Giriş ikinci faktör gerektirir ve e-posta seçilir | Dahili (kısa metin) |
| Kurtarma talebi onaylandı | Yönetici onayı | Dahili, buton tek kullanımlık bağlantıyı gösterir |
| Yöneticiye yeni talep bildirimi | Yeni itiraz var | Dahili, pencereye göre özet |
| Bildirim e-postası | Site içi bildirim kaydedildikten sonra | Bildirim içeriğine göre |

Tüm e-postalar `EmailTemplate` üzerinden geçer: ortak başlık (site adı, logo), buton stili, alt bilgi (marka + destek e-postası). **Site adı, logo ve adres marka yapılandırmasından alınır**, şablona sabit kodlama yapmayın.

Konu ön eki `EmailTemplate::subjectPrefix()` biçimindedir, içerik `[Site adı] konu` şeklindedir.

## Kullanıcının kontrol edebildikleri

| Ayar | Nerede saklanır |
| --- | --- |
| Bildirim kategorisi anahtarı | `user_notification_settings` |
| E-posta adresi | `user_emails` (birincil e-posta alıcı adresini belirler) |

Kayıt yoksa varsayılan (gönder) kullanılır. Kullanıcı bunu `/settings/notifications` içinde değiştirir.

## Bildirim kategorileri

Site içi bildirimler üç kategoridir (`NotificationHelper::CATEGORY_LABELS`):

| Tür | Açıklama |
| --- | --- |
| Önemli sistem bildirimleri | Güvenlikle ilgili, **kullanıcı anahtarından etkilenmez** |
| Genel sistem bildirimleri | Site duyurusu türü |
| Sistem etkileşimleri | Biri sizden bahseder, size ait bir şey işleme alınır vb. |

Önemli bildirimler kapatılamaz——kapatmak, kullanıcının「parolanız değiştirildi」gibi mesajları kaçırması anlamına gelir.

## Gönderim hız sınırı

| Senaryo | Sınır |
| --- | --- |
| Etkinleştirme e-postasını yeniden gönderme | `email_verify_last_sent_at`, aynı adrese kısa sürede yalnızca bir kez gönderilir |
| Yöneticiye yeni talep bildirimi | `admin_notify_window` (varsayılan 86400 saniye = günde en fazla bir) |

Talep bildirimi kuralı: pencerede**ilk** talep geldiğinde hemen bir özet gönderilir; penceredeki sonraki talepler yalnızca kaydedilir, gönderilmez ve sonraki pencere açıldığında birlikte gönderilir.

## Engellenen adresler

`config/email-policy.php` ayrılmış alan adlarını ve ayrılmış TLD'leri (`example.com`, `.test`, `.invalid` vb.) engeller. Engellenenler **aynı mesajı** alır, alan adına göre gerekçe farklılaştırılmaz.

Almak istemediğiniz alan adlarını ekleyin:

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Gönderilemeyen e-postaların incelenmesi

1. `.env` / `installed.php` içindeki `smtp.host` boş mu kontrol edin.
1. Hata günlüğünde `SMTP` veya `mail` arayın, bağlantı sonucunu ve hata kodunu inceleyin.
1. `swaks` ile komut satırından tek başına bir kez deneyin (komut [SMTP](integrate/smtp.nomen) içindedir).
1. Alıcı spam kutusuna mı düşüyor? SPF / DKIM / DMARC'ı kontrol edin.

**Sayfa her zaman「Gönderildi」gösterir**, gerçekten gönderilip gönderilmediğinden bağımsız olarak——bu, e-postanın var olup olmadığının「gönderim başarısı」ile tespit edilmesini önlemek içindir. Bu yüzden yalnızca günlüklerden anlaşılabilir.

## E-posta şablonlarını değiştirme

Çekirdek şablonlar `src/EmailTemplate.php` (yapı) ve denetleyicilerin e-posta metinlerinde bulunur. Metinleri `t()` anahtarlarıyla değiştirin, dizeleri doğrudan düzenlemeyin: e-postalar da dile uymalıdır.

```php
$subject = t('Your password was changed');
```

## Tuzaklar

- **`from_email` SMTP hesabıyla uyuşmuyor**: alıcı tarafından reddedilir.
- **E-postada göreli bağlantılar**: kullanıcı açınca `http://localhost/...` olur. Bağlantıları her zaman `base_url` ile mutlak adrese çevirin.
- **Büyük ekler**: kanıt belgelerini e-postaya koymayın, yalnızca bağlantı gönderin.
- **Bildirim e-postalarında hassas bilgi**: e-postalar yönlendirilebilir; bildirim metnine yalnızca「ne oldu」yazın, ayrıntı yazmayın.

## Kontrol listesi

- [ ] SMTP yapılandırıldı, gerçek bir e-posta adresine bir mesaj alındı
- [ ] Konu ön eki site adını gösteriyor, varsayılan değeri değil
- [ ] E-postadaki bağlantılar mutlak adres ve açılabiliyor
- [ ] Önemli bildirimler kullanıcı anahtarıyla kapatılmıyor
- [ ] Engellenen alan adları gerektiği gibi eklendi
- [ ] Hata günlüğünde SMTP kimlik doğrulama hatası yok
