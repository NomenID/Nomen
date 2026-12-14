<h1>검색</h1>

검색은 패키지에 포함된 플러그인(`plugins/search/`)이며 **기본적으로 활성화되어 있지 않습니다**. Pages 플러그인의 발행된 페이지를 검색하며, 초안은 나타나지 않습니다.

## 켜기

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

`base_path`는 마운트 지점입니다. 관리 영역의 «연결 지점»에서도 바꿀 수 있습니다.

## 엔진

| `engine` | 설명 |
| --- | --- |
| `db`(기본) | `pages` 테이블에 `LIKE`를 실행합니다. 제목 일치가 앞에 옵니다. 아무것도 설치할 필요 없음 |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | OpenSearch와 동일. 설정은 `elasticsearch` 섹션에 작성 |

외부 엔진에 연결할 수 없으면 **자동으로 `db`로 폴백**하고, 로그에 한 줄만 남깁니다. 검색창이 500을 내지는 않습니다.

## 인덱스 구축

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db`는 인덱스 구축이 필요 없습니다. `--fresh`에는 창이 있습니다(먼저 비우고 채우기). 대형 사이트가 무중단을 어떻게 실현하는지는 [검색 백엔드](integrate/search-backends.nomen) 참조.

## API

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

`query.search`의 `total`, `engine`, `results`를 반환합니다(`slug` / `title` / `summary` / `excerpt` / `url`).

## 상세

설정 항목, 캐시, 중국어 형태소 분석, 재구축 창: [공식 플러그인 / Search](plugins/search.nomen) 및 [검색 백엔드](integrate/search-backends.nomen) 참조.
