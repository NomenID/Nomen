<h1>사이트 API</h1>

`/nomen-api`는 외부 프로그램이 데이터를 가져오는 읽기 전용 인터페이스이며, 매개변수는 MediaWiki 관례를 따릅니다: `action=query`에 `meta` / `list` / `titles`를 붙입니다. 코어에는 사이트 정보와 버전 모듈이 있고, 페이지 관련 모듈은 Pages 플러그인이 직접 등록합니다. 다른 플러그인도 같은 방식으로 `boot`에서 자신의 모듈을 붙일 수 있습니다.

## 등록

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

네 등록 메서드는 시그니처가 같습니다: `(name, callback, access, description, parameters)`. `parameters`는 매개변수 이름을 영어 설명에 맞추며 `action=help`에 그대로 나옵니다. 설명과 오류 메시지는 영어로 쓰세요 — API 출력은 번역되지 않습니다. 권한에는 세 가지 값이 있습니다:

| 값 | 누가 읽을 수 있는가 |
| --- | --- |
| `public` | 익명으로 읽을 수 있음 |
| `admin` | 관리자 세션, 또는 관리자 OAuth 토큰이 있는 `Authorization: Bearer` |
| 능력 이름(예: `users.manage`) | 세션 또는 토큰에 해당하는 계정이 이 능력을 가짐(먼저 `Permissions::register()`로 등록) |

**권한 이름을 잘못 쓰면 바로 500이 납니다**, public으로 처리되지 않습니다. 의도적인 설계입니다: 권한 판단의 오류는 크게 울려야 합니다.

능력 이름은 플러그인 `boot()`에서 등록하며, 관리자 패널의 「권한」 페이지에 열이 하나 늘어나고 어떤 그룹에 줄지는 사이트 관리자가 정합니다:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## 네 가지 모듈 유형

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

반환한 배열이 그대로 응답 본문이 됩니다.

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

반환한 배열은 `query`에 합쳐집니다. `continue` 키가 있으면 최상위로 끌어올려지고(MediaWiki와 동일), 클라이언트가 이를 이용해 페이지를 넘깁니다.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

코어는 `titles`의 순서대로 `query.pages`를 조립하며, 반환에 없는 항목은 `missing`으로 표시합니다. **순서는 코어가 보장합니다**, 배열만 넘겨주면 됩니다.

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

`query`와 같은 계층에 합쳐지며, 「사이트 차원의 작은 통계」에 적합합니다.

## 매개변수

`$params`에는 합쳐진 원본 문자열 매개변수(`$_GET` + `$_POST`)가 들어 있습니다. `limit`, `offset` 등은 직접 파싱하고 범위를 제한하세요. **보내지 않은 키가 있다고 가정하지 마세요** — 모두 기본값을 주세요. `prop` 콜백만이 나뉜 `titles` 배열(`|` 기준)을 첫 인자로 받습니다.

`limit`는 스스로 상한을 걸어두세요. 한 번의 요청으로 테이블 전체를 끌어내지 마세요——API는 공개되어 있어 스캔당합니다.

## 오류

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

출력은 통일:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()`는 바로 `exit`하므로 `return`은 필요 없습니다.

## 쓰기 작업

코어는 **읽기** 권한만 담당합니다. 쓰기 인터페이스를 제공하려면 스스로 검증하세요:

- 세션 + CSRF: `Api::requireAdmin()`가 권한을 담당, CSRF는 `Csrf::verify()`로 스스로 검증
- Bearer 토큰: 스스로 설계하고, `oauth_access_tokens`에 있는 남의 토큰을 재사용하지 말 것

쓰기 인터페이스를 `/nomen-api`에 두는 것은 신중해야 합니다: 그 총 스위치는 「읽기 전용 데이터」를 위해 설계되었고, 관리자가 끄면 당신의 쓰기 인터페이스도 함께 사라집니다. 쓰기 작업이 필요하다면 보통 별도의 일반 라우트를 여는 편이 더 명확합니다.

## 총 스위치

관리자 패널의 「설정」에 `api.nomen_api`가 있으며 기본으로 켜져 있습니다. 끄면 `/nomen-api` 전체가 404를 반환합니다, 등록한 모듈을 포함해서요.

`action=help`는 설치된 모든 모듈을 설명, 접근 권한, 매개변수 설명과 함께 보여 줍니다. **설명(네 번째 인자)과 매개변수 설명(다섯 번째 인자)을 영어로 쓰세요**; 설명과 오류 메시지는 `t()`를 거치지 않습니다.

## 시도해 보기

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

로컬에 URL 재작성이 없으면 경로는 `/index.php?page=nomen-api&action=...`입니다([URL 재작성 없는 모드](../config.nomen) 참조).

## 체크리스트

- [ ] 모든 모듈에 설명이 있고 `action=help`에서 읽을 수 있음
- [ ] `limit`에 상한이 있음
- [ ] `titles`에 200개를 한 번에 넘겨도 크래시하지 않음(분할 조회)
- [ ] 공개 모듈에 사용자 프라이버시가 없음(이메일, IP, 내부 id 노출 금지)
