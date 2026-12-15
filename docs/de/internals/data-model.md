<h1>Datenmodell</h1>

30 Tabellen, das Zentrum ist `users`. Zwischen den Tabellen gibt es **keine Fremdschlüssel-Constraints**; die Referenzbeziehungen werden auf Anwendungsebene unterhalten – so werden weder das Löschen von Benutzern, das Verschieben der Datenbank noch das Einspielen von Testdaten von Constraints blockiert. Der Preis dafür ist, dass verwaiste Zeilen selbst bereinigt werden müssen.

## Konten

```
users ─┬─ user_emails            Ein Konto, mehrere E-Mail-Adressen; die Hauptadresse wird hier markiert
       ├─ user_devices           Geräte, mit denen angemeldet wurde (IP / UA / Vertrauensstatus)
       ├─ user_biometrics        WebAuthn-Anmeldedaten (öffentlicher Schlüssel in der DB, privater Schlüssel auf dem Gerät des Benutzers)
       ├─ user_totp_secrets      Schlüssel für die Zwei-Faktor-Authentifizierung
       ├─ user_recovery_codes    Einmalige Wiederherstellungscodes
       ├─ user_temp_keys         Temporäre Schlüssel
       ├─ user_groups            Zugehörigkeit zu Berechtigungsgruppen (Gruppendefinition in config/permissions.php)
       ├─ pending_registrations  Registrierungen ohne Klick auf den Aktivierungslink (temporäre Daten)
       └─ user_identities ─────── identity_providers   Bindungen an Identitäten von Drittanbietern
```

Es gibt außerdem eine `group_rules`-Tabelle: die überschreibenden Berechtigungen, die auf der Seite „Berechtigungen" der Verwaltung eingetragen werden (Gruppe × Fähigkeit = erlauben / verweigern), werden über den Gruppennamen mit `user_groups` verknüpft und hängen nicht an einem einzelnen Benutzer.

Ein paar Stolperfallen:

- `users.email` ist das **alte Feld**; die echten Daten für mehrere E-Mails liegen in `user_emails`. Um festzustellen, ob „eine verifizierte E-Mail vorhanden ist", muss man beide Seiten betrachten.
- `users.unid` ist eine 26-stellige ULID und **ist die einzige nach außen sichtbare Kennung**; `users.id` ist weiterhin der Auto-Increment-Primärschlüssel, und Plugins und Hooks sehen immer einen int.
- `email_verified` betrifft nur die primäre E-Mail. Hat ein Kinderkonto keine eigene E-Mail, läuft die Bestätigung über die Eltern (`FamilyHelper::guardianConfirmed()`).
- Geräte werden „gesehen und gemerkt", sind keine Whitelist: `trusted_at` beeinflusst nur die Strategieentscheidung der Zwei-Faktor-Verifizierung.

## Drittanbieter-Identitäten und sub

```
identity_providers    Anbieter-Konfiguration (GitHub / Google / Microsoft / CaelLabID / benutzerdefiniert)
user_identities       Wer an welche externe ID welches Anbieters gebunden ist
user_app_subjects     Die sub eines Kontos in einer OAuth-Anwendung
```

`user_app_subjects` ist der Schlüssel zu OIDC: **`sub` wird pro Anwendung erzeugt** – derselbe Benutzer erhält in verschiedenen Anwendungen verschiedene sub, sodass Anwendungen Konten untereinander nicht über sub zuordnen können. Gib `users.id` nicht an Integrationen weiter.

Eine Drittanbieter-Identität mit verifizierter E-Mail wird automatisch mit dem Konto derselben E-Mail zusammengeführt; nicht verifizierte Identitäten oder solche ohne E-Mail legen ein neues Konto an.

## Offene Plattform

```
developers            Entwicklerprofile (ein Entwickler kann mehrere Anwendungen haben)
oauth_clients         Anwendung: client_id / Secret-Hash / Callback-Whitelist / scopes
user_authorizations   Frühere Autorisierungen eines Benutzers für Anwendungen (dient der Prüfung „bereits autorisiert, keine erneute Bestätigung nötig“)
oauth_authorization_codes   Einmaliger Autorisierungscode (10 Minuten)
oauth_access_tokens         Zugriffstoken (nur Hash gespeichert, standardmäßig 1 Stunde)
oauth_refresh_tokens        Refresh-Token (nur Hash gespeichert, 180 Tage; nach einmaligem Erneuern wird das alte ungültig)
```

In den Token-Tabellen wird **kein Klartext** gespeichert. Der Klartext wird nur bei der Ausstellung einmal an die Anwendung zurückgegeben; danach bleibt bei Verlust nur die erneute Autorisierung.

