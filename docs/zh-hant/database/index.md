# 資料結構

資料表結構以 `database/schema.sql` 為準，本頁由它產生。SQLite 版本在 `database/schema.sqlite.sql`，升級用 `database/migrations/` 下的增量腳本（由 `php bin/nomen upgrade` 執行）。

| 分組 | 資料表 | 說明 |
|---|---|---|
| 帳號與身分 | [users](account.md) | 帳號主表。一行一個帳號，密碼雜湊、狀態、角色、TOTP 開關都在這裡。 |
| 帳號與身分 | [user_activity](account.md) | 最後活躍時間與 IP。已登入請求按 `config/activity.php` 的節流間隔寫入；後台線上列表也讀這張表，不改 `users.updated_at`。 |
| 帳號與身分 | [user_emails](account.md) | 帳號下的電子郵件。一個帳號可以掛多個電子郵件，其中一個是主電子郵件；登入、通知、找回都按這裡的驗證狀態判斷。 |
| 帳號與身分 | [pending_registrations](account.md) | 待啟用的註冊。填完註冊表單、還沒點啟用連結時暫存在這裡，啟用或過期後清掉。 |
| 帳號與身分 | [user_devices](account.md) | 登入過的裝置。按 `device_id` 區分，記錄 IP 和 UA，`trusted_at` 非空表示站長或用戶信任過這台裝置。 |
| 帳號與身分 | [user_biometrics](account.md) | WebAuthn / 生物辨識的憑證。公鑰存在這裡，私鑰在使用者裝置上，登入時做一次簽章驗證。 |
| 帳號與身分 | [user_totp_secrets](account.md) | 兩步驗證（TOTP）的金鑰與啟用狀態。金鑰單獨一張表，刪掉一行就等於關掉該帳號的二驗。 |
| 帳號與身分 | [user_recovery_codes](account.md) | 備用復原碼。每個碼只用一次，使用後標記時間，全部用完需要重新產生。 |
| 帳號與身分 | [user_temp_keys](account.md) | 臨時金鑰。給不方便輸入密碼的場景發的一次性憑證，過期即失效。 |
| 帳號與身分 | [user_groups](account.md) | 使用者與權限組的歸屬。一個使用者可以同時在多個組，能力取聯集；隱式組（`*` / `user`）不寫在這裡。 |
| 帳號與身分 | [group_rules](account.md) | 後台「權限」頁寫下的覆蓋規則，優先於 `config/permissions.php` 的預設值；刪掉一行就回落到設定。 |
| 帳號與身分 | [permission_groups](account.md) | 後臺「權限」頁新建的自定義權限組；內置組仍在 `config/permissions.php` 裏定義。 |
| OAuth 與開放平台 | [oauth_clients](oauth.md) | OAuth 應用程式。`client_id` / `client_secret`、回呼白名單、允許的 scope 和所屬開發者都在這張表。 |
| OAuth 與開放平台 | [oauth_authorization_codes](oauth.md) | 一次性的授權碼。有效期 10 分鐘，換 token 時立刻作廢，一個碼只能換一次。 |
| OAuth 與開放平台 | [oauth_access_tokens](oauth.md) | 已簽發的存取權杖。表裡只有雜湊，明文只在簽發那一次回傳給應用程式。 |
| OAuth 與開放平台 | [oauth_refresh_tokens](oauth.md) | 重新整理權杖。同樣只存雜湊；重新整理一次舊的立刻失效，換發新的。 |
| OAuth 與開放平台 | [developers](oauth.md) | 應用程式開發者檔案。開放平台裡一個開發者可以擁有多個應用程式，應用程式透過 `developer_id` 指回來。 |
| OAuth 與開放平台 | [user_authorizations](oauth.md) | 使用者對應用程式的授權記錄。用來判斷「已授權過就不用再確認」，以及讓使用者在設定頁撤銷。 |
| OAuth 與開放平台 | [user_app_subjects](oauth.md) | 應用程式層級 sub 的對應。OIDC 的 `sub` 按應用程式產生，同一個人在不同應用程式拿到不同的值。 |
| Bot 金鑰 | [bot_keys](bot.md) | BotKey 主表。只存原始金鑰的 SHA-256 雜湊；平台、scope、資源白名單和過期時間都在這裡。一條金鑰可以同時涵蓋多個平台。 |
| Bot 金鑰 | [bot_approvals](bot.md) | 本站 BotKey 的審核事件。payload 和雜湊在建立時固定，核准後執行的就是這一份。 |
| Bot 金鑰 | [bot_events](bot.md) | BotKey 的輕量事件紀錄。記錄金鑰呼叫、審核、執行結果和來源 IP；原始金鑰不入庫。 |
| 第三方登入 | [identity_providers](identity.md) | 第三方登入的提供者設定。GitHub / Google / Microsoft / CaelLabID 是預設，也可以自己加 OAuth2 提供者。 |
| 第三方登入 | [user_identities](identity.md) | 使用者與第三方身分的綁定關係。一個帳號可以綁多個提供者；已驗證電子郵件的才會自動合併到同電子郵件帳號。 |
| 帳號復原與家庭 | [account_recovery_requests](recovery.md) | 找回帳號的申訴工單。使用者填的資料、上傳的證明材料、管理員的審核結論和一次性復原權杖都在這裡。 |
| 帳號復原與家庭 | [family_groups](recovery.md) | 家庭組。開啟 `guardians` 選用功能後才會用到，一個未成年帳號屬於一個家庭組。 |
| 帳號復原與家庭 | [family_members](recovery.md) | 家庭成員與監護關係。記錄誰是誰的監護人、邀請是否接受、關係是否已解除。 |
| 站點與內容 | [site_settings](site.md) | 後台「設定」頁可改的站點設定。鍵值對儲存，覆蓋 `config/` 裡的同名預設值。 |
| 站點與內容 | [app_meta](site.md) | 站點元資訊。記錄已安裝版本和升級狀態，`php bin/nomen upgrade` 靠它判斷有沒有遷移要跑。 |
| 站點與內容 | [activity_logs](site.md) | 活動紀錄。登入、改密碼、後台操作都記在這裡，後台按 UNID 顯示，外掛透過 `ActivityLog::record` 寫入。 |
| 站點與內容 | [notifications](site.md) | 站內通知。入庫之後才會觸發 `notification.created`，電子郵件是否寄送由使用者的分類開關決定。 |
| 站點與內容 | [user_notification_settings](site.md) | 通知分類的開關。沒有記錄表示全部走預設，使用者改過哪一類才存哪一行。 |
| 站點與內容 | [cache_items](site.md) | 資料庫快取驅動用的表。沒設定 Redis 時快取落在這裡，按 key 存過期時間和序列化後的值。 |
| 站點與內容 | [scheduled_tasks](site.md) | 排程任務的執行狀態。每個任務一行，記錄間隔、下次執行時間、占用鎖和上次結果，時間欄都是 Unix 時間戳。 |
| 站點與內容 | [scheduled_queue](site.md) | 一次性任務佇列。`Schedule::soon()` 把任務 id、payload 和到期時間寫進來，下一次心跳執行；回呼在 `schedule.handlers` 裡登記，不存閉包。 |
| 站點與內容 | [scheduled_runs](site.md) | 排程器最近跑過什麼。一般任務和佇列任務都各記一行，`Schedule::recentRuns()` 和 `Schedule::running()` 讀這張表，超過 7 天的記錄由心跳清理。 |
| 站點與內容 | [plugin_migrations](site.md) | 外掛遷移的執行記錄。`php bin/nomen plugins migrate` 按表和檔案名稱判斷哪些已經跑過。 |
