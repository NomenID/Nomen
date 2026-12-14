<h1>發佈外掛</h1>

外掛的版本號、README、授權與發佈流程，跟核心是兩件獨立的事。核心升級不該被迫帶著外掛一起升，外掛也不該 假設自己總跟核心同步發佈。

## 版本號

`major.minor.patch`，寫在 `plugin.json` 的 `version`：

| 位 | 什麼時候動 |
| --- | --- |
| `patch` | 只修 bug、改文案、換授權 |
| `minor` | 加了能力（新鉤子、新頁面、新命令） |
| `major` | 不相容的改動：刪了設定鍵、改了表結構、要求更高版本的核心 |

`requires.Nomen` 跟著改：用了新核心才有的介面就把下限提上去。**下限寫低一點沒壞處**，寫高了等於把還 能用的老站點擋在外面。

## 發佈前

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

第 4 條容易漏：`.mysql.sql` 寫得再對，SQLite 那份可能有個語法差異，本地不試就得等使用者回報。

## 包裡要帶什麼

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

`LICENSE` 第一段寫作者自己的聲明，空一行後接協議全文；`plugin.json` 的 `license` 寫 SPDX 標識，兩邊一致。 原始碼檔案頭也照同一套寫（這個倉庫的習慣是七行：版權、授權、指 LICENSE、Source、Project）。

## README 必須寫清的

- 外掛幹什麼，裝在哪裡（`config/plugins.php` 的 `enabled`）
- 開了哪些位址：特殊頁、掛載點、後台頁、路由
- 有沒有建表，跑過什麼遷移
- 註冊了哪些命令
- 需要什麼 PHP 擴充、對核心版本的要求
- 授權

**別讓下一個維護的人去猜。** 這一條是外掛契約裡唯一沒法自動檢查、但最影響長期維護的東西。

## 發佈

```bash
git tag v1.2.0
git push origin main --tags
```

GitHub Release 裡寫這一版改了什麼（使用者能感受到的變化，不是 commit 標題），把 zip 或原始碼包掛上。 外掛一般不需要單獨的下載站：`git clone` 就是安裝方式。

## 隨核心包分發

如果外掛要跟核心發佈包一起發（目前是六個：`pages`、`open-platform`、`geoip`、`totp-qr`、`search`、`api-code`）， 要做三件事：

1. 核心倉 `code-scripts/build-dist.php` 的 `$bundledPlugins` 加上 slug；
1. `config/plugins.php` 的 `enabled` 預設清單決定裝完是否預設啟用——**要謹慎**，預設啟用意味著每個新站都多一份 攻擊面和維護面；`search` 就是隨包但預設關閉的例子；
1. `docs/plugins/index.md` 的官方外掛表格加一行。

打包機會先把這些外掛 clone 到 `plugins/` 再打包，缺一個腳本直接報錯退出。

## 不隨包分發

外掛仍然可以只在自己倉庫裡發佈，使用者 clone 到 `plugins/<slug>` 再啟用。這樣核心包不會因為外掛變大而變大。 官方那個 `quick-central-login` 就是這種。

## 升級別把使用者的資料搞丟

- 遷移只往前加，已發佈的檔案不改。
- 設定鍵改名要同時讀舊鍵（`Plugins::config()` 會把檔案合併到預設值上，舊鍵還在就能讀）， 在下一個大版本再刪。
- 卸載外掛**不等於**刪表。使用者刪目錄後資料還在庫裡是好事；真要清理，提供一個 `example:uninstall` 命令讓 使用者自己決定。
