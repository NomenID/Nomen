<h1>업그레이드 및 릴리스 체크리스트</h1>

코드는 끝났고 패키지도 만들어졌다. 진짜 사고가 나기 쉬운 곳은 '배포' 단계다. 이 체크리스트를 순서대로 따르면 대부분의 사고를 막을 수 있다.

## 1. 릴리스 전

- [ ] `git status`가 깨끗하고, 낯선 임시 파일이 없다(`.tmp_*`, 디버그 스크립트)
- [ ] 버전 번호는 한 곳만 바꿨다: `config/app.php`의 `version`
- [ ] `php code-scripts/docgen.php --check` 통과
- [ ] `php docs-internal/i18n/extract.php --check` 통과
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;`에 문법 오류 없음
- [ ] 프런트엔드를 바꿨다면 빌드했고(`npm run build`), 산출물이 `public/assets/dist/`에 있다
- [ ] 패키징: `php code-scripts/build-dist.php --priority=normal --min-supported=<최소 지원 버전>`(프런트엔드를 안 바꿨으면 `--skip-frontend`를 붙일 수 있음)
- [ ] `dist/release.json`을 공식 사이트의 `data/releases.json`에 올렸다(자동 업데이트 피드가 이를 읽음)
- [ ] 패키지에 `vendor/`와 `public/assets/dist/`가 들어 있다(없으면 패키지가 훨씬 작아져서 한눈에 보임)
- [ ] 패키지에 `.nomen-package.json`이 들어 있다(자동 업데이트가 이걸로 파일 매니페스트를 대조함)
- [ ] 패키지 크기가 이전 버전과 비슷하다(차이가 너무 크면 뭔가 빠진 것)

## 2. 업로드

### 우선: 프로그램이 스스로 설치하게 하기(권장)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

자동 업데이트와 같은 `UpdatePackage`를 거친다: '건드리면 안 되는 파일' 규칙도 같고, 드라이런도 같고, 백업과 롤백도 같다. `--dry-run`이 출력하는 '건너뜀' 목록은 사이트 자체의 것(`config/`, `vendor/`, 업로드 디렉터리…)뿐이며 한 바이트도 건드리지 않는다. 이 경로는**제외 목록을 외울 필요가 없다**.

`--sha256=<값>`을 붙이면 패키지 출처도 함께 검증한다; 안 붙이면 로컬에서 실측한 값을 쓰며 패키지의 온전함만 보장한다.

### 대안: rsync(정밀한 제어가 필요할 때만)

수동 rsync의 유일한 함정은 `--delete`가 '패키지에도 사이트에도 있지만 버전이 다른 것'과 '사이트에는 있지만 패키지에는 없는 것'을 한꺼번에 처리한다는 것이다. 제외 목록은**손으로 베끼지 말고** 명령으로 생성하라:

```bash
php bin/nomen deploy:exclude
```

출력에 바로 쓸 수 있는 rsync 인수가 한 줄 들어 있다. 규칙은 `src/PackageRules.php`에서 오고 자동 업데이트와 공유되므로 어긋날 수 없다. 핵심은 하나뿐이다: `config/` 전체를 제외하고 `config/app.php`만 통과시킨다(버전 번호와 새 설정 키는 이걸로 내려간다).

어느 경로든 업로드 전에:

- [ ] 운영 서버를 백업: DB + 파일. **백업은 `/tmp`에 두고 web root에는 두지 말 것**
- [ ] 사이트에서 자동 업데이트를 켰다면, 먼저 `data/updates/`에 실행 중인 업데이트가 없는지 확인하고(`update.lock` / `maintenance.json`), 있으면 임시로 전체 스위치를 꺼서 수동 배포와 자동 업데이트가 충돌하지 않게 한다
- [ ] 운영 서버 파일의 md5를 대조해 다른 사람이 수정 중이 아닌지 확인한다(병렬 수정은 흔함)

## 3. 업로드 순서

1. **자산을 먼저, 템플릿은 나중에**. CSS/JS를 전부 올리고, 마지막에 새 `?v=`를 참조하는 템플릿을 올린다. 반대로 하면 '템플릿은 새 버전을 참조하는데 자산은 여전히 옛것'이 되어 방문자에게 옛 바이트가 전달된다.
1. 패키지에서 풀어낸 파일은 666이므로, 업로드 후 한꺼번에 바꾼다:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. 업로드 후 파일별로 md5를 검증한다. rsync의 종료 코드만 믿지 말 것.

## 4. 배포 후

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version`이 새 버전 번호
- [ ] 홈 / 로그인 / 문서 / 버전 페이지가 모두 200
- [ ] 플러그인 자산이 200(`/plugin-assets/<slug>/...`)
- [ ] 오류 로그에 새로운 `[nomen]` / `[Plugins]` 없음
- [ ] 한 번 로그인한다(실제로 들어가 본다). 페이지가 열리는 것만 보면 안 됨
- [ ] 관리 영역에 들어갈 수 있고 대시보드 데이터가 정상

