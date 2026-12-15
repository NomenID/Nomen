<h1>Website-Gesundheit</h1>

Auf der Admin-Seite „Website-Gesundheit“ (`/admin/site-health`) werden PHP, Erweiterungen, Datenbank, Migrationen, Verzeichnisberechtigungen, geplante Aufgaben, E-Mail, Site-Adresse, Cache, automatische Updates, Nomen-Unterstützung, Opcache, Festplatte, Passwort-Hashing und Plugin-Abhängigkeiten zu einer Checkliste zusammengefasst. Bei der PHP-Version wird zugleich auf PHP2Shell (CVE-2026-109618 / CVE-2026-109619) geprüft; ist das System betroffen, gibt es eine Warnung mit Empfehlung zu Upgrade oder Abschaltung der Website sowie Referenzlinks. „Passwort-Hashing“ berechnet tatsächlich einen Hash und verifiziert ihn und ermittelt nebenbei, wie viele Konten noch auf dem alten Algorithmus laufen; wenn der Host kein Argon2 hat oder mangels Speicher automatisch auf bcrypt zurückfällt, wird ein Hinweis angezeigt. Jedes Ergebnis fällt in eine von drei Stufen:

| Status | Bedeutung |
| --- | --- |
| `critical` | Beeinträchtigt bereits die Nutzung – zuerst beheben |
| `recommended` | Kein Hindernis für den Betrieb, Änderung aber empfehlenswert |
| `good` | In Ordnung |

Auf der Seite lässt sich jederzeit „Erneut prüfen“ anklicken; die Übersichtsseite zeigt ebenfalls eine Zusammenfassungskarte. Jede Prüfung ist standardmäßig eingeklappt; beim Aufklappen sieht man die vollständige Beschreibung, Referenzlinks und „Diesen Eintrag ignorieren“.

## Prüfungen ignorieren

Ignorierte Prüfungen fließen nicht in den Gesamtstatus ein und erscheinen auch nicht in der Gruppenliste; sie bleiben nur unten auf der Seite unter „Ignorierte Prüfungen“ stehen und können jederzeit wiederhergestellt werden. Die Ignorier-Regeln werden in `health.ignored` der `site_settings` gespeichert (JSON-Array). Wenn ein Plugin deaktiviert wird, können seine Prüfungen nicht mehr ausgeführt werden, bleiben aber in der Ignorier-Liste, damit sie leicht wiederhergestellt werden können.

Ignorieren stoppt nur die Meldung und ändert nichts an den Fakten. Bei Prüfungen wie PHP-Version oder Datenbank-Migrationen besteht das Problem nach dem Ignorieren weiterhin.

## Prüfungen über Plugins hinzufügen

Prüfungen lassen sich über den Filter `admin.site_health.tests` hinzufügen; Format:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // optional: höchstens 6, nur http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` darf nur aus `a-z0-9._-` bestehen und muss mit einem Kleinbuchstaben beginnen, höchstens 64 Zeichen; ist `status` nicht eine der drei Stufen, wird es als `good` behandelt. `label` / `description` werden als fertiger Text direkt angegeben; die Übersetzung übernimmt das Plugin selbst. `links` werden im aufgeklappten Eintrag angezeigt.

## Karten der Übersichtsseite

Die Karten „Website-Gesundheit“, „Redis“, „Plugins“, „News“ und „Aktivität“ auf der Übersichtsseite lassen sich nach oben und unten verschieben; die Reihenfolge wird je Administrator gespeichert, und zwar in `users.dashboard_order`; die Zahlen-Statistik oben bleibt fest an Ort und Stelle. Plugins können Einträge zur News-Karte hinzufügen:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
