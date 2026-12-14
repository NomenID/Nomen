<h1>Yedekleme ve geri yükleme</h1>

Yedekleme iki bölümden oluşur: **veritabanı** ve **dosyalar**. Yalnızca biriyle de geri yükleyebilirsiniz, ama bir şey kaybolur — veritabanı yoksa tüm hesaplar gider; dosyalar yoksa avatarlar, kanıt materyalleri ve site yapılandırması gider.

## Veritabanında ne var

Yedeklenmesi zorunlu tablolar: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Yeniden oluşturulabilirler: `cache_items` (önbellek) ve `plugin_migrations` (migration kayıtları; kaybolursa migration'lar yeniden çalıştırılır).

## Dosyalarda ne var

| Yol | Kaybolursa ne olur |
| --- | --- |
| `config/installed.php` | Kurulum bilgisi, DB kimlik bilgileri ve pepper tamamen kaybolur; site doğrudan kullanılamaz hale gelir |
| `.env` | Ortam geçersiz kılmaları kaybolur ve değerler varsayılanlara döner ("yapılandırma sıfırlanmış" gibi görünebilir) |
| `data/` | OIDC özel anahtarı, yedekler ve önbellek dosyaları; **OIDC özel anahtarını kaybetmek anahtarı değiştirmekle aynıdır** — daha önce verilmiş tüm id\_token'lar doğrulamada başarısız olur |
| `public/assets/avatars/` | Kullanıcı avatarları |
| `public/assets/recovery/` | Kurtarma biletlerinin kanıt materyalleri |
| `public/assets/develops/` | Site ikonları ve sağlayıcı ikonları |
| `config/plugins/*.json` | Eklenti yapılandırması (mount noktası yolları vb.) |
| `config/skins.php` | Tema seçimi |

`vendor/` ve `public/assets/dist/` yedeklenmeye gerek yok — sürüm paketinin içinde var.

## CLI kullanımı

```bash
php bin/nomen backup                  # varsayılan: data/backups/ konumuna yazar
php bin/nomen backup /tmp/nomen-bak    # dizin belirtir
```

Yalnızca veritabanı dışa aktarılır: MySQL bir `.sql` dosyası, SQLite bir `.sqlite` dosyası üretir. Dosya, "tüm sitenin hesaplarını ve parola hash'lerini içerir — web dizinine koymayın" diye uyarır.

Geri yükleme:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <dosya> --yes      # artık onay sormaz
```

Geri yükleme**mevcut verilerin üzerine yazar**, bu yüzden önce siteyi durdurun — ya da en azından yazmayı durdurun.

## Manuel yedekleme (daha güvenli)

CLI yalnızca veritabanıyla ilgilenir; sunucuda daha yaygın olan şu yöntemdir:

```bash
# 1. veritabanı
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<kullanıcı> -p<pw> <veritabanı adı> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. dosyalar (yedeklenmesi gerekmeyenler hariç)
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction`, InnoDB'nin tabloları kilitlemeden tutarlı bir anlık görüntü dışa aktarmasını sağlar — **kaldırmayın**.
- Yedek dosyaları**asla web root içine konmamalıdır** — bir `.sql` dosyası doğrudan indirilebilir.
- Dışa aktardıktan hemen sonra boyutuna bakın: birkaç KB'lık `.sql` dosyası neredeyse boştur (kimlik bilgileri veya veritabanı adı hatalı).

## SQLite siteleri

`database/nomen.sqlite` **tek bir dosyadır** — olduğu gibi kopyalayın, ama yazma işlemi olmadığından emin olun:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

`cp` yerine `.backup` kullanın — yazılmakta olan bir veritabanını `cp` ile kopyalamak tutarsız bir sonuç verebilir.

## Geri yükleme tatbikatı

Tatbikat yapılmayan yedek, yedek değildir. **Her çeyrekte bir test ortamında bir kez çalıştırın**:

1. Yeni bir boş veritabanı oluşturun ve `.sql` dosyasını içe aktarın.
1. `config/installed.php` içindeki `db` bölümünü ona yönlendirin (veya sitenin tamamını kopyalayın).
1. Ana sayfayı açın ve açıldığını doğrulayın.
1. Bilinen bir hesapla bir kez oturum açın — **bu adım pepper'ın eşleşip eşleşmediğini ortaya çıkarır**. Pepper yanlışsa tüm parolalar doğrulamada başarısız olur.
1. `/special/version` konumunu açın ve sürüm numarasının yedek günüyle eşleştiğini kontrol edin.

4. adım en çok atlanan adımdır: veritabanı yedeklendi ama dosyalar yedeklenmedi ya da `installed.php` içindeki pepper, veritabanındaki parola hash'leri için kullanılanla aynı değil — site açılıyor ama kimse oturum açamıyor.

## Geri yükleme sırası

```
1. Siteyi durdurun (veya bakım modu)
2. Dosyaları geri yükleyin (önce config/installed.php'ye dokunmayın, yoksa o da yedekten geri yükleniyorsa)
3. Veritabanını geri yükleyin
4. Önbelleği temizleyin (data/cache/ veya yönetim panelinden)
5. php bin/nomen upgrade        # yedek kod'dan eski olabilir; migration'ları çalıştırın
6. Siteyi başlatın; ana sayfa / oturum açma / sürüm sayfasını doğrulayın
```

5. adım atlanamaz: yedek geçen haftadan, kod bugünden; arada yeni migration'lar olabilir. `upgrade` onları tamamlar.

## Farklı konumda kopya ve saklama

- En az üç kopya bulundurun: yerel, başka bir makinede ve nesne depolamada.
- Saklama politikasını "en kötü durumda fark edilmesi ne kadar sürer"e göre belirleyin; yaygın düzen 7 günlük + 4 haftalık + 12 aylık yedektir.
- **Yedekler şifrelenmelidir**. İçlerinde sitenin tüm hesapları ve parola hash'leri vardır; parola hash'leri hash olsa da pepper ile birlikte sızması felakettir.
- Yedek dosya adına tarih koyun; aynı kopyanın üzerine yazmayın.

## Kontrol listesi

- [ ] Veritabanı ve dosyalar ikisi de yedeklendi
- [ ] `config/installed.php` ve `.env` yedekte var
- [ ] `data/` (OIDC özel anahtarı dahil) yedekte var
- [ ] Yükleme dizinleri yedekte var
- [ ] Yedek web root içinde değil
- [ ] Geri yükleme tatbikatı yapıldı ve oturum açılabiliyor
- [ ] Yedeğin farklı konumda bir kopyası var
