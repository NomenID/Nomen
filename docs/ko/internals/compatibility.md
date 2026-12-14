<h1>호환성 및 업그레이드</h1>

## 버전 번호의 위치

한 곳뿐입니다: `config/app.php`의 `version` 키입니다. `build-dist.php`는 여기서 패키지 이름을 가져오고, `/special/version`은 이를 표시하며, `/api/version`은 이를 보고합니다.

`/api/version`은 **이 사이트에서 실제로 실행 중인 버전만 보고합니다**(quickbuild의 `+qb` 접미사도 원래대로 반환합니다). "최신 정식 버전 / 이 사이트의 버전"의 두 단계로 나누지 않습니다.

새 버전이 있는지 확인하려면 릴리스 피드를 봅니다: 공식 사이트는 `official` 플러그인이 `/official-api/releases/latest`를 제공합니다(`data/releases.json`을 읽습니다). 일반 사이트에는 기본적으로 이 엔드포인트가 없으며, `config/autoupdate.php`에서 `feed`를 공식 주소로 가리키기만 합니다. 릴리스 피드에는 다운로드 주소, SHA-256, 우선순위, 최소 지원 버전이 포함됩니다.

## 업그레이드 절차

가장 안정적인 방법은 프로그램이 스스로 설치하게 하는 것입니다 — 사이트의 비공개 파일을 인식하고, 스스로 백업하고, 스스로 마이그레이션을 실행합니다:

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy`와 자동 업데이트는 동일한 `UpdatePackage`를 사용합니다: 같은 규칙, 같은 드라이런, 같은 파일 백업. `--dry-run`이 출력하는 "건너뜀" 목록은 바로 사이트 자체의 것들로, 1바이트도 건드리지 않습니다.

`upgrade`는 네 가지를 수행합니다: 코어 마이그레이션 실행, UNID 보충(500행씩 배치), 버전 기록 업데이트, 임시 캐시 정리. `config/` 안의 내용은 **변경하지 않으며**, 플러그인에도 손대지 않습니다.

플러그인은 별도로 실행합니다:

```bash
php bin/nomen plugins migrate
```

### 파일을 수동으로 교체할 때

제외 목록을 손으로 베끼지 말고, 명령으로 생성합니다:

```bash
php bin/nomen deploy:exclude
```

바로 쓸 수 있는 rsync 인자 한 줄을 출력합니다. 규칙은 패키지 설치 로직과 같은 소스에서 나옵니다.

## 파일은 세 가지 범주로 나뉜다

패키지 설치 시 각 파일은 세 가지 범주로 처리됩니다. 규칙은 `src/PackageRules.php` 한 곳에만 작성됩니다:

| 범주 | 예시 | 패키지 설치 시 |
| --- | --- | --- |
| 사이트 비공개 | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, 업로드 디렉터리, `public/.user.ini` | 덮어쓰지 않음, 삭제하지 않음 |
| 이미 있으면 유지 | `vendor/`, `composer.json`, `composer.lock`, `config/` 아래 `app.php`를 제외한 나머지 파일, `public/assets/brand/` | 없는 것은 채우고, 있는 것은 건드리지 않음 |
| 프로그램 파일 | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`... | 덮어씀; 새 버전에서 필요 없는 파일은 목록에 따라 삭제 |

`config/app.php`만 예외입니다: 새 버전을 따라가며, 버전 번호와 새 설정 키가 이를 통해 배포됩니다.

사이트에 프로그램이 모르는 파일(맞춤 홈페이지 템플릿, 수동 설치한 의존성)이 있다면 `config/autoupdate.php`의 `protect`에 넣으면, 패키지 설치 시에도 역시 건드리지 않습니다.

**왜 이것을 코드로 작성하고 문서로 작성하지 않는가**: 예전에는 패키징 스크립트, 배포 명령, 운영 문서가 각각 별도의 제외 목록을 갖고 있어서, 사이트 비공개 파일을 하나 추가하려면 세 곳을 고쳐야 했습니다. 한 곳을 빼먹으면 다음 배포 때 파일이 삭제됩니다 — 기록되지 않아서가 아니라, 세 곳에 기록된 뒤 그 내용이 어긋난 것입니다.

## 무엇이 호환성 파괴 변경인가

