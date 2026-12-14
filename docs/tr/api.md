<h1>Site API</h1>

`/nomen-api`, programların veri okuması için salt okunur bir arayüzdür; parametreler MediaWiki alışkanlığına uyar: `action=query` artı `meta` / `list` / `titles`. Dönen her zaman JSON'dır; biçim `{...}` olarak sabittir ve istek başlıklarıyla pazarlık yapmaz.

## Temel kullanım

```bash
# 列出所有模块
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面内容
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'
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
| `meta=siteinfo` | query | site adı, adres, dil, sürüm, görünüm, eklenti listesi |
| `meta=version` | query | program sürümü, PHP sürümü, veritabanı türü |
| `list=allpages` | query | yayınlanmış Pages sayfaları (Pages eklentisi gerekir) |
| `prop=info` | titles | sayfa meta bilgileri |
| `prop=content` | titles | sayfa içeriği (Markdown) |

`allpages` / `info` / `content` Pages eklentisi tarafından kaydedilir; Pages kurulu değilse bu üçü de olmaz.

## Hız sınırı ve izinler

- **Tüm site için 120 kez / dakika / IP**; aşılınca 429 + `Retry-After`.
- Modüllerin iki düzey izni vardır: `public` (anonim) ve `admin` (yönetici oturumu veya yönetici OAuth Bearer token'ı).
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
| `nosuchaction` | böyle bir işlem yok |
| `ratelimited` | hız sınırına takıldı |
| `api-disabled` | anahtar kapalı |
| `permissiondenied` | yönetici gerektirir |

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
  "product": "Nomen",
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
