<h1>反向代理與 CDN</h1>

放在 nginx + Cloudflare 後面是最常見的部署。這一頁是「必須配對的那幾處」和「出了怪事查哪裡」。

## root 指向 public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root 必須是 `public/`**，不是專案根。專案根下有 `config/`、`docs/`、`data/`，指錯了整個站點的密碼和設定 都能被下載。

## 偽靜態

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- 少了 `try_files`：只有首頁能開，`/login` 全是 404。
- 少了 `$uri/`：目錄型位址（`/w/`）會 404。
- 寶塔：站點設定 → 偽靜態，貼這一段。

不用偽靜態的站點把 `config/installed.php` 的 `app.pretty_urls` 設成 `false`，改用 `index.php?page=`。

## 兩個必須放行的路徑

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**：很多控制台的 vhost 自帶 `location ~ .*\.(js|css)?$`，會搶在 PHP 前面去磁碟找 `/plugin-assets/xxx/portal.css`，找不到就 404。表現是「頁面能開，但外掛程式的樣式和腳本全丟」。 `^~` 前綴匹配優先於正則，保證它一定進 PHP。

**`/.well-known/`**：OIDC 的探索文件。不放行的表現是「探索文件 404，其它 OAuth 端點都正常」——對接方 第一步就卡住，而且看起來像沒實作 OIDC。

## 真實 IP

工作階段、限流、登入防護都按 IP 計算。前面有 CDN 時，PHP 看到的都是 CDN 的 IP，等於全站共用一個限流桶。

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

配好之後在日誌裡抽查一條，確認記的是訪客 IP。**別信 `X-Forwarded-For` 的第一段**，那是用戶端可以隨便寫的， Cloudflare 會把真實 IP 放在 `CF-Connecting-IP` 裡。

限流相關的坑：`login_ip_hard_limit` 是每分鐘 20 次。CDN 沒透傳真實 IP 時，一個辦公室的人同時登入就能觸發。

## 快取

| 內容 | 該不該快取 |
| --- | --- |
| HTML 頁面 | 不快取（動態，帶工作階段狀態） |
| `/css/*` `/js/*` `/assets/*` | 快取，靠 `?v=` 換版本 |
| `/plugin-assets/*` | 快取，版本是檔案修改時間 |
| `/.well-known/*` | 短快取（5 分鐘）即可 |
| `/oauth/*` `/api/*` | 絕不快取 |

Cloudflare 預設會快取副檔名像靜態資源的回應。**判斷某個位址是快取還是回源**：

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` 不是錯誤，意思是這次沒走快取、回源了；`DYNAMIC` 是動態內容不快取。

**404 也會被快取**（源站 404 帶 `Cache-Control` 時）。修好之後舊位址還 404，先看 `cf-cache-status`。 繞開的辦法是換 `?v=`，讓 URL 變掉。

靜態資源帶 `Set-Cookie`（有些 WAF 會加）時 CF 不快取，這是控制台 WAF 的行為，不是 Nomen 的問題。

## HTTPS

- 全站 HTTPS，HTTP 301 轉過去。`base_url` 填 `https://`。
- `webauthn_origin` 必須和瀏覽器網址列一致，否則生物辨識註冊會失敗（`SecurityError`）。
- OAuth 的 `redirect_uri` 也必須是 https（除了 `localhost`）。

## 子路徑部署

**不推薦**，但能跑：

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

要同時改 `config/brand.php` 的 `base_url` 帶上 `/nomen`，否則產生的連結、canonical、OAuth 回呼都會指向 根路徑。很多地方組的是絕對路徑，子路徑下容易漏一處；能用子網域就用子網域。

## 檔案權限

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

要寫入的目錄：`data/`、`public/assets/{avatars,recovery,develops}/`、`public/assets/skins/`。 發布包裡解出來的檔案常常是 666，上線前統一改成 644。

## 控制台的常見攔截

- **`.user.ini` 被 `chattr +i`**：`rsync --delete` 會報 23 號錯誤，部署時排除它。
- **敏感檔案規則按結尾攔**：`/license`、`/w/changelog` 這種位址可能被規則命中，頁面有內容但狀態碼 404。 放行寫在站點的 extension conf 裡。
- **控制台重寫 vhost**：在控制台裡改過站點設定之後，`grep` 一遍上面這幾段還在不在。

## 檢查清單

- [ ] root 指到 `public/`
- [ ] `try_files` 帶 `$uri/`
- [ ] `/plugin-assets/` 和 `/.well-known/` 放行
- [ ] CDN 透傳真實 IP
- [ ] HTML 不快取，靜態資源帶 `?v=`
- [ ] `base_url` / `webauthn_origin` 和實際位址一致
- [ ] 檔案擁有者 `www:www`，檔案 644、目錄 755
