<h1>로그 및 모니터링</h1>

문제가 생겼을 때 가장 가치 있는 것은 로그입니다. Nomen의 로그는 nginx, PHP-FPM, 애플리케이션의 세 계층으로 나뉩니다.

## 어디에 있는가

| 로그 | 위치(BT 패널) | 내용 |
| --- | --- | --- |
| nginx 액세스 | `/www/wwwlogs/<도메인>.log` | 요청별: IP, UA, 상태 코드, 소요 시간 |
| nginx 오류 | `/www/wwwlogs/<도메인>.error.log` | 업스트림 타임아웃, PHP 크래시 |
| PHP-FPM | 동일(`error_log`가 이를 가리킴) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| 애플리케이션 | 동일 | `error_log()`의 출력 |

BT 패널이 없으면: `php.ini`의 `error_log`와 nginx의 `access_log` / `error_log` 지시문을 확인하세요.

## 접두사 규칙

| 접두사 | 출처 | 처리해야 하나? |
| --- | --- | --- |
| `[nomen]` | 코어 오류. 500에는 8자리 번호가 붙음 | 봐야 함 |
| `[Plugins]` | 플러그인 로드 / 훅 등록 실패 | 봐야 함 |
| `[SECURITY]` | pepper 미설정 같은 것 | **반드시 봐야 함** |
| `[Session]` / `[redis]` / `[cache]` | 백엔드 폴백 | 가끔 |
| `[GeoIP]` | 라이브러리 누락 / 파싱 실패 | 무시 |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## 사용자가 보고한 오류 조회 방법

사용자가 8자리 번호(페이지에 표시된 것)를 주면:

```bash
grep '3f9a1c7e' <域名>.error.log
```

번호는 500보다 큰 오류에만 있습니다. 4xx는 생성하지 않습니다(그건 정상적인 거부입니다).

번호가 없으면 시각과 페이지 주소를 받으세요:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## 액세스 로그에서 알 수 있는 것

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**nginx의 log\_format에 주의**: 기본 형식에는 소요 시간이 없습니다. vhost에 직접 `$request_time`을 추가하세요.

## 로그에서 기대하지 말 것

- **PHP 오류 로그가 꺼져 있을 수 있음**: `display_errors=Off`이고 `log_errors=Off`이면 아무것도 기록되지 않습니다. 확인은 `php -i | grep log_errors`로 하세요.
- **CLI와 FPM의 로그는 같은 곳이 아님**: `php bin/nomen`의 오류는 stderr로 나가며 nginx 로그에는 없습니다.
- **`error_log()`는 PHP의 error\_log에 기록**하며 애플리케이션 자체 파일이 아닙니다. 분리하려면 `error_log($msg, 3, '/path')`를 사용하세요.

## 모니터링

외부 프로브로 충분하면 에이전트를 잔뜩 설치하지 마세요. 최소한:

1. **HTTP 프로브**: 실제로 PHP를 렌더링하는 주소(`/special/version`)를 1분에 한 번씩 때리고, 연속 3회 실패 시 알림.
1. **디스크**: 85% 초과 시 알림.
1. **인증서**: 만료 14일 전에 알림.
1. **백업**: 파일이 26시간 이상 업데이트되지 않으면 알림.

Uptime Kuma를 자체 호스팅한다면 하트비트 데이터는 MySQL에 있습니다(SQLite가 아닙니다). 마지막 상태 조회:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

다운됐을 때는 먼저 **타임라인**(몇 시, 어느 사이트, 무슨 원인)을 보세요. 스스로 반복 샘플링하는 것보다 정확합니다.

## 보존과 개인정보

- 액세스 로그에는 IP와 UA가 들어 있으며 개인정보에 해당하므로 보존 기간을 개인정보 처리방침에 명시하세요.
- **로그에 토큰, 비밀번호, 이메일 인증 코드를 기록하지 마세요**. 디버깅 후에는 `error_log` 줄을 삭제하는 것을 잊지 마세요.
- 로그를 압축해 14일 보관하면 최근 문제를 찾기에 충분합니다. 장기 추세는 로그가 아니라 모니터링에서 보세요.

## 체크리스트

- [ ] `log_errors`가 켜져 있고 오류가 기록될 곳이 있다
- [ ] 로그 로테이션이 설정되어 있고 `logrotate -d` 드라이런을 해봤다
- [ ] 500 번호를 로그에서 검색할 수 있다
- [ ] HTTP 프로브가 있고 동적 페이지를 때린다
- [ ] 로그에 민감한 값이 없다
