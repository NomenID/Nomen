<h1>Pagine di amministrazione</h1>

L'interfaccia di amministrazione è un'applicazione Vue a pagina singola; le pagine dei plugin restano **HTML restituito dal server**: il frontend recupera `{title, description, tabs, body}` da `/api/admin/plugin/<slug>` e inserisce `body` nel pannello. Quindi un plugin non deve conoscere Vue; gli basta produrre HTML.

## Registrazione

Scrivi nel manifest:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

Oppure scrivi codice in `boot` (equivalente):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Campo | Descrizione |
| --- | --- |
| `title` | Nome della pagina, scritto come frase inglese originale; al rendering passa da `t()` |
| `description` | La riga di descrizione sotto il nome della pagina; passa anch'essa da `t()` |
| `handler` | Restituisce una stringa HTML |
| `menu` | Stringa = testo del menu; `false` = non entra nel menu, accessibile solo direttamente a `/admin/<slug>` |
| `ability` | Facoltativo. Capacità richiesta per vedere la pagina e chiamare gli endpoint dati (ad esempio `bookmarks.manage`); se omessa si richiede solo `admin.access`. Menu, `/api/admin/plugin/<slug>` e controller vengono bloccati tutti da essa |
| `group` | Nome del gruppo della barra laterale; se non indicato, viene elencato insieme alle pagine del core |
| `order` | Più è piccolo, più sta in alto; le pagine del core usano 10–30 |

slug può contenere solo `a-z`, `0-9` e trattini; se scritto male comparirà una voce nei log e la pagina non verrà registrata. Quando registri da solo le rotte per gli endpoint POST dei moduli, aggiungi lo stesso middleware di capacità; non mettere il controllo solo sugli endpoint della pagina.

## Schede

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

Quando c'è `tabs`, `handler` non viene più usato. Il frontend cambia scheda cambiando `?tab=<id>` e richiedendo di nuovo il JSON, quindi l'handler di ogni scheda deve poter fare il rendering in modo indipendente.

## Moduli

Aggiungi `data-admin-ajax` al modulo; l'invio è gestito dall'interfaccia: fa POST alla `action` del modulo e, al successo, il pannello si aggiorna automaticamente.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Per mostrare prima una finestra di conferma: `data-admin-confirm="Delete this bookmark?"` (il testo viene escapato, quindi scrivi direttamente il testo).
- Per tornare a una pagina di amministrazione dopo l'elaborazione: metti nel modulo `<input type="hidden" name="_return" value="admin">` e gestiscilo tu nel controller.
- **CSRF è obbligatorio**: `Csrf::field()` emette un campo nascosto; nella funzione di gestione `Csrf::verify()`.
- I link verso `/admin/...` sono gestiti dalla SPA; ai link esterni aggiungi `target="_blank"`.

## Stili

L'amministrazione include un set di classi; usale direttamente, non copiarne un altro:

| Classe | Uso |
| --- | --- |
| `a-card` | Contenitore di card bianco |
| `a-table` | Tabella |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Pulsanti |
| `a-input` / `a-select` / `a-textarea` | Controlli dei moduli |
| `a-field` | Involucro etichetta + controllo |
| `a-tabs` | Barra delle schede |
| `a-empty` | Stato vuoto |

Servono CSS / JS extra:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Entrambi vengono emessi solo nel layout di amministrazione. I percorsi sono relativi alla radice del sito, non alla directory del plugin.

## Modificare le pagine del core nell'amministrazione

Ogni elenco nell'amministrazione espone un `filter`; i plugin possono aggiungere dati (senza rimuovere la semantica dei campi del core):

| Hook | Riceve | Aggiunge |
| --- | --- | --- |
| `admin.menu.items` | Voci del menu laterale | Voci di menu personalizzate (quelle che non entrano nel registro `pages`) |
| `admin.dashboard.stats` | Numeri delle statistiche della pagina di riepilogo | Sottrarre gli account speciali secondo i criteri del sito |
| `admin.dashboard.cards` | Card delle statistiche del riepilogo | Card contatore proprie del plugin |
| `admin.dashboard.online` | Utenti online | Filtrare l'elenco degli online |
| `admin.dashboard.recent_logs` | Attività recenti | Filtrare i log recenti |
| `admin.dashboard.site` | Blocco info del sito nel riepilogo | Integrazioni come stato di esecuzione, versione |
| `admin.dashboard.news` | Card notizie del riepilogo | Annunci / novità propri del plugin |
| `admin.dashboard.data` | Tutto il pacchetto del riepilogo | Ultima rete di sicurezza: modificare campi o paginazione |
| `admin.site_health.tests` | Elenco dei test di salute del sito | Controlli di salute propri del plugin |
| `admin.users.query` | Query dell'elenco utenti | Aggiungere `where` / `from` / `order` |
| `admin.users.filters` | Opzioni di filtro dell'elenco utenti | Aggiungere opzioni di filtro |
| `admin.users.sorts` | Opzioni di ordinamento dell'elenco utenti | Aggiungere modalità di ordinamento |
| `admin.users.rows` | Righe dell'elenco utenti | Una colonna di dati per ogni utente |
| `admin.users.data` | Tutto il pacchetto dell'elenco utenti | Ultima rete di sicurezza: modificare campi o paginazione |
| `admin.user.detail` | Payload del dettaglio utente | Aggiungere un blocco alla pagina di dettaglio |
| `admin.apps.list` / `admin.apps.detail` | Elenco / dettaglio app | Come sopra |
| `admin.logs.rows` | Righe del log attività | Come sopra |
| `admin.settings.data` | Dati della pagina impostazioni | Aggiungere una sezione alla pagina impostazioni |
| `admin.settings.saved` | Valori impostazioni salvati | Salvarli o pulire la cache di conseguenza |
| `admin.plugin.page.body` | HTML della pagina admin del plugin | Aggiungere elementi alle pagine di altri plugin (usato raramente) |

### Query dell'elenco utenti

`admin.users.query` riceve `select`, `from`, `where`, `params`, `order`, `limit`, `offset` e `search` / `filter` / `sort` / `page` e restituisce la stessa struttura. `where` è un array di frammenti SQL, `params` sono segnaposto nominati; `from` e `order` vengono inseriti nel SQL così come sono, il plugin garantisce da sé la sicurezza. Per filtrare su una tabella collegata usa `EXISTS`, non fare JOIN uno-a-molti, altrimenti il totale della paginazione si duplicherà. Aggiungi le opzioni di filtro in `admin.users.filters` e nella query aggiungi il `where` corrispondente in base a `filter`.

### Formato dei test di salute del sito

Ogni elemento aggiunto a `admin.site_health.tests`:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` li traduce il plugin stesso; il core si limita a classificarli e mostrarli.

Le voci di notizie del riepilogo (`admin.dashboard.news`) usano `{id, title, date, url, priority, summary}`; `priority` usa `security` / `critical` / `normal` / `feature`, che influenza solo il colore del badge.

Quando aggiungi campi a `admin.users.rows` fai attenzione: **non inserire valori sensibili**; gli elenchi dell'amministrazione vengono esportati in CSV.

## Un esempio completo

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

L'indirizzo di `save` non è una pagina `/admin/...` ma una normale route POST, registrata in `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

La destinazione POST di un modulo di amministrazione può essere un qualsiasi indirizzo; `data-admin-ajax` richiede solo che venga restituito JSON.
