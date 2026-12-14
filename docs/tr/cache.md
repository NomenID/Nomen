<h1>Önbellek</h1>

Önbellek bir hızlandırma katmanıdır, veri deposu değildir. **Önbellek çökerse sayfa hata vermemeli, sadece yavaşlar.**

## Dört backend

Panel "Ayarlar" → "Önbellek":

| Değer | Açıklama |
| --- | --- |
| `auto` (varsayılan) | Redis kullanılabilirse Redis, değilse dosya |
| `redis` | Redis'i zorlar; kullanılamıyorsa dosyaya döner |
| `file` | Dosya, `data/cache/` altında |
| `db` | Veritabanı tablosu `cache_items` |

Redis veritabanı numarası `config/app.php` içindeki `redis.db`'dan gelir; `.env` içindeki `REDIS_DB` bunu geçersiz kılabilir. Aynı Redis üzerinde birden çok program çalışıyorsa **her siteye farklı bir veritabanı verin**: veritabanı numarası aynıysa anahtardaki önek yalnızca yanlışlıkla silmeyi engelleyebilir; `SCAN`, `DBSIZE` gibi işlemlerin birbirinin anahtarlarını görmesini engelleyemez.

Eklentiler kendi sürücülerini kaydedebilir:

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

Sürücü `Nomen\Src\Cache\Driver` arayüzünü uygular (`get` / `put` / `forget`; isabetsizlikte `null` döner). Panelden tek tıkla temizlemeyi desteklemek için `Nomen\Src\Cache\Flushable` içindeki `flush()` yöntemini de uygulayın — **yalnızca kendi anahtarlarınızı silin**.

## Geri dönüş zinciri

```
seçilen backend → file → none
```

Her geri dönüş hata günlüğüne `[cache] ... kullanılamıyor` satırını yazar. `none` bir hata durumu değildir: her şey normal çalışır, sadece her seferinde gerçekten sorgulanır.

**Neden dosyaya dönüyoruz da doğrudan vazgeçmiyoruz**: dosya önbelleğinin dış bağımlılığı yoktur, neredeyse hiç çökmez. Redis çökerse site de onunla birlikte çökmemeli.

## Şu anda ne önbellekte

| İçerik | Anahtar | TTL |
| --- | --- | --- |
| Sürüm sayfası `/special/version` | `special:version:<locale>` | 60 saniye |
| "En son kararlı sürüm" kontrolü | `update_check.latest` | 30 dakika |
| Pages sayfa listesi | `pages:v<nesil>:all:<public\\|drafts>` | 10 dakika |
| Pages içerik HTML'i + içindekiler | `pages:md:v<sürüm>:<içerik hash'i>` | 7 gün |
| Arama sonuçları (search eklentisi kuruluysa) | `search:<sha1>` | `cache_ttl`, varsayılan 300 saniye |

Sürüm sayfasının eklenti ve görünüm manifestlerini ve lisans dosyalarını okuması gerekir; 60 saniyelik önbellek tekrarlanan taramaları kesmeye yeter. **Anahtarda locale vardır**: önceden eksikti, dil değiştirilince sayfanın tamamı İngilizce oluyordu (1.3.5'te düzeltildi).

Pages içerik önbelleği anahtar olarak **içerik hash'ini** kullanır: bir harf değişse bile anahtar yenilenir, eski kayıtlar kendiliğinden süresi dolup gider.

## İçerik değişince nasıl geçersiz kalır

Pages sayfalarının oluşturulması, düzenlenmesi, silinmesi, içe aktarılması ve menü değişikliği `Cache::bump('pages')` çağırır: nesil numarası 1 artar ve `pages:v<nesil>:*` altındaki tüm eski anahtarlar anında isabet etmez olur; tek tek aramaya gerek yoktur. TTL yalnızca bir güvenlik ağıdır.

Bir eklenti, tek bir değişiklikte tümü geçersiz kalacak bir veri grubunu önbelleklemek istiyorsa aynısını yapın:

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// veri değişikliğinden sonra
Cache::bump('bookmarks');
```

## Önbelleği temizleme

Panel "Ayarlar" → "Önbellek" → "Önbelleği temizle". Yalnızca **bu sitenin öneki** altındaki anahtarlar temizlenir:

- Dosya: `data/cache/*.cache` dosyalarını sil
- Veritabanı: `cache_items` tablosunu boşalt
- Redis: `SCAN` ile `nomen:cache:<site hash>:*` anahtarlarını bulup sil — **`FLUSHDB` değil**: aynı veritabanında başka programlar da olabilir

Eklenti sürücüsünün backend'i `Flushable` uygulamıyorsa panel desteklenmediğini bildirir, temizlemiş gibi yapmaz.

Komut satırındaki eşdeğeri:

