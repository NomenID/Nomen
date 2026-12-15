<h1>站點健康</h1>

後台的「站點健康」（`/admin/site-health`）把 PHP、擴充功能、資料庫、遷移、目錄權限、排程任務、郵件、 站點地址、快取、自動更新、Nomen 支援、Opcache、磁碟、密碼雜湊和外掛依賴收成一份清單。PHP 版本那一項同時檢查 PHP2Shell （CVE-2026-109618 / CVE-2026-109619），受影響時會給出升級或關站的提醒和參考連結。 「密碼雜湊」會實際算一次雜湊並驗證，順便統計還有多少帳號在老演算法上；主機沒有 Argon2 或記憶體不夠而自動降級到 bcrypt 時，它會給出提示。 每條結果分三檔：

| 狀態 | 含義 |
| --- | --- |
| `critical` | 已經影響使用，先處理這個 |
| `recommended` | 不影響開門，但建議改 |
| `good` | 正常 |

頁面可以隨時點「重新檢查」；概覽頁也有一張摘要卡。每條檢查預設收起，展開後能看到完整說明、 參考連結和「忽略這一項」。

## 忽略檢查項

被忽略的檢查不參與總體狀態，也不會出現在分組清單裡，只留在頁面底部的「已忽略的檢查」中，可以隨時恢復。 忽略規則存在 `site_settings` 的 `health.ignored`（JSON 陣列）。外掛被停用後，它的檢查項已經跑不到， 但仍會留在忽略清單裡，方便恢復。

忽略只停止提示，不會改變任何東西。PHP 版本、資料庫遷移這類檢查，忽略之後問題本身還在。

## 外掛加檢查項

用 `admin.site_health.tests` 過濾器追加，格式：

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可選：最多 6 條，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` 只能是小寫字母開頭的 `a-z0-9._-`，最長 64；`status` 不是三檔之一時按 `good` 處理。 `label` / `description` 直接給最終文案，外掛自己翻譯。`links` 會在展開後的條目裡顯示。

## 概覽頁卡片

概覽頁的「站點健康」「Redis」「外掛」「新聞」「活動」可以上下移動，順序按管理員儲存， 存在 `users.dashboard_order`；頂部數字統計固定在原地。外掛可以往新聞卡裡加條目：

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
