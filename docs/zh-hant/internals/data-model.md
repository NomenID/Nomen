<h1>資料模型</h1>

30 張資料表，中心是 `users`。資料表之間**沒有外鍵約束**，引用關係靠應用層維護——這樣刪使用者、搬庫、灌測試資料都不會 被約束擋住，代價是孤兒列得自己清。

## 帳號

```
users ─┬─ user_emails            一個賬號多個郵箱，主郵箱標在這裏
       ├─ user_devices           登錄過的設備（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 憑據（公鑰在庫，私鑰在用戶設備）
       ├─ user_totp_secrets      兩步驗證密鑰
       ├─ user_recovery_codes    一次性恢復碼
       ├─ user_temp_keys         臨時密鑰
       ├─ user_groups            權限組歸屬（組定義在 config/permissions.php）
       ├─ pending_registrations  沒點激活鏈接的註冊（臨時數據）
       └─ user_identities ─────── identity_providers   第三方身份綁定
```

權限還有一張 `group_rules`：後台「權限」頁寫下的覆蓋授權（組 × 能力 = 允許 / 拒絕），按組名和 `user_groups` 關聯， 不掛在具體使用者下。

幾個容易踩的坑：

- `users.email` 是**舊欄位**，多信箱的真實資料在 `user_emails`。判斷「有沒有驗證過的信箱」要兩邊一起看。
- `users.unid` 是 26 位 ULID，**對外只露出這個**；`users.id` 仍然是自增主鍵，外掛和鉤子看到的都是 int。
- `email_verified` 只管主信箱。孩子帳號沒有自己的信箱時，走家長確認（`FamilyHelper::guardianConfirmed()`）。
- 裝置是「見過就記」，不是白名單：`trusted_at` 只影響兩步驟驗證的策略判斷。

## 第三方身分與 sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定義）
user_identities       誰綁了哪個提供方的哪個外部 ID
user_app_subjects     某個賬號在某個 OAuth 應用裏的 sub
```

`user_app_subjects` 是 OIDC 的關鍵：**`sub` 按應用生成**，同一個使用者在不同應用拿到的 sub 不同，應用之間 沒辦法拿 sub 串號。別把 `users.id` 發給接入方。

已驗證信箱的第三方身分會自動合併到同信箱的帳號；未驗證或沒給信箱就建立新帳號。

## 開放平台

```
developers             開發者檔案（一個開發者可以有多個應用）
oauth_clients          應用：client_id / secret 哈希 / 回調白名單 / scopes
user_authorizations    用戶對應用的歷史授權（判「已授權就不用再確認」）
oauth_authorization_codes   一次性授權碼（10 分鐘）
oauth_access_tokens         訪問令牌（只存哈希，默認 1 小時）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次舊的失效）
```

令牌資料表裡**沒有明文**。明文只在簽發那一次回傳給應用，之後弄丟就只能重新授權。

## 家庭與復原

```
family_groups                  家庭組
family_members                 成員與監護關係（誰是誰的監護人、邀請狀態、解除時間）
account_recovery_requests      找回賬號的申訴工單
```

`account_recovery_requests` 裡有一次性的復原令牌（雜湊值）和證明材料路徑。工單審核通過後會發出一條 7 天有效的一次性連結，用掉即作廢。

## 站台運行

```
site_settings                 後臺「設置」裏改的東西（鍵值對，覆蓋 config/ 默認值）
app_meta                      已安裝版本、升級狀態
activity_logs                 登錄與後臺操作日誌
notifications                 站內通知
user_notification_settings    通知分類開關（沒有記錄表示走默認）
cache_items                   數據庫緩存驅動的存儲
plugin_migrations             插件遷移執行記錄
```

`cache_items` 和 `plugin_migrations` 是**可以丟的**：清快取不影響業務，遷移記錄丟了下一次 `plugins migrate` 會重跑（所以遷移腳本要能重複執行，或確認自己沒跑過）。

## 哪些必須備份

| 資料表 | 弄丟了會怎樣 |
| --- | --- |
| `users` / `user_emails` / `user_identities` | 帳號全沒了 |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | 使用者的二驗和生物辨識全失效，只能走復原流程 |
| `oauth_clients` | 所有接入方立刻失效 |
| `site_settings` | 後台設定回到 `config/` 預設值 |
| `activity_logs` / `notifications` | 歷史紀錄丟失，業務不受影響 |

`cache_items` / `plugin_migrations` 弄丟了基本無感。

## UNID 的取捨

主鍵仍然是自增 int：改主鍵要動所有關聯資料表、外掛契約、鉤子參數，破壞性太大。所以另加一列 `unid`：

- 新裝站的 `schema.sql` 裡是 `NOT NULL`，由插入程式碼顯式生成（`Unid::generate()`）。
- 舊站升級走遷移加**可空**欄，`php bin/nomen upgrade` 裡 `Unid::backfill()` 分批補（每批 500 列）。
- 後台的 URL、日誌、CSV 用 UNID；外掛拿到的仍然是 int。

哪些資料表有 `unid`：`users`、`activity_logs`、`account_recovery_requests`、`family_groups`。 其他資料表不對外露號，不加。

## 兩種資料庫

`database/schema.sql`（MySQL/MariaDB）和 `database/schema.sqlite.sql`（SQLite）是**並列維護**的， 遷移腳本也是成對的（`*.mysql.sql` / `*.sqlite.sql`）。

寫 SQL 時注意兩邊的差異：

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | 沒有 |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + 應用層校驗 |

改資料表結構時**兩份都要改**，本地兩種都跑過一遍再交付。CI 只跑 SQLite（`tests/run.php`），MySQL 的語法錯誤 要自己本地驗。

## 查詢

外掛查自己的資料表用 `Database::getInstance()` 拿 PDO，跟著站台的驅動走：

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

三條規矩：

- **一律預編譯**，別把使用者輸入拼進 SQL。
- 別在迴圈裡查庫（那種一次沒查完又再來一次的那種），要嘛一次用 `IN (...)` 撈回來，要嘛用快取。
- 大資料表分頁用 `WHERE id < :last ORDER BY id DESC LIMIT n`，別用 `LIMIT offset, n` —— 翻到後面會越來越慢。
