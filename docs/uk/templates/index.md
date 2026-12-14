# Довідник шаблонів

Основні шаблони лежать у `templates/`; скіни можуть перевизначати файли з тим самим ім'ям (`skins/<slug>/templates/`). Колонка змінних враховує лише точки виклику `Response::view('<шаблон>', [...])` в **основному коді**: коли плагін викликає той самий шаблон, він передає свої змінні, які не враховуються. Якщо в списку бракує ключа, на сторінці він відобразиться як undefined.

| Група | Шаблон |
|---|---|
| Вхід і реєстрація | [login](auth.md) |
| Вхід і реєстрація | [register](auth.md) |
| Вхід і реєстрація | [register-verify](auth.md) |
| Вхід і реєстрація | [activate](auth.md) |
| Вхід і реєстрація | [2fa-verify](auth.md) |
| Вхід і реєстрація | [authorize](auth.md) |
| Вхід і реєстрація | [fast-pass](auth.md) |
| Відновлення акаунта | [recovery](recovery.md) |
| Відновлення акаунта | [recovery-family](recovery.md) |
| Відновлення акаунта | [recovery-secure](recovery.md) |
| Відновлення акаунта | [recovery-sent](recovery.md) |
| Оболонки сторінок | [app-shell](shell.md) |
| Оболонки сторінок | [admin-shell](shell.md) |
| Оболонки сторінок | [special](shell.md) |
| Головна сторінка | [home](home.md) |
| Головна сторінка | [home-page](home.md) |
| Головна сторінка | [home-custom](home.md) |
| Спільні фрагменти | [_email_list](partial.md) |
| Спільні фрагменти | [_lang_picker](partial.md) |
| Спільні фрагменти | [_mobile_menu](partial.md) |
| Спільні фрагменти | [_site_sky](partial.md) |
