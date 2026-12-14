<h1>Datamodel</h1>

De database telt 30 tabellen, met `users` in het centrum. Tussen tabellen bestaan **geen foreign key-constraints**; de referenties worden op applicatieniveau onderhouden — zo blokkeren constraints niets bij het verwijderen van gebruikers, het overzetten van de database of het laden van testdata. De prijs is dat je verweesde rijen zelf moet opruimen.

## Accounts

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

Er is ook een `group_rules`-tabel voor rechten: de override-authorisaties die op de pagina «Rechten» in het beheer worden vastgelegd (groep × capaciteit = toestaan / weigeren), gekoppeld aan `user_groups` op groepsnaam, niet aan een specifieke gebruiker.

Een paar valkuilen:

- `users.email` is een**verouderd veld**; de echte meervoudige e-mailgegevens staan in `user_emails`. Om te bepalen of er een geverifieerd e-mailadres is, moet je beide bekijken.
- `users.unid` is een ULID van 26 tekens en **het enige dat naar buiten wordt getoond**; `users.id` blijft de auto-increment primaire sleutel, en plugins en hooks zien altijd een int.
- `email_verified` betreft alleen het primaire e-mailadres. Wanneer een kinderaccount geen eigen e-mailadres heeft, loopt de bevestiging via de ouder (`FamilyHelper::guardianConfirmed()`).
- Apparaten worden «geregistreerd zodra ze gezien zijn», niet als whitelist: `trusted_at` beïnvloedt alleen de beleidsbeslissing voor de tweestapsverificatie.

## Third-party identiteiten en sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` is de sleutel van OIDC: **`sub` wordt per applicatie gegenereerd**. Dezelfde gebruiker krijgt in verschillende applicaties een andere sub, dus applicaties kunnen geen accounts aan elkaar koppelen via sub. Stuur `users.id` nooit naar integrerende partijen.

Een third-party identiteit met een geverifieerd e-mailadres wordt automatisch samengevoegd met het account met datzelfde e-mailadres; zonder verificatie of zonder opgegeven e-mailadres wordt een nieuw account aangemaakt.

## Open platform

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

In de token-tabellen staat **geen plaintext**. De plaintext wordt alleen bij uitgifte één keer aan de applicatie teruggegeven; raak je hem daarna kwijt, dan kun je alleen opnieuw autoriseren.

## Gezin en herstel

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests` bevatten een eenmalig hersteltoken (gehasht) en het pad naar de bewijsstukken. Zodra een verzoek is goedgekeurd, wordt een eenmalige link verstuurd die 7 dagen geldig is en ongeldig wordt zodra hij gebruikt is.

## Sitewerking

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` en `plugin_migrations` **mogen verloren gaan**: de cache wissen raakt de bedrijfsvoering niet, en als de migratieregistratie weg is, draait het volgende `plugins migrate` alles opnieuw (migratiescripts moeten dus herhaalbaar zijn, of je moet zelf bevestigen dat ze nog niet zijn uitgevoerd).

## Wat moet worden geback-upt

| Tabel | Wat gebeurt er als het weg is |
| --- | --- |
| `users` / `user_emails` / `user_identities` | Alle accounts zijn weg |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | Alle tweestapsverificatie en biometrie van gebruikers werken niet meer; alleen het herstelproces resteert |
| `oauth_clients` | Alle integrerende partijen werken meteen niet meer |
| `site_settings` | De beheerinstellingen vallen terug op de standaardwaarden uit `config/` |
| `activity_logs` / `notifications` | De historie gaat verloren, maar de bedrijfsvoering wordt niet geraakt |

Verlies van `cache_items` / `plugin_migrations` is vrijwel niet te merken.

## De afweging rond UNID

De primaire sleutel blijft een auto-increment int: de primaire sleutel wijzigen zou alle gerelateerde tabellen, plugin-contracten en hook-parameters raken — te destructief. Daarom is er een aparte kolom `unid` toegevoegd:

- In de `schema.sql` van een nieuw geïnstalleerde site is hij `NOT NULL` en wordt hij expliciet gegenereerd door de invoegcode (`Unid::generate()`).
- Bestaande sites krijgen bij upgrade via een migratie een**nullable** kolom; `Unid::backfill()` in `php bin/nomen upgrade` vult hem in batches aan (500 rijen per batch).
- In het beheer gebruiken de URL's, logboeken en CSV de UNID; plugins ontvangen nog steeds een int.

Welke tabellen hebben `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. De overige tabellen tonen geen id naar buiten toe en krijgen er geen.

## Twee databases

`database/schema.sql` (MySQL/MariaDB) en `database/schema.sqlite.sql` (SQLite) worden **parallel onderhouden**; de migratiescripts bestaan ook in paren (`*.mysql.sql` / `*.sqlite.sql`).

Let bij het schrijven van SQL op de verschillen tussen beide:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | geen |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + validatie op applicatieniveau |

Wijzig je een tabelschema, dan **moeten beide versies worden aangepast**; draai beide lokaal door voordat je oplevert. CI draait alleen SQLite (`tests/run.php`); syntaxfouten in MySQL moet je zelf lokaal controleren.

## Query's

Plugins gebruiken `Database::getInstance()` om een PDO voor hun eigen tabellen te krijgen, die de driver van de site volgt:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Drie regels:

- **Gebruik altijd prepared statements**; plak gebruikersinvoer nooit in SQL.
- Query de database niet in een lus (het soort dat steeds opnieuw queryt voordat de vorige klaar is); haal alles in één keer op met `IN (...)`, of gebruik caching.
- Pagineer grote tabellen met `WHERE id < :last ORDER BY id DESC LIMIT n`, niet met `LIMIT offset, n` — dieper in de lijst wordt het steeds trager.
