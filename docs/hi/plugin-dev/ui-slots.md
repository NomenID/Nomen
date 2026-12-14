<h1>फ्रंट-एंड स्लॉट</h1>

कोर के लॉगिन / पंजीकरण / दो-चरणीय सत्यापन पृष्ठों में कुछ खाली स्लॉट छोड़े गए हैं। प्लगइन को बस उनमें HTML डालना होता है — कोर के Vue पेज बदलने की ज़रूरत नहीं, फ्रंट-एंड फ़ोर्क बनाए रखने की ज़रूरत नहीं।

## उपलब्ध स्लॉट

| नाम | स्थान |
| --- | --- |
| `auth.login.before_submit` | लॉगिन पृष्ठ के मुख्य बटन के ऊपर (पासवर्ड, ईमेल कोड और बायोमेट्रिक तीनों पैनल साझा करते हैं) |
| `auth.register.before_submit` | पंजीकरण फ़ॉर्म के अंतिम चरण में «पंजीकरण पूर्ण करें» के ऊपर (केवल अंतिम चरण में रेंडर होता है) |
| `auth.2fa.before_submit` | दो-चरणीय सत्यापन पृष्ठ के मुख्य बटन के ऊपर |

## अनुबंध

कोर पृष्ठ पर एक खाली कंटेनर रेंडर करता है:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

माउंट और अनमाउंट करते समय, `document` पर दो इवेंट भेजे जाते हैं:

| इवेंट | `detail` | कब |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | स्लॉट के DOM में आने के बाद |
| `nomen:slot-unmount` | `{ name, element }` | स्लॉट हटाए जाने से पहले |

प्लगइन स्क्रिप्ट `Plugins::script('<slug>', 'js/your-slot.js')` से लोड होती है। स्क्रिप्ट में:

```js
(function () {
  'use strict';

  var mounted = new WeakMap();

  function mount(element) {
    if (mounted.has(element)) {
      return;
    }
    var box = document.createElement('div');
    box.textContent = '...';
    element.appendChild(box);
    mounted.set(element, function () {
      box.remove();
    });
  }

  function unmount(element) {
    var cleanup = mounted.get(element);
    if (cleanup) {
      cleanup();
      mounted.delete(element);
    }
  }

  function scan() {
    document.querySelectorAll('[data-nomen-slot="auth.login.before_submit"]').forEach(mount);
  }

  document.addEventListener('nomen:slot', function (event) {
    if (event.detail.name === 'auth.login.before_submit') {
      mount(event.detail.element);
    }
  });
  document.addEventListener('nomen:slot-unmount', function (event) {
    if (event.detail.name === 'auth.login.before_submit') {
      unmount(event.detail.element);
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scan);
  } else {
    scan();
  }
})();
```

## टिप्पणियाँ

- **लॉगिन पृष्ठ पर एक ही नाम के तीन तत्व हैं** (पासवर्ड, ईमेल कोड और बायोमेट्रिक तीन पैनल), लेकिन एक समय में केवल वर्तमान पैनल माउंट होता है। पैनल बदलने पर पहले `nomen:slot-unmount` भेजा जाता है, फिर नए पैनल के लिए `nomen:slot` — unmount में सफ़ाई करना न भूलें।
- **स्क्रिप्ट कोर से देर से लोड हो सकती है**: ऐसा होने पर पहले `querySelectorAll('[data-nomen-slot="..."]')` से मौजूदा स्लॉट स्कैन करें।
- **स्लॉट डिफ़ॉल्ट रूप से खाली होते हैं**: यह मत मानें कि प्लगइन ज़रूर मौजूद है; कोर खाली स्लॉट के कारण त्रुटि नहीं देता।
- स्लॉट की बाहरी परत `display: contents` है, इसलिए प्लगइन की सामग्री सीधे मूल लेआउट में भाग लेती है; यह मत मानें कि यह ब्लॉक-लेवल बॉक्स है।
- केवल अपना UI माउंट करें; कोर के फ़ॉर्म और बटन बदलें या हटाएँ नहीं।

नए स्लॉट इस तालिका में जोड़े जाते हैं; प्लगइन को `data-*` नामों का अनुमान नहीं लगाना चाहिए।
