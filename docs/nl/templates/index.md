# Sjabloonreferentie

Kernsjablonen staan in `templates/`; skins kunnen bestanden met dezelfde naam overschrijven (`skins/<slug>/templates/`). De kolom met variabelen telt alleen de aanroeppunten van `Response::view('<sjabloon>', [...])` in de **kerncode**: wanneer een plugin hetzelfde sjabloon aanroept, geeft hij zijn eigen variabelen door, die niet worden meegeteld. Ontbreekt een sleutel in de lijst, dan toont de pagina deze als undefined.

| Groep | Sjabloon |
|---|---|
| Aanmelden en registratie | [login](auth.md) |
| Aanmelden en registratie | [register](auth.md) |
| Aanmelden en registratie | [register-verify](auth.md) |
| Aanmelden en registratie | [activate](auth.md) |
| Aanmelden en registratie | [2fa-verify](auth.md) |
| Aanmelden en registratie | [authorize](auth.md) |
| Aanmelden en registratie | [fast-pass](auth.md) |
| Accountherstel | [recovery](recovery.md) |
| Accountherstel | [recovery-family](recovery.md) |
| Accountherstel | [recovery-secure](recovery.md) |
| Accountherstel | [recovery-sent](recovery.md) |
| Pagina-schillen | [app-shell](shell.md) |
| Pagina-schillen | [admin-shell](shell.md) |
| Pagina-schillen | [special](shell.md) |
| Startpagina | [home](home.md) |
| Startpagina | [home-page](home.md) |
| Startpagina | [home-custom](home.md) |
| Gedeelde partials | [_email_list](partial.md) |
| Gedeelde partials | [_lang_picker](partial.md) |
| Gedeelde partials | [_mobile_menu](partial.md) |
| Gedeelde partials | [_site_sky](partial.md) |
