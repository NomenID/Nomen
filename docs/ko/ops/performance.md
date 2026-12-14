<h1>성능과 용량</h1>

하나의 요청이 차지하는 비용은 주로 네 가지에 쓰입니다: PHP 시작과 프레임워크 로드, 데이터베이스 쿼리, 템플릿과 훅, 외부 서비스(Redis / 검색 / SMTP). 이 순서대로 최적화하면 효과가 큰 것부터 작은 것 순입니다.

## 먼저 측정하기

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

데이터베이스 슬로우 쿼리 로그(MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP는 요청마다 모든 파일을 파싱합니다. opcache는 컴파일 결과를 메모리에 남겨 두므로, **가성비가 가장 높은 항목입니다**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1`은 파일을 고친 뒤 최대 2초 안에 반영된다는 뜻이며, **배포 시 reload가 필요 없습니다**. 끄면(`=0`) 성능이 약간 좋아지지만, 코드를 바꿀 때마다 PHP-FPM을 reload해야 합니다——잊으면 "고쳤는데 반영이 안 됨"입니다.

```bash
php -i | grep opcache
```

## Redis

세션과 캐시를 모두 Redis에 둘 수 있습니다. Redis가 죽으면 파일로 폴백하지만, 파일 캐시의 동시 쓰기는 서로 잠금을 기다리므로 고동시성에서 차이가 뚜렷합니다.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

히트율이 오래 80% 아래면 캐시 키 설계에 문제가 있는 것입니다(TTL이 너무 짧거나 키가 너무 잘게 쪼개짐). 캐시를 늘려도 소용없습니다.

Redis 인스턴스를 공유할 때는 `maxmemory-policy`를 `volatile-lru`로 설정하세요. `noeviction`은 메모리가 가득 차면 쓰기를 바로 거부합니다: 캐시가 안 써지면 그저 미스일 뿐이지만, **세션이 안 써지면 로그아웃됩니다**. 사이트마다 다른 `REDIS_DB`를 쓰고, 한 데이터베이스에 몰아 넣지 마세요.

## 데이터베이스

| 문제 | 증상 | 처리 |
| --- | --- | --- |
| 인덱스 부족 | 목록 페이지를 넘길수록 느려짐 | `WHERE` / `ORDER BY`에 맞춰 인덱스 생성 |
| `LIKE '%단어%'` | 검색이 느림(검색 플러그인의 기본 엔진) | 페이지가 만 개를 넘으면 Meilisearch로 교체 |
| 큰 테이블의 `COUNT(*)` | 페이징 총개수가 느림 | 총개수를 캐시하거나 "더 보기" 방식으로 변경 |
| N+1 쿼리 | 목록 페이지에서 쿼리 수백 회 | 한 번의 `IN (...)`으로 한꺼번에 가져오기 |

인덱스가 실제로 쓰이는지 확인:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

`type`이 `ALL`이면 전체 테이블 스캔입니다.

## 디스크: 랜덤 읽기와 순차 읽기/쓰기는 별개

같은 머신의 두 디스크는 순차 쓰기 모두 빠를 수 있지만, **랜덤 읽기는 수십 배 차이가 날 수 있습니다**:

| 용도 | 어디에 둘까 |
| --- | --- |
| 로그, 백업, 아카이브 | 느린 디스크도 무방(순차 쓰기) |
| 데이터베이스, 검색 인덱스 | 반드시 빠른 디스크(랜덤 읽기 집중) |

실측 데이터: Meilisearch 인덱스를 느린 디스크에 두자 같은 쿼리가 **60ms에서 9645ms가 되었습니다**. 빠른 디스크로 옮기니 곧바로 46ms로 돌아왔습니다.

디스크의 실제 속도를 측정하려면(**`iflag=direct`가 필수**. 없으면 페이지 캐시를 읽는 것뿐이라 두 디스크 모두 매우 빠르게 보입니다):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

`/sys/block/*/queue/rotational`은 믿지 마세요: 가상 머신에서는 이 값이 반대로 되어 있는 경우가 많습니다.

## 메모리

**`free`의 `used`나 `ps`의 RSS 합계로 판단하지 마세요**: 공유 라이브러리와 opcache가 중복 계산되어 실제보다 2~3배 높게 보입니다.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300`이 10을 넘어야 진짜 압박입니다. swap 사용률이 높은데 `vmstat`의 `so`가 0이면, 그건 과거 최고점이 남긴 콜드 페이지일 뿐입니다. **`swapoff -a`로 정리하지 마세요**——가용 메모리가 그 페이지들을 담지 못하면 바로 OOM이 납니다.

## 동시성

PHP-FPM의 `pm.max_children`이 동시성 상한을 결정합니다. 경험값:

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

프로세스당 실제 점유는 Pss로 계산합니다(RSS가 아님). 너무 크게 → 메모리 고갈; 너무 작게 → 요청 대기열(502 / 504).

## 프런트엔드 산출물

`public/assets/dist/`는 빌드된 JS/CSS입니다. 릴리스 패키지에 포함되어 있어 현장에서 빌드할 필요가 없습니다.

- `frontend/` 소스를 고쳤으면 `npm run build`해야 합니다.
- 정적 리소스에는 `?v=`가 붙습니다. 바꿨으면 버전 번호를 바꿔야 합니다.
- `dist/`를 "다시 빌드할 수 있으니 관리할 필요 없음"이라며 백업에서 빼지 마세요——서버에 node가 설치되어 있지 않아 다시 빌드할 수 없습니다.

## 용량 참고

| 규모 | 권장 |
| --- | --- |
| 수백 명의 사용자, 수천 개 페이지 | 2C4G 한 대 + SQLite 또는 MySQL, 파일 캐시로 충분 |
| 수만 명의 사용자, 십만 개 페이지 | 4C8G + MySQL + Redis, 검색은 Meilisearch(빠른 디스크에) |
| 그 이상 | 데이터베이스와 검색을 다른 머신으로 분리, 앞에 CDN |

**먼저 측정한 뒤 증설하세요**. 메모리 추가와 빠른 디스크 교체가 아키텍처 변경보다 효과적인 경우가 많고, 이 규모에서 "마이크로서비스 전환"은 이득이 없습니다.
