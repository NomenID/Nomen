<h1>데이터 모델</h1>

테이블은 30개이고 중심은 `users`입니다. 테이블 사이에는 **외래 키 제약이 없습니다**. 참조 관계는 애플리케이션 계층에서 관리합니다. 덕분에 사용자 삭제, DB 이전, 테스트 데이터 투입이 제약에 막히지 않지만, 그 대가로 고아 행(orphan row)은 직접 정리해야 합니다.

## 계정

```
users ─┬─ user_emails            一个账号多个邮箱，主邮箱标在这里
       ├─ user_devices           登录过的设备（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 凭据（公钥在库，私钥在用户设备）
       ├─ user_totp_secrets      两步验证密钥
       ├─ user_recovery_codes    一次性恢复码
       ├─ user_temp_keys         临时密钥
       ├─ user_groups            权限组归属（组定义在 config/permissions.php）
       ├─ pending_registrations  没点激活链接的注册（临时数据）
       └─ user_identities ─────── identity_providers   第三方身份绑定
```

권한에는 `group_rules` 테이블이 하나 더 있습니다. 관리 화면의 '권한' 페이지에서 기록하는 덮어쓰기 권한(그룹 × 능력 = 허용 / 거부)으로, 그룹 이름으로 `user_groups`와 연결되며 특정 사용자에게 붙지 않습니다.

자주 넘어지기 쉬운 몇 가지:

- `users.email`은 **이전 필드**이고, 여러 이메일의 실제 데이터는 `user_emails`에 있습니다. '검증된 이메일이 있는지' 판단할 때는 양쪽을 함께 봐야 합니다.
- `users.unid`는 26자리 ULID이며 **외부에는 이것만 노출합니다**. `users.id`는 여전히 자동 증가 기본 키이고, 플러그인과 훅은 항상 int를 봅니다.
- `email_verified`는 기본 이메일만 다룹니다. 자녀 계정에 자기 이메일이 없으면 보호자 확인으로 진행합니다(`FamilyHelper::guardianConfirmed()`).
- 기기는 '본 적 있으면 기록' 방식이지 화이트리스트가 아닙니다. `trusted_at`은 2단계 인증의 정책 판단에만 영향을 줍니다.

## 타사 ID와 sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects`는 OIDC의 핵심입니다. **`sub`는 앱별로 생성됩니다**. 같은 사용자도 앱이 다르면 sub가 다르므로, 앱 사이에서 sub로 계정을 연결할 수 없습니다. `users.id`를 연동 상대에게 보내지 마세요.

이메일이 검증된 타사 ID는 같은 이메일의 계정으로 자동 병합됩니다. 검증되지 않았거나 이메일을 주지 않았으면 새 계정을 만듭니다.

## 개방형 플랫폼

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

토큰 테이블에는 **평문이 없습니다**. 평문은 발급하는 그 한 번만 앱에 반환되고, 그 후 잃어버리면 다시 인가받는 수밖에 없습니다.

## 가족과 복구

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests`에는 일회용 복구 토큰(해시)과 증빙 자료 경로가 들어 있습니다. 신청서 검토가 통과되면 7일간 유효한 일회용 링크가 발송되고, 한 번 쓰면 무효가 됩니다.

## 사이트 운영

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items`와 `plugin_migrations`는 **없어져도 괜찮습니다**. 캐시를 비워도 업무에 영향이 없고, 마이그레이션 기록이 사라지면 다음 `plugins migrate`가 다시 실행됩니다(그래서 마이그레이션 스크립트는 반복 실행이 가능해야 하거나, 실행된 적이 없음을 확인해야 합니다).

## 반드시 백업해야 하는 것

| 테이블 | 잃으면 어떻게 되는가 |
| --- | --- |
| `users` / `user_emails` / `user_identities` | 계정이 전부 사라짐 |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | 사용자의 2단계 인증과 생체 인식이 모두 무효가 되고, 복구 절차만 남음 |
| `oauth_clients` | 모든 연동 상대가 즉시 무효가 됨 |
| `site_settings` | 관리 화면 설정이 `config/` 기본값으로 돌아감 |
| `activity_logs` / `notifications` | 기록은 사라지지만 업무에는 영향 없음 |

`cache_items` / `plugin_migrations`가 사라져도 거의 느낄 수 없습니다.

## UNID의 트레이드오프

기본 키는 여전히 자동 증가 int입니다. 기본 키를 바꾸면 관련된 모든 테이블, 플러그인 계약, 훅 매개변수를 건드려야 하므로 파괴력이 너무 큽니다. 그래서 `unid` 열을 따로 추가했습니다:

- 새로 설치한 사이트의 `schema.sql`에서는 `NOT NULL`이고, 삽입 코드가 명시적으로 생성합니다(`Unid::generate()`).
- 기존 사이트 업그레이드는 마이그레이션으로 **NULL 허용** 열을 추가하고, `php bin/nomen upgrade` 안의 `Unid::backfill()`이 배치로 채웁니다(배치당 500행).
- 관리 화면의 URL, 로그, CSV는 UNID를 사용합니다. 플러그인이 받는 것은 여전히 int입니다.

`unid`가 있는 테이블은 `users`, `activity_logs`, `account_recovery_requests`, `family_groups`입니다. 다른 테이블은 외부에 번호를 노출하지 않으므로 추가하지 않습니다.

## 두 가지 데이터베이스

`database/schema.sql`(MySQL/MariaDB)와 `database/schema.sqlite.sql`(SQLite)는 **병행 유지**되며, 마이그레이션 스크립트도 쌍으로 있습니다(`*.mysql.sql` / `*.sqlite.sql`).

SQL을 작성할 때는 양쪽의 차이에 주의하세요:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | 없음 |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + 애플리케이션 계층 검증 |

테이블 구조를 바꿀 때는 **두 파일 모두 수정**하고, 로컬에서 둘 다 한 번씩 돌려본 다음 인도하세요. CI는 SQLite만 실행하므로(`tests/run.php`) MySQL 문법 오류는 직접 로컬에서 검증해야 합니다.

## 쿼리

플러그인이 자신의 테이블을 조회할 때는 `Database::getInstance()`로 PDO를 얻어 사이트의 드라이버를 따릅니다:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

세 가지 규칙:

- **반드시 prepared statement를 사용**하고, 사용자 입력을 SQL에 직접 이어 붙이지 마세요.
- 루프 안에서 DB를 조회하지 마세요(한 번이 끝나기 전에 또 조회하는 방식). `IN (...)`으로 한 번에 가져오거나 캐시를 사용하세요.
- 큰 테이블의 페이지네이션은 `WHERE id < :last ORDER BY id DESC LIMIT n`을 쓰고, `LIMIT offset, n`은 쓰지 마세요. 뒤로 갈수록 점점 느려집니다.
