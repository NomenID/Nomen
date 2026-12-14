<h1>權限模型</h1>

Nomen 裡「誰能做什麼」是一套**群組 + 能力**體系，判定只問能力，不問角色。搞混了很容易以為「登入就能看」或者「管理員頁面外掛也能隨便碰」。

三個參考系統各取一點：能力判定學 WordPress（`current_user_can`），群組疊加學 MediaWiki（`$wgGroupPermissions`），外掛宣告學 Flarum（擴充自己註冊 ability）。

## 三層結構

| 層 | 存在哪 | 誰改 |
| --- | --- | --- |
| 能力 ability | 程式碼裡註冊，如 `users.manage` | 核心與外掛 |
| 群組 group | `config/permissions.php` 宣告；後台規則覆蓋寫入 `group_rules` 表 | 站長 |
| 使用者的群組 | `user_groups` 表 | 後台使用者詳情頁 / CLI |

一個使用者可以同時在多個群組，能力取聯集。預設群組見 `config/permissions.php`：

- `*`：隱式群組，所有請求者（含未登入）。別把敏感能力放在這裡。
- `user`：隱式群組，已登入且狀態正常的帳號自動在內。
- `administrator`：管理員，預設 `*`（全部能力，包括外掛將來註冊的）。

`users.role` 還在，但只作相容快照：判定以群組為準，`role = 'admin'` 在沒跑遷移的舊資料庫上視同在 `administrator` 群組。`user:promote` / `user:demote`、後台「授予管理員」都會兩邊一起改。

## 判定

```php
Gate::can('users.manage');                  // 当前会话
Gate::can('pages.edit', $page);             // 带上下文，走插件注册的 checker
Gate::allows('logs.view');                  // 模板友好别名
Gate::userCan($userId, 'logs.view');        // 指定用户（OAuth 令牌、CLI、后台）
```

規則如下，按順序：

1. 使用者的所有群組取聯集；**任一組明確 deny 該能力就拒絕**，否則任一組 allow 就通過。
1. 沒有任何群組提到這個能力 → 預設拒絕。
1. 註冊了 checker 的能力，群組判定通過後還要過 checker（「這條記錄是不是我的」）。
1. `gate.check` 過濾鉤子最後再給外掛一票。

判定結果按請求快取、不進 session：**改群組或改規則，目前工作階段立刻生效**，不用重新登入。

