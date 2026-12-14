<h1>Pages：Site İçi Belgeler</h1>

Sitede Markdown sayfaları yazabilirsiniz; ayrı bir belge sitesi açmanıza gerek yok. Varsayılan olarak `/w` üzerinde sunulur.

## Kurulum

Paketle birlikte gelir, varsayılan olarak etkindir:

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## Yapılandırma

`config/plugins/pages.json`：

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` bağlama (mount) noktasıdır. Yönetim panelindeki “Erişim Noktaları” sayfasından da değiştirilebilir (aynı dosya düzenlenir). Eklenti, `/` ve boş değerler için `/w` değerini yedek olarak kullanır; bu yüzden belgeleri kök yola koymak için buna güvenmeyin——ana sayfayla çakışır.

## Hangi adresler açık

| Adres | Kim | Ne yapar |
| --- | --- | --- |
| `GET /w` | Genel | Dizin ana sayfası, sayfaları dizine göre gruplayarak listeler |
| `GET /w/{slug}` | Genel | Tek sayfa, slug hiyerarşiyi destekler (`local-docs/install`) |
| `GET /w/{slug}/edit` | Yönetici | Markdown düzenleyicisi (eskiden doğrudan form gösterirdi, panel artık SPA) |
| `POST /w/{slug}/edit` | Yönetici | Kaydet |
| `POST /w/{slug}/delete` | Yönetici | Sil |
| `POST /w/-/nav` | Yönetici | Kenar çubuğunu kaydet |
| `GET /w/sitemap` | Genel | Belgelerin sitemap'i (otomatik üretilir; `/w/sitemap.xml` eş anlamlıdır) |
| `GET /w/assets/pages` | Genel | Belgelerin stil sayfası |

Panelde “İçerik” altında üç sekme vardır: “Tümü / Yayınlanmış / Taslak”; ayrıca kenar çubuğunu ve dizin kayıtlarını yöneten bir “Dizin” sayfası.

## Sitemap

`/w/sitemap` (diğer adı `/w/sitemap.xml`) veritabanındaki yayınlanmış sayfalardan üretilir; sayfa oluşturulduktan, değiştirildikten veya silindikten sonra elle güncelleme gerekmez. Taslaklar görünmez; dizinin `index` sayfası dizin adresinden çıkarılır (`/w/local-docs`) ve yalnızca dizinin kendisinde aynı adlı bir sayfa da varsa `/w/local-docs/index` korunur. Sayfa girdileri `lastmod` taşır; yanıt `ETag` ve `Cache-Control: public, max-age=...` içerir (en fazla 3600 saniye).

`sitemap` varsayılan olarak açıktır; `sitemap_interval` yeniden üretim aralığıdır (saniye, 60–86400, varsayılan 3600). Sayfa oluşturulduktan, değiştirildikten, silindikten veya içe aktarıldıktan sonra önbellek anahtarı değişir; bir sonraki istekte yeniden üretilir, eski sitemap kullanılmaz.

Site [zamanlanmış görevler](../ops/schedule.nomen) ile yapılandırıldıysa, `pages.sitemap` `sitemap_interval` aralığında önceden üretilir; cron yapılandırılmamış siteler istek anında hesaplar ve aynı süre önbelleğe alır. `sitemap` `false` yapıldığında `/w/sitemap` 404 döndürür, çekirdeğin `/sitemap.xml` de boş bir `urlset` çıkarır.

Sitenin kökündeki `/sitemap.xml` çekirdek tarafından sağlanır ve bu belgenin sitemap'ine işaret eden bir indekstir; `/robots.txt` da zaten onu işaret eder.

## Önbellek

Sayfa listesi 10 dakika, gövde HTML'i ve bu sayfanın içindekiler tablosu gövde hash'ine göre 7 gün önbelleğe alınır; sitemap `sitemap_interval` süresince önbelleğe alınır (varsayılan 1 saat, zamanlanmış görevle yenilenir; istekte yoksa anında hesaplanıp aynı süre önbelleğe alınır). Sayfa oluşturma, düzenleme, silme, içe aktarma veya dizin menüsünü değiştirme nesil numarasını +1 artırır; eski anahtarlar anında geçersiz olur. Gövdede tek bir karakter değişse bile hash yeni olur. Paneldeki “Ayarlar → Önbellek → Önbelleği Temizle” her şeyi temizleyebilir.

## Veriler

Eklentinin kendisinin oluşturduğu iki tablo vardır (`CREATE TABLE IF NOT EXISTS`, migration çalıştırmaya gerek yok):

| Tablo | Neyi saklar |
| --- | --- |
| `pages` | Sayfa: slug, başlık, gövde (Markdown), durum, sıralama, özet, güncelleme zamanı |
| `page_menus` | Dizin kayıtları: yol, başlık, özet, sıralama, `mode` (`auto` / `manual`) |

`page_menus` sütunları **otomatik olarak tamamlanır**: eski siteler 1.2.0'a yükseltildikten sonraki ilk erişimde eklenti kendisi `ALTER TABLE` ile `title` / `summary` / `sort_order` / `mode` sütunlarını ekler; elle migration çalıştırmanız gerekmez.

## Kenar çubuğunun iki modu

- `manual`: panelde elle bir girdi listesi yazılır; eski sitelerde varsayılan budur, davranış değişmedi.
- `auto`: slug ağacına göre anında üretilir. Alt dizinler bir grup oluşturur; **yalnızca geçerli sayfanın bulunduğu zincir açılır**, diğerleri kapalı kalır; yapraklar `sort_order` ve ardından başlığa göre sıralanır. Grup başlığı, gruptaki ilk belgeye (`index` önceliklidir) giden bir bağlantıdır——JS yoksa doğrudan oraya gider; JS varsa tıklama yalnızca açar/kapatır; Ctrl / orta tuşla tıklama normal şekilde yeni sekme açar.

auto'ya geçtikten sonra eklenen yeni sayfalar kenar çubuğunda otomatik görünür; her seferinde elle bir girdi eklemeniz gerekmez.

## Okuma gezinmesi

- **Bu sayfanın içindekileri**: gövdedeki h2 / h3 içindekiler tablosunu üretir; geniş ekranda sağda görünür, dar ekranda gövdenin üstünde katlanabilir bir “Bu sayfanın içindekileri” bloğuna dönüşür; h2 / h3 içermeyen sayfalarda gösterilmez. Tüm başlıklar çapa (anchor) taşır (`## 安装` → `#安装`), böylece doğrudan bir bölüme bağlantı verebilirsiniz.
- **İçerik haritası (breadcrumb)**: gövdenin üstünde bir satır `文档 / 目录 / 子目录 / 当前页`. Dizin adı dizin kaydındaki başlıktan alınır; yoksa o dizinin `index` sayfasının başlığı kullanılır; o da yoksa slug'daki tireler boşlukla değiştirilir.
- **Önceki / Sonraki**: geçerli kenar çubuğunun sırasına göre düzenlenir (auto ile elle yazılan menü aynıdır); kenar çubuğuna bağlı olmayan sayfalar aynı dizindeki `sort_order` değerine göre sıralanır.
- **Kenar çubuğunu kapat**: geniş ekranda sol çubuk ve sağdaki dizin birer “Gizle” düğmesi taşır; kapattıktan sonra gövdenin üstünde açmak için küçük bir düğme kalır; katlama durumu bir cookie'de saklanır (`nomen_docs_panes`); sayfa değiştirince ve yenileyince korunur. 1080px altında bu iki düğme gösterilmez.

