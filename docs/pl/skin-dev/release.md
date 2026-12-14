<h1>Wydawanie skórki</h1>

Skórka to niezależny projekt: własne repozytorium, własny numer wersji, własna licencja, niezwiązane z tempem wydań rdzenia.

## Numery wersji

`major.minor.patch`, zapisywany w `version` w `skin.json`:

| Cyfra | Kiedy zwiększać |
| --- | --- |
| `patch` | Zmiany kolorów, poprawki układu, zmiany tekstów |
| `minor` | Dodawanie rzeczy: nowe nadpisania szablonów, nowe opcje konfiguracji, nowe partials |
| `major` | Zmieniła się struktura układu albo układ obsługiwany przez starszy rdzeń nie jest już wspierany |

## Manifest

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` zawiera **oryginalne zdanie angielskie**; podczas renderowania przechodzi przez `t()`, a tłumaczenia znajdują się w `i18n/<język>.json`.
- `license` to identyfikator SPDX, zgodny z pełnym tekstem `LICENSE` w katalogu.
- `slug` to po prostu nazwa katalogu; nie trzeba go umieszczać w manifeście.

## Zasady włączania

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` to domyślna skórka witryny; zmienna środowiskowa `DEFAULT_SKIN` ma pierwszeństwo.
- `enabled` to lista dozwolonych skórek; strona ustawień użytkownika wymienia tylko je. Pominięcie całego klucza oznacza brak ograniczeń.
- Gdy **`default` wskazuje skórkę, która nie istnieje, automatycznie spada do pierwszej dostępnej na liście**, więc witryna nie wyświetli białego ekranu.
- Własny wybór użytkownika ma pierwszeństwo: ustawienia konta → cookie → domyślna skórka witryny. Dlatego gdy administrator witryny zmieni domyślną skórkę, starzy użytkownicy nadal widzą tę, którą wybrali.

## Instalowanie

Pobierz zip z Release, rozpakuj do `skins/` witryny, upewnij się, że `skins/example/skin.json` istnieje; następnie wpisz `example` do `enabled`.

CSS / JS znajdują się we własnym katalogu `assets/` skórki; rdzeń serwuje je spod `/skin-assets/example/`, nie trzeba ich kopiować do `public/`. Adresy generuj w układzie za pomocą `Skins::assetUrl($self, 'file.css')`.

## Przed wydaniem

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

Następnie ręcznie kliknij przez tę listę kontrolną:

- [ ] Strona główna (raz dla każdego z trzech trybów)
- [ ] `/login` `/register` (formularze da się wysłać)
- [ ] `/special/version` `/special/lang`
- [ ] `/dashboard` `/settings` po zalogowaniu (układ `app`)
- [ ] `/admin` (układ `admin-app`)
- [ ] Jasny i ciemny — każdy raz
- [ ] RTL raz po arabsku
- [ ] Raz na szerokości telefonu

## Committowanie i wydawanie

```bash
git tag v1.0.0
git push origin main --tags
```

Release opisuj w kategoriach **widocznych zmian** („strona logowania zmieniła się w dwie kolumny, które na wąskich ekranach układają się jedna pod drugą"), a nie tytułów commitów. Skórka nie potrzebuje osobnej witryny pobierania; `git clone` to sposób instalacji.

## Dołączanie do pakietu rdzenia

Spośród oficjalnych skórek tylko `nomen-2026` jest obecnie dołączany do pakietu wydania (`nomen-ssr` od 2026-11-25 przechodzi na instalację ręczną). Aby skórka zewnętrzna trafiła do pakietu, trzeba zmienić `$bundledSkins` w `code-scripts/build-dist.php` rdzenia i zaakceptować, że „każda nowa witryna będzie ją miała". Generalnie niezalecane — skórka to wybór wyglądu; lepiej, żeby właściciel witryny sklonował ją sam.

## Sprawdź ponownie po aktualizacji rdzenia

Gdy rdzeń dodaje nowe zmienne układu, hooki lub szablony, skórka może wymagać zmian. Po aktualizacji przejdź powyższą ręczną listę kontrolną, zwracając uwagę na:

- Czy meta tagi w nagłówku strony nadal są (czy zmieniono hook `layout.head`)
- Czy strony wtyczek nadal renderują się poprawnie (czy zmienił się łańcuch wyszukiwania szablonów wtyczek)
- Czy panel administracyjny nadal działa (ścieżki zasobów w układzie `admin-app`)

**Zepsuta skórka zwykle wygląda groźnie** (błąd 500 na całej witrynie albo zniknięcie wszystkich stylów), dlatego oficjalne skórki trzeba testować razem z aktualizacją rdzenia.
