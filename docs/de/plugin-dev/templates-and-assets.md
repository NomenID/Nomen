<h1>Vorlagen und Ressourcen</h1>

Das HTML eines Plugins hat nur zwei Wege: PHP-Dateien in `templates/` oder Strings, die direkt in der Handler-Funktion zusammengesetzt werden. **HTML über zwanzig Zeilen setzt man nicht zusammen**, sondern legt es in eine Vorlage; dann kann das Skin sie überschreiben.

## Vorlagen

```
plugins/example/
├── templates/
│   ├── status.php        Panel-Inhalt
│   └── list.php          Listenansicht
├── layouts/
│   └── wide.php          vom Plugin mitgeliefertes Layout (optional)
└── assets/
    └── example.css
```

Rendern:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // Standard-Layout der Site verwenden
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // eigenes Layout des Plugins verwenden
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // nur Fragment, kein Layout
```

Hinter `@` steht der Slug des Plugins. Die Variablen, die in der Vorlage verfügbar sind, sind die Schlüssel des Arrays im zweiten Parameter (es geht durch `extract()`), also:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

Der `@var`-Kommentar am Anfang der Datei ist für Menschen gedacht und nicht zwingend, aber PHP-Editoren nutzen ihn für die Vervollständigung – er lohnt sich.

**Jede Ausgabe muss maskiert werden.** Vorlagen sind reines PHP ohne automatische Maskierung; `<?= $row['title'] ?>` ist XSS.

### Skins können überschreiben

Suchreihenfolge (`Skins::template()`):

1. Aktuelles Skin `skins/<skin>/templates/@example/list.php`
1. Standardskin `skins/<skin>/templates/@example/list.php`
1. Das Plugin selbst `plugins/example/templates/list.php`

Entsprechend legt das Skin eigene Layouts des Plugins unter `skins/<skin>/layouts/@example/wide.php` ab. Das Plugin liefert also den Inhalt, das Skin die Optik; wechselt der Site-Betreiber das Skin, ändern sich die Plugin-Seiten mit.

### Gemeinsame Fragmente nicht selbst kopieren

Für Fragmente, die es auf der Site schon gibt, nimm die vom Kern bereitgestellten – kopiere keine eigene Version ins Plugin:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // Sprachauswahl
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // mobiles Drawer-Menü
```

`Skins::template()` gibt einen Pfad zurück; nimm ihn per `require` auf, die Variablen kommen aus dem aktuellen Geltungsbereich. Auch diese Fragmente können Skins überschreiben.

## Statische Ressourcen

Lege sie unter `plugins/example/assets/` ab; ausgeliefert werden sie über den bereits registrierten Weg `/plugin-assets/<slug>/<Pfad>`.

Am besten deklarierst du sie im Manifest; das Layout gibt sie automatisch aus, und du kannst auch Abhängigkeiten sowie angeben, auf welchen Seiten sie geladen werden:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` ist ein Pfad-Platzhalter; leer bedeutet die ganze Site. Felddetails siehe [Manifest-Felder](manifest.md#assets).

Musst du je nach Laufzeitwert entscheiden, was geladen wird, registriere es in `boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

Beide Wege werden zusammengeführt und dedupliziert; im Manifest deklarierte kommen zuerst.

Die Adresse einer Ressource abholen (für handgeschriebene `<img>`-Tags in Vorlagen):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` erzeugt `/plugin-assets/example/icon.svg?v=<erste-8-Zeichen-des-Inhalts-Hashes>` – die Adresse ändert sich, wenn sich die Datei ändert; `?v=` muss nicht von Hand angepasst werden.

### Was ausgeliefert werden kann

| Typ | Erweiterung |
| --- | --- |
| Stile | css |
| Skripte | js |
| Bilder | svg png jpg jpeg gif webp ico |
| Schriften | woff woff2 ttf |
| Daten | json |

Alle anderen Typen liefern 404. `.php`, `.sql`, `.env` und Ähnliches werden nie ausgeliefert, und Pfade können `assets/` nicht verlassen.

Ressourcen-Antworten tragen `Cache-Control: public, max-age=604800` (7 Tage). **Änderst du eine Datei, ohne dass sich die Versionsnummer ändert**, können CDN und Browser noch die alte liefern; die mtime-Versionsnummer von `assetUrl()` löst das; bei handgeschriebenen Adressen ergänze selbst `?v=<8-zufällige-Zeichen>`.

### Im CSS die Variablen der Site nutzen

Plugin-Stile sollen dem Hell-/Dunkel-Modus der Site folgen; schreibe keine festen Farben:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

Der zweite Parameter von `var()` ist der Fallback-Wert; er greift, wenn das Skin die Variable nicht definiert. Die vollständige Variablenliste siehe [Statische Ressourcen von Skins](../skin-dev/assets.nomen). Markenfarben nur als Akzente – nicht flächig.

## Anderen Komponenten etwas hinzufügen

Es gibt einen Fall, in dem ein Plugin keine Seite ausgibt, sondern einem Kern-Komponent eine Fähigkeit hinzufügt. Die Konvention ist **globales Objekt + Fähigkeitserkennung**; bekommt der Kern es nicht, stuft er ab:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // Der Kern nutzt diese beiden Felder, um das <svg> zu zeichnen
    }
};
```

Auf der Kern-Seite:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // Vom Plugin bereitgestellte Fähigkeit verwenden
} else {
    // Fallback: Text anzeigen, damit der Benutzer ihn manuell eingibt
}
```

Ein vorhandenes Beispiel ist das `totp-qr`-Plugin: Es zeichnet den QR-Code der Zwei-Faktor-Anmeldung im Browser; der Schlüssel verlässt die Site nicht; ohne dieses Plugin zeigt die Einstellungsseite nur den Schlüsseltext. Beim Schreiben solcher Plugins denk daran: **der Kern muss auch laufen, ohne deine Existenz zu kennen** – ein fehlendes Plugin soll keinen weißen Bildschirm verursachen.

## Checkliste

- [ ] Jedes `<?=` in Vorlagen hat ein `htmlspecialchars()`
- [ ] `@<slug>` stimmt mit dem Verzeichnisnamen überein
- [ ] Ressourcen sind über `Plugins::style()` / `script()` registriert, kein handgeschriebenes `<link>` in Vorlagen
- [ ] Farben laufen über CSS-Variablen; Hell und Dunkel getestet
- [ ] Auf dem Handy geöffnet (Listen-Seiten von Plugins laufen am leichtesten horizontal über)
