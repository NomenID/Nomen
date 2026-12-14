<h1>Berechtigungsmodell</h1>

In Nomen ist „wer was darf" ein System aus **Gruppen + Fähigkeiten**: Die Prüfung fragt nur nach Fähigkeiten, nicht nach Rollen. Wer das verwechselt, glaubt schnell, dass „angemeldet sein zum Sehen reicht" oder dass „Plugins die Admin-Seiten frei anfassen dürfen".

Von drei Referenzsystemen jeweils ein Stück: Fähigkeitsprüfung nach WordPress (`current_user_can`), Gruppenaddition nach MediaWiki (`$wgGroupPermissions`), Plugin-Deklaration nach Flarum (die Erweiterung registriert ihre ability selbst).

## Drei-Schichten-Struktur

| Schicht | Wo sie lebt | Wer sie ändert |
| --- | --- | --- |
| Fähigkeit ability | im Code registriert, z. B. `users.manage` | Core und Plugins |
| Gruppe group | deklariert in `config/permissions.php`; Regeln aus dem Backend überschreiben die Tabelle `group_rules` | Site-Betreiber |
| Gruppen des Benutzers | Tabelle `user_groups` | Benutzerdetailseite im Backend / CLI |

Ein Benutzer kann gleichzeitig in mehreren Gruppen sein; die Fähigkeiten werden vereinigt. Die Standardgruppen stehen in `config/permissions.php`:

- `*`: implizite Gruppe, alle Anfragenden (auch nicht Angemeldete). Leg hier keine sensiblen Fähigkeiten ab.
- `user`: implizite Gruppe; jedes angemeldete Konto mit normalem Status ist automatisch dabei.
- `administrator`: Administratoren, standardmäßig `*` (alle Fähigkeiten, auch die, die Plugins später registrieren).

`users.role` existiert noch, aber nur als Kompatibilitäts-Schnappschuss: Die Prüfung richtet sich nach Gruppen; `role = 'admin'` gilt auf alten Datenbanken ohne Migrationen als in der Gruppe `administrator`. `user:promote` / `user:demote` und „Administratorrechte vergeben" im Backend ändern beide Seiten gemeinsam.

## Prüfung

```php
Gate::can('users.manage');                  // 当前会话
Gate::can('pages.edit', $page);             // 带上下文，走插件注册的 checker
Gate::allows('logs.view');                  // 模板友好别名
Gate::userCan($userId, 'logs.view');        // 指定用户（OAuth 令牌、CLI、后台）
```

Die Regeln, in dieser Reihenfolge:

