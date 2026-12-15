<h1>安裝</h1>

兩種安裝方式：網頁精靈（建議）和命令列。裝完之後有幾件事必須做，跳過會留下隱患。

## 環境需求

| 項目 | 需求 | 檢查指令 |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| 擴充 | `openssl`、`mbstring`、`pdo_mysql` 或 `pdo_sqlite` | `php -m` |
| 選用擴充 | `gd`、`fileinfo`、`curl`、`redis` | 同上 |
| 資料庫 | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Web 伺服器 | nginx（Apache 也行，範例給的是 nginx） | — |

缺少選用擴充會**降級**，不會報錯：沒有 `gd` 時頭像上傳變成填連結，沒有 `fileinfo` 時依副檔名判斷， 沒有 `redis` 時工作階段和快取退回檔案。`php bin/nomen doctor` 會列出目前可用的能力。

Argon2 也是選用的：PHP 沒編入 Argon2 時密碼會自動改用 bcrypt，日誌裡會有一筆 `[SECURITY] 密碼雜湊設定已降級`。記憶體很吃緊的主機可以在 `config/passwords.php` 裡把 `memory_cost` 調成 19456（19 MiB），繼續用 Argon2id。

## 一、放檔案

```bash
cd /www/wwwroot
unzip nomen-<版本>.zip -d nomenid
```

**web root 要指向 `public/`，不是專案根目錄。** 指錯的話 `config/`、`data/` 全都能被下載。

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

`try_files` 少了只有首頁能開；`/plugin-assets/` 少了外掛樣式全沒；`/.well-known/` 少了 OIDC 探索文件會 404。

## 二、權限

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

發布包裡解出來的檔案常常是 666，**必須改成 644**，否則面板和腳本改不了、也可能被當成可執行檔案處理。

## 三、執行安裝精靈

瀏覽器打開網站根目錄，會 302 到 `/nomen-install/`。步驟：

1. **環境偵測**：擴充、目錄寫入權限、PHP 版本。有紅的先修。
1. **資料庫**：填主機、庫名、帳號、密碼。**用這個庫自己的專用帳號，別用 root**。
1. **網站資訊**：網站名稱、網址（`https://` 開頭，結尾不要斜線）、預設語言、是否允許切換語言。 這一步還有「短網址」開關——伺服器沒配偽靜態就關掉。
1. **管理員**：帳號、信箱、密碼。
1. **擴充**：勾選要啟用的外掛。
1. **郵件**：SMTP。可以留空，之後在後台補。
1. **確認**：檢查一遍，點安裝。

裝完把 `public/nomen-install/` 刪掉或改名（可選，但公開網站建議刪）。

## 四、裝完必做

### 1. 設 pepper

```env
APP_PEPPER=<64 位隨機字串>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**pepper 一旦有使用者就絕不能再改**：它參與全部密碼雜湊，改了所有人都登不進去，也無法復原。 安裝器會產生一個，但**舊站從別的程式遷過來時要確認有設定**。沒設的表現是錯誤日誌裡 `[SECURITY] APP_PEPPER 未設定`。

### 2. 關掉偵錯

```env
APP_DEBUG=0
```

### 3. 配 SMTP

不配也能用，只是不發信（註冊啟用、找回密碼、通知都是靜默略過）。

### 4. 檢查一遍

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://你的網站/api/version
```

`doctor` 會回報資料庫連線、目錄權限、pepper、選用擴充。

GeoIP 和搜尋這些外掛需要額外的相依套件（geoip2 / mmdb、外部搜尋引擎），不裝也能跑，只是功能空轉； 裝法見[官方外掛](plugins/index.nomen)。

## 五、命令列安裝

不想用網頁精靈：

```bash
php bin/nomen install
```

互動式問同樣的問題。適合腳本化部署，裝完同樣是上面那四件事。

## 六、升級

1.9.1 起建議用 `bin/nomen deploy`，它和自動更新走同一套規則：先預演，確認後自動備份、略過網站私有檔案、跑遷移。

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

手工覆蓋的話：

```bash
# 1. 備份
mysqldump --single-transaction -u<使用者> -p <庫> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. 替換檔案，排除這些
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini（被 chattr +i 鎖著）
#    config/autoupdate.php（改過更新源 / 備份 / 排程的話）
#
#    plugins.php 和 skins.php 裡的 enabled 清單是網站設定，不是發行包範本——
#    被套件覆蓋會把你啟用的外掛 / 皮膚重置回預設。

# 3. 遷移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. 驗證
curl -s https://你的網站/api/version
```

也可以讓網站自己走[自動更新](ops/auto-update.nomen)，它會先備份資料庫和檔案，再覆蓋、遷移、回訪。

升級細節和「什麼算破壞性變更」見 [相容與升級](internals/compatibility.nomen)。

## 七、本地跑一個

不配 nginx 也能跑，PHP 內建伺服器就夠了：

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` 模擬 nginx 的 `try_files`：

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// PHP 內建伺服器對帶副檔名的網址會把 SCRIPT_NAME 設成請求路徑本身，
// 真實 nginx 下是 /index.php。不修正的話 /plugin-assets/*.css、/sitemap.xml 會 404。
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## 故障排查

| 現象 | 原因 |
| --- | --- |
| 所有頁面 404，只有首頁能開 | 少了 `try_files` |
| 目錄網址（`/w/`）404 | `try_files` 少了 `$uri/` |
| 外掛樣式全沒、頁面能開 | vhost 裡有 `location ~ .*\.(js\|css)?$` 搶在 PHP 前面，加 `^~ /plugin-assets/` |
| 500 且日誌裡有 `[nomen] [xxxxxxxx]` | 拿這個編號 grep 錯誤日誌 |
| 一直 302 到 `/nomen-install/` | 沒產生 `config/installed.php`，安裝沒完成 |
| 誰也登不進去 | pepper 變了，或者庫和 `installed.php` 不是同一套 |
| 中文變成問號 | 庫連線不是 utf8mb4 |

## 檢查清單

- [ ] root 指向 `public/`
- [ ] `try_files` 帶 `$uri/`，`/plugin-assets/` 和 `/.well-known/` 放行
- [ ] 檔案屬主 `www:www`、644，可寫目錄 775
- [ ] `APP_PEPPER` 是隨機值且記在安全的地方
- [ ] `APP_DEBUG` 關著
- [ ] SMTP 配了（或明確不打算發信）
- [ ] `/api/version` 能回傳
- [ ] 備份腳本掛上了
