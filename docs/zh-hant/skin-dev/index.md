<h1>寫一個皮膚</h1>

皮膚決定站點長什麼樣子，不碰路由、不碰資料。一個皮膚是一個目錄 `skins/<slug>/`，裡面有 `skin.json`。

這篇從骨架開始。後面幾篇分別講佈局、模板覆蓋、靜態資源和發佈。

## 一、取得骨架

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

骨架裡三個佈局都在，頁腳片段和兩份詞條也在：

```
example/
├── skin.json
├── layouts/
│   ├── default.php     普通页面（首页、登录、文档、特殊页）
│   ├── app.php         登录后的应用区（Vue 单页外壳）
│   └── admin-app.php   后台（Vue 单页外壳）
├── partials/footer.php
├── i18n/               25 份词条
└── LICENSE
```

啟用：

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

想讓它成為新站點的預設外觀，把 `default` 也改成 `example`。使用者的個人選擇存在 `users.skin`， 未登入訪客用 `default`。

## 二、三個佈局都得有

| 佈局 | 誰用 |
| --- | --- |
| `default` | 所有「直出」頁面：首頁、登入、註冊、文件、特殊頁、外掛頁面 |
| `app` | 登入後的應用區（儀表板、設定、訊息），內容是 Vue 單頁的掛載點 |
| `admin-app` | 後台，同樣是 Vue 單頁 |

**缺一個不會回退到核心**（核心沒有佈局），只會回退到**預設皮膚**的同名佈局。如果這個皮膚自己就是預設皮膚， 那個頁面直接 500。所以三個都寫，哪怕 `app` / `admin-app` 只是照抄骨架。

## 三、皮膚能碰什麼

| 能做 | 不能做 |
| --- | --- |
| 改佈局、改配色、改排版 | 改路由、改 POST 處理邏輯 |
| 覆蓋任意核心模板 | 繞過 CSRF |
| 覆蓋外掛模板，讓外掛跟著站點外觀 | 假設外掛一定裝了 |
| 加自己的 CSS / JS | 把業務資料寫進模板裡算 |

皮膚模板是直接 `require` 的 PHP，**等於站點程式碼權限**。裝第三方皮膚跟裝第三方外掛一樣要謹慎。

## 四、第一次改動

改 `layouts/default.php` 裡 `<header>` 那段就能看到效果，儲存重新整理即可，不用清快取。

配色從 CSS 變數下手，別一處一處改顏色：

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

變數名以核心 `public/css/style.css` 裡的為準（`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary` 等，完整列表見 [靜態資源](assets.nomen)）。**別改核心 CSS 檔案**，那是所有皮膚共用的。

## 五、驗證

- 首頁、`/login`、`/register`、`/w/*`（裝了 Pages 才有）、`/special/version` 各打開一次。
- 登入後進 `/dashboard`、`/settings`——走的是 `app` 佈局。
- 進 `/admin`——走的是 `admin-app` 佈局。
- 手機上打開一次，導覽和表格最容易壞。
- 切到阿拉伯語一次，看 RTL 有沒有鏡像錯。

## 六、開工前先看這三篇

| 想看什麼 | 去哪 |
| --- | --- |
| 佈局裡該調哪些鉤子、有哪些變數 | [佈局](layouts.nomen) |
| 覆蓋模板的查找順序 | [模板覆蓋](templates.nomen) |
| CSS / JS 放哪、資源位址怎麼生成 | [靜態資源](assets.nomen) |
| 發佈和啟用的規則 | [發佈](release.nomen) |
