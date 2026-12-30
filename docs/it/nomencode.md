<h1>NomenCode 3.7</h1>

L'implementazione PHP di NomenCode viene distribuita con il core e non può essere installata separatamente; l'analizzatore C è un daemon o un eseguibile opzionale. Il core comprende solo le forme native `{}` / `::`; la compatibilità con Markdown è gestita dal plugin Pages, e l'HTML può essere scritto direttamente dopo aver superato il filtro della lista bianca. La 2.0 ha aggiunto l'espansione dei template e le tabelle native; la 3.0 ha aggiunto l'HTML sicuro. L'analisi è eseguita da PHP per impostazione predefinita, e gli amministratori del sito possono anche installare il daemon o l'eseguibile NomenCode per passare all'analizzatore C più veloce. 3.7: i collegamenti non risolti mantengono la destinazione come href con il marcatore `?nc-redlink=1`, `@redirect` è 301 per impostazione predefinita e tag e funzioni sconosciuti emettono un avviso; i livelli del linguaggio sono in <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a> e le differenze complete in <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>.

## Inline

| Sintassi | Risultato |
| --- | --- |
| `{b}grassetto{/b}` | **grassetto** |
| `{i}corsivo{/i}` | *corsivo* |
| `{u}sottolineato{/u}` | <u>sottolineato</u> |
| `{s}barrato{/s}` | ~~barrato~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | pedice / apice |
| `{mark}evidenziato{/mark}` | <mark>evidenziato</mark> |
| `{small}testo piccolo{/small}` | <small>testo piccolo</small> |
| `{link:/w/start\|Inizio}` | [Inizio](/w/start) |
| `{url:https://example.com\|Sito web}` | [Sito web](https://example.com) |
| `{img:https://example.com/a.png\|Illustrazione}` | ![Illustrazione](https://example.com/a.png) |
| `{br}` | Interruzione di riga |

- I tag possono essere annidati: `{b}grassetto con {i}corsivo{/i}{/b}`. - I `{...}` non registrati vengono mostrati così come sono; non generano errori e non vengono eseguiti. - Per mostrare un `{b}` letterale, metti una barra rovesciata davanti alle parentesi graffe per eseguirne l'escape; il contenuto dei blocchi `::code` non viene analizzato. - Le destinazioni dei link supportano `plugin:slug`, `/percorso`, `#ancora` e `?query`; le altre destinazioni vengono risolte dall'hook `nomencode.link`, e quelle non risolte vengono mostrate come link rossi.

## Blocchi

Le costruzioni native a livello di blocco iniziano tutte con `::`:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- Il livello di annidamento dell'elenco dipende dal numero di `*` / `#`. - Un blocco di codice si scrive in tre parti: `::code php`, il contenuto e `::end`; i tag NomenCode all'interno del contenuto non vengono analizzati.

## Tabelle

Una tabella è racchiusa tra `::table` e `::end`, con le righe separate da `|`. La prima riga è l'intestazione; la seconda riga può essere una riga di allineamento: `:---` allinea a sinistra, `---:` allinea a destra, `:---:` centra. Le righe di allineamento non vengono mostrate nella pagina.

| Chiave | Descrizione |
| :--- | ---: |
| `engine` | Implementazione dell'analizzatore |
| `html` | Se l'HTML è consentito (`::html` e tag nudi) |

- Un `{link:...|...}` all'interno di una cella, o un `|` all'interno di un tag di codice, non divide la colonna. - Per una barra verticale letterale, esegui l'escape con una barra rovesciata davanti; l'analizzatore di tabelle la ripristina come barra verticale. - Le righe di tabella devono essere scritte all'interno di un blocco `::table`; una riga che inizia con `|` al di fuori di tale blocco resta un normale paragrafo.

## HTML sicuro

L'HTML può essere scritto direttamente nel contenuto; prima dell'output passa attraverso la lista bianca. Un tag a livello di blocco su una riga propria conta come un blocco HTML:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

I tag inline vengono incorporati nel testo come al solito; lo stesso vale per il contenuto dei template:

```text
温度 <b>26°C</b>，适合出门。
```

Puoi anche racchiudere una struttura esplicitamente con `::html` e `::end`, il che è adatto quando ci sono righe vuote all'interno o vuoi essere esplicito:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- I tag conservati includono paragrafi, intestazioni, elenchi, tabelle, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd` e `time`. - `script`, `style`, `iframe`, `object`, i controlli dei moduli, SVG e MathML vengono eliminati; anche gli attributi di evento (come `onclick`) e gli indirizzi `javascript:` / `data:` non vengono conservati. - Gli stili inline consentono solo proprietà come colore, bordo, spaziatura, larghezza/altezza e allineamento; i valori con `url()` o `expression` vengono eliminati. - Un blocco HTML nudo arriva fino a una riga vuota; `pre` fino a `</pre>` e i commenti fino a `-->`. Il loro contenuto viene consegnato alla lista bianca così com'è e non viene più analizzato come Markdown o NomenCode. - Un sito può disattivare l'HTML impostando `html` su `false` in `config/nomencode.php`; quando è disattivato, `::html` e i tag nudi vengono mostrati come codice. - L'elenco completo di tag, attributi, valori ed esempi si trova in [la documentazione HTML di NomenCode](https://nomenid.org/w/nomencode/html). - L'analizzatore C da riga di comando applica lo stesso filtro della lista bianca; aggiungi `--allow-html` quando elabori file locali scritti da te per produrre il contenuto di `::html` così com'è. Quando Nomen usa il motore C, i contenuti con HTML vengono ancora filtrati da PHP, per mantenere l'output coerente con le pagine Pages.

## Direttive

Le righe di controllo sono ancora una parte nativa di NomenCode:

```text
@redirect|target=/w/start
```

`@redirect` è una direttiva integrata del core. Scritta su una riga propria, decide come viene servita questa destinazione senza lasciare tracce nel contenuto. La destinazione può essere scritta come `target=` o come primo argomento posizionale; il codice di stato accetta queste forme:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

Quando non viene scritto alcun codice di stato, viene usato `redirect_status` da `config/nomencode.php`, con default 301. Le pagine Pages usano `NomenCode::redirect()` per ottenere destinazione e stato normalizzati; una destinazione non valida viene trattata come se non fosse scritta, e `way=temporary` delle pagine precedenti viene ancora riconosciuto.

Le direttive che potrebbero essere confuse con il testo devono portare `@`. Le direttive senza ambiguità possono essere registrate con la scrittura nuda attivata:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

La scrittura nuda si applica solo ai nomi registrati esplicitamente; direttive come `redirect` mantengono il `@`.

## Template

I template vengono chiamati con doppie parentesi graffe; gli argomenti sono separati da `|` e possono essere scritti come `键=值` o argomenti posizionali:

```text
{{Notice|type=warning|正文}}
```

Nel contenuto del template, `{{{name}}}` legge l'argomento della chiamata, e `{{{name|默认值}}}` usa il valore predefinito quando non ne viene passato alcuno:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- Il contenuto del template è fornito dall'hook `nomencode.template`; il core stesso non legge file e non esegue nulla. - Il plugin Pages tratta le pagine pubblicate sotto `templates/` come template: `{{Notice}}` legge la pagina `templates/notice`. - I template possono chiamare altri template; la profondità è 1–32 (predefinita 16), input e output sono limitati a 1 MiB, sono consentite al massimo 512 espansioni e il budget totale di espansione è di 4 MiB; oltre, viene conservato il testo originale e viene scritta una voce di log. - Gli argomenti dei template vengono valutati durante l'espansione; le direttive come `@redirect` scritte in un template vengono anch'esse prima generate e poi analizzate. - `{{{name}}}` ha significato solo all'interno del contenuto di un template; nel testo normale resta letterale.

## Usare un'intera pagina in Pages

Le pagine si possono scrivere in Markdown o NomenCode e Pages rileva il formato dal contenuto. `@nomencode` da solo su una riga è una dichiarazione e rende l'intera pagina con NomenCode; i titoli ricevono automaticamente le ancore e l'indice a destra segue di conseguenza. Senza dichiarazione decide il primo elemento Markdown o NomenCode nel contenuto. I template vengono ancora presi da `templates/`.

## Analizzatore

L'analisi usa PHP per impostazione predefinita e funziona subito dopo l'installazione. **Si consiglia di installare anche un analizzatore C**: con la stessa sintassi, analisi e rendering sono molto più veloci, soprattutto nei siti di documentazione dove intere pagine sono NomenCode; quando C non è disponibile o dà errore, il core ripiega su PHP per quella chiamata, senza influire sull'output della pagina.

Il modo più veloce è mantenere `nomencode daemon` residente: con il processo attivo e la configurazione già letta, un rendering è solo un singolo viaggio locale. Affidalo a un gestore di servizi come systemd, poi fai connettere Nomen a un socket Unix:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Senza daemon, puoi anche avviare un sottoprocesso `nomencode` ogni volta:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Su Windows, o quando il daemon gira su un'altra macchina, usa `endpoint` con `host:port`; `socket` ha la precedenza. Quando `engine` è `auto`, la presenza di uno qualsiasi tra `socket` / `endpoint` / `binary` attiva C.

- La pagina delle versioni mostra l'implementazione attuale: l'edizione PHP riporta la versione del linguaggio, ad es. `3.7 (PHP Edition)`; l'edizione C legge la versione direttamente da daemon o binario, ad es. `3.7 (C Edition)`, seguendo i cambiamenti, e il risultato viene memorizzato in cache per un giorno. - Se il daemon non può essere contattato, o restituisce lo stato 1 (un errore di analisi nel contenuto), quella chiamata passa a `binary`; se fallisce anche questo, ripiega su PHP. - Su host come i pannelli BaoTa che limitano `open_basedir` alla directory del sito, aggiungi la directory contenente il socket o la directory del binario alla lista consentita; altrimenti il core non vede i file e tratta tutto come PHP. - Il processo C è usato solo per l'analisi e il rendering; template, risoluzione dei link e cache restano responsabilità di PHP. - Quando un plugin registra tag o funzioni, Nomen usa automaticamente PHP, perché il processo C non può eseguire callback PHP. - L'HTML nudo e i blocchi `::html` sono sempre gestiti da PHP, garantendo l'applicazione del filtro della lista bianca. - Sia il daemon che i sottoprocessi girano con `--safe`: non viene letta alcuna configurazione del sito, non vengono espansi template da file e non vengono eseguiti Module. - Il core non fornisce Module. I siti che necessitano di Module usano da soli la riga di comando di NomenCode e scrivono `"modules_enabled": true` nella loro configurazione, oppure aggiungono `--allow-modules` in esecuzione; i Module non si avviano se non è presente nessuno dei due.

## Estensioni plugin

### Dichiarazione nel manifest

Un plugin può registrarsi direttamente in `plugin.json` senza modificare il core:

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

Una volta attivato il plugin e collegato il suo autoloader, il core li registra. I callback dei tag sono `($inner, $context)` e i callback delle funzioni sono `($args, $context)`; una funzione senza argomenti può essere scritta come `{references}` o `{references:}`. Le descrizioni dei campi sono in [i campi del manifest](/w/local-docs/plugin-dev/manifest#nomencode).

### Un esempio Cite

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

Scrivi `{ref}来源一{/ref}` nel contenuto e `{references}` alla fine. I tag con stato dovrebbero restituire `0` da `nomencode.render.cache.ttl`, oppure mettere la pagina / la richiesta in `context` e nella chiave di cache; altrimenti il secondo rendering colpisce direttamente la cache e l'elenco dei riferimenti non si aggiorna mai.

### Registrazione dei tag

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Utilizzo: `{badge}新{/badge}`.

- Restituire una stringa: viene prodotta dopo l'escape come testo normale. - Restituire `['html' => '...']`: viene prodotta così com'è; il plugin è responsabile dell'escape. - I nomi dei tag possono contenere solo lettere minuscole, cifre e trattini.

### Registrazione delle funzioni

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Utilizzo: `{upper:abc}`. Gli argomenti vengono divisi da `|` e gli spazi bianchi circostanti vengono eliminati.

### Hook

| Hook | Scopo |
| --- | --- |
| `nomencode.link` | Risolve una destinazione di link interno in un URL; restituire `null` significa che non è stata risolta |
| `nomencode.template` | Fornisce il contenuto del template; gli argomenti sono il nome del template e il contesto, restituire `null` significa che il template non esiste |
| `nomencode.template.signature` | Versione del contenuto del template; quando cambia, le vecchie cache di analisi / rendering vengono invalidate |
| `nomencode.tags` | Aggiunge alla tabella dei tag, restituendo `name => callable` |
| `nomencode.functions` | Aggiunge alla tabella delle funzioni, restituendo `name => callable` |
| `nomencode.render` | Modifica il risultato prima che venga prodotto l'intero HTML |
| `nomencode.render.cache.ttl` / `.key` | Cache di rendering; restituire `0` la disattiva, e la chiave deve includere il contesto che influisce sull'output |
| `nomencode.link.cache.ttl` / `.key` | Cache di risoluzione dei link, stesse regole di cui sopra |
| `nomencode.parse` | Riscrive il risultato dell'analisi della direttiva dopo che è stato prodotto |
| `nomencode.directives` | Aggiunge alla tabella delle direttive `@` |

## Sicurezza

- L'output di tag, funzioni e link nativi viene sottoposto a escape per impostazione predefinita; solo quando un plugin restituisce esplicitamente `['html' => ...]` viene prodotto così com'è. - I link esterni consentono solo `http` / `https` / `mailto` e indirizzi relativi al sito; `javascript:` e `data:` non diventano mai link. - I `{...}` non registrati e i tag HTML vengono trattati come testo; l'HTML entra solo attraverso `::html` e passa la lista bianca.

## Cache

- I risultati dell'analisi delle direttive e dell'espansione dei template vengono memorizzati in cache per hash del contenuto, un'ora per impostazione predefinita; la versione del template entra nella chiave di cache. - I risultati del rendering e la risoluzione dei link vengono memorizzati in cache separatamente, un'ora per impostazione predefinita; il contesto entra nella chiave di cache. - Se i tuoi tag restituiscono contenuti diversi per utente / richiesta, restituisci `0` da `nomencode.render.cache.ttl`, oppure aggiungi il tuo contesto a `nomencode.render.cache.key`.
