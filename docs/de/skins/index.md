<h1>Offizielle Skins</h1>

Alle sind unabhängige Repositories unter Apache-2.0. `nomen-2026` wird mit dem Paket ausgeliefert; `nomen-ssr` erfordert seit dem 2026-11-25 eine manuelle Installation:

| Skin | Rolle | Installation |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Standard-Skin: Sternenhimmel-Hintergrund, kartenförmige Authentifizierungsseiten | Im Paket enthalten |
| [nomen-ssr](nomen-ssr.nomen) | Schlank: ohne Sternenhimmel, reine PHP-Ausgabe, Lesen im schmalen Bereich | Manuelle Installation |

`nomen-ssr` installieren: in `skins/nomen-ssr/` klonen und dann `nomen-ssr` in `config/skins.php` unter `enabled` eintragen.

## Aktivieren und Umschalten

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: der Skin für nicht angemeldete Besucher; die Umgebungsvariable `DEFAULT_SKIN` hat Vorrang.
- `enabled`: die Skins, die Benutzer auf der Einstellungsseite auswählen können. Den gesamten Schlüssel wegzulassen bedeutet keine Einschränkung.
- Wenn `default` auf einen nicht vorhandenen Skin verweist, wird automatisch auf den ersten verfügbaren in der Liste zurückgegriffen.

Die Wahl des Benutzers hat Vorrang vor der Site-Standardeinstellung: Kontoeinstellungen → Cookie `nomen_skin` → Site-Standardeinstellung. Das Ändern des Standard-Skins **wirkt sich also nicht auf bestehende Benutzer aus**.

## Gemeinsame Struktur

```
layouts/default.php     normale Seiten
layouts/app.php         Anwendungsbereich nach der Anmeldung (Vue-Shell)
layouts/admin-app.php   Admin-Bereich (Vue-Shell)
partials/footer.php     Fußzeile
i18n/                   skin-spezifische Texte
```

Alle Stile verwenden das zentrale `public/css/style.css`; der Skin selbst bringt keine eigenen CSS-Dateien mit — Farbänderungen laufen über CSS-Variablen, nicht über das Überschreiben von Stylesheets.

## Einen eigenen schreiben

Siehe [Einen Skin schreiben](../skin-dev/index.nomen) und das Skeleton-Repository [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
