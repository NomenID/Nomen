<h1>Eklenti Yayınlama</h1>

Eklentinin sürüm numarası, README'si, lisansı ve yayınlama süreci çekirdekten ayrı iki iştir. Çekirdek yükseltmesi eklentiyi de yükseltmeye zorlamamalı ve eklenti de her zaman çekirdekle aynı anda yayınlandığını varsaymamalıdır.

## Sürüm numarası

`major.minor.patch`, `plugin.json` içindeki `version` alanına yazılır:

| Basamak | Ne zaman değişir |
| --- | --- |
| `patch` | Yalnızca hata düzeltmesi, metin değişikliği veya lisans değişikliği |
| `minor` | Yetenek eklendi (yeni hook, yeni sayfa, yeni komut) |
| `major` | Uyumsuz değişiklikler: yapılandırma anahtarı silindi, tablo yapısı değişti, daha yeni çekirdek sürümü gerekiyor |

`requires.Nomen` da buna göre değişir: yalnızca yeni çekirdekte bulunan bir arayüz kullanıyorsanız alt sınırı yükseltin. **Alt sınırı biraz düşük tutmanın zararı yoktur**; çok yüksek tutmak, hâlâ kullanılabilir durumdaki eski siteleri dışarıda bırakmak demektir.

## Yayınlamadan önce

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

4. madde gözden kaçmaya çok müsaittir: `.mysql.sql` ne kadar doğru yazılırsa yazılsın SQLite sürümünde bir söz dizimi farkı olabilir; yerelde denemezseniz kullanıcının bildirmesini beklersiniz.

## Pakete ne konmalı

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

`LICENSE` dosyasının ilk paragrafı yazarın kendi beyanıdır; bir boş satırdan sonra lisansın tam metni gelir; `plugin.json` içindeki `license` alanına SPDX tanımlayıcısı yazılır ve ikisi birbiriyle tutarlı olmalıdır. Kaynak dosyaların başlığı da aynı düzeni izler (bu deponun alışkanlığı yedi satırdır: telif hakkı, lisans, LICENSE'a atıf, Source, Project).

## README'de mutlaka yazılması gerekenler

- Eklenti ne işe yarar, nereye kurulur (`config/plugins.php` içindeki `enabled`)
- Hangi adresler açık: özel sayfalar, bağlama noktaları, yönetim sayfaları, rotalar
- Tablo oluşturuyor mu, hangi migrasyonlar çalıştırıldı
- Hangi komutları kaydediyor
- Hangi PHP eklentileri gerekiyor, çekirdek sürümü şartı ne
- Lisans

**Sonraki bakım yapan kişiyi tahmin yürütmek zorunda bırakmayın.** Bu madde, eklenti sözleşmesinin otomatik olarak denetlenemeyen ama uzun vadeli bakımı en çok etkileyen tek parçasıdır.

## Yayınlama

```bash
git tag v1.2.0
git push origin main --tags
```

GitHub Release'de bu sürümde neyin değiştiğini yazın (kullanıcının hissedebileceği değişiklikler, commit başlıkları değil) ve zip'i veya kaynak paketini ekleyin. Eklentiler genelde ayrı bir indirme sitesi gerektirmez: `git clone` kurulum yönteminin kendisidir.

## Çekirdek paketiyle birlikte dağıtım

Eklenti çekirdek sürüm paketiyle birlikte yayınlanacaksa (şu anda altı tane: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), üç şey yapmanız gerekir:

1. Çekirdek deposundaki `code-scripts/build-dist.php` içindeki `$bundledPlugins` listesine slug'ı ekleyin;
1. `config/plugins.php` içindeki `enabled` varsayılan listesi, kurulumdan sonra varsayılan olarak etkinleştirilip etkinleştirilmeyeceğini belirler—**dikkatli olun**, varsayılan olarak etkinleştirmek, her yeni sitenin bir saldırı yüzeyi ve bakım yükü daha kazanması demektir; `search` paketle birlikte gelen ama varsayılan olarak kapalı olan örnektir;
1. `docs/plugins/index.md` içindeki resmî eklenti tablosuna bir satır ekleyin.

Paketleme betiği önce bu eklentileri `plugins/` dizinine clone'lar, sonra paketler; biri eksikse betik doğrudan hata verip çıkar.

## Pakete dahil etmeden dağıtım

Eklenti yalnızca kendi deposunda da yayınlanabilir; kullanıcı `plugins/<slug>` dizinine clone'layıp etkinleştirir. Böylece çekirdek paketi eklentiler yüzünden büyümez. Resmî `quick-central-login` tam da böyle bir örnektir.

## Yükseltmede kullanıcı verisini kaybetmeyin

- Migrasyonlar yalnızca ileriye ekler; yayınlanmış dosyalar değiştirilmez.
- Yapılandırma anahtarını yeniden adlandırırken eski anahtarı da okumaya devam edin (`Plugins::config()` dosyayı varsayılan değerlerin üzerine birleştirir, eski anahtar durduğu sürece okunabilir), sonraki major sürümde silin.
- Eklentiyi kaldırmak**tabloyu silmekle aynı şey değildir**. Kullanıcı dizini sildikten sonra verinin veritabanında kalması iyi bir şeydir; gerçekten temizlik gerekiyorsa `example:uninstall` komutu sunun ki kararı kullanıcı versin.
