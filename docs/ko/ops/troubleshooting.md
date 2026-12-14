<h1>문제 해결</h1>

증상별로 찾는다. 각 항목에 «먼저 볼 것»과 «확인 방법»이 있다. 처음부터 재시작하지 말 것.

## 사이트가 열리지 않음

먼저 **네트워크 계층**인지 **애플리케이션 계층**인지 구분한다.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| 결과 | 판단 |
| --- | --- |
| TCP 모두 안 통함 | 머신 또는 네트워크 문제. Nomen 문제가 아님 |
| TCP는 통하는데 HTTP 응답 없음 | 애플리케이션 계층이 막힘: PHP-FPM 포화, DB 연결 불가 |
| HTTP 응답은 오는데 5xx | 오류 로그 확인. 아래 «500» 참조 |

**TCP는 통하는데 SSH 인증이 멈춤**: 머신이 포화 상태일 수 있음(CPU를 못 가져가 sshd 자신도 응답하지 못함). 다시 시도하지 말고 1~2분 간격으로 확인하며, 동시에 패널/콘솔에서 들어갈 준비를 한다.

## 500

1. 페이지에 8자리 번호(`[3f9a1c7e]`)가 있으니 그걸 `grep`한다.
1. 로그에 예외 유형, 파일, 줄 번호가 있다.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

흔한 원인:

| 로그에서 보이는 것 | 원인 |
| --- | --- |
| `SQLSTATE` | DB 연결 불가 / DB 없음 / 권한 |
| `Class "..." not found` | 플러그인 autoload 접두사와 namespace가 일치하지 않음 |
| `Undefined variable` / `null`에서 메서드 호출 | 템플릿 변수 누락(스킨 오버라이드에서 가장 흔함) |
| `Allowed memory size exhausted` | 메모리 부족. 어떤 쿼리가 너무 많이 가져오는지 확인 |

임시로 상세 오류 켜기: `.env`의 `APP_DEBUG=1`. **확인 후 즉시 0으로 되돌릴 것**.

## 404

| 증상 | 원인 |
| --- | --- |
| 홈페이지만 열리고 나머지는 전부 404 | nginx에 `try_files`가 없음 |
| 디렉터리 주소(`/w/`)가 404 | `try_files`에 `$uri/`가 없음 |
| 플러그인 페이지 404 | 플러그인이 활성화되지 않았거나 라우트가 등록되지 않음(`plugins list`로 상태 확인) |
| `/special/*` 404 | slug 오타, 또는 플러그인이 로드되지 않음 |
| 페이지에 내용이 있는데 상태가 404 | 패널의 민감 파일 규칙이 확장자로 차단함. nginx 차단 규칙 확인 |
| 분명 살아 있는데 404로 측정됨 | `curl -I`(HEAD)로 테스트한 경우: 라우트는 GET만 등록하므로 HEAD는 무조건 404. 확인은 `curl -s -o /dev/null -w '%{http_code}'`로; 정적 리소스의 캐시 헤더만 `-I`를 써도 됨 |

## 플러그인 스타일/스크립트 전부 사라짐

증상: 페이지는 열리는데 플러그인의 CSS, JS가 모두 로드되지 않음(아이콘 어긋남, 상호작용 안 됨).

원인: vhost에 `location ~ .*\.(js|css)?$` 같은 정규식 블록이 있어서 PHP보다 먼저 디스크에서 `/plugin-assets/xxx.css`를 찾고, 없으면 404.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

`^~` 접두사 매칭은 정규식보다 우선한다. 추가한 뒤 `nginx -t`를 하고 `reload`.

## 계속 /activate로 302

계정에 검증된 이메일이 하나도 없음.

- 직접 가입한 경우: 활성화 메일을 받거나 다시 보낸다.
- 이메일을 바꿨지만 검증 안 함: `user_emails`의 해당 행이 `verified = 0`.
- 아동 계정: 부모 확인(`consent_at`)도 통과로 인정됨. `family_members` 확인.

## 계속 /recovery/secure로 302

계정이 «복구 모드»(보안 수정이 완료되지 않음) 상태.

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

복구 절차를 끝까지 완료(`status = completed`)하면 풀린다. 멈춰 있다면 토큰이 사용됐는데 절차를 마치지 못했는지 확인.

