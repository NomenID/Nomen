# config/consent-age.php

> 이 페이지는 `code-scripts/docgen.php`가 생성합니다. 코드를 바꾼 뒤 다시 생성하세요. 수동으로 고치면 덮어써집니다.
>
> 출처: `config/consent-age.php`

동의 연령 표: 각 나라에서 몇 살 미만이 미성년자로 간주되어 보호자 동의가 필요한지를 나타냅니다. 값은 제품 정책이며, 근거가 되는 국가 규정은 `config/consent-age-sources.php`에 적혀 있습니다. 목록에 없는 국가는 `default`를 사용합니다.

총 46개 항목.

## 설정 키

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `default` | — | 16 | `ages`에 없는 국가는 이 나이를 사용합니다 |

## 만 10세 이상

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `ages.TH` | — | 10 | — |

## 만 12세 이상

| 키 | 환경 변수 | 기본값 | 설명 |
|---|---|---|---|
| `ages.BR` | — | 12 | — |

## 만 13세 이상

AE, GB, IM, PR

## 만 14세 이상

AT, ES, TW

## 만 15세 이상

BL, GF, NC, SI

## 만 16세 이상

AD, AO, BA, BM, BW, CG, CU, DM, ET, GE, GT, HU, JO, KP, LC, LY, MK, MU, NF, NZ, PS, RW, SN, SX, TG, TO, UZ, WS

## 만 18세 이상

BB, LS, PH, ZA
