<h1>Mobil durum ve telefonda onay</h1>

Mobil istemcilerin yokladığı durum (örneğin onay bekleyen giriş istekleri) tek bir uç noktadan gelir: `GET /api/mobile/status`. Eklentiler kendi bölümlerini `mobile.status` hook'u üzerinden ekler. Çekirdek yalnızca zarfı tanımlar ve hiçbir eklentiye bağımlı değildir.

## Uç noktalar

| Uç nokta | Amaç |
| --- | --- |
| `GET /api/mobile/status` | Mobil durumu toplar; eklentiler bölüm döndürür |
| `POST /api/mobile/device-token` | Uygulama sunucusu OAuth erişim token'ını uzun ömürlü cihaz token'ı ile değiştirir |

`/api/mobile/status` iki tür kimlik doğrulamayı kabul eder:

- `Authorization: Bearer <access token>`: `mobile.status` kapsamına sahip OAuth erişim token'ı veya cihaz token'ı.
- Aynı kökenden tarayıcı oturumu: onay sayfası tarafından kullanılır; yalnızca Bearer token'ı yoksa denetlenir.

Sorgudaki `access_token` kabul edilmez. Token yoksa 401 döner; `mobile.status` olmayan token 403 ve `missing_scope: ["mobile.status"]` döndürür, böylece istemci yeniden yetkilendirebilir. Yanıtlar `Cache-Control: no-store` taşır ve token/oturum başına hız sınırına tabidir; sınır aşılırsa 429 ve `poll_after` döner.

## Yanıt

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` saniye cinsindendir. Üst düzey değer boşta önerilen değerdir (varsayılan 15); bir bölüm işi varken daha küçük bir değer isteyebilir (örneğin bekleyen istekler varken 1–2) ve istemciler mevcut değerlerin en küçüğünü kullanır. Eklentiler bildirecek bir şey yoksa bölümlerini çıkarır; `mobile.status` dinleyicisi olmasa bile yanıtta `ok` ve boş `sections` bulunur. Bir callback istisna atarsa yalnızca kendi bölümü eksik olur. Tüm yanıt 64 KB'ı aşarsa bölümler sondan itibaren atılır ve `truncated: true` eklenir.

## Kapsamlar

Çekirdek kapsam tablosunda `mobile.status` (orta risk) bulunur. Eklentiler kendi kapsamlarını `oauth.scopes` ile kaydeder; hassas veri okuyan bir bölüm `context.scopes` içinde kendi kapsamını denetlemelidir, yalnızca temel `mobile.status` kapsamını değil — aksi hâlde eklenti kurulmadan önce düzenlenmiş bir token yeni verileri otomatik görür.

## mobile.status hook'u

Normal `Hooks::filter` içinde bir callback'in istisna atması tüm zinciri durdurur; durum toplama her callback'i yalıtır. Bu, `Hooks::filterIsolated('mobile.status', [], $context)` ile eşdeğerdir:

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` içinde `user_id`, `scopes` (token'a verilen kapsamlar; oturum kimlik doğrulamasında tüm kapsamlar), `via` (`token` / `session`), `client_id`, `user_agent` ve `ip` bulunur. Kurallar:

- Salt okunur, yan etkisiz, JSON ile serileştirilebilir; bölüm anahtarı eklentinin slug'ıdır.
- Durum uç noktasına yazma işlemleri koymayın (onaylama/iptal hâlâ eklentinin kendi POST'larını kullanır).
- Durum yanıtı istekler arasında hiçbir zaman önbelleğe alınmaz.

## Cihaz token'ları

Bir mobil uygulama girişten sonra genellikle ID sitesini doğrudan çağıramaz. Uygulama sunucusu kendi erişim token'ını belirli kapsamlara sahip daha uzun ömürlü bir cihaz token'ıyla değiştirebilir:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

`token` (`Authorization: Bearer` içinde aynı şekilde kullanılır), `token_type`, `expires_in` ve `scope` döndürür. `scope` atlanırsa üst token'ın tüm kapsamları kullanılır; istenen kapsamlar üst token'a zaten ait olmalıdır, eksik olanlar 403 + `missing_scope` döndürür. Süre `config/app.php` içindeki `device_token_ttl` ile denetlenir (varsayılan 30 gün); cihaz token'ları normal erişim token'larıyla aynı tabloda yaşar ve aynı şekilde iptal edilebilir.

## Yoklama disiplini

- Yalnızca ön planda yoklayın; sayfa gizlendiğinde veya uygulama arka plana geçtiğinde durun, dönüşte bir kez denetleyin.
- Boşta üst düzey `poll_after` değerini kullanın (varsayılan 15 saniye). Bekleyen istekler varken bölümün değerini kullanın (genellikle 1–2 saniye).
- 429'da `poll_after` / `Retry-After` değerine göre geri çekilin; hatalarda da geri çekilin.
- Push yoktur. Sayfası da uygulaması da açık olmayan bir telefon hiçbir şey alamaz; bilgisayarın giriş sayfasında QR girişi veya başka bir yedek yöntem bırakın.

## Referans uygulama

Paketle gelen `device-login` eklentisi eksiksiz bir örnektir: bilgisayarda `/device-login/start` hesabı alır ve iki haneli bir kod gösterir; telefonda `/device-login/confirm` veya bir uygulama `mobile.status` + `device-login` kapsamlarını taşıyan bir token ile yoklar ve `POST /device-login/approve` / `deny` üzerinden onaylar veya iptal eder.
