<h1>API ile kodla giriş</h1>

API ile kodla giriş, pakete dahil bir eklentidir (`plugins/api-code/`) ve **varsayılan olarak etkin değildir**. Yeni bir giriş yöntemi kaydeder: kullanıcı bir tanımlayıcı bağlar (telefon numarası, e-posta veya API'nizin ulaştırabildiği herhangi bir şey) ve girişte site, doğrulama kodunu yapılandırdığınız HTTP uç noktası üzerinden gönderir; kodu girince giriş yapılır. SMS ağ geçitleri, API üzerinden mesaj gönderen hizmetler ve kendi webhook'unuz bağlanabilir.

## Etkinleştirme

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

Eklenti kuruluysa ama gönderim uç noktası yapılandırılmamışsa, bu yöntem giriş sayfasında **görünmez**; yalnızca bir `/api-code` sayfası kaplar. Yapılandırma `config/plugins/api-code.json` dosyasına yazılır:

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "你的密钥" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "短信验证码",
    "base_path": "/api-code"
}
```

| Anahtar | Açıklama |
| --- | --- |
| `url` | **Zorunlu**. Yöntem yalnızca bu alan boş değilse giriş sayfasında görünür; boşaltmak kapatır |
| `method` | `POST` (varsayılan) veya `GET`. GET modunda `{{identifier}}` / `{{code}}` değerlerini URL'ye kendiniz koyun; değerler URL için kodlanır |
| `headers` | Olduğu gibi gönderilir; anahtarınızı buraya yazın ve depoya göndermeyin |
| `body` | POST gövdesi şablonu; `{{identifier}}` ve `{{code}}` olduğu gibi değiştirilir; Content-Type'ı headers içinde siz bildirirsiniz |
| `timeout` | Saniye, 1–15, varsayılan 5 |
| `label` | Giriş sayfasında görünen ad; varsayılan olarak sözlükteki "API doğrulama kodu" kullanılır |
| `base_path` | Eklenti sayfasının adresi, varsayılan `/api-code`; yönetim panelindeki "erişim noktası"ndan da değiştirilebilir |

2xx yanıtı gönderimin başarılı sayılması demektir; eklenti ağ geçidinin yanıt gövdesini çözümlemez. **İstek imzalı bulut sağlayıcı API'leri** (Alibaba Cloud ve Tencent Cloud SMS gibi, HMAC imzalı) bu genel şablona uymaz — kendi iletme hizmetinizle sarın.

## Bağlama

Kullanıcı giriş yaptıktan sonra `/api-code` adresini açar: tanımlayıcı ekle → kodu al ve onayla → bağlama tamam. Bağlamanın kendisi de bir doğrulama kodundan geçmeyi gerektirir, bu yüzden yalnızca gerçekten ulaşılabilen tanımlayıcılar bağlanır. Her hesap en fazla 5 tane bağlayabilir; ilki otomatik olarak birincil tanımlayıcı olur; birincil tanımlayıcı değiştirilebilir; silinince kalanların en eskisi otomatik olarak yerine geçer.

Bir tanımlayıcı genel olarak benzersizdir ve yalnızca bir hesabı işaret eder; girişte "hesap seçme" belirsizliği yoktur.

## Giriş

Giriş sayfasında "API doğrulama kodu" (veya yapılandırdığınız ad) seçeneği görünür; içine girince: tanımlayıcıyı yaz → kodu al → kodu yaz → giriş. Süreç e-postadaki kodla girişle aynıdır: iki adımlı doğrulama gerekenler onu geçer; etkinleştirilmemiş hesaplar yine de etkinleştirme sayfasına gider.

## Güvenlik davranışı

- Doğrulama kodu yalnızca özet (hash) olarak saklanır, 10 dakika geçerlidir ve 5 kez yanlış girilince geçersiz olur; yeniden gönderme eski kodu değiştirir.
- Gönderim sınırı: aynı tanımlayıcı için 60 saniyede 1, aynı IP için saatte 10 (Redis'e bağlıdır; Redis kullanılamadığında gönderim serbest bırakılır — çekirdeğin ölçütüyle aynı).
- Giriş sayfası "tanımlayıcı var mı yok mu" ayrımı yapmaz; bağlanmamış tanımlayıcılar da aynı "gönderildi" ifadesini alır — hesap numaralandırmasını önler.
- Gönderim hataları yalnızca günlüğe yazılır; arayüz ağ geçidinin durumunu açığa çıkarmaz.

## License

Apache-2.0, eklenti deposundaki [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) dosyasına bakın.
