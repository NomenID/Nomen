<h1>Site Notice：登入頁提示條</h1>

在登入頁、註冊頁頁首下方掛一條提示。官方演示站用它說明「這個站的帳號只屬於本站，不是 CaelLabID」。

**不隨發布套件分發**。文案寫在程式碼裡，是給演示站用的；別的站要用就改文案或者自己寫一個。

## 裝上

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

要求核心 **≥ 1.5.0**。

## 它做什麼

掛 `auth.notice`：登入頁 / 註冊頁頁首下方輸出一段 HTML。有人已經寫過內容就不覆蓋（回傳原值）。

還登記了 `homepage.notice` 鉤子，但**核心目前不發這個事件**，等於休眠——首頁的提示是另一條路（後台「首頁」的設定項），別指望這個外掛在首頁顯示東西。

## 改文案

文案在 `src/Plugin.php` 裡，是一個 `t()` 鍵：

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

改它要同時改 `i18n/` 下 25 份詞條（鍵就是這句英文）。改完跑：

```bash
php docs-internal/i18n/extract.php --check
```

## 樣式

`assets/notice.css`，用站點變數取色，深淺色都跟得上。想換樣子改這個檔案；想讓不同頁面不同樣子，傳的 class 是 `site-notice` 和 `site-notice--plain`。

## 陷阱

- **別拿它做真正的公告系統**。它只在登入 / 註冊頁出現，沒有「關閉」按鈕，也不追蹤已讀。 要公告用 `auth.notice` 鉤子自己寫一個，或者後台首頁設定項。
- **外掛停用後提示立刻消失**，不需要清快取。
- **文案裡的網域**（`id.caellab.com`）是寫死的，站點換網域要改。

## 拿它當範本

想寫自己的提示外掛，這個外掛是最小的完整例子：一個鉤子 + 一個 CSS + 25 份詞條，沒有路由、沒有資料表。 複製它改文案比從骨架開始還快。
