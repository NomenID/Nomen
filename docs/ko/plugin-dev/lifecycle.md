<h1>사용, 중지, 제거, 업그레이드</h1>

플러그인 디렉터리를 `plugins/`에 넣는 것만으로는 「설치됨」일 뿐입니다. 설치 로직을 언제 실행하고 설정을 언제 정리할지는 아래 네 가지 명령이 결정합니다.

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable`는 `config/plugins.php`의 `enabled` 배열을 변경하며, 변경하기 전에 `config/plugins.php.bak` 사본을 남겨 둡니다. 파일의 주석과 다른 설정은 그대로 유지됩니다. 그 파일을 직접 수정해도 활성화되지만, 마이그레이션과 수명 주기 콜백은 건너뜁니다.

## enable이 하는 일

1. `requires`를 확인합니다. Nomen 버전, PHP 확장, `requires.plugins`의 의존 항목이 이미 활성화되어 있어야 합니다.
1. `plugins/<slug>/database/migrations/*.sql`을 실행합니다.
1. 처음 활성화할 때 매니페스트의 `lifecycle.install`을 호출한 다음 `lifecycle.enable`을 호출합니다.
1. slug를 `config/plugins.php`에 기록합니다.
1. `config/plugins/state.json`에 설치 버전과 시간을 기록합니다.

어느 한 단계라도 실패하면 중단되며 `enabled`에는 기록되지 않습니다. 마이그레이션이 실패하면 SQL 오류가 그대로 출력되므로 SQL을 먼저 고친 뒤 다시 시도하세요.

## disable이 하는 일

`lifecycle.disable`을 호출한 다음 `enabled`에서 slug를 제거합니다. **데이터와 설정은 모두 유지됩니다**. 다시 `enable`해도 `install`은 다시 실행되지 않습니다(버전 번호가 `state.json`에 남아 있기 때문입니다).

## uninstall이 하는 일

먼저 `disable`해야 하며, 그렇지 않으면 실행이 거부됩니다. `lifecycle.uninstall($purge)`을 호출합니다. 이 명령은 **플러그인 디렉터리를 삭제하지 않습니다**. 코드 디렉터리는 직접 삭제하거나(배포/패키징 과정에서 정리) 하세요.

- 기본적으로 플러그인 코드만 삭제하며, `config/plugins/<slug>.json`과 `<slug>.settings.json`은 모두 유지합니다.
- `--purge`를 추가해야 이 두 사이트 설정 파일이 삭제되고 `state.json`에서 기록이 제거됩니다.
- **데이터 테이블은 절대 자동으로 삭제되지 않습니다.** 실수로 한 번 실행해도 몇 년 치 데이터가 사라지면 안 됩니다. 테이블을 정리하려면 직접 SQL을 작성하세요.

## upgrade가 하는 일

`state.json`에 기록된 버전과 `plugin.json`의 `version`을 하나씩 비교합니다.

1. 버전이 더 높을 때만 처리하며, 다운그레이드와 같은 버전은 건너뜁니다.
1. 새로 추가된 마이그레이션을 실행합니다.
1. `lifecycle.upgrade($from, $to)`을 호출합니다.
1. `state.json`을 업데이트하고 `plugin.upgraded`를 발생시킵니다.

slug 없이 실행하면 활성화된 모든 플러그인을 업그레이드합니다. 핵심 자동 업데이트는 플러그인 마이그레이션도 함께 실행하지만 `lifecycle.upgrade` 콜백은 호출하지 않습니다. 플러그인이 자체 버전 사이에서 데이터를 옮겨야 할 때는 업데이트가 끝난 뒤 `php bin/nomen plugins upgrade`를 한 번 더 실행하세요.

## 상태 파일

`config/plugins/state.json`:

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

이 파일은 사이트를 따라 이동하며 플러그인 디렉터리에는 없습니다. 플러그인을 덮어쓰거나 다시 설치해도 잃지 않습니다. 이 파일을 삭제하는 것은 「무엇을 설치했는지 잊는 것」과 같습니다. 다음에 `enable`하면 `install`을 다시 실행합니다.

## 수명 주기 훅

활성화/비활성화 같은 작업은 외부에도 이벤트로 공개되며, 다른 플러그인이 이에 맞춰 작업을 수행할 수 있습니다.

| 훅 | 시점 | 매개변수 |
| --- | --- | --- |
| `plugin.installed` | 처음 활성화 후, `install` 콜백 이후 | `slug, manifest` |
| `plugin.enabled` | 활성화 완료, `enabled` 기록 후 | `slug, manifest, firstTime` |
| `plugin.disabled` | 비활성화 완료 | `slug, manifest` |
| `plugin.uninstalled` | 제거 이후 | `slug, purge` |
| `plugin.upgraded` | 버전 업그레이드 완료 | `slug, from, to, manifest` |

콜백을 작성할 때 주의하세요. 이 훅은 명령줄(또는 나중에 연결될 백그라운드 작업)에서만 트리거되므로 로그인한 사용자가 있다고 가정하지 마세요.

## 롤백

- 활성화가 문제를 일으켰다면: `php bin/nomen plugins disable <slug>`을 실행하거나 `plugins.php.bak`을 다시 덮어쓰세요.
- 마이그레이션이 문제를 일으켰다면: 마이그레이션 파일이 이미 `plugin_migrations` 테이블에 기록되어 있어 SQL을 고쳐도 다시 실행되지 않습니다. 먼저 테이블 구조를 수동으로 롤백한 다음 `plugin_migrations`에서 해당 행을 삭제하고 `enable`을 다시 실행하세요.
- 업그레이드가 문제를 일으켰다면: 이전 버전 플러그인 디렉터리로 되돌리고 `state.json`의 `installed_version`을 이전 버전 번호로 바꾼 다음 `plugins upgrade`를 다시 실행하세요(이전 버전에 해당 마이그레이션이 없으면 바로 건너뜁니다).
