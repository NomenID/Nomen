<h1>설정 개요</h1>

설정은 세 층으로 나뉘며, 우선순위가 높은 것부터 낮은 순서입니다:

```
.env  →  config/installed.php  →  config/*.php 안의 리터럴 값
```

`config/app.php` 같은 파일은 먼저 `.env`를 읽고, 없으면 `installed.php`를 읽으며, 둘 다 없을 때만 파일에 적힌 기본값을 사용합니다. 관리자 패널의 «설정» 페이지에서 바꾼 내용은 데이터베이스의 `site_settings` 테이블에 들어가며, 위의 세 층보다 **우선순위가 높습니다**(실행 시점의 오버라이드입니다).

## 세 위치가 각각 무엇을 관리하나

| 위치 | 누가 바꾸나 | git에 들어가나 |
| --- | --- | --- |
| `.env` | 운영 담당, 수동 | 안 들어감(`.gitignore`가 막음) |
| `config/installed.php` | 설치기가 생성, 이후 수동 수정 | 안 들어감(배포 시 제외) |
| `config/*.php` | 개발자 / 사이트 관리자가 기본값 수정 | 들어감 |
| `config/autoupdate.php` | 사이트 관리자가 업데이트 소스 / 백업 / 일정 설정 | 템플릿은 들어감; 사이트가 수정한 버전은 업그레이드 시 유지 |
| `config/passwords.php` | 비밀번호 해시 알고리즘 / 매개변수 / 업그레이드 정책 | 템플릿은 들어감; 사이트가 수정한 버전은 업그레이드 시 유지 |
| 관리자 패널의 «설정» | 사이트 관리자 | 데이터베이스에 들어감 |

**업그레이드 시 `config/installed.php`와 `.env`를 제외하세요**. 그렇지 않으면 다시 설치하는 것과 같습니다. `config/autoupdate.php`를 수정한 사이트도 그 파일을 제외하세요(자동 업데이트가 그 파일을 덮어쓰지 않습니다).

선택 설정 파일(`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`)은 **없으면 내장 기본값을 사용하며** 오류가 나지 않습니다. `config/app.php`(데이터베이스 연결 포함)와 `installed.php`는 여전히 필수입니다.

## 사이트 로컬 수정: `config/NomenModification.php`

작은 변경 때문에 플러그인을 쓰고 싶지 않다면 코드를 이 파일에 넣으세요. 플러그인이 로드된 뒤에 실행되며, `Nomen\Src\Hooks::add()`와 `Nomen\Src\Nav::add()`를 바로 사용할 수 있습니다 — 훅과 내비게이션은 플러그인에서와 똑같이 작동합니다. 업그레이드가 이 파일을 덮어쓰지 않습니다(다른 `config/*.php`처럼 사이트 버전이 유지됩니다).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

내비게이션 항목은 코어 내비게이션보다 먼저 등록됩니다. 코어 항목과 같은 이름의 항목은 코어가 가져갑니다. 코어 내비게이션 항목의 텍스트 / 표시 여부를 바꾸려면 `nav.items` 훅을 사용하세요. 이 파일은 요청 초반에 실행되므로 출력, 무거운 작업, 로그인 상태에 의존하는 로직을 넣지 마세요.

## 업로드 리소스 외부 도메인

아바타, 앱 및 로그인 아이콘, 계정 복구 첨부 파일은 기본적으로 이 사이트의 `/assets/...`를 사용합니다. 브라우저가 이 파일들을 다른 도메인에서 불러오게 하려면 `config/assets.php`에서 설정하세요:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url`은 도메인만 바꾸고 `/assets/<type>/...` 경로는 유지합니다. `types`는 특정 유형의 접두사 전체를 바꿉니다(지정하지 않으면 `base_url` 사용). Nomen은 출력 링크만 바꿉니다. **파일은 여전히 이 사이트에 남습니다**: `public/assets/` 아래의 해당 폴더들을 직접 그 도메인으로 미러링, 리버스 프록시 또는 동기화해야 하며, 새로 업로드한 파일도 마찬가지입니다. 그렇지 않으면 404가 납니다. 외부 도메인은 HTTPS를 권장합니다. 기본 CSP `img-src`는 `https:`만 허용하므로 enforce로 전환하면 http 도메인은 브라우저에서 차단됩니다. 아바타 값이 이미 `http(s)://` 링크이면 그대로 두며 외부 도메인을 적용하지 않습니다. 플러그인은 `asset.*` 훅으로 URL을 덮어쓸 수 있습니다. 훅 참고 문서를 보세요.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64자 임의 문자열>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<비밀번호>
# SQLite를 사용하려면 이 줄을 쓰고, driver는 sqlite로 하세요
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<비밀번호>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env`가 CRLF여도 괜찮습니다**(파싱할 때 trim됩니다). 다만 값에 따옴표 밖의 공백을 넣지 마세요.

## installed.php

설치기가 쓰는 내용은 대략 이렇습니다:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64자 임의 문자열>',
    'secret' => '<임의 값>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

놓치기 쉬운 키 몇 가지:

| 키 | 설명 |
| --- | --- |
| `app.base_url` | canonical, OAuth `redirect_uri`, 메일 링크가 모두 이것을 사용합니다 — **도메인을 바꾸면 여기도 바꿔야 합니다** |
| `app.pretty_urls` | `false`면 `index.php?page=`를 사용합니다. 예쁜 URL을 설정하지 않았으면 이 값을 켜세요 |
| `app.features` | 선택 기능 `guardians` / `country`, 기본적으로 꺼짐 |
| `pepper` | 비밀번호 해시에 관여합니다. **사용자가 생긴 뒤에는 절대 바꾸지 마세요** |
| `redis.db` | 같은 Redis에서 여러 프로그램을 돌릴 때 사이트마다 다른 db를 할당하세요 |

## config/\*.php

각 파일의 키별 상세 설명은 [설정 참조](config/index.nomen)에 페이지가 있습니다. 여기서는 바꾸는 방법만 다룹니다:

```php
// config/brand.php: 기본값 수정
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

