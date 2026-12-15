# Hooki: treść i API witryny

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu wygeneruj ją ponownie — ręczne zmiany zostaną nadpisane.
>
> Źródło: `docs-internal/docmeta/hooks.json` oraz miejsca wywołań `Hooks::filter` / `Hooks::emit` w kodzie

## Hooki w tej grupie

| Hook | Typ | Parametry | Kiedy |
|---|---|---|---|
| `activity.levels` | filter | levels | przed zapisem / wyświetleniem wpisów dziennika aktywności; wtyczki dodają własne kolory przez "nazwa akcji => white|blue|amber|red" |
| `api.request` | filter | params | po scaleniu parametrów `/nomen-api` (`$_GET` + `$_POST`) i filtrowaniu po typie, przed walidacją format / action; można zmienić parametry lub rozdzielić według action |
| `api.response` | filter | data | przed zakodowaniem normalnej odpowiedzi `/nomen-api` do JSON; odpowiedzi błędów (`api.error`) nie przechodzą tędy |
| `api.siteinfo` | filter | info, siprops, params | po złożeniu siteinfo w `/nomen-api` |
| `app.shell.props` | filter | props, userId, page | Po złożeniu kompletnych props (viewer / brand / footerHtml / csrf / locales / page) przez powłokę SPA obszaru aplikacji; `/api/app/*` i pierwszy ekran korzystają z tego samego, `page` to tablica page / data bieżącej strony. Zwrócenie wartości innej niż null zastępuje całe props |
| `asset.base_url` | filter | base, kind, config | gdy `Assets::url()` ustala bazę dla typu zasobu; `base` to prefiks wyliczony z `config/assets.php` i `asset.kinds` (pusty ciąg = ścieżka względna witryny), `config` to wczytana tablica konfiguracji. Zwróć wartość różną od null, aby nadpisać bazę |
| `asset.deleted` | run | kind, file, context | po faktycznym usunięciu starego pliku lokalnego; obecnie wywoływane przy zmianie awatara, `context` zawiera user_id |
| `asset.kinds` | filter | kinds | podczas odczytu tabeli typów przesłanych zasobów; `kinds` mapuje typ => domyślny prefiks witryny (domyślnie avatars / develops / recovery); wtyczki mogą dodawać typy lub zmieniać ich prefiks |
| `asset.stored` | run | kind, file, context | po zapisaniu przesłanego pliku; `file` jest względem `/assets/<kind>/` (załączniki odzyskiwania używają `id zgłoszenia/nazwa pliku`), `context` zawiera informacje o źródle (awatary: user_id / previous; załączniki: request_id / name) |
| `asset.url` | filter | url, kind, path, context | gdy generowany jest URL przesłanego zasobu (awatary, ikony aplikacji / logowania, załączniki odzyskiwania konta); `url` to już złożony końcowy adres, `kind` to `avatars` / `develops` / `recovery`, `path` jest względem `/assets/<kind>/`, `context` zawiera `base` (zewnętrzny prefiks, pusty ciąg = względny do witryny). Zwróć wartość różną od null, aby zastąpić końcowy URL |
| `bot.action` | filter | actions | po złożeniu listy akcji BotKey tej witryny; wtyczki mogą rejestrować, zastępować lub usuwać akcje |
| `bot.action.approval` | filter | needs, action, key, input | przed podjęciem decyzji, czy akcja wymaga zatwierdzenia; zwrócenie true wymusza zatwierdzenie, false wykonuje bezpośrednio (akcje destructive również wykonują się bezpośrednio) |
| `bot.approval.decide` | run | approval, approved | po zatwierdzeniu lub odrzuceniu zatwierdzenia BotKey przez użytkownika |
| `bot.approval.ttl` | filter | seconds, key, scope, action | podczas tworzenia zdarzenia zatwierdzenia; dostosuj okres ważności, rdzeń ogranicza go do 60–3600 sekund |
| `bot.clients` | filter | clients | podczas odczytu mapowania "klient OAuth → platformy, dla których można wydawać"; wtyczki mogą dodać własnych klientów bez zmiany konfiguracji witryny |
| `bot.event` | run | event | po zapisaniu zdarzenia BotKey; `event` to surowa tablica (bez oryginalnego klucza) |
| `bot.key.create` | filter | plan, user, clientId | przed utworzeniem BotKey; `plan` zawiera name / platforms / expires_at / full_access, wtyczki mogą je zaostrzyć lub odrzucić, zgłaszając wyjątek; po zmianach rdzeń i tak ponownie to zweryfikuje |
| `bot.key.created` | run | key, user | po zapisaniu BotKey do bazy danych; `key` to wiersz bazy danych (bez oryginalnego klucza), wtyczki mogą w tym kroku wysyłać powiadomienia lub synchronizować |
| `bot.key.deleted` | run | key, userId | po usunięciu cofniętego / wygasłego BotKey; wpisy dziennika aktywności i rekordy zatwierdzeń zostają zachowane |
| `bot.key.revoked` | run | key | po cofnięciu BotKey |
| `bot.key.updated` | run | key, before, userId | po zmianie nazwy / platform / uprawnień BotKey; `before` to publicRow sprzed zmiany |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | podczas sprawdzania, czy klucz może operować na zasobie; typy zasobów inne niż sites (projekty / repozytoria / kanały) korzystają z tego rozszerzenia |
| `bot.resources` | filter | items, audience, user, meta | gdy strona wydawania składa listę zasobów platformy; zwrócenie tablicy (może być pusta) przekazuje kontrolę wtyczce, tylko przy null używany jest dostawca z konfiguracji witryny |
| `bot.scopes` | filter | audiences | po złożeniu katalogu audience / scope BotKey; wtyczki mogą dodać scope witryn ekosystemu lub zmienić label / risk |
| `bot.verify` | filter | result, key, client | po złożeniu odpowiedzi witryny zasobów na weryfikację BotKey, przed jej zwróceniem; wtyczki mogą zmienić werdykt (zakresy IP, poziomy ryzyka) |
| `brand.data` | filter | data | `Brand::all()` po pierwszym wczytaniu `config/brand.php`; `data` to pełna tablica konfiguracji marki, zwrócenie tablicy ją zastępuje; filtrowane jest tylko raz i cache'owane |
| `error.page` | filter | html, code, message, id | Po wygenerowaniu HTML przez samodzielną stronę błędu i przed wypisaniem (`ErrorPage::show()` / nieprzechwycony wyjątek / błąd krytyczny); `id` istnieje tylko dla 5xx w trybie nie-debug. Zwrócenie łańcucha zastępuje cały HTML strony |
| `gate.check` | filter | allowed, ability, userId, context | po obliczeniu decyzji grupy przez `Gate::userCan()`; wtyczki mogą zmienić werdykt (według zakresu IP, według przełącznika witryny) i nadpisać wynik wartością logiczną |
| `gate.groups` | filter | groups, userId | Po odczytaniu grup z bazy danych przez `Gate::userGroups()` i przed oceną uprawnień; `groups` to lista nazw grup (dla anonimowych tylko `*`), wtyczki mogą dodawać lub usuwać grupy na podstawie źródeł zewnętrznych (mapowanie firmowego SSO, tożsamość według zakresu IP itp.), zwrócenie tablicy ją zastępuje; nieprawidłowe nazwy grup są ignorowane |
| `http.headers` | filter | headers, kind | przed wypisaniem odpowiedzi; `kind` to `view` / `json` / `redirect`. Zwróć tablicę `nazwa => wartość`; jeśli wartość sama jest tablicą, wysyłanych jest wiele nagłówków o tej samej nazwie. Tylko dodawaj nagłówki, nie zmieniaj kodu statusu |
| `login.methods` | filter | methods | gdy strona logowania składa metody logowania; wtyczki zwracają pozycje rejestrujące własną metodę (id / gotowy tekst label / wejście url / opcjonalne logo / by nazwa wyświetlana wtyczki), strona logowania renderuje je jako osobne opcje, które można ustawić jako metodę domyślną |
| `nomencode.cache.key` | filter | key, text, context | przed parsowaniem NomenCode; zwróć niestandardowy klucz pamięci podręcznej, domyślnie generowany na podstawie tabeli dyrektyw i hasha tekstu |
| `nomencode.cache.ttl` | filter | ttl, context | przed parsowaniem NomenCode; zwróć sekundy pamięci podręcznej, 0 oznacza brak cache dla tego wywołania. `context` to kontekst przekazany przez wywołującego |
| `nomencode.directives` | filter | directives | gdy składana jest tabela dyrektyw NomenCode; zwróć `name => ['bare' => bool, 'strip' => bool]` lub listę nazw; przetwarzane są tylko zarejestrowane dyrektywy |
| `nomencode.functions` | filter | functions | gdy składana jest tabela funkcji NomenCode; zwróć `name => callable`, wtyczki mogą dodać natywne funkcje `{name:arg|arg}` |
| `nomencode.link` | filter | url, target, context | podczas rozwiązywania natywnego linku wewnętrznego `{link:cel}`; zwróć ciąg URL, zwrócenie null oznacza, że link nie został rozwiązany (renderowany jako czerwony link) |
| `nomencode.link.cache.key` | filter | key, target, context | klucz pamięci podręcznej rozwiązywania linków wewnętrznych; dodaj kontekst do klucza, gdy wpływa on na wynik rozwiązywania |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | pamięć podręczna rozwiązywania linków wewnętrznych; zwróć sekundy, 0 oznacza brak cache dla tego wywołania |
| `nomencode.parse` | filter | parsed, context | po zakończeniu parsowania NomenCode lub trafieniu w pamięć podręczną; otrzymuje strukturę `text` / `directives` i może przepisać wynik |
| `nomencode.render` | filter | html, context | po zrenderowaniu NomenCode do HTML, przed zwróceniem; można zmienić cały wynik |
| `nomencode.render.cache.key` | filter | key, text, context | klucz pamięci podręcznej renderowania NomenCode; dodaj kontekst do klucza, gdy wpływa on na wynik |
| `nomencode.render.cache.ttl` | filter | ttl, context | pamięć podręczna renderowania NomenCode; zwróć sekundy, 0 oznacza brak cache dla tego wywołania |
| `nomencode.tags` | filter | tags | gdy składana jest tabela tagów NomenCode; zwróć `name => callable`, wtyczki mogą dodać natywne tagi `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | podczas rozwijania `{{nazwa\|args}}` pobierana jest treść szablonu; args to nazwa szablonu i kontekst, zwróć ciąg jako źródło treści, zwrócenie null oznacza brak takiego szablonu (zachowaj oryginalny tekst) |
| `nomencode.template.signature` | filter | signature | po zmianie treści szablonu unieważnij stare pamięci podręczne parsowania / renderowania; zwróć ciąg reprezentujący bieżącą wersję szablonu |
| `pages.admin.editor.extras` | filter | html, page | pod edytorem Markdown w panelu administracyjnym wtyczki Pages; zwracana wartość jest wypisywana bez zmian i służy do dodania dodatkowych fragmentów formularza do edytora |
| `pages.content.before_save` | filter | data, existing, isNew | przed zapisem do bazy przez wtyczkę Pages; można zmienić pola |
| `pages.content.deleted` | run | pageId, page, userId | przed usunięciem przez wtyczkę Pages |
| `pages.content.saved` | run | pageId, data, isNew, userId | po zapisaniu przez wtyczkę Pages |
| `permissions.changed` | run | event, context | Po zapisaniu w bazie zmiany reguły uprawnień / zastosowania roli / grupy niestandardowej / przynależności do grupy użytkownika; `event` to `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, a `context` niesie odpowiednie pola group, ability, allowed, label, user_id, actor_id itp.; wtyczki mogą na tej podstawie czyścić cache lub synchronizować systemy zewnętrzne |
| `plugin.disabled` | run | slug, manifest | po wyłączeniu wtyczki i zapisaniu listy enabled; dane i ustawienia nadal są obecne |
| `plugin.enabled` | run | slug, manifest, firstTime | po włączeniu wtyczki i zapisaniu listy enabled; `firstTime` wskazuje, czy jest to pierwsza instalacja |
| `plugin.installed` | run | slug, manifest | po pierwszym włączeniu wtyczki i zakończeniu wywołania zwrotnego install (`plugins enable`; nie przy każdym żądaniu) |
| `plugin.settings.saved` | run | slug, changed, before | po pomyślnym zapisaniu ustawień wtyczki; `changed` zawiera tylko faktycznie zmienione klucze, `before` to pełna wartość sprzed zapisania |
| `plugin.uninstalled` | run | slug, purge | po odinstalowaniu wtyczki; `purge` true oznacza, że plik konfiguracyjny witryny dla niej został usunięty |
| `plugin.upgraded` | run | slug, from, to, manifest | po zmianie numeru wersji wtyczki i zakończeniu migracji oraz wywołania zwrotnego upgrade (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | przed wykonaniem akcji przez administratora podczas przeglądania wniosku o odzyskanie (zatwierdź / odrzuć / wyślij link ponownie); `context` zawiera action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | przed zapisaniem wniosku o odzyskanie do bazy danych i wysłaniem powiadomień; `context` zawiera user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block wraca na stronę wniosku i zachowuje wypełnioną treść |
| `response.html` | filter | html, layout | po zrenderowaniu układu strony i wykonaniu `Url::filterHtml`, przed wypisaniem; odpowiedni do przetwarzania całych stron, np. wstrzykiwania skryptów analitycznych lub przepisywania linków w całej witrynie |
| `response.json` | filter | data, status, context | Przed zakodowaniem i wypisaniem przez `Response::json()`; wszystkie endpointy JSON przechodzące przez Response (w tym /api/app/*, endpointy panelu, odpowiedzi uploadu, kody weryfikacyjne) przechodzą tędy. `context` to method / path / ajax; zwrócenie wartości innej niż null zastępuje dane odpowiedzi, kodu statusu nie zmienia się tutaj |
| `response.minify` | filter | enabled, layout | przed wypisaniem HTML strony; zwrócenie false pomija minifikację białych znaków i wcięć między tagami; zawartość wewnątrz `pre` / `textarea` / `script` / `style` nie jest zmieniana |
| `response.redirect` | filter | url, status, context | Przed wysłaniem nagłówka Location przez `Response::redirect()`; `url` przeszedł już przez `Url::to()`, `context` to method / path / ajax. Zwrócenie niepustego łańcucha zastępuje docelowy adres przekierowania |
| `robots.txt` | filter | body | przed wypisaniem `/robots.txt`; zwróć pełną treść |
| `schedule.budget` | filter | budget | gdy startuje `schedule run`; zwróć sekundy, które ten heartbeat może zająć, z dolną granicą 5 sekund |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | po zapisaniu zadania do tabeli kolejki przez `Schedule::soon()`; `rowId` to id wiersza kolejki |
| `schedule.handlers` | filter | handlers | przed wykonaniem jednorazowych zadań kolejki; zwróć `id => callable(payload)`, tylko zarejestrowane zadania można zaplanować na następną minutę za pomocą `Schedule::soon()` |
| `schedule.run.after` | run | lines | gdy kończy się `schedule run`; `lines` to wiersze dziennika do wydrukowania w tej rundzie |
| `schedule.run.before` | run | budget | gdy startuje `schedule run`, przed wykonaniem jakichkolwiek zadań; `budget` to budżet czasu tej rundy |
| `schedule.task.after` | run | id, source, status, error, seconds | po wykonaniu zwykłego zadania lub zadania kolejki; `status` to `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | przed wykonaniem zwykłego zadania lub zadania kolejki; `source` to `task` / `queue`, zwrócenie false pomija to zadanie |
| `schedule.tasks` | filter | tasks | gdy składana jest lista zadań zaplanowanych (`schedule run`, strona ustawień panelu administracyjnego); zwróć pozycje rejestrujące własne zadania wtyczki, id używają `slug.name`, interwały zapisywane są jako `every` (sekundy) lub `daily_at` (HH:MM), `run` to wywołanie zwrotne |
| `site.settings.get` | filter | value, key, default | Gdy `Settings::get()` odczytuje pojedyncze ustawienie strony; `value` to wartość z bazy lub wartość domyślna, `key` to nazwa ustawienia, `default` to przekazana wartość domyślna; zwrócenie wartości innej niż null zastępuje wynik |
| `sitemap.xml` | filter | xml | przed wypisaniem `/sitemap.xml`; zwróć pełny XML |
| `sudo.commands` | filter | commands, actorId | gdy składana jest tabela poleceń terminala sudo (terminal w panelu administracyjnym, `php bin/nomen sudo`); zwróć "nazwa polecenia => pozycja tabeli", aby dodać własne polecenia, `run` pozycji to `(Commander $shell, array $args, array $flags)`, `actorId` to bieżące konto |
| `update.completed` | run | from, to, info | przy pierwszym normalnym żądaniu witryny po udanej automatycznej aktualizacji (wtyczki uruchomione z nowym kodem); nie jest wyzwalane wewnątrz procesu aktualizacji, odpala się raz na aktualizację |
| `update.preflight` | filter | reason, offer, current | przed nadpisaniem plików przez automatyczną aktualizację po pobraniu i zweryfikowaniu pakietu; zwrócenie niepustego ciągu przerywa tę aktualizację (wtyczki działają wtedy nadal na starym kodzie, a pliki i baza danych są nienaruszone, więc przerwanie jest bezpieczne) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Przed sprawdzeniem rzeczywistego MIME przy wysyłaniu (awatary kind=avatars, ikony aplikacji / logowania kind=develops, załączniki odzyskiwania kind=recovery); zwróć tablicę dozwolonych typów MIME, pusta tablica lub wartość niebędąca tablicą jest traktowana jako domyślna |
| `upload.max_bytes` | filter | bytes, kind, context | Przed sprawdzeniem limitu rozmiaru wysyłanego pliku; `bytes` to domyślny / skonfigurowany limit (awatary i ikony 2MB, załączniki odzyskiwania czytają `config/recovery.php`), zwróć dodatnią liczbę całkowitą, by go nadpisać; 0 lub wartość nieliczbowa jest traktowana jako domyślna |
| `view.data` | filter | data, template, layout | Przed wyrenderowaniem szablonu przez `Response::view()`; `data` to tablica zmiennych szablonu, którą można dodawać, usuwać i zmieniać; jeśli zwrócona wartość nie jest tablicą, renderowane są pierwotne dane |

## Miejsca wywołań

### activity.levels

- Typ: filter
- Parametry: levels
- Kiedy: przed zapisem / wyświetleniem wpisów dziennika aktywności; wtyczki dodają własne kolory przez "nazwa akcji => white|blue|amber|red"
- Miejsca wywołań:
  - `src/ActivityLog.php` (filter)

### api.request

- Typ: filter
- Parametry: params
- Kiedy: po scaleniu parametrów `/nomen-api` (`$_GET` + `$_POST`) i filtrowaniu po typie, przed walidacją format / action; można zmienić parametry lub rozdzielić według action
- Miejsca wywołań:
  - `src/Api.php` (filter)

### api.response

- Typ: filter
- Parametry: data
- Kiedy: przed zakodowaniem normalnej odpowiedzi `/nomen-api` do JSON; odpowiedzi błędów (`api.error`) nie przechodzą tędy
- Miejsca wywołań:
  - `src/Api.php` (filter)

### api.siteinfo

- Typ: filter
- Parametry: info, siprops, params
- Kiedy: po złożeniu siteinfo w `/nomen-api`
- Miejsca wywołań:
  - `src/Api/Core.php` (filter)

### app.shell.props

- Typ: filter
- Parametry: props, userId, page
- Kiedy: Po złożeniu kompletnych props (viewer / brand / footerHtml / csrf / locales / page) przez powłokę SPA obszaru aplikacji; `/api/app/*` i pierwszy ekran korzystają z tego samego, `page` to tablica page / data bieżącej strony. Zwrócenie wartości innej niż null zastępuje całe props
- Miejsca wywołań:
  - `src/AppData.php` (filter)

### asset.base_url

- Typ: filter
- Parametry: base, kind, config
- Kiedy: gdy `Assets::url()` ustala bazę dla typu zasobu; `base` to prefiks wyliczony z `config/assets.php` i `asset.kinds` (pusty ciąg = ścieżka względna witryny), `config` to wczytana tablica konfiguracji. Zwróć wartość różną od null, aby nadpisać bazę
- Miejsca wywołań:
  - `src/Assets.php` (filter)

### asset.deleted

- Typ: run
- Parametry: kind, file, context
- Kiedy: po faktycznym usunięciu starego pliku lokalnego; obecnie wywoływane przy zmianie awatara, `context` zawiera user_id
- Miejsca wywołań:
  - `src/Assets.php` (run)

### asset.kinds

- Typ: filter
- Parametry: kinds
- Kiedy: podczas odczytu tabeli typów przesłanych zasobów; `kinds` mapuje typ => domyślny prefiks witryny (domyślnie avatars / develops / recovery); wtyczki mogą dodawać typy lub zmieniać ich prefiks
- Miejsca wywołań:
  - `src/Assets.php` (filter)

### asset.stored

- Typ: run
- Parametry: kind, file, context
- Kiedy: po zapisaniu przesłanego pliku; `file` jest względem `/assets/<kind>/` (załączniki odzyskiwania używają `id zgłoszenia/nazwa pliku`), `context` zawiera informacje o źródle (awatary: user_id / previous; załączniki: request_id / name)
- Miejsca wywołań:
  - `src/Assets.php` (run)

### asset.url

- Typ: filter
- Parametry: url, kind, path, context
- Kiedy: gdy generowany jest URL przesłanego zasobu (awatary, ikony aplikacji / logowania, załączniki odzyskiwania konta); `url` to już złożony końcowy adres, `kind` to `avatars` / `develops` / `recovery`, `path` jest względem `/assets/<kind>/`, `context` zawiera `base` (zewnętrzny prefiks, pusty ciąg = względny do witryny). Zwróć wartość różną od null, aby zastąpić końcowy URL
- Miejsca wywołań:
  - `src/Assets.php` (filter)

### bot.action

- Typ: filter
- Parametry: actions
- Kiedy: po złożeniu listy akcji BotKey tej witryny; wtyczki mogą rejestrować, zastępować lub usuwać akcje
- Miejsca wywołań:
  - `src/BotActions.php` (filter)

### bot.action.approval

- Typ: filter
- Parametry: needs, action, key, input
- Kiedy: przed podjęciem decyzji, czy akcja wymaga zatwierdzenia; zwrócenie true wymusza zatwierdzenie, false wykonuje bezpośrednio (akcje destructive również wykonują się bezpośrednio)
- Miejsca wywołań:
  - `src/BotActions.php` (filter, 2 miejsca)

### bot.approval.decide

- Typ: run
- Parametry: approval, approved
- Kiedy: po zatwierdzeniu lub odrzuceniu zatwierdzenia BotKey przez użytkownika
- Miejsca wywołań:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- Typ: filter
- Parametry: seconds, key, scope, action
- Kiedy: podczas tworzenia zdarzenia zatwierdzenia; dostosuj okres ważności, rdzeń ogranicza go do 60–3600 sekund
- Miejsca wywołań:
  - `src/BotApprovals.php` (filter)

### bot.clients

- Typ: filter
- Parametry: clients
- Kiedy: podczas odczytu mapowania "klient OAuth → platformy, dla których można wydawać"; wtyczki mogą dodać własnych klientów bez zmiany konfiguracji witryny
- Miejsca wywołań:
  - `src/BotScopes.php` (filter)

### bot.event

- Typ: run
- Parametry: event
- Kiedy: po zapisaniu zdarzenia BotKey; `event` to surowa tablica (bez oryginalnego klucza)
- Miejsca wywołań:
  - `src/BotEvents.php` (run)

### bot.key.create

- Typ: filter
- Parametry: plan, user, clientId
- Kiedy: przed utworzeniem BotKey; `plan` zawiera name / platforms / expires_at / full_access, wtyczki mogą je zaostrzyć lub odrzucić, zgłaszając wyjątek; po zmianach rdzeń i tak ponownie to zweryfikuje
- Miejsca wywołań:
  - `src/BotKeys.php` (filter)

### bot.key.created

- Typ: run
- Parametry: key, user
- Kiedy: po zapisaniu BotKey do bazy danych; `key` to wiersz bazy danych (bez oryginalnego klucza), wtyczki mogą w tym kroku wysyłać powiadomienia lub synchronizować
- Miejsca wywołań:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- Typ: run
- Parametry: key, userId
- Kiedy: po usunięciu cofniętego / wygasłego BotKey; wpisy dziennika aktywności i rekordy zatwierdzeń zostają zachowane
- Miejsca wywołań:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- Typ: run
- Parametry: key
- Kiedy: po cofnięciu BotKey
- Miejsca wywołań:
  - `src/BotKeys.php` (run)

### bot.key.updated

- Typ: run
- Parametry: key, before, userId
- Kiedy: po zmianie nazwy / platform / uprawnień BotKey; `before` to publicRow sprzed zmiany
- Miejsca wywołań:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- Typ: filter
- Parametry: allowed, key, resource, audience
- Kiedy: podczas sprawdzania, czy klucz może operować na zasobie; typy zasobów inne niż sites (projekty / repozytoria / kanały) korzystają z tego rozszerzenia
- Miejsca wywołań:
  - `src/BotScopes.php` (filter)

### bot.resources

- Typ: filter
- Parametry: items, audience, user, meta
- Kiedy: gdy strona wydawania składa listę zasobów platformy; zwrócenie tablicy (może być pusta) przekazuje kontrolę wtyczce, tylko przy null używany jest dostawca z konfiguracji witryny
- Miejsca wywołań:
  - `src/BotScopes.php` (filter)

### bot.scopes

- Typ: filter
- Parametry: audiences
- Kiedy: po złożeniu katalogu audience / scope BotKey; wtyczki mogą dodać scope witryn ekosystemu lub zmienić label / risk
- Miejsca wywołań:
  - `src/BotScopes.php` (filter)

### bot.verify

- Typ: filter
- Parametry: result, key, client
- Kiedy: po złożeniu odpowiedzi witryny zasobów na weryfikację BotKey, przed jej zwróceniem; wtyczki mogą zmienić werdykt (zakresy IP, poziomy ryzyka)
- Miejsca wywołań:
  - `controllers/BotApiController.php` (filter)

### brand.data

- Typ: filter
- Parametry: data
- Kiedy: `Brand::all()` po pierwszym wczytaniu `config/brand.php`; `data` to pełna tablica konfiguracji marki, zwrócenie tablicy ją zastępuje; filtrowane jest tylko raz i cache'owane
- Miejsca wywołań:
  - `src/Brand.php` (filter)

### error.page

- Typ: filter
- Parametry: html, code, message, id
- Kiedy: Po wygenerowaniu HTML przez samodzielną stronę błędu i przed wypisaniem (`ErrorPage::show()` / nieprzechwycony wyjątek / błąd krytyczny); `id` istnieje tylko dla 5xx w trybie nie-debug. Zwrócenie łańcucha zastępuje cały HTML strony
- Miejsca wywołań:
  - `src/ErrorPage.php` (filter)

### gate.check

- Typ: filter
- Parametry: allowed, ability, userId, context
- Kiedy: po obliczeniu decyzji grupy przez `Gate::userCan()`; wtyczki mogą zmienić werdykt (według zakresu IP, według przełącznika witryny) i nadpisać wynik wartością logiczną
- Miejsca wywołań:
  - `src/Gate.php` (filter)

### gate.groups

- Typ: filter
- Parametry: groups, userId
- Kiedy: Po odczytaniu grup z bazy danych przez `Gate::userGroups()` i przed oceną uprawnień; `groups` to lista nazw grup (dla anonimowych tylko `*`), wtyczki mogą dodawać lub usuwać grupy na podstawie źródeł zewnętrznych (mapowanie firmowego SSO, tożsamość według zakresu IP itp.), zwrócenie tablicy ją zastępuje; nieprawidłowe nazwy grup są ignorowane
- Miejsca wywołań:
  - `src/Gate.php` (filter)

### http.headers

- Typ: filter
- Parametry: headers, kind
- Kiedy: przed wypisaniem odpowiedzi; `kind` to `view` / `json` / `redirect`. Zwróć tablicę `nazwa => wartość`; jeśli wartość sama jest tablicą, wysyłanych jest wiele nagłówków o tej samej nazwie. Tylko dodawaj nagłówki, nie zmieniaj kodu statusu
- Miejsca wywołań:
  - `src/Response.php` (filter)

### login.methods

- Typ: filter
- Parametry: methods
- Kiedy: gdy strona logowania składa metody logowania; wtyczki zwracają pozycje rejestrujące własną metodę (id / gotowy tekst label / wejście url / opcjonalne logo / by nazwa wyświetlana wtyczki), strona logowania renderuje je jako osobne opcje, które można ustawić jako metodę domyślną
- Miejsca wywołań:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- Typ: filter
- Parametry: key, text, context
- Kiedy: przed parsowaniem NomenCode; zwróć niestandardowy klucz pamięci podręcznej, domyślnie generowany na podstawie tabeli dyrektyw i hasha tekstu
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- Typ: filter
- Parametry: ttl, context
- Kiedy: przed parsowaniem NomenCode; zwróć sekundy pamięci podręcznej, 0 oznacza brak cache dla tego wywołania. `context` to kontekst przekazany przez wywołującego
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- Typ: filter
- Parametry: directives
- Kiedy: gdy składana jest tabela dyrektyw NomenCode; zwróć `name => ['bare' => bool, 'strip' => bool]` lub listę nazw; przetwarzane są tylko zarejestrowane dyrektywy
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- Typ: filter
- Parametry: functions
- Kiedy: gdy składana jest tabela funkcji NomenCode; zwróć `name => callable`, wtyczki mogą dodać natywne funkcje `{name:arg|arg}`
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.link

- Typ: filter
- Parametry: url, target, context
- Kiedy: podczas rozwiązywania natywnego linku wewnętrznego `{link:cel}`; zwróć ciąg URL, zwrócenie null oznacza, że link nie został rozwiązany (renderowany jako czerwony link)
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- Typ: filter
- Parametry: key, target, context
- Kiedy: klucz pamięci podręcznej rozwiązywania linków wewnętrznych; dodaj kontekst do klucza, gdy wpływa on na wynik rozwiązywania
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- Typ: filter
- Parametry: ttl, target, context
- Kiedy: pamięć podręczna rozwiązywania linków wewnętrznych; zwróć sekundy, 0 oznacza brak cache dla tego wywołania
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- Typ: filter
- Parametry: parsed, context
- Kiedy: po zakończeniu parsowania NomenCode lub trafieniu w pamięć podręczną; otrzymuje strukturę `text` / `directives` i może przepisać wynik
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.render

- Typ: filter
- Parametry: html, context
- Kiedy: po zrenderowaniu NomenCode do HTML, przed zwróceniem; można zmienić cały wynik
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- Typ: filter
- Parametry: key, text, context
- Kiedy: klucz pamięci podręcznej renderowania NomenCode; dodaj kontekst do klucza, gdy wpływa on na wynik
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- Typ: filter
- Parametry: ttl, context
- Kiedy: pamięć podręczna renderowania NomenCode; zwróć sekundy, 0 oznacza brak cache dla tego wywołania
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- Typ: filter
- Parametry: tags
- Kiedy: gdy składana jest tabela tagów NomenCode; zwróć `name => callable`, wtyczki mogą dodać natywne tagi `{name}...{/name}`
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### nomencode.template

- Typ: filter
- Parametry: template, name, context
- Kiedy: podczas rozwijania `{{nazwa|args}}` pobierana jest treść szablonu; args to nazwa szablonu i kontekst, zwróć ciąg jako źródło treści, zwrócenie null oznacza brak takiego szablonu (zachowaj oryginalny tekst)
- Miejsca wywołań:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- Typ: filter
- Parametry: signature
- Kiedy: po zmianie treści szablonu unieważnij stare pamięci podręczne parsowania / renderowania; zwróć ciąg reprezentujący bieżącą wersję szablonu
- Miejsca wywołań:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- Typ: filter
- Parametry: html, page
- Kiedy: pod edytorem Markdown w panelu administracyjnym wtyczki Pages; zwracana wartość jest wypisywana bez zmian i służy do dodania dodatkowych fragmentów formularza do edytora
- Uwaga: to własny hook wtyczki Pages; rdzeń go nie wyzwala. Bez włączonego Pages ten hook nie istnieje.
- Miejsca wywołań: wyzwalane po stronie wtyczki Pages; kod źródłowy znajduje się w jej własnym repozytorium

### pages.content.before_save

- Typ: filter
- Parametry: data, existing, isNew
- Kiedy: przed zapisem do bazy przez wtyczkę Pages; można zmienić pola
- Miejsca wywołań: wyzwalane po stronie wtyczki Pages; kod źródłowy znajduje się w jej własnym repozytorium

### pages.content.deleted

- Typ: run
- Parametry: pageId, page, userId
- Kiedy: przed usunięciem przez wtyczkę Pages
- Miejsca wywołań: wyzwalane po stronie wtyczki Pages; kod źródłowy znajduje się w jej własnym repozytorium

### pages.content.saved

- Typ: run
- Parametry: pageId, data, isNew, userId
- Kiedy: po zapisaniu przez wtyczkę Pages
- Miejsca wywołań: wyzwalane po stronie wtyczki Pages; kod źródłowy znajduje się w jej własnym repozytorium

### permissions.changed

- Typ: run
- Parametry: event, context
- Kiedy: Po zapisaniu w bazie zmiany reguły uprawnień / zastosowania roli / grupy niestandardowej / przynależności do grupy użytkownika; `event` to `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, a `context` niesie odpowiednie pola group, ability, allowed, label, user_id, actor_id itp.; wtyczki mogą na tej podstawie czyścić cache lub synchronizować systemy zewnętrzne
- Miejsca wywołań:
  - `src/Permissions.php` (run, 8 miejsc)

### plugin.disabled

- Typ: run
- Parametry: slug, manifest
- Kiedy: po wyłączeniu wtyczki i zapisaniu listy enabled; dane i ustawienia nadal są obecne
- Miejsca wywołań:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- Typ: run
- Parametry: slug, manifest, firstTime
- Kiedy: po włączeniu wtyczki i zapisaniu listy enabled; `firstTime` wskazuje, czy jest to pierwsza instalacja
- Miejsca wywołań:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- Typ: run
- Parametry: slug, manifest
- Kiedy: po pierwszym włączeniu wtyczki i zakończeniu wywołania zwrotnego install (`plugins enable`; nie przy każdym żądaniu)
- Miejsca wywołań:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- Typ: run
- Parametry: slug, changed, before
- Kiedy: po pomyślnym zapisaniu ustawień wtyczki; `changed` zawiera tylko faktycznie zmienione klucze, `before` to pełna wartość sprzed zapisania
- Miejsca wywołań:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- Typ: run
- Parametry: slug, purge
- Kiedy: po odinstalowaniu wtyczki; `purge` true oznacza, że plik konfiguracyjny witryny dla niej został usunięty
- Miejsca wywołań:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- Typ: run
- Parametry: slug, from, to, manifest
- Kiedy: po zmianie numeru wersji wtyczki i zakończeniu migracji oraz wywołania zwrotnego upgrade (`plugins upgrade`)
- Miejsca wywołań:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- Typ: filter
- Parametry: screen, context
- Kiedy: przed wykonaniem akcji przez administratora podczas przeglądania wniosku o odzyskanie (zatwierdź / odrzuć / wyślij link ponownie); `context` zawiera action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- Typ: filter
- Parametry: screen, context
- Kiedy: przed zapisaniem wniosku o odzyskanie do bazy danych i wysłaniem powiadomień; `context` zawiera user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block wraca na stronę wniosku i zachowuje wypełnioną treść
- Miejsca wywołań:
  - `controllers/RecoveryController.php` (filter)

### response.html

- Typ: filter
- Parametry: html, layout
- Kiedy: po zrenderowaniu układu strony i wykonaniu `Url::filterHtml`, przed wypisaniem; odpowiedni do przetwarzania całych stron, np. wstrzykiwania skryptów analitycznych lub przepisywania linków w całej witrynie
- Miejsca wywołań:
  - `src/Response.php` (filter)

### response.json

- Typ: filter
- Parametry: data, status, context
- Kiedy: Przed zakodowaniem i wypisaniem przez `Response::json()`; wszystkie endpointy JSON przechodzące przez Response (w tym /api/app/*, endpointy panelu, odpowiedzi uploadu, kody weryfikacyjne) przechodzą tędy. `context` to method / path / ajax; zwrócenie wartości innej niż null zastępuje dane odpowiedzi, kodu statusu nie zmienia się tutaj
- Miejsca wywołań:
  - `src/Response.php` (filter)

### response.minify

- Typ: filter
- Parametry: enabled, layout
- Kiedy: przed wypisaniem HTML strony; zwrócenie false pomija minifikację białych znaków i wcięć między tagami; zawartość wewnątrz `pre` / `textarea` / `script` / `style` nie jest zmieniana
- Miejsca wywołań:
  - `src/Response.php` (filter)

### response.redirect

- Typ: filter
- Parametry: url, status, context
- Kiedy: Przed wysłaniem nagłówka Location przez `Response::redirect()`; `url` przeszedł już przez `Url::to()`, `context` to method / path / ajax. Zwrócenie niepustego łańcucha zastępuje docelowy adres przekierowania
- Miejsca wywołań:
  - `src/Response.php` (filter)

### robots.txt

- Typ: filter
- Parametry: body
- Kiedy: przed wypisaniem `/robots.txt`; zwróć pełną treść
- Miejsca wywołań:
  - `public/index.php` (filter)

### schedule.budget

- Typ: filter
- Parametry: budget
- Kiedy: gdy startuje `schedule run`; zwróć sekundy, które ten heartbeat może zająć, z dolną granicą 5 sekund
- Miejsca wywołań:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- Typ: run
- Parametry: id, payload, dueAt, rowId
- Kiedy: po zapisaniu zadania do tabeli kolejki przez `Schedule::soon()`; `rowId` to id wiersza kolejki
- Miejsca wywołań:
  - `src/Schedule.php` (run)

### schedule.handlers

- Typ: filter
- Parametry: handlers
- Kiedy: przed wykonaniem jednorazowych zadań kolejki; zwróć `id => callable(payload)`, tylko zarejestrowane zadania można zaplanować na następną minutę za pomocą `Schedule::soon()`
- Miejsca wywołań:
  - `src/Schedule.php` (filter)

### schedule.run.after

- Typ: run
- Parametry: lines
- Kiedy: gdy kończy się `schedule run`; `lines` to wiersze dziennika do wydrukowania w tej rundzie
- Miejsca wywołań:
  - `src/Schedule.php` (run)

### schedule.run.before

- Typ: run
- Parametry: budget
- Kiedy: gdy startuje `schedule run`, przed wykonaniem jakichkolwiek zadań; `budget` to budżet czasu tej rundy
- Miejsca wywołań:
  - `src/Schedule.php` (run)

### schedule.task.after

- Typ: run
- Parametry: id, source, status, error, seconds
- Kiedy: po wykonaniu zwykłego zadania lub zadania kolejki; `status` to `ok` / `skipped` / `error`
- Miejsca wywołań:
  - `src/Schedule.php` (run, 2 miejsca)

### schedule.task.before

- Typ: run
- Parametry: id, source, payload
- Kiedy: przed wykonaniem zwykłego zadania lub zadania kolejki; `source` to `task` / `queue`, zwrócenie false pomija to zadanie
- Miejsca wywołań:
  - `src/Schedule.php` (run, 2 miejsca)

### schedule.tasks

- Typ: filter
- Parametry: tasks
- Kiedy: gdy składana jest lista zadań zaplanowanych (`schedule run`, strona ustawień panelu administracyjnego); zwróć pozycje rejestrujące własne zadania wtyczki, id używają `slug.name`, interwały zapisywane są jako `every` (sekundy) lub `daily_at` (HH:MM), `run` to wywołanie zwrotne
- Miejsca wywołań:
  - `src/Schedule.php` (filter)

### site.settings.get

- Typ: filter
- Parametry: value, key, default
- Kiedy: Gdy `Settings::get()` odczytuje pojedyncze ustawienie strony; `value` to wartość z bazy lub wartość domyślna, `key` to nazwa ustawienia, `default` to przekazana wartość domyślna; zwrócenie wartości innej niż null zastępuje wynik
- Miejsca wywołań:
  - `src/Settings.php` (filter)

### sitemap.xml

- Typ: filter
- Parametry: xml
- Kiedy: przed wypisaniem `/sitemap.xml`; zwróć pełny XML
- Miejsca wywołań:
  - `public/index.php` (filter)

### sudo.commands

- Typ: filter
- Parametry: commands, actorId
- Kiedy: gdy składana jest tabela poleceń terminala sudo (terminal w panelu administracyjnym, `php bin/nomen sudo`); zwróć "nazwa polecenia => pozycja tabeli", aby dodać własne polecenia, `run` pozycji to `(Commander $shell, array $args, array $flags)`, `actorId` to bieżące konto
- Miejsca wywołań:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- Typ: run
- Parametry: from, to, info
- Kiedy: przy pierwszym normalnym żądaniu witryny po udanej automatycznej aktualizacji (wtyczki uruchomione z nowym kodem); nie jest wyzwalane wewnątrz procesu aktualizacji, odpala się raz na aktualizację
- Miejsca wywołań:
  - `src/AutoUpdate.php` (run)

### update.preflight

- Typ: filter
- Parametry: reason, offer, current
- Kiedy: przed nadpisaniem plików przez automatyczną aktualizację po pobraniu i zweryfikowaniu pakietu; zwrócenie niepustego ciągu przerywa tę aktualizację (wtyczki działają wtedy nadal na starym kodzie, a pliki i baza danych są nienaruszone, więc przerwanie jest bezpieczne)
- Miejsca wywołań:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- Typ: filter
- Parametry: mimes, kind, context
- Kiedy: Przed sprawdzeniem rzeczywistego MIME przy wysyłaniu (awatary kind=avatars, ikony aplikacji / logowania kind=develops, załączniki odzyskiwania kind=recovery); zwróć tablicę dozwolonych typów MIME, pusta tablica lub wartość niebędąca tablicą jest traktowana jako domyślna
- Miejsca wywołań:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- Typ: filter
- Parametry: bytes, kind, context
- Kiedy: Przed sprawdzeniem limitu rozmiaru wysyłanego pliku; `bytes` to domyślny / skonfigurowany limit (awatary i ikony 2MB, załączniki odzyskiwania czytają `config/recovery.php`), zwróć dodatnią liczbę całkowitą, by go nadpisać; 0 lub wartość nieliczbowa jest traktowana jako domyślna
- Miejsca wywołań:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- Typ: filter
- Parametry: data, template, layout
- Kiedy: Przed wyrenderowaniem szablonu przez `Response::view()`; `data` to tablica zmiennych szablonu, którą można dodawać, usuwać i zmieniać; jeśli zwrócona wartość nie jest tablicą, renderowane są pierwotne dane
- Miejsca wywołań:
  - `src/Response.php` (filter)
