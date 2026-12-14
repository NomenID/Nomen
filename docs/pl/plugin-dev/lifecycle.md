<h1>Włączanie, wyłączanie, odinstalowywanie, aktualizowanie</h1>

Umieszczenie katalogu wtyczki w `plugins/` oznacza tylko „zainstalowano". To, kiedy wykonywana jest logika instalacji i kiedy czyszczona jest konfiguracja, określają następujące cztery polecenia:

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` modyfikuje tablicę `enabled` w `config/plugins.php` i przed zmianą zostawia kopię `config/plugins.php.bak`. Komentarze i inne ustawienia w pliku pozostają bez zmian. Ręczna edycja tego pliku również włącza wtyczkę, ale pomija migracje i wywołania zwrotne cyklu życia.

## Co robi enable

1. Sprawdza `requires`: wersja Nomen, rozszerzenia PHP i zależności w `requires.plugins` muszą być już włączone.
1. Uruchamia `plugins/<slug>/database/migrations/*.sql`.
1. Przy pierwszym włączeniu wywołuje `lifecycle.install` z manifestu, a następnie `lifecycle.enable`.
1. Zapisuje slug w `config/plugins.php`.
1. Odnotowuje zainstalowaną wersję i czas w `config/plugins/state.json`.

Niepowodzenie któregokolwiek kroku przerywa proces i `enabled` nie zostanie zapisane. Przy nieudanej migracji błąd SQL jest wypisywany bez zmian; najpierw popraw SQL, potem spróbuj ponownie.

## Co robi disable

Wywołuje `lifecycle.disable`, a następnie usuwa slug z `enabled`. **Dane i ustawienia zostają zachowane**; ponowne `enable` nie uruchomi `install` ponownie (numer wersji nadal jest w `state.json`).

## Co robi uninstall

Najpierw trzeba wykonać `disable`, inaczej polecenie zostanie odrzucone. Wywołuje `lifecycle.uninstall($purge)`. Polecenie **nie usuwa katalogu wtyczki**; katalog z kodem usuwasz sam (albo czyści go proces wdrażania/pakowania):

- Domyślnie usuwany jest tylko kod wtyczki; `config/plugins/<slug>.json` i `<slug>.settings.json` zostają zachowane.
- Dopiero z `--purge` te dwa pliki konfiguracji witryny zostają usunięte, a wpis znika z `state.json`.
- **Tabele danych nigdy nie są usuwane automatycznie.** Jedno pomyłkowe wykonanie nie powinno zabrać lat danych; żeby wyczyścić tabele, napisz własny SQL.

## Co robi upgrade

Porównuje po kolei wersję zapisaną w `state.json` z `version` w `plugin.json`:

1. Przetwarzana jest tylko wyższa wersja; downgrade i ta sama wersja są pomijane.
1. Uruchamia nowo dodane migracje.
1. Wywołuje `lifecycle.upgrade($from, $to)`.
1. Aktualizuje `state.json` i wyzwala `plugin.upgraded`.

Bez podania slug aktualizowane są wszystkie włączone wtyczki. Automatyczna aktualizacja rdzenia przy okazji uruchamia migracje wtyczek, ale nie wywołuje zwrotnego `lifecycle.upgrade`; gdy wtyczka musi przenosić dane między własnymi wersjami, po aktualizacji wykonaj dodatkowe `php bin/nomen plugins upgrade`.

## Plik stanu

`config/plugins/state.json`:

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

Plik podąża za witryną, nie leży w katalogu wtyczki; nie ginie przy nadpisaniu ani ponownej instalacji wtyczki. Usunięcie tego pliku jest równoznaczne z „zapomnieniem, co zostało zainstalowane"; następne `enable` uruchomi `install` ponownie.

## Haki cyklu życia

Akcje takie jak włączanie/wyłączanie są także zdarzeniami na zewnątrz; inne wtyczki mogą na nie reagować:

| Hak | Kiedy | Parametry |
| --- | --- | --- |
| `plugin.installed` | Po pierwszym włączeniu, po wywołaniu zwrotnym `install` | `slug, manifest` |
| `plugin.enabled` | Włączenie zakończone, `enabled` zapisane | `slug, manifest, firstTime` |
| `plugin.disabled` | Wyłączenie zakończone | `slug, manifest` |
| `plugin.uninstalled` | Po odinstalowaniu | `slug, purge` |
| `plugin.upgraded` | Uaktualnienie wersji zakończone | `slug, from, to, manifest` |

Uwaga przy pisaniu wywołań zwrotnych: te haki są wyzwalane tylko w wierszu poleceń (lub w podłączonych później operacjach w tle); nie zakładaj, że istnieje zalogowany użytkownik.

## Wycofywanie zmian

- Włączenie zepsuło coś: wykonaj `php bin/nomen plugins disable <slug>` albo przywróć `plugins.php.bak`.
- Migracja zepsuła coś: plik migracji jest już odnotowany w tabeli `plugin_migrations`, więc zmiana SQL nie uruchomi go ponownie. Najpierw ręcznie cofnij strukturę tabeli, potem usuń odpowiedni wiersz z `plugin_migrations` i wykonaj `enable` ponownie.
- Aktualizacja zepsuła coś: przywróć katalog wtyczki starszej wersji, zmień `installed_version` w `state.json` z powrotem na stary numer wersji i wykonaj jeszcze raz `plugins upgrade` (gdy starsza wersja nie ma odpowiadającej migracji, zostanie po prostu pominięta).
