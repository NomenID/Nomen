<h1>備份與還原</h1>

備份分兩塊：**資料庫**和**檔案**。少一樣能還原，但會丟東西——庫沒了帳號全丟，檔案沒了頭像、證明文件、 站點配置全丟。

## 庫裡有什麼

必須備份的資料表：`users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`。

可以重建的：`cache_items`（快取）、`plugin_migrations`（遷移記錄，丟了會重跑遷移）。

## 檔案裡有什麼

| 路徑 | 丟了會怎樣 |
| --- | --- |
| `config/installed.php` | 安裝資訊、DB 憑據、pepper 全丟，站點直接不可用 |
| `.env` | 環境覆寫沒了，回落到預設值（可能看起來「配置被重置」） |
| `data/` | OIDC 私鑰、備份、快取檔案；**OIDC 私鑰丟了等於換金鑰**，已發出的 id\_token 全部驗不過 |
| `public/assets/avatars/` | 使用者頭像 |
| `public/assets/recovery/` | 恢復工單的證明文件 |
| `public/assets/develops/` | 站點圖示、提供方圖示 |
| `config/plugins/*.json` | 外掛設定（掛載點路徑等） |
| `config/skins.php` | 皮膚選擇 |

`vendor/`、`public/assets/dist/` 不用備份——發布包裡就有。

## 用 CLI

```bash
php bin/nomen backup                  # 預設寫到 data/backups/
php bin/nomen backup /tmp/nomen-bak    # 指定目錄
```

只匯出資料庫，MySQL 出 `.sql`，SQLite 出 `.sqlite`。檔案會提示「裡面有全站帳號和密碼雜湊，別放 web 目錄」。

還原：

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <file> --yes      # 不再問確認
```

還原會**覆蓋現有資料**，所以先停掉站點或者至少停掉寫入。

## 手動備份（更保險）

CLI 只處理資料庫，主機上更常用的是這一套：

```bash
# 1. 資料庫
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<使用者> -p<pw> <庫名> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. 檔案（排除不用備的）
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` 讓 InnoDB 在不鎖表的情況下匯出一致快照，**別去掉**。
- 備份檔案**絕不能放在 web root**，`.sql` 會被直接下載。
- 匯完立刻看一眼大小：幾 KB 的 `.sql` 基本上是空的（憑據錯、庫名錯）。

## SQLite 站點

`database/nomen.sqlite` 是**單一檔案**，直接拷貝就行，但要確保沒有寫入：

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

用 `.backup` 而不是 `cp`——正在寫入的庫用 `cp` 拷出來可能不一致。

## 還原演練

備份不做演練等於沒有備份。**每季度挑一個測試環境跑一遍**：

1. 新建一個空庫，匯入 `.sql`。
1. 把 `config/installed.php` 的 `db` 段指過去（或者整站複製一份）。
1. 開啟首頁，確認能開。
1. 用一個已知帳號登入一次——**這一步能發現 pepper 有沒有對上**。pepper 不對時密碼全部驗證失敗。
1. 開啟 `/special/version`，看版本號和備份那天是否一致。

第 4 步是最容易被忽略的：庫備了、檔案沒備，或者 `installed.php` 裡的 pepper 和庫裡密碼雜湊用的不是同一個， 站能開但誰也登不進去。

## 還原的順序

```
1. 停掉站點（或維護模式）
2. 還原檔案（先不動 config/installed.php，除非它也是從備份裡還原的）
3. 還原資料庫
4. 清快取（data/cache/ 或後台清）
5. php bin/nomen upgrade        # 備份可能比程式碼舊，跑一遍遷移
6. 啟動站點，驗首頁 / 登入 / 版本頁
```

第 5 步不能省：備份是上週的，程式碼是今天的，中間可能有新遷移。`upgrade` 會補上。

## 異地與保留

- 至少留三份：本地、另一台機器、物件儲存。
- 保留策略按「最壞情況多久才發現」定，常見是 7 天日備 + 4 週週備 + 12 月月備。
- **備份要加密**。裡面有全站帳號和密碼雜湊；密碼雜湊雖然是雜湊，但配合 pepper 洩漏就是災難。
- 備份檔名帶日期，別覆蓋同一份。

## 檢查清單

- [ ] 庫和檔案都備了
- [ ] `config/installed.php` 和 `.env` 在備份裡
- [ ] `data/`（含 OIDC 私鑰）在備份裡
- [ ] 上傳目錄在備份裡
- [ ] 備份不在 web root
- [ ] 還原演練過，能登入進去
- [ ] 備份有異地副本
