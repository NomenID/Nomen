<h1>GeoIP：依 IP 查詢歸屬地</h1>

註冊頁依 IP 預填國家、活動記錄裡顯示登入地點。用的是 MaxMind 的 GeoLite2 資料庫，**資料庫和 PHP 依賴都要自己裝**—— 它們不進發布套件。

## 安裝

隨套件附帶、預設啟用，但**沒有依賴時它是空轉的**：

- `class_exists(\GeoIp2\Database\Reader::class)` 為假 → 只顯示「資料庫未安裝」，不報錯。
- mmdb 檔案不存在 → 同上。

所以「裝了但什麼都沒發生」是正常表現，不是壞了。

## 裝依賴

```bash
cd /www/wwwroot/<站點>
composer require geoip2/geoip2:^3.4
```

- **別裝 2.x**：2.x 在 `names` 為 null 時會拋出 `TypeError` 直接 fatal。
- 走國內鏡像會快很多：`composer config repos.packagist composer https://mirrors.tencent.com/composer/`。
- **沒有 composer 的站**：去 GitHub 下載 `geoip2/geoip2`、`maxmind-db/reader`、`maxmind/web-service-common` 三個套件 手工放進 `vendor/`，或者乾脆不裝這個外掛——它不是必需的。

然後下載資料庫（要 MaxMind 帳號，GeoLite2 免費）：

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**放 `data/`**（預設就在這裡），別放 `public/`——那是付費資料，不該公開下載。

## 查看狀態

管理員造訪 `/special/geoip`：會列出 PHP 函式庫在不在、mmdb 路徑、檔案大小、資料庫版本和版權日期。

## 它具體改了什麼

| 行為 | 說明 |
| --- | --- |
| 註冊頁預填國家 | 只影響帶 `country` 可選功能的站點（`features.country`） |
| 活動記錄顯示地點 | 登入記錄裡多一欄國家 / 城市 |
| 不阻塞登入 | 查不到就是空，不會因為資料庫壞了登不進去 |

**它不改帳號的國家欄位**——使用者仍然可以手動改，預填只是省事。

## 陷阱

- **資料庫要定期更新**。GeoLite2 每週更新，放著不管半年後城市級定位就飄了。寫個 cron 每月拉一次。
- **IP 走 CDN 時全是 CDN 的位址**。前面有 Cloudflare 的話，必須設定 `real_ip_header CF-Connecting-IP`， 否則所有訪客都會顯示成 Cloudflare 的機房位置。
- **IPv6**：mmdb 支援，但日誌表的 `ip_address` 欄位是 `varchar(45)`，別改成 15。
- **隱私**：依 IP 定位在部分司法轄區算個人資料，隱私政策裡要提一句。

## 檢查清單

- [ ] `composer require geoip2/geoip2:^3.4` 跑過
- [ ] `data/GeoLite2-City.mmdb` 存在且不是 0 位元組
- [ ] `/special/geoip` 顯示「已就緒」
- [ ] CDN 透傳真實 IP
- [ ] 有定期更新資料庫的辦法
