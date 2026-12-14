<h1>일상 유지보수</h1>

빈도순으로 정리했다. 각 항목은 명령어 하나로 확인할 수 있으며, 기억에 의존하지 않는다.

## 매일(또는 알람 발생 시)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## 매주

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

백업의 판정 기준은 «복원 가능한지»이지 «파일이 존재하는지»가 아니다. 최소 한 달에 한 번 연습한다( [백업과 복원](../integrate/backup-restore.nomen) 참조).

## 매월

| 항목 | 확인 방법 |
| --- | --- |
| 인증서 유효 기간 | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| GeoIP 데이터베이스 업데이트 | mmdb를 다시 내려받기(GeoLite2는 매주 업데이트되며, 업데이트하지 않으면 도시 단위 위치가 어긋난다) |
| 활동 로그 증가 | `SELECT COUNT(*) FROM activity_logs;` — 너무 커지면 기간별로 보관 |
| 의존성 보안 | `composer audit`(composer가 있다면) |
| 느린 쿼리 | `slow_query_log`에 새로 생긴 것이 없는지 확인 |

## 분기별

- **복원 연습**: 테스트 환경에서 백업으로 한 번 복원하고, 로그인할 수 있어야 통과다.
- **권한 재검토**: `SELECT id, unid, username, role FROM users WHERE role='admin';` 철회할 것은 철회한다.
- **토큰 정리**: 만료된 `oauth_access_tokens` / `oauth_refresh_tokens`는 삭제해도 된다.
- **플러그인 업데이트**: `php bin/nomen plugins list`로 버전 요구사항 때문에 건너뛴 항목이 없는지 확인한다.

## 로그 로테이션

로테이션을 설정하지 않으면 로그가 언젠가는 디스크를 가득 채운다.

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

PHP-FPM의 오류 로그와 nginx 로그 모두를 커버해야 한다. **변경 후 `logrotate -d`로 드라이런을 한 번 실행**해 파일이 매칭되는지 확인한다.

## 모니터링할 항목

| 지표 | 정상 | 알람 임계값 |
| --- | --- | --- |
| HTTP 상태 코드 | 2xx/3xx | 5xx가 연속으로 나타남 |
| 응답 시간 | \< 500ms | \> 2s가 1분간 지속 |
| 메모리 부하 `full avg300` | \< 5 | \> 10 |
| IO 부하 `full avg300` | \< 10 | \> 20 |
| 디스크 사용량 | \< 80% | \> 90% |
| 데이터베이스 연결 수 | 안정적 | 상한에 근접 |

외부 프로브는 **실제로 PHP를 렌더링하는 주소**(예: `/special/version`)를 찍는 것을 권장한다. 정적 홈페이지보다 실제 상태를 더 잘 반영한다.

## 프로그램 업데이트

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

전체 절차와 제외 항목은 [설치 / 업그레이드](../install.nomen)와 [호환성과 업그레이드](../internals/compatibility.nomen)를 참조한다.

## 계절별 할 일

- 개학 / 행사 전에 용량을 확인하고, 행사 당일에 늘리지 말 것.
- 도메인과 인증서 만료일을 달력에 기록할 것.
- 운영을 인수인계하기 전(세 달 뒤의 자신의 기억에게도 해당)에 «어떤 머신, 어떤 디렉터리, 백업이 어디 있는지»를 적어 둘 것.
