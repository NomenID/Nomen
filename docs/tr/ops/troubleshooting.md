<h1>Sorun Giderme</h1>

Belirtiye göre arayın. Her madde «önce neye bakılır» ve «nasıl doğrulanır» der — hemen yeniden başlatmayın.

## Site açılmıyor

Önce **ağ katmanı** mı **uygulama katmanı** mı olduğunu ayırın.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Sonuç | Yorum |
| --- | --- |
| TCP hiç çalışmıyor | Makine veya ağ meselesi, Nomen değil |
| TCP çalışıyor, HTTP yanıt vermiyor | Uygulama katmanı tıkanmış: PHP-FPM dolu, veritabanına bağlanılamıyor |
| HTTP yanıt veriyor ama 5xx | Hata loglarına bakın, bkz. «500» aşağıda |

**TCP çalışıyor ama SSH doğrulaması takılıyor**: makine aşırı yüklü olabilir (CPU kapılamıyor, sshd bile yanıt veremiyor). Tekrar denemeyin; bir iki dakikada bir bakın ve bu arada panel / konsol üzerinden girişe hazırlanın.

## 500

1. Sayfada 8 haneli bir kod var (`[3f9a1c7e]`), onu `grep` edin.
1. Loglarda exception türü, dosya ve satır numarası olur.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Sık nedenler:

