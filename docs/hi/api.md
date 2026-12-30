<h1>साइट API</h1>

`/nomen-api` एक केवल-पठनीय इंटरफ़ेस है जिससे प्रोग्राम डेटा पढ़ते हैं; पैरामीटर MediaWiki की परंपरा के अनुसार हैं: `action=query` के साथ `meta` / `list` / `titles`। जवाब हमेशा JSON होता है, जिसका रूप `{...}` निश्चित रहता है; अनुरोध हेडर से कोई वार्ता नहीं होती। मदद की सभी व्याख्याएँ, मॉड्यूल विवरण और त्रुटि संदेश हमेशा अंग्रेज़ी में रहते हैं, साइट की भाषा कोई भी हो।

## मूल उपयोग

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| पैरामीटर | विवरण |
| --- | --- |
| `action` | `query` / `help` / प्लगइन द्वारा पंजीकृत action; न भेजने पर `help` के बराबर |
| `format` | केवल `json` समर्थित है (अन्य मान 400 देते हैं) |
| `meta` | साइट स्तर की जानकारी का मॉड्यूल |
| `list` | सूची मॉड्यूल; `limit` / `offset` समर्थित है |
| `titles` / `prop` | शीर्षक के अनुसार फ़ील्ड लेना; कई मान `\|` से अलग किए जाते हैं |

**ऐरे पैरामीटर हटा दिए जाते हैं** (जैसे `?x[]=1`); सभी मान स्ट्रिंग की तरह संसाधित होते हैं।

## मुख्य मॉड्यूल

| मॉड्यूल | रूप | सामग्री |
| --- | --- | --- |
| `meta=siteinfo` | query | साइट का नाम, पता, भाषा, संस्करण, लोगो |
| `meta=version` | query | प्रोग्राम संस्करण (`product` / `version` / `url`) |
| `list=allpages` | query | प्रकाशित Pages पृष्ठ (Pages प्लगइन आवश्यक) |
| `list=search` | query | प्रकाशित पेज खोजें (Search प्लगइन चाहिए) |
| `prop=info` | titles | पृष्ठ की मेटा जानकारी |
| `prop=content` | titles | पेज का मुख्य भाग, साथ में `contentmodel` (`markdown` या `nomencode`) |
| `prop=revisions` | titles | पेज इतिहास (Pages प्लगइन चाहिए) |

`allpages` / `info` / `content` / `revisions` Pages प्लगइन रजिस्टर करता है, `search` Search प्लगइन; संबंधित प्लगइन न हो तो उसके मॉड्यूल नहीं होते। `meta=siteinfo` का `siprop` `general` / `extensions` / `skins` / `rights` लेता है; `rights` साथ में `groups` भी देता है।

`allpages` और `info` की हर पेज प्रविष्टि में `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at`, `updated_at` होते हैं। `prop=revisions` संस्करण नए से पुराने क्रम में देता है; `content=1` के साथ हर संस्करण का मुख्य भाग और फ़ॉर्मैट जुड़ता है। इतिहास सार्वजनिक है या नहीं, यह Pages की `history` सेटिंग पर चलता है।

## दर सीमाएँ और अनुमतियाँ

- **पूरी साइट के लिए 120 अनुरोध प्रति मिनट प्रति IP**; इससे अधिक पर 429 + `Retry-After`।
- पहुँच `public` (सभी के लिए), `admin` (एडमिन सत्र या एडमिन OAuth Bearer टोकन), या `users.manage` जैसा क्षमता नाम हो सकता है (सत्र या OAuth टोकन वाले खाते में यह क्षमता होनी चाहिए)।
- गलत अनुमति नाम वाला प्लगइन मॉड्यूल **सीधे 500** देता है; डिफ़ॉल्ट रूप से अनुमत नहीं किया जाता।

## मुख्य स्विच