## 로그인 안 됨

| 증상 | 원인 |
| --- | --- |
| 비밀번호가 맞는데 오류 표시 | pepper가 바뀜(DB와 `installed.php`가 한 쌍이 아님) |
| 비밀번호가 맞는데 로그인 페이지로 계속 돌아감 | 쿠키 삭제, `session_name` 변경, 크로스 도메인 |
| 2단계 인증을 맞게 입력해도 다시 돌아감 | `two_factor_pending_ttl`가 너무 짧거나 세션 저장소에 쓰기 불가 |
| 관리자가 관리자 페이지에 못 들어감 | `users.role`이 `admin`이 아님; `php bin/nomen user:promote <사용자 이름>` |
| 다섯 가지 방식이 전부 꺼짐 | `php bin/nomen auth:reset` |

## 메일을 받지 못함

1. `smtp.host`가 비어 있는지(비어 있음 = 발송 안 함. 그리고**페이지는 그래도 성공이라고 표시**).
1. 오류 로그에서 `SMTP` 검색.
1. 명령줄에서 단독 테스트: `swaks ...`([SMTP](../integrate/smtp.nomen) 참조).
1. 받는 쪽 스팸함: SPF / DKIM / DMARC 확인.

## 내용을 바꿨는데 페이지가 여전히 옛것

이 순서로 확인:

1. **PHP 계층**: opcache가 켜져 있고 타임스탬프 검증이 꺼져 있음 → PHP-FPM reload.
1. **캐시**: `data/cache/` 또는 Redis(버전 페이지 60초, 업데이트 확인 30분).
1. **CDN**: `curl -skI -A 'Mozilla/5.0' <url>`로 `cf-cache-status` 확인. `HIT`면 캐시이므로 의미 없는 `?v=1`을 붙여 우회해서 확인.
1. **브라우저**: 강력 새로고침(Ctrl+F5).

정적 리소스(CSS/JS)를 바꿨으면 `?v=`를 바꿔야 한다. 안 바꾸면 브라우저와 CDN 모두 새 파일을 가져오지 않는다.

## 업로드 실패

| 증상 | 원인 |
| --- | --- |
| 성공이라고 나오는데 파일이 안 바뀜 | `public/assets/...` 쓰기 불가(소유자가 `www`가 아님) |
| 413 | nginx의 `client_max_body_size`가 너무 작음 |
| 아바타만 실패 | GD / fileinfo 부족; 업로드가 자동으로 «링크 입력»으로 대체됨 |
| 증빙 자료 업로드 실패 | 한 장 1MB, 최대 5장 제한 |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## 갑자기 매우 느려짐

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| 지표 | 정상 | 주의 |
| --- | --- | --- |
| `pressure/memory`의 `full avg300` | \< 5 | \> 10 |
| `pressure/io`의 `full avg300` | \< 10 | \> 20 |
| swap의 `si` / `so` | 0 | 계속 0 아님 |

**`free`의 used나 RSS 합계로 메모리를 판단하지 말 것**: 공유 페이지가 중복 계산된다. 실제 점유는 `/proc/*/smaps_rollup`의 `Pss`를 누적한다.

## 디스크 가득 참

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

분류한 뒤 삭제한다: 일회성 쓰레기(오래된 로그, 오래된 백업), 계속 늘어나는 캐시(로그, 임시 파일), 진짜 데이터. **GB 단위 파일에 전체 검증을 걸지 말 것**, 느린 디스크에서는 매우 느리다.

로그 로테이션이 설정되지 않은 것이 «디스크가 서서히 가득 차는» 가장 흔한 원인.

## 조사 기본 순서

1. **읽기 전용**: 로그, 상태 코드, `df`/`free`/`uptime`.
1. **확인**: 재현되는지, 모두에게 해당하는지.
1. **최소 변경**: 먼저 reload를 시도하고, 그다음 재시작을 고려.
1. **롤백 대비**: 손대기 전에 되돌릴 방법을 생각해 둔다.

«이대로 죽겠다»는 혼자 손댈 이유가 되지 않는다 — 서비스 중지, 설정 변경, 데이터 이동은 무엇을, 왜, 어떻게 되돌릴지 먼저 설명해야 한다.
