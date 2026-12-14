# config/consent-age.php

> Diese Seite wird von `code-scripts/docgen.php` erzeugt; nach Codeänderungen einfach neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/consent-age.php`

Die Tabelle des Einwilligungsalters: ab welchem Alter eine Person in einem Land als minderjährig gilt und die Zustimmung eines Erziehungsberechtigten benötigt. Die Werte sind Produktpolitik; die zugrunde gelegten nationalen Regelungen stehen in `config/consent-age-sources.php`. Nicht gelistete Länder verwenden `default`.

Insgesamt 46 Einträge.

## Konfigurationsschlüssel

| Schlüssel | Umgebungsvariable | Standard | Beschreibung |
|---|---|---|---|
| `default` | — | 16 | Länder, die nicht in `ages` gelistet sind, verwenden dieses Alter |

## Ab 10 Jahren

| Schlüssel | Umgebungsvariable | Standard | Beschreibung |
|---|---|---|---|
| `ages.TH` | — | 10 | — |

## Ab 12 Jahren

| Schlüssel | Umgebungsvariable | Standard | Beschreibung |
|---|---|---|---|
| `ages.BR` | — | 12 | — |

## Ab 13 Jahren

AE, GB, IM, PR

## Ab 14 Jahren

AT, ES, TW

## Ab 15 Jahren

BL, GF, NC, SI

## Ab 16 Jahren

AD, AO, BA, BM, BW, CG, CU, DM, ET, GE, GT, HU, JO, KP, LC, LY, MK, MU, NF, NZ, PS, RW, SN, SX, TG, TO, UZ, WS

## Ab 18 Jahren

BB, LS, PH, ZA
