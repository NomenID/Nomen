# config/passwords.php

> यह पृष्ठ `code-scripts/docgen.php` द्वारा बनता है; कोड बदलने के बाद दोबारा बना लें — हाथ से किए गए बदलाव मिट जाएँगे।
>
> स्रोत: `config/passwords.php`

पासवर्ड हैशिंग। डिफ़ॉल्ट रूप से होस्ट की क्षमता के अनुसार स्वचालित रूप से Argon2id चुना जाता है; PHP में Argon2 न होने या `memory_limit` अपर्याप्त होने पर स्वचालित रूप से bcrypt इस्तेमाल होता है। बदलाव केवल उसके बाद लिखे गए नए हैश को प्रभावित करता है; मौजूदा हैश उपयोगकर्ता के अगले लॉगिन पर `upgrade` के अनुसार स्वचालित रूप से फिर लिखे जाते हैं।

कुल 3 आइटम।

## कॉन्फ़िगरेशन आइटम

| कुंजी | पर्यावरण चर | डिफ़ॉल्ट मान | विवरण |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | खाली ऐरे | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
