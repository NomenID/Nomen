# Odwołanie do szablonów

Szablony główne znajdują się w `templates/`; skórki mogą nadpisywać pliki o tej samej nazwie (`skins/<slug>/templates/`). Kolumna zmiennych liczy tylko miejsca wywołania `Response::view('<szablon>', [...])` w **kodzie głównym**: gdy plugin wywołuje ten sam szablon, przekazuje swoje zmienne, które nie są liczone. Jeśli w liście brakuje klucza, strona wyświetli go jako undefined.

| Grupa | Szablon |
|---|---|
| Logowanie i rejestracja | [login](auth.md) |
| Logowanie i rejestracja | [register](auth.md) |
| Logowanie i rejestracja | [register-verify](auth.md) |
| Logowanie i rejestracja | [activate](auth.md) |
| Logowanie i rejestracja | [2fa-verify](auth.md) |
| Logowanie i rejestracja | [authorize](auth.md) |
| Logowanie i rejestracja | [fast-pass](auth.md) |
| Odzyskiwanie konta | [recovery](recovery.md) |
| Odzyskiwanie konta | [recovery-family](recovery.md) |
| Odzyskiwanie konta | [recovery-secure](recovery.md) |
| Odzyskiwanie konta | [recovery-sent](recovery.md) |
| Powłoki stron | [app-shell](shell.md) |
| Powłoki stron | [admin-shell](shell.md) |
| Powłoki stron | [special](shell.md) |
| Strona główna | [home](home.md) |
| Strona główna | [home-page](home.md) |
| Strona główna | [home-custom](home.md) |
| Wspólne fragmenty | [_email_list](partial.md) |
| Wspólne fragmenty | [_lang_picker](partial.md) |
| Wspólne fragmenty | [_mobile_menu](partial.md) |
| Wspólne fragmenty | [_site_sky](partial.md) |
