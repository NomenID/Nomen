# হুকসমূহ: বিষয়বস্তু ও সাইট API

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি হয়; কোড পরিবর্তনের পর পুনরায় তৈরি করুন; হাতে সম্পাদনা করলে তা মুছে যাবে।
>
> উৎস: `docs-internal/docmeta/hooks.json` এবং কোডের `Hooks::filter` / `Hooks::emit` কল পয়েন্ট

## এই গোষ্ঠীর হুকসমূহ

| হুক | ধরন | প্যারামিটার | সময় |
|---|---|---|---|
| `activity.levels` | filter | levels | কার্যকলাপের লগ লেখা / দেখানোর আগে; প্লাগইন «অ্যাকশনের নাম => white\|blue\|amber\|red» ফরম্যাটে নিজের রঙ যোগ করে |
| `api.request` | filter | params | `/nomen-api`-এর প্যারামিটার (`$_GET` + `$_POST`) মার্জ ও টাইপ ফিল্টারের পর, format / action যাচাইয়ের আগে; প্যারামিটার বদলানো যায় বা অ্যাকশন অনুযায়ী আলাদা করা যায় |
| `api.response` | filter | data | `/nomen-api`-এর স্বাভাবিক রেসপন্স JSON-এ এনকোড করার আগে; ত্রুটির রেসপন্স (`api.error`) এখানে আসে না |
| `api.siteinfo` | filter | info, siprops, params | `/nomen-api`-এর siteinfo একত্র হওয়ার পর |
| `app.shell.props` | filter | props, userId, page | অ্যাপ এলাকার SPA শেল সম্পূর্ণ props (viewer / brand / footerHtml / csrf / locales / page) জোড়া লাগানোর পরে; `/api/app/*` ও প্রথম পর্দা একসাথে ব্যবহার করে, `page` হলো বর্তমান পাতার page / data অ্যারে। null নয় এমন কিছু ফেরত দিলে পুরো props বদলে যায় |
| `asset.base_url` | filter | base, kind, config | যখন `Assets::url()` একটি রিসোর্স প্রকারের বেস নির্ধারণ করে; `base` হলো `config/assets.php` ও `asset.kinds` থেকে হিসাব করা প্রিফিক্স (খালি স্ট্রিং = সাইট-সাপেক্ষ পথ), `config` হলো লোড করা কনফিগ অ্যারে। বেস ওভাররাইড করতে non-null ফেরত দিন |
| `asset.deleted` | run | kind, file, context | স্থানীয় পুরোনো ফাইল সত্যিই ডিলিট হওয়ার পরে; বর্তমানে অ্যাভাটার বদলানোর সময় ট্রিগার হয়, `context`-এ user_id থাকে |
| `asset.kinds` | filter | kinds | আপলোড করা রিসোর্স প্রকারের তালিকা পড়ার সময়; `kinds` প্রকার => সাইটের ডিফল্ট প্রিফিক্স ম্যাপ করে (ডিফল্ট avatars / develops / recovery); প্লাগইন প্রকার যোগ বা প্রিফিক্স পরিবর্তন করতে পারে |
| `asset.stored` | run | kind, file, context | আপলোড করা ফাইল লেখার পরে; `file` `/assets/<kind>/`-এর সাপেক্ষে (পুনরুদ্ধার সংযুক্তি `অনুরোধ আইডি/ফাইলের নাম` ব্যবহার করে), `context`-এ উৎস তথ্য থাকে (অ্যাভাটারে user_id / previous; সংযুক্তিতে request_id / name) |
| `asset.url` | filter | url, kind, path, context | আপলোড করা রিসোর্সের URL তৈরি করার সময় (অ্যাভাটার, অ্যাপ / সাইন-ইন আইকন, অ্যাকাউন্ট পুনরুদ্ধারের সংযুক্তি); `url` হলো জোড়া দেওয়া চূড়ান্ত ঠিকানা, `kind` হলো `avatars` / `develops` / `recovery`, `path` হলো `/assets/<kind>/`-এর সাপেক্ষ পথ, `context`-এ `base` (বাহ্যিক প্রিফিক্স, খালি স্ট্রিং = সাইট-সাপেক্ষ) থাকে। চূড়ান্ত URL প্রতিস্থাপন করতে non-null ফেরত দিন |
| `bot.action` | filter | actions | এই সাইটের BotKey অ্যাকশন তালিকা একত্র হওয়ার পর; প্লাগইন অ্যাকশন নিবন্ধন, প্রতিস্থাপন বা সরাতে পারে |
| `bot.action.approval` | filter | needs, action, key, input | কোনো অ্যাকশনের অনুমোদন প্রয়োজন কি না তা ঠিক করার আগে; true ফেরত দিলে অনুমোদন বাধ্যতামূলক, false দিলে সরাসরি চলে (destructive অ্যাকশনও সরাসরি চলে) |
| `bot.approval.decide` | run | approval, approved | ব্যবহারকারী কোনো BotKey অনুমোদনের অনুরোধ গ্রহণ বা প্রত্যাখ্যান করার পর |
| `bot.approval.ttl` | filter | seconds, key, scope, action | অনুমোদন ইভেন্ট তৈরি করার সময়; মেয়াদ সামঞ্জস্য করা যায়, কোর 60–3600 সেকেন্ডের মধ্যে সীমাবদ্ধ রাখে |
| `bot.clients` | filter | clients | «OAuth ক্লায়েন্ট → ইস্যুযোগ্য প্ল্যাটফর্ম» ম্যাপিং পড়ার সময়; প্লাগইন সাইটের কনফিগারেশন না বদলে নিজের ক্লায়েন্ট যোগ করতে পারে |
| `bot.event` | run | event | BotKey ইভেন্ট লেখার পরে; `event` হলো কাঁচা অ্যারে (মূল কী ছাড়া) |
| `bot.key.create` | filter | plan, user, clientId | BotKey তৈরি করার আগে; `plan`-এ name / platforms / expires_at / full_access থাকে, প্লাগইন কঠোর করতে বা এক্সেপশন ছুড়ে প্রত্যাখ্যান করতে পারে, পরিবর্তনের পরও কোর আবার যাচাই করবে |
| `bot.key.created` | run | key, user | BotKey ডেটাবেসে লেখার পরে; `key` হলো ডেটাবেস সারি (মূল কী ছাড়া), প্লাগইন এই ধাপে নোটিফিকেশন বা সিঙ্ক করতে পারে |
| `bot.key.deleted` | run | key, userId | প্রত্যাহার করা / মেয়াদোত্তীর্ণ BotKey মুছে ফেলার পরে; কার্যকলাপের লগ ও অনুমোদনের রেকর্ড রয়ে যায় |
| `bot.key.revoked` | run | key | BotKey প্রত্যাহার করার পরে |
| `bot.key.updated` | run | key, before, userId | BotKey-এর নাম / প্ল্যাটফর্ম / অনুমতি পরিবর্তনের পরে; `before` হলো পরিবর্তনের আগের publicRow |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | কোনো রিসোর্সে কী কাজ করতে পারে কি না যাচাই করার সময়; sites ছাড়া অন্য রিসোর্স ধরন (প্রজেক্ট / রিপোজিটরি / চ্যানেল) এই এক্সটেনশন দিয়ে পরিচালিত হয় |
| `bot.resources` | filter | items, audience, user, meta | ইস্যু পেজে কোনো প্ল্যাটফর্মের রিসোর্স তালিকা একত্র করার সময়; অ্যারে (ফাঁকা হতে পারে) ফেরত দিলে প্লাগইন দায়িত্ব নেয়, null ফেরত দিলে সাইট কনফিগারেশনের provider ব্যবহার হয় |
| `bot.scopes` | filter | audiences | BotKey-এর audience / scope ডিরেক্টরি একত্র হওয়ার পর; প্লাগইন ইকোসিস্টেম সাইটের scope যোগ করতে বা label / risk বদলাতে পারে |
| `bot.verify` | filter | result, key, client | রিসোর্স সাইটের BotKey যাচাইয়ের রেসপন্স একত্র হওয়ার পর, ফেরত দেওয়ার আগে; প্লাগইন রায় বদলাতে পারে (IP রেঞ্জ, ঝুঁকির মাত্রা) |
| `brand.data` | filter | data | `Brand::all()` প্রথমবার `config/brand.php` লোড করার পরে; `data` হলো সম্পূর্ণ ব্র্যান্ড কনফিগ অ্যারে, অ্যারে ফেরত দিলে বদলে যায়; একবারই ফিল্টার করে ক্যাশে রাখা হয় |
| `error.page` | filter | html, code, message, id | স্বতন্ত্র ত্রুটি পাতা HTML তৈরি করার পরে, আউটপুট দেওয়ার আগে (`ErrorPage::show()` / ধরা না পড়া এক্সসেপশন / মারাত্মক ত্রুটি); 5xx-এ নন-ডিবাগ মোডে `id` থাকে। স্ট্রিং ফেরত দিলে পুরো পাতার HTML বদলে যায় |
| `gate.check` | filter | allowed, ability, userId, context | `Gate::userCan()` গ্রুপের রায় হিসাব করার পরে; প্লাগইন রায় বদলাতে পারে (IP রেঞ্জ বা সাইটের সুইচ অনুযায়ী), বুলিয়ান ফেরত দিলে ফলাফল ওভাররাইড হয় |
| `gate.groups` | filter | groups, userId | `Gate::userGroups()` ডেটাবেসের গ্রুপ পড়ার পরে, অনুমতির রায়ের আগে; `groups` হলো গ্রুপ নামের তালিকা (বেনামির শুধু `*`), প্লাগইন বাহ্যিক উৎস অনুযায়ী গ্রুপ যোগ/বাদ দিতে পারে (এন্টারপ্রাইজ SSO ম্যাপিং, IP পরিসরের পরিচয় ইত্যাদি), অ্যারে ফেরত দিলে বদলে যায়; অবৈধ গ্রুপ নাম উপেক্ষা হয় |
| `http.headers` | filter | headers, kind | রেসপন্স আউটপুটের আগে; `kind` হলো `view` / `json` / `redirect`। `名称 => 值` অ্যারে ফেরত দিন, মান আবার অ্যারে হলে একই নামের একাধিক হেডার পাঠানো হয়। শুধু হেডার যোগ করুন, স্ট্যাটাস কোড বদলাবেন না |
| `login.methods` | filter | methods | লগইন পেজে লগইন পদ্ধতি একত্র করার সময়; প্লাগইন এন্ট্রি ফেরত দিয়ে নিজের লগইন পদ্ধতি নিবন্ধন করে (id / label তৈরি টেক্সট / url এন্ট্রি পয়েন্ট / logo ঐচ্ছিক / by প্লাগইনের প্রদর্শন নাম), লগইন পেজে আলাদা অপশন হিসেবে রেন্ডার হয় এবং ডিফল্ট পদ্ধতি করা যায় |
| `nomencode.cache.key` | filter | key, text, context | NomenCode পার্স করার আগে; কাস্টম ক্যাশে কী ফেরত দিন, ডিফল্টে ডিরেক্টিভ টেবিল ও টেক্সটের হ্যাশ থেকে তৈরি হয় |
| `nomencode.cache.ttl` | filter | ttl, context | NomenCode পার্স করার আগে; ক্যাশে সেকেন্ড ফেরত দিন, 0 মানে এবার ক্যাশে হবে না। `context` হলো কলারের পাঠানো কনটেক্সট |
| `nomencode.directives` | filter | directives | NomenCode ডিরেক্টিভ টেবিল একত্র করার সময়; `name => ['bare' => bool, 'strip' => bool]` বা name তালিকা ফেরত দিন, নিবন্ধিত ডিরেক্টিভই কেবল পার্স হবে |
| `nomencode.functions` | filter | functions | NomenCode ফাংশন টেবিল একত্র করার সময়; `name => callable` ফেরত দিন, প্লাগইন নেটিভ `{name:arg\|arg}` ফাংশন যোগ করতে পারে |
| `nomencode.link` | filter | url, target, context | নেটিভ অভ্যন্তরীণ লিংক `{link:目标}` পার্স করার সময়; URL স্ট্রিং ফেরত দিন, null ফেরত দিলে পার্স হয়নি বোঝায় (লাল লিংক হিসেবে রেন্ডার হয়) |
| `nomencode.link.cache.key` | filter | key, target, context | অভ্যন্তরীণ লিংক পার্সের ক্যাশে কী; কনটেক্সট পার্সের ফলাফলে প্রভাব ফেললে তা কী-তে যোগ করুন |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | অভ্যন্তরীণ লিংক পার্স ক্যাশে; সেকেন্ড ফেরত দিন, 0 মানে এবার ক্যাশে হবে না |
| `nomencode.parse` | filter | parsed, context | NomenCode পার্স শেষ বা ক্যাশে হিট হওয়ার পরে; `text` / `directives` স্ট্রাকচার ফেরত দিন, ফলাফল বদলানো যায় |
| `nomencode.render` | filter | html, context | NomenCode HTML-এ রেন্ডার হওয়ার পরে, ফেরত দেওয়ার আগে; পুরো ফলাফল বদলানো যায় |
| `nomencode.render.cache.key` | filter | key, text, context | NomenCode রেন্ডার ক্যাশে কী; কনটেক্সট আউটপুটে প্রভাব ফেললে তা কী-তে যোগ করুন |
| `nomencode.render.cache.ttl` | filter | ttl, context | NomenCode রেন্ডার ক্যাশে; সেকেন্ড ফেরত দিন, 0 মানে এবার ক্যাশে হবে না |
| `nomencode.tags` | filter | tags | NomenCode ট্যাগ টেবিল একত্র করার সময়; `name => callable` ফেরত দিন, প্লাগইন নেটিভ `{name}...{/name}` ট্যাগ যোগ করতে পারে |
| `nomencode.template` | filter | template, name, context | `{{名称\|参数}}` সম্প্রসারণের সময় টেমপ্লেটের বডি নেওয়া হয়; প্যারামিটার হলো টেমপ্লেটের নাম ও কনটেক্সট, স্ট্রিং ফেরত দিলে তা বডির উৎস, null ফেরত দিলে টেমপ্লেট নেই বোঝায় (মূল টেক্সট থাকে) |
| `nomencode.template.signature` | filter | signature | টেমপ্লেটের বডি বদলালে পুরনো পার্স / রেন্ডার ক্যাশে অবৈধ হয়; বর্তমান টেমপ্লেট সংস্করণের প্রতিনিধিত্বকারী স্ট্রিং ফেরত দিন |
| `pages.admin.editor.extras` | filter | html, page | Pages প্লাগইনের অ্যাডমিন প্যানেলের Markdown এডিটরের নিচে, ফেরত দেওয়া মান হুবহু আউটপুট হয়, এডিটরে অতিরিক্ত ফর্ম খণ্ড যোগ করতে ব্যবহৃত হয় |
| `pages.content.before_save` | filter | data, existing, isNew | Pages প্লাগইন ডেটাবেসে লেখার আগে; ফিল্ড বদলানো যায় |
| `pages.content.deleted` | run | pageId, page, userId | Pages প্লাগইন মুছে ফেলার আগে |
| `pages.content.saved` | run | pageId, data, isNew, userId | Pages প্লাগইন সেভ করার পরে |
| `permissions.changed` | run | event, context | অনুমতি নিয়ম / ভূমিকা প্রয়োগ / কাস্টম গ্রুপ / ব্যবহারকারীর সদস্যপদ পরিবর্তন ডেটাবেসে লেখার পরে; `event` হলো `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, আর `context`-এ group, ability, allowed, label, user_id, actor_id প্রভৃতি সংশ্লিষ্ট ফিল্ড থাকে; প্লাগইন এর ভিত্তিতে ক্যাশ পরিষ্কার বা বাহ্যিক সিস্টেমের সাথে সিঙ্ক করতে পারে |
| `plugin.disabled` | run | slug, manifest | প্লাগইন নিষ্ক্রিয় হওয়া শেষে, enabled তালিকা ফেরত লেখার পরে; ডেটা ও সেটিংস এখনও আছে |
| `plugin.enabled` | run | slug, manifest, firstTime | প্লাগইন সক্রিয় হওয়া শেষে, enabled তালিকা ফেরত লেখার পরে; `firstTime` বোঝায় এটি প্রথম ইনস্টল কি না |
| `plugin.installed` | run | slug, manifest | প্লাগইন প্রথমবার সক্রিয় হওয়ার পর এবং install কলব্যাক চালানোর পরে (`plugins enable`; প্রতি রিকোয়েস্টে নয়) |
| `plugin.settings.saved` | run | slug, changed, before | প্লাগইন সেটিংস সফলভাবে লেখার পরে; `changed`-এ কেবল সত্যিই বদলানো কীগুলো থাকে, `before` হলো সেভের আগের পূর্ণ মান |
| `plugin.uninstalled` | run | slug, purge | প্লাগইন আনইনস্টল করার পরে; `purge` true হলে বোঝায় এই সাইটের কনফিগারেশন ফাইল মুছে ফেলা হয়েছে |
| `plugin.upgraded` | run | slug, from, to, manifest | প্লাগইনের সংস্করণ নম্বর বদল, মাইগ্রেশন ও upgrade কলব্যাক চালানোর পরে (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | অ্যাডমিন পুনরুদ্ধারের টিকিট পর্যালোচনা করার সময় (অনুমোদন / প্রত্যাখ্যান / লিংক আবার পাঠানো) অ্যাকশন চালানোর আগে; `context`-এ action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent থাকে |
| `recovery.submit.pre` | filter | screen, context | পুনরুদ্ধারের আবেদন ডেটাবেসে লেখা ও নোটিফিকেশন পাঠানোর আগে; `context`-এ user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent থাকে। block করলে আবেদন পৃষ্ঠায় ফিরে যায় এবং ভরা তথ্য থাকে |
| `response.html` | filter | html, layout | পেজ লেআউট রেন্ডার শেষে, `Url::filterHtml`-এর পরে, আউটপুটের আগে; অ্যানালিটিক্স স্ক্রিপ্ট ইনজেক্ট বা সাইটব্যাপী লিংক বদলানোর মতো পুরো পেজের কাজের জন্য উপযুক্ত |
| `response.json` | filter | data, status, context | `Response::json()` এনকোড করে আউটপুট দেওয়ার আগে; Response দিয়ে যাওয়া সব JSON API (/api/app/*, অ্যাডমিন API, আপলোড প্রতিক্রিয়া, ক্যাপচা) এখান দিয়ে যায়। `context` হলো method / path / ajax; null নয় এমন কিছু ফেরত দিলে প্রতিক্রিয়ার ডেটা বদলে যায়, স্ট্যাটাস কোড এখানে বদলায় না |
| `response.minify` | filter | enabled, layout | পেজের HTML আউটপুটের আগে; false ফেরত দিলে ট্যাগের মধ্যে হোয়াইটস্পেস ও ইন্ডেন্টেশন কমানো বাদ যায়, `pre` / `textarea` / `script` / `style`-এর ভেতরের বিষয়বস্তুতে প্রভাব পড়ে না |
| `response.redirect` | filter | url, status, context | `Response::redirect()` Location হেডার পাঠানোর আগে; `url` ইতিমধ্যে `Url::to()` পার হয়েছে, `context` হলো method / path / ajax। খালি নয় এমন স্ট্রিং ফেরত দিলে চূড়ান্ত রিডাইরেক্ট ঠিকানা বদলে যায় |
| `robots.txt` | filter | body | `/robots.txt` আউটপুটের আগে; সম্পূর্ণ বডি ফেরত দিন |
| `schedule.budget` | filter | budget | `schedule run` শুরু হলে; এই হার্টবিটের জন্য অনুমোদিত সেকেন্ড ফেরত দিন, সর্বনিম্ন 5 সেকেন্ড |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | `Schedule::soon()` কাজটি কিউ টেবিলে লেখার পরে; `rowId` হলো কিউ সারির আইডি |
| `schedule.handlers` | filter | handlers | একবারের কিউ টাস্ক চালানোর আগে; `id => callable(payload)` ফেরত দিন, শুধু নিবন্ধিত কাজই `Schedule::soon()` দিয়ে পরের মিনিটে নির্ধারণ করা যায় |
| `schedule.run.after` | run | lines | `schedule run` শেষ হলে; `lines` হলো এবার প্রিন্ট করার লগ লাইন |
| `schedule.run.before` | run | budget | `schedule run` শুরু হলে, কোনো কাজ চালানোর আগে; `budget` হলো এবারের সময় বাজেট |
| `schedule.task.after` | run | id, source, status, error, seconds | সাধারণ কাজ বা কিউ টাস্ক চালানোর পরে; `status` হলো `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | সাধারণ কাজ বা কিউ টাস্ক চালানোর আগে; `source` হলো `task` / `queue`, false ফেরত দিলে এই কাজটি বাদ যায় |
| `schedule.tasks` | filter | tasks | নির্ধারিত কাজের তালিকা একত্র করার সময় (`schedule run`, অ্যাডমিন সেটিংস পেজ); এন্ট্রি ফেরত দিয়ে প্লাগইনের নিজের কাজ নিবন্ধন করুন, id হবে `slug.name`, ব্যবধান `every` (সেকেন্ড) বা `daily_at` (HH:MM) আকারে, `run` হলো কলব্যাক |
| `site.settings.get` | filter | value, key, default | `Settings::get()` একটি সাইট সেটিং পড়ার সময়; `value` হলো ডেটাবেসের মান বা ডিফল্ট, `key` হলো সেটিংয়ের নাম, `default` হলো দেওয়া ডিফল্ট; null নয় এমন কিছু ফেরত দিলে ফল বদলে যায় |
| `sitemap.xml` | filter | xml | `/sitemap.xml` আউটপুটের আগে; সম্পূর্ণ XML ফেরত দিন |
| `sudo.commands` | filter | commands, actorId | sudo টার্মিনালের কমান্ড টেবিল একত্র করার সময় (অ্যাডমিন টার্মিনাল, `php bin/nomen sudo`); «কমান্ডের নাম => এন্ট্রি» ফেরত দিয়ে নিজের কমান্ড যোগ করুন, এন্ট্রির `run` হলো `(Commander $shell, array $args, array $flags)`, `actorId` হলো বর্তমান অ্যাকাউন্ট |
| `update.completed` | run | from, to, info | স্বয়ংক্রিয় আপডেট সফল হওয়ার পর সাইটের প্রথম সাধারণ রিকোয়েস্টে (প্লাগইন নতুন কোডে চালু হয়েছে); আপডেট প্রক্রিয়ার ভেতরে ট্রিগার হয় না, প্রতিটি আপডেটে একবারই ট্রিগার হয় |
| `update.preflight` | filter | reason, offer, current | স্বয়ংক্রিয় আপডেট প্যাকেজ ডাউনলোড ও যাচাই করার পরে, ফাইল প্রতিস্থাপনের আগে; খালি নয় এমন স্ট্রিং ফেরত দিলে এই আপডেট আটকে যায় (তখন প্লাগইন এখনও পুরনো কোডে, ফাইল ও ডেটাবেস অক্ষত, আটকানো নিরাপদ) |
| `upload.allowed_mimes` | filter | mimes, kind, context | আপলোড আসল MIME যাচাই করার আগে (অ্যাভাটার kind=avatars, অ্যাপ / লগইন আইকন kind=develops, পুনরুদ্ধার সংযুক্তি kind=recovery); অনুমোদিত MIME-এর অ্যারে ফেরত দিন; খালি অ্যারে বা অ্যারে নয় এমন মান ডিফল্ট হিসেবে ধরা হয় |
| `upload.max_bytes` | filter | bytes, kind, context | আপলোড ফাইলের আকার সীমা যাচাইয়ের আগে; `bytes` হলো ডিফল্ট / কনফিগ সীমা (অ্যাভাটার ও আইকন 2MB, পুনরুদ্ধার সংযুক্তি `config/recovery.php` পড়ে), ধনাত্মক পূর্ণসংখ্যা ফেরত দিলে তা বদলে যায়; 0 বা সংখ্যা নয় এমন মান ডিফল্ট হিসেবে ধরা হয় |
| `view.data` | filter | data, template, layout | `Response::view()` টেমপ্লেট রেন্ডার করার আগে; `data` হলো টেমপ্লেট ভেরিয়েবলের অ্যারে, যোগ-বাদ-পরিবর্তন করা যায়; ফেরত মান অ্যারে না হলে মূল ডেটা নিয়েই রেন্ডার হয় |

