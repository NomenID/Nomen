<h1>공식 스킨</h1>

모두 Apache-2.0 라이선스의 독립 저장소입니다. `nomen-2026`는 패키지에 포함되어 배포되고, `nomen-ssr`은 2026-11-25부터 수동 설치로 변경되었습니다:

| 스킨 | 역할 | 설치 |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | 기본 스킨: 별이 빛나는 배경, 카드형 인증 페이지 | 패키지에 포함 |
| [nomen-ssr](nomen-ssr.nomen) | 경량: 별 배경 없음, 순수 PHP 출력, 좁은 단 읽기 | 수동 설치 |

`nomen-ssr` 설치: `skins/nomen-ssr/`에 clone한 다음, `nomen-ssr`을 `config/skins.php`의 `enabled`에 추가하세요.

## 활성화 및 전환

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: 로그인하지 않은 방문자에게 표시되는 스킨이며, `DEFAULT_SKIN` 환경 변수가 우선합니다.
- `enabled`: 사용자가 설정 페이지에서 고를 수 있는 스킨입니다. 키 전체를 쓰지 않으면 제한이 없습니다.
- `default`가 존재하지 않는 스킨을 가리키면 목록에서 첫 번째로 사용 가능한 스킨으로 자동 전환됩니다.

사용자의 선택이 사이트 기본값보다 우선합니다: 계정 설정 → 쿠키 `nomen_skin` → 사이트 기본값. 따라서 기본 스킨을 바꿔도**기존 사용자에게는 영향을 주지 않습니다**。

## 공통 구조

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

모든 스타일은 코어의 `public/css/style.css`를 재사용하며, 스킨 자체는 CSS 파일을 갖지 않습니다 — 색상 변경은 CSS 변수로 하지 스타일시트를 덮어써서 하지 않습니다.

## 직접 만들기

[스킨 작성](../skin-dev/index.nomen) 및 스켈레톤 저장소 [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)를 참고하세요.
