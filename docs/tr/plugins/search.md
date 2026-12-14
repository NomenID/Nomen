<h1>Search：Site İçi Arama</h1>

Yayınlanmış doküman sayfalarında anahtar kelimeyle arama yapar. Varsayılan olarak veritabanını sorgular; kurulduğu anda kullanılabilir. Sayfa sayısı artınca Meilisearch / OpenSearch / Elasticsearch bağlanabilir.

**Paketle birlikte gelir ama varsayılan olarak kapalıdır**——her sitenin ana sayfasına bir arama kutusu koyması gerekmez.

## Kurulum

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Pages eklentisi yokken hiçbir şey bulamaz (aradığı şey `pages` tablosudur).

## Yapılandırma

`config/plugins/search.json` (bu dosya oluşturulmazsa veritabanı motoru kullanılır):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

Harici bir motora geçmenin tam yapılandırması için bkz. [Arama altyapıları](../integrate/search-backends.nomen).

## Açılan adresler

| Adres | Ne işe yarar |
| --- | --- |
| `GET /search?q=<词>&page=<页>` | Arama sayfası |
| `GET /nomen-api?action=query&list=search&srsearch=<词>` | API biçimi |

Bağlama noktası varsayılan olarak `/search`'tir; yönetim panelindeki «Uç noktalar» bölümünden değiştirilebilir.

## Komutlar

```bash
php bin/nomen plugins search:reindex            # 补新增的页面
php bin/nomen plugins search:reindex --fresh    # 清空后全量重建
```

Motor `db` iken bu komut hiçbir şey yapmaz (veritabanının dizin oluşturması gerekmez).

## Nasıl arar

| Motor | Davranış |
| --- | --- |
| `db` | `LIKE '%词%'` ile `pages` başlıklarını ve gövdesini arar; dizinli ve sayfalı |
| `meilisearch` | Belgeleri içeri gönderir; Meilisearch'ün ilgililik sıralamasını kullanır |
| `opensearch` / `elasticsearch` | Aynı şekilde, kendi HTTP API'lerini kullanır |

**Harici motor bağlanamazsa otomatik olarak veritabanına geri dönülür**; arama sayfası hata vermez, sadece sonuçlar ve hız veritabanına göre hesaplanır. Yani «Meili'yi yapılandırdım ama çalışmıyor gibi görünüyor» diyorsanız önce hata günlüklerine bakın.

## Önbellek

Sonuçlar «motor + anahtar kelime + sayfa numarası + sayfa başına kayıt sayısı» anahtarıyla `cache_ttl` saniye (varsayılan 300) önbelleğe alınır. Sayfa içeriği değiştirildiğinde arama en geç 5 dakika sonra değişikliği yansıtır. `0` değeri önbelleği kapatır.

## Tuzaklar

- **Taslaklar dizine girmez**. Yalnızca `published` sayfalar gönderilir; yeni yazılmış içeriğin bulunamaması normaldir.
- **Çince sözcük bölümleme**: Veritabanı motoru `LIKE` kullanır; Çince harfi harfine eşleşir, bölümleme gerekmez. Meilisearch'te Çince için doğru tokenizer'ı seçmek gerekir, yoksa sonuçlar daha da kötüleşir.
- **`--fresh` boşluk bırakır**: Önce temizler, sonra doldurur; bu sırada arama boştur. Kesintisiz çalışması gereken büyük siteler `--fresh` kullanmasın; dizin değiştirme yöntemi için bkz. [Arama altyapıları](../integrate/search-backends.nomen).
- **Arama sayfasını gezinmeye kendin eklemelisin**. Eklenti ana gezinmeye giriş koymaz; `nav.items` kancasıyla ekleyin ya da yönetim paneli menüsüne koymamanız da tamamen sorun değil.

## Kontrol listesi

- [ ] `enabled` listesine eklendi
- [ ] Pages eklentisi de etkin durumda
- [ ] `/search?q=测试` sonuç veriyor
- [ ] Harici motorda `search:reindex` çalıştırıldı ve sayılar uyuşuyor
- [ ] Gezinmede bir giriş var (istiyorsanız)