## ট্রিগার পয়েন্টসমূহ

### activity.levels

- ধরন: filter
- প্যারামিটার: levels
- সময়: কার্যকলাপের লগ লেখা / দেখানোর আগে; প্লাগইন «অ্যাকশনের নাম => white|blue|amber|red» ফরম্যাটে নিজের রঙ যোগ করে
- ট্রিগার পয়েন্ট:
  - `src/ActivityLog.php`（filter）

### api.request

- ধরন: filter
- প্যারামিটার: params
- সময়: `/nomen-api`-এর প্যারামিটার (`$_GET` + `$_POST`) মার্জ ও টাইপ ফিল্টারের পর, format / action যাচাইয়ের আগে; প্যারামিটার বদলানো যায় বা অ্যাকশন অনুযায়ী আলাদা করা যায়
- ট্রিগার পয়েন্ট:
  - `src/Api.php`（filter）

### api.response

- ধরন: filter
- প্যারামিটার: data
- সময়: `/nomen-api`-এর স্বাভাবিক রেসপন্স JSON-এ এনকোড করার আগে; ত্রুটির রেসপন্স (`api.error`) এখানে আসে না
- ট্রিগার পয়েন্ট:
  - `src/Api.php`（filter）

### api.siteinfo

- ধরন: filter
- প্যারামিটার: info, siprops, params
- সময়: `/nomen-api`-এর siteinfo একত্র হওয়ার পর
- ট্রিগার পয়েন্ট:
  - `src/Api/Core.php`（filter）

