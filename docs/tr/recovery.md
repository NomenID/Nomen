<h1>Hesap Kurtarma</h1>

Parola, e-posta ve iki aşamalı doğrulamanın tamamı kaybolduktan sonraki son yol. **Bu, otomatik sıfırlama değil, manuel inceleme sürecidir**——bu bilinçli bir tasarım, çünkü otomatik sıfırlama, sosyal mühendisliğe kapı açar.

## Akış

```
Kullanıcı başvuru gönderir  →  Bilet pending  →  Yönetici inceler
                                 ├─ Reddet → rejected (kullanıcı yalnızca standart yanıtı görür, sebep açıklanmaz)
                                 └─ Onayla → approved, tek kullanımlık kurtarma bağlantısı gönderilir (7 gün)
                                             ↓
                                       Kullanıcı bağlantıya tıklar → zorunlu güvenlik düzeltmesi
                                             ↓
                                      completed (yeni parola + yeni iki aşamalı doğrulama)
```

## Kullanıcı tarafı

Giriş: `/recovery`.

1. Hesap bilgilerini doldurun (kullanıcı adı, olası e-posta, kayıt sırasında verilen doğum tarihi/cinsiyet vb.).
1. İletişim bilgisi bırakın.
1. Kanıt belgelerini yükleyin (isteğe bağlı, en fazla 5 dosya, her biri 1MB).
1. Gönderin.

Gönderdikten sonra `/recovery/sent` sayfasına gidilir; **bilet gerçekten var olup olmadığına bakılmaksızın aynı mesaj gösterilir**——hesap tespiti için kullanılmasını önlemek amacıyla.

İlgili arayüzler:

| Yol | İşlev |
| --- | --- |
| `POST /recovery` | Başvuru gönder |
| `POST /recovery/upload` | Kanıt belgelerini yükle (geçici depolama) |
| `GET /recovery/ticket` | Kendi biletinin durumunu kontrol et |
| `GET /recovery/secure` | Tek kullanımlık bağlantıyla girilen güvenlik düzeltme sayfası |
| `POST /recovery/secure/finish` | Yeni parola / yeni iki aşamalı doğrulamayı gönder, kurtarma modunu bitir |

## Yönetici tarafı

Yönetim panelindeki "Kurtarma" sayfası biletleri listeler; şunları görebilirsiniz:

- Kullanıcının doldurduğu bilgiler ve **veritabanıyla karşılaştırma sonuçları** (doğum tarihi/cinsiyet eşleşiyor mu, `birth_date_match` / `gender_match`).
- Yüklenen kanıt belgeleri.
- Bu hesapta hangi faktörler kullanılabilir durumda (parola var mı, doğrulanmış e-posta var mı, TOTP var mı) — güvenilirlik değerlendirmesinin dayanağı.

İnceleme işlemleri `POST /admin/recovery/{unid}/{approve,reject}` gibi yollarla yapılır; biletler UNID ile bulunur, otomatik artan id ifşa edilmez.

Onay sonrası sistem, tek kullanımlık bağlantı içeren bir e-posta gönderir; bağlantıda jetonun karması bulunur ve **bir kez kullanıldıktan sonra geçersiz olur**.

## Kurtarma modu

Kullanıcı bağlantıyı açtığında hesap "kurtarma modu"na girer:

- Düzeltme için gereken sayfalar dışındaki tüm **GET sayfaları** 302 ile `/recovery/secure` adresine yönlendirilir.
- POST / AJAX engellenmez (düzeltme işleminin kendisi POST'tur).
- İzin listesi: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`.

Bu durumu bir eklentide kontrol etmek için:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // Bu hesap zorunlu düzeltmede. Eklentinin kendi API'si reddetmeli mi?
}
```

Düzeltme tamamlandığında durum `completed` olur ve kurtarma modu kaldırılır.

## Veriler

`account_recovery_requests`:

| Alan | Açıklama |
| --- | --- |
| `unid` | Dışa dönük numara, yönetim URL'lerinde kullanılır |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | Kullanıcının girdiği değerlerle veritabanının karşılaştırma sonucu |
| `recovery_token_hash` | Tek kullanımlık bağlantının jeton karması |
| `recovery_token_expires_at` | 7 gün |
| `recovery_token_used_at` | Kullanıldığı zaman |
| `admin_note` / `reviewed_by` / `reviewed_at` | İnceleme kaydı |

Kanıt belgesi dosyaları `public/assets/recovery/` içine konur; **yalnızca yöneticiler erişebilir**, açık dizine koymayın.

## Hız sınırı

| Öğe | Varsayılan |
| --- | --- |
| IP başına başvuru gönderimi | 5 kez / saat |
| IP başına yükleme | 40 kez / saat |
| Geçici görsel temizliği | 2 saat içinde gönderilmezse silinir |
| Tek kullanımlık bağlantı | 7 gün |

Hepsi `config/app.php` içindeki `recovery_*` anahtarlarındadır.

## Tuzaklar

- **Kanıt belgesi dizini yazılabilir ama çalıştırılamaz olmalı**: `public/assets/recovery/` içinde `.php` kabul edilmez.
- **E-postaya bilet ayrıntılarını koymayın**: e-posta yönlendirilebilir. Yalnızca bağlantıyı gönderin.
- **Tek kullanımlık bağlantının e-posta istemcisi tarafından önceden getirilmesi**: bazı kurumsal e-postalar bağlantıyı önden yükleyerek jetonun kullanılmasına yol açabilir. Hafifletme: bağlantı önce bir onay sayfasına gitsin, jeton yalnızca düğmeye tıklandığında gerçekten kullanılsın.
- **Yönetici incelemesi iki kişi gerektirir**: tek kişilik incelemede sosyal mühendislik riski yüksektir; küçük sitelerde böyle de olsa, bu takası bilmek gerekir.
- **Kurtarma tamamlandıktan sonra eski oturumlar temizlenmez**: kullanıcı başka bir tarayıcıda hâlâ oturum açmış olabilir; kurtarma süreci bittiğinde diğer oturumları temizleyin.

## Kontrol listesi

- [ ] Başvuru sayfası gönderilebiliyor, kanıt belgeleri yüklenebiliyor
- [ ] Bilet yönetim panelinde görünüyor, karşılaştırma sonuçları doğru gösteriliyor
- [ ] Onay sonrası e-posta geliyor, bağlantı bir kez kullanılabiliyor
- [ ] Kurtarma modunda normal sayfalar gerçekten engelleniyor
- [ ] Düzeltme tamamlandıktan sonra kurtarma modu kaldırılıyor
- [ ] Kanıt belgesi dizini açık değil
