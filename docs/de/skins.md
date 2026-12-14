<h1>Skins</h1>

Ein Skin entscheidet, wie die Site aussieht; er berührt Routing oder Daten nicht. Ein Skin ist ein `skins/<slug>/`-Verzeichnis plus eine `skin.json`.

## Aktivieren und wählen

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: was abgemeldete Besucher sehen; die Umgebungsvariable `DEFAULT_SKIN` hat Vorrang.
- `enabled`: was Nutzer auf der Einstellungsseite wählen können. Den gesamten Schlüssel wegzulassen bedeutet keine Einschränkung.
- Wenn `default` auf einen nicht existierenden Skin zeigt, fällt es auf den ersten brauchbaren Skin in der Liste zurück.
- Die Wahl des Nutzers gewinnt: Kontoeinstellungen → `nomen_skin`-Cookie → Site-Standard.

## Alle drei Layouts müssen existieren

| Layout | Verwendet für |
| --- | --- |
| `default` | Alle direkt gerenderten Seiten |
| `app` | Der Anwendungsbereich nach der Anmeldung (Vue-Shell) |
| `admin-app` | Der Admin-Bereich (Vue-Shell) |

**Der Kern hat kein Layout-Fallback**: ein fehlendes Layout fällt nur auf das gleichnamige Layout des Standard-Skins zurück; ist dieser Skin selbst der Standard-Skin, gibt die Seite direkt 500.

## Offizielle Skins

| Skin | Positionierung | Installation |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | Standard: Sternenhimmel-Hintergrund, Kartenstil-Authentifizierungsseiten | Im Paket enthalten |
| [nomen-ssr](skins/nomen-ssr.nomen) | Leichtgewichtig: kein Sternenhimmel, textfirst, schmale Spalte | Manuelle Installation |

Seit 2026-11-25 wird `nomen-ssr` nicht mehr mit dem Release-Paket ausgeliefert; bei Bedarf manuell nach `skins/nomen-ssr/` klonen.

Beide verwenden das `public/css/style.css` des Kerns; die Skins bringen kein eigenes Stylesheet mit — Farben werden über CSS-Variablen geändert.

## Eigene schreiben

Vom Skelett ausgehen: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Thema | Dokumentation |
| --- | --- |
| Verzeichnis, Installation, erste Änderungen | [Einen Skin schreiben](skin-dev/index.nomen) |
| Aufgaben der Layouts und erforderliche Aufrufe | [Layouts](skin-dev/layouts.nomen) |
| Suchreihenfolge beim Überschreiben von Templates | [Template-Overrides](skin-dev/templates.nomen) |
| CSS-Variablen, hell/dunkel, RTL, `?v=` | [Statische Ressourcen](skin-dev/assets.nomen) |
| Regeln für Release und Aktivierung | [Einen Skin veröffentlichen](skin-dev/release.nomen) |
