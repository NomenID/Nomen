<h1>GeoIP: IP&#39;ye göre konum sorgulama</h1>

Kayıt sayfası IP'ye göre ülkeyi otomatik doldurur ve etkinlik günlüğü oturum açma konumunu gösterir. MaxMind'in GeoLite2 veritabanı kullanılır; **hem veritabanını hem PHP bağımlılıklarını kendiniz kurmanız gerekir**——bunlar yayın paketine dahil değildir.

## Kurulum

Paketle birlikte gelir ve varsayılan olarak etkindir, ancak **bağımlılıklar yokken boşta çalışır**:

- `class_exists(\GeoIp2\Database\Reader::class)` false ise → yalnızca «veritabanı kurulu değil» gösterilir, hata verilmez.
- mmdb dosyası yoksa → aynı şekilde.

Yani «kuruldu ama hiçbir şey olmuyor» normal bir durumdur, bozuk değildir.

## Bağımlılıkları kurma

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **2.x kurmayın**: 2.x, `names` null olduğunda `TypeError` fırlatıp doğrudan fatal verir.
- Yurt içi aynayı (mirror) kullanmak çok daha hızlıdır: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **composer'ı olmayan siteler**: GitHub'dan `geoip2/geoip2`, `maxmind-db/reader`, `maxmind/web-service-common` üç paketi indirip elle `vendor/` içine koyun ya da bu eklentiyi hiç kurmayın——zorunlu değildir.

Ardından veritabanını indirin (MaxMind hesabı gerekir; GeoLite2 ücretsizdir):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**`data/` içine koyun** (varsayılan zaten burasıdır), `public/` içine koymayın——bu paralı veridir, herkese açık indirilebilir olmamalıdır.

## Durumu görüntüleme

Yönetici `/special/geoip` adresine gider: PHP kütüphanesinin kurulu olup olmadığını, mmdb yolunu, dosya boyutunu, veritabanı sürümünü ve telif tarihini listeler.

## Neyi değiştirir

| Davranış | Açıklama |
| --- | --- |
| Kayıt sayfasında ülkeyi otomatik doldurma | Yalnızca `country` isteğe bağlı özelliği olan siteleri etkiler (`features.country`) |
| Etkinlik günlüğünde konum gösterme | Oturum açma kayıtlarına ülke / şehir sütunu ekler |
| Oturum açmayı engellemez | Bulamazsa boş bırakır; kütüphane bozulsa bile giriş yapılamaz olmaz |

**Hesabın ülke alanını değiştirmez**——kullanıcı yine elle değiştirebilir; otomatik doldurma yalnızca kolaylık sağlar.

## Dikkat edilecekler

- **Veritabanını düzenli güncelleyin**. GeoLite2 haftalık güncellenir; altı ay dokunulmazsa şehir düzeyi konumlandırma sapar. Ayda bir çeken bir cron yazın.
- **IP, CDN üzerinden geldiğinde hepsi CDN adresi olur**. Önünde Cloudflare varsa `real_ip_header CF-Connecting-IP` ayarlanmalıdır; aksi halde tüm ziyaretçiler Cloudflare veri merkezi konumu olarak görünür.
- **IPv6**: mmdb destekler, ancak günlük tablosundaki `ip_address` alanı `varchar(45)` şeklindedir; 15 yapmayın.
- **Gizlilik**: IP ile konum belirleme bazı yargı bölgelerinde kişisel veri sayılır; gizlilik politikasında buna değinin.

## Kontrol listesi

- [ ] `composer require geoip2/geoip2:^3.4` çalıştırıldı
- [ ] `data/GeoLite2-City.mmdb` mevcut ve 0 bayt değil
- [ ] `/special/geoip` «hazır» gösteriyor
- [ ] CDN gerçek IP'yi iletiyor
- [ ] Veritabanını düzenli güncellemenin bir yolu var
