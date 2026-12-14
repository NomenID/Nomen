# config/activity.php

> 이 페이지는 `code-scripts/docgen.php`로 생성됩니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: `config/activity.php`

마지막 활동 추적 및 온라인 목록: 쓰기 스로틀링, 관리자 대시보드의 «온라인 사용자» 카드 스위치, 온라인 판정 창(초). `user_activity` 테이블은 마지막 활동 시간과 IP만 저장하며 사용자 프로필의 타임스탬프는 변경하지 않습니다.

총 3개 항목.

## 구성 항목

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | 로그인한 사용자의 마지막 활동 기록 사이 간격(초). 0 = 모든 요청; 기본값 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | 관리자 대시보드에 «온라인 사용자» 카드를 표시합니다. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | 하트비트가 온라인으로 인정되는 초; 기본값 900 = 15분. |
