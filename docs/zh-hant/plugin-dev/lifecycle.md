<h1>啟用、停用、卸載、升級</h1>

把外掛目錄放進 `plugins/` 只是「裝上了」。什麼時候跑安裝邏輯、什麼時候清設定，由下面四條命令決定：

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` 會改 `config/plugins.php` 的 `enabled` 陣列，改之前留一份 `config/plugins.php.bak`；檔案裡的註解和別的設定原樣保留。手動改那個檔案也能啟用，但會跳過遷移和生命週期回呼。

## enable 做了什麼

1. 檢查 `requires`：Nomen 版本、PHP 擴充、`requires.plugins` 裡的依賴必須已經啟用。
1. 跑 `plugins/<slug>/database/migrations/*.sql`。
1. 第一次啟用時呼叫清單的 `lifecycle.install`，再呼叫 `lifecycle.enable`。
1. 把 slug 寫進 `config/plugins.php`。
1. 在 `config/plugins/state.json` 記下安裝版本和時間。

任何一步失敗都會中止，`enabled` 不會被寫進去。遷移失敗會原樣印出 SQL 錯誤，先修 SQL 再重試。

## disable 做了什麼

呼叫 `lifecycle.disable`，然後把 slug 從 `enabled` 裡摘掉。**資料和設定都留著**，再 `enable` 不會重跑 `install`（版本號還在 `state.json` 裡）。

## uninstall 做了什麼

必須先 `disable`，否則拒絕執行。呼叫 `lifecycle.uninstall($purge)`。命令**不刪外掛目錄**， 程式碼目錄由你自己刪（或隨部署 / 打包流程清掉）：

- 預設只刪外掛程式碼，`config/plugins/<slug>.json` 和 `<slug>.settings.json` 都保留。
- 加 `--purge` 才刪這兩個本站設定檔，並從 `state.json` 裡去掉記錄。
- **資料表永遠不自動刪。** 誤執行一次不該把幾年的資料帶走；要清表自己寫 SQL。

## upgrade 做了什麼

逐個比較 `state.json` 裡記的版本和 `plugin.json` 的 `version`：

1. 版本變高才處理，降級和同版本跳過。
1. 跑新加的遷移。
1. 呼叫 `lifecycle.upgrade($from, $to)`。
1. 更新 `state.json`，觸發 `plugin.upgraded`。

不帶 slug 就升級所有已啟用的外掛。核心自動更新會順手跑外掛遷移，但不會呼叫 `lifecycle.upgrade` 回呼； 外掛需要在自己的版本之間搬資料時，更新完補一條 `php bin/nomen plugins upgrade`。

## 狀態檔

`config/plugins/state.json`：

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

跟著站台走，不在外掛目錄裡；外掛被覆蓋、重裝都不會丟。刪掉這個檔案等於「忘了裝過什麼」， 下次 `enable` 會重新跑 `install`。

## 生命週期鉤子

啟用 / 停用這類動作對外也是事件，別的外掛可以跟著做事：

| 鉤子 | 時機 | 參數 |
| --- | --- | --- |
| `plugin.installed` | 第一次啟用、`install` 回呼之後 | `slug, manifest` |
| `plugin.enabled` | 啟用完成、`enabled` 已寫回 | `slug, manifest, firstTime` |
| `plugin.disabled` | 停用完成 | `slug, manifest` |
| `plugin.uninstalled` | 卸載之後 | `slug, purge` |
| `plugin.upgraded` | 版本升級完成 | `slug, from, to, manifest` |

寫回呼時注意：這些鉤子只在命令列（或以後接的後台操作）裡觸發，不要假設有登入的使用者。

## 回滾

- 啟用改壞了：`php bin/nomen plugins disable <slug>`，或者把 `plugins.php.bak` 覆蓋回去。
- 遷移跑壞了：遷移檔已經記進 `plugin_migrations` 表，改 SQL 不會重跑；先手動回滾表結構， 再刪掉 `plugin_migrations` 裡對應那行，重新 `enable`。
- 升級改壞了：換回舊版外掛目錄，把 `state.json` 裡的 `installed_version` 改回舊版本號， 再跑一次 `plugins upgrade`（舊版沒有對應遷移時會直接跳過）。