## Markdown içe aktarma

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix`, siteye içe aktarırken yol önekidir ve slug'ı belirler (`local-docs/install`).
- Başlık önce frontmatter'daki `title` alanına bakar; yoksa gövdedeki ilk H1 alınır (ve o satır gövdeden silinir); ikisi de yoksa dosya adı kullanılır.
- `--update` var olan sayfaların üzerine yazar; eklenmezse yalnızca eksikleri tamamlar, sitede değiştirilmiş olanlar ezilmez. Dosyada `sort:` yazılmamışsa sitede ayarlanmış sıralama korunur.
- Dizinler **özyinelemeli**dir: içe aktarmak istemediğiniz dizinleri içe aktarılan dizinin içine koymayın (örneğin iç notları `docs/` altına yerleştirmeyin).
- Göreli `.md` bağlantıları otomatik olarak `/w/<前缀>/xxx` biçimine yeniden yazılır; dizin dışına çıkan referanslar mutlak adres yazmalıdır, yoksa ölü bağlantı olur.

## Şablonlar ve skin'ler

Gövde şablonları (`templates/page.php`, `templates/index.php`) eklentinin kendi dizinindedir ve **doğrudan `require` edilir; skin'ler bunları geçersiz kılamaz**. Dış katman çekirdeğin `templates/special.php` şablonunu kullanır; skin'ler onu geçersiz kılabilir, bu yüzden sayfa başlığı ve alt bilgisi siteyle tutarlı olur.

Belge sayfalarının düzenini değiştirmek isterseniz:

- Stil sayfasını değiştirin: `GET /w/assets/pages` tarafından sunulan CSS (eklentiyle gelir) ya da kendi skin'inizde geçersiz kılma kuralları ekleyin.
- Dış kabuğu değiştirin: çekirdeğin `special` şablonunu geçersiz kılın; `hideTitle` / `pageClass` / `extraCss` üç değişkeni taşıdığını unutmayın.

## Tuzaklar

- **slug içinde `README`**: Pages'ın `/w/*` yolu için bir nginx beyaz listesi vardır (`pages-mount.conf`); hassas sözcükler slug olarak 404 vermez; ancak `..` gibi yol geçme (path traversal) denemeleri yapmayın.
- **`base_path` değiştirilirse eski adresler yönlendirilmez**: eski bağlantılar doğrudan 404 verir; site içi bağlantılar yeniden yazılır, dışarıdakileri kendiniz halledersiniz.
- **Gövde yalnızca veritabanında bulunur**: `/w/readme`, `/w/download` gibi sayfalar panelde düzenlenir, depoda değildir; depodaki `docs/` yalnızca içe aktarma kaynağıdır.
- **Markdown çıplak HTML'i desteklemez**: önce `htmlspecialchars` uygulanır, sonra işlenir; `<div>` yazarsanız olduğu gibi metin olarak görünür.

## Kontrol listesi

- [ ] `base_path` başka bir rotayla çakışmıyor
- [ ] İçe aktarma doğru `--prefix` kullandı
- [ ] Kenar çubuğu modu doğru seçildi (yeni siteler için auto önerilir)
- [ ] Site içi bağlantılar birer birer tıklandı, `/w/../` gibi bir şey yok
