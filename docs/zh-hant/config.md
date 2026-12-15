<h1>設定總覽</h1>

設定分三層，優先順序從高到低：

```
.env  →  config/installed.php  →  config/*.php 裡的字面值
```

`config/app.php` 這類檔案先讀 `.env`，沒有再讀 `installed.php`，都沒有的時候才用檔案裡寫的預設值。 後台「設定」頁改的東西會進資料庫 `site_settings`，優先順序**高於**前三層（它是執行時期覆寫）。

## 三處分別管什麼

| 位置 | 誰改 | 進不進 git |
| --- | --- | --- |
| `.env` | 維運，手動 | 不進（`.gitignore` 擋著） |
| `config/installed.php` | 安裝程式生成，之後手動改 | 不進（部署時排除） |
| `config/*.php` | 開發者 / 站長改預設值 | 進 |
| `config/autoupdate.php` | 站長設定更新來源 / 備份 / 排程 | 進模板，站點改過的版本升級時保留 |
| `config/passwords.php` | 密碼雜湊演算法 / 參數 / 升級策略 | 進模板，站點改過的版本升級時保留 |
| 後台「設定」 | 站長 | 進資料庫 |

**升級時排除 `config/installed.php` 和 `.env`**，否則等於重新裝一遍；改過 `config/autoupdate.php` 的站點也 把它排除（自動更新本身不會覆蓋它）。

可選設定檔（`genders.php`、`countries.php`、`consent-age*.php`、`email-policy.php`、 `identity-providers.php`、`plugins.php`、`skins.php`、`brand.php`、`autoupdate.php`、`passwords.php`、`assets.php`） **不在時用內建預設值**，不會報錯；`config/app.php`（含資料庫連線）和 `installed.php` 仍是必需的。

## 站點本地修改：`config/NomenModification.php`

不想為一點小改動寫外掛時，把程式碼寫在這個檔案裡。它在外掛載入完之後執行，可以直接用 `Nomen\Src\Hooks::add()`、`Nomen\Src\Nav::add()`，鉤子和導覽的用法與外掛裡一樣。 升級不會覆蓋它（和其他 `config/*.php` 一樣保留站點版本）。

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

導覽項目在核心導覽之前登記，和核心同名的會被核心接管；要改核心導覽項目的文案 / 可見性，用 `nav.items` 鉤子。這個檔案在請求早期執行，別在裡面放輸出、重活或依賴登入態的邏輯。

## 上傳資源外域

頭像、應用與登入圖示、帳號復原附件預設走本站的 `/assets/...`。如果想讓瀏覽器從另一個網域取這些檔案，在 `config/assets.php` 裡設定外域：

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` 只換網域，保留 `/assets/<類型>/...` 路徑；`types` 按類型整段替換前綴（不寫就用 `base_url`）。 Nomen 只改輸出的連結，**檔案仍然保存在本站**：需要你自己把 `public/assets/` 下對應的目錄鏡像、反向代理或同步到那個網域，新上傳的檔案也一樣，否則會 404。 建議外域用 HTTPS：預設 CSP 的 `img-src` 只放行 `https:`，切到 enforce 後 http 外域會被瀏覽器攔下。 頭像裡已經是 `http(s)://` 的外鏈原樣保留，不套外域。外掛可以用 `asset.*` 鉤子改寫，詳見鉤子參考。

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 位隨機>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<密碼>
# SQLite 用這一行，driver 寫 sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<密碼>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` 是 CRLF 也沒關係**（解析時會 trim），但值裡不要帶引號以外的空格。

## installed.php

安裝程式寫的，長這樣：

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 位隨機>',
    'secret' => '<隨機>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

幾個容易忽略的鍵：

| 鍵 | 說明 |
| --- | --- |
| `app.base_url` | canonical、OAuth `redirect_uri`、郵件連結全用它，**改網域必須改這裡** |
| `app.pretty_urls` | `false` 走 `index.php?page=`，沒設偽靜態就設它 |
| `app.features` | `guardians` / `country` 兩個可選功能，預設關 |
| `pepper` | 參與密碼雜湊，**有使用者之後絕不能改** |
| `redis.db` | 同一個 Redis 上跑多個程式時，每個站分配不同的庫 |

## config/\*.php

每個檔案一頁的逐項說明在 [設定參考](config/index.nomen)。這裡只說怎麼改：

```php
// config/brand.php：改預設值
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

改這裡的字面值只影響「前兩層都沒有」的情況。已經在後台設定過的值不會回頭覆蓋。

## 後台設定

後台 →「設定」頁，寫進 `site_settings`：

| 鍵 | 說明 |
| --- | --- |
| `security.login_2fa` | 站點範圍的兩步驟驗證策略 |
| `cache.backend` | 快取後端 |
| `api.nomen_api` | 站點 API 總開關 |
| `homepage.*` | 首頁模式、標題、按鈕、連結 |
| `login.method_*` | 五種登入方式的開關 |
| `security.2fa_method_*` | 兩步驟驗證方式的開關（`oauth_<slug>` 對應第三方提供方） |

後台改動**立刻生效**（下一次請求就讀庫），不用 reload PHP。

## 改完什麼時候生效

| 改了什麼 | 生效方式 |
| --- | --- |
| `.env` / `config/*.php` | 下一次請求。開了 opcache 且關時間戳校驗的要 reload PHP-FPM |
| 後台設定 | 下次請求 |
| 前端 `frontend/` | 重新建置（`npm run build`）；從發布包部署的不用管 |
| 皮膚 / 外掛 | 下次請求 |
| nginx | `nginx -t` 過了再 `reload` |

## 驗證設定生效

```bash
# 本站實際在跑的版本
curl -s https://your-site.example/api/version

# 官方發布源（official 外掛，只官方站有）
curl -s https://nomenid.org/official-api/releases/latest

# 版本頁會顯示站點名、皮膚、語言
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

配錯導致站點起不來時，把 `APP_DEBUG=1` 暫時打開（**驗完立刻關**），能看到具體哪個檔案哪一行。

## 坑

- **改了 `config/app.php` 卻沒生效**：`.env` 或 `installed.php` 裡有同名鍵，優先順序更高。
- **換網域只改了 nginx**：`base_url` 沒改，登入回呼、郵件連結全是舊網域。
- **用 `config('app.pepper')` 取不到**：設定檔是整份 `require` 進來的，取鍵用 `$config['pepper']`。
- **`installed.php` 被升級包覆蓋**：等於重新裝一遍，庫連不上、pepper 也變了。

## 檢查清單

- [ ] `.env` 和 `installed.php` 都在備份裡
- [ ] `base_url` 和實際地址一致（含 https）
- [ ] `APP_PEPPER` 記在安全的地方
- [ ] `APP_DEBUG` 正式環境是關的
- [ ] 改完設定用 `/api/version` 驗過
