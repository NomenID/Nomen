<h1>E-posta (SMTP)</h1>

Site, SMTP yapılandırılmamış olsa da sorunsuz çalışır; sadece e-posta göndermez: kayıt aktivasyonu, parola kurtarma ve bildirim e-postalarının tümü sessizce atlanır ve sayfada hiçbir hata görünmez. **Yani "kayıttan sonra e-posta gelmiyor" sorununda kontrol edilecek ilk şey SMTP'nin yapılandırılıp yapılandırılmadığıdır.**

## Yapılandırma

`config/email.php` (veya `.env` içindeki `SMTP_*` girdileri ya da yükleyicinin `config/installed.php` içine yazdığı `smtp` bölümü):

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

Öncelik: `.env` → `installed.php` → buradaki sabit değerler. Boş bir `host`, e-posta gönderilmediği anlamına gelir.

Sık kombinasyonlar:

| Port | encryption | Açıklama |
| --- | --- | --- |
| 587 | `tls` | Standart gönderim portu; önce düz metin, sonra STARTTLS. **Tercih edilen** |
| 465 | `ssl` | Baştan itibaren TLS; eski sağlayıcılarda yaygın |
| 25 | boş | Sunucular arası teslimat; birçok bulut sağlayıcı giden 25'i engeller |

`from_email`, `host` alan adıyla eşleşmelidir; aksi halde diğer taraf reddeder. `from_name` görünen addır; boş olduğunda site adı kullanılır.

## Gönderen alan adının üç DNS kaydı

Yapılandırılmış SMTP yalnızca "gönderilebilir" anlamına gelir; gelen kutusuna ulaşıp ulaşmaması şu üç şeye bağlıdır:

| Kayıt | Amaç |
| --- | --- |
| SPF | Hangi sunucuların sizin adınıza posta gönderebileceğini bildirir. `v=spf1 include:... ~all` |
| DKIM | E-postayı imzalayarak değiştirilmediğini kanıtlar. Sağlayıcı size bir TXT kaydı verir; eklemeniz yeterlidir |
| DMARC | SPF/DKIM başarısız olduğunda diğer tarafa ne yapacağını söyler. `v=DMARC1; p=none; rua=mailto:...` |

`p=none` ile başlayın, bir süre izleyip rapor toplayın, ardından `quarantine` / `reject` seviyesine sıkılaştırın. **SPF'yi atlayıp doğrudan gönderirseniz Gmail neredeyse kesin olarak doğrudan spam'e düşürür.**

## E-posta politikası

`config/email-policy.php`, açıkça uydurma adresleri engeller:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- Ayrılmış alan adları ve ayrılmış TLD'ler RFC 2606 / 6761 / 7686'dan gelir; bunlara gönderilen posta asla iletilemez.
- `blocked_domains`, site yöneticisinin sevmediği alan adlarını eklemesi içindir.
- Engellenen adreslerin tümü **aynı mesajı** alır (`EmailPolicy::REJECT_MESSAGE`); nedenler alan adına göre bölünmez — ayrı ayrı vermek, arayana "geçmek için bir alan adı uzaktasınız" demekle aynıdır.

## Bildirim e-postalarını sınırlama

Yöneticinin "yeni bilet" uyarısı `admin_notify_window` ile toplu hale getirilir: bir pencerenin ilk biletinde bir e-posta gönderilir, gerisi yalnızca veritabanına girer ve bir sonraki pencerede birlikte gönderilir. Varsayılan 86400 saniye (günde en fazla bir).

Kullanıcı tarafındaki kategori bazlı bildirim anahtarları `user_notification_settings` içindedir; satır yoksa varsayılan (gönder) geçerlidir.

## Test

En hızlı yol "Parolamı unuttum" akışını denemektir:

1. **Gerçekten posta alabilen** bir e-posta adresi girin.
1. Sayfanın başarı bildirip bildirmediğini kontrol edin (gönderilsin ya da gönderilmesin, sayfa her zaman başarı bildirir — bir adresin var olup olmadığının yoklanmasını önlemek için).
1. Gelen kutusundan toplayın; gelmezse hata günlüğünü kontrol edin.

Günlük, SMTP bağlantı sonuçlarını ve hata kodlarını içerir. Yaygın olanlar:

| Hata | Neden |
| --- | --- |
| `Connection refused` | host / port yanlış veya giden trafik engellenmiş |
| `Authentication failed` | Kullanıcı adı veya parola yanlış, ya da oturum açma parolası yerine "yetkilendirme kodu" gerekli |
| `Sender address rejected` | `from_email` alan adı, bu SMTP hesabının kullanabileceklerinden biri değil |
| `Certificate verify failed` | `ssl` ile desteklemeyen bir hizmete bağlanılmış veya sunucu saati yanlış |

Komut satırında hızlı doğrulama (Nomen üzerinden geçmeden):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## Yapılmaması gerekenler

- **Kullanıcının e-postasını `from_email` içine koymayın**. Sahte olarak değerlendirilir ve doğrudan spam'e gider.
- **Aynı e-postayı tekrar tekrar göndermeyin**. Aktivasyon postasında sınırlama vardır (`email_verify_last_sent_at`); bunu aşmak, hız sınırı istemektir.
- **E-posta gövdesine token dışında özel veri koymayın**. E-postalar iletilebilir ve arşivlenebilir.
- **SMTP parolasını depoya commit etmeyin**. `config/email.php` paketle birlikte dağıtılan bir dosyadır; parolayı `.env` veya `installed.php` içine koyun.

## Kontrol listesi

- [ ] `host` boş değil
- [ ] Port ve encryption uyumlu (587+tls / 465+ssl)
- [ ] `from_email` alan adı SMTP hesabıyla eşleşiyor
- [ ] SPF / DKIM / DMARC tümü yapılandırılmış
- [ ] Gerçek bir e-posta bir kez alındı
- [ ] Hata günlüğünde kimlik doğrulama hatası yok
