<h1>GeoIP: IP로 위치 조회</h1>

가입 페이지가 IP로 국가를 미리 채우고, 활동 로그에 로그인 위치가 표시됩니다. 사용하는 것은 MaxMind의 GeoLite2 데이터베이스이며, **데이터베이스와 PHP 의존성 모두 스스로 설치해야 합니다** — 둘 다 릴리스 패키지에는 들어 있지 않습니다.

## 설치

패키지에 포함되어 기본으로 활성화되어 있지만, **의존성이 없으면 헛돌기만 합니다**:

- `class_exists(\GeoIp2\Database\Reader::class)`가 false → 「데이터베이스 미설치」만 표시하고 오류는 내지 않습니다.
- mmdb 파일이 없음 → 위와 동일.

그러므로 「설치했는데 아무 일도 일어나지 않음」은 정상 동작이며, 고장이 아닙니다.

## 의존성 설치

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **2.x는 설치하지 마세요**: 2.x에서는 `names`가 null일 때 `TypeError`를 던지고 바로 fatal로 끝납니다.
- 국내 미러를 쓰면 훨씬 빠릅니다: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **composer가 없는 사이트**: GitHub에서 `geoip2/geoip2`, `maxmind-db/reader`, `maxmind/web-service-common` 세 패키지를 내려받아 `vendor/`에 수동으로 넣거나, 아예 이 플러그인을 설치하지 마세요 — 필수는 아닙니다.

그다음 데이터베이스를 내려받습니다(MaxMind 계정 필요, GeoLite2는 무료):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**`data/`에 넣으세요**(기본 위치가 여기입니다). `public/`에는 넣지 마세요 — 유료 데이터라 공개적으로 내려받을 수 있으면 안 됩니다.

## 상태 확인

관리자가 `/special/geoip`에 접속합니다: PHP 라이브러리 존재 여부, mmdb 경로, 파일 크기, 데이터베이스 버전과 저작권 날짜가 나열됩니다.

## 실제로 무엇을 바꾸나

| 동작 | 설명 |
| --- | --- |
| 가입 페이지에서 국가 미리 채움 | `country` 선택 기능이 있는 사이트에만 영향 (`features.country`) |
| 활동 로그에 위치 표시 | 로그인 기록에 국가 / 도시 열을 추가 |
| 로그인을 막지 않음 | 조회 실패 시 빈 값일 뿐. 데이터베이스가 망가져도 로그인이 막히지 않습니다 |

**계정의 국가 필드는 바꾸지 않습니다** — 사용자가 여전히 수동으로 바꿀 수 있고, 미리 채우기는 편의일 뿐입니다.

## 함정

- **데이터베이스를 정기적으로 업데이트하세요**. GeoLite2는 매주 업데이트됩니다. 방치하면 6개월 후 도시 단위 위치가 어긋나기 시작합니다. 매달 한 번 당겨 오는 cron을 작성하세요.
- **IP가 CDN을 거치면 전부 CDN의 주소입니다**. 앞에 Cloudflare가 있다면 `real_ip_header CF-Connecting-IP`를 설정해야 합니다. 그렇지 않으면 모든 방문자가 Cloudflare 데이터센터 위치로 표시됩니다.
- **IPv6**: mmdb는 지원하지만, 로그 테이블의 `ip_address` 열은 `varchar(45)`이므로 15로 바꾸지 마세요.
- **개인정보**: IP 기반 위치 추적은 일부 관할권에서 개인정보로 간주됩니다. 개인정보처리방침에 한 줄 언급하세요.

## 체크리스트

- [ ] `composer require geoip2/geoip2:^3.4` 실행했음
- [ ] `data/GeoLite2-City.mmdb`가 존재하고 0바이트가 아님
- [ ] `/special/geoip`에 「준비됨」이 표시됨
- [ ] CDN이 실제 IP를 투과함
- [ ] 데이터베이스를 정기적으로 업데이트할 방법이 있음