### app.shell.props

- ধরন: filter
- প্যারামিটার: props, userId, page
- সময়: অ্যাপ এলাকার SPA শেল সম্পূর্ণ props (viewer / brand / footerHtml / csrf / locales / page) জোড়া লাগানোর পরে; `/api/app/*` ও প্রথম পর্দা একসাথে ব্যবহার করে, `page` হলো বর্তমান পাতার page / data অ্যারে। null নয় এমন কিছু ফেরত দিলে পুরো props বদলে যায়
- ট্রিগার পয়েন্ট:
  - `src/AppData.php`（filter）

### asset.base_url

- ধরন: filter
- প্যারামিটার: base, kind, config
- সময়: যখন `Assets::url()` একটি রিসোর্স প্রকারের বেস নির্ধারণ করে; `base` হলো `config/assets.php` ও `asset.kinds` থেকে হিসাব করা প্রিফিক্স (খালি স্ট্রিং = সাইট-সাপেক্ষ পথ), `config` হলো লোড করা কনফিগ অ্যারে। বেস ওভাররাইড করতে non-null ফেরত দিন
- ট্রিগার পয়েন্ট:
  - `src/Assets.php`（filter）

### asset.deleted

- ধরন: run
- প্যারামিটার: kind, file, context
- সময়: স্থানীয় পুরোনো ফাইল সত্যিই ডিলিট হওয়ার পরে; বর্তমানে অ্যাভাটার বদলানোর সময় ট্রিগার হয়, `context`-এ user_id থাকে
- ট্রিগার পয়েন্ট:
  - `src/Assets.php`（run）