## Familie und Wiederherstellung

```
family_groups                  Familiengruppen
family_members                 Mitglieder und Betreuungsverhältnisse (wer wessen Erziehungsberechtigter ist, Einladungsstatus, Auflösungszeitpunkt)
account_recovery_requests      Tickets zur Kontowiederherstellung
```

`account_recovery_requests` enthält ein einmaliges Wiederherstellungs-Token (gehasht) und die Pfade zu den Nachweisdokumenten. Nach der Freigabe einer Anfrage wird ein einmaliger, 7 Tage gültiger Link gesendet; einmal verwendet, ist er ungültig.

## Site-Betrieb

```
site_settings                 Einstellungen aus „Einstellungen“ im Admin-Bereich (Schlüssel-Wert-Paare, überschreiben die Standardwerte in config/)
app_meta                      Installierte Version, Upgrade-Status
activity_logs                 Protokoll von Anmeldungen und Admin-Aktionen
notifications                 Benachrichtigungen innerhalb der Site
user_notification_settings    Schalter pro Benachrichtigungskategorie (ohne Eintrag gilt der Standard)
cache_items                   Speicher des datenbankgestützten Cache-Treibers
plugin_migrations             Ausführungsprotokoll der Plugin-Migrationen
```

`cache_items` und `plugin_migrations` sind **verzichtbar**: Das Leeren des Caches beeinträchtigt den Betrieb nicht, und wenn die Migrationsaufzeichnungen verloren gehen, führt das nächste `plugins migrate` sie erneut aus (Migrationsskripte müssen also wiederholbar sein oder selbst prüfen, dass sie nicht schon gelaufen sind).

## Was unbedingt gesichert werden muss

| Tabelle | Was passiert, wenn sie verloren geht |
| --- | --- |
| `users` / `user_emails` / `user_identities` | Alle Konten sind weg |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | Zwei-Faktor und Biometrie aller Benutzer fallen aus; es bleibt nur der Wiederherstellungsablauf |
| `oauth_clients` | Alle Integrationen fallen sofort aus |
| `site_settings` | Die Verwaltungseinstellungen fallen auf die `config/`-Standardwerte zurück |
| `activity_logs` / `notifications` | Der Verlauf ist weg; der Betrieb ist nicht betroffen |

Der Verlust von `cache_items` / `plugin_migrations` ist praktisch nicht spürbar.

## Der UNID-Kompromiss

Der Primärschlüssel ist weiterhin ein Auto-Increment-int: Ihn zu ändern würde alle verknüpften Tabellen, den Plugin-Vertrag und die Hook-Parameter betreffen – zu destruktiv. Deshalb kommt eine zusätzliche Spalte `unid`:

- Bei Neuinstallationen ist sie in `schema.sql` `NOT NULL` und wird vom Einfügecode explizit erzeugt (`Unid::generate()`).
- Alte Sites erhalten die Spalte per Migration als **nullable**; `Unid::backfill()` in `php bin/nomen upgrade` füllt sie in Batches auf (500 Zeilen pro Batch).
- URLs, Logs und CSV in der Verwaltung verwenden die UNID; Plugins bekommen weiterhin einen int.

Welche Tabellen haben `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. Die übrigen Tabellen geben keine externe Nummer heraus und bekommen daher keine.

## Die zwei Datenbanken

`database/schema.sql` (MySQL/MariaDB) und `database/schema.sqlite.sql` (SQLite) werden **parallel unterhalten**; auch die Migrationsskripte kommen paarweise (`*.mysql.sql` / `*.sqlite.sql`).

Beim Schreiben von SQL auf die Unterschiede zwischen beiden achten:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | keine |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + Prüfung auf Anwendungsebene |

Bei Änderungen der Tabellenstruktur müssen **beide geändert werden**; erst beide Varianten lokal durchlaufen lassen, dann ausliefern. CI führt nur SQLite aus (`tests/run.php`); MySQL-Syntaxfehler müssen lokal selbst geprüft werden.

## Abfragen

Für eigene Tabellen holt sich ein Plugin ein PDO über `Database::getInstance()` und folgt dabei dem Driver der Site:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Drei Regeln:

- **Immer Prepared Statements**; keine Benutzereingaben in SQL einbauen.
- Nicht in Schleifen abfragen (die Art „eine Abfrage noch nicht fertig, schon die nächste"); entweder alles in einem `IN (...)` holen oder cachen.
- Beim Paginieren großer Tabellen `WHERE id < :last ORDER BY id DESC LIMIT n` verwenden, nicht `LIMIT offset, n` – weiter hinten wird es immer langsamer.
