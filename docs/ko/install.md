<h1>설치</h1>

설치 방법은 두 가지입니다: 웹 마법사(권장)와 명령줄입니다. 설치 후 반드시 해야 할 일이 몇 가지 있으며, 건너뛰면 문제가 남습니다.

## 환경 요구 사항

| 항목 | 요구 사항 | 확인 명령 |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| 확장 | `openssl`, `mbstring`, `pdo_mysql` 또는 `pdo_sqlite` | `php -m` |
| 선택적 확장 | `gd`, `fileinfo`, `curl`, `redis` | 위와 동일 |
| 데이터베이스 | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| 웹 서버 | nginx(Apache도 가능, 예시는 nginx) | — |

선택적 확장이 없으면 **기능이 저하**될 뿐 오류가 나지 않습니다: `gd`가 없으면 아바타 업로드가 링크 입력으로 바뀌고, `fileinfo`가 없으면 파일 확장자로 판단하며, `redis`가 없으면 세션과 캐시가 파일로 폴백합니다. `php bin/nomen doctor`가 현재 사용 가능한 기능을 나열합니다.

Argon2도 선택 사항입니다: PHP가 Argon2 없이 빌드된 경우 비밀번호가 자동으로 bcrypt로 전환되고, 로그에 `[SECURITY] 비밀번호 해시 설정이 저하됨`이라는 줄이 남습니다. 메모리가 부족한 호스트에서는 `config/passwords.php`에서 `memory_cost`를 19456(19 MiB)로 설정하고 Argon2id를 계속 사용할 수 있습니다.

## 1. 파일 배치

```bash
cd /www/wwwroot
unzip nomen-<version>.zip -d nomenid
```

**web root는 프로젝트 루트가 아니라 `public/`을 가리켜야 합니다.** 잘못 가리키면 `config/`와 `data/`가 모두 다운로드될 수 있습니다.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

`try_files`가 없으면 홈페이지만 열립니다. `/plugin-assets/`가 없으면 플러그인 스타일이 전부 사라집니다. `/.well-known/`가 없으면 OIDC 디스커버리 문서가 404가 됩니다.

## 2. 권한

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

릴리스 패키지에서 푼 파일은 666인 경우가 많습니다. **반드시 644로 바꿔야 합니다**. 그렇지 않으면 패널과 스크립트가 파일을 변경할 수 없고, 실행 파일로 취급될 수도 있습니다.

## 3. 설치 마법사 실행

브라우저에서 사이트 루트를 열면 `/nomen-install/`로 302됩니다. 단계:

1. **환경 검사**: 확장, 디렉터리 쓰기 권한, PHP 버전. 빨간 항목을 먼저 고치세요.
1. **데이터베이스**: 호스트, 데이터베이스 이름, 계정, 비밀번호를 입력하세요. **이 데이터베이스 전용 계정을 사용하고 root를 쓰지 마세요**.
1. **사이트 정보**: 사이트 이름, 주소(`https://`로 시작, 끝에 슬래시 없음), 기본 언어, 언어 전환 허용 여부. 이 단계에는 '짧은 주소' 스위치도 있습니다 — 서버에 pretty URL 리라이트가 설정되어 있지 않으면 끄세요.
1. **관리자**: 계정, 이메일, 비밀번호.
1. **확장**: 활성화할 플러그인을 체크하세요.
1. **이메일**: SMTP. 비워 둬도 되고, 나중에 관리 화면에서 채울 수 있습니다.
1. **확인**: 한 번 더 확인한 뒤 설치를 클릭하세요.

설치가 끝나면 `public/nomen-install/`을 삭제하거나 이름을 바꾸세요(선택 사항이지만 공개 사이트에서는 삭제 권장).

## 4. 설치 후 필수 작업

### 1. pepper 설정

```env
APP_PEPPER=<64자리 랜덤 문자열>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**pepper는 사용자가 생긴 뒤로는 절대 바꾸면 안 됩니다**: 모든 비밀번호 해시에 관여하며, 바꾸면 전원이 로그인할 수 없게 되고 되돌릴 수도 없습니다. 설치 프로그램이 하나를 생성하지만, **다른 프로그램에서 옮겨온 기존 사이트라면 설정되어 있는지 확인하세요**. 설정되지 않으면 오류 로그에 `[SECURITY] APP_PEPPER가 구성되지 않음`이 표시됩니다.

### 2. 디버그 끄기

```env
APP_DEBUG=0
```

### 3. SMTP 구성

설정하지 않아도 동작하지만 메일을 보내지 않습니다(가입 활성화, 비밀번호 복구, 알림이 모두 조용히 건너뜁니다).

### 4. 한 번 확인

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://your-site.example/api/version
```

