<h1>GeoIP</h1>

IP로 국가와 위치를 조회하며 두 곳에서 사용됩니다: 가입 페이지의 국가 자동 입력(`country` 기능을 켜야 함)과 활동 로그의 로그인 위치 표시.

**의존성과 데이터베이스는 릴리스 패키지에 없습니다** — 직접 설치해야 합니다. 설치하지 않으면 기능이 조용히 저하되며 페이지는 정상 동작합니다.

## 세 단계

```bash
# 1. 装库（别装 2.x，names 为 null 时会 fatal）
composer require geoip2/geoip2:^3.4

# 2. 下 mmdb（要 MaxMind 账号，GeoLite2 免费）
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

# 3. 看状态
# 管理员打开 /special/geoip
```

플러그인은 기본적으로 `enabled`에 있습니다. mmdb는 `data/`에 두세요. **`public/`에는 두지 마세요**.

## 저하 동작

| 상황 | 동작 |
| --- | --- |
| 플러그인이 활성화되지 않음 | 자동 입력 없음. 로그에 «알 수 없는 위치» 표시 |
| `geoip2` 미설치 | 동일. `/special/geoip`에 라이브러리 부족 표시 |
| mmdb 누락 / 손상 | 동일. 로그에 `[GeoIP]` 있음 |
| 인트라넷 / 로컬 IP | «로컬» 또는 «알 수 없는 위치» |

**가입과 로그인에는 영향이 없습니다**. 편의 기능 하나가 줄어들 뿐입니다.

## 자세한 내용

의존성 버전, mmdb 업데이트, CDN 뒤의 실제 IP, 개인정보 보호 참고: [공식 플러그인 / GeoIP](plugins/geoip.nomen)를 참조하세요.