`api.nomen_api` व्यवस्थापक पैनल की सेटिंग्स में है, डिफ़ॉल्ट रूप से चालू। बंद करने पर पूरा `/nomen-api` 404 देता है — जिसमें प्लगइन द्वारा पंजीकृत मॉड्यूल भी शामिल हैं।

अगर साइट बाहरी प्रोग्रामों के ज़रिए इस इंटरफ़ेस से जुड़ती है, तो बंद करने से पहले पुष्टि करें।

## त्रुटियाँ

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | अर्थ |
| --- | --- |
| `badvalue` | अमान्य पैरामीटर (जैसे `format=xml`) |
| `missingparam` | ज़रूरी पैरामीटर नहीं है |
| `nosuchaction` | ऐसी कोई action नहीं |
| `unknownmodule` | ऐसा कोई meta / list / prop मॉड्यूल नहीं |
| `toomanyvalues` | एक अनुरोध में बहुत ज़्यादा शीर्षक |
| `ratelimited` | रेट सीमा पार हो गई |
| `api-disabled` | मास्टर स्विच बंद है |
| `permissiondenied` | पर्याप्त अनुमति नहीं |
| `internalerror` | किसी प्लगइन ने गलत अनुमति नाम या एक्सेस स्तर लिखा |

## अपने मॉड्यूल जोड़ना

देखें [प्लगइन विकास / साइट API](plugin-dev/api.nomen)।

## ऐसी साइटों पर जहाँ URL रीराइटिंग नहीं है

पता इस प्रकार हो जाता है:

```
/index.php?page=nomen-api&action=query&list=allpages
```

`page=nomen-api` वाला भाग रूट है; उसके बाद के पैरामीटर सामान्य मोड की तरह काम करते हैं।

## संस्करण और रिलीज़ फ़ीड

ये दोनों छोटे इंटरफ़ेस हैं, `/nomen-api` से स्वतंत्र:

| एंडपॉइंट | विवरण |
| --- | --- |
| `GET /api/version` | यह साइट वास्तव में जो संस्करण चला रही है (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | आधिकारिक रिलीज़ फ़ीड, जो आधिकारिक साइट का `official` प्लगइन देता है; सामान्य साइटों पर डिफ़ॉल्ट रूप से नहीं होता |

रिलीज़ फ़ीड यह देता है:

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

`releases` नए से पुराने क्रम में है; `support` माइनर संस्करण के हिसाब से है।

`priority` `security` / `critical` / `normal` / `feature` में से एक है। स्वचालित अपडेट के नियम यहाँ हैं: [स्वचालित अपडेट](ops/auto-update.nomen)।

## सामान्य गलतियाँ

- **`formatversion`**: जवाब का रूप हमेशा `formatversion=2` शैली का होता है (ऑब्जेक्ट की ऐरे); `formatversion` पैरामीटर मान्य नहीं है।
- **`continue`**: जब सूची पूरी नहीं आती, तो `continue` भेजा जाता है; क्लाइंट उससे पृष्ठांकन करता है, offset खुद न निकालें।
- **`titles` में एक बार में बहुत सारे शीर्षक**: कुछ दर्जन ठीक हैं; हज़ार से अधिक पर टाइमआउट होगा — बैचों में भेजें।
- **OAuth टोकन वाले `admin` मॉड्यूल**: टोकन किसी व्यवस्थापक खाते द्वारा जारी होना चाहिए; सामान्य उपयोगकर्ता का टोकन भी 403 देता है।

## जाँच सूची

- [ ] `action=help` मॉड्यूल सूचीबद्ध कर सकता है
- [ ] बाहरी प्रोग्राम `/nomen-api` का उपयोग करते हैं, सीधे डेटाबेस पढ़ने के बजाय
- [ ] दर सीमा पर्याप्त है (120 अनुरोध/मिनट/IP)
- [ ] मुख्य स्विच बंद करने से पहले सहमति ली गई
- [ ] निजी डेटा वाले मॉड्यूल सभी `admin` चिह्नित हैं
