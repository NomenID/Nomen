# हुक: पेज रेंडरिंग और नेविगेशन

> यह पेज `code-scripts/docgen.php` द्वारा जनरेट किया जाता है; कोड बदलने के बाद इसे दोबारा जनरेट करें; मैन्युअल संपादन अधिलेखित हो जाएंगे।
>
> स्रोत: `docs-internal/docmeta/hooks.json` और कोड में `Hooks::filter` / `Hooks::emit` कॉल पॉइंट

## इस समूह के हुक

| हुक | प्रकार | पैरामीटर | समय |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | फ़ुटर का अंतिम HTML (config/footer.php या स्किन के partial के रेंडर होने के बाद) |
| `footer.links` | filter | links, brand, layout | फ़ुटर लिंक ऐरे |
| `layout.body.end` | filter | html, layout | लेआउट के `</body>` से पहले |
| `layout.body.start` | filter | html, layout | लेआउट के `<body>` के बाद |
| `layout.head` | filter | html, layout | लेआउट के `</head>` से पहले; रिटर्न वैल्यू जैसी है वैसी आउटपुट होती है (कोर यहाँ पहले generator / संस्करण / स्किन / भाषा का meta देता है) |
| `meta.robots` | filter | directives, layout, path | head में robots meta बनाते समय; निर्देशों की ऐरे लौटाता है (जैसे `['noindex']`), खाली ऐरे का मतलब कोई आउटपुट नहीं। एडमिन लेआउट डिफ़ॉल्ट रूप से `noindex, nofollow` उपयोग करता है; प्लगइन पथ के अनुसार खोल सकते हैं या `noarchive` जैसे निर्देश जोड़ सकते हैं |
| `meta.tags` | filter | tags, layout | पेज के head का meta बन जाने के बाद; जो `og:` से शुरू होते हैं वे `property` के रूप में आउटपुट होते हैं, बाकी `name` के रूप में |
| `nav.items` | filter | items, userId | साइट नेविगेशन बन जाने के बाद (PHP लेआउट और Vue शेल द्वारा साझा) |
| `viewer.props` | filter | viewer, userId, user | SPA के viewer डेटा बन जाने के बाद |

## ट्रिगर पॉइंट

### footer.html

- प्रकार: filter
- पैरामीटर: html, layout, brand, links
- समय: फ़ुटर का अंतिम HTML (config/footer.php या स्किन के partial के रेंडर होने के बाद)
- ट्रिगर पॉइंट:
  - `src/Footer.php` (filter)

### footer.links

- प्रकार: filter
- पैरामीटर: links, brand, layout
- समय: फ़ुटर लिंक ऐरे
- ट्रिगर पॉइंट:
  - `src/Footer.php` (filter)

### layout.body.end

- प्रकार: filter
- पैरामीटर: html, layout
- समय: लेआउट के `</body>` से पहले
- ट्रिगर पॉइंट: स्किन लेआउट की ओर से ट्रिगर होता है; सोर्स कोड उसके अपने रिपॉजिटरी में है

### layout.body.start

- प्रकार: filter
- पैरामीटर: html, layout
- समय: लेआउट के `<body>` के बाद
- ट्रिगर पॉइंट: स्किन लेआउट की ओर से ट्रिगर होता है; सोर्स कोड उसके अपने रिपॉजिटरी में है

### layout.head

- प्रकार: filter
- पैरामीटर: html, layout
- समय: लेआउट के `</head>` से पहले; रिटर्न वैल्यू जैसी है वैसी आउटपुट होती है (कोर यहाँ पहले generator / संस्करण / स्किन / भाषा का meta देता है)
- ट्रिगर पॉइंट: स्किन लेआउट की ओर से ट्रिगर होता है; सोर्स कोड उसके अपने रिपॉजिटरी में है

### meta.robots

- प्रकार: filter
- पैरामीटर: directives, layout, path
- समय: head में robots meta बनाते समय; निर्देशों की ऐरे लौटाता है (जैसे `['noindex']`), खाली ऐरे का मतलब कोई आउटपुट नहीं। एडमिन लेआउट डिफ़ॉल्ट रूप से `noindex, nofollow` उपयोग करता है; प्लगइन पथ के अनुसार खोल सकते हैं या `noarchive` जैसे निर्देश जोड़ सकते हैं
- ट्रिगर पॉइंट:
  - `src/Meta.php` (filter)

### meta.tags

- प्रकार: filter
- पैरामीटर: tags, layout
- समय: पेज के head का meta बन जाने के बाद; जो `og:` से शुरू होते हैं वे `property` के रूप में आउटपुट होते हैं, बाकी `name` के रूप में
- ट्रिगर पॉइंट:
  - `src/Meta.php` (filter)

### nav.items

- प्रकार: filter
- पैरामीटर: items, userId
- समय: साइट नेविगेशन बन जाने के बाद (PHP लेआउट और Vue शेल द्वारा साझा)
- ट्रिगर पॉइंट:
  - `src/Nav.php` (filter)

### viewer.props

- प्रकार: filter
- पैरामीटर: viewer, userId, user
- समय: SPA के viewer डेटा बन जाने के बाद
- ट्रिगर पॉइंट:
  - `src/AppData.php` (filter)
