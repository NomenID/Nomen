# Referência de modelos

Os modelos principais estão em `templates/`; os skins podem substituir ficheiros com o mesmo nome (`skins/<slug>/templates/`). A coluna de variáveis conta apenas os pontos de chamada de `Response::view('<modelo>', [...])` no **código principal**: quando um plugin chama o mesmo modelo, passa as suas próprias variáveis, que não são contadas. Se faltar uma chave na lista, a página mostra-a como undefined.

| Grupo | Modelo |
|---|---|
| Início de sessão e registo | [login](auth.md) |
| Início de sessão e registo | [register](auth.md) |
| Início de sessão e registo | [register-verify](auth.md) |
| Início de sessão e registo | [activate](auth.md) |
| Início de sessão e registo | [2fa-verify](auth.md) |
| Início de sessão e registo | [authorize](auth.md) |
| Início de sessão e registo | [fast-pass](auth.md) |
| Recuperação de conta | [recovery](recovery.md) |
| Recuperação de conta | [recovery-family](recovery.md) |
| Recuperação de conta | [recovery-secure](recovery.md) |
| Recuperação de conta | [recovery-sent](recovery.md) |
| Cascas de página | [app-shell](shell.md) |
| Cascas de página | [admin-shell](shell.md) |
| Cascas de página | [special](shell.md) |
| Página inicial | [home](home.md) |
| Página inicial | [home-page](home.md) |
| Página inicial | [home-custom](home.md) |
| Fragmentos partilhados | [_email_list](partial.md) |
| Fragmentos partilhados | [_lang_picker](partial.md) |
| Fragmentos partilhados | [_mobile_menu](partial.md) |
| Fragmentos partilhados | [_site_sky](partial.md) |
