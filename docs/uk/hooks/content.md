# Хуки: контент і API сайту

> Цю сторінку генерує `code-scripts/docgen.php`; після зміни коду просто згенеруйте її заново — ручні правки буде перезаписано.
>
> Джерело: `docs-internal/docmeta/hooks.json` і виклики `Hooks::filter` / `Hooks::emit` у коді

## Хуки цієї групи

| Хук | Тип | Параметри | Момент |
|---|---|---|---|
| `activity.levels` | filter | levels | Перед записом / відображенням журналу активності; плагін додає власні кольори у форматі «назва дії => white\|blue\|amber\|red» |
| `api.request` | filter | params | Після об'єднання параметрів `/nomen-api` (`$_GET` + `$_POST`) і фільтрації за типами, перед перевіркою format / action; можна змінити параметри або розподілити за action |
| `api.response` | filter | data | Перед кодуванням звичайної відповіді `/nomen-api` в JSON; відповіді про помилки (`api.error`) сюди не потрапляють |
| `api.siteinfo` | filter | info, siprops, params | Після збирання siteinfo для `/nomen-api` |
| `app.shell.props` | filter | props, userId, page | Після того як оболонка SPA області застосунку збирає повний набір props (viewer / brand / footerHtml / csrf / locales / page); спільний для `/api/app/*` і першого завантаження; `page` — масив page / data поточної сторінки. Повернення значення, відмінного від null, замінює всі props |
| `asset.base_url` | filter | base, kind, config | коли `Assets::url()` визначає базовий URL для типу ресурсу; `base` — префікс, обчислений із `config/assets.php` та `asset.kinds` (порожній рядок = відносний шлях сайту), `config` — завантажений масив конфігурації. Поверніть non-null, щоб перевизначити базовий URL |
| `asset.deleted` | run | kind, file, context | після фактичного видалення старого локального файлу; зараз спрацьовує під час зміни аватара, `context` містить user_id |
| `asset.kinds` | filter | kinds | під час читання таблиці типів завантажених ресурсів; `kinds` зіставляє тип => стандартний префікс сайту (за замовчуванням avatars / develops / recovery); плагіни можуть додавати типи або змінювати їхній префікс |
| `asset.stored` | run | kind, file, context | після запису завантаженого файлу; `file` вказується відносно `/assets/<kind>/` (вкладення відновлення використовують `id звернення/ім'я файлу`), `context` містить відомості про джерело (аватари мають user_id / previous; вкладення мають request_id / name) |
| `asset.url` | filter | url, kind, path, context | коли формується URL завантаженого ресурсу (аватари, значки застосунків / входу, вкладення відновлення облікового запису); `url` — уже складена підсумкова адреса, `kind` — `avatars` / `develops` / `recovery`, `path` вказується відносно `/assets/<kind>/`, `context` містить `base` (зовнішній префікс, порожній рядок = відносно сайту). Поверніть non-null, щоб замінити підсумковий URL |
| `bot.action` | filter | actions | Після збирання списку дій BotKey цього сайту; плагін може реєструвати, замінювати або прибирати дії |
| `bot.action.approval` | filter | needs, action, key, input | Перед вирішенням, чи потрібна дії процедура затвердження; повернення true примусово вимагає затвердження, false — виконує одразу (навіть destructive-дії) |
| `bot.approval.decide` | run | approval, approved | Після того, як користувач схвалив або відхилив затвердження BotKey |
| `bot.approval.ttl` | filter | seconds, key, scope, action | Під час створення події затвердження; налаштування часу дії, яке ядро обмежує 60–3600 секундами |
| `bot.clients` | filter | clients | Під час читання відображення «OAuth-клієнт → платформи, для яких можна видавати ключі»; плагін може додати власні клієнти без зміни конфігурації сайту |
| `bot.event` | run | event | Після запису події BotKey; `event` — це сирий масив (без первинного ключа) |
| `bot.key.create` | filter | plan, user, clientId | Перед створенням BotKey; `plan` містить name / platforms / expires_at / full_access; плагін може звузити його або відхилити, кинувши виняток; після змін ядро все одно перевіряє його заново |
| `bot.key.created` | run | key, user | Після запису BotKey до бази даних; `key` — це рядок бази (без первинного ключа); на цьому кроці плагін може надіслати сповіщення або зробити синхронізацію |
| `bot.key.deleted` | run | key, userId | Після видалення відкликаного / простроченого BotKey; журнал активності та записи про затвердження зберігаються |
| `bot.key.revoked` | run | key | Після відкликання BotKey |
| `bot.key.updated` | run | key, before, userId | Після зміни назви / платформ / дозволів BotKey; `before` — це publicRow до зміни |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | Під час перевірки, чи може ключ діяти з певним ресурсом; типи ресурсів, відмінні від sites (проєкти / репозиторії / канали), розширюються через цей хук |
| `bot.resources` | filter | items, audience, user, meta | Під час збирання списку ресурсів платформи на сторінці видачі ключів; якщо повернути масив (може бути порожнім), список бере на себе плагін; лише повернення null передає його provider з конфігурації сайту |
| `bot.scopes` | filter | audiences | Після збирання каталогу audience / scope для BotKey; плагін може додати scope екосистемних сайтів або змінити label / risk |
| `bot.verify` | filter | result, key, client | Після збирання та перед поверненням відповіді ресурсного сайту про перевірку BotKey; плагін може змінити рішення (за IP-діапазонами, за рівнем ризику) |
| `brand.data` | filter | data | Після того як `Brand::all()` уперше завантажує `config/brand.php`; `data` — повний масив конфігурації бренду; повернення масиву замінює; фільтрується лише один раз і кешується |
| `error.page` | filter | html, code, message, id | Після того як окрема сторінка помилки згенерувала HTML, і до виводу (`ErrorPage::show()` / неперехоплений виняток / фатальна помилка); `id` є лише для 5xx у режимі без налагодження. Повернення рядка замінює весь HTML сторінки |
| `gate.check` | filter | allowed, ability, userId, context | Після того, як `Gate::userCan()` обчислив рішення для групи; плагін може змінити рішення (за IP-діапазонами, за перемикачами сайту); повернення булевого значення перекриває результат |
| `gate.groups` | filter | groups, userId | Після того як `Gate::userGroups()` прочитав групи з бази, і до визначення дозволів; `groups` — список назв груп (в аноніма лише `*`); плагіни можуть за зовнішніми джерелами додавати або прибирати групи (корпоративне зіставлення SSO, ідентифікація за діапазоном IP тощо); повернення масиву замінює; недопустимі назви груп ігноруються |
| `http.headers` | filter | headers, kind | Перед виведенням відповіді; `kind` — це `view` / `json` / `redirect`. Повертається масив «назва => значення»; якщо значення знову масив, надсилається кілька заголовків з тим самим іменем. Лише додавання заголовків, статус-код не змінюється |
| `login.methods` | filter | methods | Під час збирання способів входу на сторінці входу; плагін повертає елемент, щоб зареєструвати власний спосіб входу (id / готовий текст label / вхід url / logo необов'язковий / by — назва плагіна); сторінка входу показує його окремим варіантом, його можна зробити способом за замовчуванням |
| `nomencode.cache.key` | filter | key, text, context | Перед аналізуванням NomenCode; повернути власний ключ кешу; за замовчуванням він формується з хешу таблиці директив і тексту |
| `nomencode.cache.ttl` | filter | ttl, context | Перед аналізуванням NomenCode; повернути кількість секунд кешування, 0 означає «не кешувати цього разу». `context` — це контекст, переданий викликачем |
| `nomencode.directives` | filter | directives | Під час збирання таблиці директив NomenCode; повернути `name => ['bare' => bool, 'strip' => bool]` або список name; аналізуються лише зареєстровані директиви |
| `nomencode.functions` | filter | functions | Під час збирання таблиці функцій NomenCode; повернути `name => callable`; плагін може додати рідні функції `{name:arg\|arg}` |
| `nomencode.link` | filter | url, target, context | Під час аналізування рідного внутрішнього посилання `{link:ціль}`; повернути рядок URL; null означає, що посилання не розпізнане (рендериться як червоне посилання) |
| `nomencode.link.cache.key` | filter | key, target, context | Ключ кешу аналізування внутрішніх посилань; якщо контекст впливає на результат, додайте його до ключа |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | Кеш аналізування внутрішніх посилань; повернути кількість секунд, 0 означає «не кешувати цього разу» |
| `nomencode.parse` | filter | parsed, context | Після завершення аналізування NomenCode або потрапляння в кеш; повернути структуру `text` / `directives`; результат можна змінити |
| `nomencode.render` | filter | html, context | Після рендерингу NomenCode в HTML, перед поверненням; можна змінити весь результат |
| `nomencode.render.cache.key` | filter | key, text, context | Ключ кешу рендерингу NomenCode; якщо контекст впливає на виведення, додайте його до ключа |
| `nomencode.render.cache.ttl` | filter | ttl, context | Кеш рендерингу NomenCode; повернути кількість секунд, 0 означає «не кешувати цього разу» |
| `nomencode.tags` | filter | tags | Під час збирання таблиці тегів NomenCode; повернути `name => callable`; плагін може додати рідні теги `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | Під час розгортання `{{назва\|параметр}}` береться текст шаблону; параметри — це назва шаблону та контекст; повернути рядок як джерело тексту; null означає, що такого шаблону немає (залишається оригінал) |
| `nomencode.template.signature` | filter | signature | Після зміни тексту шаблону анулює старі кеші аналізування / рендерингу; повернути рядок, що представляє поточну версію шаблону |
| `pages.admin.editor.extras` | filter | html, page | Під редактором Markdown в адмінці плагіна Pages; повернене значення виводиться як є, щоб додати редактору додаткові фрагменти форм |
| `pages.content.before_save` | filter | data, existing, isNew | Перед записом плагіна Pages до бази; можна змінювати поля |
| `pages.content.deleted` | run | pageId, page, userId | Перед видаленням плагіном Pages |
| `pages.content.saved` | run | pageId, data, isNew, userId | Після збереження плагіном Pages |
| `permissions.changed` | run | event, context | Після того як зміни правил дозволів / застосування ролей / власні групи / членство в групах користувачів записані в базу; `event` — це `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, а `context` містить відповідні поля group, ability, allowed, label, user_id, actor_id тощо; плагіни можуть за цим очищати кеш або синхронізувати зовнішні системи |
| `plugin.disabled` | run | slug, manifest | Після завершення вимкнення плагіна та перезапису списку enabled; дані та налаштування зберігаються |
| `plugin.enabled` | run | slug, manifest, firstTime | Після завершення увімкнення плагіна та перезапису списку enabled; `firstTime` показує, чи встановлено вперше |
| `plugin.installed` | run | slug, manifest | Після першого увімкнення плагіна та завершення callback install (`plugins enable`; не при кожному запиті) |
| `plugin.settings.saved` | run | slug, changed, before | Після успішного запису налаштувань плагіна; `changed` містить лише ключі, що справді змінилися; `before` — це повне значення до збереження |
| `plugin.uninstalled` | run | slug, purge | Після видалення плагіна; `purge` === true означає, що файл конфігурації сайту вже видалено |
| `plugin.upgraded` | run | slug, from, to, manifest | Після зміни версії плагіна та завершення міграцій і callback upgrade (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | Перед виконанням дії, коли адміністратор перевіряє заявку на відновлення (схвалити / відхилити / надіслати посилання повторно); `context` містить action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | Перед записом апеляції на відновлення до бази та надсиланням сповіщення; `context` містить user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block повертає на сторінку апеляції та зберігає заповнені дані |
| `response.html` | filter | html, layout | Після рендерингу макета сторінки та `Url::filterHtml`, перед виведенням; підходить для обробки цілої сторінки: вставити аналітичний скрипт, змінити посилання по всьому сайту тощо |
| `response.json` | filter | data, status, context | `Response::json()` перед кодуванням і виводом; усі JSON-API, що йдуть через Response (зокрема /api/app/*, API адмінки, відповіді завантаження, коди підтвердження), проходять тут. `context` — method / path / ajax; повернення значення, відмінного від null, замінює дані відповіді, код стану тут не змінюється |
| `response.minify` | filter | enabled, layout | Перед виведенням HTML сторінки; повернення false пропускає стиснення пробілів і відступів між тегами; вміст усередині `pre` / `textarea` / `script` / `style` не змінюється |
| `response.redirect` | filter | url, status, context | `Response::redirect()` перед надсиланням заголовка Location; `url` уже пройшов через `Url::to()`, а `context` — method / path / ajax. Повернення непорожнього рядка замінює підсумкову адресу перенаправлення |
| `robots.txt` | filter | body | Перед виведенням `/robots.txt`; повернути повний текст |
| `schedule.budget` | filter | budget | На початку `schedule run`; повернути, скільки секунд може зайняти цей heartbeat; мінімум — 5 секунд |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | Після того, як `Schedule::soon()` записав завдання до таблиці черги; `rowId` — це id рядка черги |
| `schedule.handlers` | filter | handlers | Перед виконанням одноразових завдань із черги; повернути `id => callable(payload)`; лише зареєстровані завдання можна поставити в чергу на наступну хвилину через `Schedule::soon()` |
| `schedule.run.after` | run | lines | Наприкінці `schedule run`; `lines` — це рядки журналу, які буде надруковано цього разу |
| `schedule.run.before` | run | budget | На початку `schedule run`, перед виконанням будь-яких завдань; `budget` — це часовий бюджет цього запуску |
| `schedule.task.after` | run | id, source, status, error, seconds | Після виконання звичайного завдання або завдання з черги; `status` — це `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | Перед виконанням звичайного завдання або завдання з черги; `source` — це `task` / `queue`; повернення false пропускає це завдання |
| `schedule.tasks` | filter | tasks | Під час збирання списку запланованих завдань (`schedule run`, сторінка налаштувань адмінки); повернути елемент, щоб зареєструвати власне завдання плагіна: id у форматі `slug.name`, інтервал — `every` (секунди) або `daily_at` (HH:MM), `run` — це callback |
| `site.settings.get` | filter | value, key, default | Коли `Settings::get()` читає окреме налаштування сайту; `value` — значення з бази або типове, `key` — назва налаштування, `default` — передане типове значення; повернення значення, відмінного від null, замінює результат |
| `sitemap.xml` | filter | xml | Перед виведенням `/sitemap.xml`; повернути повний XML |
| `sudo.commands` | filter | commands, actorId | Під час збирання таблиці команд sudo-терміналу (термінал адмінки, `php bin/nomen sudo`); повернути «назва команди => елемент», щоб додати власні команди; `run` елемента — це `(Commander $shell, array $args, array $flags)`; `actorId` — це поточний обліковий запис |
| `update.completed` | run | from, to, info | Під час першого звичайного запиту до сайту після успішного автоматичного оновлення (плагін уже запущено на новому коді); у процесі оновлення не спрацьовує; за одне оновлення — один раз |
| `update.preflight` | filter | reason, offer, current | Після того, як автоматичне оновлення завантажило та перевірило пакет, перед перезаписом файлів; повернення непорожнього рядка перериває це оновлення (тоді плагін усе ще працює на старому коді, файли та база недоторкані, тому переривання безпечне) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Перед перевіркою справжнього MIME під час завантаження (аватар kind=avatars, значки застосунків / входу kind=develops, вкладення відновлення kind=recovery); поверніть масив дозволених MIME; порожній масив або не масив — використовується типове |
| `upload.max_bytes` | filter | bytes, kind, context | Перед перевіркою верхньої межі розміру завантажуваного файлу; `bytes` — межа за замовчуванням / із конфігурації (аватари й значки 2MB, вкладення відновлення читають `config/recovery.php`); поверніть додатне ціле для перевизначення; 0 або не число — використовується типове |
| `view.data` | filter | data, template, layout | Перед тим як `Response::view()` відрендерить шаблон; `data` — масив змінних шаблону, який можна доповнювати, видаляти й змінювати; якщо повернене значення не масив, рендериться з вихідними даними |

## Точки спрацьовування

### activity.levels

- Тип: filter
- Параметри: levels
- Момент: перед записом / відображенням журналу активності; плагін додає власні кольори у форматі «назва дії => white|blue|amber|red»
- Точка спрацьовування:
  - `src/ActivityLog.php` (filter)

### api.request

- Тип: filter
- Параметри: params
- Момент: після об'єднання параметрів `/nomen-api` (`$_GET` + `$_POST`) і фільтрації за типами, перед перевіркою format / action; можна змінити параметри або розподілити за action
- Точка спрацьовування:
  - `src/Api.php` (filter)

### api.response

- Тип: filter
- Параметри: data
- Момент: перед кодуванням звичайної відповіді `/nomen-api` в JSON; відповіді про помилки (`api.error`) сюди не потрапляють
- Точка спрацьовування:
  - `src/Api.php` (filter)

### api.siteinfo

- Тип: filter
- Параметри: info, siprops, params
- Момент: після збирання siteinfo для `/nomen-api`
- Точка спрацьовування:
  - `src/Api/Core.php` (filter)

### app.shell.props

- Тип: filter
- Параметри: props, userId, page
- Момент: Після того як оболонка SPA області застосунку збирає повний набір props (viewer / brand / footerHtml / csrf / locales / page); спільний для `/api/app/*` і першого завантаження; `page` — масив page / data поточної сторінки. Повернення значення, відмінного від null, замінює всі props
- Точка спрацьовування:
  - `src/AppData.php` (filter)

### asset.base_url

- Тип: filter
- Параметри: base, kind, config
- Момент: коли `Assets::url()` визначає базовий URL для типу ресурсу; `base` — префікс, обчислений із `config/assets.php` та `asset.kinds` (порожній рядок = відносний шлях сайту), `config` — завантажений масив конфігурації. Поверніть non-null, щоб перевизначити базовий URL
- Точка спрацьовування:
  - `src/Assets.php` (filter)

### asset.deleted

- Тип: run
- Параметри: kind, file, context
- Момент: після фактичного видалення старого локального файлу; зараз спрацьовує під час зміни аватара, `context` містить user_id
- Точка спрацьовування:
  - `src/Assets.php` (run)

### asset.kinds

- Тип: filter
- Параметри: kinds
- Момент: під час читання таблиці типів завантажених ресурсів; `kinds` зіставляє тип => стандартний префікс сайту (за замовчуванням avatars / develops / recovery); плагіни можуть додавати типи або змінювати їхній префікс
- Точка спрацьовування:
  - `src/Assets.php` (filter)

### asset.stored

- Тип: run
- Параметри: kind, file, context
- Момент: після запису завантаженого файлу; `file` вказується відносно `/assets/<kind>/` (вкладення відновлення використовують `id звернення/ім'я файлу`), `context` містить відомості про джерело (аватари мають user_id / previous; вкладення мають request_id / name)
- Точка спрацьовування:
  - `src/Assets.php` (run)

### asset.url

- Тип: filter
- Параметри: url, kind, path, context
- Момент: коли формується URL завантаженого ресурсу (аватари, значки застосунків / входу, вкладення відновлення облікового запису); `url` — уже складена підсумкова адреса, `kind` — `avatars` / `develops` / `recovery`, `path` вказується відносно `/assets/<kind>/`, `context` містить `base` (зовнішній префікс, порожній рядок = відносно сайту). Поверніть non-null, щоб замінити підсумковий URL
- Точка спрацьовування:
  - `src/Assets.php` (filter)

### bot.action

- Тип: filter
- Параметри: actions
- Момент: після збирання списку дій BotKey цього сайту; плагін може реєструвати, замінювати або прибирати дії
- Точка спрацьовування:
  - `src/BotActions.php` (filter)

### bot.action.approval

- Тип: filter
- Параметри: needs, action, key, input
- Момент: перед вирішенням, чи потрібна дії процедура затвердження; повернення true примусово вимагає затвердження, false — виконує одразу (навіть destructive-дії)
- Точка спрацьовування:
  - `src/BotActions.php` (filter, 2 місця)

### bot.approval.decide

- Тип: run
- Параметри: approval, approved
- Момент: після того, як користувач схвалив або відхилив затвердження BotKey
- Точка спрацьовування:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- Тип: filter
- Параметри: seconds, key, scope, action
- Момент: під час створення події затвердження; налаштування часу дії, яке ядро обмежує 60–3600 секундами
- Точка спрацьовування:
  - `src/BotApprovals.php` (filter)

### bot.clients

- Тип: filter
- Параметри: clients
- Момент: під час читання відображення «OAuth-клієнт → платформи, для яких можна видавати ключі»; плагін може додати власні клієнти без зміни конфігурації сайту
- Точка спрацьовування:
  - `src/BotScopes.php` (filter)

### bot.event

- Тип: run
- Параметри: event
- Момент: після запису події BotKey; `event` — це сирий масив (без первинного ключа)
- Точка спрацьовування:
  - `src/BotEvents.php` (run)

### bot.key.create

- Тип: filter
- Параметри: plan, user, clientId
- Момент: перед створенням BotKey; `plan` містить name / platforms / expires_at / full_access; плагін може звузити його або відхилити, кинувши виняток; після змін ядро все одно перевіряє його заново
- Точка спрацьовування:
  - `src/BotKeys.php` (filter)

### bot.key.created

- Тип: run
- Параметри: key, user
- Момент: після запису BotKey до бази даних; `key` — це рядок бази (без первинного ключа); на цьому кроці плагін може надіслати сповіщення або зробити синхронізацію
- Точка спрацьовування:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- Тип: run
- Параметри: key, userId
- Момент: після видалення відкликаного / простроченого BotKey; журнал активності та записи про затвердження зберігаються
- Точка спрацьовування:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- Тип: run
- Параметри: key
- Момент: після відкликання BotKey
- Точка спрацьовування:
  - `src/BotKeys.php` (run)

### bot.key.updated

- Тип: run
- Параметри: key, before, userId
- Момент: після зміни назви / платформ / дозволів BotKey; `before` — це publicRow до зміни
- Точка спрацьовування:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- Тип: filter
- Параметри: allowed, key, resource, audience
- Момент: під час перевірки, чи може ключ діяти з певним ресурсом; типи ресурсів, відмінні від sites (проєкти / репозиторії / канали), розширюються через цей хук
- Точка спрацьовування:
  - `src/BotScopes.php` (filter)

### bot.resources

- Тип: filter
- Параметри: items, audience, user, meta
- Момент: під час збирання списку ресурсів платформи на сторінці видачі ключів; якщо повернути масив (може бути порожнім), список бере на себе плагін; лише повернення null передає його provider з конфігурації сайту
- Точка спрацьовування:
  - `src/BotScopes.php` (filter)

### bot.scopes

- Тип: filter
- Параметри: audiences
- Момент: після збирання каталогу audience / scope для BotKey; плагін може додати scope екосистемних сайтів або змінити label / risk
- Точка спрацьовування:
  - `src/BotScopes.php` (filter)

### bot.verify

- Тип: filter
- Параметри: result, key, client
- Момент: після збирання та перед поверненням відповіді ресурсного сайту про перевірку BotKey; плагін може змінити рішення (за IP-діапазонами, за рівнем ризику)
- Точка спрацьовування:
  - `controllers/BotApiController.php` (filter)

### brand.data

- Тип: filter
- Параметри: data
- Момент: Після того як `Brand::all()` уперше завантажує `config/brand.php`; `data` — повний масив конфігурації бренду; повернення масиву замінює; фільтрується лише один раз і кешується
- Точка спрацьовування:
  - `src/Brand.php` (filter)

### error.page

- Тип: filter
- Параметри: html, code, message, id
- Момент: Після того як окрема сторінка помилки згенерувала HTML, і до виводу (`ErrorPage::show()` / неперехоплений виняток / фатальна помилка); `id` є лише для 5xx у режимі без налагодження. Повернення рядка замінює весь HTML сторінки
- Точка спрацьовування:
  - `src/ErrorPage.php` (filter)

### gate.check

- Тип: filter
- Параметри: allowed, ability, userId, context
- Момент: після того, як `Gate::userCan()` обчислив рішення для групи; плагін може змінити рішення (за IP-діапазонами, за перемикачами сайту); повернення булевого значення перекриває результат
- Точка спрацьовування:
  - `src/Gate.php` (filter)

### gate.groups

- Тип: filter
- Параметри: groups, userId
- Момент: Після того як `Gate::userGroups()` прочитав групи з бази, і до визначення дозволів; `groups` — список назв груп (в аноніма лише `*`); плагіни можуть за зовнішніми джерелами додавати або прибирати групи (корпоративне зіставлення SSO, ідентифікація за діапазоном IP тощо); повернення масиву замінює; недопустимі назви груп ігноруються
- Точка спрацьовування:
  - `src/Gate.php` (filter)

### http.headers

- Тип: filter
- Параметри: headers, kind
- Момент: перед виведенням відповіді; `kind` — це `view` / `json` / `redirect`. Повертається масив «назва => значення»; якщо значення знову масив, надсилається кілька заголовків з тим самим іменем. Лише додавання заголовків, статус-код не змінюється
- Точка спрацьовування:
  - `src/Response.php` (filter)

### login.methods

- Тип: filter
- Параметри: methods
- Момент: під час збирання способів входу на сторінці входу; плагін повертає елемент, щоб зареєструвати власний спосіб входу (id / готовий текст label / вхід url / logo необов'язковий / by — назва плагіна); сторінка входу показує його окремим варіантом, його можна зробити способом за замовчуванням
- Точка спрацьовування:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- Тип: filter
- Параметри: key, text, context
- Момент: перед аналізуванням NomenCode; повернути власний ключ кешу; за замовчуванням він формується з хешу таблиці директив і тексту
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- Тип: filter
- Параметри: ttl, context
- Момент: перед аналізуванням NomenCode; повернути кількість секунд кешування, 0 означає «не кешувати цього разу». `context` — це контекст, переданий викликачем
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- Тип: filter
- Параметри: directives
- Момент: під час збирання таблиці директив NomenCode; повернути `name => ['bare' => bool, 'strip' => bool]` або список name; аналізуються лише зареєстровані директиви
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- Тип: filter
- Параметри: functions
- Момент: під час збирання таблиці функцій NomenCode; повернути `name => callable`; плагін може додати рідні функції `{name:arg|arg}`
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.link

- Тип: filter
- Параметри: url, target, context
- Момент: під час аналізування рідного внутрішнього посилання `{link:ціль}`; повернути рядок URL; null означає, що посилання не розпізнане (рендериться як червоне посилання)
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- Тип: filter
- Параметри: key, target, context
- Момент: ключ кешу аналізування внутрішніх посилань; якщо контекст впливає на результат, додайте його до ключа
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- Тип: filter
- Параметри: ttl, target, context
- Момент: кеш аналізування внутрішніх посилань; повернути кількість секунд, 0 означає «не кешувати цього разу»
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- Тип: filter
- Параметри: parsed, context
- Момент: після завершення аналізування NomenCode або потрапляння в кеш; повернути структуру `text` / `directives`; результат можна змінити
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.render

- Тип: filter
- Параметри: html, context
- Момент: після рендерингу NomenCode в HTML, перед поверненням; можна змінити весь результат
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- Тип: filter
- Параметри: key, text, context
- Момент: ключ кешу рендерингу NomenCode; якщо контекст впливає на виведення, додайте його до ключа
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- Тип: filter
- Параметри: ttl, context
- Момент: кеш рендерингу NomenCode; повернути кількість секунд, 0 означає «не кешувати цього разу»
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- Тип: filter
- Параметри: tags
- Момент: під час збирання таблиці тегів NomenCode; повернути `name => callable`; плагін може додати рідні теги `{name}...{/name}`
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### nomencode.template

- Тип: filter
- Параметри: template, name, context
- Момент: під час розгортання `{{назва|параметр}}` береться текст шаблону; параметри — це назва шаблону та контекст; повернути рядок як джерело тексту; null означає, що такого шаблону немає (залишається оригінал)
- Точка спрацьовування:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- Тип: filter
- Параметри: signature
- Момент: після зміни тексту шаблону анулює старі кеші аналізування / рендерингу; повернути рядок, що представляє поточну версію шаблону
- Точка спрацьовування:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- Тип: filter
- Параметри: html, page
- Момент: під редактором Markdown в адмінці плагіна Pages; повернене значення виводиться як є, щоб додати редактору додаткові фрагменти форм
- Примітка: це власний хук плагіна Pages, ядро його не викликає; без увімкненого Pages цього хука немає.
- Точка спрацьовування: спрацьовує у плагіні Pages; вихідний код — у його власному репозиторії

### pages.content.before_save

- Тип: filter
- Параметри: data, existing, isNew
- Момент: перед записом плагіна Pages до бази; можна змінювати поля
- Точка спрацьовування: спрацьовує у плагіні Pages; вихідний код — у його власному репозиторії

### pages.content.deleted

- Тип: run
- Параметри: pageId, page, userId
- Момент: перед видаленням плагіном Pages
- Точка спрацьовування: спрацьовує у плагіні Pages; вихідний код — у його власному репозиторії

### pages.content.saved

- Тип: run
- Параметри: pageId, data, isNew, userId
- Момент: після збереження плагіном Pages
- Точка спрацьовування: спрацьовує у плагіні Pages; вихідний код — у його власному репозиторії

### permissions.changed

- Тип: run
- Параметри: event, context
- Момент: Після того як зміни правил дозволів / застосування ролей / власні групи / членство в групах користувачів записані в базу; `event` — це `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, а `context` містить відповідні поля group, ability, allowed, label, user_id, actor_id тощо; плагіни можуть за цим очищати кеш або синхронізувати зовнішні системи
- Точка спрацьовування:
  - `src/Permissions.php` (run, 8 місць)

### plugin.disabled

- Тип: run
- Параметри: slug, manifest
- Момент: після завершення вимкнення плагіна та перезапису списку enabled; дані та налаштування зберігаються
- Точка спрацьовування:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- Тип: run
- Параметри: slug, manifest, firstTime
- Момент: після завершення увімкнення плагіна та перезапису списку enabled; `firstTime` показує, чи встановлено вперше
- Точка спрацьовування:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- Тип: run
- Параметри: slug, manifest
- Момент: після першого увімкнення плагіна та завершення callback install (`plugins enable`; не при кожному запиті)
- Точка спрацьовування:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- Тип: run
- Параметри: slug, changed, before
- Момент: після успішного запису налаштувань плагіна; `changed` містить лише ключі, що справді змінилися; `before` — це повне значення до збереження
- Точка спрацьовування:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- Тип: run
- Параметри: slug, purge
- Момент: після видалення плагіна; `purge` === true означає, що файл конфігурації сайту вже видалено
- Точка спрацьовування:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- Тип: run
- Параметри: slug, from, to, manifest
- Момент: після зміни версії плагіна та завершення міграцій і callback upgrade (`plugins upgrade`)
- Точка спрацьовування:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- Тип: filter
- Параметри: screen, context
- Момент: перед виконанням дії, коли адміністратор перевіряє заявку на відновлення (схвалити / відхилити / надіслати посилання повторно); `context` містить action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Точка спрацьовування:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- Тип: filter
- Параметри: screen, context
- Момент: перед записом апеляції на відновлення до бази та надсиланням сповіщення; `context` містить user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block повертає на сторінку апеляції та зберігає заповнені дані
- Точка спрацьовування:
  - `controllers/RecoveryController.php` (filter)

### response.html

- Тип: filter
- Параметри: html, layout
- Момент: після рендерингу макета сторінки та `Url::filterHtml`, перед виведенням; підходить для обробки цілої сторінки: вставити аналітичний скрипт, змінити посилання по всьому сайту тощо
- Точка спрацьовування:
  - `src/Response.php` (filter)

### response.json

- Тип: filter
- Параметри: data, status, context
- Момент: `Response::json()` перед кодуванням і виводом; усі JSON-API, що йдуть через Response (зокрема /api/app/*, API адмінки, відповіді завантаження, коди підтвердження), проходять тут. `context` — method / path / ajax; повернення значення, відмінного від null, замінює дані відповіді, код стану тут не змінюється
- Точка спрацьовування:
  - `src/Response.php` (filter)

### response.minify

- Тип: filter
- Параметри: enabled, layout
- Момент: перед виведенням HTML сторінки; повернення false пропускає стиснення пробілів і відступів між тегами; вміст усередині `pre` / `textarea` / `script` / `style` не змінюється
- Точка спрацьовування:
  - `src/Response.php` (filter)

### response.redirect

- Тип: filter
- Параметри: url, status, context
- Момент: `Response::redirect()` перед надсиланням заголовка Location; `url` уже пройшов через `Url::to()`, а `context` — method / path / ajax. Повернення непорожнього рядка замінює підсумкову адресу перенаправлення
- Точка спрацьовування:
  - `src/Response.php` (filter)

### robots.txt

- Тип: filter
- Параметри: body
- Момент: перед виведенням `/robots.txt`; повернути повний текст
- Точка спрацьовування:
  - `public/index.php` (filter)

### schedule.budget

- Тип: filter
- Параметри: budget
- Момент: на початку `schedule run`; повернути, скільки секунд може зайняти цей heartbeat; мінімум — 5 секунд
- Точка спрацьовування:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- Тип: run
- Параметри: id, payload, dueAt, rowId
- Момент: після того, як `Schedule::soon()` записав завдання до таблиці черги; `rowId` — це id рядка черги
- Точка спрацьовування:
  - `src/Schedule.php` (run)

### schedule.handlers

- Тип: filter
- Параметри: handlers
- Момент: перед виконанням одноразових завдань із черги; повернути `id => callable(payload)`; лише зареєстровані завдання можна поставити в чергу на наступну хвилину через `Schedule::soon()`
- Точка спрацьовування:
  - `src/Schedule.php` (filter)

### schedule.run.after

- Тип: run
- Параметри: lines
- Момент: наприкінці `schedule run`; `lines` — це рядки журналу, які буде надруковано цього разу
- Точка спрацьовування:
  - `src/Schedule.php` (run)

### schedule.run.before

- Тип: run
- Параметри: budget
- Момент: на початку `schedule run`, перед виконанням будь-яких завдань; `budget` — це часовий бюджет цього запуску
- Точка спрацьовування:
  - `src/Schedule.php` (run)

### schedule.task.after

- Тип: run
- Параметри: id, source, status, error, seconds
- Момент: після виконання звичайного завдання або завдання з черги; `status` — це `ok` / `skipped` / `error`
- Точка спрацьовування:
  - `src/Schedule.php` (run, 2 місця)

### schedule.task.before

- Тип: run
- Параметри: id, source, payload
- Момент: перед виконанням звичайного завдання або завдання з черги; `source` — це `task` / `queue`; повернення false пропускає це завдання
- Точка спрацьовування:
  - `src/Schedule.php` (run, 2 місця)

### schedule.tasks

- Тип: filter
- Параметри: tasks
- Момент: під час збирання списку запланованих завдань (`schedule run`, сторінка налаштувань адмінки); повернути елемент, щоб зареєструвати власне завдання плагіна: id у форматі `slug.name`, інтервал — `every` (секунди) або `daily_at` (HH:MM), `run` — це callback
- Точка спрацьовування:
  - `src/Schedule.php` (filter)

### site.settings.get

- Тип: filter
- Параметри: value, key, default
- Момент: Коли `Settings::get()` читає окреме налаштування сайту; `value` — значення з бази або типове, `key` — назва налаштування, `default` — передане типове значення; повернення значення, відмінного від null, замінює результат
- Точка спрацьовування:
  - `src/Settings.php` (filter)

### sitemap.xml

- Тип: filter
- Параметри: xml
- Момент: перед виведенням `/sitemap.xml`; повернути повний XML
- Точка спрацьовування:
  - `public/index.php` (filter)

### sudo.commands

- Тип: filter
- Параметри: commands, actorId
- Момент: під час збирання таблиці команд sudo-терміналу (термінал адмінки, `php bin/nomen sudo`); повернути «назва команди => елемент», щоб додати власні команди; `run` елемента — це `(Commander $shell, array $args, array $flags)`; `actorId` — це поточний обліковий запис
- Точка спрацьовування:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- Тип: run
- Параметри: from, to, info
- Момент: під час першого звичайного запиту до сайту після успішного автоматичного оновлення (плагін уже запущено на новому коді); у процесі оновлення не спрацьовує; за одне оновлення — один раз
- Точка спрацьовування:
  - `src/AutoUpdate.php` (run)

### update.preflight

- Тип: filter
- Параметри: reason, offer, current
- Момент: після того, як автоматичне оновлення завантажило та перевірило пакет, перед перезаписом файлів; повернення непорожнього рядка перериває це оновлення (тоді плагін усе ще працює на старому коді, файли та база недоторкані, тому переривання безпечне)
- Точка спрацьовування:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- Тип: filter
- Параметри: mimes, kind, context
- Момент: Перед перевіркою справжнього MIME під час завантаження (аватар kind=avatars, значки застосунків / входу kind=develops, вкладення відновлення kind=recovery); поверніть масив дозволених MIME; порожній масив або не масив — використовується типове
- Точка спрацьовування:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- Тип: filter
- Параметри: bytes, kind, context
- Момент: Перед перевіркою верхньої межі розміру завантажуваного файлу; `bytes` — межа за замовчуванням / із конфігурації (аватари й значки 2MB, вкладення відновлення читають `config/recovery.php`); поверніть додатне ціле для перевизначення; 0 або не число — використовується типове
- Точка спрацьовування:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- Тип: filter
- Параметри: data, template, layout
- Момент: Перед тим як `Response::view()` відрендерить шаблон; `data` — масив змінних шаблону, який можна доповнювати, видаляти й змінювати; якщо повернене значення не масив, рендериться з вихідними даними
- Точка спрацьовування:
  - `src/Response.php` (filter)
