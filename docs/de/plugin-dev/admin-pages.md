<h1>Admin-Seiten</h1>

Die Admin-Oberfläche ist eine Vue-Single-Page-Anwendung; Plugin-Seiten sind weiterhin **HTML, das vom Server zurückgegeben wird**: Das Frontend ruft `{title, description, tabs, body}` von `/api/admin/plugin/<slug>` ab und setzt `body` in das Panel ein. Ein Plugin muss also kein Vue können; es genügt, HTML auszugeben.

## Registrierung

Im Manifest schreiben:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

Oder Code in `boot` schreiben (äquivalent):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Feld | Beschreibung |
| --- | --- |
| `title` | Seitenname, als englischer Originaltext geschrieben; wird beim Rendern durch `t()` geleitet |
| `description` | Die Beschreibungszeile unter dem Seitennamen; wird ebenfalls durch `t()` geleitet |
| `handler` | Gibt einen HTML-String zurück |
| `menu` | Zeichenkette = Menütext; `false` = nicht im Menü, nur direkt unter `/admin/<slug>` erreichbar |
| `ability` | Optional. Fähigkeit zum Ansehen der Seite und zum Aufrufen der Datenschnittstelle (z. B. `bookmarks.manage`); ohne Angabe wird nur `admin.access` verlangt. Menü, `/api/admin/plugin/<slug>` und Controller prüfen sie |
| `group` | Name der Seitenleisten-Gruppe; wenn nicht angegeben, wird sie zusammen mit den Kernseiten aufgelistet |
| `order` | Je kleiner, desto weiter vorne; die Kernseiten verwenden 10–30 |

Der slug darf nur `a-z`, `0-9` und Bindestriche enthalten; bei einem Fehler erscheint ein Eintrag im Protokoll und die Seite wird nicht registriert. Auch wenn der POST-Endpunkt für das Formular seine Route selbst registriert, muss er dieselbe Fähigkeits-Middleware tragen; nicht nur die Seitenschnittstelle absichern.

## Tabs

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

Wenn `tabs` vorhanden ist, wird `handler` nicht mehr verwendet. Das Frontend wechselt Tabs, indem es `?tab=<id>` ändert und die JSON-Daten neu abruft; jeder Tab-Handler muss daher unabhängig rendern können.

## Formulare

Füge dem Formular `data-admin-ajax` hinzu; die Übermittlung übernimmt die Oberfläche: Sie sendet einen POST an die `action` des Formulars, und nach Erfolg aktualisiert sich das Panel automatisch.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Wenn zuerst ein Bestätigungsdialog erscheinen soll: `data-admin-confirm="Delete this bookmark?"` (der Text wird maskiert, also direkt den Text hinschreiben).
- Um nach der Verarbeitung zu einer Admin-Seite zurückzuspringen: im Formular `<input type="hidden" name="_return" value="admin">` mitgeben; im Controller selbst prüfen.
- **CSRF ist Pflicht**: `Csrf::field()` gibt ein verstecktes Feld aus; in der Verarbeitungsfunktion `Csrf::verify()`.
- Links auf `/admin/...` übernimmt die SPA; externe Links mit `target="_blank"` versehen.

## Styles

Das Backend bringt einen Satz Klassen mit; direkt verwenden, keine eigene Kopie anlegen:

| Klasse | Verwendung |
| --- | --- |
| `a-card` | Weißer Kartencontainer |
| `a-table` | Tabelle |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Schaltflächen |
| `a-input` / `a-select` / `a-textarea` | Formularsteuerelemente |
| `a-field` | Wrapper aus Label + Steuerelement |
| `a-tabs` | Tab-Leiste |
| `a-empty` | Leerer Zustand |

Zusätzliches CSS / JS nötig:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Beide werden nur im Admin-Layout ausgegeben. Die Pfade sind relativ zur Site-Wurzel, nicht zum Plugin-Verzeichnis.

## Kern-Admin-Seiten ändern

Jede Liste im Backend öffnet einen `filter`; Plugins können Daten hinzufügen (ohne die Semantik der Kernfelder zu entfernen):

