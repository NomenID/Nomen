<h1>Performans ve Kapasite</h1>

Bir isteğin maliyeti ağırlıklı olarak dört şeye gider: PHP başlatma ve çerçeve yükleme, veritabanı sorguları, şablonlar ve hook'lar, dış servisler (Redis / arama / SMTP). Bu sırayla optimize edin: getiri yüksekten düşüğe doğru gider.

## Önce ölç

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Veritabanı yavaş sorgu günlüğü (MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP her istekte tüm dosyaları ayrıştırmak zorundadır. opcache derleme sonucunu bellekte tutar — **bu, maliyetine göre en yüksek getirili kalemdir**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1`, dosya değiştirildikten sonra değişikliğin en fazla 2 saniye içinde etkili olduğu anlamına gelir; **dağıtımda reload gerekmez**. Kapatırsanız (`=0`) performans biraz iyileşir, ama her kod değişikliğinde PHP-FPM'i reload etmeniz gerekir — unutursanız "değiştirdim ama etki etmedi".

```bash
php -i | grep opcache
```

## Redis

Oturumlar ve önbellek Redis'e konabilir. Redis çökerse dosyalara geri dönülür, ancak dosya önbelleğinin eşzamanlı yazımları kilitle birbirini bekler; yüksek eşzamanlılıkta fark belirgindir.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

İsabet oranı uzun süre %80'in altında kalıyorsa önbellek anahtarı tasarımında sorun var demektir (TTL çok kısa, anahtarlar çok parçalı); önbellek eklemek işe yaramaz.

Redis örneğini paylaşırken `maxmemory-policy` değerini `volatile-lru` yapın. `noeviction` belleği dolu olduğunda yazımı doğrudan reddeder: yazılamayan önbellek sadece bir isabetsizliktir, **ama yazılamayan oturum oturumun kapanması demektir**. Her site farklı bir `REDIS_DB` kullansın; hepsini aynı veritabanına sıkıştırmayın.

## Veritabanı

| Sorun | Belirti | Çözüm |
| --- | --- | --- |
| Dizin eksik | Liste sayfaları ilerledikçe yavaşlıyor | `WHERE` / `ORDER BY` ölçütlerine göre dizin oluşturun |
| `LIKE '%kelime%'` | Arama yavaş (arama eklentisinin varsayılan motoru) | Sayfa sayısı on bini geçince Meilisearch'e geçin |
| Büyük tabloda `COUNT(*)` | Sayfalama toplamı yavaş | Toplamı önbelleğe alın ya da "daha fazlası var" biçimine geçin |
| N+1 sorguları | Liste sayfalarında yüzlerce sorgu | Tek bir `IN (...)` ile hepsini birden çekin |

Dizinlerin gerçekten kullanılıp kullanılmadığını kontrol edin:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

`type` değeri `ALL` ise tam tablo taramasıdır.

## Disk: rastgele okuma ile sıralı okuma/yazma farklı şeylerdir

Aynı makinedeki iki diskte sıralı yazma ikisinde de hızlı olabilir, **ama rastgele okuma onlarca kat fark edebilir**:

| Durum | Nereye koymalı |
| --- | --- |
| Günlükler, yedekler, arşivler | Yavaş disk sorun değil (sıralı yazma) |
| Veritabanı, arama dizinleri | Mutlaka hızlı disk (yoğun rastgele okuma) |

Ölçülen veriler: Meilisearch dizinini yavaş diske koyunca aynı sorgu **60 ms'den 9645 ms'ye çıktı**; hızlı diske geri alınınca hemen 46 ms'ye döndü.

Bir diskin gerçek hızını ölçmek için (**`iflag=direct` şart**; yoksa sadece sayfa önbelleği okunur ve iki disk de çok hızlı görünür):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

`/sys/block/*/queue/rotational` değerine güvenmeyin: sanal makinelerde bu değer genelde ters olur.

## Bellek

**`free` çıktısındaki `used` ya da `ps` çıktısındaki RSS toplamıyla karar vermeyin**: paylaşımlı kütüphaneler ve opcache birden çok kez sayılır ve sonuç iki-üç kat şişkin olur.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` değerinin 10'u aşması gerçek bir baskı demektir. Takas kullanımı yüksek ama `vmstat` çıktısındaki `so` 0 ise, bunlar yalnızca geçmiş bir zirveden kalan soğuk sayfalardır; **onları temizlemek için `swapoff -a` kullanmayın** — kullanılabilir bellek o sayfaları sığdıramazsa doğrudan OOM olur.

## Eşzamanlılık

PHP-FPM'in `pm.max_children` değeri eşzamanlılık üst sınırını belirler. Deneyim değeri:

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

Tek işlemin gerçek kullanımı Pss'e göre hesaplanır (RSS değil). Çok büyük → bellek tükenir; çok küçük → istekler kuyrukta bekler (502 / 504).

## Frontend çıktıları

`public/assets/dist/` derlenmiş JS/CSS'dir. Sürüm paketinde hazır gelir; yerinde derleme gerekmez.

- `frontend/` kaynak kodunu değiştirdiyseniz `npm run build` gerekir.
- Statik kaynaklarda `?v=` vardır; değiştirdiyseniz sürüm numarasını da değiştirin.
- `dist/` klasörünü "yeniden derlenebilir, o yüzden ilgilenmeye gerek yok" diye yedekten hariç tutmayın — sunucuda node kurulu değil, yeniden derlenemez.

## Kapasite referansı

| Ölçek | Öneri |
| --- | --- |
| Birkaç yüz kullanıcı, birkaç bin sayfa | Bir adet 2C4G makine + SQLite veya MySQL, dosya önbelleği yeterli |
| On binlerce kullanıcı, yüz bin sayfa | 4C8G + MySQL + Redis, arama Meilisearch'te (hızlı disk) |
| Daha da üstü | Veritabanı ve aramayı ayrı makinelere alın, önüne CDN koyun |

**Önce ölç, sonra kapasiteyi artır**. Bellek eklemek ve hızlı diske geçmek çoğu zaman mimari değişikliğinden daha etkilidir; bu ölçekte "mikroservise geçmek" ise bir kazanç sağlamaz.