### asset.kinds

- ধরন: filter
- প্যারামিটার: kinds
- সময়: আপলোড করা রিসোর্স প্রকারের তালিকা পড়ার সময়; `kinds` প্রকার => সাইটের ডিফল্ট প্রিফিক্স ম্যাপ করে (ডিফল্ট avatars / develops / recovery); প্লাগইন প্রকার যোগ বা প্রিফিক্স পরিবর্তন করতে পারে
- ট্রিগার পয়েন্ট:
  - `src/Assets.php`（filter）

### asset.stored

- ধরন: run
- প্যারামিটার: kind, file, context
- সময়: আপলোড করা ফাইল লেখার পরে; `file` `/assets/<kind>/`-এর সাপেক্ষে (পুনরুদ্ধার সংযুক্তি `অনুরোধ আইডি/ফাইলের নাম` ব্যবহার করে), `context`-এ উৎস তথ্য থাকে (অ্যাভাটারে user_id / previous; সংযুক্তিতে request_id / name)
- ট্রিগার পয়েন্ট:
  - `src/Assets.php`（run）

### asset.url

- ধরন: filter
- প্যারামিটার: url, kind, path, context
- সময়: আপলোড করা রিসোর্সের URL তৈরি করার সময় (অ্যাভাটার, অ্যাপ / সাইন-ইন আইকন, অ্যাকাউন্ট পুনরুদ্ধারের সংযুক্তি); `url` হলো জোড়া দেওয়া চূড়ান্ত ঠিকানা, `kind` হলো `avatars` / `develops` / `recovery`, `path` হলো `/assets/<kind>/`-এর সাপেক্ষ পথ, `context`-এ `base` (বাহ্যিক প্রিফিক্স, খালি স্ট্রিং = সাইট-সাপেক্ষ) থাকে। চূড়ান্ত URL প্রতিস্থাপন করতে non-null ফেরত দিন
- ট্রিগার পয়েন্ট:
  - `src/Assets.php`（filter）