`doctor`는 데이터베이스 연결, 디렉터리 권한, pepper, 선택적 확장을 보고합니다.

GeoIP나 검색 같은 플러그인은 추가 의존성(geoip2 / mmdb, 외부 검색 엔진)이 필요합니다. 없어도 실행되며, 기능만 공회전할 뿐입니다. 설치 방법은 [공식 플러그인](plugins/index.nomen)에 있습니다.

## 5. 명령줄 설치

웹 마법사를 쓰고 싶지 않다면:

```bash
php bin/nomen install
```

같은 질문을 대화형으로 묻습니다. 스크립트화된 배포에 적합합니다. 설치 후에는 위의 네 가지 필수 작업이 동일하게 적용됩니다.

## 6. 업그레이드

1.9.1부터 `bin/nomen deploy`를 권장합니다. 자동 업데이트와 같은 규칙을 씁니다: 먼저 드라이런, 확인 후 자동 백업, 사이트 개인 파일 건너뛰기, 마이그레이션 실행.

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<version>.zip
```

수동으로 덮어쓸 경우:

```bash
# 1. 백업
mysqldump --single-transaction -u<user> -p <db> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. 파일 교체, 아래 항목은 제외
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini(chattr +i로 잠겨 있음)
#    config/autoupdate.php(업데이트 소스 / 백업 / 일정을 변경했다면)
#
#    plugins.php와 skins.php의 enabled 목록은 사이트 설정이지 릴리스 패키지 템플릿이 아닙니다 —
#    패키지에 덮어쓰이면 활성화한 플러그인 / 스킨이 기본값으로 초기화됩니다.

# 3. 마이그레이션
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. 검증
curl -s https://your-site.example/api/version
```

사이트가 직접 [자동 업데이트](ops/auto-update.nomen)를 실행할 수도 있습니다: 먼저 데이터베이스와 파일을 백업한 다음 덮어쓰고, 마이그레이션하고, 다시 확인합니다.

업그레이드 세부 사항과 '무엇이 파괴적 변경인지'는 [호환성 및 업그레이드](internals/compatibility.nomen)에 있습니다.

## 7. 로컬에서 하나 실행

nginx를 구성하지 않아도 실행됩니다. PHP 내장 서버로 충분합니다:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php`는 nginx의 `try_files`를 흉내 냅니다:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// PHP 내장 서버는 확장자가 있는 주소의 경우 SCRIPT_NAME을 요청된 경로 자체로 설정합니다.
// 실제 nginx에서는 /index.php입니다. 이 수정이 없으면 /plugin-assets/*.css와 /sitemap.xml이 404가 됩니다.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## 문제 해결

| 증상 | 원인 |
| --- | --- |
| 모든 페이지가 404, 홈페이지만 열림 | `try_files`가 없음 |
| 디렉터리 주소(`/w/`)가 404 | `try_files`에 `$uri/`가 없음 |
| 플러그인 스타일이 전부 사라지고 페이지는 열림 | vhost에 PHP보다 먼저 잡아채는 `location ~ .*\.(js\|css)?$`가 있음. `^~ /plugin-assets/`를 추가 |
| 로그에 `[nomen] [xxxxxxxx]`가 있는 500 | 그 번호로 오류 로그를 grep |
| 계속 `/nomen-install/`로 302됨 | `config/installed.php`가 생성되지 않음. 설치가 완료되지 않음 |
| 아무도 로그인할 수 없음 | pepper가 바뀌었거나 데이터베이스와 `installed.php`가 일치하지 않음 |
| 중국어가 물음표로 바뀜 | 데이터베이스 연결이 utf8mb4가 아님 |

## 체크리스트

- [ ] root가 `public/`을 가리킴
- [ ] `try_files`에 `$uri/`가 포함되고 `/plugin-assets/`와 `/.well-known/`가 통과됨
- [ ] 파일 소유자 `www:www`, 644. 쓰기 가능한 디렉터리는 775
- [ ] `APP_PEPPER`가 랜덤 값이고 안전한 곳에 기록됨
- [ ] `APP_DEBUG`가 꺼져 있음
- [ ] SMTP 구성됨(또는 명시적으로 메일을 보내지 않기로 함)
- [ ] `/api/version`이 응답함
- [ ] 백업 스크립트가 스케줄에 걸려 있음