| Hook | Erhält | Fügt hinzu |
| --- | --- | --- |
| `admin.menu.items` | Seitenleisten-Menüpunkte | Eigene Menüpunkte (die nicht in der `pages`-Registrierung stehen) |
| `admin.dashboard.stats` | Statistikzahlen der Übersichtsseite | Sonder-Konten nach Vorgabe der Site abziehen |
| `admin.dashboard.cards` | Statistik-Karten der Übersichtsseite | Eigene Zählkarten des Plugins |
| `admin.dashboard.online` | Online-Benutzer | Online-Liste filtern |
| `admin.dashboard.recent_logs` | Letzte Aktivitäten | Letzte Logs filtern |
| `admin.dashboard.site` | Site-Infoblock der Übersichtsseite | Ergänzungen wie Laufstatus, Version |
| `admin.dashboard.news` | Nachrichtenkarte der Übersichtsseite | Eigene Ankündigungen / Neuigkeiten des Plugins |
| `admin.dashboard.data` | Gesamte Daten der Übersichtsseite | Letzte Absicherung: Felder oder Pagination ändern |
| `admin.site_health.tests` | Liste der Site-Gesundheitstests | Eigene Health-Checks des Plugins |
| `admin.users.query` | Benutzerlisten-Abfrage | `where` / `from` / `order` anhängen |
| `admin.users.filters` | Filteroptionen der Benutzerliste | Filteroptionen anhängen |
| `admin.users.sorts` | Sortieroptionen der Benutzerliste | Sortierweisen anhängen |
| `admin.users.rows` | Zeilen der Benutzerliste | Pro Benutzer eine Datenspalte hinzufügen |
| `admin.users.data` | Gesamte Daten der Benutzerliste | Letzte Absicherung: Felder oder Pagination ändern |
| `admin.user.detail` | Detail-Payload des Benutzers | Auf der Detailseite einen Block hinzufügen |
| `admin.apps.list` / `admin.apps.detail` | App-Liste / -Detail | Wie oben |
| `admin.logs.rows` | Aktivitätslog-Zeilen | Wie oben |
| `admin.settings.data` | Daten der Einstellungsseite | Auf der Einstellungsseite einen Abschnitt hinzufügen |
| `admin.settings.saved` | Gespeicherte Einstellungswerte | Entsprechend speichern oder Cache leeren |
| `admin.plugin.page.body` | HTML der Plugin-Admin-Seite | Auf Seiten anderer Plugins Dinge hinzufügen (selten verwendet) |

### Benutzerlisten-Abfrage

`admin.users.query` erhält `select`, `from`, `where`, `params`, `order`, `limit`, `offset` und `search` / `filter` / `sort` / `page` und gibt dieselbe Struktur zurück. `where` ist ein Array aus SQL-Fragmenten, `params` sind benannte Platzhalter; `from` und `order` werden unverändert in das SQL eingefügt, das Plugin sorgt selbst für die Sicherheit. Zum Filtern über eine verknüpfte Tabelle `EXISTS` verwenden, nicht JOIN mit Eins-zu-Viele, sonst wird die Pagination-Summe doppelt. Filteroptionen in `admin.users.filters` anhängen und in der Abfrage je nach `filter` das passende `where` ergänzen.

### Format der Site-Gesundheitstests

Jeder Eintrag, der zu `admin.site_health.tests` hinzugefügt wird:

```php
[
    'id'          => 'myplugin.queue',      // beginnt mit Kleinbuchstaben, höchstens 64
    'label'       => t('Queue worker'),     // direkt den fertigen Text angeben
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',              // optional
    'links'       => [                      // optional, höchstens 6 http(s)-Links
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` übersetzt das Plugin selbst; der Kern übernimmt nur Einordnung und Anzeige.

Nachrichteneinträge der Übersichtsseite (`admin.dashboard.news`) verwenden `{id, title, date, url, priority, summary}`; `priority` nutzt `security` / `critical` / `normal` / `feature` — das beeinflusst nur die Badge-Farbe.

Beim Hinzufügen von Feldern zu `admin.users.rows` beachten: **keine sensiblen Werte hineinlegen**; die Listen im Backend werden als CSV exportiert.

## Ein vollständiges Beispiel

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

Die Adresse von `save` ist keine `/admin/...`-Seite, sondern eine normale POST-Route, die in `boot` registriert wird:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

Das POST-Ziel eines Admin-Formulars kann eine beliebige Adresse sein; `data-admin-ajax` verlangt nur, dass JSON zurückgegeben wird.