## 5. CDN

- [ ] 정적 자산의 `?v=`가 바뀌었고 `cf-cache-status`가 옛 `HIT`가 아님
- [ ] HTML 페이지가 `DYNAMIC`(캐시되지 않음)
- [ ] 같은 이름의 파일(예: `nomen-x.y.z.zip`)을 덮어쓴 뒤 공개 sha256이 오리진과 일치한다; 안 맞으면 사용자에게 CF 패널에서 그 URL을 지우게 한다

## 6. 롤백

손대기 전에 생각해 둔다:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **마이그레이션은 롤백할 수 없을 수도 있다**(컬럼 추가는 참을 수 있지만 삭제는 안 된다). 그래서 파괴적인 마이그레이션은 별도 버전으로 하고, 먼저 '추가만 하고 삭제 없음' 라운드를 배포한다.
- 롤백 후 `php bin/nomen upgrade`를 실행해 버전 기록을 맞춘다. 안 하면 `/api/version`이 틀린 번호를 보고한다.

## 7. 릴리스 노트

사용자용 변경 로그는 '추가 / 개선 / 수정'으로 묶고, 각 항목은 **사용자가 체감할 수 있는 변화**를 한 문장의 쉬운 말로 쓴다. commit 제목도, 내부 모듈 이름도 쓰지 않는다.

끝에 산출물 사실을 붙인다: 파일 이름, 크기, SHA-256, 다운로드 주소.

## 흔한 사고와 예방

| 사고 | 예방 |
| --- | --- |
| 사이트 비공개 파일이 삭제됨(`config/home-*.php`, `vendor/`에 수동 설치한 의존성) | 먼저 `php bin/nomen deploy --dry-run`으로 확인; `rsync --delete`를 손으로 베낀 목록과 쓰지 말 것 |
| 업로드 디렉터리가 `--delete`로 삭제됨 | 어쩔 수 없이 rsync를 쓴다면: `php bin/nomen deploy:exclude`로 인수를 생성하고 `--dry-run`에서 먼저 would delete를 확인 |
| `config/installed.php` / `config/plugins.php`가 덮어써짐 | 이 둘은 `PackageRules::PROTECTED_FILES`에 있어 패키지 설치가 절대 건드리지 않음 |
| 배포 후 스타일이 전부 사라짐 | 자산 먼저, 템플릿 나중; `/plugin-assets/` 통과 확인 |
| 마이그레이션이 중간에 실패함 | 먼저 백업; 마이그레이션을 재진입 가능하게 작성 |
| 자기 브라우저에서만 새것으로 보임 | CDN과 `?v=` 확인 |
| 마이그레이션 실행을 잊음 | `bin/nomen deploy`는 자동으로 실행함; 수동 업로드라면 항상 붙이고, 끝나면 curl로 버전 번호 확인 |
