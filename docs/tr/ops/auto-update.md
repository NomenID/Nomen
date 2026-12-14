<h1>Otomatik Güncelleme</h1>

Otomatik güncelleme varsayılan olarak açıktır: güncelleme kaynağı resmi yayın kaynağını gösterir, paneldeki genel anahtar varsayılan olarak açıktır ve panel zamanlayıcısı çalıştığında her 12 saatte bir kontrol yapılır. Varsayılan olarak yalnızca son basamak (patch) sürümleri otomatik kurulur; ikinci / birinci basamaktaki değişiklikler yalnızca bildirilir. `config/autoupdate.php` siteye aittir; otomatik güncelleme ve yükseltme paketleri mevcut dosyanın üzerine yazmaz.

> ⚠️ **Özel gereksinimleriniz varsa önce otomatik güncellemeyi kapatın.** Örneğin sitenin özel dizinleri, standart dışı bir veritabanı, ek yükleme dizinleri veya özel yedekleme gereksinimleri varsa: önce paneldeki genel anahtarı kapatın, `config/autoupdate.php` dosyasını düzenleyin ve `php bin/nomen update check` çalıştırıp yayın kaynağının okunabildiğini doğrulayın; sonra yeniden açıp açmamaya veya güncelleme akışını değiştirip değiştirmemeye karar verin. Otomatik güncelleme çalışırken yapılandırmayı değiştirmeyin.

## Güncelleme kaynağı

`feed` boş bırakılırsa resmi yayın kaynağı kullanılır; güncellemelerin hiç kontrol edilmemesi için `'off'` yazılır:

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

Yükseltme öncesindeki eski sitelerde dosyada hâlâ `'feed' => ''` varsa, yükseltme sonrasında da resmi kaynağa göre kontrol edilir; elle değiştirmeye gerek yoktur.

