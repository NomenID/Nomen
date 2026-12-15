<h1>Vorlagen überschreiben</h1>

Die Methode des Skins, das Erscheinungsbild zu ändern, besteht darin, **eine Datei mit demselben Namen abzulegen**. Wenn der Kern `login` rendert, sucht er zuerst im Skin-Verzeichnis: findet er deine Datei, verwendet er sie; findet er sie nicht, verwendet er die des Kerns.

## Suchreihenfolge

`Response::view('login', $data)`:

1. im aktuellen Skin `skins/<skin>/templates/login.php`
1. im Standard-Skin `skins/<default>/templates/login.php`
1. im Kern `templates/login.php`

Plugin-Vorlagen (`@<slug>/<name>`) haben eine Ebene mehr:

1. aktueller Skin `skins/<skin>/templates/@example/list.php`
1. Standard-Skin `skins/<default>/templates/@example/list.php`
1. Plugin selbst `plugins/example/templates/list.php`

Daher kann der Skin **auch Plugin-Vorlagen ein einheitliches Aussehen geben** – das ist der Schlüssel dafür, dass Plugins und Skins getrennt gepflegt werden können.

## Was überschreiben

| Was du ändern willst | Überschreibung | Hinweis |
| --- | --- | --- |
| Layout der Anmeldeseite | `templates/login.php` | Feldnamen des Formulars und `action` dürfen nicht geändert werden, sonst funktioniert die Anmeldung nicht mehr |
| Registrierungsseite | `templates/register.php` | Wie oben |
| Startseite | `templates/home.php` | Wenn es nur ums Layout geht, ist es einfacher, Titel und Schaltflächen im Adminbereich unter „Startseite“ zu ändern |
| Hülle für Spezialseiten | `templates/special.php` | Wird für die Versionsseite und die Lizenzseite verwendet |
| Die vier Seiten der Kontowiederherstellung | `templates/recovery*.php` | Die vier gehören zusammen; wenn du eine änderst, ändere alle |

Welche Variablen in jedem Template verfügbar sind, siehst du in der [Vorlagen-Referenz](../templates/index.nomen) – sie wird aus allen `Response::view()`-Aufrufstellen generiert und ist zuverlässiger als eine handgeschriebene Liste.

## Variablen kommen vom Aufrufer

Die Variablen im Template stammen aus dem Array von `Response::view('login', [...])`; der Skin kann nicht einfach eine weitere verlangen. Wenn das Template eine weitere Variable bekommen soll, muss der Kern-Code geändert werden – **beim Überschreiben eines Templates musst du also die ursprünglichen Variablen verwenden**, nicht selbst welche hinzufügen.

Ein praktisches Beispiel (Variablen von `templates/login.php`):

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

Behalte beim Ändern des Layouts alle diese Variablen und verändere nur die HTML-Struktur und die Klassen.

## Seitenhülle und Hierarchie des Inhalts

Das Layout (`layouts/`) ist für die Hülle zuständig, das Template (`templates/`) für den Inhalt. Das sind zwei getrennte Dinge:

- Nur Kopf- und Fußzeile ändern → Layout anpassen
- Nur das Innere einer Seite ändern → Template anpassen
- Farben ändern → CSS-Variablen anpassen (siehe [Statische Ressourcen](assets.nomen))

Du kannst auch das gesamte HTML der Seite ins Template kopieren und im Layout nur noch `$content` lassen, das funktioniert. Aber wenn der Kern dann das Layout aktualisiert (z. B. ein neues meta hinzufügt), bleibst du zurück. **Wenn du nur das Layout ändern kannst, kopiere nicht das Template.**

## Die drei Modi der Startseite

Die Startseite ist kein festes Template; sie hängt davon ab, wie „Startseite“ im Adminbereich konfiguriert ist:

| Modus | Rendering |
| --- | --- |
| Standard | `templates/home.php` |
| Bestimmte Pages-Seite | `templates/home-page.php` (Inhalt kommt vom Seiteninhalt) |
| `config/home-*.php` | `templates/home-custom.php` (Hülle, Inhalt liefert jene Datei) |

Das Überschreiben von `home.php` betrifft nur den ersten Modus. Wechselt der Seitenbetreiber den Modus, greift deine Überschreibung nicht mehr – das ist erwartetes Verhalten, kein Bug.

## Eigene Partials des Skins

Der Skin kann eigene `partials/` haben und sie im Layout direkt mit `require` einbinden:

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**Partials, die nicht überschrieben werden sollen, kann man so schreiben**; wenn dieses Partial aber ebenfalls von einem anderen Skin ersetzt werden können soll (z. B. wenn du eine Skin-Familie machst), leg es in `templates/` ab und hol es über `Skins::template()`:

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

Die zwei öffentlichen Partials des Kerns (`_lang_picker`, `_mobile_menu`) verwenden genau diese Methode; Skins können sie überschreiben, Plugins können sie wiederverwenden.

## Keine Kern-Dateien ändern

`templates/` und `public/css/` gehören dem Kern; wenn du sie im Skin änderst, werden sie beim nächsten Update überschrieben. Alle Änderungen gehören in das Skin-Verzeichnis:

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          wird über /skin-assets/example/ ausgeliefert
```

## Checkliste

- [ ] In den überschriebenen Templates fehlt keine Variable
- [ ] `method` / `action` der Formulare, Feldnamen und das CSRF-Feld sind unverändert
- [ ] Die drei Modi der Startseite je einmal durchgeschaltet
- [ ] Nach Rückkehr zum Standard-Skin funktioniert die Site noch normal (dann hat die Überschreibung den Kern nicht verunreinigt)
