# config/email-policy.php

> यह पृष्ठ `code-scripts/docgen.php` द्वारा बनता है; कोड बदलने के बाद दोबारा बना लें — हाथ से किए गए बदलाव मिट जाएँगे।
>
> स्रोत: `config/email-policy.php`

ईमेल डोमेन ब्लैकलिस्ट। रजिस्ट्रेशन और ईमेल बदलने पर यहाँ ब्लॉक होता है; ब्लॉक होने वाले सभी अनुरोधों को एक ही संदेश मिलता है, डोमेन के अनुसार कारण अलग नहीं किए जाते — अलग बताना दूसरे पक्ष को यह बताने जैसा है कि बस एक डोमेन बाकी है।

कुल 11 आइटम।

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## अन्य

| कुंजी | पर्यावरण चर | डिफ़ॉल्ट मान | विवरण |
|---|---|---|---|
| `blocked_domains` | — | खाली ऐरे | Add extra blocked domains here; the message stays the same. |
