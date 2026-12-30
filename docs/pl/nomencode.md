<h1>NomenCode 3.7</h1>

Implementacja PHP NomenCode jest dostarczana wraz z rdzeniem (core) i nie można jej zainstalować osobno; parser C to opcjonalny demon lub plik wykonywalny. Rdzeń rozumie tylko natywne formy `{}` / `::`; zgodność z Markdown obsługuje wtyczka Pages, a HTML można pisać bezpośrednio po przejściu przez filtr listy białej. Wersja 2.0 dodała rozwijanie szablonów i natywne tabele; wersja 3.0 dodała bezpieczny HTML. Domyślnie parsowanie wykonuje PHP, a administratorzy witryny mogą także zainstalować demon lub plik wykonywalny NomenCode, aby przełączyć się na szybszy parser C. 3.7: nierozwiązane linki zachowują cel jako href ze znacznikiem `?nc-redlink=1`, `@redirect` ma domyślnie 301, a nieznane znaczniki i funkcje emitują ostrzeżenie; warstwy języka są w <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a>, a pełne różnice w <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>.

## W tekście

| Zapis | Wynik |
| --- | --- |
| `{b}pogrubienie{/b}` | **pogrubienie** |
| `{i}kursywa{/i}` | *kursywa* |
| `{u}podkreślenie{/u}` | <u>podkreślenie</u> |
| `{s}przekreślenie{/s}` | ~~przekreślenie~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | indeks dolny / indeks górny |
| `{mark}wyróżnienie{/mark}` | <mark>wyróżnienie</mark> |
| `{small}mały tekst{/small}` | <small>mały tekst</small> |
| `{link:/w/start\|Start}` | [Start](/w/start) |
| `{url:https://example.com\|Witryna}` | [Witryna](https://example.com) |
| `{img:https://example.com/a.png\|Ilustracja}` | ![Ilustracja](https://example.com/a.png) |
| `{br}` | Przerwanie wiersza |

- Tagi można zagnieżdżać: `{b}pogrubienie z {i}kursywą{/i}{/b}`. - Niezarejestrowane `{...}` są wyświetlane dosłownie; nie powodują błędu i nie są wykonywane. - Aby wyświetlić dosłowny `{b}`, postaw backslash przed nawiasami klamrowymi, aby je zmaskować (escape); zawartość bloków `::code` nie jest parsowana. - Cele linków obsługują `plugin:slug`, `/ścieżka`, `#kotwica` i `?zapytanie`; inne cele rozwiązuje hak (hook) `nomencode.link`, a nierozwiązane są wyświetlane jako czerwone linki.

## Bloki

Natywne konstrukcje na poziomie bloku zaczynają się wszystkie od `::`:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- Poziom zagnieżdżenia listy zależy od liczby `*` / `#`. - Blok kodu zapisuje się w trzech częściach: `::code php`, treść i `::end`; tagi NomenCode wewnątrz treści nie są parsowane.

## Tabele

Tabela jest otoczona przez `::table` i `::end`, a wiersze są oddzielane przez `|`. Pierwszy wiersz to nagłówek; drugi wiersz może być wierszem wyrównania: `:---` wyrównuje do lewej, `---:` wyrównuje do prawej, `:---:` centruje. Wiersze wyrównania nie są wyświetlane na stronie.

| Klucz | Opis |
| :--- | ---: |
| `engine` | Implementacja parsera |
| `html` | Czy HTML jest dozwolony (`::html` i nagie tagi) |

- `{link:...|...}` w komórce lub `|` wewnątrz tagu kodu nie dzieli kolumny. - W przypadku dosłownej pionowej kreski zmaskuj ją backslashem z przodu; parser tabeli przywraca ją jako pionową kreskę. - Wiersze tabeli muszą być zapisane wewnątrz bloku `::table`; wiersz zaczynający się od `|` poza takim blokiem pozostaje zwykłym akapitem.

## Bezpieczny HTML

HTML można pisać bezpośrednio w treści; przed wyjściem przechodzi przez listę białą. Tag na poziomie bloku w osobnym wierszu liczy się jako blok HTML:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

Tagi w tekście są osadzane w treści jak zwykle; tak samo treść szablonów:

```text
温度 <b>26°C</b>，适合出门。
```

Możesz także jawnie owinąć strukturę za pomocą `::html` i `::end`, co sprawdza się, gdy wewnątrz są puste wiersze lub chcesz być jednoznaczny:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- Zachowywane tagi obejmują akapity, nagłówki, listy, tabele, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd` i `time`. - `script`, `style`, `iframe`, `object`, elementy formularzy, SVG i MathML są usuwane; atrybuty zdarzeń (takie jak `onclick`) oraz adresy `javascript:` / `data:` również nie są zachowywane. - Style w tekście pozwalają tylko na właściwości takie jak kolor, obramowanie, odstępy, szerokość/wysokość i wyrównanie; wartości z `url()` lub `expression` są usuwane. - Nagi blok HTML biegnie do pustego wiersza; `pre` do `</pre>`, a komentarze do `-->`. Ich zawartość jest przekazywana do listy białej bez zmian i nie jest już parsowana jako Markdown ani NomenCode. - Witryna może wyłączyć HTML, ustawiając `html` na `false` w `config/nomencode.php`; po wyłączeniu `::html` i nagie tagi są wyświetlane jako kod. - Pełna lista tagów, atrybutów, wartości i przykładów znajduje się w [dokumentacji HTML NomenCode](https://nomenid.org/w/nomencode/html). - Parser C z linii poleceń stosuje ten sam filtr listy białej; dodaj `--allow-html` podczas przetwarzania lokalnych plików napisanych przez siebie, aby wyprowadzić zawartość `::html` bez zmian. Gdy Nomen używa silnika C, treści z HTML są nadal filtrowane przez PHP, aby wynik był spójny ze stronami Pages.

## Dyrektywy

Wiersze sterujące są nadal natywną częścią NomenCode:

```text
@redirect|target=/w/start
```

`@redirect` to wbudowana dyrektywa rdzenia. Zapisana w osobnym wierszu decyduje, jak ten adres jest obsługiwany, nie pozostawiając śladu w treści. Cel można zapisać jako `target=` lub jako pierwszy argument pozycyjny; kod statusu przyjmuje następujące formy:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

Gdy nie zapisano kodu statusu, używany jest `redirect_status` z `config/nomencode.php`, domyślnie 301. Strony Pages używają `NomenCode::redirect()`, aby uzyskać znormalizowany cel i status; nieprawidłowy cel jest traktowany jak nieobecny, a `way=temporary` ze starszych stron jest nadal rozpoznawany.

Dyrektywy, które można pomylić z tekstem, muszą nosić `@`. Jednoznaczne dyrektywy można rejestrować z włączonym nagim zapisem:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

Nagi zapis dotyczy tylko jawnie zarejestrowanych nazw; dyrektywy takie jak `redirect` zachowują `@`.

## Szablony

Szablony są wywoływane za pomocą podwójnych nawiasów klamrowych; argumenty są oddzielane przez `|` i mogą być zapisane jako `键=值` lub argumenty pozycyjne:

```text
{{Notice|type=warning|正文}}
```

W treści szablonu `{{{name}}}` czyta argument wywołania, a `{{{name|默认值}}}` używa wartości domyślnej, gdy żadna nie jest przekazana:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- Treść szablonu dostarcza hak `nomencode.template`; sam rdzeń nie czyta plików i niczego nie wykonuje. - Wtyczka Pages traktuje opublikowane strony pod `templates/` jako szablony: `{{Notice}}` czyta stronę `templates/notice`. - Szablony mogą wywoływać inne szablony; głębokość wynosi 1–32 (domyślnie 16), wejście i wyjście są ograniczone do 1 MiB, dozwolone jest maksymalnie 512 rozwinięć, a całkowity budżet rozwinięć to 4 MiB; powyżej tego zachowywany jest oryginalny tekst i zapisywany wpis dziennika. - Argumenty szablonu są obliczane podczas rozwijania; dyrektywy takie jak `@redirect` zapisane w szablonie również są najpierw generowane, a potem parsowane. - `{{{name}}}` ma znaczenie tylko wewnątrz treści szablonu; w zwykłej treści pozostaje dosłowne.

## Używanie całej strony w Pages

Strony można pisać w Markdownie lub NomenCode, a Pages rozpoznaje format po treści. `@nomencode` samo w linii to deklaracja i cała strona jest renderowana jako NomenCode; nagłówki automatycznie otrzymują kotwice, a spis treści po prawej podąża za nimi. Bez deklaracji decyduje pierwsza cecha Markdown lub NomenCode w treści. Szablony są nadal pobierane z `templates/`.

## Parser

Parsowanie domyślnie używa PHP i działa zaraz po instalacji. **Zaleca się również zainstalowanie parsera C**: przy tej samej składni parsowanie i renderowanie są znacznie szybsze, najbardziej widoczne na stronach dokumentacji, gdzie całe strony to NomenCode; gdy C jest niedostępny lub zgłasza błąd, rdzeń dla tego wywołania wraca do PHP, nie wpływając na wynik strony.

Najszybszym sposobem jest utrzymywanie `nomencode daemon` w pamięci: przy żywym procesie i wczytanej konfiguracji jedno renderowanie to tylko jedna lokalna podróż w obie strony. Powierz go menedżerowi usług, takiemu jak systemd, i pozwól Nomen połączyć się z gniazdem Unix:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Bez demona można też każdorazowo uruchamiać podproces `nomencode`:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

W systemie Windows lub gdy demon działa na innej maszynie, użyj `endpoint` z `host:port`; `socket` ma pierwszeństwo. Gdy `engine` ma wartość `auto`, obecność któregokolwiek z `socket` / `endpoint` / `binary` aktywuje C.

- Strona wersji pokazuje bieżącą implementację: edycja PHP podaje wersję języka, np. `3.7 (PHP Edition)`; edycja C odczytuje wersję bezpośrednio z demona lub binarnego pliku, np. `3.7 (C Edition)`, podążając za zmianami, a wynik jest buforowany przez jeden dzień. - Jeśli demon nie może zostać połączony lub zwraca status 1 (błąd parsowania w treści), to wywołanie przechodzi na `binary`; jeśli to również zawiedzie, wraca do PHP. - Na hostach takich jak panele BaoTa, które ograniczają `open_basedir` do katalogu witryny, dodaj katalog zawierający socket lub katalog binarny do listy dozwolonych; w przeciwnym razie rdzeń nie widzi plików i traktuje wszystko jako PHP. - Proces C jest używany tylko do parsowania i renderowania; szablony, rozwiązywanie linków i buforowanie pozostają zadaniem PHP. - Gdy wtyczka rejestruje tagi lub funkcje, Nomen automatycznie używa PHP, ponieważ proces C nie może wykonywać wywołań zwrotnych PHP. - Nagi HTML i bloki `::html` są zawsze obsługiwane przez PHP, co gwarantuje zastosowanie filtra listy białej. - Zarówno demon, jak i podprocesy działają z `--safe`: nie jest odczytywana konfiguracja witryny, nie są rozwijane szablony plików ani wykonywane Modules. - Rdzeń nie dostarcza Modules. Witryny potrzebujące Modules same korzystają z linii poleceń NomenCode i zapisują `"modules_enabled": true` w swojej konfiguracji lub dodają `--allow-modules` podczas działania; Modules nie uruchamiają się, gdy żadne z nich nie występuje.

## Rozszerzenia wtyczek

### Deklaracja w manifeście

Wtyczka może zarejestrować się bezpośrednio w `plugin.json` bez zmiany rdzenia:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

Po włączeniu wtyczki i podłączeniu jej autoloadera rdzeń je rejestruje. Wywołania zwrotne tagów to `($inner, $context)`, a wywołania zwrotne funkcji to `($args, $context)`; funkcja bez argumentów może być zapisana jako `{references}` lub `{references:}`. Opisy pól znajdują się w [polach manifestu](/w/local-docs/plugin-dev/manifest#nomencode).

### Przykład Cite

```php
final class Refs
{
    /** @var array<string, array<int, string>> */
    private static array $items = [];

    public static function tag(string $inner, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        self::$items[$page][] = $inner;

        return ['html' => '<sup class="cite">' . count(self::$items[$page]) . '</sup>'];
    }

    public static function list(array $args, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        $html = '<ol class="cite-list">';
        foreach (self::$items[$page] ?? [] as $item) {
            $html .= '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
        }

        return ['html' => $html . '</ol>'];
    }
}
```

Napisz `{ref}来源一{/ref}` w treści i `{references}` na końcu. Tagi ze stanem powinny zwracać `0` z `nomencode.render.cache.ttl` lub umieszczać stronę / żądanie w `context` i kluczu bufora; w przeciwnym razie drugie renderowanie bezpośrednio trafia w bufor, a lista odniesień nigdy się nie aktualizuje.

### Rejestrowanie tagów

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Użycie: `{badge}新{/badge}`.

- Zwrócenie łańcucha: wyprowadzane po zmaskowaniu jako zwykły tekst. - Zwrócenie `['html' => '...']`: wyprowadzane bez zmian; wtyczka odpowiada za maskowanie. - Nazwy tagów mogą zawierać tylko małe litery, cyfry i łączniki.

### Rejestrowanie funkcji

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Użycie: `{upper:abc}`. Argumenty są dzielone przez `|`, a otaczające białe znaki są usuwane.

### Haki

| Hak | Cel |
| --- | --- |
| `nomencode.link` | Rozwiązuje wewnętrzny cel linku na URL; zwrócenie `null` oznacza, że nie został rozwiązany |
| `nomencode.template` | Dostarcza treść szablonu; argumentami są nazwa szablonu i kontekst, zwrócenie `null` oznacza, że szablon nie istnieje |
| `nomencode.template.signature` | Wersja treści szablonu; gdy się zmieni, stare bufory parsowania / renderowania tracą ważność |
| `nomencode.tags` | Uzupełnia tabelę tagów, zwracając `name => callable` |
| `nomencode.functions` | Uzupełnia tabelę funkcji, zwracając `name => callable` |
| `nomencode.render` | Modyfikuje wynik przed wyprowadzeniem całego HTML |
| `nomencode.render.cache.ttl` / `.key` | Bufor renderowania; zwrócenie `0` go wyłącza, a klucz musi zawierać kontekst wpływający na wynik |
| `nomencode.link.cache.ttl` / `.key` | Bufor rozwiązywania linków, te same zasady jak wyżej |
| `nomencode.parse` | Przepisuje wynik parsowania dyrektywy po jego wytworzeniu |
| `nomencode.directives` | Uzupełnia tabelę dyrektyw `@` |

## Bezpieczeństwo

- Wyniki natywnych tagów, funkcji i linków są domyślnie maskowane; tylko gdy wtyczka jawnie zwróci `['html' => ...]`, wynik jest wyprowadzany bez zmian. - Zewnętrzne linki dopuszczają tylko `http` / `https` / `mailto` i adresy względne witryny; `javascript:` i `data:` nigdy nie stają się linkami. - Niezarejestrowane `{...}` i tagi HTML są traktowane jako tekst; HTML wchodzi tylko przez `::html` i przechodzi przez listę białą.

## Buforowanie

- Wyniki parsowania dyrektyw i rozwijania szablonów są buforowane według hasha treści, domyślnie przez godzinę; wersja szablonu trafia do klucza bufora. - Wyniki renderowania i rozwiązywanie linków są buforowane osobno, domyślnie przez godzinę; kontekst trafia do klucza bufora. - Jeśli twoje tagi zwracają różną treść dla każdego użytkownika / żądania, zwróć `0` z `nomencode.render.cache.ttl` lub dodaj własny kontekst do `nomencode.render.cache.key`.
