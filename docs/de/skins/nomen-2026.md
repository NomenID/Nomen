<h1>nomen-2026 (Standard-Skin)</h1>

Sternenhimmel-Hintergrund + Kartenstil-Authentifizierungsseiten. Es ist das Standard-Skin – eine frisch installierte Website bringt es direkt mit.

## Inhaltsverzeichnis

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        normale Seiten: Kopfzeilennavigation, Sternenhimmel-Hintergrund, Fußzeile, mobiles Drawer-Menü
│   ├── app.php            Anwendungsbereich: nur Mount-Punkt + Vite-Einstieg
│   └── admin-app.php      Admin-Bereich: wie oben, aber mit Admin-Einstieg
├── partials/footer.php
├── templates/landing.php  Landingpage-Vorlage (überschreibt die gleichnamige Kernvorlage)
└── i18n/
```

## Eigenschaften

- **Sternenhimmel-Hintergrund**: `require Skins::template('_site_sky')` bindet das Kern-Partial ein und legt es als unterste Ebene der Seite an. Wer ihn nicht möchte, überschreibt `_site_sky` mit einer leeren Datei – das ist zugleich das Beispiel dafür, dass „ein Skin gemeinsame Partials überschreiben kann“.
- **Hell/Dunkel**: `data-theme` hängt am `<html>`-Tag, in `style.css` gibt es zwei Variablensätze. Ein Inline-Skript beim ersten Rendern verhindert das Flackern.
- **Kartenstil-Authentifizierungsseiten**: Login / Registrierung / Zwei-Schritt-Verifizierung sind zentrierte Karten; die Stile kommen aus dem Kern-CSS, das Skin übernimmt nur das Layout.
- **Mobiles Drawer-Menü**: das Partial `_mobile_menu`, nach dem Login mit Benachrichtigungs-Badge.

## Was Benutzer sehen

- Startseite: Titel + Untertitel + zwei Schaltflächen + Inhaltsblöcke (die Blöcke kommen vom Hook `homepage.sections`).
- Kopfbereich: Logo, Navigation (`Nav::items()`), Sprachauswahl (wenn Wechseln erlaubt ist), Design-Umschalter, Benachrichtigungs-Symbol.
- Fußzeile: Copyright-Zeile (unterstützt `[Text](Link)`), Richtlinien-Links, `Powered by Nomen`.

## Anpassungsvorschläge

| Was ändern | Wo |
| --- | --- |
| Farben | CSS-Variablen an beiden Stellen `:root` und `[data-theme="light"]` überschreiben |
| Startseiten-Texte / Schaltflächen | Admin „Startseite“, kein Skin-Eingriff nötig |
| Sternenhimmel entfernen | Template `_site_sky` überschreiben |
| Fußzeile | `config/footer.example.php` nach `config/footer.php` kopieren |
| Navigationspunkte im Kopfbereich | Hook `nav.items`, nicht das Layout ändern |

## Stolperfallen

- **`landing.php` und `home.php` nicht verwechseln**: Ersteres ist das eigene Landing-Template dieses Skins, Letzteres die Standard-Startseite des Kerns. Wenn die Admin-Oberfläche die Startseite auf „Standardmodus“ umstellt, wird `home.php` verwendet.
- **Keinen PHP-Header in `app.php` / `admin-app.php` einfügen**: Die Vue-Komponenten zeichnen ihre eigene Navigation; ein zusätzlicher ergibt zwei übereinanderliegende Ebenen.
- **Nach CSS-Änderungen `?v=` erhöhen**: Die Versionsnummer von `style.css` ist im Layout fest verdrahtet; wird die Datei geändert, ohne die Version zu erhöhen, liefern Browser und CDN weiterhin die alte aus.

## Quellcode

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026)（Apache-2.0）
