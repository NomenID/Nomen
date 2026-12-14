# Vorlagen-Referenz

Kernvorlagen liegen in `templates/`; Skins können Dateien mit demselben Namen überschreiben (`skins/<slug>/templates/`). Die Variablen-Spalte zählt nur `Response::view('<Vorlage>', [...])`-Aufrufstellen im **Kerncode**: Wenn ein Plugin dieselbe Vorlage aufruft, übergibt es seine eigenen Variablen, die nicht mitgezählt werden. Fehlt ein Schlüssel in der Liste, rendert die Seite ihn als undefined.

| Gruppe | Vorlage |
|---|---|
| Anmeldung und Registrierung | [login](auth.md) |
| Anmeldung und Registrierung | [register](auth.md) |
| Anmeldung und Registrierung | [register-verify](auth.md) |
| Anmeldung und Registrierung | [activate](auth.md) |
| Anmeldung und Registrierung | [2fa-verify](auth.md) |
| Anmeldung und Registrierung | [authorize](auth.md) |
| Anmeldung und Registrierung | [fast-pass](auth.md) |
| Kontowiederherstellung | [recovery](recovery.md) |
| Kontowiederherstellung | [recovery-family](recovery.md) |
| Kontowiederherstellung | [recovery-secure](recovery.md) |
| Kontowiederherstellung | [recovery-sent](recovery.md) |
| Seiten-Shells | [app-shell](shell.md) |
| Seiten-Shells | [admin-shell](shell.md) |
| Seiten-Shells | [special](shell.md) |
| Startseite | [home](home.md) |
| Startseite | [home-page](home.md) |
| Startseite | [home-custom](home.md) |
| Gemeinsame Teilvorlagen | [_email_list](partial.md) |
| Gemeinsame Teilvorlagen | [_lang_picker](partial.md) |
| Gemeinsame Teilvorlagen | [_mobile_menu](partial.md) |
| Gemeinsame Teilvorlagen | [_site_sky](partial.md) |
