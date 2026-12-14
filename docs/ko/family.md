<h1>가족과 후견</h1>

미성년자 계정을 위해 설계되었습니다: 하나의 가족 그룹, 여러 명의 후견인, 후견 대상 계정. **기본적으로 꺼져 있습니다**. 사용하려면 먼저 `config/installed.php`의 `app.features`에서 `guardians`를 켜세요(또는 `FEATURE_GUARDIANS=1`).

## 켜면 무엇이 추가되나

| 기능 | 설명 |
| --- | --- |
| 동의 연령 판정 | 가입 시 국가에 따라 미성년 여부를 판정합니다(`config/consent-age.php`) |
| 보호자 동의 | 미성년 계정은 인증된 이메일을 갖거나 보호자의 확인을 받아야 합니다(`consent_at`) |
| 보호자 이메일 | 보호자의 주소가 자녀 대신 확인 메일을 받을 수 있습니다 |
| 가족 페이지 | `/family`, 구성원·초대·관계 해제를 관리합니다 |

연령표는 국가별로 있으며, 목록에 없는 국가는 `default`(16)를 사용합니다. 값은 제품 정책이며, 법적 근거는 `config/consent-age-sources.php`에 적혀 있습니다.

## 데이터

```
family_groups    家庭组（有 unid）
family_members   成员：谁是谁的监护人、邀请状态、关系是否已解除
```

미성년 계정은 하나의 가족 그룹에 속합니다. 후견인은 여러 그룹에 있을 수 있습니다. **관계 해제는 행을 삭제하는 것이 아니라** 시각을 기록해 감사 흔적을 남깁니다.

## 페이지와 인터페이스

| 경로 | 역할 |
| --- | --- |
| `/family` | 가족 페이지: 구성원 목록, 대기 중인 초대 |
| `POST /family/invite-parent` | 보호자 초대 |
| `POST /family/accept` | 초대 수락 |
| `POST /family/guardian/add` | 후견인 추가 |
| `POST /family/child/create` | 자녀 계정 만들기 |
| `POST /family/child/profile` | 보호자가 자녀의 성별 / 생년월일 변경 |
| `POST /family/claim`、`/claim/send` | 인계(자녀 계정을 현재 가족에 연결) |
| `POST /family/leave` | 가족 그룹 탈퇴 |
| `POST /family/release` | 후견 관계 해제 |
| `POST /family/child/reset`、`/reset/send` | 자녀 비밀번호 재설정 |
| `GET /family/child/status` | 자녀 계정 상태 |

## 검증 게이트와의 관계

로그인 후의 «이메일 검증 게이트»는 두 가지 경우를 통과시킵니다:

1. `users.email_verified = 1`(본인 이메일이 검증됨);
1. `FamilyHelper::guardianConfirmed($userId)`가 참(보호자가 확인함).

따라서 자녀 계정은 이메일이 전혀 없어도 보호자 경로를 통해 정상 사용에 도달할 수 있습니다. **이는 보호자가 확인한 계정이 이메일 검증을 건너뛸 수 있다는 뜻이기도 합니다** ——이것은 의도적입니다. 그렇지 않으면 미성년 자녀가 서비스를 사용할 수 없기 때문입니다.

## 플러그인에서 후견 관계 판별

자체 SQL을 작성하지 마세요:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper`에는 `childMembership()`, `guardianConfirmed()`, `createUnclaimedGroup()`도 있습니다.

## 함정

- **기능 스위치는 켜고 끄는 것만 결정하며 판정 결과를 바꾸지 않습니다**: 켠 뒤에도 동의 연령은 여전히 `consent-age.php`에 따라 계산되며, 기능을 켰다고 해서 완화되지 않습니다.
- **자녀 계정에 «이메일이 없음»은 정상 상태입니다**: 플러그인에서 모든 계정에 이메일이 있다고 가정하지 마세요.
- **보호자 이메일과 보호자 계정은 다른 것입니다**: 보호자는 계정이 없고 단지 수신 주소일 수 있습니다.
- **후견 해제는 즉시 적용됩니다**: 해제 후 자녀 계정은 «자신이 이메일을 검증해야 함» 상태로 돌아가며 활성화 페이지로 이동될 수 있습니다.
- **동의 연령표는 유지 관리가 필요합니다**: 법규가 바뀌면 따라 수정하고, 수정 후에는 재시작합니다(PHP가 설정 파일을 다시 읽습니다).

## 체크리스트

- [ ] `features.guardians`가 켜져 있음
- [ ] `consent-age.php`에 대상 국가의 연령이 있음
- [ ] 보호자가 초대 메일을 받을 수 있음(SMTP 사용 가능)
- [ ] 보호자가 자녀 계정을 확인할 수 있고, 이후 정상적으로 사용됨
- [ ] 후견 해제 후 동작이 예상대로임
