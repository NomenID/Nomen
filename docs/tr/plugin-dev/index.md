<h1>Bir eklenti yazmak</h1>

Eklenti, içinde `plugin.json` bulunan bir `plugins/<slug>/` dizinidir. Eklenti kurmak çekirdek koduna dokunmaz: `plugins/` içine koyup `php bin/nomen plugins enable <slug>` komutuyla etkinleştirirsiniz (komut, dizin adını `config/plugins.php` dosyasındaki `enabled` alanına yazar).

Bu yazı iskelet deposundan başlayıp adım adım çalışan bir eklentiye dönüştürür. Sonraki yazılar sırasıyla manifest, hook'lar, sayfalar, yönetim, şablonlar, ön uç slotları, migrasyonlar, API ve çok dillilik konularını ele alır.

## 1. İskeleti alın

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

Ya da dizini doğrudan kopyalayın. İskelette zaten bir özel sayfa, bir hook ve bir stil dosyası var:

```
example/
├── plugin.json            清单
├── src/Plugin.php         boot + 钩子处理函数
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

Etkinleştirin:

```bash
php bin/nomen plugins enable example
```

Bu adım eklentinin kendi migrasyonlarını çalıştırır, manifestteki `install` / `enable` geri çağırma işlevlerini çağırır, ardından `config/plugins.php` dosyasını yazar. Aynı dosyadaki `enabled` dizisini doğrudan değiştirmek de mümkün — etki aynıdır, yalnızca geri çağırma işlevleri atlanır.

`/special/example` adresini ziyaret edin; iskeletin getirdiği küçük tabloyu görürsünüz. Giriş sayfasının üstüne bir uyarı satırı eklenir.

```bash
php bin/nomen plugins list
```

tüm eklentileri ve üç durumlarını listeler: `etkin` / `etkin değil` / `etkin ancak yüklenemedi`. Yüklenemeyen satırın üstünde genellikle bir neden satırı da vardır, örneğin `Nomen >=1.5.0 gerekiyor, mevcut 1.3.10`.

## 2. İstek geldiğinde ne olur

1. `public/index.php`, `Plugins::boot()` işlevini çağırır.
1. `config/plugins.php` içindeki `enabled` değerini okur, sırayı `requires.plugins` ölçütüne göre düzenler, sonra her `plugins/<slug>/plugin.json` dosyasını okur.
1. `requires` bölümünü doğrular (Nomen sürümü, PHP eklentileri, bağımlı eklentiler). Karşılanmayan bir koşul varsa eklenti atlanır, `error_log` içine bir satır yazılır ve sayfada hiçbir şey görünmez.
1. `autoload` için PSR-4 önekini kaydeder; `hooks`, `provides`, `permissions`, `settings`, sayfalar, bağlama noktaları, `assets` ve `schedule` öğelerini bağlar ve en son `boot` işlevini çağırır.
1. Çekirdek rotalar, eklenti rotalarından sonra kaydedilir; bu yüzden eklenti `/login` veya `/oauth/*` gibi giriş noktalarını ezemez.

`boot` yalnızca bir kez çalışır; rota, yönetim sayfaları ve CLI komutları kaydetmek için uygundur. **Yapmayın**: `boot` içinde veritabanı sorgulamayın, e-posta göndermeyin, log yazmayın — her istekte çalışır.

## 3. İlk değişiklik: slug'ı değiştirin

İskeletin slug'ı `example`; kendi adınızla değiştirmek (örneğin `bookmarks`) dört yeri ilgilendirir:

| Yer | Ne değiştirilmeli |
| --- | --- |
| Dizin adı | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, `autoload` öneki ve `boot` ile hook'lardaki sınıf adları |
| `src/Plugin.php` | `namespace Nomen\Plugin\Bookmarks;` satırı |
| `Assets` kaydı | `Plugins::style('bookmarks', 'bookmarks.css')` ve kaynak dosya adı da değişir |

Alışılmış ad alanı öneki `Nomen\Plugin\<ilk harfi büyük slug>` biçimindedir, dizin ise `src/`. Sınıf adları ile dosya adları eşleşmelidir, yoksa PSR-4 onları bulamaz.

## 4. Bu sayfayı değiştirin

`src/Plugin.php` içindeki `renderStatus()` bir HTML dizesi döndürür; çekirdek bunu özel sayfa kabuğunun içine yerleştirir:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<şablon>', $veri)`, `templates/status.php` şablonunu işler ve sonucu dize olarak döndürür. Veriler ilişkisel dizi olarak aktarılır ve şablonda doğrudan değişken olarak kullanılır (`extract()` uygulanmıştır).

Şablondaki tüm çıktılar kaçış işleminden geçirilmelidir — bu zorunlu bir gerekliliktir:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Metin değişikliği sözlük değişikliği demektir

`t()` işlevinin anahtarları **İngilizce kaynak cümlelerdir**, kısa tanımlayıcılar değil. `t('Bookmarks')` İngilizce sitede olduğu gibi çıkar; Çince sitede ise `i18n/zh-hans.json` içinde `"Bookmarks"` karşılığını arar; bulamazsa İngilizce cümleye geri döner.

Yani yeni bir metin eklemek iki iş demektir: kodda `t('English sentence.')` yazmak, sonra cümleyi `i18n/en.json` dosyasına (anahtar = değer) ve `i18n/zh-hans.json` dosyasına (anahtar = Çince çeviri) eklemek. Diğer dillerde eksikse yalnızca İngilizceye geri döner, hata vermez.

## 6. Hata ayıklama

- **Beyaz ekran / 500**: PHP hata günlüğüne bakın (`/www/wwwlogs/<alan adı>.error.log`; yerelde `php -S` çıktısını izleyin). Yüklenemeyen bir eklenti mutlaka ölümcül hata değildir; `plugins list` bunu işaretler.
- **Değişiklikler etkili olmuyor**: opcache açık ve zaman damgası kontrolü kapalıysa PHP-FPM'i yeniden yükleyin; düz PHP dosyaları genelde kaydedip sayfayı yeniledikten sonra etkili olur.
- **Rota 404**: `Plugins::route()` yalnızca `boot` içinde geçerlidir; `plugin.json` içinde bağlama noktası bildirilmiş olsa bile rotaları yine kendiniz kaydedersiniz.
- **Hook'lar çalışmıyor**: önce `php bin/nomen plugins list` ile eklentinin `etkin` olduğunu doğrulayın, sonra manifestteki `hooks` bölümünde sınıf ve yöntem adlarının doğru yazılıp yazılmadığını kontrol edin.

## 7. Yapılmaması gerekenler

- **Çekirdek tablolarına ALTER yapmayın.** Çekirdek tablo yapıları bir eklenti API'si değildir ve sürümler arasında değişir. Veri saklamak için kendi tablolarınızı kullanın (bkz. [Migrasyonlar ve komutlar](migrations.nomen)).
- **`vendor/` dizinini eklenti dizinine doldurmayın.** Bağımlılıkları proje köküne kurun; eklenti otomatik yükleyiciyi doğrudan kullanır.
- **Sırları, token'ları veya parolaları `ActivityLog` içine ya da bildirim metinlerine yazmayın.** Yönetim paneli ve CSV dışa aktarımları bunları dışarı taşır.
- **Eklentiler tam yetkili PHP çalıştırır** — site kodunun yetkisiyle aynıdır. Yalnızca güvendiğiniz eklentileri kurun.

## Sıradaki

| Görmek istediğiniz | Nereye gideceğiniz |
| --- | --- |
| `plugin.json` dosyasının her alanı | [Manifest alanları](manifest.nomen) |
| Açıklama yazmak, sözdizimi kaydetmek | [NomenCode](../nomencode.nomen) |
| Hook takıp davranışı değiştirmek | [Hook'lar](hooks.nomen) |
| Sayfa, rota ve genel giriş noktası eklemek | [Sayfalar ve rotalar](pages-and-routes.nomen) |
| Yönetim sayfası eklemek | [Yönetim sayfaları](admin-pages.nomen) |
| Ön uç sayfalarına UI iliştirmek | [Ön uç slotları](ui-slots.nomen) |
| Şablonlar ve statik varlıklar | [Şablonlar ve varlıklar](templates-and-assets.nomen) |
| Tablo oluşturmak, migrasyon çalıştırmak, komut kaydetmek | [Migrasyonlar ve komutlar](migrations.nomen) |
| Etkinleştirme, devre dışı bırakma, kaldırma, yükseltme | [Yaşam döngüsü](lifecycle.nomen) |
| `/nomen-api` için modül eklemek | [Site API'si](api.nomen) |
| Çok dillilik | [Çok dillilik](i18n.nomen) |
| Mobil durum yoklaması | [Mobil durum ve telefonda onay](mobile-status.nomen) |
| Sürüm yayınlama | [Sürüm](release.nomen) |
