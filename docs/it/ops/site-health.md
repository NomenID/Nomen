<h1>Salute del sito</h1>

La pagina «Salute del sito» dell'amministrazione (`/admin/site-health`) riunisce in un unico elenco di controllo: PHP, estensioni, database, migrazioni, permessi delle directory, attività pianificate, email, indirizzo del sito, cache, aggiornamenti automatici, supporto Nomen, Opcache, disco, hashing delle password e dipendenze dei plugin. La voce Versione PHP controlla anche PHP2Shell (CVE-2026-109618 / CVE-2026-109619); se il sito è interessato, mostra un avviso con consiglio di aggiornare o chiudere il sito e i link di riferimento. «Hashing delle password» calcola davvero un hash e lo verifica, contando anche quante utenze usano ancora il vecchio algoritmo; se l'host non ha Argon2 o passa automaticamente a bcrypt per mancanza di memoria, mostra un avviso. Ogni risultato rientra in uno di tre livelli:

| Stato | Significato |
| --- | --- |
| `critical` | Incide già sull'uso, da risolvere per primo |
| `recommended` | Non impedisce il funzionamento, ma è consigliato modificarlo |
| `good` | Normale |

La pagina permette di cliccare «Ricontrolla» in qualsiasi momento; la pagina di panoramica mostra anche una scheda di riepilogo. Ogni controllo è chiuso per impostazione predefinita; espandendolo si vedono la descrizione completa, i link di riferimento e «Ignora questa voce».

## Ignorare i controlli

I controlli ignorati non partecipano allo stato complessivo e non compaiono nell'elenco raggruppato; restano solo in «Controlli ignorati» in fondo alla pagina e possono essere ripristinati in qualsiasi momento. Le regole di ignoramento sono salvate in `health.ignored` di `site_settings` (un array JSON). Quando un plugin viene disattivato, i suoi controlli non possono più essere eseguiti, ma restano nell'elenco degli ignorati, così da poterli ripristinare facilmente.

Ignorare ferma solo la notifica, non cambia nulla. Per controlli come la versione di PHP o le migrazioni del database, il problema resta dopo l'ignoramento.

## Controlli aggiunti dai plugin

Si aggiungono con il filtro `admin.site_health.tests`, formato:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` può iniziare solo con una lettera minuscola e contenere `a-z0-9._-`, al massimo 64 caratteri; se `status` non è uno dei tre livelli, viene trattato come `good`. `label` / `description` forniscono direttamente il testo finale; li traduce il plugin stesso. `links` vengono mostrati nella voce espansa.

## Schede della pagina di panoramica

Le schede «Salute del sito», «Redis», «Plugin», «Notizie» e «Attività» della pagina di panoramica possono essere spostate in alto e in basso; l'ordine viene salvato per amministratore, in `users.dashboard_order`; le statistiche numeriche in alto restano fisse. I plugin possono aggiungere voci alla scheda delle notizie:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
