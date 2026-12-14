<h1>स्टैटिक एसेट</h1>

स्किन का CSS/JS स्किन के अपने `assets/` डायरेक्टर में रहता है, और कोर के `/skin-assets/<slug>/` रूट से सर्व होता है, जिसमें कंटेंट हैश और 7 दिन का कैश होता है। `public/assets/skins/` में फ़ाइलें कॉपी न करें।

कोर का CSS `public/css/` में है और सभी स्किन इसे साझा करती हैं। **स्किन में कोर की फ़ाइलें न बदलें** — अपग्रेड में वे ओवरराइट हो जाएँगी।

## फ़ाइल के रूप में रखना

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

लेआउट में `Skins::assetUrl()` से पता (address) जनरेट करें:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` फ़ाइल की सामग्री के md5 के पहले 8 अक्षर हैं; फ़ाइल बदलने पर यह अपने आप बदल जाता है, हाथ से लिखने की ज़रूरत नहीं। एसेट तभी सर्व होते हैं जब स्किन इंस्टॉल हो (`skins/<slug>/skin.json` मौजूद हो); पाथ ट्रैवर्सल और व्हाइटलिस्ट में न शामिल एक्सटेंशन अस्वीकार कर दिए जाते हैं। इस सुविधा के लिए Nomen 1.14.3+ चाहिए।

कुछ दर्जन लाइनों के छोटे बदलाव सीधे लेआउट में इनलाइन भी किए जा सकते हैं, लेकिन उन्हें कैश नहीं किया जा सकता, और हर बदलाव से पूरा पेज भारी हो जाता है; असली स्किन ऊपर वाला `assets/` तरीका इस्तेमाल करती है।

## CSS वेरिएबल

स्किन के रंग बदलने के लिए इन वेरिएबल को ओवरराइड करें, सेलेक्टर के अंदर के रंग न छेड़ें। कोर `public/css/style.css` में एक सेट परिभाषित करता है (डार्क डिफ़ॉल्ट है, हल्का `[data-theme="light"]` के नीचे); स्किन में `:root` और `[data-theme="light"]` दोनों जगह ओवरराइड करना काफी है:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

हल्की थीम के लिए `[data-theme="light"] { --color-bg: #ffffff; ... }` लिखें। **दोनों सेट देने होंगे**, वरना थीम बदलने पर यूज़र को आधे रंग मेल खाते नहीं दिखेंगे।

कॉम्पोनेंट में उपयोग:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

फ़ॉलबैक मान `var(--color-bg-secondary, #161b22)` जोड़ना ज़्यादा सुरक्षित है: स्किन किसी वेरिएबल की परिभाषा भूल जाए तो रंग पारदर्शी नहीं होगा।

## डार्क / हल्का

- सिर्फ एक रंग सेट लिखने का मतलब सिर्फ एक थीम सपोर्ट करना है। या तो दोनों सेट लिखें, या सब कुछ वेरिएबल से चलाएँ।
- थीम का अंतिम मान लेआउट `<html data-theme>` पर लिखता है: यूज़र की पसंद न होने पर सिस्टम का अनुसरण होता है, और यूज़र हल्का/डार्क फिक्स भी कर सकता है। कॉम्पोनेंट का CSS सिर्फ `[data-theme="light"]` पहचानता है; खुद `prefers-color-scheme` न सुनें, वरना साइट की लोकल पसंद से टकराव होगा।
- पहली स्क्रीन पर फ़्लैश रोकना: लेआउट में CSS से पहले इनलाइन स्क्रिप्ट से `data-theme` सेट करें (स्केलेटन में यह हिस्सा है)।

## RTL

अरबी, हिब्रू और फ़ारसी में मिरर करना ज़रूरी है। कोर में `public/css/rtl.css` है, जो RTL भाषाओं के लिए लोड होता है:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

स्किन के अपने CSS में `margin-left` / `padding-right` जैसी दिशा-आधारित प्रॉपर्टी न लिखें; `margin-inline-start`, `padding-inline-end`, `text-align: start` इस्तेमाल करें। दिशा-आधारित प्रॉपर्टी लिखने पर उन्हें `rtl.css` में फिर से मिरर करना पड़ता है, और वह आसानी से छूट जाता है।

`<html dir="...">` लेआउट आउटपुट करता है (`I18n::dir()`); उसे `ltr` पर हार्ड-कोड न करें।

## फ़ॉन्ट

`--font` में पहले से चीनी फ़ॉलबैक (`Noto Sans SC`) शामिल है। स्किन फ़ॉन्ट बदलना चाहे तो:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

अपने फ़ॉन्ट फ़ाइलें `assets/fonts/` में रखें और CSS में `url("fonts/foo.woff2")` जैसे रिलेटिव पाथ से रेफ़र करें — CSS `/skin-assets/<slug>/skin.css` से सर्व होता है, इसलिए रिलेटिव पाथ स्किन के अपने `assets/` में ही पड़ता है। `.woff2` को प्राथमिकता दें, `.woff` फ़ॉलबैक। **बाहरी फ़ॉन्ट CDN न जोड़ें** — कुछ क्षेत्रों में वह बिल्कुल लोड नहीं होता और पेज फ़्लैश होता है।

## इमेज

- स्किन में इस्तेमाल होने वाले आइकन के लिए SVG को प्राथमिकता दें; उन्हें `assets/` में रखें।
- CSS में रिलेटिव पाथ `url("images/foo.svg")` इस्तेमाल करें, या PHP में `Skins::assetUrl($self, 'images/foo.svg')` से अब्सोल्यूट पता जनरेट करें।
- सजावटी इमेज में `alt=""` जोड़ें; जानकारी वाली इमेज में साफ `alt` लिखें।

## चेकलिस्ट

- [ ] एसेट `Skins::assetUrl()` से जनरेट होते हैं; हाथ से लिखा `/assets/skins/` पाथ नहीं है
- [ ] हल्की थीम में देखा गया (सिर्फ डार्क नहीं)
- [ ] RTL भाषा में देखा गया
- [ ] फ़ोन पर खोला गया; हॉरिज़ॉन्टल स्क्रॉलबार नहीं है
- [ ] `public/css/` की कोई फ़ाइल नहीं बदली
