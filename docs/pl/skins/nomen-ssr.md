<h1>nomen-ssr (lekka skórka)</h1>

Bez rozgwieżdżonego nieba, bez stosów kart — najpierw tekst, czytanie w wąskiej kolumnie. Strona główna i dokumentacja są generowane bezpośrednio przez PHP.

> **Od 2026-11-25 nie jest już dołączane do pakietu wydania.** W razie potrzeby zainstaluj je ręcznie: `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`, a następnie dodaj `nomen-ssr` do `enabled` w `config/skins.php`. Jeśli witryna została uaktualniona ze starszego pakietu, aktualizacja usunie starą kopię dołączoną do pakietu; jeśli nadal chcesz z niej korzystać, zainstaluj ją najpierw i dodaj `skins/nomen-ssr` do `protect` w `config/autoupdate.php`.

## Struktura

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：极简页头、窄栏正文、朴素页脚
│   ├── app.php            应用区（仍然要 Vue 外壳）
│   └── admin-app.php      后台
├── partials/footer.php
├── templates/home.php     覆盖核心首页，改成文字优先的版式
└── i18n/
```

## Cechy

- **`templates/home.php`** zastępuje domyślną stronę główną rdzenia: tytuł, jeden akapit opisu i kilka linków — bez kart możliwości i grup przycisków.
- **Bez rozgwieżdżonego nieba**: nie wykonuje `require` na `_site_sky`, więc tło strony to po prostu `--color-bg`.
- **Wąska kolumna**: `max-width` jest zwężony, a odstępy między wierszami większe — dobre do długich tekstów.
- **Nadal używa CSS rdzenia**: nie pisze osobnego arkusza stylów; przejście na nią zmienia tylko układ i wygląd strony głównej.

## Kiedy ją wybrać

- Witryna służy głównie do pisania dokumentacji (wraz z wtyczką Pages), a odwiedzający przychodzą czytać.
- Serwer jest słaby i chcesz ładować mniej (jej układ nie ma zbędnych ozdób).
- Nie podoba ci się ciemne rozgwieżdżone niebo.

## Różnice względem domyślnej skórki

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Tło z gwiazdami | Tak | Nie |
| Strona główna | Domyślna strona rdzenia (tytuł + przyciski + sekcje) | Zastąpiona układem stawiającym tekst na pierwszym miejscu |
| Strony logowania | Karty na środku | Te same style rdzenia, wąska kolumna |
| Stopka | Copyright + linki + Powered by | Te same trzy rzeczy, skromniej |
| Artefakty frontendu | Wymagane | **Wymagane** (obszar aplikacji i panel to Vue; tej części nie da się pominąć) |

**To nie jest skórka „bez JS”**: `/dashboard`, `/settings` i `/admin` to nadal aplikacje Vue typu single-page. Oszczędza się dekoracje pierwszego ekranu, a nie framework frontendu.

## Pułapki

- **Zastępuje `home.php`**: gdy administrator przełączy stronę główną na „stronę Pages” lub „niestandardowy szablon” z poziomu panelu, to zastąpienie przestaje działać.
- **Wąska kolumna + szerokie tabele**: duże tabele w dokumentacji przelewają się w poziomie; style Pages już to obsługują, ale przy własnych szablonach pamiętaj o `overflow-x: auto`.
- **Nie usuwaj `app.php`**: ktoś uznał, że „skórka SSR nie potrzebuje Vue”, i ją usunął, przez co `/dashboard` zaczął zwracać 500.

## Źródło

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr) (Apache-2.0)
