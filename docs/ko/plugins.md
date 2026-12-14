<h1>플러그인</h1>

플러그인은 `plugins/<slug>/` 디렉터리와 `plugin.json` 한 개로 구성됩니다. 플러그인을 설치해도 코어 코드는 바뀌지 않습니다. 디렉터리를 `plugins/`에 넣고, 이름을 `config/plugins.php`의 `enabled`에 적습니다.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## 상태 3가지

| 상태 | 의미 |
| --- | --- |
| 활성화됨 | 정상적으로 로드됨 |
| 비활성화됨 | `plugins/`에는 있지만 `enabled`에는 없음 |
| 활성화됐지만 로드 실패 | `enabled`에는 있지만 건너뛰어짐. 위 줄에 이유가 있음(버전 미충족 / PHP 확장 누락 / 클래스를 호출할 수 없음) |

로드에 실패해도** 사이트에 오류가 발생하지 않습니다**. `error_log`에 한 줄만 기록됩니다. 플러그인이「갑자기 반응이 없을 때」는 먼저 이 상태를 확인하세요.

## 함께 제공되는 것과 별도

- 함께 제공되는 6개: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`(`search`와 `api-code`는 설치 후 기본적으로 꺼져 있음).
- 함께 제공되지 않음: `quick-central-login`, `site-notice`는 스스로 clone.
- 각각 독립된 저장소이며, Apache-2.0, 코어 버전 주기와 무관합니다.

목록은 [공식 플러그인](plugins/index.nomen)을 참고하세요.

## 코어는 범용을 유지

Nomen 코어에는 모든 사이트가 쓰는 것만 넣습니다. 특정 사이트만의 흐름, 페이지, 로그인 방식, 검증 구성 요소는 코어를 고치는 대신 플러그인으로 만들어야 합니다. 그렇지 않으면 그 사이트는 업그레이드할 때마다 포크를 관리해야 합니다. 퍼스트파티 사이트도 이 규칙을 따릅니다. 코어는 업스트림 의존성이며, 사이트 맞춤 설정은 `plugins/`에 둡니다. 로그인 / 회원가입 / 2차 인증 페이지의 프런트엔드 확장 지점은 [프런트엔드 슬롯](plugin-dev/ui-slots.nomen)을 참고하세요.

## 설정 파일 위치

플러그인 설정은 `config/plugins/<slug>.json`에 있으며, 플러그인 디렉터리에 있지 않습니다. 플러그인을 업그레이드해도 사이트 관리자의 설정은 덮어쓰지 않습니다.

```json
{"base_path": "/w"}
```

읽을 때 기본값 위에 병합되며, 파일이 없으면 기본값을 사용합니다. 관리자 페이지의「액세스 포인트」에서 경로를 바꿀 때 쓰는 파일이 바로 이것입니다.

## 스스로 작성

스켈레톤에서 시작합니다: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| 주제 | 문서 |
| --- | --- |
| 디렉터리, 매니페스트, 첫 변경 | [플러그인 작성](plugin-dev/index.nomen) |
| 매니페스트의 각 필드 | [매니페스트 필드](plugin-dev/manifest.nomen) |
| 훅 | [훅](plugin-dev/hooks.nomen) |
| 페이지와 라우트 | [페이지와 라우트](plugin-dev/pages-and-routes.nomen) |
| 관리자 페이지 | [관리자 페이지](plugin-dev/admin-pages.nomen) |
| 템플릿과 리소스 | [템플릿과 리소스](plugin-dev/templates-and-assets.nomen) |
| 테이블과 명령 | [마이그레이션과 명령](plugin-dev/migrations.nomen) |
| 사이트 API | [사이트 API](plugin-dev/api.nomen) |
| 다국어 | [다국어](plugin-dev/i18n.nomen) |
| 릴리스 | [플러그인 공개](plugin-dev/release.nomen) |

훅 전체 목록은 [훅 레퍼런스](hooks/index.nomen)에 있습니다(거기는 생성된 문서라서, 코드에서 훅을 지웠는데 문서가 따라가지 못하면 CI가 오류를 냅니다).

## 하지 말아야 할 일

- **코어 테이블에 ALTER를 쓰지 마세요**. 코어 테이블 구조는 플러그인 API가 아니며 업그레이드할 때 바뀝니다.
- **`vendor/`를 플러그인 디렉터리에 넣지 마세요**. 의존성은 프로젝트 루트에 설치합니다.
- **키나 토큰을 활동 로그나 알림 본문에 적지 마세요**.
- **플러그인은 전체 권한 PHP로 실행됩니다**. 신뢰할 수 있는 것만 설치하세요.
