# 설정 참조

설정 파일마다 한 페이지씩입니다. 설정을 읽을 때의 우선순위는 **`.env` → `config/installed.php` → 파일의 리터럴 값**입니다. 표의 «기본값»은 마지막 단계를 뜻합니다. «환경 변수» 열에 값이 있으면 `.env`로 덮어쓸 수 있다는 뜻입니다.

| 파일 | 설정 항목 |
|---|---|
| [activity.php](activity.md) | 3 |
| [app.php](app.md) | 59 |
| [assets.php](assets.md) | 2 |
| [autoupdate.php](autoupdate.md) | 25 |
| [brand.php](brand.md) | 18 |
| [consent-age.php](consent-age.md) | 46 |
| [csp.php](csp.md) | 2 |
| [email-policy.php](email-policy.md) | 11 |
| [email.php](email.md) | 7 |
| [identity-providers.php](identity-providers.md) | 56 |
| [nomencode.php](nomencode.md) | 9 |
| [passwords.php](passwords.md) | 3 |
| [permissions.php](permissions.md) | 17 |
| [plugins.php](plugins.md) | 1 |
| [profile.php](profile.md) | 2 |
| [recovery.php](recovery.md) | 3 |
| [report.php](report.md) | 1 |
| [skins.php](skins.md) | 2 |
| [sudo.php](sudo.md) | 4 |
| [time.php](time.md) | 4 |

데이터 계열 파일(`countries.php` / `genders.php` / `consent-age-sources.php`)은 목록 상수이지 조정 항목이 아닙니다. `config/`에서 직접 확인하세요. `home-nomenid.php`는 공식 사이트 전용이며 릴리스 패키지에 들어가지 않습니다.
