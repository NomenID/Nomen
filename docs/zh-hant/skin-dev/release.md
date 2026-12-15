<h1>發佈皮膚</h1>

皮膚是獨立專案：自己的倉庫、自己的版本號、自己的許可，跟核心發佈節奏無關。

## 版本號

`major.minor.patch`，寫在 `skin.json` 的 `version`：

| 位 | 什麼時候動 |
| --- | --- |
| `patch` | 改配色、修排版、換文案 |
| `minor` | 加東西：新的模板覆蓋、新的設定項、新的片段 |
| `major` | 佈局結構變了，或不再支援舊版核心的某個佈局 |

## 清單

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` 是**英文原句**，渲染時會過 `t()`，譯文放在 `i18n/<語言>.json`。
- `license` 寫 SPDX 標識，和目錄裡 `LICENSE` 的全文一致。
- `slug` 就是目錄名，不用寫進清單。

## 啟用規則

`config/skins.php`：

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` 是站點預設皮膚，`DEFAULT_SKIN` 環境變數優先。
- `enabled` 是允許使用的清單，使用者設定頁只列出這些。整個鍵不寫表示不限制。
- **`default` 指向一個不存在的皮膚時會自動落到清單裡第一個可用的**，站點不會白畫面。
- 使用者自己的選擇優先：帳號設定 → cookie → 站點預設。所以站長換預設皮膚，老使用者還是看自己選的那個。

## 安裝

從 Release 下載 zip，解壓到站點的 `skins/`，確認 `skins/example/skin.json` 存在；再把 `example` 寫進 `enabled`。

CSS / JS 放在皮膚自己的 `assets/`，核心會從 `/skin-assets/example/` 發出，不用拷到 `public/`。佈局裡用 `Skins::assetUrl($self, 'file.css')` 產生位址。

## 發佈前

```bash
# 1. 清單能讀
php bin/nomen doctor

# 2. 25 份詞條齊全
php docs-internal/i18n/extract.php --check

# 3. 語法
find skins/example -name '*.php' -exec php -l {} \;
```

然後按這份清單手動點一遍：

- [ ] 首頁（三種模式各一次）
- [ ] `/login` `/register`（表單能送出）
- [ ] `/special/version` `/special/lang`
- [ ] 登入後的 `/dashboard` `/settings`（`app` 佈局）
- [ ] `/admin`（`admin-app` 佈局）
- [ ] 淺色 / 深色各看一遍
- [ ] 阿拉伯語看一次 RTL
- [ ] 手機寬度看一次

## 提交與發佈

```bash
git tag v1.0.0
git push origin main --tags
```

Release 說明寫清楚**看得到的變化**（「登入頁改成左右兩欄，窄螢幕下堆疊」），不要寫 commit 標題。 皮膚不需要單獨的下載站，`git clone` 就是安裝方式。

## 隨核心套件散佈

官方皮膚裡目前只有 `nomen-2026` 隨發佈包發（`nomen-ssr` 從 2026-11-25 起改為手動安裝）。第三方皮膚要進包得改核心的 `code-scripts/build-dist.php` 的 `$bundledSkins`，並且接受「每個新站點都會帶上它」。一般建議不要——皮膚是外觀選擇， 讓站長自己 clone 更合適。

## 核心升級後要複查

核心加了新佈局變數、新鉤子、新模板時，皮膚可能要跟著改。升級後把上面的手動清單再跑一遍，重點看：

- 頁面頭部的 meta 還在不在（`layout.head` 鉤子有沒有被改動）
- 外掛頁面還能不能正常顯示（外掛模板的查找鏈變了沒）
- 後台還能不能進（`admin-app` 佈局的資源路徑）

**皮膚壞掉的表現通常很嚇人**（整站 500 或者樣式全丟），所以核心升級時官方皮膚要一起測。
