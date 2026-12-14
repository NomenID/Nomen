# config/assets.php

> 이 페이지는 `code-scripts/docgen.php`로 생성됩니다. 코드를 변경한 후 다시 생성하세요. 수동 편집은 덮어써집니다.
>
> 출처: `config/assets.php`

업로드 리소스(아바타, 앱 아이콘, 로그인 아이콘, 계정 복구 첨부 파일)의 URL 접두사. 기본적으로 사이트 상대 경로 /assets/...를 반환합니다. 외부 도메인을 설정하면 Nomen이 출력하는 링크만 바뀌며, 파일은 이 사이트의 public/assets/에 남으므로 사이트 관리자가 직접 해당 도메인으로 동기화하거나 리버스 프록시해야 합니다. `buckets`에 나열된 유형은 새 업로드를 두 글자 해시 하위 디렉터리에 저장합니다(현재 avatars만 지원). 기존 파일은 그대로 유지됩니다.

총 3개 항목.

## 구성 항목

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `base_url` | — | '' | 모든 업로드 유형의 기본 URL이며 /assets/<type>/ 경로를 유지합니다. 예: https://static.example.com -> https://static.example.com/assets/avatars/a.png 비움 = 이 사이트의 상대 URL. |
| `types` | — | 빈 배열 | 유형별 URL 접두사. 해당 유형에 대해 /assets/<type>/를 대체합니다. 예: 'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | 두 글자 해시 하위 디렉터리에 저장할 업로드 유형(현재 avatars 지원). 예: ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png 비우면 /assets/<type>/에 평면 저장하며 기존 파일은 이동하지 않습니다. |