### bot.action

- ধরন: filter
- প্যারামিটার: actions
- সময়: এই সাইটের BotKey অ্যাকশন তালিকা একত্র হওয়ার পর; প্লাগইন অ্যাকশন নিবন্ধন, প্রতিস্থাপন বা সরাতে পারে
- ট্রিগার পয়েন্ট:
  - `src/BotActions.php`（filter）

### bot.action.approval

- ধরন: filter
- প্যারামিটার: needs, action, key, input
- সময়: কোনো অ্যাকশনের অনুমোদন প্রয়োজন কি না তা ঠিক করার আগে; true ফেরত দিলে অনুমোদন বাধ্যতামূলক, false দিলে সরাসরি চলে (destructive অ্যাকশনও সরাসরি চলে)
- ট্রিগার পয়েন্ট:
  - `src/BotActions.php`（filter, 2টি স্থান）

### bot.approval.decide

- ধরন: run
- প্যারামিটার: approval, approved
- সময়: ব্যবহারকারী কোনো BotKey অনুমোদনের অনুরোধ গ্রহণ বা প্রত্যাখ্যান করার পর
- ট্রিগার পয়েন্ট:
  - `src/BotApprovals.php`（run）

### bot.approval.ttl

- ধরন: filter
- প্যারামিটার: seconds, key, scope, action
- সময়: অনুমোদন ইভেন্ট তৈরি করার সময়; মেয়াদ সামঞ্জস্য করা যায়, কোর 60–3600 সেকেন্ডের মধ্যে সীমাবদ্ধ রাখে
- ট্রিগার পয়েন্ট:
  - `src/BotApprovals.php`（filter）

### bot.clients

- ধরন: filter
- প্যারামিটার: clients
- সময়: «OAuth ক্লায়েন্ট → ইস্যুযোগ্য প্ল্যাটফর্ম» ম্যাপিং পড়ার সময়; প্লাগইন সাইটের কনফিগারেশন না বদলে নিজের ক্লায়েন্ট যোগ করতে পারে
- ট্রিগার পয়েন্ট:
  - `src/BotScopes.php`（filter）

### bot.event

- ধরন: run
- প্যারামিটার: event
- সময়: BotKey ইভেন্ট লেখার পরে; `event` হলো কাঁচা অ্যারে (মূল কী ছাড়া)
- ট্রিগার পয়েন্ট:
  - `src/BotEvents.php`（run）

### bot.key.create

- ধরন: filter
- প্যারামিটার: plan, user, clientId
- সময়: BotKey তৈরি করার আগে; `plan`-এ name / platforms / expires_at / full_access থাকে, প্লাগইন কঠোর করতে বা এক্সেপশন ছুড়ে প্রত্যাখ্যান করতে পারে, পরিবর্তনের পরও কোর আবার যাচাই করবে
- ট্রিগার পয়েন্ট:
  - `src/BotKeys.php`（filter）

### bot.key.created

- ধরন: run
- প্যারামিটার: key, user
- সময়: BotKey ডেটাবেসে লেখার পরে; `key` হলো ডেটাবেস সারি (মূল কী ছাড়া), প্লাগইন এই ধাপে নোটিফিকেশন বা সিঙ্ক করতে পারে
- ট্রিগার পয়েন্ট:
  - `src/BotKeys.php`（run）

### bot.key.deleted

- ধরন: run
- প্যারামিটার: key, userId
- সময়: প্রত্যাহার করা / মেয়াদোত্তীর্ণ BotKey মুছে ফেলার পরে; কার্যকলাপের লগ ও অনুমোদনের রেকর্ড রয়ে যায়
- ট্রিগার পয়েন্ট:
  - `src/BotKeys.php`（run）

### bot.key.revoked

- ধরন: run
- প্যারামিটার: key
- সময়: BotKey প্রত্যাহার করার পরে
- ট্রিগার পয়েন্ট:
  - `src/BotKeys.php`（run）

### bot.key.updated

- ধরন: run
- প্যারামিটার: key, before, userId
- সময়: BotKey-এর নাম / প্ল্যাটফর্ম / অনুমতি পরিবর্তনের পরে; `before` হলো পরিবর্তনের আগের publicRow
- ট্রিগার পয়েন্ট:
  - `src/BotKeys.php`（run）

### bot.resource.allowed

- ধরন: filter
- প্যারামিটার: allowed, key, resource, audience
- সময়: কোনো রিসোর্সে কী কাজ করতে পারে কি না যাচাই করার সময়; sites ছাড়া অন্য রিসোর্স ধরন (প্রজেক্ট / রিপোজিটরি / চ্যানেল) এই এক্সটেনশন দিয়ে পরিচালিত হয়
- ট্রিগার পয়েন্ট:
  - `src/BotScopes.php`（filter）

### bot.resources

- ধরন: filter
- প্যারামিটার: items, audience, user, meta
- সময়: ইস্যু পেজে কোনো প্ল্যাটফর্মের রিসোর্স তালিকা একত্র করার সময়; অ্যারে (ফাঁকা হতে পারে) ফেরত দিলে প্লাগইন দায়িত্ব নেয়, null ফেরত দিলে সাইট কনফিগারেশনের provider ব্যবহার হয়
- ট্রিগার পয়েন্ট:
  - `src/BotScopes.php`（filter）

### bot.scopes

- ধরন: filter
- প্যারামিটার: audiences
- সময়: BotKey-এর audience / scope ডিরেক্টরি একত্র হওয়ার পর; প্লাগইন ইকোসিস্টেম সাইটের scope যোগ করতে বা label / risk বদলাতে পারে
- ট্রিগার পয়েন্ট:
  - `src/BotScopes.php`（filter）

### bot.verify

- ধরন: filter
- প্যারামিটার: result, key, client
- সময়: রিসোর্স সাইটের BotKey যাচাইয়ের রেসপন্স একত্র হওয়ার পর, ফেরত দেওয়ার আগে; প্লাগইন রায় বদলাতে পারে (IP রেঞ্জ, ঝুঁকির মাত্রা)
- ট্রিগার পয়েন্ট:
  - `controllers/BotApiController.php`（filter）

### brand.data

- ধরন: filter
- প্যারামিটার: data
- সময়: `Brand::all()` প্রথমবার `config/brand.php` লোড করার পরে; `data` হলো সম্পূর্ণ ব্র্যান্ড কনফিগ অ্যারে, অ্যারে ফেরত দিলে বদলে যায়; একবারই ফিল্টার করে ক্যাশে রাখা হয়
- ট্রিগার পয়েন্ট:
  - `src/Brand.php`（filter）

### error.page

- ধরন: filter
- প্যারামিটার: html, code, message, id
- সময়: স্বতন্ত্র ত্রুটি পাতা HTML তৈরি করার পরে, আউটপুট দেওয়ার আগে (`ErrorPage::show()` / ধরা না পড়া এক্সসেপশন / মারাত্মক ত্রুটি); 5xx-এ নন-ডিবাগ মোডে `id` থাকে। স্ট্রিং ফেরত দিলে পুরো পাতার HTML বদলে যায়
- ট্রিগার পয়েন্ট:
  - `src/ErrorPage.php`（filter）

### gate.check

