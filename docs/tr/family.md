<h1>Aile ve velayet</h1>

Reşit olmayanların hesapları için tasarlanmıştır: bir aile grubu, birkaç vasi ve vesayet altındaki hesaplar. **Varsayılan olarak kapalıdır**; kullanmak için `guardians` özelliğini `config/installed.php` içindeki `app.features` altında açın (veya `FEATURE_GUARDIANS=1`).

## Açıldığında neler eklenir

| Özellik | Açıklama |
| --- | --- |
| Rıza yaşı tespiti | kayıtta ülkeye göre hesabın reşit olmayana ait olup olmadığı belirlenir (`config/consent-age.php`) |
| Ebeveyn onayı | reşit olmayan hesabın ya doğrulanmış bir e-postası vardır ya da ebeveyn onayı (`consent_at`) |
| Ebeveyn e-postası | ebeveynin adresi çocuk için onay e-postalarını alabilir |
| Aile sayfası | `/family`: üyeleri, davetleri ve ilişki sonlandırmayı yönetir |

Yaş tablosu ülkeye göredir; listede olmayan ülkeler `default` (16) değerini kullanır. Değerler ürün kararıdır; yasal dayanak `config/consent-age-sources.php` dosyasında yazılıdır.

## Veriler

```
family_groups    aile grupları (unid vardır)
family_members   üyeler: kim kimin vasisidir, davet durumu, ilişkinin sonlandırılıp sonlandırılmadığı
```

Reşit olmayan bir hesap tek bir aile grubuna aittir; bir vasi birden fazla grupta olabilir. **İlişkiyi sonlandırmak satır silmek değildir** — bir zaman damgası bırakılır, böylece denetim izi kalır.

## Sayfalar ve uç noktalar

| Yol | İşlev |
| --- | --- |
| `/family` | aile sayfası: üye listesi, bekleyen davetler |
| `POST /family/invite-parent` | ebeveyn davet etme |
| `POST /family/accept` | daveti kabul etme |
| `POST /family/guardian/add` | vasi ekleme |
| `POST /family/child/create` | çocuk hesabı oluşturma |
| `POST /family/child/profile` | ebeveyn çocuğun cinsiyetini / doğum tarihini değiştirir |
| `POST /family/claim`, `/claim/send` | sahiplenme (çocuk hesabını mevcut aileye bağlama) |
| `POST /family/leave` | aile grubundan ayrılma |
| `POST /family/release` | velayet ilişkisini sonlandırma |
| `POST /family/child/reset`, `/reset/send` | çocuğun parolasını sıfırlama |
| `GET /family/child/status` | çocuk hesabının durumu |

## Doğrulama kapısıyla ilişkisi

Giriş yaptıktan sonra “e-posta doğrulama kapısı” iki durumu geçirir:

1. `users.email_verified = 1` (hesabın kendi e-postası doğrulanmış);
1. `FamilyHelper::guardianConfirmed($userId)` doğrudur (bir ebeveyn onayladı).

Yani çocuk hesabının hiç e-postası olmayabilir ve ebeveyn yolundan normal kullanıma ulaşır. **Bu aynı zamanda ebeveyn onaylı hesapların e-posta doğrulamasını atlayabildiği anlamına gelir** — bu bilinçli bir seçimdir; aksi halde reşit olmayan çocuklar hizmeti kullanamaz.

## Eklentilerde velayet ilişkisini kontrol etme

Kendi SQL'inizi yazmayın:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper` içinde ayrıca `childMembership()`, `guardianConfirmed()` ve `createUnclaimedGroup()` vardır.

## Tuzaklar

- **Özellik anahtarı yalnızca açık mı kapalı mı olduğunu belirler, sonucu değiştirmez**: açıldıktan sonra rıza yaşı yine `consent-age.php` dosyasına göre hesaplanır; özelliği açmak koşulları gevşetmez.
- **Çocuk hesabının “e-postası olmaması” normal bir durumdur**: eklentilerde her hesabın e-postası olduğunu varsaymayın.
- **Ebeveyn e-postası ile ebeveyn hesabı aynı şey değildir**: ebeveynin hesabı olmayabilir, yalnızca bir alıcı adresi olabilir.
- **Velayetin sonlandırılması anında geçerli olur**: sonlandırdıktan sonra çocuk hesabı “e-postasını kendisi doğrulamalı” durumuna döner ve etkinleştirme sayfasına yönlendirilebilir.
- **Rıza yaşı tablosunun bakımı gerekir**: yasa değişince buna uygun güncelleyin ve değişiklikten sonra yeniden başlatın (PHP yapılandırma dosyalarını yeniden okur).

## Kontrol listesi

- [ ] `features.guardians` açık
- [ ] `consent-age.php` içinde hedef ülkelerin yaşları var
- [ ] Ebeveynler davet e-postası alabiliyor (SMTP çalışıyor)
- [ ] Çocuk hesabı bir ebeveyn tarafından onaylanabiliyor ve sonra normal şekilde kullanılabiliyor
- [ ] Velayet sonlandırıldıktan sonraki davranış beklendiği gibi
