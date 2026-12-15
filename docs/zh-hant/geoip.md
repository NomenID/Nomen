<h1>GeoIP</h1>

依 IP 查詢國家與地點，用在兩處：註冊頁預先填入國家（要開啟 `country` 功能）、活動記錄顯示登入地點。

**依賴套件和資料庫都不進發布套件**，要自己安裝。沒安裝時功能會靜默降級，頁面照常。

## 三步驟

```bash
# 1. 裝庫（別裝 2.x，names 爲 null 時會 fatal）
composer require geoip2/geoip2:^3.4

# 2. 下 mmdb（要 MaxMind 賬號，GeoLite2 免費）
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

# 3. 看狀態
# 管理員打開 /special/geoip
```

外掛預設在 `enabled` 裡。mmdb 放 `data/`，**不要放 `public/`**。

## 降級行為

| 情況 | 表現 |
| --- | --- |
| 外掛未啟用 | 不預填、記錄顯示「未知位置」 |
| `geoip2` 沒安裝 | 同上，`/special/geoip` 顯示缺庫 |
| mmdb 缺失 / 損壞 | 同上，記錄裡有 `[GeoIP]` |
| 內網 / 本機 IP | 「本機」或「未知位置」 |

**不影響註冊和登入**，只是少一個便利功能。

## 詳細說明

依賴套件版本、mmdb 更新、CDN 後的真實 IP、隱私提示：見 [官方外掛 / GeoIP](plugins/geoip.nomen)。
