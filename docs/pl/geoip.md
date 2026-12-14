<h1>GeoIP</h1>

Wyszukuje kraj i lokalizację na podstawie IP; używane w dwóch miejscach: wstępne wypełnianie kraju na stronie rejestracji (wymaga włączenia funkcji `country`) i wyświetlanie lokalizacji logowania w dzienniku aktywności.

**Zależność i baza danych nie są w pakiecie wydania** — musisz je zainstalować samodzielnie. Bez nich funkcja po cichu ulega degradacji; strony działają normalnie.

## Trzy kroki

```bash
# 1. 装库（别装 2.x，names 为 null 时会 fatal）
composer require geoip2/geoip2:^3.4

# 2. 下 mmdb（要 MaxMind 账号，GeoLite2 免费）
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

# 3. 看状态
# 管理员打开 /special/geoip
```

Plugin domyślnie jest w `enabled`. Umieść mmdb w `data/`, **nie w `public/`**.

## Zachowanie przy degradacji

| Sytuacja | Zachowanie |
| --- | --- |
| Plugin nieaktywny | brak wstępnego wypełniania; dziennik pokazuje «nieznana lokalizacja» |
| `geoip2` nie zainstalowany | tak samo; `/special/geoip` pokazuje brak biblioteki |
| mmdb brakuje / uszkodzony | tak samo; w dzienniku jest `[GeoIP]` |
| Intranet / lokalne IP | «lokalna» lub «nieznana lokalizacja» |

**Rejestracja i logowanie nie są dotknięte**; to tylko jedna funkcja wygody mniej.

## Szczegóły

Wersje zależności, aktualizacje mmdb, prawdziwe IP za CDN, uwagi o prywatności: zobacz [oficjalny plugin / GeoIP](plugins/geoip.nomen).
