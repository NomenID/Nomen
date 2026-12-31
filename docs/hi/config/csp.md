# config/csp.php

> यह पृष्ठ `code-scripts/docgen.php` द्वारा उत्पन्न होता है; कोड बदलने के बाद इसे फिर से उत्पन्न करें — हाथ से किए गए संपादन अधिलेखित हो जाते हैं।
>
> स्रोत: `config/csp.php`

सामग्री सुरक्षा नीति: डिफ़ॉल्ट रूप से केवल रिपोर्ट (Content-Security-Policy-Report-Only); साइट व्यवस्थापक `/csp-report` के लॉग देखने के बाद enforce पर स्विच करें। enforce बिना nonce के इनलाइन स्क्रिप्ट और `onclick` एट्रिब्यूट को स्किन / प्लगइन में ब्लॉक करता है।

कुल 4 आइटम।

## कॉन्फ़िगरेशन आइटम

| कुंजी | पर्यावरण चर | डिफ़ॉल्ट | विवरण |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | उल्लंघन रिपोर्ट URL। खाली = कोई report-uri नहीं। |
| `script_src` | — | खाली ऐरे | `script-src` में जोड़े गए अतिरिक्त स्रोत, जैसे `['https://verify.example.com']`। खाली = केवल यह साइट और अनुरोध nonce वाले इनलाइन स्क्रिप्ट। |
| `connect_src` | — | खाली ऐरे | `connect-src` में जोड़े गए अतिरिक्त स्रोत, जैसे `['https://api.example.com']`। खाली = केवल same-origin अनुरोध। |
