# Справочник по шаблонам

Основные шаблоны лежат в `templates/`; скины могут переопределять файлы с тем же именем (`skins/<slug>/templates/`). Колонка переменных учитывает только точки вызова `Response::view('<шаблон>', [...])` в **основном коде**: когда плагин вызывает тот же шаблон, он передаёт свои переменные, которые не учитываются. Если в списке не хватает ключа, на странице он отобразится как undefined.

| Группа | Шаблон |
|---|---|
| Вход и регистрация | [login](auth.md) |
| Вход и регистрация | [register](auth.md) |
| Вход и регистрация | [register-verify](auth.md) |
| Вход и регистрация | [activate](auth.md) |
| Вход и регистрация | [2fa-verify](auth.md) |
| Вход и регистрация | [authorize](auth.md) |
| Вход и регистрация | [fast-pass](auth.md) |
| Восстановление аккаунта | [recovery](recovery.md) |
| Восстановление аккаунта | [recovery-family](recovery.md) |
| Восстановление аккаунта | [recovery-secure](recovery.md) |
| Восстановление аккаунта | [recovery-sent](recovery.md) |
| Оболочки страниц | [app-shell](shell.md) |
| Оболочки страниц | [admin-shell](shell.md) |
| Оболочки страниц | [special](shell.md) |
| Главная страница | [home](home.md) |
| Главная страница | [home-page](home.md) |
| Главная страница | [home-custom](home.md) |
| Общие фрагменты | [_email_list](partial.md) |
| Общие фрагменты | [_lang_picker](partial.md) |
| Общие фрагменты | [_mobile_menu](partial.md) |
| Общие фрагменты | [_site_sky](partial.md) |
