<h1>Site API</h1>

`/nomen-api`, programların veri okuması için salt okunur bir arayüzdür; parametreler MediaWiki alışkanlığına uyar: `action=query` artı `meta` / `list` / `titles`. Dönen her zaman JSON'dır; biçim `{...}` olarak sabittir ve istek başlıklarıyla pazarlık yapmaz. Yardımdaki açıklamalar, modül açıklamaları ve hata mesajları site dilinden bağımsız olarak her zaman İngilizcedir.

## Temel kullanım

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| Parametre | Açıklama |
| --- | --- |
| `action` | `query` / `help` / eklentilerin kaydettiği action; gönderilmezse `help` ile aynı |
| `format` | yalnızca `json` destekler (diğer değerler 400) |
| `meta` | site düzeyinde bilgi modülü |
| `list` | liste modülü, `limit` / `offset` destekler |
| `titles` / `prop` | başlığa göre alanları getirir; birden çok değer `\|` ile ayrılır |

**Dizi parametreleri atılır** (`?x[]=1` gibi); tüm değerler string olarak işlenir.

## Çekirdek modüller

| Modül | Biçim | İçerik |
| --- | --- | --- |
| `meta=siteinfo` | query | site adı, adres, dil, sürüm, logo |
| `meta=version` | query | program sürümü (`product` / `version` / `url`) |
| `list=allpages` | query | yayınlanmış Pages sayfaları (Pages eklentisi gerekir) |
| `list=search` | query | yayınlanmış sayfalarda arama (Search eklentisi gerekir) |
| `prop=info` | titles | sayfa meta bilgileri |
| `prop=content` | titles | sayfa gövdesi ve `contentmodel` (`markdown` veya `nomencode`) |
| `prop=revisions` | titles | sayfa geçmişi (Pages eklentisi gerekir) |

`allpages` / `info` / `content` / `revisions` modüllerini Pages eklentisi, `search` modülünü Search eklentisi kaydeder; eklenti yoksa modülleri de yoktur. `meta=siteinfo` `siprop` içinde `general` / `extensions` / `skins` / `rights` kabul eder; `rights` ayrıca `groups` döndürür.

`allpages` ve `info` sayfa girdileri `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` ve `updated_at` alanlarını içerir. `prop=revisions` sürümleri en yeniden eskiye döndürür; `content=1` her sürümün gövdesini ve biçimini ekler. Geçmişin herkese açık olup olmadığı Pages `history` ayarına uyar.

## Hız sınırı ve izinler

- **Tüm site için 120 kez / dakika / IP**; aşılınca 429 + `Retry-After`.
- Erişim `public` (herkes), `admin` (yönetici oturumu veya yönetici OAuth Bearer belirteci) ya da `users.manage` gibi bir yetenek adı olabilir (oturumun veya OAuth belirtecinin hesabı bu yeteneğe sahip olmalıdır).
- İzin adını yanlış yazan eklenti modülleri**doğrudan 500 döndürür**; varsayılan olarak geçilmez.

## Ana anahtar

Arka uçtaki "Ayarlar" içindeki `api.nomen_api`; varsayılan olarak açıktır. Kapatılırsa `/nomen-api` tamamen 404 döndürür——eklentilerin kaydettiği modüller dahil.

Site bu arayüzü harici programlarla kullanıyorsa, kapatmadan önce teyit edin.

## Hatalar

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Anlam |
| --- | --- |
| `badvalue` | geçersiz parametre (örneğin `format=xml`) |
| `missingparam` | zorunlu parametre eksik |
| `nosuchaction` | böyle bir action yok |
| `unknownmodule` | böyle bir meta / list / prop modülü yok |
| `toomanyvalues` | tek istekte çok fazla başlık |
| `ratelimited` | hız sınırına ulaşıldı |
| `api-disabled` | ana anahtar kapalı |
| `permissiondenied` | izin yetersiz |
| `internalerror` | bir eklenti yanlış izin adı veya erişim düzeyi yazdı |

## Kendi modülünüzü ekleme

Bkz. [Eklenti geliştirme / Site API](plugin-dev/api.nomen).

## URL yeniden yazmanın olmadığı sitelerde

Adres şu hâle gelir:

```
/index.php?page=nomen-api&action=query&list=allpages
```

`page=nomen-api` kısmı rotadır; sonraki parametreler normal modla aynıdır.

## Sürüm ve sürüm kaynağı

Bu ikisi `/nomen-api`'den bağımsız küçük arayüzlerdir:

| Uç nokta | Açıklama |
| --- | --- |
| `GET /api/version` | bu sitenin gerçekte çalıştırdığı sürüm (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | resmî sürüm kaynağı; resmî sitenin `official` eklentisi sağlar. Normal sitelerde varsayılan olarak yoktur |

Sürüm kaynağı şunu döndürür:

```json
{
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` en yeniden eskiye sıralıdır; `support` küçük sürümlere göredir.

`priority` değeri `security` / `critical` / `normal` / `feature` olur. Otomatik güncelleme kuralları için bkz. [Otomatik güncelleme](ops/auto-update.nomen).

## Tuzaklar

- **`formatversion`**: döndürülen biçim her zaman `formatversion=2` tarzındadır (nesne dizisi) ve `formatversion` parametresi tanınmaz.
- **`continue`**: liste sığmadığında `continue` eklenir; istemci onunla sayfalama yapar——offset'i kendiniz hesaplamayın.
- **`titles`'ı tek seferde çok fazla vermek**: onlarca sorun değil, binlerce zaman aşımına uğrar——parça parça gönderin.
- **OAuth token'ı kullanan `admin` modülleri**: token bir yönetici hesabı tarafından verilmiş olmalıdır; normal kullanıcıların token'ları da 403 alır.

## Kontrol listesi

- [ ] `action=help` modülleri listeleyebiliyor
- [ ] harici programlar veritabanını doğrudan okumak yerine `/nomen-api` kullanıyor
- [ ] hız sınırı yeterli (120 kez / dakika / IP)
- [ ] anahtarı kapatmadan önce iletişim kuruldu
- [ ] özel veri içeren modüllerin tümü `admin` olarak işaretlendi
