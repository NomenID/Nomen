<h1>Günlükler ve izleme</h1>

Bir şey bozulduğunda en değerli şey günlüklerdir. Nomen'in günlükleri üç katmandan oluşur: nginx, PHP-FPM ve uygulama.

## Nerede oldukları

| Günlük | Konum (BT paneli) | İçerik |
| --- | --- | --- |
| nginx erişim | `/www/wwwlogs/<域名>.log` | Her istek için: IP, UA, durum kodu, geçen süre |
| nginx hata | `/www/wwwlogs/<域名>.error.log` | Upstream zaman aşımları, PHP çökmeleri |
| PHP-FPM | Aynı (`error_log` onu gösterir) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Uygulama | Aynı | `error_log()` çıktısı |

BT paneli yoksa: `php.ini` içindeki `error_log` ve nginx'in `access_log` / `error_log` yönergelerine bakın.

## Önek kuralları

| Önek | Kaynak | İlgilenilmeli mi? |
| --- | --- | --- |
| `[nomen]` | Çekirdek hataları; 500'ler 8 karakterli kod taşır | Evet |
| `[Plugins]` | Eklenti yükleme / hook kaydı başarısızlıkları | Evet |
| `[SECURITY]` | Ayarlanmamış pepper gibi şeyler | **Mutlaka** |
| `[Session]` / `[redis]` / `[cache]` | Arka uç geri dönüşleri | Ara sıra |
| `[GeoIP]` | Eksik kitaplık / ayrıştırma hataları | Yoksay |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## Kullanıcının hatası nasıl araştırılır

Kullanıcı size 8 karakterli bir kod verir (sayfada gösterilen):

```bash
grep '3f9a1c7e' <域名>.error.log
```

Kodlar yalnızca 500'ün üzerindeki hatalarda olur; 4xx kod üretmez (bu normal bir reddetmedir).

Kod yok mu? Bir zaman noktası ve sayfa adresi verin:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## Erişim günlüğünde ne görülür

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**nginx'in log\_format'ına dikkat**: varsayılan biçimde süre yoktur; `$request_time`'ı kendiniz vhost'a ekleyin.

## Günlüklerden ne beklenmemeli

- **PHP'nin hata günlüğü kapalı olabilir**: `display_errors=Off` ve `log_errors=Off` iken hiçbir şey yazılmaz. Şununla kontrol edin: `php -i | grep log_errors`
- **CLI ve FPM günlükleri aynı yer değildir**: `php bin/nomen` hataları stderr'e gider, nginx günlüklerine değil.
- **`error_log()` PHP'nin error\_log'una yazar**, uygulamanın kendi dosyasına değil. Ayırmak için `error_log($msg, 3, '/path')` kullanın.

## İzleme

Dış sonda yeterliyse bir sürü ajan kurmayın. En azından:

1. **HTTP sondası**: gerçekten PHP render eden bir adresi vurun (`/special/version`), dakikada bir, 3 ardışık başarısızlıkta uyarı.
1. **Disk**: %85'in üzerinde uyarı.
1. **Sertifikalar**: son kullanma tarihinden 14 gün önce uyarı.
1. **Yedekler**: bir dosya 26 saatten uzun süredir güncellenmediyse uyarı.

Uptime Kuma'yı kendiniz barındırıyorsanız, heartbeat verileri MySQL'de (SQLite'da değil) durur. Son durumu sorgulamak için:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

Bir kesinti olduğunda önce **zaman çizelgesine** bakın (ne zaman, hangi siteler, ne sebeple) — kendiniz defalarca örneklemekten daha güvenilirdir.

## Saklama ve gizlilik

- Erişim günlükleri IP ve UA içerir — bunlar kişisel veridir; saklama süresini gizlilik politikasına yazın.
- **Günlüklere token, parola veya e-posta kodu yazmayın**. Hata ayıklama bitince `error_log` satırını kaldırmayı unutmayın.
- Sıkıştırılmış günlükleri 14 gün tutmak son sorunları bulmaya yeter; uzun vadeli eğilimler için günlüklere değil izlemeye bakın.

## Kontrol listesi

- [ ] `log_errors` açık ve hataların düşeceği bir yer var
- [ ] Günlük döndürme yapılandırılmış ve `logrotate -d` deneme olarak çalıştırılmış
- [ ] 500 kodları günlüklerde aranabiliyor
- [ ] Bir HTTP sondası var ve dinamik bir sayfayı vuruyor
- [ ] Günlüklerde hassas değer yok