- ধরন: filter
- প্যারামিটার: allowed, ability, userId, context
- সময়: `Gate::userCan()` গ্রুপের রায় হিসাব করার পরে; প্লাগইন রায় বদলাতে পারে (IP রেঞ্জ বা সাইটের সুইচ অনুযায়ী), বুলিয়ান ফেরত দিলে ফলাফল ওভাররাইড হয়
- ট্রিগার পয়েন্ট:
  - `src/Gate.php`（filter）

### gate.groups

- ধরন: filter
- প্যারামিটার: groups, userId
- সময়: `Gate::userGroups()` ডেটাবেসের গ্রুপ পড়ার পরে, অনুমতির রায়ের আগে; `groups` হলো গ্রুপ নামের তালিকা (বেনামির শুধু `*`), প্লাগইন বাহ্যিক উৎস অনুযায়ী গ্রুপ যোগ/বাদ দিতে পারে (এন্টারপ্রাইজ SSO ম্যাপিং, IP পরিসরের পরিচয় ইত্যাদি), অ্যারে ফেরত দিলে বদলে যায়; অবৈধ গ্রুপ নাম উপেক্ষা হয়
- ট্রিগার পয়েন্ট:
  - `src/Gate.php`（filter）

### http.headers

- ধরন: filter
- প্যারামিটার: headers, kind
- সময়: রেসপন্স আউটপুটের আগে; `kind` হলো `view` / `json` / `redirect`। `名称 => 值` অ্যারে ফেরত দিন, মান আবার অ্যারে হলে একই নামের একাধিক হেডার পাঠানো হয়। শুধু হেডার যোগ করুন, স্ট্যাটাস কোড বদলাবেন না
- ট্রিগার পয়েন্ট:
  - `src/Response.php`（filter）

### login.methods

- ধরন: filter
- প্যারামিটার: methods
- সময়: লগইন পেজে লগইন পদ্ধতি একত্র করার সময়; প্লাগইন এন্ট্রি ফেরত দিয়ে নিজের লগইন পদ্ধতি নিবন্ধন করে (id / label তৈরি টেক্সট / url এন্ট্রি পয়েন্ট / logo ঐচ্ছিক / by প্লাগইনের প্রদর্শন নাম), লগইন পেজে আলাদা অপশন হিসেবে রেন্ডার হয় এবং ডিফল্ট পদ্ধতি করা যায়
- ট্রিগার পয়েন্ট:
  - `src/LoginMethods.php`（filter）

### nomencode.cache.key

- ধরন: filter
- প্যারামিটার: key, text, context
- সময়: NomenCode পার্স করার আগে; কাস্টম ক্যাশে কী ফেরত দিন, ডিফল্টে ডিরেক্টিভ টেবিল ও টেক্সটের হ্যাশ থেকে তৈরি হয়
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.cache.ttl

- ধরন: filter
- প্যারামিটার: ttl, context
- সময়: NomenCode পার্স করার আগে; ক্যাশে সেকেন্ড ফেরত দিন, 0 মানে এবার ক্যাশে হবে না। `context` হলো কলারের পাঠানো কনটেক্সট
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.directives

- ধরন: filter
- প্যারামিটার: directives
- সময়: NomenCode ডিরেক্টিভ টেবিল একত্র করার সময়; `name => ['bare' => bool, 'strip' => bool]` বা name তালিকা ফেরত দিন, নিবন্ধিত ডিরেক্টিভই কেবল পার্স হবে
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.functions

- ধরন: filter
- প্যারামিটার: functions
- সময়: NomenCode ফাংশন টেবিল একত্র করার সময়; `name => callable` ফেরত দিন, প্লাগইন নেটিভ `{name:arg|arg}` ফাংশন যোগ করতে পারে
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.link

- ধরন: filter
- প্যারামিটার: url, target, context
- সময়: নেটিভ অভ্যন্তরীণ লিংক `{link:目标}` পার্স করার সময়; URL স্ট্রিং ফেরত দিন, null ফেরত দিলে পার্স হয়নি বোঝায় (লাল লিংক হিসেবে রেন্ডার হয়)
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.key

- ধরন: filter
- প্যারামিটার: key, target, context
- সময়: অভ্যন্তরীণ লিংক পার্সের ক্যাশে কী; কনটেক্সট পার্সের ফলাফলে প্রভাব ফেললে তা কী-তে যোগ করুন
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.ttl

- ধরন: filter
- প্যারামিটার: ttl, target, context
- সময়: অভ্যন্তরীণ লিংক পার্স ক্যাশে; সেকেন্ড ফেরত দিন, 0 মানে এবার ক্যাশে হবে না
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.parse

- ধরন: filter
- প্যারামিটার: parsed, context
- সময়: NomenCode পার্স শেষ বা ক্যাশে হিট হওয়ার পরে; `text` / `directives` স্ট্রাকচার ফেরত দিন, ফলাফল বদলানো যায়
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.render

- ধরন: filter
- প্যারামিটার: html, context
- সময়: NomenCode HTML-এ রেন্ডার হওয়ার পরে, ফেরত দেওয়ার আগে; পুরো ফলাফল বদলানো যায়
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.key

- ধরন: filter
- প্যারামিটার: key, text, context
- সময়: NomenCode রেন্ডার ক্যাশে কী; কনটেক্সট আউটপুটে প্রভাব ফেললে তা কী-তে যোগ করুন
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.ttl

- ধরন: filter
- প্যারামিটার: ttl, context
- সময়: NomenCode রেন্ডার ক্যাশে; সেকেন্ড ফেরত দিন, 0 মানে এবার ক্যাশে হবে না
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.tags

- ধরন: filter
- প্যারামিটার: tags
- সময়: NomenCode ট্যাগ টেবিল একত্র করার সময়; `name => callable` ফেরত দিন, প্লাগইন নেটিভ `{name}...{/name}` ট্যাগ যোগ করতে পারে
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### nomencode.template

- ধরন: filter
- প্যারামিটার: template, name, context
- সময়: `{{名称|参数}}` সম্প্রসারণের সময় টেমপ্লেটের বডি নেওয়া হয়; প্যারামিটার হলো টেমপ্লেটের নাম ও কনটেক্সট, স্ট্রিং ফেরত দিলে তা বডির উৎস, null ফেরত দিলে টেমপ্লেট নেই বোঝায় (মূল টেক্সট থাকে)
- ট্রিগার পয়েন্ট:
  - `src/NomenCode/Templates.php`（filter）

### nomencode.template.signature

- ধরন: filter
- প্যারামিটার: signature
- সময়: টেমপ্লেটের বডি বদলালে পুরনো পার্স / রেন্ডার ক্যাশে অবৈধ হয়; বর্তমান টেমপ্লেট সংস্করণের প্রতিনিধিত্বকারী স্ট্রিং ফেরত দিন
- ট্রিগার পয়েন্ট:
  - `src/NomenCode.php`（filter）

### pages.admin.editor.extras

- ধরন: filter
- প্যারামিটার: html, page
- সময়: Pages প্লাগইনের অ্যাডমিন প্যানেলের Markdown এডিটরের নিচে, ফেরত দেওয়া মান হুবহু আউটপুট হয়, এডিটরে অতিরিক্ত ফর্ম খণ্ড যোগ করতে ব্যবহৃত হয়
- লক্ষণীয়: এটি Pages প্লাগইনের নিজের হুক, কোর ট্রিগার করে না; Pages সক্রিয় না থাকলে এই হুক থাকে না।
- ট্রিগার পয়েন্ট: Pages প্লাগইনের পক্ষ থেকে ট্রিগার হয়; সোর্স তার নিজের রিপোজিটরিতে

