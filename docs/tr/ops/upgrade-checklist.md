<h1>Yükseltme ve yayın kontrol listesi</h1>

Kod tamam, paket hazır — asıl sorun çıkaran adım «dağıtım»dır. Bu listeyi sırayla uygularsan çoğu hatayı engellersin.

## 1. Yayından önce

- [ ] `git status` temiz, tanımadık geçici dosya yok (`.tmp_*`, hata ayıklama betikleri)
- [ ] Sürüm numarası tek bir yerde değişti: `config/app.php` içindeki `version`
- [ ] `php code-scripts/docgen.php --check` geçiyor
- [ ] `php docs-internal/i18n/extract.php --check` geçiyor
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` sözdizimi hatası yok
- [ ] Ön yüz değiştiyse derleme yapıldı (`npm run build`), çıktı `public/assets/dist/` içinde
- [ ] Paketleme: `php code-scripts/build-dist.php --priority=normal --min-supported=<最低支持版本>` (ön yüz değişmediyse `--skip-frontend` eklenebilir)
- [ ] `dist/release.json` resmî sitedeki `data/releases.json` içine konuldu (otomatik güncellemenin yayın kaynağı bunu okur)
- [ ] Pakette `vendor/` ve `public/assets/dist/` var (yoksa paket çok daha küçük olur, bir bakışta anlaşılır)
- [ ] Pakette `.nomen-package.json` var (otomatik güncelleme dosya listesini bununla karşılaştırır)
- [ ] Paket boyutu önceki sürümle yaklaşık aynı (çok fark varsa bir şey eksik demektir)

## 2. Yükleme

### Birinci seçenek: programın kendisinin kurmasını sağlayın (önerilir)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

Otomatik güncellemeyle aynı `UpdatePackage` mekanizmasını kullanır: aynı «hangi dosyalara dokunulmaz» kuralı, aynı ön izleme, aynı yedek ve geri alma. `--dry-run` çıktısındaki «skip» listesi tam olarak sitenin kendi öğeleridir (`config/`, `vendor/`, yükleme dizinleri…), tek bir bayt bile değiştirilmez. Bu yol **dışlama listesini ezberlemeni gerektirmez**.

`--sha256=<值>` ekleyerek paketin kaynağını da doğrulayabilirsin; vermezsen yerel olarak hesaplanan değer kullanılır, o da yalnızca paketin bütünlüğünü garanti eder.

### Alternatif: rsync (yalnızca ince kontrol gerektiğinde kullanın)

Elle rsync'in tek tuzağı şudur: `--delete`, hem «pakette ve sitede var ama sürümleri farklı» hem de «sitede var ama pakette yok» dosyaları birlikte halleder. Dışlama listesini **elle kopyalama** — komutla üret:

```bash
php bin/nomen deploy:exclude
```

Çıktıda doğrudan kullanılabilir bir satır rsync parametresi vardır. Kurallar `src/PackageRules.php` dosyasından gelir — otomatik güncellemeyle aynı kopyadır, sapmaz. Özü tek bir şeydir: `config/` tümüyle dışlanır, yalnızca `config/app.php` geçer (sürüm numarası ve yeni yapılandırma anahtarları onunla dağıtılır).

Hangi yolu seçersen seç, yüklemeden önce:

- [ ] Sitenin yedeğini al: veritabanı + dosyalar; **yedeği `/tmp` içine koy, web root'a koyma**
- [ ] Sitede otomatik güncelleme açıksa önce `data/updates/` içinde devam eden bir güncelleme olmadığını doğrula (`update.lock` / `maintenance.json`), ya da genel anahtarı geçici olarak kapat — elle dağıtımla otomatik güncelleme çakışmasın
- [ ] Sunucudaki dosyaların md5'ini karşılaştır, başka birinin değiştirmediğini doğrula (paralel değişiklikler çok yaygındır)

## 3. Yükleme sırası

1. **Önce kaynaklar, sonra şablonlar**. CSS/JS'in tamamı yüklenir, en son yeni `?v=` değerine başvuran şablonlar yüklenir. Tersi yapılırsa «şablon yeni sürümü gösterir ama kaynak hâlâ eski» olur; ziyaretçiler eski baytları alır.
1. Paketten çıkan dosyalar 666 iznindedir; yükleme bitince topluca değiştir:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. Yükleme bitince her dosyanın md5'ini tek tek doğrula, yalnızca rsync'in çıkış koduna bakma.

## 4. Dağıtımdan sonra

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` yeni sürüm numarasını gösteriyor
- [ ] Ana sayfa / giriş / dokümantasyon / sürüm sayfası — hepsi 200
- [ ] Eklenti kaynakları 200 (`/plugin-assets/<slug>/...`)
- [ ] Hata günlüğünde yeni `[nomen]` / `[Plugins]` yok
- [ ] Bir kez giriş yap (gerçekten giriş yap), sadece sayfanın açıldığına bakma
- [ ] Yönetim paneline girilebiliyor, genel bakış sayfasındaki veriler normal