| 변경 | 파괴적 | 이유 |
| --- | --- | --- |
| 테이블 추가 / 컬럼 추가(null 허용) | 아니요 | 기존 데이터는 손댈 필요 없음 |
| 훅 추가 / 파라미터 추가(끝에 덧붙임) | 아니요 | 기존 콜백은 추가 파라미터를 무시함 |
| 훅 파라미터 순서 변경 / 훅 삭제 | 예 | 플러그인 콜백이 어긋난 데이터를 받음 |
| 코어 테이블 구조 변경(컬럼 삭제, 타입 변경) | 예 | 플러그인이 그 컬럼을 읽을 수 있음 |
| `plugin.json` 필수 필드 변경 | 예 | 기존 플러그인이 로드되지 않음 |
| 템플릿 변수 이름 변경 | 예 | 스킨이 덮어쓴 템플릿이 undefined를 받음 |
| 템플릿 변수 추가 | 아니요(하지만 스킨은 쓰지 않음) | 기존 템플릿은 새 변수를 무시함 |
| `config/` 키 이름 변경 | 예 | 기존 사이트 설정이 무효화되어 조용히 기본값으로 돌아감 |

파괴적 변경은 `major` 자리에 넣어야 하며, 업그레이드 문서에 마이그레이션 방법을 명확히 써야 합니다.

## 기존 사이트 업그레이드 시 조용한 차이

크래시보다 더 골치 아픈 것은 "오류는 없지만 동작이 바뀌는" 경우입니다:

- `config/installed.php`에 없는 새 키는 기본값이 사용됩니다. 대부분 문제없지만, `pretty_urls`처럼 **적지 않으면 true인** 키는 주의해야 합니다.
- 플러그인의 `requires.Nomen`이 충족되지 않으면 그 플러그인은**조용히 건너뛰어지고**, `error_log`에 한 줄만 기록됩니다. 업그레이드 후 반드시 `php bin/nomen plugins list`를 실행해서 `未启用` 상태인 것이 없는지 확인합니다.
- 스킨에 레이아웃이 없으면 기본 스킨으로 폴백되어, 오류 대신 "스타일이 이상한" 것처럼 보입니다.
- `data/build.json`은 quickbuild의 표시이며 정식 패키지에는 포함되지 않습니다. quickbuild에서 정식 패키지로 전환할 때는 이를 삭제해야 합니다. 그렇지 않으면 버전 페이지에 빌드 정보가 계속 표시됩니다.

## pretty URL 사용 안 함 모드

`config/installed.php`의 `app.pretty_urls`:

| 값 | 동작 |
| --- | --- |
| `true` / 미기재 | 정상 경로(`/login`) |
| `false` | 쿼리 문자열 모드(`index.php?page=login`) |

pretty URL을 쓰지 않는 사이트에서 `Router`는 `$_GET['page']`에서 경로를 가져오고, `Response::redirect()`와 템플릿 안의 사이트 내 링크는 `Url::filterHtml()`이 다시 씁니다. **플러그인과 스킨은 이를 위해 코드를 바꿀 필요가 없습니다**만, 손으로 쓴 절대 주소는 `Url::to()`를 거쳐야 합니다:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

손으로 쓴 `<a href="/example">`은 쿼리 문자열 모드에서 `filterHtml()`이 다시 씁니다(`public/` 아래에 실제 파일이 없는 주소만 변경됩니다). 따라서 보통 신경 쓸 필요가 없습니다. 하지만 JS로 조합한 주소는 다시 쓸 수 없으므로, `window.Nomen.url()`을 직접 호출해야 합니다.

## 실행 환경

| 항목 | 요구 사항 |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3(CI는 세 가지 모두 실행) |
| 확장 | `openssl`, `pdo_mysql` 또는 `pdo_sqlite`; 선택 `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

`openssl`이 없으면 OIDC는 일반 OAuth만 발급합니다(id\_token은 발급하지 않음). `gd`가 없으면 아바타 업로드는 링크 입력으로 대체됩니다. `fileinfo`가 없으면 업로드는 확장자 판별을 사용합니다. `redis`가 없으면 세션과 캐시는 파일 / 데이터베이스로 폴백합니다.

**이러한 대체는 모두 조용히 일어납니다**. `php bin/nomen doctor`는 현재 환경의 능력을 나열합니다.

## 마이그레이션의 호환성 있는 작성법

마이그레이션을 작성할 때는 "이 사이트의 버전이 꽤 오래되었을 수 있다"고 가정합니다:

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

되돌릴 수 없는 변경(컬럼 삭제, 타입 변경)은 별도 버전으로 만들고, 먼저 그 데이터를 읽는 모든 코드가 읽는 것을 멈추게 한 다음 삭제합니다.

## 체크리스트

- [ ] 업그레이드 전에 데이터베이스와 파일을 백업했고, 백업이 web root 밖에 있다
- [ ] `upgrade`와 `plugins migrate`를 모두 실행했다
- [ ] `plugins list`에 조용히 건너뛰어진 플러그인이 없다
- [ ] `/api/version`이 새 번호를 반환한다
- [ ] 버전 페이지에 남은 `data/build.json`이 없다
- [ ] pretty URL 없는 사이트에서 사이트 내 링크를 표본 확인했다
