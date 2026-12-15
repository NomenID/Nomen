# 鉤子：內容與站點 API

> 本頁由 `code-scripts/docgen.php` 產生，改程式碼後重新產生即可；手動修改會被覆寫。
>
> 來源：`docs-internal/docmeta/hooks.json` 和程式碼裡的 `Hooks::filter` / `Hooks::emit` 呼叫點

## 本組鉤子

| 鉤子 | 類型 | 參數 | 時機 |
|---|---|---|---|
| `activity.levels` | filter | levels | 活動日誌寫入 / 顯示前；外掛用「動作名 => white\|blue\|amber\|red」補自己的顏色 |
| `api.request` | filter | params | `/nomen-api` 的參數（`$_GET` + `$_POST`）合併、類型過濾之後，format / action 校驗之前；可以改參數或按 action 分流 |
| `api.response` | filter | data | `/nomen-api` 正常回應編碼成 JSON 之前；錯誤回應（`api.error`）不走這裡 |
| `api.siteinfo` | filter | info, siprops, params | `/nomen-api` 的 siteinfo 組裝完 |
| `app.shell.props` | filter | props, userId, page | 應用區 SPA 外殼組裝完整 props（viewer / brand / footerHtml / csrf / locales / page）之後；`/api/app/*` 和首屏共用，`page` 是當前頁的 page / data 數組。返回非 null 替換整份 props |
| `asset.base_url` | filter | base, kind, config | `Assets::url()` 決定某種上傳資源的基底時；`base` 是依 `config/assets.php` 和 `asset.kinds` 算出的前綴（空字串 = 本站相對路徑），`config` 是已讀取的設定陣列。回傳非 null 覆蓋基底 |
| `asset.deleted` | run | kind, file, context | 本地舊檔案實際刪除後；目前更換頭像會觸發，`context` 有 user_id |
| `asset.kinds` | filter | kinds | 讀取上傳資源類型表時；`kinds` 是「類型 => 站內預設前綴」（預設 avatars / develops / recovery），外掛可新增或改類型前綴 |
| `asset.stored` | run | kind, file, context | 上傳檔案寫入後；`file` 相對 `/assets/<kind>/`（復原附件是「工單 id/檔名」），`context` 帶來源資訊（頭像有 user_id / previous；復原附件有 request_id / name） |
| `asset.url` | filter | url, kind, path, context | 上傳資源 URL 產生時（頭像、應用圖示 / 登入圖示、帳號復原附件）；`url` 是拼好的最終位址，`kind` 是 `avatars` / `develops` / `recovery`，`path` 是相對 `/assets/<kind>/` 的路徑，`context` 有 `base`（外域前綴，空字串表示本站相對路徑）。回傳非 null 取代最終 URL |
| `bot.action` | filter | actions | 本站 BotKey 的動作清單組裝完；外掛可以註冊、替換或移除動作 |
| `bot.action.approval` | filter | needs, action, key, input | 決定一次動作要不要走審核之前；回傳 true 強制審核，false 直接執行（destructive 動作也會直接執行） |
| `bot.approval.decide` | run | approval, approved | 使用者核准或拒絕一筆 BotKey 審核之後 |
| `bot.approval.ttl` | filter | seconds, key, scope, action | 產生審核事件時；調整有效期限，核心限制在 60–3600 秒 |
| `bot.clients` | filter | clients | 讀取「OAuth 用戶端 → 可簽發平台」對映時；外掛可以追加自己的用戶端，不用改站點設定 |
| `bot.event` | run | event | BotKey 事件寫入之後；`event` 是原始陣列（不含原始金鑰） |
| `bot.key.create` | filter | plan, user, clientId | 建立 BotKey 之前；`plan` 含 name / platforms / expires_at / full_access，外掛可收緊或拋出例外拒絕，改完仍會被核心重新校驗 |
| `bot.key.created` | run | key, user | BotKey 寫入資料庫之後；`key` 是資料庫列（不含原始金鑰），外掛可以在這一步做通知或同步 |
| `bot.key.deleted` | run | key, userId | 已撤銷 / 已過期的 BotKey 被刪除之後；活動日誌和審核紀錄仍然保留 |
| `bot.key.revoked` | run | key | BotKey 被撤銷之後 |
| `bot.key.updated` | run | key, before, userId | BotKey 的名稱 / 平台 / 權限改完之後；`before` 是改之前的 publicRow |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | 校驗金鑰能不能操作某個資源時；非 sites 的資源類型（專案 / 倉庫 / 頻道）用這個擴充 |
| `bot.resources` | filter | items, audience, user, meta | 簽發頁組裝某個平台的資源清單時；回傳陣列（可為空）就由外掛接管，回傳 null 才走站點設定的 provider |
| `bot.scopes` | filter | audiences | BotKey 的 audience / scope 目錄組裝完；外掛可以追加生態站點的 scope，或修改 label / risk |
| `bot.verify` | filter | result, key, client | 資源站校驗 BotKey 的回應組裝完、回傳之前；外掛可以改判（IP 區段、風險等級） |
| `brand.data` | filter | data | `Brand::all()` 首次加載 `config/brand.php` 之後；`data` 是完整品牌配置數組，返回數組替換；只過濾一次並緩存 |
| `error.page` | filter | html, code, message, id | 獨立報錯頁生成 HTML 之後、輸出之前（`ErrorPage::show()` / 未捕獲異常 / 致命錯誤）；`id` 只有 5xx 非調試模式纔有。返回字符串替換整頁 HTML |
| `gate.check` | filter | allowed, ability, userId, context | `Gate::userCan()` 算完組判定之後；外掛可以改判（按 IP 區段、按站點開關），回傳布林值覆寫結果 |
| `gate.groups` | filter | groups, userId | `Gate::userGroups()` 讀完數據庫組之後、判定權限之前；`groups` 是組名列表（匿名只有 `*`），插件可以按外部來源加減組（企業 SSO 映射、IP 段身份等），返回數組替換；非法組名會被忽略 |
| `http.headers` | filter | headers, kind | 回應輸出前；`kind` 是 `view` / `json` / `redirect`。回傳 `名稱 => 值` 陣列，值再給陣列就發多條同名標頭。只加標頭，不改狀態碼 |
| `login.methods` | filter | methods | 登入頁組裝登入方式時；外掛回傳條目註冊自己的登入方式（id / label 成品文案 / url 入口 / logo 可選 / by 外掛顯示名稱），登入頁渲染成獨立選項，可被設為預設方式 |
| `nomencode.cache.key` | filter | key, text, context | NomenCode 剖析前；回傳自訂快取鍵，預設按指令表和正文雜湊產生 |
| `nomencode.cache.ttl` | filter | ttl, context | NomenCode 剖析前；回傳快取秒數，0 表示這次不進行快取。`context` 是呼叫端傳進來的上下文 |
| `nomencode.directives` | filter | directives | NomenCode 指令表組裝時；回傳 `name => ['bare' => bool, 'strip' => bool]` 或 name 列表，登記過的指令才會被剖析 |
| `nomencode.functions` | filter | functions | NomenCode 函式表組裝時；回傳 `name => callable`，外掛可以補充原生 `{name:arg\|arg}` 函式 |
| `nomencode.link` | filter | url, target, context | 原生內部連結 `{link:目標}` 剖析時；回傳 URL 字串，回傳 null 表示沒剖析到（渲染成紅鏈） |
| `nomencode.link.cache.key` | filter | key, target, context | 內部連結剖析快取鍵；上下文會影響剖析結果時把它加進鍵裡 |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | 內部連結剖析快取；回傳秒數，0 表示這次不進行快取 |
| `nomencode.parse` | filter | parsed, context | NomenCode 剖析完成或命中快取後；回傳 `text` / `directives` 結構，可以改寫結果 |
| `nomencode.render` | filter | html, context | NomenCode 渲染成 HTML 之後、回傳之前；可以改整段結果 |
| `nomencode.render.cache.key` | filter | key, text, context | NomenCode 渲染快取鍵；上下文會影響輸出時把它加進鍵裡 |
| `nomencode.render.cache.ttl` | filter | ttl, context | NomenCode 渲染快取；回傳秒數，0 表示這次不進行快取 |
| `nomencode.tags` | filter | tags | NomenCode 標籤表組裝時；回傳 `name => callable`，外掛可以補充原生 `{name}...{/name}` 標籤 |
| `nomencode.template` | filter | template, name, context | 展開 `{{名稱\|參數}}` 時取範本正文；參數是範本名稱和上下文，回傳字串作為正文來源，回傳 null 表示沒有這個範本（保留原文） |
| `nomencode.template.signature` | filter | signature | 範本正文變更後讓舊剖析 / 渲染快取失效；回傳能代表目前範本版本的字串 |
| `pages.admin.editor.extras` | filter | html, page | Pages 外掛後台的 Markdown 編輯器下方，回傳值原樣輸出，用來給編輯器加額外表單片段 |
| `pages.content.before_save` | filter | data, existing, isNew | Pages 外掛寫入資料庫前，可改欄位 |
| `pages.content.deleted` | run | pageId, page, userId | Pages 外掛刪除前 |
| `pages.content.saved` | run | pageId, data, isNew, userId | Pages 外掛儲存後 |
| `permissions.changed` | run | event, context | 權限規則 / 角色套用 / 自定義組 / 用戶組歸屬變更落庫之後；`event` 是 `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`，`context` 帶 group、ability、allowed、label、user_id、actor_id 等對應字段；插件可據此清緩存或同步外部系統 |
| `plugin.disabled` | run | slug, manifest | 外掛停用完成、enabled 清單已寫回之後；資料與設定都還在 |
| `plugin.enabled` | run | slug, manifest, firstTime | 外掛啟用完成、enabled 清單已寫回之後；`firstTime` 表示是不是第一次安裝 |
| `plugin.installed` | run | slug, manifest | 外掛第一次啟用、install 回呼跑完之後（`plugins enable`；不是每次請求） |
| `plugin.settings.saved` | run | slug, changed, before | 外掛設定寫入成功之後；`changed` 只含真正變了的鍵，`before` 是儲存前的完整值 |
| `plugin.uninstalled` | run | slug, purge | 外掛卸載之後；`purge` 為 true 表示本站設定檔已被刪除 |
| `plugin.upgraded` | run | slug, from, to, manifest | 外掛版本號變更、遷移和 upgrade 回呼跑完之後（`plugins upgrade`） |
| `recovery.review.pre` | filter | screen, context | 管理員審核復原工單時（核准 / 拒絕 / 重發連結）執行動作之前；`context` 有 action（`approve` / `reject` / `resend`）、request、user、admin_id、admin_username、note、ip、user_agent |
| `recovery.submit.pre` | filter | screen, context | 復原申訴寫入資料庫、發出通知之前；`context` 有 user_id、username、account_email、contact_email、description、birth_match / gender_match、attachments、ip、user_agent。block 會回到申訴頁並保留已填內容 |
| `response.html` | filter | html, layout | 頁面版面渲染完、`Url::filterHtml` 之後、輸出之前；適合注入分析指令碼、改全站連結這類整頁處理 |
| `response.json` | filter | data, status, context | `Response::json()` 編碼輸出前；所有走 Response 的 JSON 接口（含 /api/app/*、後臺接口、上傳響應、驗證碼）都會經過這裏。`context` 是 method / path / ajax；返回非 null 替換響應數據，狀態碼不在這裏改 |
| `response.minify` | filter | enabled, layout | 頁面 HTML 輸出前；回傳 false 跳過標籤之間空白與縮排的壓縮，`pre` / `textarea` / `script` / `style` 裡的內容不受影響 |
| `response.redirect` | filter | url, status, context | `Response::redirect()` 發送 Location 頭之前；`url` 已經過 `Url::to()`，`context` 是 method / path / ajax。返回非空字符串替換最終跳轉地址 |
| `robots.txt` | filter | body | `/robots.txt` 輸出前；回傳完整正文 |
| `schedule.budget` | filter | budget | `schedule run` 開始時；回傳這次心跳允許佔用的秒數，下限 5 秒 |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | `Schedule::soon()` 把任務寫進佇列表之後；`rowId` 是佇列表的列 id |
| `schedule.handlers` | filter | handlers | 執行一次性佇列任務前；回傳 `id => callable(payload)`，只有登記過的任務才能用 `Schedule::soon()` 排進下一分鐘 |
| `schedule.run.after` | run | lines | `schedule run` 結束時；`lines` 是這次要列印的日誌行 |
| `schedule.run.before` | run | budget | `schedule run` 開始、執行任何任務之前；`budget` 是這次的時間預算 |
| `schedule.task.after` | run | id, source, status, error, seconds | 一般任務或佇列任務執行後；`status` 是 `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | 一般任務或佇列任務執行前；`source` 是 `task` / `queue`，回傳 false 跳過這次任務 |
| `schedule.tasks` | filter | tasks | 排程任務清單組裝時（`schedule run`、後台設定頁）；回傳條目註冊外掛自己的任務，id 用 `slug.name`，間隔寫 `every`（秒）或 `daily_at`（HH:MM），`run` 是回呼 |
| `site.settings.get` | filter | value, key, default | `Settings::get()` 讀取單個站點設置時；`value` 是數據庫值或默認值，`key` 是設置名，`default` 是傳入的默認值；返回非 null 替換結果 |
| `sitemap.xml` | filter | xml | `/sitemap.xml` 輸出前；回傳完整 XML |
| `sudo.commands` | filter | commands, actorId | sudo 終端命令表組裝時（後台終端、`php bin/nomen sudo`）；回傳「命令名 => 表項」補自己的命令，表項的 `run` 是 `(Commander $shell, array $args, array $flags)`，`actorId` 是目前的帳號 |
| `update.completed` | run | from, to, info | 自動更新成功後的第一次正常站點請求（外掛已按新程式碼啟動）；更新程序中不會觸發，一次更新只觸發一次 |
| `update.preflight` | filter | reason, offer, current | 自動更新下載並校驗完套件、覆寫檔案之前；回傳非空字串就中止這次更新（此時外掛仍是舊程式碼，檔案與資料庫都完整，中止是安全的） |
| `upload.allowed_mimes` | filter | mimes, kind, context | 上傳校驗真實 MIME 之前（頭像 kind=avatars、應用 / 登錄圖標 kind=develops、恢復附件 kind=recovery）；返回允許的 MIME 數組，空數組或非數組按默認處理 |
| `upload.max_bytes` | filter | bytes, kind, context | 上傳文件大小上限校驗之前；`bytes` 是默認 / 配置上限（頭像與圖標 2MB、恢復附件讀 `config/recovery.php`），返回正整數覆蓋；0 或非數字按默認處理 |
| `view.data` | filter | data, template, layout | `Response::view()` 渲染模板之前；`data` 是模板變量數組，可增刪改；返回值不是數組時按原始數據渲染 |

## 觸發點

### activity.levels

- 類型：filter
- 參數：levels
- 時機：活動日誌寫入 / 顯示前；外掛用「動作名 => white|blue|amber|red」補自己的顏色
- 觸發點：
  - `src/ActivityLog.php`（filter）

### api.request

- 類型：filter
- 參數：params
- 時機：`/nomen-api` 的參數（`$_GET` + `$_POST`）合併、類型過濾之後，format / action 校驗之前；可以改參數或按 action 分流
- 觸發點：
  - `src/Api.php`（filter）

### api.response

- 類型：filter
- 參數：data
- 時機：`/nomen-api` 正常回應編碼成 JSON 之前；錯誤回應（`api.error`）不走這裡
- 觸發點：
  - `src/Api.php`（filter）

### api.siteinfo

- 類型：filter
- 參數：info, siprops, params
- 時機：`/nomen-api` 的 siteinfo 組裝完
- 觸發點：
  - `src/Api/Core.php`（filter）

### app.shell.props

- 類型：filter
- 參數：props, userId, page
- 時機：應用區 SPA 外殼組裝完整 props（viewer / brand / footerHtml / csrf / locales / page）之後；`/api/app/*` 和首屏共用，`page` 是當前頁的 page / data 數組。返回非 null 替換整份 props
- 觸發點：
  - `src/AppData.php`（filter）

### asset.base_url

- 類型：filter
- 參數：base, kind, config
- 時機：`Assets::url()` 決定某種上傳資源的基底時；`base` 是依 `config/assets.php` 和 `asset.kinds` 算出的前綴（空字串 = 本站相對路徑），`config` 是已讀取的設定陣列。回傳非 null 覆蓋基底
- 觸發點：
  - `src/Assets.php`（filter）

### asset.deleted

- 類型：run
- 參數：kind, file, context
- 時機：本地舊檔案實際刪除後；目前更換頭像會觸發，`context` 有 user_id
- 觸發點：
  - `src/Assets.php`（run）

### asset.kinds

- 類型：filter
- 參數：kinds
- 時機：讀取上傳資源類型表時；`kinds` 是「類型 => 站內預設前綴」（預設 avatars / develops / recovery），外掛可新增或改類型前綴
- 觸發點：
  - `src/Assets.php`（filter）

### asset.stored

- 類型：run
- 參數：kind, file, context
- 時機：上傳檔案寫入後；`file` 相對 `/assets/<kind>/`（復原附件是「工單 id/檔名」），`context` 帶來源資訊（頭像有 user_id / previous；復原附件有 request_id / name）
- 觸發點：
  - `src/Assets.php`（run）

### asset.url

- 類型：filter
- 參數：url, kind, path, context
- 時機：上傳資源 URL 產生時（頭像、應用圖示 / 登入圖示、帳號復原附件）；`url` 是拼好的最終位址，`kind` 是 `avatars` / `develops` / `recovery`，`path` 是相對 `/assets/<kind>/` 的路徑，`context` 有 `base`（外域前綴，空字串表示本站相對路徑）。回傳非 null 取代最終 URL
- 觸發點：
  - `src/Assets.php`（filter）

### bot.action

- 類型：filter
- 參數：actions
- 時機：本站 BotKey 的動作清單組裝完；外掛可以註冊、替換或移除動作
- 觸發點：
  - `src/BotActions.php`（filter）

### bot.action.approval

- 類型：filter
- 參數：needs, action, key, input
- 時機：決定一次動作要不要走審核之前；回傳 true 強制審核，false 直接執行（destructive 動作也會直接執行）
- 觸發點：
  - `src/BotActions.php`（filter，2 處）

### bot.approval.decide

- 類型：run
- 參數：approval, approved
- 時機：使用者核准或拒絕一筆 BotKey 審核之後
- 觸發點：
  - `src/BotApprovals.php`（run）

### bot.approval.ttl

- 類型：filter
- 參數：seconds, key, scope, action
- 時機：產生審核事件時；調整有效期限，核心限制在 60–3600 秒
- 觸發點：
  - `src/BotApprovals.php`（filter）

### bot.clients

- 類型：filter
- 參數：clients
- 時機：讀取「OAuth 用戶端 → 可簽發平台」對映時；外掛可以追加自己的用戶端，不用改站點設定
- 觸發點：
  - `src/BotScopes.php`（filter）

### bot.event

- 類型：run
- 參數：event
- 時機：BotKey 事件寫入之後；`event` 是原始陣列（不含原始金鑰）
- 觸發點：
  - `src/BotEvents.php`（run）

### bot.key.create

- 類型：filter
- 參數：plan, user, clientId
- 時機：建立 BotKey 之前；`plan` 含 name / platforms / expires_at / full_access，外掛可收緊或拋出例外拒絕，改完仍會被核心重新校驗
- 觸發點：
  - `src/BotKeys.php`（filter）

### bot.key.created

- 類型：run
- 參數：key, user
- 時機：BotKey 寫入資料庫之後；`key` 是資料庫列（不含原始金鑰），外掛可以在這一步做通知或同步
- 觸發點：
  - `src/BotKeys.php`（run）

### bot.key.deleted

- 類型：run
- 參數：key, userId
- 時機：已撤銷 / 已過期的 BotKey 被刪除之後；活動日誌和審核紀錄仍然保留
- 觸發點：
  - `src/BotKeys.php`（run）

### bot.key.revoked

- 類型：run
- 參數：key
- 時機：BotKey 被撤銷之後
- 觸發點：
  - `src/BotKeys.php`（run）

### bot.key.updated

- 類型：run
- 參數：key, before, userId
- 時機：BotKey 的名稱 / 平台 / 權限改完之後；`before` 是改之前的 publicRow
- 觸發點：
  - `src/BotKeys.php`（run）

### bot.resource.allowed

- 類型：filter
- 參數：allowed, key, resource, audience
- 時機：校驗金鑰能不能操作某個資源時；非 sites 的資源類型（專案 / 倉庫 / 頻道）用這個擴充
- 觸發點：
  - `src/BotScopes.php`（filter）

### bot.resources

- 類型：filter
- 參數：items, audience, user, meta
- 時機：簽發頁組裝某個平台的資源清單時；回傳陣列（可為空）就由外掛接管，回傳 null 才走站點設定的 provider
- 觸發點：
  - `src/BotScopes.php`（filter）

### bot.scopes

- 類型：filter
- 參數：audiences
- 時機：BotKey 的 audience / scope 目錄組裝完；外掛可以追加生態站點的 scope，或修改 label / risk
- 觸發點：
  - `src/BotScopes.php`（filter）

### bot.verify

- 類型：filter
- 參數：result, key, client
- 時機：資源站校驗 BotKey 的回應組裝完、回傳之前；外掛可以改判（IP 區段、風險等級）
- 觸發點：
  - `controllers/BotApiController.php`（filter）

### brand.data

- 類型：filter
- 參數：data
- 時機：`Brand::all()` 首次加載 `config/brand.php` 之後；`data` 是完整品牌配置數組，返回數組替換；只過濾一次並緩存
- 觸發點：
  - `src/Brand.php`（filter）

### error.page

- 類型：filter
- 參數：html, code, message, id
- 時機：獨立報錯頁生成 HTML 之後、輸出之前（`ErrorPage::show()` / 未捕獲異常 / 致命錯誤）；`id` 只有 5xx 非調試模式纔有。返回字符串替換整頁 HTML
- 觸發點：
  - `src/ErrorPage.php`（filter）

### gate.check

- 類型：filter
- 參數：allowed, ability, userId, context
- 時機：`Gate::userCan()` 算完組判定之後；外掛可以改判（按 IP 區段、按站點開關），回傳布林值覆寫結果
- 觸發點：
  - `src/Gate.php`（filter）

### gate.groups

- 類型：filter
- 參數：groups, userId
- 時機：`Gate::userGroups()` 讀完數據庫組之後、判定權限之前；`groups` 是組名列表（匿名只有 `*`），插件可以按外部來源加減組（企業 SSO 映射、IP 段身份等），返回數組替換；非法組名會被忽略
- 觸發點：
  - `src/Gate.php`（filter）

### http.headers

- 類型：filter
- 參數：headers, kind
- 時機：回應輸出前；`kind` 是 `view` / `json` / `redirect`。回傳 `名稱 => 值` 陣列，值再給陣列就發多條同名標頭。只加標頭，不改狀態碼
- 觸發點：
  - `src/Response.php`（filter）

### login.methods

- 類型：filter
- 參數：methods
- 時機：登入頁組裝登入方式時；外掛回傳條目註冊自己的登入方式（id / label 成品文案 / url 入口 / logo 可選 / by 外掛顯示名稱），登入頁渲染成獨立選項，可被設為預設方式
- 觸發點：
  - `src/LoginMethods.php`（filter）

### nomencode.cache.key

- 類型：filter
- 參數：key, text, context
- 時機：NomenCode 剖析前；回傳自訂快取鍵，預設按指令表和正文雜湊產生
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.cache.ttl

- 類型：filter
- 參數：ttl, context
- 時機：NomenCode 剖析前；回傳快取秒數，0 表示這次不進行快取。`context` 是呼叫端傳進來的上下文
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.directives

- 類型：filter
- 參數：directives
- 時機：NomenCode 指令表組裝時；回傳 `name => ['bare' => bool, 'strip' => bool]` 或 name 列表，登記過的指令才會被剖析
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.functions

- 類型：filter
- 參數：functions
- 時機：NomenCode 函式表組裝時；回傳 `name => callable`，外掛可以補充原生 `{name:arg|arg}` 函式
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.link

- 類型：filter
- 參數：url, target, context
- 時機：原生內部連結 `{link:目標}` 剖析時；回傳 URL 字串，回傳 null 表示沒剖析到（渲染成紅鏈）
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.key

- 類型：filter
- 參數：key, target, context
- 時機：內部連結剖析快取鍵；上下文會影響剖析結果時把它加進鍵裡
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.ttl

- 類型：filter
- 參數：ttl, target, context
- 時機：內部連結剖析快取；回傳秒數，0 表示這次不進行快取
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.parse

- 類型：filter
- 參數：parsed, context
- 時機：NomenCode 剖析完成或命中快取後；回傳 `text` / `directives` 結構，可以改寫結果
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.render

- 類型：filter
- 參數：html, context
- 時機：NomenCode 渲染成 HTML 之後、回傳之前；可以改整段結果
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.key

- 類型：filter
- 參數：key, text, context
- 時機：NomenCode 渲染快取鍵；上下文會影響輸出時把它加進鍵裡
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.ttl

- 類型：filter
- 參數：ttl, context
- 時機：NomenCode 渲染快取；回傳秒數，0 表示這次不進行快取
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.tags

- 類型：filter
- 參數：tags
- 時機：NomenCode 標籤表組裝時；回傳 `name => callable`，外掛可以補充原生 `{name}...{/name}` 標籤
- 觸發點：
  - `src/NomenCode.php`（filter）

### nomencode.template

- 類型：filter
- 參數：template, name, context
- 時機：展開 `{{名稱|參數}}` 時取範本正文；參數是範本名稱和上下文，回傳字串作為正文來源，回傳 null 表示沒有這個範本（保留原文）
- 觸發點：
  - `src/NomenCode/Templates.php`（filter）

### nomencode.template.signature

- 類型：filter
- 參數：signature
- 時機：範本正文變更後讓舊剖析 / 渲染快取失效；回傳能代表目前範本版本的字串
- 觸發點：
  - `src/NomenCode.php`（filter）

### pages.admin.editor.extras

- 類型：filter
- 參數：html, page
- 時機：Pages 外掛後台的 Markdown 編輯器下方，回傳值原樣輸出，用來給編輯器加額外表單片段
- 注意：Pages 外掛自己的鉤子，核心不會觸發；沒啟用 Pages 就沒有這個鉤子。
- 觸發點：由 Pages 外掛觸發，原始碼在它自己的倉庫裡

### pages.content.before_save

- 類型：filter
- 參數：data, existing, isNew
- 時機：Pages 外掛寫入資料庫前，可改欄位
- 觸發點：由 Pages 外掛觸發，原始碼在它自己的倉庫裡

### pages.content.deleted

- 類型：run
- 參數：pageId, page, userId
- 時機：Pages 外掛刪除前
- 觸發點：由 Pages 外掛觸發，原始碼在它自己的倉庫裡

### pages.content.saved

- 類型：run
- 參數：pageId, data, isNew, userId
- 時機：Pages 外掛儲存後
- 觸發點：由 Pages 外掛觸發，原始碼在它自己的倉庫裡

### permissions.changed

- 類型：run
- 參數：event, context
- 時機：權限規則 / 角色套用 / 自定義組 / 用戶組歸屬變更落庫之後；`event` 是 `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`，`context` 帶 group、ability、allowed、label、user_id、actor_id 等對應字段；插件可據此清緩存或同步外部系統
- 觸發點：
  - `src/Permissions.php`（run，8 處）

### plugin.disabled

- 類型：run
- 參數：slug, manifest
- 時機：外掛停用完成、enabled 清單已寫回之後；資料與設定都還在
- 觸發點：
  - `src/PluginLifecycle.php`（run）

### plugin.enabled

- 類型：run
- 參數：slug, manifest, firstTime
- 時機：外掛啟用完成、enabled 清單已寫回之後；`firstTime` 表示是不是第一次安裝
- 觸發點：
  - `src/PluginLifecycle.php`（run）

### plugin.installed

- 類型：run
- 參數：slug, manifest
- 時機：外掛第一次啟用、install 回呼跑完之後（`plugins enable`；不是每次請求）
- 觸發點：
  - `src/PluginLifecycle.php`（run）

### plugin.settings.saved

- 類型：run
- 參數：slug, changed, before
- 時機：外掛設定寫入成功之後；`changed` 只含真正變了的鍵，`before` 是儲存前的完整值
- 觸發點：
  - `src/PluginSettings.php`（run）

### plugin.uninstalled

- 類型：run
- 參數：slug, purge
- 時機：外掛卸載之後；`purge` 為 true 表示本站設定檔已被刪除
- 觸發點：
  - `src/PluginLifecycle.php`（run）

### plugin.upgraded

- 類型：run
- 參數：slug, from, to, manifest
- 時機：外掛版本號變更、遷移和 upgrade 回呼跑完之後（`plugins upgrade`）
- 觸發點：
  - `src/PluginLifecycle.php`（run）

### recovery.review.pre

- 類型：filter
- 參數：screen, context
- 時機：管理員審核復原工單時（核准 / 拒絕 / 重發連結）執行動作之前；`context` 有 action（`approve` / `reject` / `resend`）、request、user、admin_id、admin_username、note、ip、user_agent
- 觸發點：
  - `controllers/AdminController.php`（filter）

### recovery.submit.pre

- 類型：filter
- 參數：screen, context
- 時機：復原申訴寫入資料庫、發出通知之前；`context` 有 user_id、username、account_email、contact_email、description、birth_match / gender_match、attachments、ip、user_agent。block 會回到申訴頁並保留已填內容
- 觸發點：
  - `controllers/RecoveryController.php`（filter）

### response.html

- 類型：filter
- 參數：html, layout
- 時機：頁面版面渲染完、`Url::filterHtml` 之後、輸出之前；適合注入分析指令碼、改全站連結這類整頁處理
- 觸發點：
  - `src/Response.php`（filter）

### response.json

- 類型：filter
- 參數：data, status, context
- 時機：`Response::json()` 編碼輸出前；所有走 Response 的 JSON 接口（含 /api/app/*、後臺接口、上傳響應、驗證碼）都會經過這裏。`context` 是 method / path / ajax；返回非 null 替換響應數據，狀態碼不在這裏改
- 觸發點：
  - `src/Response.php`（filter）

### response.minify

- 類型：filter
- 參數：enabled, layout
- 時機：頁面 HTML 輸出前；回傳 false 跳過標籤之間空白與縮排的壓縮，`pre` / `textarea` / `script` / `style` 裡的內容不受影響
- 觸發點：
  - `src/Response.php`（filter）

### response.redirect

- 類型：filter
- 參數：url, status, context
- 時機：`Response::redirect()` 發送 Location 頭之前；`url` 已經過 `Url::to()`，`context` 是 method / path / ajax。返回非空字符串替換最終跳轉地址
- 觸發點：
  - `src/Response.php`（filter）

### robots.txt

- 類型：filter
- 參數：body
- 時機：`/robots.txt` 輸出前；回傳完整正文
- 觸發點：
  - `public/index.php`（filter）

### schedule.budget

- 類型：filter
- 參數：budget
- 時機：`schedule run` 開始時；回傳這次心跳允許佔用的秒數，下限 5 秒
- 觸發點：
  - `src/Schedule.php`（filter）

### schedule.enqueued

- 類型：run
- 參數：id, payload, dueAt, rowId
- 時機：`Schedule::soon()` 把任務寫進佇列表之後；`rowId` 是佇列表的列 id
- 觸發點：
  - `src/Schedule.php`（run）

### schedule.handlers

- 類型：filter
- 參數：handlers
- 時機：執行一次性佇列任務前；回傳 `id => callable(payload)`，只有登記過的任務才能用 `Schedule::soon()` 排進下一分鐘
- 觸發點：
  - `src/Schedule.php`（filter）

### schedule.run.after

- 類型：run
- 參數：lines
- 時機：`schedule run` 結束時；`lines` 是這次要列印的日誌行
- 觸發點：
  - `src/Schedule.php`（run）

### schedule.run.before

- 類型：run
- 參數：budget
- 時機：`schedule run` 開始、執行任何任務之前；`budget` 是這次的時間預算
- 觸發點：
  - `src/Schedule.php`（run）

### schedule.task.after

- 類型：run
- 參數：id, source, status, error, seconds
- 時機：一般任務或佇列任務執行後；`status` 是 `ok` / `skipped` / `error`
- 觸發點：
  - `src/Schedule.php`（run，2 處）

### schedule.task.before

- 類型：run
- 參數：id, source, payload
- 時機：一般任務或佇列任務執行前；`source` 是 `task` / `queue`，回傳 false 跳過這次任務
- 觸發點：
  - `src/Schedule.php`（run，2 處）

### schedule.tasks

- 類型：filter
- 參數：tasks
- 時機：排程任務清單組裝時（`schedule run`、後台設定頁）；回傳條目註冊外掛自己的任務，id 用 `slug.name`，間隔寫 `every`（秒）或 `daily_at`（HH:MM），`run` 是回呼
- 觸發點：
  - `src/Schedule.php`（filter）

### site.settings.get

- 類型：filter
- 參數：value, key, default
- 時機：`Settings::get()` 讀取單個站點設置時；`value` 是數據庫值或默認值，`key` 是設置名，`default` 是傳入的默認值；返回非 null 替換結果
- 觸發點：
  - `src/Settings.php`（filter）

### sitemap.xml

- 類型：filter
- 參數：xml
- 時機：`/sitemap.xml` 輸出前；回傳完整 XML
- 觸發點：
  - `public/index.php`（filter）

### sudo.commands

- 類型：filter
- 參數：commands, actorId
- 時機：sudo 終端命令表組裝時（後台終端、`php bin/nomen sudo`）；回傳「命令名 => 表項」補自己的命令，表項的 `run` 是 `(Commander $shell, array $args, array $flags)`，`actorId` 是目前的帳號
- 觸發點：
  - `src/Sudo/Commands.php`（filter）

### update.completed

- 類型：run
- 參數：from, to, info
- 時機：自動更新成功後的第一次正常站點請求（外掛已按新程式碼啟動）；更新程序中不會觸發，一次更新只觸發一次
- 觸發點：
  - `src/AutoUpdate.php`（run）

### update.preflight

- 類型：filter
- 參數：reason, offer, current
- 時機：自動更新下載並校驗完套件、覆寫檔案之前；回傳非空字串就中止這次更新（此時外掛仍是舊程式碼，檔案與資料庫都完整，中止是安全的）
- 觸發點：
  - `src/AutoUpdate.php`（filter）

### upload.allowed_mimes

- 類型：filter
- 參數：mimes, kind, context
- 時機：上傳校驗真實 MIME 之前（頭像 kind=avatars、應用 / 登錄圖標 kind=develops、恢復附件 kind=recovery）；返回允許的 MIME 數組，空數組或非數組按默認處理
- 觸發點：
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### upload.max_bytes

- 類型：filter
- 參數：bytes, kind, context
- 時機：上傳文件大小上限校驗之前；`bytes` 是默認 / 配置上限（頭像與圖標 2MB、恢復附件讀 `config/recovery.php`），返回正整數覆蓋；0 或非數字按默認處理
- 觸發點：
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### view.data

- 類型：filter
- 參數：data, template, layout
- 時機：`Response::view()` 渲染模板之前；`data` 是模板變量數組，可增刪改；返回值不是數組時按原始數據渲染
- 觸發點：
  - `src/Response.php`（filter）
