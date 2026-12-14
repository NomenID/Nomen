<h1>Quick Central Login: birinci taraf için onay atlanır</h1>

Birinci taraf uygulamaların (`developer_id = 1`) yetkilendirme istekleri doğrudan kod üretir, onay sayfası gösterilmez; geri çağırma adresinde bir `spicallogin` işareti bulunur, entegre eden taraf buna göre "hızlı giriş başarılı" bildirimi gösterir.

**Sürüm paketiyle birlikte dağıtılmaz**; gerekirse kendiniz clone edin. Bu eklenti özünde CaelLabID'deki "merkezi giriş" sisteminin uygulamasıdır, başka sitelere kurmanın anlamı yoktur.

## Kurulum

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Çekirdek **≥ 1.10.2** gerekir (`oauth.authorize.quick` 1.3.2'den beri vardır; eklentinin 1.1.0'dan itibaren kullandığı `oauth.authorize.quick.settings` 1.10.2'den beri vardır).

## Ne yapar

1. `oauth.authorize.quick` hook'una bağlanır: isteğin birinci taraf uygulamasından gelip gelmediğini + kullanıcının hızlı girişi kapatıp kapatmadığını belirler.
1. Evetse bir işaret dizesi döndürür, çekirdek izinleri tek tek işaretlemeyi atlar:
  - Uygulama**daha önce yetkilendirilmişse**: doğrudan kod üretilir, geri çağrıda `spicallogin=<işaret>` bulunur;
  - **Henüz yetkilendirilmediyse**: bir ara sayfa gösterilir (onay işareti animasyonu + otomatik gönderim), kullanıcı izleyip doğrudan geri döner, geri çağrıda `spicallogin` **yoktur**.
1. `oauth.authorize.quick.settings` hook'una bağlanır: ara sayfaya "hızlı girişi kapat" girişinin `/special/quick-login` olduğunu söyler.
1. `/special/quick-login` adresinde kullanıcıya bir açma/kapama sayfası sunar.

Kullanıcı tercihi eklentinin kendi tablosu `quick_login_prefs` içinde saklanır; **kayıt yok = açık** (varsayılan olarak açık).

## Kullanıcı ne görür

- Açık ve uygulama yetkilendirilmiş: birinci taraf uygulamadan girişe tıklayınca doğrudan geri döner, sayfa titremez.
- Açık ve ilk kullanım: önce onay işaretli ara sayfayı görür, 1,2 saniye sonra otomatik olarak uygulamaya döner.
- Kapalı: onay sayfası normal şekilde gösterilir.
- Kullanıcı `/special/quick-login` adresinden değiştirebilir, ara sayfada da bir giriş vardır.

## Entegre eden taraf ne yapmalı

Geri çağrıda `spicallogin` görünce "hızlı giriş başarılı" bildirimi gösterin — çünkü bu yolda **yetkilendirme sayfası hiç render edilmemiş olabilir**, kullanıcı fark etmeden geri döner, bildirmezseniz çalışmadığını sanar.

```php
$quick = isset($_GET['spicallogin']);
```

**Sadece parametrenin var olup olmadığını kontrol edin, değerini asla karşılaştırmayın**: değer bir ürün işaretidir (`caellab-launch-plan-sister-project-quick-login`), değişir ve örnekler arasında farklıdır.

## Tuzaklar

- **`developer_id = 1` sabit kodlanmış bir birinci taraf kontrolüdür**. Sitenin kendi uygulaması id 1 değilse, önce yönetim panelinde `developer_id` değerini düzeltin, yoksa her zaman onay akışına girer.
- **Çekirdek yerleşik hızlı girişi kaldırdı** (1.3.2'den itibaren). Eski çekirdek sürümlerinde bu yetenek yerleşiktir; eklentiyle birlikte aynı anda açmayın.
- **Onay sayfasını göstermek güvenli varsayılandır**. Akışı "pürüzsüz" yapmak için bu eklentiyi her siteye kurmayın — ön koşulu "bu uygulama sitenin kendisine aittir".
- **Kullanıcı kapattıktan sonra** `quick_login_prefs` içinde `0` satırı olur, o satırı silmek yeniden açmak demektir.

## Kontrol listesi

- [ ] Çekirdek ≥ 1.3.2
- [ ] Birinci taraf uygulamanın `developer_id` değeri 1
- [ ] `/special/quick-login` açılabiliyor, açma/kapama kaydediliyor
- [ ] Birinci taraf uygulamadan giriş: onay sayfası gösterilmez, geri çağrıda `spicallogin` bulunur
- [ ] Kapattıktan sonra onay sayfası gösterilir
