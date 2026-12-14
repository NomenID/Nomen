# टेम्पलेट: पेज शेल

> यह पेज `code-scripts/docgen.php` से जनरेट होता है; कोड बदलने के बाद दोबारा जनरेट करें; हाथ से किए गए बदलाव मिट जाएँगे।
>
> स्रोत: कोड में `Response::view()` कॉल साइटें और `docs-internal/docmeta/templates.json`

### app-shell

फ्रंटएंड Vue ऐप्लिकेशन का शेल। यह केवल माउंट पॉइंट और प्रारंभिक डेटा आउटपुट करता है; पेज की सामग्री फ्रंटएंड राउटर संभालता है।

- फ़ाइल: `templates/app-shell.php`
- वेरिएबल: `appProps`, `title`

### admin-shell

एडमिन Vue ऐप्लिकेशन का शेल। फ्रंटएंड की तरह यह माउंट पॉइंट + प्रारंभिक डेटा है; लेआउट स्किन के `admin-app.php` से मिलता है।

- फ़ाइल: `templates/admin-shell.php`
- वेरिएबल: `appProps`

### special

विशेष पेजों का शेल। वर्शन पेज, लाइसेंस पेज, प्लगइन पेज — सभी `/special/<slug>` पेज इस परत का इस्तेमाल करते हैं।

- फ़ाइल: `templates/special.php`
- वेरिएबल: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: पेज का टाइटल रेंडर न करने के लिए true दें (Pages प्लगइन इसका इस्तेमाल करता है)
  - `pageClass`: कंटेनर में जोड़ी जाने वाली क्लास, जैसे `special-page--docs`
  - `extraCss`: अतिरिक्त स्टाइलशीट पतों की ऐरे
