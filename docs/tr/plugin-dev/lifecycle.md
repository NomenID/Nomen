<h1>Etkinleştirme, devre dışı bırakma, kaldırma, güncelleme</h1>

Eklenti dizinini `plugins/` içine koymak yalnızca "kuruldu" anlamına gelir. Yükleme mantığının ne zaman çalışacağını ve yapılandırmanın ne zaman temizleneceğini aşağıdaki dört komut belirler:

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable`, `config/plugins.php` içindeki `enabled` dizisini değiştirir ve değiştirmeden önce bir `config/plugins.php.bak` kopyası bırakır. Dosyadaki yorumlar ve diğer yapılandırmalar aynen korunur. Dosyayı elle düzenlemek de etkinleştirir, ancak geçişleri ve yaşam döngüsü geri çağrılarını atlar.

## enable ne yapar

1. `requires` öğesini kontrol eder: Nomen sürümü, PHP eklentileri ve `requires.plugins` içindeki bağımlılıklar zaten etkinleştirilmiş olmalıdır.
1. `plugins/<slug>/database/migrations/*.sql` komutunu çalıştırır.
1. İlk etkinleştirmede manifestin `lifecycle.install` öğesini, ardından `lifecycle.enable` öğesini çağırır.
1. Slug'ı `config/plugins.php` içine yazar.
1. Kurulan sürümü ve zamanı `config/plugins/state.json` içine kaydeder.

Herhangi bir adım başarısız olursa işlem durdurulur ve `enabled` içine yazılmaz. Geçiş başarısız olursa SQL hatası olduğu gibi yazdırılır; önce SQL'i düzeltin, sonra yeniden deneyin.

## disable ne yapar

`lifecycle.disable` öğesini çağırır, ardından slug'ı `enabled` listesinden çıkarır. **Veriler ve ayarlar korunur**; yeniden `enable` yapmak `install` işlemini yeniden çalıştırmaz (sürüm numarası hâlâ `state.json` içindedir).

## uninstall ne yapar

Önce `disable` yapılmalıdır, aksi takdirde çalıştırma reddedilir. `lifecycle.uninstall($purge)` öğesini çağırır. Komut **eklenti dizinini silmez**; kod dizinini siz kendiniz silersiniz (veya dağıtım/paketleme süreci temizler):

- Varsayılan olarak yalnızca eklenti kodu silinir; `config/plugins/<slug>.json` ve `<slug>.settings.json` ikisi de korunur.
- Bu iki site yapılandırma dosyası yalnızca `--purge` eklendiğinde silinir ve kayıt `state.json` içinden çıkarılır.
- **Veri tabloları asla otomatik silinmez.** Yanlışlıkla bir kez çalıştırmak yılların verisini götürmemelidir; tabloyu temizlemek için SQL'i kendiniz yazın.

## upgrade ne yapar

`state.json` içinde kayıtlı sürümü `plugin.json` içindeki `version` ile tek tek karşılaştırır:

1. Yalnızca sürüm daha yüksekse işlenir; sürüm düşürme ve aynı sürüm atlanır.
1. Yeni eklenen geçişleri çalıştırır.
1. `lifecycle.upgrade($from, $to)` öğesini çağırır.
1. `state.json` öğesini günceller ve `plugin.upgraded` olayını tetikler.

Slug verilmezse etkinleştirilmiş tüm eklentiler güncellenir. Çekirdek otomatik güncellemesi eklenti geçişlerini de çalıştırır, ancak `lifecycle.upgrade` geri çağrısını çağırmaz; eklenti kendi sürümleri arasında veri taşıması gerekiyorsa, güncellemeden sonra fazladan bir `php bin/nomen plugins upgrade` çalıştırın.

## Durum dosyası

`config/plugins/state.json`:

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

Bu dosya siteyle birlikte gider, eklenti dizininde durmaz; eklenti üzerine yazılsa veya yeniden kurulsa bile kaybolmaz. Bu dosyayı silmek "neyin kurulduğunu unutmak" ile aynıdır; bir sonraki `enable`, `install` işlemini yeniden çalıştırır.

## Yaşam döngüsü kancaları

Etkinleştirme/devre dışı bırakma gibi eylemler dışarıya karşı da olaydır; başka eklentiler de buna göre iş yapabilir:

| Kanca | Zaman | Parametreler |
| --- | --- | --- |
| `plugin.installed` | İlk etkinleştirmeden ve `install` geri çağrısından sonra | `slug, manifest` |
| `plugin.enabled` | Etkinleştirme tamamlandı, `enabled` geri yazıldı | `slug, manifest, firstTime` |
| `plugin.disabled` | Devre dışı bırakma tamamlandı | `slug, manifest` |
| `plugin.uninstalled` | Kaldırma işleminden sonra | `slug, purge` |
| `plugin.upgraded` | Sürüm güncellemesi tamamlandı | `slug, from, to, manifest` |

Geri çağrı yazarken dikkat: bu kancalar yalnızca komut satırında (veya daha sonra bağlanacak arka plan işlemlerinde) tetiklenir; oturum açmış bir kullanıcı olduğunu varsaymayın.

## Geri alma

- Etkinleştirme bozduysa: `php bin/nomen plugins disable <slug>` komutunu çalıştırın veya `plugins.php.bak` dosyasını üzerine yazarak geri getirin.
- Geçiş bozduysa: geçiş dosyası `plugin_migrations` tablosuna kaydedilmiş durumda; SQL'i değiştirmek yeniden çalıştırmaz. Önce tablo yapısını elle geri alın, sonra `plugin_migrations` içindeki ilgili satırı silin ve yeniden `enable` yapın.
- Güncelleme bozduysa: eski sürüm eklenti dizinine geri dönün, `state.json` içindeki `installed_version` değerini eski sürüm numarasına geri değiştirin ve bir kez daha `plugins upgrade` çalıştırın (eski sürümde karşılık gelen bir geçiş yoksa doğrudan atlanır).
