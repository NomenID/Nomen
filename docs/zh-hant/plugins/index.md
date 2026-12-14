<h1>官方外掛</h1>

隨發布包發的是這六個：`pages`、`open-platform`、`geoip`、`totp-qr`、`search` 、`api-code`。另外兩個（`quick-central-login`、`site-notice`）不在包裡，按需自己裝。

每個外掛都是**獨立倉庫、Apache-2.0**，跟核心的版本節奏無關。啟用方式都一樣：目錄放進 `plugins/`， 名字寫進 `config/plugins.php` 的 `enabled`。

| 外掛 | 預設啟用 | 做什麼 | 需要額外東西 |
| --- | --- | --- | --- |
| [pages](pages.nomen) | 是 | 站內文件：在站點裡寫 Markdown 頁面 | 無 |
| [open-platform](open-platform.nomen) | 是 | 開發者入口：讓別人自助建 OAuth 應用 | 無 |
| [geoip](geoip.nomen) | 是 | 按 IP 查國家 / 地點 | **要自己裝 geoip2 和 mmdb** |
| [totp-qr](totp-qr.nomen) | 是 | 在瀏覽器裡畫兩步驟驗證 QR Code | 無 |
| [search](search.nomen) | **否** | 站內搜尋 | 可選外部引擎 |
| [api-code](../api-code.nomen) | **否** | 識別符綁定 + HTTP 介面發驗證碼登入 | 一個能發碼的 HTTP 介面 |
| [quick-central-login](quick-central-login.nomen) | 不隨包 | 第一方應用免確認登入 | 核心 ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | 不隨包 | 登入頁的提示條 | 核心 ≥ 1.5.0 |

## 裝一個不隨包的

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

再寫進 `enabled`，然後：

```bash
php bin/nomen plugins list      # 確認是「啟用」不是「啟用但載入失敗」
```

## 排查通用三步

1. `php bin/nomen plugins list` —— 有沒有載入、被什麼條件跳過（版本 / PHP 擴充）。
1. 看 `error_log`，外掛載入失敗會寫一行原因。
1. 看這個外掛的頁面：清單裡 `mounts` 的路徑、`specialPages` 的 slug。

被跳過最常見的原因是 `requires.Nomen` 不滿足。核心升級後如果某個外掛突然「沒反應」，先看這條。
