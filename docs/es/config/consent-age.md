# config/consent-age.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla al cambiar código; las ediciones manuales se sobrescribirán.
>
> Fuente: `config/consent-age.php`

La tabla de edad de consentimiento: por debajo de qué edad una persona en un país se considera menor y necesita el consentimiento de un tutor. Los valores son política de producto; las regulaciones nacionales en las que se basan están escritas en `config/consent-age-sources.php`. Los países no listados usan `default`.

46 entradas en total.

## Claves de configuración

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `default` | — | 16 | los países no listados en `ages` usan esta edad |

## A partir de 10 años

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `ages.TH` | — | 10 | — |

## A partir de 12 años

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `ages.BR` | — | 12 | — |

## A partir de 13 años

AE, GB, IM, PR

## A partir de 14 años

AT, ES, TW

## A partir de 15 años

BL, GF, NC, SI

## A partir de 16 años

AD, AO, BA, BM, BW, CG, CU, DM, ET, GE, GT, HU, JO, KP, LC, LY, MK, MU, NF, NZ, PS, RW, SN, SX, TG, TO, UZ, WS

## A partir de 18 años

BB, LS, PH, ZA
