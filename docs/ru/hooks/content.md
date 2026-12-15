# Хуки: API контента и сайта

> Эта страница генерируется скриптом `code-scripts/docgen.php`; после изменения кода просто сгенерируйте её заново — ручные правки будут перезаписаны.
>
> Источник: `docs-internal/docmeta/hooks.json` и точки вызова `Hooks::filter` / `Hooks::emit` в коде

## Хуки этой группы

| Хук | Тип | Параметры | Момент |
|---|---|---|---|
| `activity.levels` | filter | levels | перед записью / отображением записей журнала активности; плагины добавляют свои цвета через «имя действия => white|blue|amber|red» |
| `api.request` | filter | params | после объединения параметров `/nomen-api` (`$_GET` + `$_POST`) и фильтрации по типу, перед проверкой format / action; можно изменять параметры или направлять по action |
| `api.response` | filter | data | перед кодированием обычного ответа `/nomen-api` в JSON; ответы с ошибками (`api.error`) сюда не попадают |
| `api.siteinfo` | filter | info, siprops, params | после сборки siteinfo для `/nomen-api` |
| `app.shell.props` | filter | props, userId, page | После того как оболочка SPA области приложения собирает полный набор props (viewer / brand / footerHtml / csrf / locales / page); общий для `/api/app/*` и первой загрузки; `page` — массив page / data текущей страницы. Возврат значения, отличного от null, заменяет все props |
| `asset.base_url` | filter | base, kind, config | когда `Assets::url()` определяет базовый адрес для типа ресурса; `base` — префикс, вычисленный из `config/assets.php` и `asset.kinds` (пустая строка = относительный путь сайта), `config` — загруженный массив конфигурации. Верните non-null, чтобы переопределить базу |
| `asset.deleted` | run | kind, file, context | после фактического удаления старого локального файла; сейчас срабатывает при смене аватара, `context` содержит user_id |
| `asset.kinds` | filter | kinds | при чтении таблицы типов загружаемых ресурсов; `kinds` сопоставляет тип => префикс сайта по умолчанию (по умолчанию avatars / develops / recovery); плагины могут добавлять типы или менять их префикс |
| `asset.stored` | run | kind, file, context | после записи загруженного файла; `file` указывается относительно `/assets/<kind>/` (вложения восстановления используют `id заявки/имя файла`), `context` содержит сведения об источнике (у аватаров user_id / previous; у вложений request_id / name) |
| `asset.url` | filter | url, kind, path, context | когда формируется URL загружаемого ресурса (аватары, значки приложений / входа, вложения восстановления аккаунта); `url` — уже собранный итоговый адрес, `kind` — `avatars` / `develops` / `recovery`, `path` указывается относительно `/assets/<kind>/`, `context` содержит `base` (внешний префикс, пустая строка = относительно сайта). Верните non-null, чтобы заменить итоговый URL |
| `bot.action` | filter | actions | после сборки списка действий BotKey этого сайта; плагины могут регистрировать, заменять или удалять действия |
| `bot.action.approval` | filter | needs, action, key, input | перед решением о необходимости одобрения действия; возврат true требует одобрения, false — выполняет напрямую (destructive-действия также выполняются напрямую) |
| `bot.approval.decide` | run | approval, approved | после того как пользователь одобрил или отклонил заявку BotKey |
| `bot.approval.ttl` | filter | seconds, key, scope, action | при создании события одобрения; настройте срок действия, ядро ограничивает его 60–3600 секундами |
| `bot.clients` | filter | clients | при чтении сопоставления «OAuth-клиент → выдаваемая платформа»; плагины могут добавлять свои клиенты без изменения конфигурации сайта |
| `bot.event` | run | event | после записи события BotKey; `event` — исходный массив (без исходного ключа) |
| `bot.key.create` | filter | plan, user, clientId | перед созданием BotKey; `plan` содержит name / platforms / expires_at / full_access, плагины могут ужесточить его или отклонить исключением, после изменений ядро проверяет заново |
| `bot.key.created` | run | key, user | после записи BotKey в базу данных; `key` — строка базы (без исходного ключа), на этом шаге плагины могут уведомлять или синхронизировать |
| `bot.key.deleted` | run | key, userId | после удаления отозванной / истёкшей BotKey; записи журнала активности и одобрений сохраняются |
| `bot.key.revoked` | run | key | после отзыва BotKey |
| `bot.key.updated` | run | key, before, userId | после изменения имени / платформ / прав BotKey; `before` — publicRow до изменения |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | при проверке, может ли ключ работать с ресурсом; типы ресурсов, отличные от sites (projects / repositories / channels), используют это расширение |
| `bot.resources` | filter | items, audience, user, meta | когда страница выдачи собирает список ресурсов платформы; возврат массива (возможно, пустого) передаёт управление плагину, возврат null переходит к provider из конфигурации сайта |
| `bot.scopes` | filter | audiences | после сборки каталога audience / scope BotKey; плагины могут добавлять scope сайтов экосистемы или изменять label / risk |
| `bot.verify` | filter | result, key, client | после сборки ответа проверки BotKey на сайте ресурсов, перед возвратом; плагины могут изменить решение (диапазоны IP, уровни риска) |
| `brand.data` | filter | data | После того как `Brand::all()` впервые загружает `config/brand.php`; `data` — полный массив конфигурации бренда; возврат массива заменяет; фильтруется один раз и кэшируется |
| `error.page` | filter | html, code, message, id | После того как отдельная страница ошибки сгенерировала HTML, и до вывода (`ErrorPage::show()` / неперехваченное исключение / фатальная ошибка); `id` есть только для 5xx в неотладочном режиме. Возврат строки заменяет весь HTML страницы |
| `gate.check` | filter | allowed, ability, userId, context | после того как `Gate::userCan()` вычислил решение группы; плагины могут изменить решение (по диапазону IP, по переключателю сайта), возврат булева значения переопределяет результат |
| `gate.groups` | filter | groups, userId | После того как `Gate::userGroups()` прочитал группы из базы, и до определения разрешений; `groups` — список имён групп (у анонима только `*`); плагины могут по внешним источникам добавлять или убирать группы (корпоративное сопоставление SSO, идентификация по диапазону IP и т. п.); возврат массива заменяет; недопустимые имена групп игнорируются |
| `http.headers` | filter | headers, kind | перед выводом ответа; `kind` — это `view` / `json` / `redirect`. Верните массив `name => value`; если значение само является массивом, отправляется несколько заголовков с одним именем. Только добавляет заголовки, не меняет код состояния |
| `login.methods` | filter | methods | когда страница входа собирает способы входа; плагины возвращают записи, регистрирующие свой способ (id / label готовый текст / вход url / logo необязательно / by отображаемое имя плагина), страница входа рендерит их как отдельные опции, которые можно сделать способом по умолчанию |
| `nomencode.cache.key` | filter | key, text, context | перед разбором NomenCode; верните собственный ключ кэша, по умолчанию генерируемый из таблицы директив и хэша текста |
| `nomencode.cache.ttl` | filter | ttl, context | перед разбором NomenCode; верните секунды кэширования, 0 означает не кэшировать в этот раз. `context` — контекст, переданный вызывающей стороной |
| `nomencode.directives` | filter | directives | при сборке таблицы директив NomenCode; верните `name => ['bare' => bool, 'strip' => bool]` или список name; разбираются только зарегистрированные директивы |
| `nomencode.functions` | filter | functions | при сборке таблицы функций NomenCode; верните `name => callable`, плагины могут добавлять встроенные функции `{name:arg|arg}` |
| `nomencode.link` | filter | url, target, context | при разрешении встроенной внутренней ссылки `{link:цель}`; верните строку URL, возврат null означает, что ссылка не разрешена (рендерится как красная ссылка) |
| `nomencode.link.cache.key` | filter | key, target, context | ключ кэша разрешения внутренних ссылок; добавляйте context в ключ, когда он влияет на результат разрешения |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | кэш разрешения внутренних ссылок; верните секунды, 0 означает не кэшировать в этот раз |
| `nomencode.parse` | filter | parsed, context | после завершения разбора NomenCode или попадания в кэш; получает структуру `text` / `directives`, может переписать результат |
| `nomencode.render` | filter | html, context | после рендеринга NomenCode в HTML, перед возвратом; может изменить весь результат |
| `nomencode.render.cache.key` | filter | key, text, context | ключ кэша рендеринга NomenCode; добавляйте context в ключ, когда он влияет на вывод |
| `nomencode.render.cache.ttl` | filter | ttl, context | кэш рендеринга NomenCode; верните секунды, 0 означает не кэшировать в этот раз |
| `nomencode.tags` | filter | tags | при сборке таблицы тегов NomenCode; верните `name => callable`, плагины могут добавлять встроенные теги `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | при раскрытии `{{имя\|аргументы}}` возьмите тело шаблона; аргументы — это имя шаблона и context, верните строку как источник тела, возврат null означает, что такого шаблона нет (сохраните исходный текст) |
| `nomencode.template.signature` | filter | signature | после изменения тела шаблона сделайте недействительными старые кэши разбора / рендеринга; верните строку, представляющую текущую версию шаблона |
| `pages.admin.editor.extras` | filter | html, page | под административным Markdown-редактором плагина Pages; возвращаемое значение выводится как есть, используется для добавления дополнительных фрагментов форм в редактор |
| `pages.content.before_save` | filter | data, existing, isNew | перед записью плагина Pages в базу данных; поля можно изменять |
| `pages.content.deleted` | run | pageId, page, userId | перед удалением плагином Pages |
| `pages.content.saved` | run | pageId, data, isNew, userId | после сохранения плагином Pages |
| `permissions.changed` | run | event, context | После того как изменения правил разрешений / применение ролей / пользовательские группы / членство в группах пользователей записаны в базу; `event` — `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, а `context` содержит соответствующие поля group, ability, allowed, label, user_id, actor_id и т. д.; плагины могут по этому сбрасывать кэш или синхронизировать внешние системы |
| `plugin.disabled` | run | slug, manifest | после отключения плагина и записи списка включённых обратно; данные и настройки всё ещё на месте |
| `plugin.enabled` | run | slug, manifest, firstTime | после включения плагина и записи списка включённых обратно; `firstTime` указывает, первая ли это установка |
| `plugin.installed` | run | slug, manifest | после первого включения плагина и завершения install-обратного вызова (`plugins enable`; не при каждом запросе) |
| `plugin.settings.saved` | run | slug, changed, before | после успешной записи настроек плагина; `changed` содержит только действительно изменившиеся ключи, `before` — полное значение до сохранения |
| `plugin.uninstalled` | run | slug, purge | после удаления плагина; `purge` true означает, что файл конфигурации сайта для него удалён |
| `plugin.upgraded` | run | slug, from, to, manifest | после изменения версии плагина и завершения миграций и upgrade-обратного вызова (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | перед тем как администратор выполнит действие при рассмотрении заявки на восстановление (одобрить / отклонить / переслать ссылку); `context` содержит action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | перед записью заявки на восстановление в базу данных и отправкой уведомлений; `context` содержит user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block возвращает на страницу заявки и сохраняет заполненное содержимое |
| `response.html` | filter | html, layout | после рендеринга макета страницы и выполнения `Url::filterHtml`, перед выводом; подходит для обработки всей страницы — например, внедрения аналитических скриптов или переписывания ссылок по всему сайту |
| `response.json` | filter | data, status, context | `Response::json()` перед кодированием и выводом; все JSON-API, идущие через Response (включая /api/app/*, API админки, ответы загрузки, коды подтверждения), проходят здесь. `context` — method / path / ajax; возврат значения, отличного от null, заменяет данные ответа, код состояния здесь не меняется |
| `response.minify` | filter | enabled, layout | перед выводом HTML страницы; возврат false пропускает минификацию пробелов и отступов между тегами; содержимое внутри `pre` / `textarea` / `script` / `style` не затрагивается |
| `response.redirect` | filter | url, status, context | `Response::redirect()` перед отправкой заголовка Location; `url` уже прошёл через `Url::to()`, `context` — method / path / ajax. Возврат непустой строки заменяет итоговый адрес перенаправления |
| `robots.txt` | filter | body | перед выводом `/robots.txt`; верните полное тело |
| `schedule.budget` | filter | budget | при запуске `schedule run`; верните секунды, которые может занять этот heartbeat, нижняя граница — 5 секунд |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | после того как `Schedule::soon()` записал задачу в таблицу очереди; `rowId` — id строки очереди |
| `schedule.handlers` | filter | handlers | перед выполнением одноразовых задач очереди; верните `id => callable(payload)`, только зарегистрированные задачи можно запланировать на следующую минуту через `Schedule::soon()` |
| `schedule.run.after` | run | lines | при завершении `schedule run`; `lines` — строки журнала для печати в этом запуске |
| `schedule.run.before` | run | budget | при запуске `schedule run`, перед выполнением любой задачи; `budget` — временной бюджет этого запуска |
| `schedule.task.after` | run | id, source, status, error, seconds | после выполнения обычной или очередной задачи; `status` — `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | перед выполнением обычной или очередной задачи; `source` — `task` / `queue`, возврат false пропускает эту задачу |
| `schedule.tasks` | filter | tasks | при сборке списка запланированных задач (`schedule run`, страница настроек администратора); верните записи, регистрирующие задачи плагина, id используют `slug.name`, интервалы записываются как `every` (секунды) или `daily_at` (HH:MM), `run` — обратный вызов |
| `site.settings.get` | filter | value, key, default | Когда `Settings::get()` читает отдельную настройку сайта; `value` — значение из базы или значение по умолчанию, `key` — имя настройки, `default` — переданное значение по умолчанию; возврат значения, отличного от null, заменяет результат |
| `sitemap.xml` | filter | xml | перед выводом `/sitemap.xml`; верните полный XML |
| `sudo.commands` | filter | commands, actorId | при сборке таблицы команд терминала sudo (административный терминал, `php bin/nomen sudo`); верните «имя команды => запись», чтобы добавить свои команды, `run` записи — `(Commander $shell, array $args, array $flags)`, `actorId` — текущая учётная запись |
| `update.completed` | run | from, to, info | при первом обычном запросе сайта после успешного автообновления (плагины запущены с новым кодом); внутри процесса обновления не срабатывает, срабатывает один раз за обновление |
| `update.preflight` | filter | reason, offer, current | перед тем как автообновление перезапишет файлы после загрузки и проверки пакета; возврат непустой строки прерывает это обновление (в этот момент плагины всё ещё работают на старом коде, а файлы и база данных целы, так что прерывание безопасно) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Перед проверкой реального MIME при загрузке (аватар kind=avatars, значки приложений / входа kind=develops, вложения восстановления kind=recovery); верните массив разрешённых MIME; пустой массив или не массив — используется значение по умолчанию |
| `upload.max_bytes` | filter | bytes, kind, context | Перед проверкой верхнего предела размера загружаемого файла; `bytes` — предел по умолчанию / из конфигурации (аватары и значки 2MB, вложения восстановления читают `config/recovery.php`); верните положительное целое для переопределения; 0 или не число — используется значение по умолчанию |
| `view.data` | filter | data, template, layout | Перед тем как `Response::view()` отрендерит шаблон; `data` — массив переменных шаблона, который можно дополнять, удалять и менять; если возвращаемое значение не массив, рендерится с исходными данными |

## Точки вызова

### activity.levels

- Тип: filter
- Параметры: levels
- Момент: перед записью / отображением записей журнала активности; плагины добавляют свои цвета через «имя действия => white|blue|amber|red»
- Точки вызова:
  - `src/ActivityLog.php` (filter)

### api.request

- Тип: filter
- Параметры: params
- Момент: после объединения параметров `/nomen-api` (`$_GET` + `$_POST`) и фильтрации по типу, перед проверкой format / action; можно изменять параметры или направлять по action
- Точки вызова:
  - `src/Api.php` (filter)

### api.response

- Тип: filter
- Параметры: data
- Момент: перед кодированием обычного ответа `/nomen-api` в JSON; ответы с ошибками (`api.error`) сюда не попадают
- Точки вызова:
  - `src/Api.php` (filter)

### api.siteinfo

- Тип: filter
- Параметры: info, siprops, params
- Момент: после сборки siteinfo для `/nomen-api`
- Точки вызова:
  - `src/Api/Core.php` (filter)

### app.shell.props

- Тип: filter
- Параметры: props, userId, page
- Момент: После того как оболочка SPA области приложения собирает полный набор props (viewer / brand / footerHtml / csrf / locales / page); общий для `/api/app/*` и первой загрузки; `page` — массив page / data текущей страницы. Возврат значения, отличного от null, заменяет все props
- Точки вызова:
  - `src/AppData.php` (filter)

### asset.base_url

- Тип: filter
- Параметры: base, kind, config
- Момент: когда `Assets::url()` определяет базовый адрес для типа ресурса; `base` — префикс, вычисленный из `config/assets.php` и `asset.kinds` (пустая строка = относительный путь сайта), `config` — загруженный массив конфигурации. Верните non-null, чтобы переопределить базу
- Точки вызова:
  - `src/Assets.php` (filter)

### asset.deleted

- Тип: run
- Параметры: kind, file, context
- Момент: после фактического удаления старого локального файла; сейчас срабатывает при смене аватара, `context` содержит user_id
- Точки вызова:
  - `src/Assets.php` (run)

### asset.kinds

- Тип: filter
- Параметры: kinds
- Момент: при чтении таблицы типов загружаемых ресурсов; `kinds` сопоставляет тип => префикс сайта по умолчанию (по умолчанию avatars / develops / recovery); плагины могут добавлять типы или менять их префикс
- Точки вызова:
  - `src/Assets.php` (filter)

### asset.stored

- Тип: run
- Параметры: kind, file, context
- Момент: после записи загруженного файла; `file` указывается относительно `/assets/<kind>/` (вложения восстановления используют `id заявки/имя файла`), `context` содержит сведения об источнике (у аватаров user_id / previous; у вложений request_id / name)
- Точки вызова:
  - `src/Assets.php` (run)

### asset.url

- Тип: filter
- Параметры: url, kind, path, context
- Момент: когда формируется URL загружаемого ресурса (аватары, значки приложений / входа, вложения восстановления аккаунта); `url` — уже собранный итоговый адрес, `kind` — `avatars` / `develops` / `recovery`, `path` указывается относительно `/assets/<kind>/`, `context` содержит `base` (внешний префикс, пустая строка = относительно сайта). Верните non-null, чтобы заменить итоговый URL
- Точки вызова:
  - `src/Assets.php` (filter)

### bot.action

- Тип: filter
- Параметры: actions
- Момент: после сборки списка действий BotKey этого сайта; плагины могут регистрировать, заменять или удалять действия
- Точки вызова:
  - `src/BotActions.php` (filter)

### bot.action.approval

- Тип: filter
- Параметры: needs, action, key, input
- Момент: перед решением о необходимости одобрения действия; возврат true требует одобрения, false — выполняет напрямую (destructive-действия также выполняются напрямую)
- Точки вызова:
  - `src/BotActions.php` (filter, 2 места)

### bot.approval.decide

- Тип: run
- Параметры: approval, approved
- Момент: после того как пользователь одобрил или отклонил заявку BotKey
- Точки вызова:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- Тип: filter
- Параметры: seconds, key, scope, action
- Момент: при создании события одобрения; настройте срок действия, ядро ограничивает его 60–3600 секундами
- Точки вызова:
  - `src/BotApprovals.php` (filter)

### bot.clients

- Тип: filter
- Параметры: clients
- Момент: при чтении сопоставления «OAuth-клиент → выдаваемая платформа»; плагины могут добавлять свои клиенты без изменения конфигурации сайта
- Точки вызова:
  - `src/BotScopes.php` (filter)

### bot.event

- Тип: run
- Параметры: event
- Момент: после записи события BotKey; `event` — исходный массив (без исходного ключа)
- Точки вызова:
  - `src/BotEvents.php` (run)

### bot.key.create

- Тип: filter
- Параметры: plan, user, clientId
- Момент: перед созданием BotKey; `plan` содержит name / platforms / expires_at / full_access, плагины могут ужесточить его или отклонить исключением, после изменений ядро проверяет заново
- Точки вызова:
  - `src/BotKeys.php` (filter)

### bot.key.created

- Тип: run
- Параметры: key, user
- Момент: после записи BotKey в базу данных; `key` — строка базы (без исходного ключа), на этом шаге плагины могут уведомлять или синхронизировать
- Точки вызова:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- Тип: run
- Параметры: key, userId
- Момент: после удаления отозванной / истёкшей BotKey; записи журнала активности и одобрений сохраняются
- Точки вызова:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- Тип: run
- Параметры: key
- Момент: после отзыва BotKey
- Точки вызова:
  - `src/BotKeys.php` (run)

### bot.key.updated

- Тип: run
- Параметры: key, before, userId
- Момент: после изменения имени / платформ / прав BotKey; `before` — publicRow до изменения
- Точки вызова:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- Тип: filter
- Параметры: allowed, key, resource, audience
- Момент: при проверке, может ли ключ работать с ресурсом; типы ресурсов, отличные от sites (projects / repositories / channels), используют это расширение
- Точки вызова:
  - `src/BotScopes.php` (filter)

### bot.resources

- Тип: filter
- Параметры: items, audience, user, meta
- Момент: когда страница выдачи собирает список ресурсов платформы; возврат массива (возможно, пустого) передаёт управление плагину, возврат null переходит к provider из конфигурации сайта
- Точки вызова:
  - `src/BotScopes.php` (filter)

### bot.scopes

- Тип: filter
- Параметры: audiences
- Момент: после сборки каталога audience / scope BotKey; плагины могут добавлять scope сайтов экосистемы или изменять label / risk
- Точки вызова:
  - `src/BotScopes.php` (filter)

### bot.verify

- Тип: filter
- Параметры: result, key, client
- Момент: после сборки ответа проверки BotKey на сайте ресурсов, перед возвратом; плагины могут изменить решение (диапазоны IP, уровни риска)
- Точки вызова:
  - `controllers/BotApiController.php` (filter)

### brand.data

- Тип: filter
- Параметры: data
- Момент: После того как `Brand::all()` впервые загружает `config/brand.php`; `data` — полный массив конфигурации бренда; возврат массива заменяет; фильтруется один раз и кэшируется
- Точки вызова:
  - `src/Brand.php` (filter)

### error.page

- Тип: filter
- Параметры: html, code, message, id
- Момент: После того как отдельная страница ошибки сгенерировала HTML, и до вывода (`ErrorPage::show()` / неперехваченное исключение / фатальная ошибка); `id` есть только для 5xx в неотладочном режиме. Возврат строки заменяет весь HTML страницы
- Точки вызова:
  - `src/ErrorPage.php` (filter)

### gate.check

- Тип: filter
- Параметры: allowed, ability, userId, context
- Момент: после того как `Gate::userCan()` вычислил решение группы; плагины могут изменить решение (по диапазону IP, по переключателю сайта), возврат булева значения переопределяет результат
- Точки вызова:
  - `src/Gate.php` (filter)

### gate.groups

- Тип: filter
- Параметры: groups, userId
- Момент: После того как `Gate::userGroups()` прочитал группы из базы, и до определения разрешений; `groups` — список имён групп (у анонима только `*`); плагины могут по внешним источникам добавлять или убирать группы (корпоративное сопоставление SSO, идентификация по диапазону IP и т. п.); возврат массива заменяет; недопустимые имена групп игнорируются
- Точки вызова:
  - `src/Gate.php` (filter)

### http.headers

- Тип: filter
- Параметры: headers, kind
- Момент: перед выводом ответа; `kind` — это `view` / `json` / `redirect`. Верните массив `name => value`; если значение само является массивом, отправляется несколько заголовков с одним именем. Только добавляет заголовки, не меняет код состояния
- Точки вызова:
  - `src/Response.php` (filter)

### login.methods

- Тип: filter
- Параметры: methods
- Момент: когда страница входа собирает способы входа; плагины возвращают записи, регистрирующие свой способ (id / label готовый текст / вход url / logo необязательно / by отображаемое имя плагина), страница входа рендерит их как отдельные опции, которые можно сделать способом по умолчанию
- Точки вызова:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- Тип: filter
- Параметры: key, text, context
- Момент: перед разбором NomenCode; верните собственный ключ кэша, по умолчанию генерируемый из таблицы директив и хэша текста
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- Тип: filter
- Параметры: ttl, context
- Момент: перед разбором NomenCode; верните секунды кэширования, 0 означает не кэшировать в этот раз. `context` — контекст, переданный вызывающей стороной
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- Тип: filter
- Параметры: directives
- Момент: при сборке таблицы директив NomenCode; верните `name => ['bare' => bool, 'strip' => bool]` или список name; разбираются только зарегистрированные директивы
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- Тип: filter
- Параметры: functions
- Момент: при сборке таблицы функций NomenCode; верните `name => callable`, плагины могут добавлять встроенные функции `{name:arg|arg}`
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.link

- Тип: filter
- Параметры: url, target, context
- Момент: при разрешении встроенной внутренней ссылки `{link:цель}`; верните строку URL, возврат null означает, что ссылка не разрешена (рендерится как красная ссылка)
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- Тип: filter
- Параметры: key, target, context
- Момент: ключ кэша разрешения внутренних ссылок; добавляйте context в ключ, когда он влияет на результат разрешения
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- Тип: filter
- Параметры: ttl, target, context
- Момент: кэш разрешения внутренних ссылок; верните секунды, 0 означает не кэшировать в этот раз
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- Тип: filter
- Параметры: parsed, context
- Момент: после завершения разбора NomenCode или попадания в кэш; получает структуру `text` / `directives`, может переписать результат
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.render

- Тип: filter
- Параметры: html, context
- Момент: после рендеринга NomenCode в HTML, перед возвратом; может изменить весь результат
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- Тип: filter
- Параметры: key, text, context
- Момент: ключ кэша рендеринга NomenCode; добавляйте context в ключ, когда он влияет на вывод
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- Тип: filter
- Параметры: ttl, context
- Момент: кэш рендеринга NomenCode; верните секунды, 0 означает не кэшировать в этот раз
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- Тип: filter
- Параметры: tags
- Момент: при сборке таблицы тегов NomenCode; верните `name => callable`, плагины могут добавлять встроенные теги `{name}...{/name}`
- Точки вызова:
  - `src/NomenCode.php` (filter)

### nomencode.template

- Тип: filter
- Параметры: template, name, context
- Момент: при раскрытии `{{имя\|аргументы}}` возьмите тело шаблона; аргументы — это имя шаблона и context, верните строку как источник тела, возврат null означает, что такого шаблона нет (сохраните исходный текст)
- Точки вызова:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- Тип: filter
- Параметры: signature
- Момент: после изменения тела шаблона сделайте недействительными старые кэши разбора / рендеринга; верните строку, представляющую текущую версию шаблона
- Точки вызова:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- Тип: filter
- Параметры: html, page
- Момент: под административным Markdown-редактором плагина Pages; возвращаемое значение выводится как есть, используется для добавления дополнительных фрагментов форм в редактор
- Примечание: это хук самого плагина Pages; ядро его не срабатывает. Без включённого Pages такого хука нет.
- Точки вызова: срабатывает на стороне плагина Pages; исходники лежат в его собственном репозитории

### pages.content.before_save

- Тип: filter
- Параметры: data, existing, isNew
- Момент: перед записью плагина Pages в базу данных; поля можно изменять
- Точки вызова: срабатывает на стороне плагина Pages; исходники лежат в его собственном репозитории

### pages.content.deleted

- Тип: run
- Параметры: pageId, page, userId
- Момент: перед удалением плагином Pages
- Точки вызова: срабатывает на стороне плагина Pages; исходники лежат в его собственном репозитории

### pages.content.saved

- Тип: run
- Параметры: pageId, data, isNew, userId
- Момент: после сохранения плагином Pages
- Точки вызова: срабатывает на стороне плагина Pages; исходники лежат в его собственном репозитории

### permissions.changed

- Тип: run
- Параметры: event, context
- Момент: После того как изменения правил разрешений / применение ролей / пользовательские группы / членство в группах пользователей записаны в базу; `event` — `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, а `context` содержит соответствующие поля group, ability, allowed, label, user_id, actor_id и т. д.; плагины могут по этому сбрасывать кэш или синхронизировать внешние системы
- Точки вызова:
  - `src/Permissions.php` (run, 8 мест)

### plugin.disabled

- Тип: run
- Параметры: slug, manifest
- Момент: после отключения плагина и записи списка включённых обратно; данные и настройки всё ещё на месте
- Точки вызова:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- Тип: run
- Параметры: slug, manifest, firstTime
- Момент: после включения плагина и записи списка включённых обратно; `firstTime` указывает, первая ли это установка
- Точки вызова:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- Тип: run
- Параметры: slug, manifest
- Момент: после первого включения плагина и завершения install-обратного вызова (`plugins enable`; не при каждом запросе)
- Точки вызова:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- Тип: run
- Параметры: slug, changed, before
- Момент: после успешной записи настроек плагина; `changed` содержит только действительно изменившиеся ключи, `before` — полное значение до сохранения
- Точки вызова:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- Тип: run
- Параметры: slug, purge
- Момент: после удаления плагина; `purge` true означает, что файл конфигурации сайта для него удалён
- Точки вызова:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- Тип: run
- Параметры: slug, from, to, manifest
- Момент: после изменения версии плагина и завершения миграций и upgrade-обратного вызова (`plugins upgrade`)
- Точки вызова:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- Тип: filter
- Параметры: screen, context
- Момент: перед тем как администратор выполнит действие при рассмотрении заявки на восстановление (одобрить / отклонить / переслать ссылку); `context` содержит action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Точки вызова:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- Тип: filter
- Параметры: screen, context
- Момент: перед записью заявки на восстановление в базу данных и отправкой уведомлений; `context` содержит user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block возвращает на страницу заявки и сохраняет заполненное содержимое
- Точки вызова:
  - `controllers/RecoveryController.php` (filter)

### response.html

- Тип: filter
- Параметры: html, layout
- Момент: после рендеринга макета страницы и выполнения `Url::filterHtml`, перед выводом; подходит для обработки всей страницы — например, внедрения аналитических скриптов или переписывания ссылок по всему сайту
- Точки вызова:
  - `src/Response.php` (filter)

### response.json

- Тип: filter
- Параметры: data, status, context
- Момент: `Response::json()` перед кодированием и выводом; все JSON-API, идущие через Response (включая /api/app/*, API админки, ответы загрузки, коды подтверждения), проходят здесь. `context` — method / path / ajax; возврат значения, отличного от null, заменяет данные ответа, код состояния здесь не меняется
- Точки вызова:
  - `src/Response.php` (filter)

### response.minify

- Тип: filter
- Параметры: enabled, layout
- Момент: перед выводом HTML страницы; возврат false пропускает минификацию пробелов и отступов между тегами; содержимое внутри `pre` / `textarea` / `script` / `style` не затрагивается
- Точки вызова:
  - `src/Response.php` (filter)

### response.redirect

- Тип: filter
- Параметры: url, status, context
- Момент: `Response::redirect()` перед отправкой заголовка Location; `url` уже прошёл через `Url::to()`, `context` — method / path / ajax. Возврат непустой строки заменяет итоговый адрес перенаправления
- Точки вызова:
  - `src/Response.php` (filter)

### robots.txt

- Тип: filter
- Параметры: body
- Момент: перед выводом `/robots.txt`; верните полное тело
- Точки вызова:
  - `public/index.php` (filter)

### schedule.budget

- Тип: filter
- Параметры: budget
- Момент: при запуске `schedule run`; верните секунды, которые может занять этот heartbeat, нижняя граница — 5 секунд
- Точки вызова:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- Тип: run
- Параметры: id, payload, dueAt, rowId
- Момент: после того как `Schedule::soon()` записал задачу в таблицу очереди; `rowId` — id строки очереди
- Точки вызова:
  - `src/Schedule.php` (run)

### schedule.handlers

- Тип: filter
- Параметры: handlers
- Момент: перед выполнением одноразовых задач очереди; верните `id => callable(payload)`, только зарегистрированные задачи можно запланировать на следующую минуту через `Schedule::soon()`
- Точки вызова:
  - `src/Schedule.php` (filter)

### schedule.run.after

- Тип: run
- Параметры: lines
- Момент: при завершении `schedule run`; `lines` — строки журнала для печати в этом запуске
- Точки вызова:
  - `src/Schedule.php` (run)

### schedule.run.before

- Тип: run
- Параметры: budget
- Момент: при запуске `schedule run`, перед выполнением любой задачи; `budget` — временной бюджет этого запуска
- Точки вызова:
  - `src/Schedule.php` (run)

### schedule.task.after

- Тип: run
- Параметры: id, source, status, error, seconds
- Момент: после выполнения обычной или очередной задачи; `status` — `ok` / `skipped` / `error`
- Точки вызова:
  - `src/Schedule.php` (run, 2 места)

### schedule.task.before

- Тип: run
- Параметры: id, source, payload
- Момент: перед выполнением обычной или очередной задачи; `source` — `task` / `queue`, возврат false пропускает эту задачу
- Точки вызова:
  - `src/Schedule.php` (run, 2 места)

### schedule.tasks

- Тип: filter
- Параметры: tasks
- Момент: при сборке списка запланированных задач (`schedule run`, страница настроек администратора); верните записи, регистрирующие задачи плагина, id используют `slug.name`, интервалы записываются как `every` (секунды) или `daily_at` (HH:MM), `run` — обратный вызов
- Точки вызова:
  - `src/Schedule.php` (filter)

### site.settings.get

- Тип: filter
- Параметры: value, key, default
- Момент: Когда `Settings::get()` читает отдельную настройку сайта; `value` — значение из базы или значение по умолчанию, `key` — имя настройки, `default` — переданное значение по умолчанию; возврат значения, отличного от null, заменяет результат
- Точки вызова:
  - `src/Settings.php` (filter)

### sitemap.xml

- Тип: filter
- Параметры: xml
- Момент: перед выводом `/sitemap.xml`; верните полный XML
- Точки вызова:
  - `public/index.php` (filter)

### sudo.commands

- Тип: filter
- Параметры: commands, actorId
- Момент: при сборке таблицы команд терминала sudo (административный терминал, `php bin/nomen sudo`); верните «имя команды => запись», чтобы добавить свои команды, `run` записи — `(Commander $shell, array $args, array $flags)`, `actorId` — текущая учётная запись
- Точки вызова:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- Тип: run
- Параметры: from, to, info
- Момент: при первом обычном запросе сайта после успешного автообновления (плагины запущены с новым кодом); внутри процесса обновления не срабатывает, срабатывает один раз за обновление
- Точки вызова:
  - `src/AutoUpdate.php` (run)

### update.preflight

- Тип: filter
- Параметры: reason, offer, current
- Момент: перед тем как автообновление перезапишет файлы после загрузки и проверки пакета; возврат непустой строки прерывает это обновление (в этот момент плагины всё ещё работают на старом коде, а файлы и база данных целы, так что прерывание безопасно)
- Точки вызова:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- Тип: filter
- Параметры: mimes, kind, context
- Момент: Перед проверкой реального MIME при загрузке (аватар kind=avatars, значки приложений / входа kind=develops, вложения восстановления kind=recovery); верните массив разрешённых MIME; пустой массив или не массив — используется значение по умолчанию
- Точки вызова:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- Тип: filter
- Параметры: bytes, kind, context
- Момент: Перед проверкой верхнего предела размера загружаемого файла; `bytes` — предел по умолчанию / из конфигурации (аватары и значки 2MB, вложения восстановления читают `config/recovery.php`); верните положительное целое для переопределения; 0 или не число — используется значение по умолчанию
- Точки вызова:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- Тип: filter
- Параметры: data, template, layout
- Момент: Перед тем как `Response::view()` отрендерит шаблон; `data` — массив переменных шаблона, который можно дополнять, удалять и менять; если возвращаемое значение не массив, рендерится с исходными данными
- Точки вызова:
  - `src/Response.php` (filter)
