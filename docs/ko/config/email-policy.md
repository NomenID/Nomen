# config/email-policy.php

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 변경한 뒤 다시 생성하면 됩니다 — 손으로 고쳐도 덮어씁니다.
>
> 출처: `config/email-policy.php`

이메일 도메인 블랙리스트. 등록과 이메일 변경 시 여기에서 막으며, 막힌 요청에는 모두 같은 문구를 반환합니다. 도메인별로 이유를 나누지 않는 이유는, 나눠서 말하면 "도메인 하나만 바꾸면 통과한다"는 걸 상대에게 알려주는 것과 같기 때문입니다.

총 11개 항목.

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## 기타

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `blocked_domains` | — | 빈 배열 | Add extra blocked domains here; the message stays the same. |