Ayrıca ortam değişkenleriyle geçersiz kılınabilir:

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` yalnızca bu sitenin gerçekte çalışan sürümünü bildirir. Resmi yayın bilgileri, `official` eklentisi tarafından resmi sitede `/official-api/releases/latest` olarak sağlanır; bu eklenti resmi sitenin `data/releases.json` dosyasını okur. Normal sitelerde bu uç varsayılan olarak yoktur; `feed` öğesini resmi adrese yönlendirmek yeterlidir (aynı biçimdeki herhangi bir statik JSON'a da yönlendirilebilir). Resmi sitenin `official` eklentisini kurup etkinleştirmesi gerekir; normal sitelerin buna ihtiyacı yoktur. Bu eklenti**çekirdek yayın paketiyle birlikte dağıtılmaz**; uç ve döndürülen dosya, resmi sitenin kendi `config/plugins/official.json` dosyasında elle yazılır:

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

Sürüm çıkarırken yalnızca `data/releases.json` değiştirilir; eklentinin kendisine dokunulmaz.

## Otomatik güncelleme kapsamı

`scope` varsayılan olarak `patch` değerindedir: **yalnızca son basamağın değişmesine izin verilir** (`1.7.0 → 1.7.1`)

| Değer | Otomatik kurulmasına izin verilen |
| --- | --- |
| `patch` (varsayılan) | Yalnızca `x.y.z → x.y.z+1` |
| `minor` | İkinci basamak da izinli (`1.7 → 1.8`) |
| `major` | Birinci basamak da izinli (`1.x → 2.0`) |

İkinci / birinci basamaktaki değişiklikler varsayılan olarak yalnızca bildirilir, otomatik kurulmaz; izin vermek için yapılandırmada `scope` öğesini açıkça değiştirin veya `NOMEN_UPDATE_SCOPE` ortam değişkenini ayarlayın. Bu, WordPress'in «güvenlik / küçük sürümler varsayılan olarak otomatik, büyük sürümler opt-in» yaklaşımıyla aynı düşüncedir; yalnızca varsayılan daha muhafazakârdır.

## Öncelik

Yayın kaynağı her yayına bir `priority` ekler:

| Öncelik | Anlam | Davranış |
| --- | --- | --- |
| `security` | Güvenlik düzeltmesi | Bakım penceresini atlar, hemen kurar |
| `critical` | Ciddi sorun | Bakım penceresini atlar, hemen kurar |
| `normal` (varsayılan) | Normal düzeltme | Bakım penceresi içinde kurar |
| `feature` | Özellik güncellemesi | Varsayılan olarak yalnızca bildirir; `min_priority` `feature` yapılırsa otomatik kurar |

`min_priority` varsayılan olarak `normal` olduğundan `feature` otomatik kurulmaz.

## Her siteye özel plan

Hepsi `config/autoupdate.php` dosyasına yazılır:

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

`window` boş bırakılırsa her iki modda da kurulum zamanı kısıtlanmaz (varsayılan olarak her zaman kurulabilir). `window_mode` varsayılan olarak `allow` değerindedir; tersini kullanmak istiyorsanız `deny` yazın. Örneğin `window => '09:00-18:00', window_mode => 'deny'` çalışma saatlerinde kurulmayacağı anlamına gelir.

Zaman PHP saat dilimine (`date_default_timezone_get()`) göre hesaplanır. `security` / `critical` pencere kısıtlamasına tabi değildir.

Zamanlayıcı saatte bir `update.check` öğesini çağırır ve bu sefer gerçekten kontrol edilip edilmeyeceğine o karar verir; cron yapılandırılmazsa otomatik çalışmaz ve panel bunu bildirir.

## Yedekleme: yedek başarısız olursa güncelleme yapılmaz

Güncellemeden önce iki yedek alınır; herhangi biri başarısız olursa işlem doğrudan durdurulur ve site dosyalarına dokunulmaz:

- **Veritabanı**: `php bin/nomen backup` mantığı çağrılır (SQLite için `VACUUM INTO`, MySQL için `mysqldump`), dosya `data/backups/` konumuna düşer, izin `0600` olur. Zaman aşımı (varsayılan 300 saniye) da işlemi durdurur.
- **Dosyalar**: `data/updates/backup-<旧版本>-<时间>.zip` en azından şunları içerir:
  - Üzerine yazılacak / silinecek program dosyaları;
  - `config/` klasörünün tamamı (`installed.php`, `plugins.php`, `skins.php`, `autoupdate.php` dahil);
  - `.env`, `public/.user.ini`, `public/assets/brand/`;
  - `plugins/`, `skins/`, `templates/`;
  - Profil resimleri / kanıt belgeleri / geliştirici simgeleri (`backup.uploads` ile kapatılabilir);
  - `data/oidc-key.json`, `data/build.json` vb.
- Yedek paketi bütünlük denetimi için yeniden açılır; öğe sayısı ve dosya listesi tutarlı olmalıdır. Boyut `backup.max_mb` (varsayılan 512 MB) değerini aşarsa işlem durdurulur; böylece diskin dolması önlenir.
- Sitenin kendi ek dosyaları `backup.extra` ile eklenir, `backup.exclude` ile hariç tutulur.

### Sitenin kendi dosyalarını koruma: `protect`

Güncelleme yalnızca iki tür dosyayı tanır: **program dosyaları** sürümle birlikte değişir, **siteye özel dosyalar** ise asla dokunulmaz. İkinci tür `src/PackageRules.php` içinde tanımlanır: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, yükleme dizini, `public/.user.ini`. Otomatik güncelleme ve `bin/nomen deploy` aynı kuralları kullanır.

Bunun dışında, sitede programın bilmediği şeyler varsa — özel ana sayfa şablonu `config/home-<slug>.php`, elle kurulan PHP bağımlılıkları, kendi yazdığınız statik sayfalar — **bunları `config/autoupdate.php` dosyasındaki `protect` öğesine yazın**:

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Dizin yazılırsa alt ağacın tamamı korunur. `protect` içindeki yollar güncelleme sırasında ne üzerine yazılır ne de silinir.

`vendor/`, `composer.json`, `composer.lock`, `config/` altındaki diğer dosyalar ve `public/assets/brand/` «varsa korunur» kategorisindedir; yalnızca eksik olanlar eklenir — bu yüzden elle kurulan bağımlılıklar tek bir güncellemeyle kaybolmaz. Yeni sürümle birlikte değişen tek dosya `config/app.php` dosyasıdır (sürüm numarası ve yeni yapılandırma anahtarları onunla dağıtılır).

**Bu kurallar paket kurma mantığı içindir.** `bin/nomen deploy` öğesini atlayıp `rsync --delete` kullanırsanız, rsync `protect` öğesini tanımaz ve siteye özel dosyalar yine silinir. Ya `bin/nomen deploy` kullanın ya da rsync parametrelerini `php bin/nomen deploy:exclude` ile üretin.

**Geri alma yalnızca program dosyalarını geri yükler.** Veritabanı geçişleri (migration) artımlıdır ve otomatik geri alınmaz; geçiş başarısız olursa `data/backups/` içindeki güncelleme öncesi veritabanı yedeğinden geri yükleyin. Yedekler parola karmaları ve anahtarlar içerebilir; web root içine koymayın ve dışarı göndermeyin. Veritabanı yedekleri otomatik temizlenmez; `data/backups/` klasörünü düzenli olarak elle temizleyin.

## Tek bir güncelleme ne yapar

1. `config/autoupdate.php` dosyasını ve yayın kaynağını okur; sürümü, kapsamı ve önceliği karşılaştırır.
1. Bir güncelleme politikası çeker (`policy_url`, varsayılan resmi site), bu sürümün imzalanıp imzalanmayacağını ve hangi genel anahtarlara güvenileceğini doğrular.
1. Yayın paketini `data/updates/` konumuna indirir, SHA-256 doğrular; kullanılabilir bir karması yoksa reddeder. İmza gerekiyorsa aynı dizindeki `.sig` dosyasını alıp imzayı doğrular; doğrulama başarısız olursa bu adımda durur.
1. Paketi güvenli şekilde açar (`..`, mutlak yollar, ters bölü işareti, sembolik bağlantılar ve aşırı büyük paketler reddedilir), paketin içindeki sürümü doğrular.
1. Dosya yedeği alır, veritabanını dışa aktarır; herhangi bir adım başarısız olursa burada durur.
1. Bakım moduna girer, ziyaretçiler 503 görür; dosyaların üzerine yazar, çekirdek ve eklenti geçişlerini çalıştırır, önbelleği temizler.
1. Bakım modundan çıkar, `/api/version` adresini yeniden ziyaret edip yeni sürümün etkin olduğunu doğrular.
1. Başarılı: güncelleme listesini yazar, etkinlik günlüğüne kaydeder, başarı e-postası gönderir; başarısız: dosyaları otomatik geri alır, başarısızlık e-postası gönderir.

Üzerine yazarken siteye ait öğeler atlanır. Tam liste `src/PackageRules.php` içindedir; burada yalnızca bir özet verilir — belgeye bir kopya daha koymak, kayma riski olan bir yer daha demektir:

- **Asla üzerine yazılmaz, asla silinmez**: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, profil resmi / kanıt belgesi / geliştirici simgesi dizinleri
- **Varsa korunur**: `vendor/`, `composer.json`, `composer.lock`, `config/` altında `app.php` dışındaki diğer dosyalar, `public/assets/brand/`
- **Yeni sürümle birlikte değişir**: `config/app.php` ve yukarıdakilerin dışındaki diğer tüm program dosyaları

## Yayın paketi imzası

Yayın paketinin yanına bir `<包名>.sig` dosyası konabilir; içeriği Ed25519 imzasıdır:

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

İmza paketin SHA-256 özetini kapsar, zip dosyasının tamamını değil. Genel anahtarların iki kaynağı vardır: çekirdeğe gömülü resmi genel anahtar ve `config/autoupdate.php` dosyasındaki `trusted_keys` (`key_id => base64` biçiminde 32 baytlık genel anahtar).

Resmi olarak iki anahtar gömülüdür: `nomen-2026` (birincil, parmak izi `9e806c401ddbb82a`) ve `nomen-2027` (yedek, parmak izi `a03b4a1b6818728c`). Parmak izi, genel anahtarın SHA-256 değerinin ilk 16 karakteridir. Yedek anahtar normalde kullanılmaz; birincil anahtar sızarsa iş, bir sonraki bölümdeki «anahtar değiştirme / iptal» adımlarıyla devralınır.

- Hiçbir genel anahtar yapılandırılmamışsa imza doğrulaması atlanır ve yalnızca bir günlük satırı yazılır — böylece kendi kurduğunuz kaynak takılıp kalmaz.
- Genel anahtar yapılandırılmış ancak güncelleme kaynağı `.sig` vermiyorsa veya doğrulama başarısız olursa, bu güncelleme durdurulur ve site dosyalarına dokunulmaz.
- Tamamen kapatmak istiyorsanız: `verify_signature` öğesini `false` yapın (veya `NOMEN_UPDATE_VERIFY_SIGNATURE=0` ortam değişkenini ayarlayın). Kapatıldığında yalnızca SHA-256 kontrol edilir; bu da tüm güveni güncelleme kaynağına devretmek anlamına gelir.
- Hangi sürümlerin imzalı olması gerektiği ve hangi genel anahtarların geçerli olduğu, bir sonraki bölümdeki «güncelleme politikası» ile de ayarlanabilir (politika da imzalıdır; değiştirilemiyorsa değiştirilemez).

Yayın tarafı imzalar; iki yöntem vardır:

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

`build-dist.php` `NOMEN_SIGNING_KEY` alamazsa «imzasız» uyarısı verir ve paketlemeye devam eder; böyle bir paket yayınlanırsa genel anahtar yapılandırılmış siteler güncellemeyi reddeder.

Özel anahtar, `NOMEN_SIGNING_KEY` öğesinin işaret ettiği dosyadan gelir (base64 biçiminde 64 baytlık özel anahtar); depoya ve CI'a koymayın. Yeni bir anahtar çifti üretmek için:

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

Genel anahtarı `trusted_keys` öğesine yazın (veya çekirdeğe gömün), özel anahtarı `NOMEN_SIGNING_KEY` öğesinin işaret ettiği dosyada saklayın.

## Güncelleme politikası: imza gerekip gerekmediği ve hangi anahtarlara güvenileceği

Bazı şeylerin değişmesi için kullanıcıların yükseltme yapmasını beklemek gerekmez: belirli bir sürümün «imza gerektirmeyecek» şekilde gevşetilmesi ya da sızan bir özel anahtarın hemen devre dışı bırakılması istenebilir. Bu yüzden güncellemeden önce çok küçük ve**aynı zamanda imzalı** bir politika çekilir:

```
GET https://nomenid.org/api/update-policy
```

Döndürülen şey imzalanmış dosyanın kendisidir; `Cache-Control: public, max-age=1800` başlığı ve ETag taşır. Site politika imzalamadıysa 404 döner, istemci yerel varsayılanı kullanır. Adresi değiştirmek için `config/autoupdate.php` dosyasındaki `policy_url` öğesini düzenleyin (boş bırakmak veya `off` = çekmemek).

### Politikada neler var

`php bin/nomen policy:sign` `data/update-policy.source.json` dosyasını okur ve `data/update-policy.json` dosyasını yazar:

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| Alan | İşlev |
| --- | --- |
| `signed_from` | Bu sürüm ve sonrası `.sig` taşımalıdır; daha eski sürümler zorlanmaz |
| `unsigned` | İstisna: imzasız olmasına açıkça izin verilen sürümler (ör. imzalanmaya vakti kalmamış hızlı sürümler) |
| `revoked_keys` | İptal edilen `key_id` değerleri; bunların imzaladığı paketler ve politikalar artık kabul edilmez |
| `add_keys` | Yeni genel anahtarlar `key_id => base64`; yeni sürüm çıkarmadan eklenebilir |
| `expires_at` | Bitiş zamanı; yazılmazsa varsayılan bir yıldır; süresi dolunca yerel varsayılan kullanılır |

İmza `payload` öğesini kapsar (base64 biçiminde standart bir JSON), dışına `{"payload": "...", "sig": {...}}` sarılır. İmza doğrulaması yalnızca**gömülü genel anahtar + `trusted_keys`** kullanır; politikanın kendi eklediği anahtarlar kullanılmaz — güven kendi kendine verilemez.

### Site bunu nasıl kullanır

- Çekildi, doğrulandı ve süresi dolmadıysa: bu sürümün imza gerektirip gerektirmediğine `signed_from` / `unsigned` ile karar verilir; genel anahtarlar `add_keys` / `revoked_keys` ile eklenip çıkarılır.
- Çekilemiyorsa, doğrulama başarısızsa veya süresi dolmuşsa: yerel varsayılan kullanılır (genel anahtar yapılandırılmışsa imza istenir), günlüğe bir satır yazılır. **Uç çalışmadı diye doğrulama kapatılmaz.**
- 6 saat yerel önbelleğe alınır (`data/updates/policy.json`); her kontrol için resmi siteye bağlanılmaz.

### Anahtar değiştirme / iptal

1. Yeni bir anahtar üretin (önceki bölüme bakın), yeni genel anahtarı `add_keys` öğesine yazın ve**henüz iptal edilmemiş eski anahtarla** yeni bir politika imzalayın.
1. Site politikayı çektikten sonra yeni anahtar güven listesine girer; bir sonraki paket yeni anahtarla imzalanabilir.
1. Eski anahtar sızarsa yeni anahtarla bir politika daha imzalayın ve eski `key_id` değerini `revoked_keys` öğesine yazın. Eski anahtarın imzaladığı paketler ve politikalar artık kabul edilmez.

Sıra ters çevrilemez: önce yeni anahtar eklenir, sonra yeni anahtarla imzalanan paket yayınlanır, en son eski anahtar iptal edilir. Tersini yapmak, hâlâ eski politikada kalan sitelerin yeni paketi doğrulayamamasına yol açar.

### Kendi kaynağını kurma

Kendi yansınız resmi paketleri kullanırsa gömülü genel anahtar doğrulama için yeterlidir; hiçbir şey değiştirilmez. Tamamen kendi paketleyip yayınlıyorsanız iki yöntem vardır:

- Politikayı kendiniz imzalayın: `policy_url` öğesini kendi sitenize yönlendirin, `trusted_keys` öğesine kendi genel anahtarınızı yazın ve `php bin/nomen policy:sign` ile imzalayın;
- Hiç çekmeyin: `policy_url` öğesini `off` yapın ve «genel anahtar varsa imza iste» yerel kararına dönün.

## Günlükler ve durum

Hepsi `data/updates/` içindedir:

| Dosya | İçerik |
| --- | --- |
| `state.json` | Son kontrol, bekleyen sürüm, başarısızlık kayıtları, güncelleme durdurma uyarıları, son 10 sonuç |
| `update.log` | Her adımın JSON satır günlüğü; 2 MB'ı aşınca `.1` olur |
| `manifest.json` | Son otomatik güncellemenin kurduğu dosyalar (bir sonraki sefer eski dosyaları temizlemek için kullanılır) |
| `backup-*.zip` | Dosya yedekleri; varsayılan olarak son 5 adet saklanır |
| `update.lock` | Aynı anda yalnızca bir güncelleme işlemine izin verir |

Paneldeki «Ayarlar → Güncelleme günlüğü» ayrı bir karttır: ERROR / WARNING / INFO ile filtreleme (etiketlerde sayı da vardır), anahtar kelime araması (adım adını ve içeriği birlikte arar), sayfada 100 kayıt, yeniler en üstte; «Download» ham `update.log` dosyasını verir (rotasyona çıkmış `.1` dahil), sayfada filtreleyemediğinizde doğrudan grep yapabilirsiniz. Güncelleme çalışırken panel otomatik yenilenir ve günlük iki dakika yazılmazsa durur; boşuna dönüp durmaz.

CLI'da son 10 kaydı `php bin/nomen update status` ile görürsünüz.

## Güncelleme durdurma uyarıları

Yayın kaynağı `min_supported` (genel alt sınır), `support` (dallara göre) ve `active_until` / `security_until` (özellik desteği ve güvenlik desteği bitiş tarihleri) taşıyabilir. Geçerli sürüm `min_supported` değerinin altındaysa veya bulunduğu dal `eol` aşamasına ulaştıysa, paneldeki ayarlar kartı ve «Site sağlığı» bunu bildirir. Güvenlik destek dönemindeki dallar «Site sağlığı» içindeki «Nomen desteği» öğesinde sarı gösterilir ve bitiş tarihi eklenir; özellik destek dönemi yeşildir; güncelleme kaynağına bağlanılamıyorsa, sürüm kendi üretildiyse veya site sahibi kaynağı kapattıysa «belirlenemiyor» gösterilir ve kırmızı yapılmaz.

Güncellemesi durdurulan dallar doğrudan en yeni sürüme atılmaz:

- Bu dalda daha yüksek bir sürüm varsa (genellikle son yama) → önce o sürüm kurulur; kurulum bittikten sonraki kontrol, dal değiştirmeyi bildirir.
- Dallar arası yükseltme**asla otomatik kurulmaz**; panel önerilen bir yol gösterir, ör. `1.7.3 → 1.8.5`; yönetici «hemen güncelle»yi tıklar veya `php bin/nomen update run` çalıştırır.

## Başarısızlık ve yeniden deneme

- **İndirme başarısız, karma uyuşmuyor, paket açma başarısız, disk dolu**: geçici başarısızlıklardır; ilkinde e-posta gönderilmez, bir saat sonra otomatik yeniden denenir; yalnızca iki kez üst üste başarısız olunca başarısızlık e-postası gönderilir.
- **Yedekleme başarısız / yedek çok büyük / veritabanı dışa aktarma başarısız**: doğrudan durdurulur, dosyalara dokunulmaz.
- **Üzerine yazma başarısız, geçiş başarısız veya geri dönüş kontrolünde site ayağa kalkmamış**: yedek otomatik açılıp geri alınır, başarısızlık e-postası gönderilir.
- **Geri alma da başarısız olursa**: acil e-posta gönderilir, panel başarısızlık kaydını tutar ve aynı sürümün otomatik yeniden denemesini duraklatır.
- İşlem sonrasında panelde «başarısızlık kayıtlarını temizle»ye tıklayabilir veya `php bin/nomen update reset` çalıştırabilirsiniz.

## Manuel işlemler

Paneldeki «Ayarlar → Otomatik güncelleme» yeni bir sürüm bulduğunda «x.y.z'ye hemen güncelle» gösterir. Tıklamak yalnızca**kuyruğa alır**; zamanlayıcı bir sonraki dakikada çalıştırır (çekirdek görevi `update.manual`) ve sayfa ilerlemeyi yoklar. Yöneticinin manuel kurulumu otomatik anahtarı, `scope`, `min_priority` ve bakım penceresini atlar; ancak yine de ön kontrol (preflight), dosya / veritabanı yedeği ve başarısızlık hafızasını kullanır; daha önce başarısız olmuş sürüm için önce «başarısızlık kayıtlarını temizle» gerekir. Kuyruktaki istek 10 dakika içinde zamanlayıcı tarafından alınmazsa geçersiz olur.

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP'de CA yok / sunucu güncelleme kaynağına bağlanamıyor

Bazı PHP ortamlarında CA sertifikaları kurulu değildir; sunucu yayın kaynağını istediğinde başarısız olur (`update.log` içinde `更新源不可达` yazar). Paneldeki «Ayarlar → Otomatik güncelleme» bölümündeki «tarayıcıyla kontrol et» seçeneği, tarayıcının yayın kaynağını doğrudan okumasını sağlar: tek bir GET gönderir ve sürüm numarasını sayfada gösterir. **Sonuç yalnızca sayfanın belleğinde kalır, siteye hiçbir şey geri yazılmaz ve «hemen güncelle» etkinleştirilmez** — kurulum için sunucunun güncelleme kaynağına erişebilmesi yine gerekir. Kalıcı çözüm için PHP'nin CA'sını düzeltin: sistemin `ca-certificates` paketini güncelleyin veya `php.ini` içinde `openssl.cafile` / `curl.cainfo` yapılandırın.

Yayın kaynağı (resmi sitenin `official` eklentisi) bu GET isteğine `Access-Control-Allow-Origin: *` döndürür; üçüncü taraf yayın kaynaklarının da çapraz kaynak erişimine izin vermesi gerekir, aksi halde tarayıcı okuyamaz.

## Yayın kaynağı biçimi

Her iki biçim de tanınır; istemci `support` olup olmadığına bakarak hangi kuralları kullanacağına karar verir.

**Tek kayıt** (eski biçim, yalnızca bir «en yeni sürüm» vardır):

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**Dallara göre** (aynı anda birden çok dal bakılırken kullanılır):

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` yalnızca üç değer alır: `active` (normal yayın), `maintenance` (yalnızca güvenlik düzeltmeleri), `eol` (destek sona erdi; `last` ile son sürüm gösterilebilir). 1.18'den itibaren bir dal yalnızca `active_until` / `security_until` (`YYYY-MM-DD`) yazabilir; istemci aşamayı tarihten hesaplar: güvenlik dönemi geçtiyse `eol`, özellik dönemi geçtiyse `maintenance` sayılır; bitiş tarihinin kendisi hâlâ destek sayılır. Açıkça `status: eol` yazmak erken sonlandırır; `status` yalnızca tarih yokken kullanılır. `until`, `security_until` ile eşdeğerdir ve eski istemciler için korunur. Listede olmayan dallar `eol` olarak ele alınır.

