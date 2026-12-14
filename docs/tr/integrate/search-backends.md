<h1>Arama arka uçları</h1>

Arama eklentisi (`search`) varsayılan olarak doğrudan veritabanını sorgular ve kurulduktan sonra kullanılabilir. Sayfa sayısı arttıkça Meilisearch, OpenSearch veya Elasticsearch'e geçebilirsiniz.

**Motoru değiştirmeden önce gerçekten gerekli olduğunu doğrulayın**: veritabanı motoru on binlerce sayfa ölçeğinde hâlâ çalışır (`LIKE` sorguları + dizinler); harici bir motora geçmek, bakımı ve yedeği yapılması gereken, çökebilecek bir hizmet daha demektir.

## Yapılandırma

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<arama-anahtarı>",
        "index": "nomen_pages"
    }
}
```

| Anahtar | Açıklama |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Sayfa başına sonuç, 1–50, varsayılan 10 |
| `cache_ttl` | Sonuç önbelleği süresi (saniye), varsayılan 300; `0` önbelleği kapatır |
| `<engine>` | İlgili motorun bağlantı parametreleri |

Her motorun parametreleri:

| Motor | Anahtarlar |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` sonunda eğik çizgi olmadan da olur; kod bunu halleder. `index` varsayılanı `nomen_pages`.

**Motor yanlış girilirse veya bağlanılamazsa otomatik olarak veritabanına geri düşer**; arama sayfası hata vermez, sadece yavaşlar. Yani "Meili'yi yapılandırdım ama çalışmıyor gibi" diyorsanız önce hata günlüğüne bakın.

## Dizin oluşturma

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- `--fresh` olmadan: yalnızca yeni belgeleri ekler (slug'a göre üzerine yazar).
- `--fresh` ile: **önce aynı addaki dizindeki tüm belgeleri temizler**, sonra hepsini gönderir.

`engine` `db` olduğunda bu komut hiçbir şey yapmaz ve doğrudan dizin oluşturmaya gerek olmadığını söyler.

## Tam yeniden oluşturma penceresi

`--fresh` "yerinde temizleyip yeniden doldurmak"tır: temizlemeden doldurma bitene kadar arama boştur. Yalnızca birkaç yüz sayfa varsa birkaç saniye; on binlerce sayfa varsa onlarca saniye sürebilir.

**Siteniz büyükse ve kesinti istemiyorsanız** `--fresh` kullanmayın; bunun yerine iki adımda yapın:

1. Meilisearch'te elle yeni bir dizin adı oluşturun (örneğin `nomen_pages_new`), `config/plugins/search.json` içindeki `index` değerini ona yönlendirin ve `--fresh` olmadan `search:reindex` komutunu bir kez çalıştırın (yeni dizin zaten boştur).
1. Gönderim bittikten sonra `index` değerini resmi ada geri alın, Meilisearch'in `POST /swap-indexes` komutuyla atomik olarak değiştirin ve eski dizini silin.

**Diski "eski + yeni" iki kopyayı kaldıramayan sitelerde bu takası kendiniz kararlaştırmalısınız**: `--fresh` boşluk penceresi yaratır, swap ise bir kopya daha fazla alan gerektirir.

## Meilisearch nereye kurulur

Makinede mekanik disk varsa **dizin mutlaka hızlı bir diskte olmalı**. Meilisearch'ün LMDB dizinini yavaş bir diske koyduğumuz ölçümde arama gecikmesi 60 ms'den 9,6 saniyeye çıktı. Sıralı okuma/yazma yapan günlükler ve yedekler yavaş diskte sorun değildir; rastgele okuması yoğun veriler sorunludur.

```bash
# veri dizinini doğrulayın
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

Üretim ortamında Meilisearch'e en az ayrı bir süreç ve bir `master_key` verin; `api_key` olarak salt okunur bir arama anahtarı kullanın ve admin key'i eklenti yapılandırmasına yazmayın, eklentinin yalnızca belge yazması ve arama yapması gerekir.

## Dizine ne konur

Eklenti **yayımlanmış Pages sayfalarını** gönderir: başlık, özet, gövdenin düz metni, slug, güncelleme zamanı. `--fresh` sonrası arama sayfası hiçbir sonuç bulamıyorsa şu sırayla kontrol edin:

1. Sayfa `published` mı (taslaklar dizine girmez).
1. `search:reindex` çıktısının satır sayısı yönetim panelindeki sayfa sayısıyla örtüşüyor mu.
1. Motordaki `index` adı yapılandırmayla eşleşiyor mu (büyük/küçük harf, fazladan boşluk var mı).

## Arama sayfası

Bağlama noktası varsayılan olarak `/search`; yönetim panelinde "Erişim noktaları" bölümünden değiştirilebilir. Sorgu dizesi `?q=`, sayfa numarası `?page=`.

Site API'sini de kullanabilirsiniz:

```
GET /nomen-api?action=query&list=search&srsearch=<anahtar-kelime>
```

Dönen sonuçta `engine` alanı bulunur; bu kez hangi motorun yanıt verdiğini gösterir, sorun giderirken işe yarar.

## Önbellek

`cache_ttl` varsayılan 300 saniye. Arama sonuçları "motor + anahtar kelime + sayfa numarası + sayfa başına sonuç" bazında önbelleğe alınır, bu yüzden:

- Sayfa içeriğini değiştirdikten sonra arama en geç 5 dakikada yansıtır; hemen etkili olsun istiyorsanız önbelleği temizleyin.
- Önbellek arka ucu sitenin ortak olanıdır (Redis / dosya / veritabanı); Redis yapılandırılmadıysa dosyaya düşer.

## Kontrol listesi

- [ ] `engine` yazımı doğru
- [ ] `host` bu siteden erişilebiliyor (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` bir arama anahtarı, master key değil
- [ ] `search:reindex` çalıştırıldı, sayılar örtüşüyor
- [ ] Büyük sitelerde yeniden oluşturmadan önce disk alanı ve kabul edilebilir boşluk penceresi doğrulandı
- [ ] Önbellek süresi "içerik güncelleme sıklığına" göre ayarlandı
