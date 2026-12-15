<h1>命令列</h1>

`php bin/nomen` 是唯一的入口。所有命令都在站點根目錄執行，需要能讀到 `config/installed.php`。

```bash
php bin/nomen help
```

## 所有命令

| 命令 | 用途 |
| --- | --- |
| `install` | 命令列安裝（互動式） |
| `upgrade` | 執行核心遷移、補齊 UNID、更新版本紀錄 |
| `migrate` | 單獨執行核心遷移（不更新版本號） |
| `deploy <套件.zip> [--dry-run]` | 手動部署：安裝一個本機套件，與自動更新同一套規則 |
| `deploy:exclude` | 印出 rsync 的排除參數（規則來自 `src/PackageRules.php`） |
| `update check\\|run\\|status\\|reset` | 自動更新：查、裝、看狀態、清除失敗紀錄 |
| `doctor` | 健康檢查：資料庫、目錄權限、pepper、擴充功能、皮膚/外掛目錄 |
| `plugins list` | 列出外掛的三種狀態和它們註冊的命令 |
| `plugins migrate [slug]` | 執行外掛的遷移 |
| `plugins <命令>` | 執行外掛註冊的命令（例如 `pages:import`） |
| `schedule run` | 執行這一分鐘到點的定時任務（crontab 每分鐘呼叫） |
| `schedule list` | 列出任務、上次 / 下次時間、要加的 crontab |
| `user:passwd <使用者>` | 修改密碼 |
| `user:promote <使用者>` | 設為管理員 |
| `user:demote <使用者>` | 取消管理員 |
| `group:assign <使用者> <羣組>` | 把使用者加入權限群組（可多個群組，能力取聯集） |
| `group:remove <使用者> <羣組>` | 從群組移除 |
| `group:list` | 列出群組、成員數、展開後的能力 |
| `perms:list` | 列出全部註冊的能力（含外掛註冊的） |
| `auth:reset` | 把五種登入方式全部恢復開啟（關到沒路可走時的兜底） |
| `backup [目錄]` | 備份資料庫 |
| `restore <檔案> [--yes]` | 還原資料庫 |

## 常見情境

### 裝完先健康檢查

```bash
php bin/nomen doctor
```

會報：資料庫能不能連、目錄權限、pepper 是不是預設值、密碼雜湊的演算法（含自動降級）、選用擴充功能、 皮膚和外掛目錄是否可讀。 **換機器、升級後、出怪事之前都先跑一次。**

### 管理員把自己鎖在門外

```bash
# 密碼忘了但有 SSH
php bin/nomen user:passwd yunyun

# 權限沒了
php bin/nomen user:promote yunyun

# 五種登入方式全被關掉了
php bin/nomen auth:reset
```

`user:passwd` 會提示輸入新密碼，不回顯。

### 升級

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` 是冪等的：跑過的遷移不會重跑，UNID 只補空的。

### 手動部署（安裝一個本機套件）

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # 先看：覆寫哪些、跳過哪些、刪哪些
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # 確認後執行，自動跑遷移
```

和自動更新走同一套 `UpdatePackage`：同一份「哪些檔案不能碰」的規則（`src/PackageRules.php`）、 同一次預演、同一份檔案備份。`--dry-run` 印出的「跳過」清單就是站點自己的東西（`config/`、`vendor/`、 上傳目錄……）。

選項：`--yes` 免確認（給腳本用），`--sha256=<值>` 校驗來源，`--no-backup` / `--no-migrate` 跳過對應步驟（不建議）。

非要用 rsync 的話，排除參數別手抄：

```bash
php bin/nomen deploy:exclude
```

它輸出一行現成的 rsync 參數，規則和裝套件邏輯同源。核心只有一條：`config/` 整個排除，只放行 `config/app.php`。

### 外掛命令

```bash
php bin/nomen plugins list                       # 先看有哪些
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### 定時任務

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

伺服器上由 crontab 每分鐘呼叫 `schedule run`。配完用 `schedule list` 看心跳時間， 沒跑起來就照它印出的那行檢查。細節見[定時任務](ops/schedule.nomen)。

### 備份

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

只處理資料庫。檔案（`config/installed.php`、`.env`、`data/`、上傳目錄）要另外備份， 見 [備份與還原](integrate/backup-restore.nomen)。

## 退出代碼

| 代碼 | 意義 |
| --- | --- |
| 0 | 成功 |
| 1 | 失敗（看 stderr） |

腳本裡用 `&&` 串起來之前先確認上一條真的回傳 0——`doctor` 發現問題時也是 1。

## 在 CI / 容器中

```bash
php bin/nomen upgrade --yes     # 非互動
php bin/nomen doctor || exit 1
```

`install` 是互動式的，容器裡用環境變數 + 安裝程式寫好的 `installed.php` 更省事。

## 陷阱

- **在錯誤的目錄執行**：`bin/nomen` 會按 `dirname(__DIR__)` 找設定檔，從別處 `php /path/bin/nomen` 也能跑， 但要保證 `config/` 在它旁邊。
- **`upgrade` 之前沒備份**：它改資料表結構，出問題只能靠備份。
- **`restore` 不確認就覆寫**：預設會問，`--yes` 跳過；腳本裡用 `--yes` 要格外小心。
- **CLI 和 FPM 用的 PHP 不是同一個**：擴充功能、版本可能不一樣。用 `which php` 和面板裡 FPM 的版本對一下。

## 檢查清單

- [ ] 裝完跑過 `doctor`
- [ ] 升級前備過份
- [ ] 腳本裡檢查了退出代碼
- [ ] `user:passwd` 之後能登入
