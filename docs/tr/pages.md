<h1>Site İçi Sayfalar (Pages)</h1>

Site içinde Markdown sayfaları yazın, ayrı bir dokümantasyon sitesi açmanıza gerek yok. Varsayılan olarak `/w` altında sunulur.

## Etkinleştirme

Paketle birlikte gelir ve varsayılan olarak etkindir. Bağlama noktası:

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

Bağlama noktası yönetim panelindeki «Bağlama Noktaları» bölümünden değiştirilebilir. `history` değeri `public`, `editors` veya `admin` olabilir; `admin` yapılırsa sayfa geçmişini yalnızca yöneticiler görebilir, normal ziyaretçiler (düzenleme yetkisi olanlar dahil) geçmiş adresini açtıklarında 404 alır. `html` varsayılan olarak açıktır; sayfa gövdesindeki HTML beyaz listeye göre filtrelenir; `false` yapılırsa hepsi metin olarak kaçışlanır. `sitemap` varsayılan olarak açıktır, `sitemap_interval` yeniden oluşturma aralığıdır (saniye, 60–86400, varsayılan 3600); sayfa değişince önbellek anahtarı değişir ve bir sonraki istekte hemen yeniden oluşturulur.

## Sayfa Yazma

Yönetim paneli → «İçerik» → Yeni, veya dizin içe aktarma:

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- Sayfalar Markdown veya NomenCode ile yazılabilir; Pages biçimi içerikten algılar: tek başına bir satırdaki `@nomencode` bir bildirimdir ve sayfanın tamamı NomenCode ile işlenir. Bildirim yoksa ilk karşılaşılan özellik belirler — Markdown'ın `#` başlığı, listesi, bağlantısı veya NomenCode'un `::` başlığı, satır içi etiketi; ikisi de yoksa Markdown kullanılır. Başlık ve sağdaki içindekiler her zamanki gibi oluşturulur.
- Gövdeye doğrudan HTML yazılabilir: blok etiketleri (`<div>`, `<table>`, `<details>` vb.) boş satıra kadar okunur, satır içi etiketler (`<b>`, `<span>`, `<a>` vb.) her zamanki gibi metne karışır. Etiketler ve öznitelikler beyaz listeden geçer; betikler, olay öznitelikleri ve `javascript:` adresleri atılır.
- `@nomencode` sayfaları ve `templates/` şablonları da HTML kullanabilir; şablon parametreleri genişletildikten sonra içerik bir kez daha filtreden geçer.
- `--prefix` site içi yolu belirler (`local-docs/install`).
- `--update` mevcut sayfaların üzerine yazar; eklenmezse yalnızca eksikler eklenir.
- Dizinler **özyinelemeli** taranır; içe aktarılan dizine dahili notlarınızı koymayın.
- Göreli `.md` bağlantıları site içi adreslere dönüştürülür; dizinler arası başvurularda mutlak adres yazın.

Sayfa adresinin sonuna `?view=nomenpagesraw` eklerseniz işlenmemiş gövdeyi görebilirsiniz; çıktı `text/plain` olur. Taslakları yalnızca düzenleme yetkisi olanlar alabilir.

## Geçmiş

Her kayıt bir sürüm bırakır; sayfanın sağ üstündeki «Geçmiş» ile karşılaştırma ve geri yükleme yapılabilir. Yönetici geçmiş sayfasında tek tek sürümleri silebilir veya sayfanın tüm geçmişini temizleyebilir; sayfa gövdesi etkilenmez. Sürüm silme işlemleri etkinlik günlüğüne yazılır.

## Kenar Çubuğu

`page_menus` iki modda çalışır:

- `manual`: girişler yönetim panelinde elle yazılır (eski sitelerde varsayılan).
- `auto`: slug ağacından üretilir, alt dizinler bir grup olur, geçerli sayfanın grubu açık gelir. Yeni sayfalar otomatik görünür.

## Veriler

İki tablo, eklenti kendisi oluşturur (`CREATE TABLE IF NOT EXISTS`, geçiş çalıştırmaya gerek yok): `pages` ve `page_menus`. Eski siteler yükseltildikten sonra `page_menus` tablosunun yeni sütunları ilk erişimde otomatik eklenir.

## Ayrıntılar

Adres listesi, içe aktarma ayrıntıları, şablon ile skin arasındaki sınır, Markdown yeteneklerinin kısıtları: bkz. [Resmî Eklenti / Pages](plugins/pages.nomen)