İstemci nasıl seçer:

| Mevcut durum | Hangisi kurulur | Otomatik kurulur mu |
| --- | --- | --- |
| Bu dalda daha yüksek sürüm var | Bu dalın en yükseği | `scope` öğesine göre (varsayılan yalnızca son basamağı kurar) |
| Dal `active` / `maintenance` ve daha yüksek sürüm yok | Hiçbir şey | — |
| Dal `eol` veya `support` içinde değil | Desteklenen bir üst dalın en yakını, yükseltme yoluyla birlikte | **Hayır**, yalnızca bildirir |
| `support` tablosu yok (eski biçim) | Genel en yüksek sürüm | `scope` öğesine göre |

Sürüm çıkarırken `build-dist.php --feed=<现有 releases.json>` kullanın: bu kaydı `releases` içine birleştirir, `support` öğesini korur ve her yayına `min_supported` ekler. Tarih geçtiğinde dosya değiştirilmez; istemci tarihe göre aşamayı düşürür; bir dalı erken sonlandırmak için `status: eol` elle yazılır.

Eski istemciler (1.9.0 ve öncesi) listeyi okurken yalnızca en yüksek sürümü alır; davranış tek kayıt biçimiyle aynıdır ve yeni biçim onları bozmaz.

## İki ortam notu