1. Alle Gruppen des Benutzers werden vereinigt; **lehnt irgendeine Gruppe die Fähigkeit explizit ab, wird verweigert**, sonst ist es erlaubt, wenn irgendeine Gruppe sie erlaubt.
1. Keine Gruppe erwähnt die Fähigkeit → Standardverweigerung.
1. Fähigkeiten mit registriertem checker laufen nach bestandener Gruppenprüfung zusätzlich durch den checker („Ist dieser Datensatz meiner?").
1. Der Filter-Hook `gate.check` gibt Plugins die letzte Stimme.

Das Prüfergebnis wird je Anfrage gecacht, nicht in der Session: **Gruppen- oder Regeländerungen wirken sofort auf die laufende Session**, ohne erneutes Anmelden.

## Routen-Middleware

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);                 // 登录就行
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);       // 旧写法，等价 can:admin.access
```

Routen ohne Middleware sind öffentlich und anonym aufrufbar. Ein falsch geschriebener Middleware-Name führt zu 500, nie zu einer Standardfreigabe.

Die eigenen Endpunkte des Backends sind nach Fähigkeiten getrennt: Benutzerseite braucht `users.manage`, Logseite `logs.view`, Einstellungsseite `settings.manage`… die Hülle `/admin` braucht nur `admin.access`. Die Gruppe `administrator` ist `*`, Administratoren sehen also dasselbe wie zuvor.

## Website-API

Der dritte Parameter von `Api::action/list/meta/prop`:

| access | wer |
| --- | --- |
| `public` | anonym lesbar |
| `admin` | `admin.access`: Admin-Session oder OAuth-Bearer-Token eines **Administrators** |
| Fähigkeitsname, z. B. `users.manage` | der Benutzer von Session oder Token besitzt die Fähigkeit |

Ein falscher access-Name führt zu 500, nie zu einer Standardfreigabe.

## OAuth-/OIDC-Scopes

| scope | was er gewährt |
| --- | --- |
| `openid` | `sub` (ID auf App-Ebene) |
| `profile` | Anzeigename, Avatar |
| `email` | verifizierte E-Mail |

**Scopes sind für die App sichtbar, keine für den Benutzer sichtbaren Berechtigungen**; sie sind eine dazu orthogonale Dimension zum Fähigkeitssystem. Auf der Bestätigungsseite sieht der Benutzer genau diese Punkte; „Kann der Benutzer das Passwort ändern" fällt nicht in den Zuständigkeitsbereich von Scope.

`sub` wird je App erzeugt (`user_app_subjects`), derselbe Benutzer ist also in verschiedenen Apps eine andere Identität — Apps können darüber keine Konten miteinander verknüpfen.

## Plugins: Fähigkeiten deklarieren, nicht selbst über Admins richten

Plugins registrieren ihre eigenen Fähigkeiten (aufgerufen in `boot()`):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',            // 词典键，后台网格里显示
    'description' => 'Create and edit documentation pages',
]);

// 带归属判定的能力：组授权通过后，还要过这个闭包
Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

Für „nur die eigenen Inhalte bearbeiten" nutzt du das vorhandene `Permissions::owns()` statt selbst ein Closure zu schreiben. Es vergleicht den Ressourcen-Autor anhand eines Felds und kann auch Personen mit Verwaltungsrecht durchlassen:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

Wird der zweite Parameter mit dem Namen einer Verwaltungsfähigkeit gefüllt, dürfen deren Inhaber auch fremde Inhalte bearbeiten; bleibt er leer, zählt nur der Autor selbst. `owns()` akzeptiert sowohl Arrays als auch Objekte.

Danach:

```php
Gate::can('pages.edit', $page)   // false：不是作者
```

Diese Spalte erscheint automatisch auf der „Berechtigungen"-Seite im Backend; der Site-Betreiber vergibt sie an jede Gruppe seiner Wahl — **das Plugin muss weder den Core ändern noch einen Schalter im Backend einbauen**.

Plugins müssen die Zuordnung ihrer eigenen Ressourcen weiterhin selbst prüfen. `Gate` beantwortet „darf ich diese Art von Ding anfassen", nicht „gehört dieser Datensatz dir" — das letztere entweder über einen checker oder in der Abfrage über `WHERE user_id = :me`:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    // 不是自己的：给 404 而不是 403，别让人试探出「这条存在」
    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**Der häufigste Weg, wie Rechte überschritten werden**, ist: erst die id holen, dann löschen, ohne die Zuordnung zu prüfen. Der Kern des Codes oben ist der Satz `$row['user_id'] !== $userId`.

## Vordefinierte Rollen

Der Site-Betreiber muss Fähigkeiten nicht Feld für Feld anklicken. Der Abschnitt `roles` in `config/permissions.php` benennt gängige Kombinationen (z. B. `moderator` = Benutzer verwalten + Wiederherstellungen prüfen + Logs ansehen); auf der „Berechtigungen"-Seite im Backend wählt man Gruppe + Rolle und wendet sie mit einem Klick an.

Anwenden schreibt die Fähigkeiten der Rolle einzeln als allow-Regeln der Gruppe, **nur hinzufügen, nie entfernen** — einzelne Einträge lassen sich danach trotzdem ändern. Es läuft durch dieselbe Prüfung wie die Tabelle: implizite Gruppen und die superadmin-Gruppe sind ausgenommen, geschützte Fähigkeiten erfordern weiterhin sudo. Eine geänderte Rollendefinition betrifft nur künftige Anwendungen, nicht bereits angewendete Gruppen.

## Was Benutzer sehen

Unter „Einstellungen → Was ich tun kann" sieht der Benutzer die Fähigkeitsliste, die er über seine Gruppen erhält, und weiß, was sein Konto auf dieser Website kann. Fähigkeiten mit Zuordnungsprüfung sind als „nur eigene Inhalte" markiert, ohne Prüfdetails auszubreiten; geschützte Fähigkeiten werden nicht angezeigt.

## Kommandozeile

```bash
php bin/nomen group:list                       # 组、成员数、各组生效能力
php bin/nomen group:list alice                 # 某人在哪些组
php bin/nomen group:assign alice support       # 加进组
php bin/nomen group:remove alice support       # 移出组
php bin/nomen perms:list                       # 全部已注册能力
php bin/nomen group:assign alice administrator # 把自己锁在门外时的救命命令
```

Die Tabelle im Backend erlaubt es, die Gruppe `administrator` auf „darf nichts" zu setzen — das ist die Freiheit des Site-Betreibers. Wer sich wirklich aussperrt, rettet sich mit dem letzten Befehl.

## Familien und Minderjährige

Mit dem Feature `guardians` kommt eine zusätzliche Schicht **Beziehungen** hinzu; sie ist keine Fähigkeit:

- Minderjährige Konten gehören zu einer Familiengruppe; Vormünder können einen Teil der Kinddaten sehen und für das Kind zustimmen.
- Hat ein Kinderkonto keine eigene Verifizierungs-E-Mail, gilt die Bestätigung der Erziehungsberechtigten (`consent_at`) ebenfalls als Passieren des Verifizierungs-Gate.
- Diese Beziehungen liegen in `family_members`; `FamilyHelper` enthält passende Prüffunktionen.

Für Plugin-Funktionen, die „nur Vormünder dürfen sehen" brauchen, verwende `FamilyHelper` statt selbst SQL zur Beziehungsprüfung zu schreiben.

## Was es nicht ist

- **Hooks sind keine Berechtigungen**. Ein `run`-Hook, der `false` zurückgibt, kann spätere Callbacks unterbrechen, aber nicht darüber entscheiden, „ob diese Person sich anmelden darf".
- **Skins sind keine Berechtigungen**. Ein Skin bestimmt nur das Aussehen; die Daten im Template kommen vom Controller; ein Skin kann einen Button verstecken, aber nicht den Endpunkt.
- **Ein verstecktes Menü ist keine Berechtigung**. `menu => false` hält es nur aus der Seitenleiste heraus; die Adresse bleibt aufrufbar; zum Blockieren braucht es Middleware oder `access`.
- **`users.role` ist keine Berechtigungsquelle**. Es ist ein Kompatibilitäts-Schnappschuss; die Prüfung sieht auf Gruppen; weichen beide voneinander ab, gilt die Vereinigung aus Gruppen und `role`.

## Checkliste

- [ ] Jede Route, die Daten ändert, hat `auth` (oder strenger)
- [ ] Jeder POST ruft `Csrf::verify()` auf
- [ ] Jeder Datenabruf per id prüft die Zuordnung
- [ ] Verwaltungs-Endpunkte nutzen Middleware (`can:xxx` / `admin`), statt `if (!isAdmin()) return 404;` handschriftlich in Funktionen zu schreiben
- [ ] Neue Plugin-Funktionen registrieren Fähigkeiten, statt den Site-Betreiber selbst konfigurieren zu lassen
- [ ] Bei unerlaubtem Zugriff auf private Ressourcen kommt 404, nicht 403
