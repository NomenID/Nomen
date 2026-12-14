<h1>Datenmodell</h1>

30 Tabellen, das Zentrum ist `users`. Zwischen den Tabellen gibt es **keine Fremdschlüssel-Constraints**; die Referenzbeziehungen werden auf Anwendungsebene unterhalten – so werden weder das Löschen von Benutzern, das Verschieben der Datenbank noch das Einspielen von Testdaten von Constraints blockiert. Der Preis dafür ist, dass verwaiste Zeilen selbst bereinigt werden müssen.

## Konten

```
users ─┬─ user_emails            一个账号多个邮箱，主邮箱标在这里
       ├─ user_devices           登录过的设备（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 凭据（公钥在库，私钥在用户设备）
       ├─ user_totp_secrets      两步验证密钥
       ├─ user_recovery_codes    一次性恢复码
       ├─ user_temp_keys         临时密钥
       ├─ user_groups            权限组归属（组定义在 config/permissions.php）
       ├─ pending_registrations  没点激活链接的注册（临时数据）
       └─ user_identities ─────── identity_providers   第三方身份绑定
```

Es gibt außerdem eine `group_rules`-Tabelle: die überschreibenden Berechtigungen, die auf der Seite „Berechtigungen" der Verwaltung eingetragen werden (Gruppe × Fähigkeit = erlauben / verweigern), werden über den Gruppennamen mit `user_groups` verknüpft und hängen nicht an einem einzelnen Benutzer.

Ein paar Stolperfallen:

- `users.email` ist das **alte Feld**; die echten Daten für mehrere E-Mails liegen in `user_emails`. Um festzustellen, ob „eine verifizierte E-Mail vorhanden ist", muss man beide Seiten betrachten.
- `users.unid` ist eine 26-stellige ULID und **ist die einzige nach außen sichtbare Kennung**; `users.id` ist weiterhin der Auto-Increment-Primärschlüssel, und Plugins und Hooks sehen immer einen int.
- `email_verified` betrifft nur die primäre E-Mail. Hat ein Kinderkonto keine eigene E-Mail, läuft die Bestätigung über die Eltern (`FamilyHelper::guardianConfirmed()`).
- Geräte werden „gesehen und gemerkt", sind keine Whitelist: `trusted_at` beeinflusst nur die Strategieentscheidung der Zwei-Faktor-Verifizierung.

## Drittanbieter-Identitäten und sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` ist der Schlüssel zu OIDC: **`sub` wird pro Anwendung erzeugt** – derselbe Benutzer erhält in verschiedenen Anwendungen verschiedene sub, sodass Anwendungen Konten untereinander nicht über sub zuordnen können. Gib `users.id` nicht an Integrationen weiter.

Eine Drittanbieter-Identität mit verifizierter E-Mail wird automatisch mit dem Konto derselben E-Mail zusammengeführt; nicht verifizierte Identitäten oder solche ohne E-Mail legen ein neues Konto an.

## Offene Plattform

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

In den Token-Tabellen wird **kein Klartext** gespeichert. Der Klartext wird nur bei der Ausstellung einmal an die Anwendung zurückgegeben; danach bleibt bei Verlust nur die erneute Autorisierung.

## Familie und Wiederherstellung

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests` enthält ein einmaliges Wiederherstellungs-Token (gehasht) und die Pfade zu den Nachweisdokumenten. Nach der Freigabe einer Anfrage wird ein einmaliger, 7 Tage gültiger Link gesendet; einmal verwendet, ist er ungültig.

## Site-Betrieb

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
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