- **cron root ile de çalıştırılabilir**: üzerine yazılan dosyalar `public/index.php` sahibine göre otomatik olarak geri değiştirilir; root sahipliğine dönüşmez.
- **opcache zaman damgası doğrulaması kapalıyken** (`opcache.validate_timestamps=0`), dosyalar güncellendikten sonra FPM hâlâ eski kodu çalıştırır; geri dönüş kontrolü eski sürümü görür ve geri alma tetiklenir. Ya zaman damgası doğrulamasını açın (önerilir) ya da güncellemeden sonra PHP-FPM'i elle reload edin.

## Sorun giderme

- **Panel güncelleme kontrolünün kapalı olduğunu bildiriyor**: `config/autoupdate.php` içindeki `feed` öğesi `'off'` yapılmış veya girilen adres http(s) değil. Resmi adrese geri değiştirin (ya da `feed` öğesini silin) yeterlidir.
- **Sürekli «zaten en yeni» diyor ama resmi taraf sürüm yayınladı**: feed'in erişilebilir olup olmadığını kontrol edin veya ayrıntılı hatayı görmek için `update check` çalıştırın.
- **Sunucu «güncelleme kaynağına erişilemiyor» diyor ama tarayıcı açabiliyor**: PHP'de CA eksik; önce CA'yı düzeltin; geçici olarak paneldeki «tarayıcıyla kontrol et» ile sürümü görebilirsiniz, ancak o yalnızca bildirir, kuramaz.
- **E-posta gelmiyor**: paneldeki «Ayarlar» içindeki e-posta durumu, yapılandırılıp yapılandırılmadığını gösterir; `update.log` içinde de `email` adımı vardır.
- **Güncelleme sonrası site 503 veriyor**: önce `data/maintenance.json` hâlâ var mı bakın (normal güncelleme bitince silinir, en fazla 15 dakikada otomatik süresi dolar); sonra PHP hata günlüğüne ve `data/updates/update.log` dosyasına bakın.
- **Tamamen kapatmak istiyorsanız**: panelde genel anahtarı kapatın veya `feed` öğesini `'off'` yapın; kurulmuş sürüm geri alınmaz.
