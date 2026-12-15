<h1>Skin veröffentlichen</h1>

Ein Skin ist ein eigenständiges Projekt: eigenes Repository, eigene Versionsnummer, eigene Lizenz – unabhängig vom Veröffentlichungsrhythmus des Kerns.

## Versionsnummer

`major.minor.patch`, eingetragen in `version` in der `skin.json`:

| Stelle | Wann ändern |
| --- | --- |
| `patch` | Farben ändern, Layout korrigieren, Texte austauschen |
| `minor` | Neues hinzufügen: neue Template-Überschreibungen, neue Konfigurationsoptionen, neue Partials |
| `major` | Die Layout-Struktur hat sich geändert oder ein Layout älterer Kernversionen wird nicht mehr unterstützt |

## Manifest

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` ist der **englische Originaltext**; beim Rendern läuft er durch `t()`, die Übersetzung liegt in `i18n/<Sprache>.json`.
- `license` wird als SPDX-Kennung angegeben und muss mit dem vollständigen Text der `LICENSE` im Verzeichnis übereinstimmen.
- `slug` ist einfach der Verzeichnisname und muss nicht ins Manifest.

## Aktivierungsregeln

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` ist der Standard-Skin der Site; die Umgebungsvariable `DEFAULT_SKIN` hat Vorrang.
- `enabled` ist die Liste der erlaubten Skins; die Benutzereinstellungsseite zeigt nur diese an. Fehlt der Schlüssel ganz, gibt es keine Einschränkung.
- **Wenn `default` auf einen nicht vorhandenen Skin verweist, fällt er automatisch auf den ersten verfügbaren Skin der Liste zurück**; die Site bleibt nicht weiß.
- Die eigene Wahl des Benutzers hat Vorrang: Konto-Einstellungen → Cookie → Site-Standard. Wechselt der Admin also den Standard-Skin, sehen Bestandsnutzer weiterhin ihren gewählten Skin.

## Installieren

Zip vom Release herunterladen, in das `skins/`-Verzeichnis der Site entpacken und prüfen, dass `skins/example/skin.json` existiert; dann `example` in `enabled` eintragen.

CSS / JS liegen im eigenen `assets/`-Ordner des Skins; der Kern liefert sie unter `/skin-assets/example/` aus, sie müssen nicht nach `public/` kopiert werden. Im Layout wird die Adresse mit `Skins::assetUrl($self, 'file.css')` erzeugt.

## Vor der Veröffentlichung

```bash
# 1. Manifest lesbar
php bin/nomen doctor

# 2. Alle 25 Sprachdateien vorhanden
php docs-internal/i18n/extract.php --check

# 3. Syntax
find skins/example -name '*.php' -exec php -l {} \;
```

Danach die folgende Checkliste einmal von Hand durchgehen:

- [ ] Startseite (einmal in jedem der drei Modi)
- [ ] `/login` `/register` (Formulare lassen sich absenden)
- [ ] `/special/version` `/special/lang`
- [ ] `/dashboard` `/settings` nach dem Anmelden (`app`-Layout)
- [ ] `/admin` (`admin-app`-Layout)
- [ ] Helles / dunkles Farbschema jeweils ansehen
- [ ] Arabisch einmal auf RTL prüfen
- [ ] Einmal bei Handybreite prüfen

## Committen und veröffentlichen

```bash
git tag v1.0.0
git push origin main --tags
```

Im Release-Text die **sichtbaren Änderungen** klar beschreiben („Die Anmeldeseite hat jetzt zwei Spalten und stapelt sich auf schmalen Bildschirmen"), nicht die Commit-Titel auflisten. Ein Skin braucht keine eigene Download-Seite; `git clone` ist die Installationsmethode.

## Mit dem Kernpaket ausliefern

Von den offiziellen Skins wird derzeit nur `nomen-2026` mit dem Release-Paket ausgeliefert (`nomen-ssr` wird seit 2026-11-25 manuell installiert). Damit ein Drittanbieter-Skin ins Paket kommt, muss in der Kern- `code-scripts/build-dist.php` `$bundledSkins` angepasst werden – und man akzeptiert, dass „jede neue Site ihn mitbringt". Das ist meist nicht zu empfehlen: Ein Skin ist eine Design-Entscheidung; es passt besser, wenn der Betreiber selbst clont.

## Nach dem Kern-Update prüfen

Wenn der Kern neue Layout-Variablen, neue Hooks oder neue Templates bekommt, muss der Skin eventuell mitziehen. Nach dem Update die obige Checkliste durchgehen, besonders auf:

- Ob die meta im Seitenkopf noch da ist (ob der `layout.head`-Hook verändert wurde)
- Ob Plugin-Seiten noch normal angezeigt werden (ob sich die Suchkette der Plugin-Templates geändert hat)
- Ob der Adminbereich noch erreichbar ist (Asset-Pfade im `admin-app`-Layout)

**Ein defekter Skin fällt meist sehr unangenehm auf** (die ganze Site 500 oder alle Styles weg), daher sollte der offizielle Skin bei Kern-Upgrades mitgetestet werden.