```bash
# dosya önbelleği
rm -rf data/cache/*

# Redis: yalnızca bu sitenin önekini temizle (veritabanı numarası .env içindeki REDIS_DB'dedir)
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<site hash>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

Ne zaman temizlemek gerekir:

- Program güncellendikten sonra sürüm sayfası hâlâ eski numarayı gösteriyor (60 saniye beklemek de olur).
- Eklenti / görünüm manifestleri değişti ama sürüm sayfası değişmedi.
- Önbellek backend'i değişti, eski dosya önbelleği artık okunmuyor (`data/cache/` elle silinebilir).

## Kapasite ve geri kazanım

Önbellek, "doldu" diye siteyi çökertmemeli. Üç katmanın her birinin kendi sınırı vardır:

| Backend | Geri kazanım yöntemi |
| --- | --- |
| `file` | Her yazımda 1/50 olasılıkla düzenleme yapılır: önce süresi dolmuş dosyalar silinir; `file_max_mb` üzerinde en eski öncelikli olarak %80'e kadar silinir |
| `db` | Yazım sırasında süresi dolmuş satırlar temizlenir; 8 MB üzeri tek kayıt önbelleğe alınmaz |
| `redis` | Her kaydın TTL'si vardır, Redis kendisi süresini doldurur; 8 MB üzeri tek kayıt önbelleğe alınmaz |

**Redis'in `maxmemory-policy` değeri örnek (instance) düzeyinde bir parametredir; öneke de veritabanına da bakmaz.** Örnek `noeviction` olarak ayarlanmışsa bellek dolunca tüm yazımlar başarısız olur (önbellek yazılamaması yalnızca isabetsizliktir, ama oturum yazılamaması oturumdan düşmek demektir). Önek "temizlerken yalnızca kendimizi sileriz"i garanti eder, ama "dolunca yalnızca bizimkiler atılır"ı garanti etmez. Ortak örnekte ilkeyi `volatile-lru` yapın (yalnızca TTL'li anahtarları at), ya da bu site için ayrı bir Redis örneği başlatın.

## Yapılandırma öğeleri

| Öğe | Yer |
| --- | --- |
| Backend seçimi | `site_settings.cache.backend`, panel "Ayarlar" |
| Dosya önbelleği sınırı | `config/app.php` içindeki `cache.file_max_mb` (varsayılan 64) veya ortam değişkeni `CACHE_FILE_MAX_MB` |
| Redis bağlantısı | `config/app.php` içindeki `redis` bölümü, `.env` içindeki `REDIS_*` |
| Dosya önbelleği dizini | `data/cache/` |

Redis bağlantısı başarısız olursa oturum da geri döner (`[Session] Redis kullanılamıyor, dosya deposuna dönülüyor`); bunlar iki bağımsız karardır.

## Eklentide kullanım

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Dört kural:

- **Anahtara yeterli önek ve boyut koyun** (`bookmarks:top`, `top` değil). Birden çok eklenti aynı önbellek alanını paylaşır.
- **TTL'yi "eski verinin ne kadar kabul edilebilir olduğu"na göre belirleyin**, "ne kadar uzun o kadar iyi" değil.
- **Gerçek zamanlı olması gereken şeyleri önbelleğe koymayın**: bakiye, izin kontrolleri ve hız sınırı sayaçları önbellekten geçmemeli.
- **Bir veri grubu birlikte geçersiz kalacaksa `generation` / `bump` kullanın**; kaydederken tek tek `forget` çağırmayın — birini atlamak kalıcı bayat veri demektir.

## Tuzaklar

- **Anahtarda locale eksik**: çok dilli sitelerde "sayfanın tamamı İngilizce" görünür; bu tür hataları yeniden üretmek zordur (görmek için önce dil değiştirmek gerekir).
- **Redis ile dosyayı karıştırmak**: backend değiştirildikten sonra eski anahtarlar okunmaz; "geri dönersem yine isabet eder" diye beklemeyin.
- **Önbelleği depo gibi kullanmak**: bir temizlikte kaybolan şeyi veri kaynağı yapmayın.
- **İki önbelleğe ayrı ayrı yazmak**: aynı veriyi bir kez çekirdekte, bir kez eklentide önbelleklemeyin — geçersiz kılma mantığı er ya da geç birbirini tutmaz.

## Kontrol listesi

- [ ] Üretim ortamı Redis veya `auto` kullanıyor
- [ ] Aynı Redis üzerindeki her program farklı veritabanı kullanıyor
- [ ] Ortak Redis örneğinde ilke `noeviction` değil
- [ ] Önbellek temizlenirken yalnızca bu sitenin öneki temizleniyor
- [ ] Eklentilerin yazdığı anahtarların öneki ve TTL'si var
- [ ] Önbellek dizini izleniyor (dosya önbelleğinin sınırı var, ama diskin kendisine de göz kulak olun)
