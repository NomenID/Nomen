<h1>공식 플러그인</h1>

릴리스 패키지에 포함되는 것은 여섯 개입니다: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` 그리고 `api-code`. 나머지 두 개(`quick-central-login`, `site-notice`)는 패키지에 없으니 필요하면 직접 설치하세요.

각 플러그인은 **독립된 저장소, Apache-2.0**이며 코어의 릴리스 주기와 무관합니다. 활성화 방법은 모두 같습니다: 디렉터리를 `plugins/`에 넣고, 이름을 `config/plugins.php`의 `enabled`에 적으면 됩니다.

| 플러그인 | 기본 활성화 | 하는 일 | 추가로 필요한 것 |
| --- | --- | --- | --- |
| [pages](pages.nomen) | 예 | 사이트 내 문서: 사이트 안에 Markdown 페이지 작성 | 없음 |
| [open-platform](open-platform.nomen) | 예 | 개발자 포털: 다른 사람이 스스로 OAuth 앱을 만들게 함 | 없음 |
| [geoip](geoip.nomen) | 예 | IP로 국가 / 위치 조회 | **geoip2와 mmdb를 직접 설치해야 함** |
| [totp-qr](totp-qr.nomen) | 예 | 브라우저에서 2단계 인증 QR 코드를 그림 | 없음 |
| [search](search.nomen) | **아니요** | 사이트 내 검색 | 선택적 외부 엔진 |
| [api-code](../api-code.nomen) | **아니요** | 식별자 바인딩 + HTTP 엔드포인트로 인증 코드 로그인 | 코드를 보낼 수 있는 HTTP 엔드포인트 |
| [quick-central-login](quick-central-login.nomen) | 패키지에 없음 | 퍼스트파티 앱의 동의 없이 로그인 | 코어 ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | 패키지에 없음 | 로그인 페이지의 안내 바 | 코어 ≥ 1.5.0 |

## 패키지에 없는 것 설치하기

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

그다음 `enabled`에 적고 실행합니다:

```bash
php bin/nomen plugins list      # «활성»인지 확인(«활성이지만 로드 실패»가 아닌지)
```

## 일반적인 문제 해결 3단계

1. `php bin/nomen plugins list` — 로드되었는지, 어떤 조건 때문에 건너뛰었는지(버전 / PHP 확장).
1. `error_log`를 확인하세요. 플러그인 로드 실패 시 이유가 한 줄 기록됩니다.
1. 플러그인의 페이지를 확인하세요: 매니페스트의 `mounts` 경로, `specialPages` 슬러그.

건너뛰는 가장 흔한 이유는 `requires.Nomen`을 충족하지 않아서입니다. 코어 업그레이드 후 플러그인이 갑자기 «반응이 없으면» 먼저 이것을 확인하세요.