| Logda gördüğünüz | Neden |
| --- | --- |
| `SQLSTATE` | Veritabanına bağlanılamıyor / veritabanı yok / yetki |
| `Class "..." not found` | Eklentinin autoload öneki ile namespace uyuşmuyor |
| `Undefined variable` / `null` üzerinde metot çağrısı | Şablon değişkeni eksik (en çok skin override'ında olur) |
| `Allowed memory size exhausted` | Bellek yetmiyor; bir sorgu çok mu çekiyor bakın |

Ayrıntılı hataları geçici olarak açın: `.env` içinde `APP_DEBUG=1`, **doğrulama bitince hemen 0'a çevirin**.

## 404

| Belirti | Neden |
| --- | --- |
| Sadece ana sayfa açılıyor, gerisi 404 | nginx'te `try_files` yok |
| Dizin adresi (`/w/`) 404 | `try_files` içinde `$uri/` yok |
| Eklenti sayfası 404 | Eklenti etkin değil veya route kayıtlı değil (durum için `plugins list`) |
| `/special/*` 404 | slug yanlış yazılmış veya eklenti yüklenmemiş |
| Sayfada içerik var ama durum 404 | Panelin hassas dosya kuralı son eke göre engelliyor; nginx engelleme kurallarına bakın |
| Site canlı ama test 404 veriyor | `curl -I` (HEAD) ile test edilmiş: route yalnızca GET kaydeder, HEAD hep 404. Doğrulamak için `curl -s -o /dev/null -w '%{http_code}'` kullanın; `-I` yalnızca statik dosyaların cache başlıkları için |

## Eklentinin stilleri / scriptleri tamamen kayboldu

Belirti: sayfa açılıyor ama eklentinin CSS ve JS'i yüklenmiyor (ikonlar bozuk, etkileşim çalışmıyor).

Neden: vhost'ta `location ~ .*\.(js|css)?$` gibi PHP'den önce diskte `/plugin-assets/xxx.css` arayan bir regex bloğu var; bulamayınca 404 döndürüyor.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

`^~` önek eşleşmesi regex'ten önceliklidir. Ekledikten sonra önce `nginx -t`, sonra `reload`.

## Sürekli /activate'e 302

Hesapta doğrulanmış hiçbir e-posta yok.

- Kendin kaydolduysan: aktivasyon e-postasını al ya da yeniden gönder.
- E-postayı değiştirdin ama doğrulamadın: `user_emails` içindeki kaydın `verified = 0`.
- Çocuk hesabı: ebeveyn onayı (`consent_at`) de geçerli sayılır; `family_members` kontrol edin.

## Sürekli /recovery/secure'e 302

Hesap «kurtarma modunda» (güvenlik düzeltmesi tamamlanmamış).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

Kurtarma akışı bitince (`status = completed`) kalkar. Takılıysa, token kullanılmış ama akış tamamlanmamış olabilir.

## Giriş yapılamıyor

| Belirti | Neden |
| --- | --- |
| Şifre doğru ama hata diyor | pepper değişmiş (veritabanı ile `installed.php` aynı çift değil) |
| Şifre doğru ama hep giriş sayfasına dönüyor | cookie silinmiş, `session_name` değişmiş, çapraz alan adı |
| İki adımlı kod doğru ama geri dönüyor | `two_factor_pending_ttl` çok kısa veya oturum deposu yazılamıyor |
| Yönetici panele giremiyor | `users.role` `admin` değil; `php bin/nomen user:promote <用户名>` |
| Beş yöntemin hepsi kapalı | `php bin/nomen auth:reset` |

## E-posta alınamıyor

1. `smtp.host` boş mu (boş = gönderim yok, ve **sayfa yine de başarı gösterir**).
1. Hata loglarında `SMTP` arayın.
1. Komut satırından ayrı deneyin: `swaks ...` (bkz. [SMTP](../integrate/smtp.nomen)).
1. Alıcının spam kutusu: SPF / DKIM / DMARC kontrol edin.

## İçerik değişti ama sayfa hâlâ eski

Şu sırayla bakın:

1. **PHP katmanı**: opcache açık ve timestamp kontrolü kapalıysa → reload PHP-FPM.
1. **Cache**: `data/cache/` veya Redis (sürüm sayfası 60 saniye, güncelleme kontrolü 30 dakika).
1. **CDN**: `curl -skI -A 'Mozilla/5.0' <url>` ile `cf-cache-status` bakın. `HIT` cache demektir; işe yaramaz bir `?v=1` ekleyip atlatıp doğrulayın.
1. **Tarayıcı**: sert yenileme (Ctrl+F5).

Değişen statik dosyaların (CSS/JS) `?v=` değeri yenilenmeli, yoksa ne tarayıcı ne CDN yenisini çeker.

## Yükleme başarısız

| Belirti | Neden |
| --- | --- |
| Başarı diyor ama dosya değişmedi | `public/assets/...` yazılamıyor (sahibi `www` değil) |
| 413 | nginx'in `client_max_body_size` değeri çok küçük |
| Sadece avatar başarısız | GD / fileinfo eksik; yükleme otomatik olarak «link doldur»a düşer |
| Kanıt belgeleri yüklenemiyor | Tek parça 1 MB, en fazla 5 parça sınırı |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## Aniden çok yavaşladı

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| Gösterge | Normal | Kritik |
| --- | --- | --- |
| `pressure/memory` içindeki `full avg300` | \< 5 | \> 10 |
| `pressure/io` içindeki `full avg300` | \< 10 | \> 20 |
| swap'ın `si` / `so` değeri | 0 | sürekli 0 değil |

**Belleği `free` çıktısındaki used veya RSS toplamıyla değerlendirmeyin**: paylaşılan sayfalar iki kez sayılır. Gerçek kullanım için `/proc/*/smaps_rollup` içindeki `Pss` değerlerini toplayın.

## Disk dolu

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Önce sınıflandırın, sonra silin: tek seferlik çöpler (eski loglar, eski yedekler), büyüyen cachelar (loglar, geçici dosyalar), gerçek veriler. **GB boyutundaki dosyalara tam doğrulama yapmayın**, yavaş diskte çok yavaş olur.

Log rotasyonunun ayarlı olmaması «diskin yavaş yavaş dolması»nın en sık nedenidir.

## Sorun gidermenin temel sırası

1. **Sadece okuma**: loglar, durum kodları, `df`/`free`/`uptime`.
1. **Doğrulama**: tekrarlanabiliyor mu, herkeste var mı.
1. **En az değişiklik**: önce reload deneyin, yeniden başlatmayı sonra düşünün.
1. **Geri alma planı**: harekete geçmeden nasıl geri döneceğinizi düşünün.

«Bence çökecek» kendi başına müdahale nedeni değildir — hizmeti durduracak, yapılandırmayı değiştirecek ya da veri taşıyacaksanız önce neyi, neden ve nasıl geri alacağınızı söyleyin.