### pages.content.before_save

- ধরন: filter
- প্যারামিটার: data, existing, isNew
- সময়: Pages প্লাগইন ডেটাবেসে লেখার আগে; ফিল্ড বদলানো যায়
- ট্রিগার পয়েন্ট: Pages প্লাগইনের পক্ষ থেকে ট্রিগার হয়; সোর্স তার নিজের রিপোজিটরিতে

### pages.content.deleted

- ধরন: run
- প্যারামিটার: pageId, page, userId
- সময়: Pages প্লাগইন মুছে ফেলার আগে
- ট্রিগার পয়েন্ট: Pages প্লাগইনের পক্ষ থেকে ট্রিগার হয়; সোর্স তার নিজের রিপোজিটরিতে

### pages.content.saved

- ধরন: run
- প্যারামিটার: pageId, data, isNew, userId
- সময়: Pages প্লাগইন সেভ করার পরে
- ট্রিগার পয়েন্ট: Pages প্লাগইনের পক্ষ থেকে ট্রিগার হয়; সোর্স তার নিজের রিপোজিটরিতে

### permissions.changed

- ধরন: run
- প্যারামিটার: event, context
- সময়: অনুমতি নিয়ম / ভূমিকা প্রয়োগ / কাস্টম গ্রুপ / ব্যবহারকারীর সদস্যপদ পরিবর্তন ডেটাবেসে লেখার পরে; `event` হলো `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, আর `context`-এ group, ability, allowed, label, user_id, actor_id প্রভৃতি সংশ্লিষ্ট ফিল্ড থাকে; প্লাগইন এর ভিত্তিতে ক্যাশ পরিষ্কার বা বাহ্যিক সিস্টেমের সাথে সিঙ্ক করতে পারে
- ট্রিগার পয়েন্ট:
  - `src/Permissions.php`（run, 8টি জায়গা）

### plugin.disabled

- ধরন: run
- প্যারামিটার: slug, manifest
- সময়: প্লাগইন নিষ্ক্রিয় হওয়া শেষে, enabled তালিকা ফেরত লেখার পরে; ডেটা ও সেটিংস এখনও আছে
- ট্রিগার পয়েন্ট:
  - `src/PluginLifecycle.php`（run）

### plugin.enabled

- ধরন: run
- প্যারামিটার: slug, manifest, firstTime
- সময়: প্লাগইন সক্রিয় হওয়া শেষে, enabled তালিকা ফেরত লেখার পরে; `firstTime` বোঝায় এটি প্রথম ইনস্টল কি না
- ট্রিগার পয়েন্ট:
  - `src/PluginLifecycle.php`（run）

### plugin.installed

- ধরন: run
- প্যারামিটার: slug, manifest
- সময়: প্লাগইন প্রথমবার সক্রিয় হওয়ার পর এবং install কলব্যাক চালানোর পরে (`plugins enable`; প্রতি রিকোয়েস্টে নয়)
- ট্রিগার পয়েন্ট:
  - `src/PluginLifecycle.php`（run）

### plugin.settings.saved

- ধরন: run
- প্যারামিটার: slug, changed, before
- সময়: প্লাগইন সেটিংস সফলভাবে লেখার পরে; `changed`-এ কেবল সত্যিই বদলানো কীগুলো থাকে, `before` হলো সেভের আগের পূর্ণ মান
- ট্রিগার পয়েন্ট:
  - `src/PluginSettings.php`（run）

### plugin.uninstalled

- ধরন: run
- প্যারামিটার: slug, purge
- সময়: প্লাগইন আনইনস্টল করার পরে; `purge` true হলে বোঝায় এই সাইটের কনফিগারেশন ফাইল মুছে ফেলা হয়েছে
- ট্রিগার পয়েন্ট:
  - `src/PluginLifecycle.php`（run）

### plugin.upgraded

- ধরন: run
- প্যারামিটার: slug, from, to, manifest
- সময়: প্লাগইনের সংস্করণ নম্বর বদল, মাইগ্রেশন ও upgrade কলব্যাক চালানোর পরে (`plugins upgrade`)
- ট্রিগার পয়েন্ট:
  - `src/PluginLifecycle.php`（run）

### recovery.review.pre

- ধরন: filter
- প্যারামিটার: screen, context
- সময়: অ্যাডমিন পুনরুদ্ধারের টিকিট পর্যালোচনা করার সময় (অনুমোদন / প্রত্যাখ্যান / লিংক আবার পাঠানো) অ্যাকশন চালানোর আগে; `context`-এ action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent থাকে
- ট্রিগার পয়েন্ট:
  - `controllers/AdminController.php`（filter）

### recovery.submit.pre

- ধরন: filter
- প্যারামিটার: screen, context
- সময়: পুনরুদ্ধারের আবেদন ডেটাবেসে লেখা ও নোটিফিকেশন পাঠানোর আগে; `context`-এ user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent থাকে। block করলে আবেদন পৃষ্ঠায় ফিরে যায় এবং ভরা তথ্য থাকে
- ট্রিগার পয়েন্ট:
  - `controllers/RecoveryController.php`（filter）

### response.html

- ধরন: filter
- প্যারামিটার: html, layout
- সময়: পেজ লেআউট রেন্ডার শেষে, `Url::filterHtml`-এর পরে, আউটপুটের আগে; অ্যানালিটিক্স স্ক্রিপ্ট ইনজেক্ট বা সাইটব্যাপী লিংক বদলানোর মতো পুরো পেজের কাজের জন্য উপযুক্ত
- ট্রিগার পয়েন্ট:
  - `src/Response.php`（filter）

### response.json

- ধরন: filter
- প্যারামিটার: data, status, context
- সময়: `Response::json()` এনকোড করে আউটপুট দেওয়ার আগে; Response দিয়ে যাওয়া সব JSON API (/api/app/*, অ্যাডমিন API, আপলোড প্রতিক্রিয়া, ক্যাপচা) এখান দিয়ে যায়। `context` হলো method / path / ajax; null নয় এমন কিছু ফেরত দিলে প্রতিক্রিয়ার ডেটা বদলে যায়, স্ট্যাটাস কোড এখানে বদলায় না
- ট্রিগার পয়েন্ট:
  - `src/Response.php`（filter）

### response.minify

- ধরন: filter
- প্যারামিটার: enabled, layout
- সময়: পেজের HTML আউটপুটের আগে; false ফেরত দিলে ট্যাগের মধ্যে হোয়াইটস্পেস ও ইন্ডেন্টেশন কমানো বাদ যায়, `pre` / `textarea` / `script` / `style`-এর ভেতরের বিষয়বস্তুতে প্রভাব পড়ে না
- ট্রিগার পয়েন্ট:
  - `src/Response.php`（filter）

### response.redirect

- ধরন: filter
- প্যারামিটার: url, status, context
- সময়: `Response::redirect()` Location হেডার পাঠানোর আগে; `url` ইতিমধ্যে `Url::to()` পার হয়েছে, `context` হলো method / path / ajax। খালি নয় এমন স্ট্রিং ফেরত দিলে চূড়ান্ত রিডাইরেক্ট ঠিকানা বদলে যায়
- ট্রিগার পয়েন্ট:
  - `src/Response.php`（filter）

### robots.txt

- ধরন: filter
- প্যারামিটার: body
- সময়: `/robots.txt` আউটপুটের আগে; সম্পূর্ণ বডি ফেরত দিন
- ট্রিগার পয়েন্ট:
  - `public/index.php`（filter）

### schedule.budget

- ধরন: filter
- প্যারামিটার: budget
- সময়: `schedule run` শুরু হলে; এই হার্টবিটের জন্য অনুমোদিত সেকেন্ড ফেরত দিন, সর্বনিম্ন 5 সেকেন্ড
- ট্রিগার পয়েন্ট:
  - `src/Schedule.php`（filter）

### schedule.enqueued

- ধরন: run
- প্যারামিটার: id, payload, dueAt, rowId
- সময়: `Schedule::soon()` কাজটি কিউ টেবিলে লেখার পরে; `rowId` হলো কিউ সারির আইডি
- ট্রিগার পয়েন্ট:
  - `src/Schedule.php`（run）

### schedule.handlers

- ধরন: filter
- প্যারামিটার: handlers
- সময়: একবারের কিউ টাস্ক চালানোর আগে; `id => callable(payload)` ফেরত দিন, শুধু নিবন্ধিত কাজই `Schedule::soon()` দিয়ে পরের মিনিটে নির্ধারণ করা যায়
- ট্রিগার পয়েন্ট:
  - `src/Schedule.php`（filter）

### schedule.run.after

- ধরন: run
- প্যারামিটার: lines
- সময়: `schedule run` শেষ হলে; `lines` হলো এবার প্রিন্ট করার লগ লাইন
- ট্রিগার পয়েন্ট:
  - `src/Schedule.php`（run）

### schedule.run.before

- ধরন: run
- প্যারামিটার: budget
- সময়: `schedule run` শুরু হলে, কোনো কাজ চালানোর আগে; `budget` হলো এবারের সময় বাজেট
- ট্রিগার পয়েন্ট:
  - `src/Schedule.php`（run）

### schedule.task.after

- ধরন: run
- প্যারামিটার: id, source, status, error, seconds
- সময়: সাধারণ কাজ বা কিউ টাস্ক চালানোর পরে; `status` হলো `ok` / `skipped` / `error`
- ট্রিগার পয়েন্ট:
  - `src/Schedule.php`（run, 2টি স্থান）

### schedule.task.before

- ধরন: run
- প্যারামিটার: id, source, payload
- সময়: সাধারণ কাজ বা কিউ টাস্ক চালানোর আগে; `source` হলো `task` / `queue`, false ফেরত দিলে এই কাজটি বাদ যায়
- ট্রিগার পয়েন্ট:
  - `src/Schedule.php`（run, 2টি স্থান）

### schedule.tasks

- ধরন: filter
- প্যারামিটার: tasks
- সময়: নির্ধারিত কাজের তালিকা একত্র করার সময় (`schedule run`, অ্যাডমিন সেটিংস পেজ); এন্ট্রি ফেরত দিয়ে প্লাগইনের নিজের কাজ নিবন্ধন করুন, id হবে `slug.name`, ব্যবধান `every` (সেকেন্ড) বা `daily_at` (HH:MM) আকারে, `run` হলো কলব্যাক
- ট্রিগার পয়েন্ট:
  - `src/Schedule.php`（filter）

### site.settings.get

- ধরন: filter
- প্যারামিটার: value, key, default
- সময়: `Settings::get()` একটি সাইট সেটিং পড়ার সময়; `value` হলো ডেটাবেসের মান বা ডিফল্ট, `key` হলো সেটিংয়ের নাম, `default` হলো দেওয়া ডিফল্ট; null নয় এমন কিছু ফেরত দিলে ফল বদলে যায়
- ট্রিগার পয়েন্ট:
  - `src/Settings.php`（filter）

### sitemap.xml

- ধরন: filter
- প্যারামিটার: xml
- সময়: `/sitemap.xml` আউটপুটের আগে; সম্পূর্ণ XML ফেরত দিন
- ট্রিগার পয়েন্ট:
  - `public/index.php`（filter）

### sudo.commands

- ধরন: filter
- প্যারামিটার: commands, actorId
- সময়: sudo টার্মিনালের কমান্ড টেবিল একত্র করার সময় (অ্যাডমিন টার্মিনাল, `php bin/nomen sudo`); «কমান্ডের নাম => এন্ট্রি» ফেরত দিয়ে নিজের কমান্ড যোগ করুন, এন্ট্রির `run` হলো `(Commander $shell, array $args, array $flags)`, `actorId` হলো বর্তমান অ্যাকাউন্ট
- ট্রিগার পয়েন্ট:
  - `src/Sudo/Commands.php`（filter）

### update.completed

- ধরন: run
- প্যারামিটার: from, to, info
- সময়: স্বয়ংক্রিয় আপডেট সফল হওয়ার পর সাইটের প্রথম সাধারণ রিকোয়েস্টে (প্লাগইন নতুন কোডে চালু হয়েছে); আপডেট প্রক্রিয়ার ভেতরে ট্রিগার হয় না, প্রতিটি আপডেটে একবারই ট্রিগার হয়
- ট্রিগার পয়েন্ট:
  - `src/AutoUpdate.php`（run）

### update.preflight

- ধরন: filter
- প্যারামিটার: reason, offer, current
- সময়: স্বয়ংক্রিয় আপডেট প্যাকেজ ডাউনলোড ও যাচাই করার পরে, ফাইল প্রতিস্থাপনের আগে; খালি নয় এমন স্ট্রিং ফেরত দিলে এই আপডেট আটকে যায় (তখন প্লাগইন এখনও পুরনো কোডে, ফাইল ও ডেটাবেস অক্ষত, আটকানো নিরাপদ)
- ট্রিগার পয়েন্ট:
  - `src/AutoUpdate.php`（filter）

### upload.allowed_mimes

- ধরন: filter
- প্যারামিটার: mimes, kind, context
- সময়: আপলোড আসল MIME যাচাই করার আগে (অ্যাভাটার kind=avatars, অ্যাপ / লগইন আইকন kind=develops, পুনরুদ্ধার সংযুক্তি kind=recovery); অনুমোদিত MIME-এর অ্যারে ফেরত দিন; খালি অ্যারে বা অ্যারে নয় এমন মান ডিফল্ট হিসেবে ধরা হয়
- ট্রিগার পয়েন্ট:
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### upload.max_bytes

- ধরন: filter
- প্যারামিটার: bytes, kind, context
- সময়: আপলোড ফাইলের আকার সীমা যাচাইয়ের আগে; `bytes` হলো ডিফল্ট / কনফিগ সীমা (অ্যাভাটার ও আইকন 2MB, পুনরুদ্ধার সংযুক্তি `config/recovery.php` পড়ে), ধনাত্মক পূর্ণসংখ্যা ফেরত দিলে তা বদলে যায়; 0 বা সংখ্যা নয় এমন মান ডিফল্ট হিসেবে ধরা হয়
- ট্রিগার পয়েন্ট:
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### view.data

- ধরন: filter
- প্যারামিটার: data, template, layout
- সময়: `Response::view()` টেমপ্লেট রেন্ডার করার আগে; `data` হলো টেমপ্লেট ভেরিয়েবলের অ্যারে, যোগ-বাদ-পরিবর্তন করা যায়; ফেরত মান অ্যারে না হলে মূল ডেটা নিয়েই রেন্ডার হয়
- ট্রিগার পয়েন্ট:
  - `src/Response.php`（filter）
