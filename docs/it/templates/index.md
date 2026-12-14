# Riferimento modelli

I modelli principali stanno in `templates/`; gli skin possono sovrascrivere file con lo stesso nome (`skins/<slug>/templates/`). La colonna delle variabili conta solo i punti di chiamata di `Response::view('<modello>', [...])` nel **codice principale**: quando un plugin chiama lo stesso modello passa le sue variabili, che non vengono contate. Se manca una chiave nell'elenco, la pagina la mostra come undefined.

| Gruppo | Modello |
|---|---|
| Accesso e registrazione | [login](auth.md) |
| Accesso e registrazione | [register](auth.md) |
| Accesso e registrazione | [register-verify](auth.md) |
| Accesso e registrazione | [activate](auth.md) |
| Accesso e registrazione | [2fa-verify](auth.md) |
| Accesso e registrazione | [authorize](auth.md) |
| Accesso e registrazione | [fast-pass](auth.md) |
| Recupero account | [recovery](recovery.md) |
| Recupero account | [recovery-family](recovery.md) |
| Recupero account | [recovery-secure](recovery.md) |
| Recupero account | [recovery-sent](recovery.md) |
| Shell di pagina | [app-shell](shell.md) |
| Shell di pagina | [admin-shell](shell.md) |
| Shell di pagina | [special](shell.md) |
| Pagina iniziale | [home](home.md) |
| Pagina iniziale | [home-page](home.md) |
| Pagina iniziale | [home-custom](home.md) |
| Frammenti condivisi | [_email_list](partial.md) |
| Frammenti condivisi | [_lang_picker](partial.md) |
| Frammenti condivisi | [_mobile_menu](partial.md) |
| Frammenti condivisi | [_site_sky](partial.md) |
