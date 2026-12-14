<h1>Uyumluluk ve yükseltme</h1>

## Sürüm numarası nerede

Yalnızca tek bir yerde: `config/app.php` içindeki `version`. `build-dist.php` paket adını oradan alır, `/special/version` onu gösterir ve `/api/version` onu bildirir.

`/api/version` **yalnızca bu sitenin gerçekte çalıştırdığı sürümü bildirir** (quickbuild'in `+qb` soneki de aynen döndürülür); artık “en son resmî sürüm / sitenin sürümü” şeklinde iki kademe yok.

Yeni sürüm olup olmadığına sürüm kaynağından bakılır: resmî sitede `official` eklentisi `/official-api/releases/latest` uç noktasını sağlar (`data/releases.json` okur); sıradan sitelerde bu uç nokta varsayılan olarak yoktur; yalnızca `config/autoupdate.php` içindeki `feed` resmî adrese işaret ediyorsa vardır. Sürüm kaynağı indirme adresini, SHA-256'yı, önceliği ve en düşük desteklenen sürümü taşır.

## Yükseltme süreci

En sağlamı programın kendini kurmasına izin vermektir — sitenin özel dosyalarını tanır, kendisi yedek alır ve kendisi migration'ları çalıştırır:

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy` ve otomatik güncelleme aynı `UpdatePackage`'i kullanır: aynı kurallar, aynı prova, aynı dosya yedeği. `--dry-run`'ın bastığı “atlandı” listesi sitenin kendi şeyleridir — bir baytına bile dokunulmaz.

`upgrade` dört şey yapar: çekirdek migration'larını çalıştırır, UNID'yi tamamlar (500 satırlık gruplar hâlinde), sürüm kaydını günceller ve geçici önbellekleri temizler. **`config/` içindeki hiçbir şeyi değiştirmez** ve eklentilere dokunmaz.

Eklentiler ayrı çalıştırılır:

```bash
php bin/nomen plugins migrate
```

### Dosyaları elle değiştirirken

Hariç tutma listesini elle kopyalama — bir komutla üret:

```bash
php bin/nomen deploy:exclude
```

Kullanıma hazır tek satır rsync argümanı basar; kurallar paket kurma mantığıyla aynı kaynaktan gelir.

## Dosyalar üç kategoriye ayrılır

Paket kurulurken her dosya üç kategoriden birine göre işlenir; kurallar tek bir yerde, `src/PackageRules.php` içinde yazılıdır:

| Kategori | Örnek | Paket kurulurken |
| --- | --- | --- |
| Sitenin özel dosyaları | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, yükleme dizini, `public/.user.ini` | Üzerine yazılmaz, silinmez |
| Varsa korunur | `vendor/`, `composer.json`, `composer.lock`, `config/` içindeki `app.php` dışındaki diğer dosyalar, `public/assets/brand/` | Eksik olan tamamlanır, olanlara dokunulmaz |
| Program dosyaları | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`… | Üzerine yazılır; yeni sürümün artık istemedikleri listeye göre silinir |

`config/app.php` tek istisnadır: yeni sürümle birlikte gelir; sürüm numarası ve yeni yapılandırma anahtarları onun üzerinden dağıtılır.

Sitede programın tanımadığı dosyalar varsa (özel ana sayfa şablonu, elle kurulmuş bağımlılıklar), bunları `config/autoupdate.php` içindeki `protect`'a yaz; paket kurulurken onlara da dokunulmaz.

**Bu neden koda yazılıyor da belgelere değil**: eskiden paketleme betiğinin, deploy komutunun ve işletim belgelerinin her birinin ayrı bir hariç tutma listesi vardı; siteye özel bir dosya eklemek üç yeri değiştirmek demekti. Biri kaçarsa dosya bir sonraki deploy'da silinir — sorun kaydedilmemiş olması değil, üç kez kaydedilip sonra birbirinden sapmış olması.

## Ne kırıcı değişiklik sayılır

| Değişiklik | Kırıcı | Neden |
| --- | --- | --- |
| Tablo / sütun eklemek (nullable) | Hayır | Eski veri değişmez |
| Hook / parametre eklemek (sona eklenen) | Hayır | Eski callback'ler fazla parametreleri yok sayar |
| Hook parametre sırasını değiştirmek / hook'u silmek | Evet | Eklenti callback'leri kaymış veri alır |
| Çekirdek tablo yapısını değiştirmek (sütun silme, tür değiştirme) | Evet | Eklenti o sütunu okuyabilir |
| `plugin.json` zorunlu alanlarını değiştirmek | Evet | Eski eklentiler yüklenemez |
| Şablon değişken adlarını değiştirmek | Evet | Temaların üzerine yazdığı şablonlar undefined alır |
| Şablon değişkeni eklemek | Hayır (ama temalar kullanmaz) | Eski şablonlar yeni değişkeni yok sayar |
| `config/` anahtar adlarını değiştirmek | Evet | Eski sitenin yapılandırması işlemez, sessizce varsayılana düşer |

Kırıcı değişiklikler `major` hanesine düşmeli ve yükseltme belgesinde nasıl migration yapılacağı açıkça yazılmalı.

## Eski siteleri yükseltirken sessiz farklar

Çökmeden daha uğraştırıcı olan “hata vermiyor ama davranış değişti”dir:

- `config/installed.php` içinde eksik olan yeni anahtar varsayılan değerini kullanır. Çoğu durumda sorun olmaz; ama `pretty_urls` gibi **yazmamak true demek** olan anahtarlara dikkat; böyle bir anahtara göz kulak olmak gerekir.
- `requires.Nomen` karşılanmayan bir eklenti **sessizce atlanır**; `error_log` içinde yalnızca bir satır kaydedilir. Yükseltmeden sonra mutlaka `php bin/nomen plugins list` çalıştırıp `未启用` olan var mı bak.
- Layout'u eksik olan tema varsayılan temaya düşer; hata yerine “stil tuhaf görünüyor” şeklinde olur.
- `data/build.json` hızlı derleme (quickbuild) sürümünün işaretidir; resmî paketlerde bulunmaz. Quickbuild'den resmî pakete geçerken onu silmek gerekir, yoksa sürüm sayfası sürekli derleme bilgisi gösterir.

## Pretty URL'siz mod

`config/installed.php` içindeki `app.pretty_urls`:

| Değer | Davranış |
| --- | --- |
| `true` / yazılmamış | Normal yollar (`/login`) |
| `false` | Sorgu dizesi modu (`index.php?page=login`) |

Pretty URL açık olmayan sitelerde `Router` yolu `$_GET['page']`'ten alır; `Response::redirect()` ve şablonlardaki site içi bağlantılar `Url::filterHtml()` tarafından yeniden yazılır. **Eklentilerin ve temaların bu yüzden kod değiştirmesine gerek yok**; ama elle yazılan mutlak adresler `Url::to()`'dan geçmeli:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

Elle yazılmış bir `<a href="/example">` sorgu dizesi modunda `filterHtml()` tarafından değiştirilir (yalnızca `public/` altında gerçek dosyası olmayan adresler değiştirilir), o yüzden genelde dert etmeye gerek yok; ama JS ile kurulan adresler değiştirilemez — onları `window.Nomen.url()` ile kendin kurmalısın.

## Çalışma ortamı

| Öğe | Gereksinim |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3 (CI üçünü de koşar) |
| Uzantılar | `openssl`, `pdo_mysql` veya `pdo_sqlite`; isteğe bağlı `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

`openssl` yoksa OIDC yalnızca sıradan OAuth gönderir (id\_token göndermez); `gd` yoksa avatar yükleme bağlantı vermeye düşer; `fileinfo` yoksa yükleme uzantıya bakarak yapılır; `redis` yoksa oturum ve önbellek dosyaya / veritabanına düşer.

**Bunların hepsi sessiz düşüşlerdir**; `php bin/nomen doctor` mevcut ortamın yeteneklerini listeler.

## Migration'ların uyumlu yazımı

Migration yazarken “bu sitenin sürümü çok eski olabilir” varsayımıyla hareket et:

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Geri alınamaz değişiklikler (sütun silme, tür değiştirme) ayrı bir sürümde olmalı; önce o sütunu okuyan bütün kod onu okumayı bırakmalı, sonra silinmeli.

## Kontrol listesi

- [ ] Yükseltmeden önce veritabanı ve dosyalar yedeklendi; yedek web root'ta değil
- [ ] Hem `upgrade` hem `plugins migrate` çalıştırıldı
- [ ] `plugins list` içinde sessizce atlanan eklenti yok
- [ ] `/api/version` yeni numarayı gösteriyor
- [ ] Sürüm sayfasında artık `data/build.json` kalmamış
- [ ] Pretty URL'siz sitede site içi bağlantılar örneklemle kontrol edildi
