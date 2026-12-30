<h1>Search：사이트 내 검색</h1>

키워드로 게시된 문서 페이지를 검색합니다. 기본값은 데이터베이스를 조회하며 설치하면 바로 사용할 수 있습니다. 페이지가 많아지면 Meilisearch / OpenSearch / Elasticsearch를 연결할 수 있습니다.

**패키지에 포함되어 있지만 기본적으로 꺼져 있습니다** — 모든 사이트가 첫 화면에 검색창을 둘 필요는 없습니다.

## 설치

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Pages 플러그인이 없으면 검색할 수 없습니다(검색 대상은 `pages` 테이블입니다).

## 설정

`config/plugins/search.json`(이 파일을 만들지 않으면 데이터베이스 엔진을 사용합니다):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

외부 엔진으로 바꾸는 전체 설정은 [검색 백엔드](../integrate/search-backends.nomen)를 참고하세요.

## 열리는 주소

| 주소 | 용도 |
| --- | --- |
| `GET /search?q=<keyword>&page=<page>` | 검색 페이지 |
| `GET /nomen-api?action=query&list=search&q=<keyword>` | API 형태 |

마운트 지점은 기본적으로 `/search`이며, 백엔드의 「액세스 포인트」에서 바꿀 수 있습니다.

## 명령

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

엔진이 `db`일 때 이 명령은 아무것도 하지 않습니다(데이터베이스에는 인덱스가 필요 없습니다).

## 검색 방식

| 엔진 | 동작 |
| --- | --- |
| `db` | `LIKE '%keyword%'`로 `pages`의 제목과 본문을 검색하며 인덱스와 페이징 포함 |
| `meilisearch` | 문서를 밀어 넣고 Meilisearch의 관련도 순으로 정렬 |
| `opensearch` / `elasticsearch` | 동일하며, 각자의 HTTP API 사용 |

**외부 엔진에 연결할 수 없으면 자동으로 데이터베이스로 돌아갑니다**. 검색 페이지는 오류를 내지 않고, 결과와 속도만 데이터베이스 기준입니다. 그래서 「Meili를 설정했는데 효과가 없는 것 같다」 면 먼저 오류 로그를 확인하세요.

## 캐시

결과는 「엔진 + 키워드 + 페이지 번호 + 페이지당 개수」로 `cache_ttl`초 캐시됩니다(기본 300). 페이지 내용을 수정해도 검색에 반영되기까지 최대 5분 걸립니다. `0`으로 설정하면 캐시가 꺼집니다.

## 함정

- **초안은 인덱스에 들어가지 않습니다**. `published` 페이지만 넣기 때문에 방금 작성한 내용이 검색되지 않는 건 정상입니다.
- **중국어 토큰화**: 데이터베이스 엔진은 `LIKE`라서 중국어를 글자 그대로 매칭하며 토큰화가 필요 없습니다. Meilisearch는 중국어에 맞는 토크나이저를 선택해야 하며, 그렇지 않으면 오히려 결과가 나빠집니다.
- **`--fresh`에는 공백 시간이 있습니다**: 먼저 비우고 나서 채우므로 그 사이 검색 결과가 비어 있습니다. 대형 사이트에서 무중단이 필요하면 `--fresh`를 쓰지 말고, [검색 백엔드](../integrate/search-backends.nomen)의 인덱스 교체 방법을 참고하세요.
- **검색 페이지는 내비게이션에 직접 넣어야 합니다**. 플러그인이 메인 내비게이션에 항목을 넣지 않으므로 `nav.items` 훅으로 추가하거나, 백엔드 메뉴에 넣지 않아도 전혀 문제없습니다.

## 체크리스트

- [ ] `enabled`에 추가했는지
- [ ] Pages 플러그인도 활성화되어 있는지
- [ ] `/search?q=test`에 결과가 있는지
- [ ] 외부 엔진에서 `search:reindex`를 실행했고 개수가 맞는지
- [ ] 내비게이션에 항목이 있는지(원한다면)
