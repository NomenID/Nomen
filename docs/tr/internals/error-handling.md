<h1>Hata İşleme</h1>

Tek bir ilke var: **hata bildirme adımının kendisi bir daha patlamamalı**. Bu yüzden hata sayfası dil paketini okumaz, skin'i okumaz, veritabanına bakmaz — bu üçünden herhangi biri bozulsa bile, beyaz ekran yerine okunabilir bir cümle görürsünüz.

## Hata Sayfası

`src/ErrorPage.php` tüm çıkış noktalarından sorumludur:

| Giriş noktası | Tetikleyici |
| --- | --- |
| `Response::error($code, $message)` | Kontrolcü hatayı kendisi bildirir |
| `set_exception_handler` | Yakalanmamış istisna |
| `register_shutdown_function` | Gerçek ölümcül hata (bellek tükenmesi, ayrıştırma hatası) |

Önce arabellekteki yarım kalmış HTML'in tamamını atar, sonra render eder; böylece "sayfa yarıya kadar render edilmiş + altta kırmızı yazı" görünümü oluşmaz.

`Response::error()` şu kodları destekler: `400` `403` `404` `405` `429` `500` `503`. Eklentiden doğrudan çağırmanız yeterli:

```php
Response::error(404);                                  // 最常用：不告诉对方这条存不存在
Response::error(403, 'You cannot edit this page.');    // 明确拒绝
```

**Yetki aşımı her zaman 404 olmalı, 403 değil**: 403, "bu kayıt var" demeyi doğrular ve keşif için kullanılabilir.

## 500'ün Numarası

500 ve üzerinde 8 haneli onaltılık bir numara üretilir; hem hata günlüğüne hem sayfaya yazılır:

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Kullanıcıdan bu numarayı size iletmesini isteyin; `grep 3f9a1c7e` ile o anı bulursunuz. 4xx numara üretmez (bu normal bir reddetme, arıza değil).

## APP\_DEBUG

`.env` içinde `APP_DEBUG=1` olduğunda 500 sayfası istisna türünü, mesajı, dosyadaki satır numarasını ve çağrı yığınını gösterir; kapalıyken yalnızca numara görünür.

**Canlı ortamda asla açmayın.** Dosya yollarını ve iç yapıyı ifşa eder. Yerel hata ayıklamada açık olması kolaylık sağlar, ama teslimden önce bir kontrol edin:

```bash
grep -i '^APP_DEBUG' .env    # 线上应该没有这一行，或者 =0
```

## Günlük

Hepsi `error_log()` üzerinden gider ve PHP-FPM hata günlüğüne yazılır (宝塔'da `/www/wwwlogs/<域名>.error.log` şeklindedir). grep'i kolaylaştırmak için köşeli parantezli önek kullanılır:

| Önek | Kaynak |
| --- | --- |
| `[nomen]` | Çekirdek hatası |
| `[Plugins]` | Eklenti yükleme, hook kaydı |
| `[SECURITY]` | pepper ayarlanmamış gibi yapılandırma sorunları |
| `[Session]` / `[redis]` | Oturum arka ucu geri dönüşü |

Eklenti içindeki hata ayıklamayı da bu formatta yazın:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**Kullanıcı verilerini günlüğe yazmayın**: e-posta, IP dışındaki gizlilik, token'lar ve parola hash'leri — hiçbiri olmaz. Günlükleri operasyon ekibi görür, yedeklenir ve dışarıya sızabilir.

## Sık Karşılaşılan Hata Kodları

| Kod | Ne zaman kullanılır |
| --- | --- |
| 400 | Parametreler geçersiz (CSRF eksikliği değil; onun 419/403 anlamını siz belirlersiniz) |
| 403 | Karşı tarafın kim olduğu açıkça biliniyor ama yetkisi yok |
| 404 | Kaynak yok ya da var olup olmadığının bilinmesini istemiyorsunuz |
| 405 | Yöntem yanlış (GET arayüzü POST ile çağrılmış) |
| 429 | Hız sınırlama (yanıt başlığında `Retry-After`) |
| 500 | Kod/yapılandırma sorunu |
| 503 | Bakımda, bağımlılık kullanılamıyor |

## Beyaz Ekran / Yarım Sayfa

| Belirti | Önce neye bakmalı |
| --- | --- |
| Tamamen beyaz, hiç çıktı yok | PHP ölümcül hatası shutdown tarafından yakalanmış, ama günlükte `[nomen] [xxxx]` olmalı |
| Yarım sayfa + sonrası kesik | Şablonda olmayan bir dosya `require` edilmiş ya da `exit` ile erken çıkılmış |
| 500 ama günlükte `[nomen]` yok | nginx / php-fpm katmanında hata olabilir (502, bağlantı reddedildi), PHP değil |
| Karakterlerin hepsi soru işaretine dönüşüyor | Veritabanı bağlantısında utf8mb4 yok ya da dosyanın kendisi UTF-8 değil |

`php -l` yalnızca söz dizimini denetler; çalışma zamanı hataları (olmayan bir yöntemi çağırmak, tür uyumsuzluğu) günlükten izlenir. PHP 8 türler konusunda katıdır, bu yüzden `$x ?? ''` gibi geri dönüşler gereken yerlerde mutlaka olmalıdır.

## Hata Sayfasını Özelleştirme

`ErrorPage` öğesinin stili ve metinleri yerleşiktir ve **skin'den geçmez** (skin bozulsa da görüntülenir). Değiştirmek isterseniz yalnızca `src/ErrorPage.php` dosyasını değiştirebilirsiniz — herkese açık yayınlanan projelerde bu önerilmez, çünkü güncelleme üzerine yazar. Gerçekten markalaştırmak istiyorsanız oradaki statik dizeleri değiştirin; veritabanı bağlamayın.

## Kontrol Listesi

- [ ] Canlı ortamda `APP_DEBUG` kapalı
- [ ] Eklenen `Response::error()` uygun kodu kullanıyor (hepsi 500 değil)
- [ ] Yetki aşımı 404 döndürüyor
- [ ] 500 numarası günlükte aranabiliyor
- [ ] Günlükte parola, token veya özel anahtar yok
