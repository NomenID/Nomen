<h1>백업 및 복원</h1>

백업은 **데이터베이스**와 **파일** 두 부분으로 나뉩니다. 하나만 있어도 복원할 수 있지만, 잃는 것이 생깁니다——데이터베이스가 없으면 계정이 전부 사라지고, 파일이 없으면 아바타, 증빙 자료, 사이트 설정이 전부 사라집니다.

## 데이터베이스에는 무엇이 있나

백업 필수 테이블: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

다시 만들 수 있는 것: `cache_items`(캐시), `plugin_migrations`(마이그레이션 기록, 잃으면 마이그레이션이 다시 실행됩니다).

## 파일에는 무엇이 있나

| 경로 | 잃으면 어떻게 되나 |
| --- | --- |
| `config/installed.php` | 설치 정보, DB 자격 증명, pepper가 전부 사라져 사이트를 바로 사용할 수 없게 됩니다 |
| `.env` | 환경 덮어쓰기가 사라져 기본값으로 되돌아갑니다("설정이 재설정된" 것처럼 보일 수 있습니다) |
| `data/` | OIDC 개인 키, 백업, 캐시 파일. **OIDC 개인 키를 잃는 것은 키 교체와 같습니다**. 이미 발급된 id\_token은 전부 검증에 실패합니다 |
| `public/assets/avatars/` | 사용자 아바타 |
| `public/assets/recovery/` | 복구 티켓의 증빙 자료 |
| `public/assets/develops/` | 사이트 아이콘, 제공자 아이콘 |
| `config/plugins/*.json` | 플러그인 설정(마운트 지점 경로 등) |
| `config/skins.php` | 스킨 선택 |

`vendor/`, `public/assets/dist/`는 백업할 필요가 없습니다——릴리스 패키지에 들어 있습니다.

## CLI 사용

```bash
php bin/nomen backup                  # 기본적으로 data/backups/에 씁니다
php bin/nomen backup /tmp/nomen-bak    # 디렉터리 지정
```

데이터베이스만 내보냅니다. MySQL은 `.sql`, SQLite는 `.sqlite`를 만듭니다. 파일에 "사이트 전체 계정과 비밀번호 해시가 들어 있으니 web 디렉터리에 두지 마세요"라는 경고가 표시됩니다.

복원:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <파일> --yes      # 확인을 묻지 않음
```

복원은**기존 데이터를 덮어씁니다**. 먼저 사이트를 중지하거나, 최소한 쓰기를 중지하세요.

## 수동 백업(더 확실함)

CLI는 데이터베이스만 처리합니다. 호스트에서는 이 방법이 더 자주 쓰입니다:

```bash
# 1. 데이터베이스
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<사용자> -p<pw> <데이터베이스 이름> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. 파일(백업할 필요가 없는 것 제외)
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction`는 InnoDB가 테이블을 잠그지 않고 일관된 스냅샷을 내보내게 합니다. **빼지 마세요**.
- 백업 파일은**절대 web root에 두지 마세요**. `.sql` 파일은 직접 다운로드될 수 있습니다.
- 내보낸 직후 크기를 확인하세요. 몇 KB짜리 `.sql`은 거의 비어 있습니다(자격 증명 또는 데이터베이스 이름 오류).

## SQLite 사이트

`database/nomen.sqlite`는**단일 파일**이라 바로 복사하면 됩니다. 다만 쓰기가 없음을 확인하세요:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

`cp`가 아니라 `.backup`을 사용하세요——쓰기 중인 데이터베이스를 `cp`로 복사하면 일관되지 않은 결과가 나올 수 있습니다.

## 복원 훈련

훈련 없이 한 백업은 백업이 아닙니다. **분기마다 테스트 환경에서 한 번씩 실행하세요**:

1. 새 빈 데이터베이스를 만들고 `.sql`을 가져옵니다.
1. `config/installed.php`의 `db` 섹션을 그쪽으로 가리킵니다(또는 사이트 전체를 복사합니다).
1. 홈페이지를 열어 열리는지 확인합니다.
1. 알려진 계정으로 한 번 로그인합니다——**이 단계에서 pepper가 맞는지 알 수 있습니다**. pepper가 맞지 않으면 모든 비밀번호 검증이 실패합니다.
1. `/special/version`을 열어 버전 번호가 백업 당일과 일치하는지 확인합니다.

4단계는 가장 흔히 빠뜨리는 단계입니다: 데이터베이스는 백업했는데 파일은 안 했거나, `installed.php`의 pepper가 데이터베이스의 비밀번호 해시에 쓰인 것과 같지 않은 경우—— 사이트는 열리지만 누구도 로그인할 수 없습니다.

## 복원 순서

```
1. 사이트 중지(또는 유지보수 모드)
2. 파일 복원(config/installed.php는 그것도 백업에서 복원하는 경우가 아니면 먼저 건드리지 않음)
3. 데이터베이스 복원
4. 캐시 비우기(data/cache/ 또는 관리 화면에서)
5. php bin/nomen upgrade        # 백업이 코드보다 오래되었을 수 있으니 마이그레이션 실행
6. 사이트 시작, 홈페이지 / 로그인 / 버전 페이지 확인
```

5단계는 생략할 수 없습니다: 백업은 지난주 것이고 코드는 오늘 것이며, 그 사이에 새 마이그레이션이 있을 수 있습니다. `upgrade`가 채워 줍니다.

## 별도 장소 보관과 보존

- 최소 3개를 보관하세요: 로컬, 다른 머신, 객체 스토리지.
- 보존 정책은 "최악의 경우 언제 발견하게 되는지"로 정합니다. 흔한 구성은 7일 일일 백업 + 4주 주간 + 12개월 월간입니다.
- **백업은 암호화하세요**. 그 안에는 사이트 전체 계정과 비밀번호 해시가 들어 있습니다. 비밀번호 해시는 해시일 뿐이지만, pepper와 함께 유출되면 재앙입니다.
- 백업 파일 이름에 날짜를 넣고, 같은 것을 덮어쓰지 마세요.

## 체크리스트

- [ ] 데이터베이스와 파일을 모두 백업했다
- [ ] `config/installed.php`와 `.env`가 백업에 들어 있다
- [ ] `data/`(OIDC 개인 키 포함)가 백업에 들어 있다
- [ ] 업로드 디렉터리가 백업에 들어 있다
- [ ] 백업이 web root에 없다
- [ ] 복원 훈련을 해서 로그인할 수 있다
- [ ] 백업의 별도 장소 사본이 있다