## 路由中介軟體

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);                 // 登录就行
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);       // 旧写法，等价 can:admin.access
```

沒有中介軟體的路由是公開的，匿名可訪問。中介軟體名寫錯會 500，不會預設放行。

後台自己的介面按能力拆開了：使用者頁要 `users.manage`、日誌頁要 `logs.view`、設定頁要 `settings.manage`……外殼 `/admin` 只需要 `admin.access`。`administrator` 群組是 `*`，所以管理員看到的東西和以前一樣。

## 站點 API

`Api::action/list/meta/prop` 的第三個參數：

| access | 誰 |
| --- | --- |
| `public` | 匿名可讀 |
| `admin` | `admin.access`：管理員工作階段，或**管理員**的 OAuth Bearer 令牌 |
| 能力名，如 `users.manage` | 工作階段或令牌對應使用者擁有該能力 |

寫錯 access 名會 500，不會預設放行。

## OAuth / OIDC 的 scope

| scope | 給什麼 |
| --- | --- |
| `openid` | `sub`（應用程式層級編號） |
| `profile` | 暱稱、頭像 |
| `email` | 已驗證的電子郵件 |

**scope 是給應用程式看的，不是給使用者看的權限**，和這套能力體系是兩個正交維度。使用者確認頁上看到的就是這幾項；「使用者能不能改密碼」這類不歸 scope 管。

`sub` 按應用程式產生（`user_app_subjects`），所以同一個使用者在不同應用程式裡是不同的身分——應用程式之間無法用它串號。

## 外掛：宣告能力，別自己判管理員

外掛註冊自己的能力（`boot()` 裡呼叫）：

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',            // 词典键，后台网格里显示
    'description' => 'Create and edit documentation pages',
]);

// 带归属判定的能力：组授权通过后，还要过这个闭包
Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

「只能操作自己的內容」用現成的 `Permissions::owns()`，不用自己寫閉包。它按欄位比對資源作者，也能給有管理權的人放行：

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

第二個參數填了管理權能力名後，持有它的人編輯別人的內容也放行；不填就只認作者本人。`owns()` 既接受陣列也接受物件。

然後：

```php
Gate::can('pages.edit', $page)   // false：不是作者
```

後台「權限」頁會自動出現這一列，站長勾給哪個群組就哪個群組能用——**外掛不用改核心，也不用在後台加開關**。

外掛自己的資源仍然要自己校驗歸屬。`Gate` 給的是「能不能碰這類東西」，不是「這條是不是你的」——後者要嘛用 checker，要嘛在查詢裡 `WHERE user_id = :me`：

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    // 不是自己的：给 404 而不是 403，别让人试探出「这条存在」
    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**越權最常見的寫法**是先取 id 再刪，不校驗歸屬。上面這段的重點是 `$row['user_id'] !== $userId` 那一句。

## 預設角色

站長不用一格一格勾能力。`config/permissions.php` 的 `roles` 段把常用組合起個名（如 `moderator` = 管使用者 + 審復原 + 看日誌），後台「權限」頁選群組 + 選角色一鍵套用。

套用就是把角色的能力逐條寫成該群組的 allow 規則，**只加不刪**——套完還能單獨改某一條。它走和網格同一套校驗：隱式群組和 superadmin 群組不適用，受保護能力仍要 sudo 權限才能給。改角色定義只影響下次套用，不會回頭改已經套過的群組。

## 使用者能看到什麼

使用者在「設定 → 我能做什麼」看到自己按群組得到的能力清單，知道帳號在這站上能做什麼。帶歸屬判定的能力標成「僅限你自己的內容」，不展開判定細節；受保護能力不展示。

## 命令列

```bash
php bin/nomen group:list                       # 组、成员数、各组生效能力
php bin/nomen group:list alice                 # 某人在哪些组
php bin/nomen group:assign alice support       # 加进组
php bin/nomen group:remove alice support       # 移出组
php bin/nomen perms:list                       # 全部已注册能力
php bin/nomen group:assign alice administrator # 把自己锁在门外时的救命命令
```

後台網格允許把 `administrator` 群組改成什麼都不許——那是站長的自由。真的鎖死了用最後一條命令救。

## 家庭與未成年

開啟 `guardians` 功能後多一層**關係**，它不是能力：

- 未成年帳號屬於一個家庭群組，監護人能看孩子的部分資訊、能替孩子同意。
- 孩子帳號沒有自己的驗證電子郵件時，家長確認（`consent_at`）也算通過驗證閘。
- 這層關係存在 `family_members`，`FamilyHelper` 裡有現成的判斷函式。

外掛要做「只有監護人能看」的東西，用 `FamilyHelper`，別自己寫 SQL 判斷關係。

## 不是什麼

- **鉤子不是權限**。`run` 鉤子返回 `false` 能中斷後續回呼，但不能用來做「這個人能不能登入」的判定。
- **皮膚不是權限**。皮膚只決定長什麼樣，範本裡拿到的資料是控制器給的；皮膚能藏起一個按鈕，但藏不住介面。
- **隱藏選單不是權限**。`menu => false` 只是不進側欄，網址照樣能訪問；要攔就得加中介軟體或 `access`。
- **`users.role` 不是權限來源**。它是相容快照，判定看群組；兩邊不一致時以群組和 `role` 的聯集為準。

## 檢查清單

- [ ] 每個改資料的路由都有 `auth`（或更嚴）
- [ ] 每個 POST 都 `Csrf::verify()`
- [ ] 每次按 id 取資料都校驗了歸屬
- [ ] 管理介面用中介軟體（`can:xxx` / `admin`），不在函式裡手寫 `if (!isAdmin()) return 404;`
- [ ] 外掛的新功能註冊了能力，而不是讓站長自己去配
- [ ] 私有資源越權時返回 404，不是 403
