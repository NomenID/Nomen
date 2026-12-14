<h1>लेआउट</h1>

लेआउट पेज का खोल है: `<html>`, head, हेडर, फ़ुटर और स्क्रिप्ट। कोर टेम्प्लेट केवल मुख्य सामग्री के लिए ज़िम्मेदार है; `Response::view()` मुख्य सामग्री को स्ट्रिंग में रेंडर करके `$content` में डालता है, फिर `require` लेआउट।

तीनों लेआउट की ज़िम्मेदारी अलग है, और लिखने का तरीका भी अलग:

| लेआउट | विशेषता |
| --- | --- |
| `default` | पूरा PHP आउटपुट: हेडर नेविगेशन, फ़ुटर, मोबाइल ड्रॉअर और स्क्रिप्ट — सब कुछ यहाँ |
| `app` | सिर्फ़ माउंट पॉइंट और संसाधन; इंटरफ़ेस का खोल फ़्रंटएंड कंपोनेंट रेंडर करते हैं |
| `admin-app` | ऊपर जैसा ही, एडमिन एरिया के लिए |

## default लेआउट

स्केलेटन वर्शन (`layouts/default.php`) की बुनियादी संरचना:

```php
<?php $brand = \Nomen\Src\Brand::all(); ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="...">
    <title>...</title>
    <link rel="stylesheet" href="/css/style.css?v=k2f9xw6t">
    <?php foreach (\Nomen\Src\Plugins::styles() as $href): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($href) ?>">
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
</head>
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>

    <header>... 导航 ...</header>

    <main><?= $content ?></main>

    <?php \Nomen\Src\Footer::render('default'); ?>

    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <script src="/js/app.js?v=kbjnj594"></script>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
    <?= \Nomen\Src\Csrf::field() ?>
</body>
</html>
```

### चार पंक्तियाँ जो नहीं छूटनी चाहिएं

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` कोर का generator / version / skin / language meta और प्लगइन का head कंटेंट आउटपुट करता है। इसे छोड़ने पर ये टैग गायब हो जाते हैं।
- `body.start` / `body.end` वे जगहें हैं जहाँ प्लगइन स्क्रिप्ट और ओवरले जोड़ते हैं।
- तीसरा पैरामीटर लेआउट का नाम है (`default` / `app` / `admin`); प्लगइन इससे पहचानता है — "मेरी यह पंक्ति सिर्फ़ app लेआउट में जुड़े"।

`Csrf::field()` एक ग्लोबल CSRF हिडन फ़ील्ड आउटपुट करता है; फ़्रंटएंड स्क्रिप्ट इससे token लेती है। **इसे मत छोड़ें।**

### कौन-कौन से वेरिएबल हैं

| वेरिएबल | विवरण |
| --- | --- |
| `$content` | पेज की मुख्य सामग्री, आउटपुट करना ज़रूरी है |
| `$title` | पेज का शीर्षक, हो सकता है सेट न हो |
| `$extraCss` | अतिरिक्त स्टाइल पतों की सूची, हो सकता है खाली हो |
| `$extraJs` | अतिरिक्त स्क्रिप्ट पते, हो सकता है न हों |

`$title` जोड़ने का तरीका कोर जैसा ही है:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### नेविगेशन

नेविगेशन आइटम `Nav::items($userId)` देता है; कोर और प्लगइन दोनों इसमें जोड़ते हैं — लेआउट में हार्डकोड न करें:

```php
<?php
$navUserId = \Nomen\Src\Session::get('user_id');
$navUserId = $navUserId ? (int)$navUserId : null;
$navItems = \Nomen\Src\Nav::items($navUserId);
?>
<?php foreach ($navItems as $item): ?>
    <a href="<?= htmlspecialchars($item['href']) ?>"><?= htmlspecialchars($item['label']) ?></a>
<?php endforeach; ?>
```

हर आइटम में `key` / `href` / `label` / `icon` होता है। `key` खास प्रोसेसिंग के लिए इस्तेमाल होता है (जैसे `notifications` पर अनपढ़ी गिनती जोड़ना)।

### फ़ुटर

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

यह पहले `config/footer.php` ढूँढता है (जो साइट एडमिन ने खुद बदला), न मिले तो मौजूदा स्किन का `partials/footer.php` इस्तेमाल करता है। इसलिए **स्किन में `partials/footer.php` होना चाहिए**, वरना एडमिन के कॉन्फ़िगर न करने पर फ़ुटर खाली रहता है।

फ़्रैगमेंट में उपलब्ध वेरिएबल: `$brand`, `$links`, `$layout`।

### भाषा और RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

RTL भाषाओं को मिरर स्टाइल लोड करना चाहिए:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

भाषा चयनकर्ता सिर्फ़ तब दिखता है जब भाषा बदलने की अनुमति हो:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### मोबाइल ड्रॉअर

`_mobile_menu` कोर का फ़्रैगमेंट है; स्किन इसे ओवरराइड कर सकती है। इस्तेमाल:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

ड्रॉअर नहीं चाहिए तो इसे पूरा आउटपुट ही न करें; कोर में और कोई जगह इस पर निर्भर नहीं है।

### थीम बदलना

कोर के `app.js` में `toggleTheme()` है; लेआउट में एक बटन जोड़ें और चल जाएगा:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

पहली स्क्रीन पर फ़्लैश से बचें: CSS से पहले इनलाइन स्क्रिप्ट से `data-theme` सेट करें (स्केलेटन और आधिकारिक स्किन दोनों में यह हिस्सा है, सीधे कॉपी करें)।

## app / admin-app लेआउट

ये दोनों सिर्फ़ दस्तावेज़ का स्केलेटन और संसाधन आउटपुट करते हैं; इंटरफ़ेस फ़्रंटएंड रेंडर करता है:

```php
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'app') ?>
    <?= $content ?>
    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <?= \Nomen\Src\ViteAssets::entry('src/entries/app.js') ?>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'app') ?>
</body>
```

- `ViteAssets::entry()` बिल्ड आउटपुट से सही हैश वाला फ़ाइल नाम ढूँढता है — `/assets/dist/app-xxxx.js` हाथ से न लिखें।
- एडमिन वाले में `src/entries/admin.js` लगाएँ और `admin.css` को head में जोड़ें।
- इन दोनों पेजों पर **नहीं** PHP हेडर/फ़ुटर आउटपुट करना — Vue कंपोनेंट खुद बनाते हैं; डुप्लिकेट नेविगेशन दो परतें बना देगा।
- `<meta name="robots" content="noindex">` जोड़ें — लॉगिन के बाद के पेज इंडेक्स नहीं होने चाहिए।

## जाँच सूची

- [ ] तीनों लेआउट मौजूद हैं
- [ ] तीनों `layout.*` हुक कॉल हुए, तीसरा पैरामीटर सही लिखा है
- [ ] `$content` आउटपुट हुआ
- [ ] `Csrf::field()` `</body>` से पहले है
- [ ] `Footer::render()` कॉल हुआ, `partials/footer.php` मौजूद है
- [ ] `Plugins::styles()` / `scripts()` दोनों लूप में आउटपुट हुए (प्लगइन संसाधन इसी से लोड होते हैं)
- [ ] RTL स्टाइल जुड़ा है
- [ ] मोबाइल पर नेविगेशन एक जगह नहीं दबता
