<h1>마이그레이션과 명령</h1>

플러그인이 데이터를 저장하려면 **자체 테이블**을 만드세요. 코어의 테이블 구조는 플러그인 API가 아닙니다. 버전에 따라 바뀌는 것이므로 플러그인이 건드리면 안 됩니다.

## 마이그레이션 파일

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

명명 규칙: `<날짜>_<무엇을 했는지>.sql`. 데이터베이스를 구분해야 한다면 `.mysql.sql` / `.sqlite.sql` 접미사를 사용하세요.

| 접미사 | 실행되는 시점 |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB(`mariadb`는 `mysql`로 취급) |
| `.sqlite.sql` | SQLite |
| `.sql` | 둘 다 실행(SQL은 양쪽 모두 알아볼 수 있는 형태로 작성) |

**파일 이름의 사전순**으로 실행되므로 날짜 접두사는 `YYYYMMDD`처럼 고정 길이 형식이어야 합니다. `2026-1-3`처럼 쓰면 안 됩니다.

실행:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

실행한 파일은 `plugin_migrations` 테이블(`plugin` + `filename` 기본 키)에 기록됩니다. 이미 공개된 마이그레이션 파일은**수정하지 마세요**——다시 실행되지 않습니다. 수정해도 이미 실행한 사이트에는 아무 효과가 없고, 새 사이트와 기존 사이트의 테이블 구조만 달라집니다. 바꾸려면 새 파일을 추가하세요.

## 마이그레이션 작성 시 주의사항

```sql
-- MySQL
CREATE TABLE `bookmarks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `unid` char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` int unsigned NOT NULL,
  `url` varchar(2048) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_unid` (`unid`),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

```sql
-- SQLite
CREATE TABLE bookmarks (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  unid TEXT NOT NULL UNIQUE,
  user_id INTEGER NOT NULL,
  url TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX idx_bookmarks_user ON bookmarks (user_id);
```

몇 가지 경험:

- 테이블 이름에 접두사를 붙이지 않습니다(코어도 접두사 없는 이름을 씁니다).
- 외부에 노출할 번호가 필요하면 `unid`를 추가하고 `\Nomen\Src\Unid::generate()`로 생성하세요. 자동 증가 id를 사용자에게 노출하지 마세요.
- `user_id`가 코어의 `users.id`를 가리키는 것은 괜찮습니다(참조일 뿐 수정이 아닙니다). 하지만 **외래 키 제약을 추가하지 마세요**: 코어는 사용자를 삭제할 때 플러그인에 막히고 싶지 않으므로, 플러그인이 사용자 삭제 후 스스로 정리하거나 고아 행을 남겨 두세요.
- 시간은 모두 `datetime`을 사용하고 `timestamp`는 쓰지 마세요(MySQL의 타임존과 2038년 문제).
- 인덱스는 쿼리에 맞춰 만듭니다. `user_id` 같은 것은 거의 항상 필요합니다.

## 명령

플러그인은 CLI 명령을 등록할 수 있습니다. 데이터 보충, 인덱스 재구축, 일회성 수리 등에 사용합니다:

```php
public static function boot(): void
{
    Plugins::command('example:prune', [Commands::class, 'prune'], '删掉三天前的书签');
}
```

```php
final class Commands
{
    public static function prune(): int
    {
        $db = \Nomen\Src\Database::getInstance();
        $stmt = $db->prepare('DELETE FROM bookmarks WHERE created_at < :cut');
        $stmt->execute([':cut' => gmdate('Y-m-d H:i:s', time() - 3 * 86400)]);

        return $stmt->rowCount();       // 返回整数会打印「完成（N）」
    }
}
```

반환 값 규칙:

| 반환 | 출력 |
| --- | --- |
| 문자열 | 그대로 출력 |
| 정수 | `完成（N）` |
| `null` | 아무것도 출력하지 않음 |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

명령 이름은 관례상 `<slug>:<동작>`입니다. 인자 처리는 직접 합니다: `$argv`에 전체 명령이 들어 있습니다. `php bin/nomen plugins example:sync --dry-run` 같은 형식은 처리 함수 안에서 `$GLOBALS['argv']`를 직접 파싱해야 합니다.

## 코어 마이그레이션과의 차이

|  | 코어 | 플러그인 |
| --- | --- | --- |
| 디렉터리 | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| 명령 | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| 기록 테이블 | 버전을 `app_meta`에 기록 | `plugin_migrations` |
| 담당 | 코어 유지보수자 | 플러그인 작성자 |

`upgrade`는 버전 번호 기록, 데이터 역채움(예: UNID 번호 보충)도 처리하므로 플러그인은 신경 쓸 필요가 없습니다.

## 백업

마이그레이션 전에 데이터베이스를 백업하는 것은 상식이지만, 플러그인 README에 적어 둘 가치가 있습니다:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**백업을 web root에 두지 마세요**. `.sql` 파일은 직접 다운로드될 수 있습니다.

## 체크리스트

- [ ] `.mysql.sql`와 `.sqlite.sql` 두 가지를 모두 작성하고 로컬에서 둘 다 실행해 봤다
- [ ] 파일 이름이 `YYYYMMDD_`로 시작한다
- [ ] 코어 테이블에 ALTER를 하지 않았다
- [ ] 코어 테이블을 가리키는 외래 키를 추가하지 않았다
- [ ] 명령 실행 후 알아볼 수 있는 출력이 있다(숫자나 한마디)
