<h1>家庭與監護</h1>

為未成年帳號設計的功能：一個家庭群組、若干監護人、被監護的帳號。**預設關閉**，要使用需先在 `config/installed.php` 的 `app.features` 開啟 `guardians`（或 `FEATURE_GUARDIANS=1`）。

## 開啟之後多了什麼

| 能力 | 說明 |
| --- | --- |
| 同意年齡判定 | 註冊時依國家判斷是否未成年（`config/consent-age.php`） |
| 家長同意 | 未成年帳號必須有已驗證信箱，或經家長確認（`consent_at`） |
| 家長信箱 | 家長的地址可以代孩子接收確認信 |
| 家庭頁 | `/family`，管理成員、邀請、解除關係 |

年齡表依國家區分，未列出的國家使用 `default`（16）。數值屬產品策略，法規依據寫在 `config/consent-age-sources.php`。

## 資料

```
family_groups    家庭组（有 unid）
family_members   成员：谁是谁的监护人、邀请状态、关系是否已解除
```

一個未成年帳號屬於一個家庭群組；一個監護人可以在多個群組中。**解除關係不是刪除資料列**，而是標記時間，留下稽核痕跡。

## 頁面與介面

| 路徑 | 作用 |
| --- | --- |
| `/family` | 家庭頁：成員列表、待處理的邀請 |
| `POST /family/invite-parent` | 邀請家長 |
| `POST /family/accept` | 接受邀請 |
| `POST /family/guardian/add` | 新增監護人 |
| `POST /family/child/create` | 建立孩子帳號 |
| `POST /family/child/profile` | 家長修改孩子的性別 / 出生日期 |
| `POST /family/claim`、`/claim/send` | 認領（把孩子帳號綁定到目前家庭） |
| `POST /family/leave` | 退出家庭群組 |
| `POST /family/release` | 解除監護關係 |
| `POST /family/child/reset`、`/reset/send` | 重設孩子的密碼 |
| `GET /family/child/status` | 孩子帳號狀態 |

## 與驗證閘的關係

登入後的「信箱驗證閘」會放行兩種情況：

1. `users.email_verified = 1`（自己的信箱驗證過）；
1. `FamilyHelper::guardianConfirmed($userId)` 為真（家長確認過）。

所以孩子帳號可以完全沒有信箱，靠家長那條路徑進入正常使用。**這也表示經家長確認的帳號可以略過信箱驗證** ——這是有意的，否則未成年的孩子無法使用。

## 在插件中判斷監護關係

別自己寫 SQL：

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper` 中還有 `childMembership()`、`guardianConfirmed()`、`createUnclaimedGroup()`。

## 常見坑

- **功能開關只決定開不開，不改變判定結果**：開啟之後同意年齡仍按 `consent-age.php` 計算， 不會因為開啟功能而放寬。
- **孩子帳號「沒有信箱」是正常狀態**：別在插件中假設每個帳號都有信箱。
- **家長信箱與家長帳號不是一回事**：家長可能沒有帳號，只是一個收信地址。
- **解除監護會立即生效**：解除之後孩子帳號又回到「必須自己驗證信箱」的狀態，可能會被導向啟用頁。
- **同意年齡表需要維護**：法規變了要跟著改，改完要重新啟動（PHP 會重新讀取設定檔）。

## 檢查清單

- [ ] `features.guardians` 已開啟
- [ ] `consent-age.php` 中有目標國家的年齡
- [ ] 家長能收到邀請郵件（SMTP 可用）
- [ ] 孩子帳號能被家長確認，之後能正常使用
- [ ] 解除監護後行為符合預期