## 5. CDN

- [ ] Statik kaynakların `?v=` değeri değişti, `cf-cache-status` artık eski `HIT` değil
- [ ] HTML sayfaları `DYNAMIC` (önbelleklenmiyor)
- [ ] Aynı adlı dosya (ör. `nomen-x.y.z.zip`) üzerine yazıldıktan sonra herkese açık sha256 değeri kaynak sunucuyla aynı; aynı değilse kullanıcıdan CF panelinde o URL'yi temizlemesini iste

## 6. Geri alma (rollback)

Başlamadan önce düşünülmüş olmalı:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **Migrasyon her zaman geri alınamaz** (sütun eklemek tolere edilebilir, sütun silmek edilemez). Bu yüzden yıkıcı migrasyonlar ayrı bir sürüme konur — önce «yalnızca ekleyen, silmeyen» bir tur yayınlanır.
- Geri aldıktan sonra `php bin/nomen upgrade` çalıştırarak sürüm kaydını hizala; yoksa `/api/version` yanlış numara gösterir.

## 7. Sürüm notları

Kullanıcılara gösterilecek değişiklik günlüğü «Yeni / İyileştirmeler / Düzeltmeler» olarak gruplanır; her satır, **hissedilebilir değişikliği** sade bir dille anlatan tek cümledir, commit başlığı yazma, iç modül adı yazma.

Sona ürünün gerçeklerini ekle: dosya adı, boyut, SHA-256, indirme adresi.

## Sık karşılaşılan kazalar ve önleme

| Kaza | Önleme |
| --- | --- |
| Sitenin özel dosyaları silindi (`config/home-*.php`, `vendor/` içine elle kurulan bağımlılıklar) | Önce `php bin/nomen deploy --dry-run` ile bak; elle kopyalanmış listeyle `rsync --delete` kullanma |
| Yükleme dizini `--delete` ile silindi | Rsync şartsa: `php bin/nomen deploy:exclude` ile parametreleri üret, `--dry-run` çıktısında önce "would delete" satırına bak |
| `config/installed.php` / `config/plugins.php` üzerine yazıldı | Bu ikisi `PackageRules::PROTECTED_FILES` içindedir; paket kurulumu onlara asla dokunmaz |
| Dağıtımdan sonra stiller tamamen kayboldu | Önce kaynak, sonra şablon; `/plugin-assets/` erişiminin açık olduğunu kontrol et |
| Migrasyon yarıda başarısız oldu | Önce yedek al; migrasyonu yeniden çalıştırılabilir yaz |
| Yeniliği yalnızca kendi tarayıcında görüyorsun | CDN'i ve `?v=` değerini kontrol et |
| Migrasyonu çalıştırmayı unuttun | `bin/nomen deploy` otomatik çalıştırır; elle yüklüyorsan bu adımı mutlaka ekle ve bitince curl ile sürüm numarasını doğrula |
