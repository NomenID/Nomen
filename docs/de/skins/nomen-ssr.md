<h1>nomen-ssr (leichtgewichtiges Skin)</h1>

Kein Sternenhimmel, keine gestapelten Karten – Text zuerst, Lesen in schmaler Spalte. Startseite und Dokumentation werden direkt von PHP ausgegeben.

> **Seit 2026-11-25 wird es nicht mehr mit dem Release-Paket verteilt.** Bei Bedarf manuell installieren: `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`, dann `nomen-ssr` zu `enabled` in `config/skins.php` hinzufügen. Wenn die Website von einem älteren Paket aktualisiert wurde, löscht das Update die alte Kopie aus dem Paket; wenn du es weiter verwenden willst, installiere es zuerst und füge `skins/nomen-ssr` zu `protect` in `config/autoupdate.php` hinzu.

## Verzeichnis

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        normale Seiten: minimalistische Kopfzeile, schmale Textspalte, schlichte Fußzeile
│   ├── app.php            Anwendungsbereich (braucht weiterhin die Vue-Shell)
│   └── admin-app.php      Admin-Bereich
├── partials/footer.php
├── templates/home.php     überschreibt die Kern-Startseite mit einem textorientierten Layout
└── i18n/
```

## Merkmale

- **`templates/home.php`** überschreibt die Standard-Startseite des Kerns: Titel, ein Beschreibungsabsatz und ein paar Links – keine Fähigkeitskarten oder Button-Gruppen.
- **Kein Sternenhimmel**: `_site_sky` wird nicht per `require` geladen, der Seitenhintergrund ist schlicht `--color-bg`.
- **Schmale Spalte**: `max-width` wird verengt, die Zeilenhöhe großzügiger – geeignet für lange Texte.
- **Nutzt weiterhin das Kern-CSS**: es schreibt kein eigenes Stylesheet; der Wechsel ändert nur Layout und Startseiten-Gestaltung.

## Wann man es wählt

- Die Website dient hauptsächlich zum Schreiben von Dokumentation (zusammen mit dem Pages-Plugin), Besucher kommen zum Lesen.
- Der Server ist schwach und du möchtest weniger laden (sein Layout hat keine überflüssige Deko).
- Dir gefällt der dunkle Sternenhimmel nicht.

## Unterschiede zum Standard-Skin

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Sternenhimmel-Hintergrund | Ja | Nein |
| Startseite | Standard-Startseite des Kerns (Titel + Buttons + Abschnitte) | Durch ein textorientiertes Layout ersetzt |
| Anmeldeseiten | Zentrierte Karten | Gleiche Kern-Styles, schmale Spalte |
| Fußzeile | Copyright + Links + Powered by | Dasselbe in Schlichter |
| Frontend-Artefakte | Nötig | **Nötig** (App-Bereich und Admin sind Vue; dieser Teil ist nicht einsparbar) |

**Es ist kein „ohne JS“-Skin**: `/dashboard`, `/settings` und `/admin` sind weiterhin Vue-Single-Page-Anwendungen. Eingespart wird nur die Erstbildschirm-Deko, nicht das Frontend-Framework.

## Stolperfallen

- **Es überschreibt `home.php`**: Wenn der Betreiber die Startseite im Admin-Bereich auf „Pages-Seite“ oder „benutzerdefiniertes Template“ umstellt, greift diese Überschreibung nicht mehr.
- **Schmale Spalte + breite Tabellen**: Große Tabellen in der Doku laufen horizontal über; die Styles von Pages behandeln das bereits, aber denk bei eigenen Templates an `overflow-x: auto`.
- **Lösche nicht `app.php`**: Jemand nahm an, „ein SSR-Skin braucht kein Vue“, und löschte es – seitdem liefert `/dashboard` direkt 500.

## Quelle

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr) (Apache-2.0)
