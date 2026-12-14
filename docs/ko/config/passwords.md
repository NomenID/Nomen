# config/passwords.php

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 뒤 다시 생성하면 됩니다 — 손으로 고쳐도 덮어씁니다.
>
> 출처: `config/passwords.php`

비밀번호 해싱. 기본적으로 호스트의 능력에 따라 Argon2id가 자동으로 선택되며, PHP에 Argon2가 없거나 `memory_limit`이 부족하면 자동으로 bcrypt를 사용합니다. 변경은 이후에 새로 쓰여지는 해시에만 영향을 주며, 기존 해시는 사용자가 다음에 로그인할 때 `upgrade`에 따라 자동으로 다시 작성됩니다.

총 3개 항목.

## 구성 항목

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | 빈 배열 | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
