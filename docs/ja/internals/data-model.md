<h1>データモデル</h1>

テーブルは 30 枚で、中心は `users` です。テーブル間には**外部キー制約がありません**。参照関係はアプリケーション層で管理します。これにより、ユーザー削除・DB 移行・テストデータ投入が制約に妨げられることはありませんが、 その代わりに孤児行（オーファン行）は自分で掃除する必要があります。

## アカウント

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

権限にはもう一枚、`group_rules` があります。管理画面の「権限」ページで書き込む上書き許可（グループ × 能力 = 許可 / 拒否）で、グループ名で `user_groups` と関連づき、 特定のユーザーには紐づきません。

ハマりやすい点がいくつかあります:

- `users.email` は**旧フィールド**で、複数メールの実データは `user_emails` にあります。「検証済みメールがあるか」を判断するには両方を確認してください。
- `users.unid` は 26 文字の ULID で、**外部にはこれだけを公開します**。`users.id` は引き続き自動採番の主キーで、プラグインやフックは常に int を参照します。
- `email_verified` は主メールだけを対象にします。子どもアカウントに自分のメールがない場合は、保護者の確認で進めます（`FamilyHelper::guardianConfirmed()`）。
- デバイスは「見かけたら記録」方式で、ホワイトリストではありません。`trusted_at` は二段階認証のポリシー判定にしか影響しません。

## サードパーティの ID と sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` は OIDC の要です。**`sub` はアプリごとに生成されます**。同じユーザーでもアプリが違えば sub は異なるため、アプリ間で sub を使ってアカウントを紐づけることはできません。 `users.id` を連携先に渡さないでください。

メール検証済みのサードパーティ ID は、同じメールのアカウントに自動で統合されます。未検証またはメール未提供の場合は新しいアカウントを作成します。

## オープンプラットフォーム

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

トークンのテーブルには**平文は保存しません**。平文がアプリに返されるのは発行時の一度きりで、その後失くしたら再認可するしかありません。

## 家族と復旧

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests` には、使い捨ての復旧トークン（ハッシュ）と証明資料のパスが入っています。申立の審査が通ると、7 日間有効な使い捨てリンクが送られ、 使用済みになると失効します。

## サイト運用

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` と `plugin_migrations` は**失っても問題ありません**。キャッシュを消しても業務に影響せず、マイグレーション記録が消えると次回の `plugins migrate` が再実行されます （そのため、マイグレーションスクリプトは再実行可能にするか、未実行であることを確認する必要があります）。

## 必ずバックアップすべきもの

| テーブル | 失うとどうなるか |
| --- | --- |
| `users` / `user_emails` / `user_identities` | アカウントがすべて消える |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | ユーザーの二段階認証と生体認証がすべて無効になり、復旧フローしか残らない |
| `oauth_clients` | すべての連携先が即座に無効になる |
| `site_settings` | 管理画面の設定が `config/` の既定値に戻る |
| `activity_logs` / `notifications` | 履歴は失われるが、業務には影響しない |

`cache_items` / `plugin_migrations` が失われても、ほぼ気づきません。

## UNID のトレードオフ

主キーは引き続き自動採番の int です。主キーを変えると、関連する全テーブル・プラグインの契約・フックの引数まで変更が必要になり、破壊的すぎます。そこで、別途 `unid` 列を追加しました:

- 新規インストールの `schema.sql` では `NOT NULL` で、挿入コードが明示的に生成します（`Unid::generate()`）。
- 既存サイトのアップグレードでは、マイグレーションで**NULL 許容**の列を追加し、`php bin/nomen upgrade` 内の `Unid::backfill()` がバッチで埋めます（1 バッチ 500 行）。
- 管理画面の URL・ログ・CSV は UNID を使います。プラグインが受け取るのは引き続き int です。

`unid` を持つテーブルは、`users`、`activity_logs`、`account_recovery_requests`、`family_groups` です。 他のテーブルは外部に番号を公開しないため、追加しません。

## 2 種類のデータベース

`database/schema.sql`（MySQL/MariaDB）と `database/schema.sqlite.sql`（SQLite）は**並行して保守**されており、 マイグレーションスクリプトもペアになっています（`*.mysql.sql` / `*.sqlite.sql`）。

SQL を書くときは、両者の違いに注意してください:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | なし |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + アプリケーション層での検証 |

テーブル構造を変更するときは**両方のファイルを変更**し、ローカルで両方とも一度は実行してから納品してください。CI は SQLite しか実行しないため（`tests/run.php`）、 MySQL の構文エラーは自分でローカル検証する必要があります。

## クエリ

プラグインが自分のテーブルを参照するときは、`Database::getInstance()` で PDO を取得し、サイトのドライバに従います:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

3 つのルール:

- **必ずプリペアドステートメントを使う**。ユーザー入力を SQL に直接組み込まないこと。
- ループ内で DB を引かない（1 回が終わらないうちにまた引くようなやつ）。`IN (...)` で一度に取得するか、キャッシュを使うこと。
- 大きなテーブルのページングは `WHERE id < :last ORDER BY id DESC LIMIT n` を使い、`LIMIT offset, n` は使わないこと。後ろのページほど遅くなります。
