<h1>Günlük bakım</h1>

Sıklığa göre sıralanmıştır. Her madde tek bir komutla doğrulanabilir, hafızaya güvenmek gerekmez.

## Her gün (veya alarm tetiklendiğinde)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## Her hafta

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

Yedek için ölçüt «geri yüklenebilir olmasıdır», «dosyanın var olması» değil. Ayda en az bir kez tatbikat yapın (bkz. [Yedekleme ve geri yükleme](../integrate/backup-restore.nomen)).

## Her ay

| Öğe | Nasıl kontrol edilir |
| --- | --- |
| Sertifika geçerlilik süresi | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| GeoIP veritabanı güncellemesi | mmdb dosyasını yeniden indirin (GeoLite2 her hafta güncellenir; güncellenmezse şehir tespiti kayar) |
| Etkinlik günlüğü büyümesi | `SELECT COUNT(*) FROM activity_logs;` çok büyükse zamana göre arşivleyin |
| Bağımlılık güvenliği | `composer audit` (composer varsa) |
| Yavaş sorgular | `slow_query_log` içinde yeni çıkan var mı bakın |

## Her üç ayda bir

- **Geri yükleme tatbikatı**: yedeği test ortamında geri yükleyin; oturum açılabiliyorsa geçer.
- **Yetki denetimi**: `SELECT id, unid, username, role FROM users WHERE role='admin';` geri alınması gerekenleri geri alın.
- **Token temizliği**: süresi dolmuş `oauth_access_tokens` / `oauth_refresh_tokens` silinebilir.
- **Eklenti güncellemesi**: `php bin/nomen plugins list` ile sürüm gereksinimleri yüzünden atlanan olup olmadığına bakın.

## Günlük döndürme (log rotation)

Rotation yapılmazsa günlükler er ya da geç diski doldurur.

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

PHP-FPM hata günlükleri de nginx günlükleri de kapsanmalı. **Değişiklikten sonra `logrotate -d` ile bir kez kuru çalıştırma yapın** ve dosyaların eşleştiğini doğrulayın.

## İzleme (monitoring) neye bakmalı

| Metrik | Normal | Alarm eşiği |
| --- | --- | --- |
| HTTP durum kodu | 2xx/3xx | 5xx art arda görünmesi |
| Yanıt süresi | \< 500ms | \> 2s, 1 dakika boyunca sürerse |
| Bellek baskısı `full avg300` | \< 5 | \> 10 |
| G/Ç baskısı `full avg300` | \< 10 | \> 20 |
| Disk kullanımı | \< 80% | \> 90% |
| Veritabanı bağlantı sayısı | stabil | sınıra yakın |

Dış probe'lar için **PHP'yi gerçekten render eden bir adres** hedefleyin (ör. `/special/version`) — statik ana sayfayı denemekten çok daha iyi gerçek durumu yansıtır.

## Program güncelleme

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

Tam prosedür ve kapsam dışı durumlar için [Kurulum / yükseltme](../install.nomen) ve [Uyumluluk ve yükseltme](../internals/compatibility.nomen) bölümlerine bakın.

## Mevsimsel işler

- Okul açılmadan / etkinlikten önce kapasiteye bakın; etkinlik günü büyütmeye çalışmayın.
- Alan adı ve sertifika son kullanma tarihlerini takvime işleyin.
- Bakımı devretmeden önce (üç ay sonraki kendi hafızanız dahil) «hangi makine, hangi dizin, yedekler nerede» diye yazın.
