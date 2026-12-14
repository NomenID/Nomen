<h1>검색 백엔드</h1>

검색 플러그인(`search`)은 기본적으로 데이터베이스를 직접 조회하며, 설치하면 바로 사용할 수 있습니다. 페이지가 많아지면 Meilisearch, OpenSearch 또는 Elasticsearch로 바꿀 수 있습니다.

**엔진을 바꾸기 전에 정말 필요한지 먼저 확인하세요**: 데이터베이스 엔진은 수만 페이지 규모에서도 쓸 수 있고(`LIKE` 쿼리 + 인덱스), 외부 엔진으로 바꾸면 유지보수와 백업이 필요하고 다운될 수 있는 서비스가 하나 더 늘어납니다.

## 구성

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<검색 키>",
        "index": "nomen_pages"
    }
}
```

| 키 | 설명 |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | 페이지당 개수, 1–50, 기본 10 |
| `cache_ttl` | 결과 캐시 시간(초), 기본 300; `0`이면 캐시 끔 |
| `<engine>` | 해당 엔진의 연결 매개변수 |

각 엔진의 매개변수:

| 엔진 | 키 |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host`는 끝에 슬래시가 없어도 됩니다. 코드가 처리합니다. `index` 기본값은 `nomen_pages`입니다.

**엔진을 잘못 입력하거나 연결할 수 없으면 자동으로 데이터베이스로 돌아갑니다**. 검색 페이지는 오류가 나지 않고 조금 느려질 뿐입니다. 그러니 「Meili를 설정했는데 적용되지 않는 것 같다」면 먼저 오류 로그를 확인하세요.

## 인덱스 만들기

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- `--fresh` 없이: 새 문서만 추가(slug 기준 덮어쓰기).
- `--fresh` 사용: **먼저 같은 이름의 인덱스에 있는 모든 문서를 비운** 다음 전체를 밀어 넣습니다.

`engine`이 `db`이면 이 명령은 아무것도 하지 않고, 인덱스를 만들 필요가 없다고 바로 알려줍니다.

## 전체 재구축의 공백 기간

`--fresh`는 「제자리에서 비우고 다시 채우기」입니다: 비우기 시작해서 채우기가 끝날 때까지 검색은 비어 있습니다. 페이지가 수백 개뿐이면 몇 초, 수만 개면 수십 초가 걸릴 수 있습니다.

**사이트가 크고 중단을 원하지 않으면** `--fresh`를 쓰지 말고 두 단계로 하세요:

1. Meilisearch에 새 인덱스 이름을 수동으로 만들고(예: `nomen_pages_new`), `config/plugins/search.json`의 `index`를 그쪽으로 지정한 다음 `--fresh` 없이 `search:reindex`를 한 번 실행합니다(새 인덱스는 어차피 비어 있음).
1. 밀어 넣기가 끝나면 `index`를 정식 이름으로 되돌리고 Meilisearch의 `POST /swap-indexes`로 원자적으로 바꾼 뒤, 이전 인덱스를 삭제합니다.

**디스크에 「이전 + 새」 두 벌을 둘 수 없는 사이트라면, 이 선택은 직접 결정해야 합니다**: `--fresh`는 공백이 있고, swap은 공간이 한 벌 더 필요합니다.

## Meilisearch를 어디에 설치할까

머신이 기계식 디스크(HDD)라면 **인덱스는 반드시 빠른 디스크에 두어야 합니다**. Meilisearch의 LMDB 인덱스를 느린 디스크에 둔 실측 결과, 검색 지연이 60ms에서 9.6초로 바뀌었습니다. 순차 읽기/쓰기인 로그와 백업은 느린 디스크에 있어도 문제없지만, 랜덤 읽기가 많은 데이터는 안 됩니다.

```bash
# 데이터 디렉터리 확인
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

운영 환경에서는 Meilisearch에 최소한 별도의 프로세스 하나와 `master_key` 하나를 주세요. `api_key`에는 읽기 전용 검색 키를 쓰고, admin key를 플러그인 설정에 넣지 마세요, 플러그인은 문서 쓰기와 검색만 하면 됩니다.

## 인덱스에 무엇이 들어가나

플러그인이 밀어 넣는 것은 **게시된 Pages 페이지**입니다: 제목, 요약, 본문의 순수 텍스트, slug, 업데이트 시간. `--fresh` 이후 검색 페이지에서 한 건도 검색되지 않으면 이 순서대로 확인하세요:

1. 페이지가 `published`인지(초안은 인덱스에 들어가지 않음).
1. `search:reindex`의 출력 건수가 관리자 페이지의 페이지 수와 맞는지.
1. 엔진의 `index` 이름이 설정과 일치하는지(대소문자, 공백이 더 들어갔는지).

## 검색 페이지

마운트 지점 기본값은 `/search`이며, 관리자 페이지의 「연결 지점」에서 변경할 수 있습니다. 쿼리 문자열은 `?q=`, 페이지 번호는 `?page=`입니다.

사이트 API를 사용할 수도 있습니다:

```
GET /nomen-api?action=query&list=search&srsearch=<키워드>
```

반환 결과에 `engine` 필드가 포함되어 있어 이번에 어떤 엔진이 응답했는지 알 수 있습니다. 문제 해결에 유용합니다.

## 캐시

`cache_ttl` 기본값은 300초입니다. 검색 결과는 「엔진 + 키워드 + 페이지 번호 + 페이지당 개수」 단위로 캐시되므로:

- 페이지 내용을 바꿔도 최대 5분 후에야 검색에 반영됩니다. 바로 반영하려면 캐시를 비우세요.
- 캐시 백엔드는 사이트 공통의 것(Redis / 파일 / 데이터베이스)이며, Redis를 설정하지 않았으면 파일에 저장됩니다.

## 체크리스트

- [ ] `engine` 철자가 맞는지
- [ ] `host`가 이 사이트에서 연결되는지(`curl http://127.0.0.1:7700/health`)
- [ ] `api_key`가 검색 키이고 master key가 아닌지
- [ ] `search:reindex`를 실행했고 건수가 맞는지
- [ ] 큰 사이트라면 재구축 전에 디스크 여유 공간과 공백 허용 여부를 확인했는지
- [ ] 캐시 시간을 「콘텐츠 업데이트 빈도」에 맞게 조정했는지
