<h1>Komut satırı</h1>

`php bin/nomen` tek giriş noktasıdır. Tüm komutlar sitenin kök dizininde çalıştırılır ve `config/installed.php` dosyasının okunabilmesi gerekir.

```bash
php bin/nomen help
```

## Tüm komutlar

| Komut | Açıklama |
| --- | --- |
| `install` | komut satırından kurulum (etkileşimli) |
| `upgrade` | çekirdek migrasyonlarını çalıştırır, UNID'leri doldurur, sürüm kaydını günceller |
| `migrate` | yalnızca çekirdek migrasyonlarını çalıştırır (sürüm numarasını güncellemez) |
| `deploy <paket.zip> [--dry-run]` | elle dağıtım: yerel bir paketi otomatik güncellemeyle aynı kurallarla kurar |
| `deploy:exclude` | rsync hariç tutma parametrelerini yazdırır (kurallar `src/PackageRules.php` dosyasından gelir) |
| `update check\\|run\\|status\\|reset` | otomatik güncelleme: kontrol et, kur, durumu gör, başarısız kayıtları temizle |
| `doctor` | sağlık kontrolü: veritabanı, dizin izinleri, pepper, uzantılar, görünüm/eklenti dizinleri |
| `plugins list` | eklentilerin üç durumunu ve kaydettikleri komutları listeler |
| `plugins migrate [slug]` | eklenti migrasyonlarını çalıştırır |
| `plugins <komut>` | eklentilerin kaydettiği komutları çalıştırır (örneğin `pages:import`) |
| `schedule run` | bu dakikaya denk gelen zamanlanmış görevleri çalıştırır (crontab her dakika çağırır) |
| `schedule list` | görevleri, son / sonraki zamanları ve eklenecek crontab satırını listeler |
| `user:passwd <kullanıcı>` | şifreyi değiştirir |
| `user:promote <kullanıcı>` | yönetici yapar |
| `user:demote <kullanıcı>` | yöneticiliği kaldırır |
| `group:assign <kullanıcı> <grup>` | kullanıcıyı izin gruplarına ekler (birden çok grup olabilir; yetenekler birleşim olarak alınır) |
| `group:remove <kullanıcı> <grup>` | gruptan çıkarır |
| `group:list` | grupları, üye sayılarını ve genişletilmiş yetenekleri listeler |
| `perms:list` | kayıtlı tüm yetenekleri listeler (eklentilerin kaydettikleri dahil) |
| `auth:reset` | beş oturum açma yönteminin tümünü yeniden etkinleştirir (her şey kapatıldığında son çare) |
| `backup [dizin]` | veritabanını yedekler |
| `restore <dosya> [--yes]` | veritabanını geri yükler |

## Yaygın senaryolar

### Kurulumdan sonra önce sağlık kontrolü

```bash
php bin/nomen doctor
```

Şunları bildirir: veritabanı bağlantısı, dizin izinleri, pepper'ın varsayılan değerde olup olmadığı, şifre karma algoritması (otomatik düşürmeler dahil), isteğe bağlı uzantılar ve görünüm ile eklenti dizinlerinin okunabilir olup olmadığı. **Makine değiştirdikten, yükseltme yaptıktan sonra ve tuhaf şeyler olmadan önce bir kez çalıştırın.**

### Yönetici kendini dışarıda kilitledi

```bash
# Şifre unutuldu ama SSH var
php bin/nomen user:passwd yunyun

# İzinler kayboldu
php bin/nomen user:promote yunyun

# Beş oturum açma yönteminin tümü kapatıldı
php bin/nomen auth:reset
```

`user:passwd` yeni şifreyi ekranda göstermeden sorar.

### Yükseltme

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` idempotenttir: çalıştırılmış migrasyonlar tekrar çalışmaz ve UNID yalnızca boş olanları doldurur.

### Elle dağıtım (yerel paket kurma)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # önce bak: nelerin üzerine yazılır, neler atlanır, neler silinir
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # onayladıktan sonra çalıştır; migrasyonlar otomatik çalışır
```

Otomatik güncellemeyle aynı `UpdatePackage` üzerinden gider: aynı "hangi dosyalara dokunulmamalı" kuralları (`src/PackageRules.php`), aynı deneme çalıştırması, aynı dosya yedeklemesi. `--dry-run` çıktısındaki "atlanan" listesi sitenin kendi dosyalarıdır (`config/`, `vendor/`, yükleme dizinleri...).

Seçenekler: `--yes` onayı atlar (betikler için), `--sha256=<değer>` kaynağı doğrular, `--no-backup` / `--no-migrate` ilgili adımları atlar (önerilmez).

Rsync kullanmanız gerekiyorsa hariç tutma parametrelerini elle kopyalamayın:

```bash
php bin/nomen deploy:exclude
```

Hazır bir rsync parametre satırı yazdırır; kurallar paket kurma mantığıyla aynı kaynaktan gelir. Temel kural tek satırdır: `config/` tümüyle hariç tutulur, yalnızca `config/app.php` geçirilir.

### Eklenti komutları

```bash
php bin/nomen plugins list                       # önce neler olduğuna bak
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Zamanlanmış görevler

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

Sunucuda crontab `schedule run` komutunu her dakika çağırır. Kurulumdan sonra `schedule list` ile kalp atışı (heartbeat) zamanını kontrol edin; çalışmadıysa yazdırdığı satıra göre inceleyin. Ayrıntılar için [zamanlanmış görevler](ops/schedule.nomen).

### Yedekleme

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Yalnızca veritabanı işlenir. Dosyalar (`config/installed.php`, `.env`, `data/`, yükleme dizini) ayrıca yedeklenir, bkz. [yedekleme ve geri yükleme](integrate/backup-restore.nomen).

## Çıkış kodları

| Kod | Anlam |
| --- | --- |
| 0 | başarı |
| 1 | başarısızlık (stderr'e bakın) |

Betiklerde komutları `&&` ile zincirlemeden önce öncekinin gerçekten 0 döndürdüğünü doğrulayın — `doctor` da sorun bulduğunda 1 döndürür.

## CI / konteyner ortamında

```bash
php bin/nomen upgrade --yes     # etkileşimsiz
php bin/nomen doctor || exit 1
```

`install` etkileşimlidir; konteynerde ortam değişkenleri + yükleyicinin yazdığı `installed.php` dosyasını kullanmak daha kolaydır.

## Tuzaklar

- **Yanlış dizinde çalıştırmak**: `bin/nomen` yapılandırmayı `dirname(__DIR__)` üzerinden bulur; başka yerden `php /path/bin/nomen` de çalışır, yeter ki `config/` yanında olsun.
- **`upgrade` öncesinde yedek almamak**: tablo yapılarını değiştirir; bir şey bozulursa sizi yalnızca yedek kurtarır.
- **`restore` onay almadan üzerine yazar**: varsayılan olarak sorar, `--yes` atlar; betiklerde `--yes` kullanmak ekstra dikkat ister.
- **CLI ve FPM farklı PHP kullanır**: uzantılar ve sürümler farklı olabilir. `which php` çıktısını paneldeki FPM sürümüyle karşılaştırın.

## Kontrol listesi

- [ ] Kurulumdan sonra `doctor` çalıştırıldı
- [ ] Yükseltmeden önce yedek alındı
- [ ] Betikler çıkış kodlarını kontrol ediyor
- [ ] `user:passwd` sonrasında oturum açılabiliyor
