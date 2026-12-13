# Templates Reference

Core templates live in `templates/`; skins can override files with the same name (`skins/<slug>/templates/`). The variables column only counts `Response::view('<template>', [...])` call sites in **core code**: when a plugin calls the same template it passes its own variables, which are not counted. If a key is missing from the list, the page renders it as undefined.

| Group | Template |
|---|---|
| Sign-in and registration | [login](auth.md) |
| Sign-in and registration | [register](auth.md) |
| Sign-in and registration | [register-verify](auth.md) |
| Sign-in and registration | [activate](auth.md) |
| Sign-in and registration | [2fa-verify](auth.md) |
| Sign-in and registration | [authorize](auth.md) |
| Sign-in and registration | [fast-pass](auth.md) |
| Account recovery | [recovery](recovery.md) |
| Account recovery | [recovery-family](recovery.md) |
| Account recovery | [recovery-secure](recovery.md) |
| Account recovery | [recovery-sent](recovery.md) |
| Page shells | [app-shell](shell.md) |
| Page shells | [admin-shell](shell.md) |
| Page shells | [special](shell.md) |
| Homepage | [home](home.md) |
| Homepage | [home-page](home.md) |
| Homepage | [home-custom](home.md) |
| Shared partials | [_email_list](partial.md) |
| Shared partials | [_lang_picker](partial.md) |
| Shared partials | [_mobile_menu](partial.md) |
| Shared partials | [_site_sky](partial.md) |
