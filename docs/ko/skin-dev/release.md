<h1>스킨 배포하기</h1>

스킨은 독립된 프로젝트입니다. 자체 저장소, 자체 버전 번호, 자체 라이선스를 가지며 코어의 배포 주기와 무관합니다.

## 버전 번호

`major.minor.patch` 형식으로 `skin.json`의 `version`에 적습니다:

| 자리 | 언제 바꾸나 |
| --- | --- |
| `patch` | 색상 변경, 레이아웃 수정, 문구 교체 |
| `minor` | 무언가 추가: 새 템플릿 오버라이드, 새 설정 항목, 새 파셜 |
| `major` | 레이아웃 구조가 바뀌었거나 이전 버전 코어의 특정 레이아웃을 더 이상 지원하지 않음 |

## 매니페스트

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description`는 **영어 원문**입니다. 렌더링할 때 `t()`를 거치며, 번역문은 `i18n/<언어>.json`에 넣습니다.
- `license`는 SPDX 식별자로 쓰고, 디렉터리의 `LICENSE` 전문과 일치해야 합니다.
- `slug`는 곧 디렉터리 이름입니다. 매니페스트에 쓸 필요가 없습니다.

## 활성화 규칙

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default`는 사이트 기본 스킨이며, `DEFAULT_SKIN` 환경 변수가 우선합니다.
- `enabled`는 허용 목록이고, 사용자 설정 페이지에는 이것만 표시됩니다. 이 키를 아예 쓰지 않으면 제한이 없습니다.
- **`default`가 존재하지 않는 스킨을 가리키면 목록에서 첫 번째 사용 가능한 스킨으로 자동 폴백합니다**. 사이트가 하얀 화면이 되지는 않습니다.
- 사용자 자신의 선택이 우선합니다: 계정 설정 → cookie → 사이트 기본값. 따라서 관리자가 기본 스킨을 바꿔도 기존 사용자는 자신이 고른 스킨을 계속 봅니다.

## 설치

Release에서 zip을 받아 사이트의 `skins/`에 압축을 풀고 `skins/example/skin.json`이 있는지 확인합니다. 그런 다음 `example`을 `enabled`에 적습니다.

CSS / JS는 스킨 자체의 `assets/`에 두면 코어가 `/skin-assets/example/`에서 제공하므로 `public/`에 복사할 필요가 없습니다. 레이아웃에서는 `Skins::assetUrl($self, 'file.css')`로 주소를 생성합니다.

## 배포 전

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

그런 다음 이 목록을 직접 하나씩 확인합니다:

- [ ] 홈페이지 (세 모드 각각 한 번씩)
- [ ] `/login` `/register` (폼이 제출 가능한지)
- [ ] `/special/version` `/special/lang`
- [ ] 로그인 후 `/dashboard` `/settings` (`app` 레이아웃)
- [ ] `/admin` (`admin-app` 레이아웃)
- [ ] 라이트 / 다크 각각 한 번씩 확인
- [ ] 아랍어로 RTL 한 번 확인
- [ ] 휴대폰 너비로 한 번 확인

## 커밋과 배포

```bash
git tag v1.0.0
git push origin main --tags
```

Release 설명에는 **눈에 보이는 변화**를 분명히 적습니다(「로그인 페이지를 좌우 2단으로 바꾸고, 좁은 화면에서는 세로로 쌓이게 함」). 커밋 제목을 쓰지 마세요. 스킨에 별도의 다운로드 사이트는 필요 없고, `git clone`이 곧 설치 방법입니다.

## 코어 패키지에 포함

공식 스킨 중 현재 `nomen-2026`만 배포 패키지에 포함됩니다 (`nomen-ssr`은 2026-11-25부터 수동 설치로 변경). 타사 스킨을 패키지에 넣으려면 코어의 `code-scripts/build-dist.php`에 있는 `$bundledSkins`를 수정하고, 「모든 새 사이트에 그 스킨이 딸려 온다」는 점을 받아들여야 합니다. 일반적으로 권장하지 않습니다 — 스킨은 외형 선택이므로, 관리자가 직접 clone하는 편이 더 적절합니다.

## 코어 업그레이드 후 재확인

코어에 새 레이아웃 변수, 새 훅, 새 템플릿이 추가되면 스킨도 따라 수정해야 할 수 있습니다. 업그레이드 후 위 목록을 다시 실행하고, 특히 다음을 확인하세요:

- 페이지 상단의 meta가 아직 있는지 (`layout.head` 훅이 변경되지 않았는지)
- 플러그인 페이지가 계속 정상적으로 표시되는지 (플러그인 템플릿의 검색 체인이 바뀌었는지)
- 관리자 페이지에 계속 들어갈 수 있는지 (`admin-app` 레이아웃의 에셋 경로)

**스킨이 망가지면 보통 아주 요란하게 드러납니다** (사이트 전체가 500이 되거나 스타일이 전부 사라짐). 그래서 코어를 업그레이드할 때는 공식 스킨도 함께 테스트해야 합니다.
