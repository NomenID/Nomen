# हुक: सामग्री और साइट API

> यह पृष्ठ `code-scripts/docgen.php` द्वारा उत्पन्न होता है; कोड बदलने के बाद इसे फिर से उत्पन्न करें; हाथ से किए गए संपादन अधिलेखित हो जाएँगे।
>
> स्रोत: `docs-internal/docmeta/hooks.json` और कोड में `Hooks::filter` / `Hooks::emit` कॉल पॉइंट

## इस समूह के हुक

| हुक | प्रकार | पैरामीटर | समय |
|---|---|---|---|
| `activity.levels` | filter | levels | गतिविधि लॉग लिखने / दिखाने से पहले; प्लगइन "क्रिया नाम => white|blue|amber|red" से अपने रंग जोड़ते हैं |
| `api.request` | filter | params | `/nomen-api` के पैरामीटर (`$_GET` + `$_POST`) मर्ज होने और प्रकार फ़िल्टर होने के बाद, format / action सत्यापन से पहले; पैरामीटर बदले जा सकते हैं या action के अनुसार रूट किए जा सकते हैं |
| `api.response` | filter | data | `/nomen-api` की सामान्य प्रतिक्रिया को JSON में एन्कोड करने से पहले; त्रुटि प्रतिक्रिया (`api.error`) यहाँ से नहीं गुजरती |
| `api.siteinfo` | filter | info, siprops, params | `/nomen-api` की siteinfo तैयार होने के बाद |
| `app.shell.props` | filter | props, userId, page | एप्लिकेशन क्षेत्र के SPA शेल द्वारा पूरे props (viewer / brand / footerHtml / csrf / locales / page) जोड़ने के बाद; `/api/app/*` और पहली स्क्रीन दोनों इसी का उपयोग करते हैं, `page` वर्तमान पृष्ठ का page / data ऐरे है। non-null लौटाने पर पूरे props बदल जाते हैं |
| `asset.base_url` | filter | base, kind, config | जब `Assets::url()` किसी अपलोड प्रकार का आधार तय करता है; `base` वह प्रीफ़िक्स है जो `config/assets.php` और `asset.kinds` से निकलता है (खाली स्ट्रिंग = साइट-सापेक्ष पथ), `config` लोड किया गया कॉन्फ़िग ऐरे है। आधार बदलने के लिए non-null लौटाएँ |
| `asset.deleted` | run | kind, file, context | स्थानीय पुरानी फ़ाइल वास्तव में हटने के बाद; अभी अवतार बदलने पर सक्रिय होता है, `context` में user_id होता है |
| `asset.kinds` | filter | kinds | अपलोड संसाधन प्रकारों की तालिका पढ़ते समय; `kinds` प्रकार => साइट का डिफ़ॉल्ट प्रीफ़िक्स मैप करता है (डिफ़ॉल्ट avatars / develops / recovery); प्लगइन प्रकार जोड़ सकते हैं या उनका प्रीफ़िक्स बदल सकते हैं |
| `asset.stored` | run | kind, file, context | अपलोड की गई फ़ाइल लिखे जाने के बाद; `file` `/assets/<kind>/` के सापेक्ष है (पुनर्प्राप्ति अटैचमेंट `अनुरोध आईडी/फ़ाइल नाम` रूप में), `context` में स्रोत जानकारी होती है (अवतार में user_id / previous; अटैचमेंट में request_id / name) |
| `asset.url` | filter | url, kind, path, context | अपलोड संसाधन का URL बनते समय (अवतार, ऐप / साइन-इन आइकन, खाता पुनर्प्राप्ति अटैचमेंट); `url` पहले से जोड़ा गया अंतिम पता है, `kind` `avatars` / `develops` / `recovery` में से एक है, `path` `/assets/<kind>/` के सापेक्ष है, `context` में `base` है (बाहरी प्रीफ़िक्स, खाली स्ट्रिंग = साइट-सापेक्ष)। अंतिम URL बदलने के लिए non-null लौटाएँ |
| `bot.action` | filter | actions | इस साइट के BotKey की क्रिया सूची तैयार होने के बाद; प्लगइन क्रियाएँ पंजीकृत, प्रतिस्थापित या हटा सकते हैं |
| `bot.action.approval` | filter | needs, action, key, input | यह तय करने से पहले कि किसी क्रिया को अनुमोदन से गुज़ारना है या नहीं; true लौटाने पर अनुमोदन अनिवार्य होता है, false पर सीधे निष्पादित किया जाता है (destructive क्रियाएँ भी सीधे निष्पादित होंगी) |
| `bot.approval.decide` | run | approval, approved | उपयोगकर्ता द्वारा BotKey अनुमोदन स्वीकृत या अस्वीकृत करने के बाद |
| `bot.approval.ttl` | filter | seconds, key, scope, action | अनुमोदन ईवेंट उत्पन्न करते समय; वैधता अवधि समायोजित करें, कोर इसे 60–3600 सेकंड तक सीमित करता है |
| `bot.clients` | filter | clients | "OAuth क्लाइंट → जारी करने योग्य प्लेटफ़ॉर्म" मैपिंग पढ़ते समय; प्लगइन अपने क्लाइंट जोड़ सकते हैं, साइट कॉन्फ़िगरेशन बदलने की आवश्यकता नहीं |
| `bot.event` | run | event | BotKey ईवेंट लिखे जाने के बाद; `event` मूल ऐरे है (मूल कुंजी सहित नहीं) |
| `bot.key.create` | filter | plan, user, clientId | BotKey बनाने से पहले; `plan` में name / platforms / expires_at / full_access होते हैं, प्लगइन सीमित कर सकते हैं या अपवाद फेंककर अस्वीकार कर सकते हैं; बदलाव के बाद भी कोर द्वारा पुनः सत्यापित किया जाएगा |
| `bot.key.created` | run | key, user | BotKey डेटाबेस में लिखे जाने के बाद; `key` डेटाबेस पंक्ति है (मूल कुंजी सहित नहीं), प्लगइन इस चरण में सूचना या सिंक कर सकते हैं |
| `bot.key.deleted` | run | key, userId | निरस्त / समाप्त BotKey हटाए जाने के बाद; गतिविधि लॉग और अनुमोदन रिकॉर्ड अभी भी बने रहते हैं |
| `bot.key.revoked` | run | key | BotKey निरस्त होने के बाद |
| `bot.key.updated` | run | key, before, userId | BotKey का नाम / प्लेटफ़ॉर्म / अनुमतियाँ बदले जाने के बाद; `before` बदलने से पहले का publicRow है |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | यह सत्यापित करते समय कि कुंजी किसी संसाधन पर काम कर सकती है या नहीं; sites के अलावा अन्य संसाधन प्रकार (प्रोजेक्ट / रिपॉज़िटरी / चैनल) इस एक्सटेंशन का उपयोग करते हैं |
| `bot.resources` | filter | items, audience, user, meta | जारी करने वाले पृष्ठ पर किसी प्लेटफ़ॉर्म की संसाधन सूची तैयार करते समय; ऐरे लौटाने पर (खाली हो सकता है) प्लगइन संभाल लेता है, null लौटाने पर ही साइट कॉन्फ़िगरेशन का provider उपयोग होता है |
| `bot.scopes` | filter | audiences | BotKey की audience / scope सूची तैयार होने के बाद; प्लगइन इकोसिस्टम साइट के scope जोड़ सकते हैं या label / risk बदल सकते हैं |
| `bot.verify` | filter | result, key, client | संसाधन साइट द्वारा BotKey सत्यापन की प्रतिक्रिया तैयार होने और लौटाने से पहले; प्लगइन निर्णय बदल सकते हैं (IP रेंज, जोखिम स्तर) |
| `brand.data` | filter | data | `Brand::all()` द्वारा पहली बार `config/brand.php` लोड करने के बाद; `data` पूरा ब्रांड कॉन्फ़िग ऐरे है, ऐरे लौटाने पर यह बदल जाता है; केवल एक बार फ़िल्टर होता है और कैश होता है |
| `error.page` | filter | html, code, message, id | स्वतंत्र त्रुटि पृष्ठ द्वारा HTML बनाने के बाद और आउटपुट से पहले (`ErrorPage::show()` / बिना पकड़ा अपवाद / घातक त्रुटि); `id` केवल 5xx और नॉन-डिबग मोड में होता है। स्ट्रिंग लौटाने पर पूरा पृष्ठ HTML बदल जाता है |
| `gate.check` | filter | allowed, ability, userId, context | `Gate::userCan()` द्वारा समूह निर्णय की गणना होने के बाद; प्लगइन निर्णय बदल सकते हैं (IP रेंज या साइट स्विच के अनुसार), बूलियन मान लौटाकर परिणाम ओवरराइड करें |
| `gate.groups` | filter | groups, userId | `Gate::userGroups()` द्वारा डेटाबेस समूह पढ़ने के बाद और अनुमति तय करने से पहले; `groups` समूह नामों की सूची है (अनाम के लिए केवल `*`), प्लगइन बाहरी स्रोत के अनुसार समूह जोड़/हटा सकते हैं (एंटरप्राइज़ SSO मैपिंग, IP रेंज पहचान आदि), ऐरे लौटाने पर यह बदल जाती है; अवैध समूह नाम अनदेखे किए जाते हैं |
| `http.headers` | filter | headers, kind | प्रतिक्रिया आउटपुट से पहले; `kind` `view` / `json` / `redirect` है। `नाम => मान` ऐरे लौटाएँ, मान फिर से ऐरे होने पर समान नाम वाले कई हेडर भेजे जाते हैं। केवल हेडर जोड़ें, स्थिति कोड न बदलें |
| `login.methods` | filter | methods | लॉगिन पृष्ठ पर लॉगिन विधियाँ तैयार करते समय; प्लगइन प्रविष्टियाँ लौटाकर अपनी लॉगिन विधि पंजीकृत करते हैं (id / label तैयार टेक्स्ट / url प्रवेश / logo वैकल्पिक / by प्लगइन प्रदर्शन नाम); लॉगिन पृष्ठ इसे अलग विकल्प के रूप में प्रस्तुत करता है, जिसे डिफ़ॉल्ट विधि बनाया जा सकता है |
| `nomencode.cache.key` | filter | key, text, context | NomenCode पार्स करने से पहले; कस्टम कैश कुंजी लौटाएँ, डिफ़ॉल्ट रूप से निर्देश तालिका और पाठ हैश से उत्पन्न होती है |
| `nomencode.cache.ttl` | filter | ttl, context | NomenCode पार्स करने से पहले; कैश सेकंड लौटाएँ, 0 का मतलब इस बार कैश नहीं करना है। `context` कॉल करने वाले द्वारा भेजा गया संदर्भ है |
| `nomencode.directives` | filter | directives | NomenCode निर्देश तालिका तैयार करते समय; `name => ['bare' => bool, 'strip' => bool]` या name सूची लौटाएँ, केवल पंजीकृत निर्देश ही पार्स किए जाएँगे |
| `nomencode.functions` | filter | functions | NomenCode फ़ंक्शन तालिका तैयार करते समय; `name => callable` लौटाएँ, प्लगइन मूल `{name:arg|arg}` फ़ंक्शन जोड़ सकते हैं |
| `nomencode.link` | filter | url, target, context | मूल आंतरिक लिंक `{link:目标}` पार्स करते समय; URL स्ट्रिंग लौटाएँ, null लौटाने का मतलब पार्स नहीं हुआ (लाल लिंक के रूप में प्रस्तुत होता है) |
| `nomencode.link.cache.key` | filter | key, target, context | आंतरिक लिंक पार्स कैश कुंजी; जब संदर्भ पार्स परिणाम को प्रभावित करता है तो उसे कुंजी में जोड़ें |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | आंतरिक लिंक पार्स कैश; सेकंड लौटाएँ, 0 का मतलब इस बार कैश नहीं करना है |
| `nomencode.parse` | filter | parsed, context | NomenCode पार्स पूरा होने या कैश हिट होने के बाद; `text` / `directives` संरचना लौटाएँ, परिणाम फिर से लिखा जा सकता है |
| `nomencode.render` | filter | html, context | NomenCode को HTML में प्रस्तुत करने के बाद, लौटाने से पहले; पूरा परिणाम बदला जा सकता है |
| `nomencode.render.cache.key` | filter | key, text, context | NomenCode प्रस्तुति कैश कुंजी; जब संदर्भ आउटपुट को प्रभावित करता है तो उसे कुंजी में जोड़ें |
| `nomencode.render.cache.ttl` | filter | ttl, context | NomenCode प्रस्तुति कैश; सेकंड लौटाएँ, 0 का मतलब इस बार कैश नहीं करना है |
| `nomencode.tags` | filter | tags | NomenCode टैग तालिका तैयार करते समय; `name => callable` लौटाएँ, प्लगइन मूल `{name}...{/name}` टैग जोड़ सकते हैं |
| `nomencode.template` | filter | template, name, context | `{{名称|参数}}` का विस्तार करते समय टेम्पलेट का पाठ लें; पैरामीटर टेम्पलेट नाम और संदर्भ हैं, स्ट्रिंग को पाठ स्रोत के रूप में लौटाएँ, null लौटाने का मतलब यह टेम्पलेट मौजूद नहीं है (मूल पाठ रखा जाता है) |
| `nomencode.template.signature` | filter | signature | टेम्पलेट पाठ बदलने के बाद पुराने पार्स / प्रस्तुति कैश को अमान्य करें; ऐसी स्ट्रिंग लौटाएँ जो वर्तमान टेम्पलेट संस्करण को दर्शाती है |
| `pages.admin.editor.extras` | filter | html, page | Pages प्लगइन के प्रशासनिक Markdown संपादक के नीचे, लौटाया गया मान ज्यों का त्यों आउटपुट होता है, संपादक में अतिरिक्त फ़ॉर्म खंड जोड़ने के लिए |
| `pages.content.before_save` | filter | data, existing, isNew | Pages प्लगइन डेटाबेस में लिखने से पहले, फ़ील्ड बदले जा सकते हैं |
| `pages.content.deleted` | run | pageId, page, userId | Pages प्लगइन हटाने से पहले |
| `pages.content.saved` | run | pageId, data, isNew, userId | Pages प्लगइन सहेजने के बाद |
| `permissions.changed` | run | event, context | अनुमति नियम / भूमिका लागू / कस्टम समूह / उपयोगकर्ता समूह संबद्धता का बदलाव डेटाबेस में सहेजे जाने के बाद; `event` `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups` है, `context` में संबंधित फ़ील्ड group, ability, allowed, label, user_id, actor_id आदि हैं; प्लगइन इसके आधार पर कैश साफ़ या बाहरी सिस्टम सिंक कर सकते हैं |
| `plugin.disabled` | run | slug, manifest | प्लगइन अक्षम होने और enabled सूची वापस लिखे जाने के बाद; डेटा और सेटिंग्स दोनों अभी भी मौजूद हैं |
| `plugin.enabled` | run | slug, manifest, firstTime | प्लगइन सक्षम होने और enabled सूची वापस लिखे जाने के बाद; `firstTime` दर्शाता है कि यह पहली स्थापना है या नहीं |
| `plugin.installed` | run | slug, manifest | प्लगइन पहली बार सक्षम होने और install कॉलबैक चलने के बाद (`plugins enable`; हर अनुरोध पर नहीं) |
| `plugin.settings.saved` | run | slug, changed, before | प्लगइन सेटिंग्स सफलतापूर्वक लिखे जाने के बाद; `changed` में केवल वास्तव में बदली हुई कुंजियाँ हैं, `before` सहेजने से पहले का पूर्ण मान है |
| `plugin.uninstalled` | run | slug, purge | प्लगइन अनइंस्टॉल होने के बाद; `purge` true होने का मतलब इस साइट की कॉन्फ़िगरेशन फ़ाइल हटा दी गई है |
| `plugin.upgraded` | run | slug, from, to, manifest | प्लगइन का संस्करण बदलने और माइग्रेशन व upgrade कॉलबैक चलने के बाद (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | व्यवस्थापक पुनर्प्राप्ति टिकट की समीक्षा करते समय (स्वीकृत / अस्वीकृत / लिंक पुनः भेजें) क्रिया निष्पादित करने से पहले; `context` में action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent होते हैं |
| `recovery.submit.pre` | filter | screen, context | पुनर्प्राप्ति अपील डेटाबेस में लिखने और सूचना भेजने से पहले; `context` में user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent होते हैं। block अपील पृष्ठ पर वापस जाता है और भरे गए मान रखे जाते हैं |
| `response.html` | filter | html, layout | पृष्ठ लेआउट प्रस्तुत होने और `Url::filterHtml` के बाद, आउटपुट से पहले; विश्लेषण स्क्रिप्ट इंजेक्ट करने, पूरी साइट के लिंक बदलने जैसे पूरे पृष्ठ के प्रसंस्करण के लिए उपयुक्त |
| `response.json` | filter | data, status, context | `Response::json()` द्वारा एन्कोड कर आउटपुट करने से पहले; Response से जाने वाले सभी JSON एंडपॉइंट (जिनमें /api/app/*, एडमिन एंडपॉइंट, अपलोड प्रतिक्रिया, सत्यापन कोड शामिल) यहाँ से गुज़रते हैं। `context` method / path / ajax है; non-null लौटाने पर प्रतिक्रिया डेटा बदल जाता है, स्थिति कोड यहाँ नहीं बदलता |
| `response.minify` | filter | enabled, layout | पृष्ठ HTML आउटपुट से पहले; false लौटाने पर टैगों के बीच रिक्त स्थान और इंडेंटेशन का संपीड़न छोड़ दिया जाता है, `pre` / `textarea` / `script` / `style` में सामग्री प्रभावित नहीं होती |
| `response.redirect` | filter | url, status, context | `Response::redirect()` द्वारा Location हेडर भेजने से पहले; `url` पहले ही `Url::to()` से गुज़र चुका है, `context` method / path / ajax है। non-empty स्ट्रिंग लौटाने पर अंतिम रीडायरेक्ट पता बदल जाता है |
| `robots.txt` | filter | body | `/robots.txt` आउटपुट से पहले; पूर्ण पाठ लौटाएँ |
| `schedule.budget` | filter | budget | `schedule run` शुरू करते समय; इस हार्टबीट में उपयोग करने की अनुमति वाले सेकंड लौटाएँ, न्यूनतम 5 सेकंड |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | `Schedule::soon()` द्वारा कार्य कतार तालिका में लिखे जाने के बाद; `rowId` कतार पंक्ति id है |
| `schedule.handlers` | filter | handlers | एक बार के कतार कार्य निष्पादित करने से पहले; `id => callable(payload)` लौटाएँ, केवल पंजीकृत कार्य ही `Schedule::soon()` से अगले मिनट के लिए निर्धारित किए जा सकते हैं |
| `schedule.run.after` | run | lines | `schedule run` समाप्त होने पर; `lines` इस बार प्रिंट की जाने वाली लॉग पंक्तियाँ हैं |
| `schedule.run.before` | run | budget | `schedule run` शुरू करने और कोई कार्य निष्पादित करने से पहले; `budget` इस बार का समय बजट है |
| `schedule.task.after` | run | id, source, status, error, seconds | सामान्य या कतार कार्य निष्पादित होने के बाद; `status` `ok` / `skipped` / `error` है |
| `schedule.task.before` | run | id, source, payload | सामान्य या कतार कार्य निष्पादित करने से पहले; `source` `task` / `queue` है, false लौटाने पर यह कार्य छोड़ दिया जाता है |
| `schedule.tasks` | filter | tasks | अनुसूचित कार्य सूची तैयार करते समय (`schedule run`, प्रशासनिक सेटिंग पृष्ठ); प्रविष्टियाँ लौटाकर प्लगइन अपने कार्य पंजीकृत करते हैं, id `slug.name` होती है, अंतराल `every` (सेकंड) या `daily_at` (HH:MM) में लिखा जाता है, `run` कॉलबैक है |
| `site.settings.get` | filter | value, key, default | `Settings::get()` द्वारा एकल साइट सेटिंग पढ़ते समय; `value` डेटाबेस मान या डिफ़ॉल्ट मान है, `key` सेटिंग का नाम है, `default` पास किया गया डिफ़ॉल्ट मान है; non-null लौटाने पर परिणाम बदल जाता है |
| `sitemap.xml` | filter | xml | `/sitemap.xml` आउटपुट से पहले; पूर्ण XML लौटाएँ |
| `sudo.commands` | filter | commands, actorId | sudo टर्मिनल कमांड तालिका तैयार करते समय (प्रशासनिक टर्मिनल, `php bin/nomen sudo`); "कमांड नाम => तालिका प्रविष्टि" लौटाकर अपने कमांड जोड़ें, प्रविष्टि का `run` `(Commander $shell, array $args, array $flags)` है, `actorId` वर्तमान खाता है |
| `update.completed` | run | from, to, info | स्वचालित अद्यतन सफल होने के बाद पहला सामान्य साइट अनुरोध (प्लगइन नए कोड के साथ शुरू हो चुके हैं); अद्यतन प्रक्रिया के दौरान ट्रिगर नहीं होता, एक अद्यतन में केवल एक बार ट्रिगर होता है |
| `update.preflight` | filter | reason, offer, current | स्वचालित अद्यतन पैकेज डाउनलोड और सत्यापित करने के बाद, फ़ाइलें ओवरराइड करने से पहले; गैर-खाली स्ट्रिंग लौटाने पर यह अद्यतन रोक दिया जाता है (इस समय प्लगइन अभी भी पुराने कोड पर हैं, फ़ाइलें और डेटाबेस दोनों अक्षुण्ण हैं, रोकना सुरक्षित है) |
| `upload.allowed_mimes` | filter | mimes, kind, context | अपलोड में वास्तविक MIME जाँचने से पहले (अवतार kind=avatars, ऐप / लॉगिन आइकन kind=develops, रिकवरी अटैचमेंट kind=recovery); अनुमत MIME का ऐरे लौटाएँ; खाली ऐरे या ऐरे न होने पर डिफ़ॉल्ट माना जाता है |
| `upload.max_bytes` | filter | bytes, kind, context | अपलोड फ़ाइल आकार की ऊपरी सीमा जाँचने से पहले; `bytes` डिफ़ॉल्ट / कॉन्फ़िगर सीमा है (अवतार और आइकन 2MB, रिकवरी अटैचमेंट `config/recovery.php` से पढ़े जाते हैं); सकारात्मक पूर्णांक लौटाने पर यह ओवरराइड होती है; 0 या गैर-संख्या डिफ़ॉल्ट मानी जाती है |
| `view.data` | filter | data, template, layout | `Response::view()` द्वारा टेम्पलेट रेंडर करने से पहले; `data` टेम्पलेट चरों का ऐरे है, इसमें जोड़/हटा/बदल सकते हैं; लौटाया गया मान ऐरे न हो तो मूल डेटा से रेंडर होता है |

## ट्रिगर पॉइंट

### activity.levels

- प्रकार: filter
- पैरामीटर: levels
- समय: गतिविधि लॉग लिखने / दिखाने से पहले; प्लगइन "क्रिया नाम => white|blue|amber|red" से अपने रंग जोड़ते हैं
- ट्रिगर पॉइंट:
  - `src/ActivityLog.php`（filter）

### api.request

- प्रकार: filter
- पैरामीटर: params
- समय: `/nomen-api` के पैरामीटर (`$_GET` + `$_POST`) मर्ज होने और प्रकार फ़िल्टर होने के बाद, format / action सत्यापन से पहले; पैरामीटर बदले जा सकते हैं या action के अनुसार रूट किए जा सकते हैं
- ट्रिगर पॉइंट:
  - `src/Api.php`（filter）

### api.response

- प्रकार: filter
- पैरामीटर: data
- समय: `/nomen-api` की सामान्य प्रतिक्रिया को JSON में एन्कोड करने से पहले; त्रुटि प्रतिक्रिया (`api.error`) यहाँ से नहीं गुजरती
- ट्रिगर पॉइंट:
  - `src/Api.php`（filter）

### api.siteinfo

- प्रकार: filter
- पैरामीटर: info, siprops, params
- समय: `/nomen-api` की siteinfo तैयार होने के बाद
- ट्रिगर पॉइंट:
  - `src/Api/Core.php`（filter）

### app.shell.props

- प्रकार: filter
- पैरामीटर: props, userId, page
- समय: एप्लिकेशन क्षेत्र के SPA शेल द्वारा पूरे props (viewer / brand / footerHtml / csrf / locales / page) जोड़ने के बाद; `/api/app/*` और पहली स्क्रीन दोनों इसी का उपयोग करते हैं, `page` वर्तमान पृष्ठ का page / data ऐरे है। non-null लौटाने पर पूरे props बदल जाते हैं
- ट्रिगर पॉइंट:
  - `src/AppData.php`（filter）

### asset.base_url

- प्रकार: filter
- पैरामीटर: base, kind, config
- समय: जब `Assets::url()` किसी अपलोड प्रकार का आधार तय करता है; `base` वह प्रीफ़िक्स है जो `config/assets.php` और `asset.kinds` से निकलता है (खाली स्ट्रिंग = साइट-सापेक्ष पथ), `config` लोड किया गया कॉन्फ़िग ऐरे है। आधार बदलने के लिए non-null लौटाएँ
- ट्रिगर पॉइंट:
  - `src/Assets.php`（filter）

### asset.deleted

- प्रकार: run
- पैरामीटर: kind, file, context
- समय: स्थानीय पुरानी फ़ाइल वास्तव में हटने के बाद; अभी अवतार बदलने पर सक्रिय होता है, `context` में user_id होता है
- ट्रिगर पॉइंट:
  - `src/Assets.php`（run）

### asset.kinds

- प्रकार: filter
- पैरामीटर: kinds
- समय: अपलोड संसाधन प्रकारों की तालिका पढ़ते समय; `kinds` प्रकार => साइट का डिफ़ॉल्ट प्रीफ़िक्स मैप करता है (डिफ़ॉल्ट avatars / develops / recovery); प्लगइन प्रकार जोड़ सकते हैं या उनका प्रीफ़िक्स बदल सकते हैं
- ट्रिगर पॉइंट:
  - `src/Assets.php`（filter）

### asset.stored

- प्रकार: run
- पैरामीटर: kind, file, context
- समय: अपलोड की गई फ़ाइल लिखे जाने के बाद; `file` `/assets/<kind>/` के सापेक्ष है (पुनर्प्राप्ति अटैचमेंट `अनुरोध आईडी/फ़ाइल नाम` रूप में), `context` में स्रोत जानकारी होती है (अवतार में user_id / previous; अटैचमेंट में request_id / name)
- ट्रिगर पॉइंट:
  - `src/Assets.php`（run）

### asset.url

- प्रकार: filter
- पैरामीटर: url, kind, path, context
- समय: अपलोड संसाधन का URL बनते समय (अवतार, ऐप / साइन-इन आइकन, खाता पुनर्प्राप्ति अटैचमेंट); `url` पहले से जोड़ा गया अंतिम पता है, `kind` `avatars` / `develops` / `recovery` में से एक है, `path` `/assets/<kind>/` के सापेक्ष है, `context` में `base` है (बाहरी प्रीफ़िक्स, खाली स्ट्रिंग = साइट-सापेक्ष)। अंतिम URL बदलने के लिए non-null लौटाएँ
- ट्रिगर पॉइंट:
  - `src/Assets.php`（filter）

### bot.action

- प्रकार: filter
- पैरामीटर: actions
- समय: इस साइट के BotKey की क्रिया सूची तैयार होने के बाद; प्लगइन क्रियाएँ पंजीकृत, प्रतिस्थापित या हटा सकते हैं
- ट्रिगर पॉइंट:
  - `src/BotActions.php`（filter）

### bot.action.approval

- प्रकार: filter
- पैरामीटर: needs, action, key, input
- समय: यह तय करने से पहले कि किसी क्रिया को अनुमोदन से गुज़ारना है या नहीं; true लौटाने पर अनुमोदन अनिवार्य होता है, false पर सीधे निष्पादित किया जाता है (destructive क्रियाएँ भी सीधे निष्पादित होंगी)
- ट्रिगर पॉइंट:
  - `src/BotActions.php`（filter，2 स्थानों पर）

### bot.approval.decide

- प्रकार: run
- पैरामीटर: approval, approved
- समय: उपयोगकर्ता द्वारा BotKey अनुमोदन स्वीकृत या अस्वीकृत करने के बाद
- ट्रिगर पॉइंट:
  - `src/BotApprovals.php`（run）

### bot.approval.ttl

- प्रकार: filter
- पैरामीटर: seconds, key, scope, action
- समय: अनुमोदन ईवेंट उत्पन्न करते समय; वैधता अवधि समायोजित करें, कोर इसे 60–3600 सेकंड तक सीमित करता है
- ट्रिगर पॉइंट:
  - `src/BotApprovals.php`（filter）

### bot.clients

- प्रकार: filter
- पैरामीटर: clients
- समय: "OAuth क्लाइंट → जारी करने योग्य प्लेटफ़ॉर्म" मैपिंग पढ़ते समय; प्लगइन अपने क्लाइंट जोड़ सकते हैं, साइट कॉन्फ़िगरेशन बदलने की आवश्यकता नहीं
- ट्रिगर पॉइंट:
  - `src/BotScopes.php`（filter）

### bot.event

- प्रकार: run
- पैरामीटर: event
- समय: BotKey ईवेंट लिखे जाने के बाद; `event` मूल ऐरे है (मूल कुंजी सहित नहीं)
- ट्रिगर पॉइंट:
  - `src/BotEvents.php`（run）

### bot.key.create

- प्रकार: filter
- पैरामीटर: plan, user, clientId
- समय: BotKey बनाने से पहले; `plan` में name / platforms / expires_at / full_access होते हैं, प्लगइन सीमित कर सकते हैं या अपवाद फेंककर अस्वीकार कर सकते हैं; बदलाव के बाद भी कोर द्वारा पुनः सत्यापित किया जाएगा
- ट्रिगर पॉइंट:
  - `src/BotKeys.php`（filter）

### bot.key.created

- प्रकार: run
- पैरामीटर: key, user
- समय: BotKey डेटाबेस में लिखे जाने के बाद; `key` डेटाबेस पंक्ति है (मूल कुंजी सहित नहीं), प्लगइन इस चरण में सूचना या सिंक कर सकते हैं
- ट्रिगर पॉइंट:
  - `src/BotKeys.php`（run）

### bot.key.deleted

- प्रकार: run
- पैरामीटर: key, userId
- समय: निरस्त / समाप्त BotKey हटाए जाने के बाद; गतिविधि लॉग और अनुमोदन रिकॉर्ड अभी भी बने रहते हैं
- ट्रिगर पॉइंट:
  - `src/BotKeys.php`（run）

### bot.key.revoked

- प्रकार: run
- पैरामीटर: key
- समय: BotKey निरस्त होने के बाद
- ट्रिगर पॉइंट:
  - `src/BotKeys.php`（run）

### bot.key.updated

- प्रकार: run
- पैरामीटर: key, before, userId
- समय: BotKey का नाम / प्लेटफ़ॉर्म / अनुमतियाँ बदले जाने के बाद; `before` बदलने से पहले का publicRow है
- ट्रिगर पॉइंट:
  - `src/BotKeys.php`（run）

### bot.resource.allowed

- प्रकार: filter
- पैरामीटर: allowed, key, resource, audience
- समय: यह सत्यापित करते समय कि कुंजी किसी संसाधन पर काम कर सकती है या नहीं; sites के अलावा अन्य संसाधन प्रकार (प्रोजेक्ट / रिपॉज़िटरी / चैनल) इस एक्सटेंशन का उपयोग करते हैं
- ट्रिगर पॉइंट:
  - `src/BotScopes.php`（filter）

### bot.resources

- प्रकार: filter
- पैरामीटर: items, audience, user, meta
- समय: जारी करने वाले पृष्ठ पर किसी प्लेटफ़ॉर्म की संसाधन सूची तैयार करते समय; ऐरे लौटाने पर (खाली हो सकता है) प्लगइन संभाल लेता है, null लौटाने पर ही साइट कॉन्फ़िगरेशन का provider उपयोग होता है
- ट्रिगर पॉइंट:
  - `src/BotScopes.php`（filter）

### bot.scopes

- प्रकार: filter
- पैरामीटर: audiences
- समय: BotKey की audience / scope सूची तैयार होने के बाद; प्लगइन इकोसिस्टम साइट के scope जोड़ सकते हैं या label / risk बदल सकते हैं
- ट्रिगर पॉइंट:
  - `src/BotScopes.php`（filter）

### bot.verify

- प्रकार: filter
- पैरामीटर: result, key, client
- समय: संसाधन साइट द्वारा BotKey सत्यापन की प्रतिक्रिया तैयार होने और लौटाने से पहले; प्लगइन निर्णय बदल सकते हैं (IP रेंज, जोखिम स्तर)
- ट्रिगर पॉइंट:
  - `controllers/BotApiController.php`（filter）

### brand.data

- प्रकार: filter
- पैरामीटर: data
- समय: `Brand::all()` द्वारा पहली बार `config/brand.php` लोड करने के बाद; `data` पूरा ब्रांड कॉन्फ़िग ऐरे है, ऐरे लौटाने पर यह बदल जाता है; केवल एक बार फ़िल्टर होता है और कैश होता है
- ट्रिगर पॉइंट:
  - `src/Brand.php`（filter）

### error.page

- प्रकार: filter
- पैरामीटर: html, code, message, id
- समय: स्वतंत्र त्रुटि पृष्ठ द्वारा HTML बनाने के बाद और आउटपुट से पहले (`ErrorPage::show()` / बिना पकड़ा अपवाद / घातक त्रुटि); `id` केवल 5xx और नॉन-डिबग मोड में होता है। स्ट्रिंग लौटाने पर पूरा पृष्ठ HTML बदल जाता है
- ट्रिगर पॉइंट:
  - `src/ErrorPage.php`（filter）

### gate.check

- प्रकार: filter
- पैरामीटर: allowed, ability, userId, context
- समय: `Gate::userCan()` द्वारा समूह निर्णय की गणना होने के बाद; प्लगइन निर्णय बदल सकते हैं (IP रेंज या साइट स्विच के अनुसार), बूलियन मान लौटाकर परिणाम ओवरराइड करें
- ट्रिगर पॉइंट:
  - `src/Gate.php`（filter）

### gate.groups

- प्रकार: filter
- पैरामीटर: groups, userId
- समय: `Gate::userGroups()` द्वारा डेटाबेस समूह पढ़ने के बाद और अनुमति तय करने से पहले; `groups` समूह नामों की सूची है (अनाम के लिए केवल `*`), प्लगइन बाहरी स्रोत के अनुसार समूह जोड़/हटा सकते हैं (एंटरप्राइज़ SSO मैपिंग, IP रेंज पहचान आदि), ऐरे लौटाने पर यह बदल जाती है; अवैध समूह नाम अनदेखे किए जाते हैं
- ट्रिगर पॉइंट:
  - `src/Gate.php`（filter）

### http.headers

- प्रकार: filter
- पैरामीटर: headers, kind
- समय: प्रतिक्रिया आउटपुट से पहले; `kind` `view` / `json` / `redirect` है। `नाम => मान` ऐरे लौटाएँ, मान फिर से ऐरे होने पर समान नाम वाले कई हेडर भेजे जाते हैं। केवल हेडर जोड़ें, स्थिति कोड न बदलें
- ट्रिगर पॉइंट:
  - `src/Response.php`（filter）

### login.methods

- प्रकार: filter
- पैरामीटर: methods
- समय: लॉगिन पृष्ठ पर लॉगिन विधियाँ तैयार करते समय; प्लगइन प्रविष्टियाँ लौटाकर अपनी लॉगिन विधि पंजीकृत करते हैं (id / label तैयार टेक्स्ट / url प्रवेश / logo वैकल्पिक / by प्लगइन प्रदर्शन नाम); लॉगिन पृष्ठ इसे अलग विकल्प के रूप में प्रस्तुत करता है, जिसे डिफ़ॉल्ट विधि बनाया जा सकता है
- ट्रिगर पॉइंट:
  - `src/LoginMethods.php`（filter）

### nomencode.cache.key

- प्रकार: filter
- पैरामीटर: key, text, context
- समय: NomenCode पार्स करने से पहले; कस्टम कैश कुंजी लौटाएँ, डिफ़ॉल्ट रूप से निर्देश तालिका और पाठ हैश से उत्पन्न होती है
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.cache.ttl

- प्रकार: filter
- पैरामीटर: ttl, context
- समय: NomenCode पार्स करने से पहले; कैश सेकंड लौटाएँ, 0 का मतलब इस बार कैश नहीं करना है। `context` कॉल करने वाले द्वारा भेजा गया संदर्भ है
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.directives

- प्रकार: filter
- पैरामीटर: directives
- समय: NomenCode निर्देश तालिका तैयार करते समय; `name => ['bare' => bool, 'strip' => bool]` या name सूची लौटाएँ, केवल पंजीकृत निर्देश ही पार्स किए जाएँगे
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.functions

- प्रकार: filter
- पैरामीटर: functions
- समय: NomenCode फ़ंक्शन तालिका तैयार करते समय; `name => callable` लौटाएँ, प्लगइन मूल `{name:arg|arg}` फ़ंक्शन जोड़ सकते हैं
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.link

- प्रकार: filter
- पैरामीटर: url, target, context
- समय: मूल आंतरिक लिंक `{link:目标}` पार्स करते समय; URL स्ट्रिंग लौटाएँ, null लौटाने का मतलब पार्स नहीं हुआ (लाल लिंक के रूप में प्रस्तुत होता है)
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.key

- प्रकार: filter
- पैरामीटर: key, target, context
- समय: आंतरिक लिंक पार्स कैश कुंजी; जब संदर्भ पार्स परिणाम को प्रभावित करता है तो उसे कुंजी में जोड़ें
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.ttl

- प्रकार: filter
- पैरामीटर: ttl, target, context
- समय: आंतरिक लिंक पार्स कैश; सेकंड लौटाएँ, 0 का मतलब इस बार कैश नहीं करना है
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.parse

- प्रकार: filter
- पैरामीटर: parsed, context
- समय: NomenCode पार्स पूरा होने या कैश हिट होने के बाद; `text` / `directives` संरचना लौटाएँ, परिणाम फिर से लिखा जा सकता है
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.render

- प्रकार: filter
- पैरामीटर: html, context
- समय: NomenCode को HTML में प्रस्तुत करने के बाद, लौटाने से पहले; पूरा परिणाम बदला जा सकता है
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.key

- प्रकार: filter
- पैरामीटर: key, text, context
- समय: NomenCode प्रस्तुति कैश कुंजी; जब संदर्भ आउटपुट को प्रभावित करता है तो उसे कुंजी में जोड़ें
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.ttl

- प्रकार: filter
- पैरामीटर: ttl, context
- समय: NomenCode प्रस्तुति कैश; सेकंड लौटाएँ, 0 का मतलब इस बार कैश नहीं करना है
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.tags

- प्रकार: filter
- पैरामीटर: tags
- समय: NomenCode टैग तालिका तैयार करते समय; `name => callable` लौटाएँ, प्लगइन मूल `{name}...{/name}` टैग जोड़ सकते हैं
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### nomencode.template

- प्रकार: filter
- पैरामीटर: template, name, context
- समय: `{{名称|参数}}` का विस्तार करते समय टेम्पलेट का पाठ लें; पैरामीटर टेम्पलेट नाम और संदर्भ हैं, स्ट्रिंग को पाठ स्रोत के रूप में लौटाएँ, null लौटाने का मतलब यह टेम्पलेट मौजूद नहीं है (मूल पाठ रखा जाता है)
- ट्रिगर पॉइंट:
  - `src/NomenCode/Templates.php`（filter）

### nomencode.template.signature

- प्रकार: filter
- पैरामीटर: signature
- समय: टेम्पलेट पाठ बदलने के बाद पुराने पार्स / प्रस्तुति कैश को अमान्य करें; ऐसी स्ट्रिंग लौटाएँ जो वर्तमान टेम्पलेट संस्करण को दर्शाती है
- ट्रिगर पॉइंट:
  - `src/NomenCode.php`（filter）

### pages.admin.editor.extras

- प्रकार: filter
- पैरामीटर: html, page
- समय: Pages प्लगइन के प्रशासनिक Markdown संपादक के नीचे, लौटाया गया मान ज्यों का त्यों आउटपुट होता है, संपादक में अतिरिक्त फ़ॉर्म खंड जोड़ने के लिए
- नोट: यह Pages प्लगइन का अपना हुक है, कोर इसे ट्रिगर नहीं करता; Pages सक्षम न होने पर यह हुक मौजूद नहीं होता।
- ट्रिगर पॉइंट: Pages प्लगइन की ओर से ट्रिगर होता है, स्रोत उसके अपने रिपॉज़िटरी में है

### pages.content.before_save

- प्रकार: filter
- पैरामीटर: data, existing, isNew
- समय: Pages प्लगइन डेटाबेस में लिखने से पहले, फ़ील्ड बदले जा सकते हैं
- ट्रिगर पॉइंट: Pages प्लगइन की ओर से ट्रिगर होता है, स्रोत उसके अपने रिपॉज़िटरी में है

### pages.content.deleted

- प्रकार: run
- पैरामीटर: pageId, page, userId
- समय: Pages प्लगइन हटाने से पहले
- ट्रिगर पॉइंट: Pages प्लगइन की ओर से ट्रिगर होता है, स्रोत उसके अपने रिपॉज़िटरी में है

### pages.content.saved

- प्रकार: run
- पैरामीटर: pageId, data, isNew, userId
- समय: Pages प्लगइन सहेजने के बाद
- ट्रिगर पॉइंट: Pages प्लगइन की ओर से ट्रिगर होता है, स्रोत उसके अपने रिपॉज़िटरी में है

### permissions.changed

- प्रकार: run
- पैरामीटर: event, context
- समय: अनुमति नियम / भूमिका लागू / कस्टम समूह / उपयोगकर्ता समूह संबद्धता का बदलाव डेटाबेस में सहेजे जाने के बाद; `event` `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups` है, `context` में संबंधित फ़ील्ड group, ability, allowed, label, user_id, actor_id आदि हैं; प्लगइन इसके आधार पर कैश साफ़ या बाहरी सिस्टम सिंक कर सकते हैं
- ट्रिगर पॉइंट:
  - `src/Permissions.php`（run，8 स्थान）

### plugin.disabled

- प्रकार: run
- पैरामीटर: slug, manifest
- समय: प्लगइन अक्षम होने और enabled सूची वापस लिखे जाने के बाद; डेटा और सेटिंग्स दोनों अभी भी मौजूद हैं
- ट्रिगर पॉइंट:
  - `src/PluginLifecycle.php`（run）

### plugin.enabled

- प्रकार: run
- पैरामीटर: slug, manifest, firstTime
- समय: प्लगइन सक्षम होने और enabled सूची वापस लिखे जाने के बाद; `firstTime` दर्शाता है कि यह पहली स्थापना है या नहीं
- ट्रिगर पॉइंट:
  - `src/PluginLifecycle.php`（run）

### plugin.installed

- प्रकार: run
- पैरामीटर: slug, manifest
- समय: प्लगइन पहली बार सक्षम होने और install कॉलबैक चलने के बाद (`plugins enable`; हर अनुरोध पर नहीं)
- ट्रिगर पॉइंट:
  - `src/PluginLifecycle.php`（run）

### plugin.settings.saved

- प्रकार: run
- पैरामीटर: slug, changed, before
- समय: प्लगइन सेटिंग्स सफलतापूर्वक लिखे जाने के बाद; `changed` में केवल वास्तव में बदली हुई कुंजियाँ हैं, `before` सहेजने से पहले का पूर्ण मान है
- ट्रिगर पॉइंट:
  - `src/PluginSettings.php`（run）

### plugin.uninstalled

- प्रकार: run
- पैरामीटर: slug, purge
- समय: प्लगइन अनइंस्टॉल होने के बाद; `purge` true होने का मतलब इस साइट की कॉन्फ़िगरेशन फ़ाइल हटा दी गई है
- ट्रिगर पॉइंट:
  - `src/PluginLifecycle.php`（run）

### plugin.upgraded

- प्रकार: run
- पैरामीटर: slug, from, to, manifest
- समय: प्लगइन का संस्करण बदलने और माइग्रेशन व upgrade कॉलबैक चलने के बाद (`plugins upgrade`)
- ट्रिगर पॉइंट:
  - `src/PluginLifecycle.php`（run）

### recovery.review.pre

- प्रकार: filter
- पैरामीटर: screen, context
- समय: व्यवस्थापक पुनर्प्राप्ति टिकट की समीक्षा करते समय (स्वीकृत / अस्वीकृत / लिंक पुनः भेजें) क्रिया निष्पादित करने से पहले; `context` में action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent होते हैं
- ट्रिगर पॉइंट:
  - `controllers/AdminController.php`（filter）

### recovery.submit.pre

- प्रकार: filter
- पैरामीटर: screen, context
- समय: पुनर्प्राप्ति अपील डेटाबेस में लिखने और सूचना भेजने से पहले; `context` में user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent होते हैं। block अपील पृष्ठ पर वापस जाता है और भरे गए मान रखे जाते हैं
- ट्रिगर पॉइंट:
  - `controllers/RecoveryController.php`（filter）

### response.html

- प्रकार: filter
- पैरामीटर: html, layout
- समय: पृष्ठ लेआउट प्रस्तुत होने और `Url::filterHtml` के बाद, आउटपुट से पहले; विश्लेषण स्क्रिप्ट इंजेक्ट करने, पूरी साइट के लिंक बदलने जैसे पूरे पृष्ठ के प्रसंस्करण के लिए उपयुक्त
- ट्रिगर पॉइंट:
  - `src/Response.php`（filter）

### response.json

- प्रकार: filter
- पैरामीटर: data, status, context
- समय: `Response::json()` द्वारा एन्कोड कर आउटपुट करने से पहले; Response से जाने वाले सभी JSON एंडपॉइंट (जिनमें /api/app/*, एडमिन एंडपॉइंट, अपलोड प्रतिक्रिया, सत्यापन कोड शामिल) यहाँ से गुज़रते हैं। `context` method / path / ajax है; non-null लौटाने पर प्रतिक्रिया डेटा बदल जाता है, स्थिति कोड यहाँ नहीं बदलता
- ट्रिगर पॉइंट:
  - `src/Response.php`（filter）

### response.minify

- प्रकार: filter
- पैरामीटर: enabled, layout
- समय: पृष्ठ HTML आउटपुट से पहले; false लौटाने पर टैगों के बीच रिक्त स्थान और इंडेंटेशन का संपीड़न छोड़ दिया जाता है, `pre` / `textarea` / `script` / `style` में सामग्री प्रभावित नहीं होती
- ट्रिगर पॉइंट:
  - `src/Response.php`（filter）

### response.redirect

- प्रकार: filter
- पैरामीटर: url, status, context
- समय: `Response::redirect()` द्वारा Location हेडर भेजने से पहले; `url` पहले ही `Url::to()` से गुज़र चुका है, `context` method / path / ajax है। non-empty स्ट्रिंग लौटाने पर अंतिम रीडायरेक्ट पता बदल जाता है
- ट्रिगर पॉइंट:
  - `src/Response.php`（filter）

### robots.txt

- प्रकार: filter
- पैरामीटर: body
- समय: `/robots.txt` आउटपुट से पहले; पूर्ण पाठ लौटाएँ
- ट्रिगर पॉइंट:
  - `public/index.php`（filter）

### schedule.budget

- प्रकार: filter
- पैरामीटर: budget
- समय: `schedule run` शुरू करते समय; इस हार्टबीट में उपयोग करने की अनुमति वाले सेकंड लौटाएँ, न्यूनतम 5 सेकंड
- ट्रिगर पॉइंट:
  - `src/Schedule.php`（filter）

### schedule.enqueued

- प्रकार: run
- पैरामीटर: id, payload, dueAt, rowId
- समय: `Schedule::soon()` द्वारा कार्य कतार तालिका में लिखे जाने के बाद; `rowId` कतार पंक्ति id है
- ट्रिगर पॉइंट:
  - `src/Schedule.php`（run）

### schedule.handlers

- प्रकार: filter
- पैरामीटर: handlers
- समय: एक बार के कतार कार्य निष्पादित करने से पहले; `id => callable(payload)` लौटाएँ, केवल पंजीकृत कार्य ही `Schedule::soon()` से अगले मिनट के लिए निर्धारित किए जा सकते हैं
- ट्रिगर पॉइंट:
  - `src/Schedule.php`（filter）

### schedule.run.after

- प्रकार: run
- पैरामीटर: lines
- समय: `schedule run` समाप्त होने पर; `lines` इस बार प्रिंट की जाने वाली लॉग पंक्तियाँ हैं
- ट्रिगर पॉइंट:
  - `src/Schedule.php`（run）

### schedule.run.before

- प्रकार: run
- पैरामीटर: budget
- समय: `schedule run` शुरू करने और कोई कार्य निष्पादित करने से पहले; `budget` इस बार का समय बजट है
- ट्रिगर पॉइंट:
  - `src/Schedule.php`（run）

### schedule.task.after

- प्रकार: run
- पैरामीटर: id, source, status, error, seconds
- समय: सामान्य या कतार कार्य निष्पादित होने के बाद; `status` `ok` / `skipped` / `error` है
- ट्रिगर पॉइंट:
  - `src/Schedule.php`（run，2 स्थानों पर）

### schedule.task.before

- प्रकार: run
- पैरामीटर: id, source, payload
- समय: सामान्य या कतार कार्य निष्पादित करने से पहले; `source` `task` / `queue` है, false लौटाने पर यह कार्य छोड़ दिया जाता है
- ट्रिगर पॉइंट:
  - `src/Schedule.php`（run，2 स्थानों पर）

### schedule.tasks

- प्रकार: filter
- पैरामीटर: tasks
- समय: अनुसूचित कार्य सूची तैयार करते समय (`schedule run`, प्रशासनिक सेटिंग पृष्ठ); प्रविष्टियाँ लौटाकर प्लगइन अपने कार्य पंजीकृत करते हैं, id `slug.name` होती है, अंतराल `every` (सेकंड) या `daily_at` (HH:MM) में लिखा जाता है, `run` कॉलबैक है
- ट्रिगर पॉइंट:
  - `src/Schedule.php`（filter）

### site.settings.get

- प्रकार: filter
- पैरामीटर: value, key, default
- समय: `Settings::get()` द्वारा एकल साइट सेटिंग पढ़ते समय; `value` डेटाबेस मान या डिफ़ॉल्ट मान है, `key` सेटिंग का नाम है, `default` पास किया गया डिफ़ॉल्ट मान है; non-null लौटाने पर परिणाम बदल जाता है
- ट्रिगर पॉइंट:
  - `src/Settings.php`（filter）

### sitemap.xml

- प्रकार: filter
- पैरामीटर: xml
- समय: `/sitemap.xml` आउटपुट से पहले; पूर्ण XML लौटाएँ
- ट्रिगर पॉइंट:
  - `public/index.php`（filter）

### sudo.commands

- प्रकार: filter
- पैरामीटर: commands, actorId
- समय: sudo टर्मिनल कमांड तालिका तैयार करते समय (प्रशासनिक टर्मिनल, `php bin/nomen sudo`); "कमांड नाम => तालिका प्रविष्टि" लौटाकर अपने कमांड जोड़ें, प्रविष्टि का `run` `(Commander $shell, array $args, array $flags)` है, `actorId` वर्तमान खाता है
- ट्रिगर पॉइंट:
  - `src/Sudo/Commands.php`（filter）

### update.completed

- प्रकार: run
- पैरामीटर: from, to, info
- समय: स्वचालित अद्यतन सफल होने के बाद पहला सामान्य साइट अनुरोध (प्लगइन नए कोड के साथ शुरू हो चुके हैं); अद्यतन प्रक्रिया के दौरान ट्रिगर नहीं होता, एक अद्यतन में केवल एक बार ट्रिगर होता है
- ट्रिगर पॉइंट:
  - `src/AutoUpdate.php`（run）

### update.preflight

- प्रकार: filter
- पैरामीटर: reason, offer, current
- समय: स्वचालित अद्यतन पैकेज डाउनलोड और सत्यापित करने के बाद, फ़ाइलें ओवरराइड करने से पहले; गैर-खाली स्ट्रिंग लौटाने पर यह अद्यतन रोक दिया जाता है (इस समय प्लगइन अभी भी पुराने कोड पर हैं, फ़ाइलें और डेटाबेस दोनों अक्षुण्ण हैं, रोकना सुरक्षित है)
- ट्रिगर पॉइंट:
  - `src/AutoUpdate.php`（filter）

### upload.allowed_mimes

- प्रकार: filter
- पैरामीटर: mimes, kind, context
- समय: अपलोड में वास्तविक MIME जाँचने से पहले (अवतार kind=avatars, ऐप / लॉगिन आइकन kind=develops, रिकवरी अटैचमेंट kind=recovery); अनुमत MIME का ऐरे लौटाएँ; खाली ऐरे या ऐरे न होने पर डिफ़ॉल्ट माना जाता है
- ट्रिगर पॉइंट:
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### upload.max_bytes

- प्रकार: filter
- पैरामीटर: bytes, kind, context
- समय: अपलोड फ़ाइल आकार की ऊपरी सीमा जाँचने से पहले; `bytes` डिफ़ॉल्ट / कॉन्फ़िगर सीमा है (अवतार और आइकन 2MB, रिकवरी अटैचमेंट `config/recovery.php` से पढ़े जाते हैं); सकारात्मक पूर्णांक लौटाने पर यह ओवरराइड होती है; 0 या गैर-संख्या डिफ़ॉल्ट मानी जाती है
- ट्रिगर पॉइंट:
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### view.data

- प्रकार: filter
- पैरामीटर: data, template, layout
- समय: `Response::view()` द्वारा टेम्पलेट रेंडर करने से पहले; `data` टेम्पलेट चरों का ऐरे है, इसमें जोड़/हटा/बदल सकते हैं; लौटाया गया मान ऐरे न हो तो मूल डेटा से रेंडर होता है
- ट्रिगर पॉइंट:
  - `src/Response.php`（filter）
