<h1>nomen-2026 (motyw domyślny)</h1>

Tło z gwiaździstym niebem + strony uwierzytelniania w stylu kart. To domyślny motyw; świeżo zainstalowana strona ma go od razu.

## Spis treści

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：页头导航、星野背景、页脚、移动端抽屉
│   ├── app.php            应用区：只出挂载点 + Vite 入口
│   └── admin-app.php      后台：同上，换 admin 入口
├── partials/footer.php
├── templates/landing.php  落地页模板（覆盖核心同名模板）
└── i18n/
```

## Cechy

- **Tło z gwiaździstym niebem**: `require Skins::template('_site_sky')` dołącza fragment z rdzenia i układa go w dolnej warstwie strony. Jeśli nie chcesz go mieć, nadpisz `_site_sky` pustym plikiem — to także przykład, że „motyw może nadpisywać współdzielone fragmenty”.
- **Jasny/ciemny**: `data-theme` wisi na tagu `<html>`, a w `style.css` są dwa zestawy zmiennych. Skrypt inline przy pierwszym ekranie zapobiega migotaniu.
- **Strony uwierzytelniania w stylu kart**: logowanie / rejestracja / weryfikacja dwuetapowa to wyśrodkowane karty; style pochodzą z CSS rdzenia, a motyw odpowiada tylko za układ.
- **Szufelka mobilna**: fragment `_mobile_menu`, po zalogowaniu z plakietką powiadomień.

## Co widzi użytkownik

- Strona główna: tytuł + podtytuł + dwa przyciski + bloki treści (bloki pochodzą z haka `homepage.sections`).
- Nagłówek: logo, nawigacja (`Nav::items()`), przełącznik języka (gdy przełączanie jest dozwolone), przełącznik motywu, ikona powiadomień.
- Stopka: wiersz praw autorskich (obsługuje `[tekst](link)`), linki do polityk, `Powered by Nomen`.

## Sugestie dostosowania

| Co zmienić | Gdzie |
| --- | --- |
| Kolory | Nadpisz zmienne CSS w dwóch miejscach: `:root` i `[data-theme="light"]` |
| Teksty / przyciski strony głównej | Panel administracyjny „Strona główna”, bez dotykania motywu |
| Usunięcie gwiaździstego nieba | Nadpisz szablon `_site_sky` |
| Stopka | Skopiuj `config/footer.example.php` do `config/footer.php` |
| Elementy nawigacji w nagłówku | Hak `nav.items`, nie zmieniaj układu |

## Pułapki

- **Nie myl `landing.php` z `home.php`**: pierwszy to własny szablon strony docelowej tego motywu, drugi to domyślna strona główna rdzenia. Gdy panel administracyjny przełącza stronę główną na „tryb domyślny”, używany jest `home.php`.
- **Nie dodawaj nagłówka PHP do `app.php` / `admin-app.php`**: komponenty Vue rysują własną nawigację; dodanie go ułoży dwie warstwy.
- **Po zmianach CSS pamiętaj o zmianie `?v=`**: numer wersji `style.css` jest zaszyty w układzie; jeśli zmienisz plik bez zmiany wersji, przeglądarka i CDN nadal będą serwować starą wersję.

## Kod źródłowy

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026)（Apache-2.0）
