<h1>Zamanlanmış Görevler</h1>

Sunucudaki bir crontab, çekirdeği her dakika çağırır; gerçekte neyin çalışacağını her görevin kendi bildirdiği aralık belirler.

## Yapılandırma

crontab'a bir satır ekleyin ve yolu site kök diziniyle değiştirin:

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

BaoTa: Zamanlanmış Görevler → Shell Betiği → dakikada bir, komut alanına `php /www/wwwroot/.../bin/nomen schedule run` yazın. Panelde seçilen PHP sürümü siteyle aynı olmalı; `php` komutu PATH'te değilse tam yolu yazın (`/www/server/php/83/bin/php`).

Yapılandırmadan sonra bir dakika bekleyin — yönetim panelinde ("Ayarlar → Zamanlanmış Görevler") heartbeat zamanını görebilirsiniz; çalışmıyorsa son heartbeat'in saatini gösterir.

## Yapılandırmazsanız ne olur

Site normal şekilde çalışmaya devam eder. Cron yokken görevler zamanında çalışmaz: Pages'in sitemap'i istek geldiğinde anında hesaplanır ve eklentilerin kaydettiği görevleri site yöneticisi panelden "Hemen Çalıştır" ile başlatmak zorundadır. Cron eksikliği işlevleri yok etmez, sadece veriler bayatlar.

## Görevler nereden gelir

- Çekirdek: `core.tick`, dakikada bir, kendisi hiçbir şey yapmaz — onun `last_run_at` değeri cron'un sağlık sinyalidir.
- Çekirdek: `update.check`, saatte bir çağrılır ama gerçekten kontrol edip etmeyeceğine [otomatik güncelleme](auto-update.nomen) ve `config/autoupdate.php` (`interval` / `check_at`) ayarları karar verir; paneldeki anahtar kapalıyken sadece kontrol eder, kurmaz.
- Eklentiler: `schedule.tasks` kancasını kaydeder, bkz. [kanca referansı](../hooks/index.nomen).

Görev kimlikleri nokta içerir (`pages.sitemap`); aynı kimlik için önce kaydedilen görev geçerli olur ve çekirdeğinki eklenti tarafından ezilemez.

## Durumu görüntüleme / elle çalıştırma

```bash
php bin/nomen schedule list
```

Her görevin aralığını, son / sonraki zamanını, hata sayısını ve eklenmesi gereken crontab satırını listeler. Yönetim panelindeki ("Ayarlar → Zamanlanmış Görevler") aynı veridir; "Hemen Çalıştır" yalnızca görevi bir sonraki heartbeat'e sıralar, web isteği içinde çalıştırmaz.

## Davranış

- Çalışmadan önce `scheduled_tasks` içinde en fazla 10 dakika için bir satır kilitler; aynı dakikada iki süreç başlasa bile yalnızca biri çalışır.
- Tek bir `schedule run` en fazla 45 saniye çalışır, kalan görevler bir sonraki dakikaya bırakılır (`NOMEN_SCHEDULE_BUDGET` ile değiştirilebilir).
- Başarısız görevler yalnızca `last_error` ve hata sayısını kaydeder; otomatik devre dışı bırakılmaz ve sitede hata oluşturmaz.
- Kaçırılan görevler telafi edilmez: hizmet bir gün durup geri gelirse görev yalnızca bir kez çalışır, sonra kendi aralığıyla yeniden saymaya başlar.
- `daily_at` PHP saat dilimine göre hesaplanır (`date_default_timezone_get()`), UTC'ye göre değil.

## Tablo

`scheduled_tasks` tablosu `php bin/nomen upgrade` çalıştırıldığında oluşturulur. Zaman sütunları Unix zaman damgasıdır. Bir görevi geçici olarak durdurmak için `next_run_at` değerini çok ileriye alın (örneğin bir yıl sonraya) — heartbeat yalnızca eksik satırları ekler, bu değeri değiştirmez; satırın tamamı silinirse bir sonraki heartbeat'te yeniden oluşturulur ve "hemen vadesi dolmuş" gibi işlenir.

## E-posta kuyruğuyla ilişkisi

Bildirim e-postalarının toplu gönderimi hâlâ `scripts/mail-drain.php` sürekli sürecine aittir (bkz. [kurulum belgesi](../install.nomen) "E-posta" bölümü), bu zamanlayıcının kapsamında değildir.