여기서 리터럴을 바꿔도 영향은 «처음 두 층이 모두 없을 때»뿐입니다. 관리자 패널에서 이미 설정한 값이 나중에 덮어써지지 않습니다.

## 관리자 설정

관리자 패널 ← «설정» 페이지, `site_settings`에 기록됩니다:

| 키 | 설명 |
| --- | --- |
| `security.login_2fa` | 사이트 전체의 2단계 인증 정책 |
| `cache.backend` | 캐시 백엔드 |
| `api.nomen_api` | 사이트 API 총 스위치 |
| `homepage.*` | 홈페이지 모드, 제목, 버튼, 링크 |
| `login.method_*` | 다섯 가지 로그인 방식의 스위치 |
| `security.2fa_method_*` | 2단계 인증 방식의 스위치(`oauth_<slug>`는 타사 제공자를 뜻함) |

관리자 패널의 변경은 **즉시 적용**됩니다(다음 요청 때 데이터베이스를 읽습니다). PHP를 리로드할 필요가 없습니다.

## 변경이 언제 적용되나

| 무엇을 바꿨나 | 적용 방식 |
| --- | --- |
| `.env` / `config/*.php` | 다음 요청. opcache가 켜져 있고 타임스탬프 검사가 꺼져 있으면 PHP-FPM을 리로드 |
| 관리자 설정 | 다음 요청 |
| 프런트엔드 `frontend/` | 다시 빌드(`npm run build`); 릴리스 패키지로 배포한 경우 할 일 없음 |
| 스킨 / 플러그인 | 다음 요청 |
| nginx | `nginx -t`가 통과한 뒤 `reload` |

## 설정이 적용됐는지 확인

```bash
# 이 사이트에서 실제로 실행 중인 버전
curl -s https://your-site.example/api/version

# 공식 릴리스 소스(official 플러그인; 공식 사이트에만 있음)
curl -s https://nomenid.org/official-api/releases/latest

# 버전 페이지에 사이트 이름, 스킨, 언어가 표시됩니다
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

설정이 잘못되어 사이트가 뜨지 않으면 `APP_DEBUG=1`을 임시로 켜보세요(**확인이 끝나면 바로 끄세요**). 어느 파일의 어느 줄인지 정확히 보입니다.

## 주의할 점

- **`config/app.php`를 바꿨는데 적용되지 않음**: `.env`나 `installed.php`에 같은 이름의 키가 있어 우선순위가 더 높습니다.
- **도메인을 nginx에서만 바꿈**: `base_url`이 안 바뀌어 로그인 콜백과 메일 링크가 모두 예전 도메인을 가리킵니다.
- **`config('app.pepper')`로 값을 못 가져옴**: 설정 파일은 통째로 `require`되므로 키는 `$config['pepper']`로 읽으세요.
- **`installed.php`가 업그레이드 패키지에 덮어써짐**: 다시 설치한 것과 같아 DB에 연결되지 않고 `pepper`도 바뀝니다.

## 체크리스트

- [ ] `.env`와 `installed.php`가 모두 백업에 들어 있음
- [ ] `base_url`이 실제 주소와 일치함(https 포함)
- [ ] `APP_PEPPER`를 안전한 곳에 저장함
- [ ] 프로덕션에서 `APP_DEBUG`가 꺼져 있음
- [ ] 설정 변경 후 `/api/version`으로 확인함
