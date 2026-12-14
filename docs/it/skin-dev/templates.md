<h1>Sovrascrittura dei template</h1>

Il modo in cui lo skin cambia l'aspetto è **mettere un file con lo stesso nome**. Quando il nucleo renderizza `login`, cerca prima nella cartella dello skin: se trova il tuo, lo usa; altrimenti usa quello del nucleo.

## Ordine di ricerca

`Response::view('login', $data)`:

1. dello skin corrente `skins/<skin>/templates/login.php`
1. dello skin predefinito `skins/<default>/templates/login.php`
1. del nucleo `templates/login.php`

I template dei plugin (`@<slug>/<name>`) hanno un livello in più:

1. skin corrente `skins/<skin>/templates/@example/list.php`
1. skin predefinito `skins/<default>/templates/@example/list.php`
1. il plugin stesso `plugins/example/templates/list.php`

Quindi lo skin può **uniformare l'aspetto anche dei template dei plugin** — è questa la chiave per poter mantenere plugin e skin separatamente.

## Cosa sovrascrivere

| Cosa vuoi cambiare | Sovrascrittura | Note |
| --- | --- | --- |
| Impaginazione della pagina di accesso | `templates/login.php` | I nomi dei campi del modulo e `action` non si possono cambiare; se li cambi, l'accesso si rompe |
| Pagina di registrazione | `templates/register.php` | Come sopra |
| Pagina iniziale | `templates/home.php` | Se è solo impaginazione, è più semplice cambiare titolo e pulsanti da «Pagina iniziale» nel pannello di amministrazione |
| Guscio delle pagine speciali | `templates/special.php` | Lo usano la pagina delle versioni e la pagina della licenza |
| Le quattro pagine di recupero account | `templates/recovery*.php` | Le quattro formano un gruppo; se ne cambi una, cambiale tutte |

Quali variabili sono disponibili in ogni template, lo vedi nella [Riferimento dei template](../templates/index.nomen) — è generata da tutti i punti di chiamata di `Response::view()`, quindi è più affidabile di un elenco scritto a mano.

## Le variabili le fornisce il chiamante

Le variabili del template provengono dall'array di `Response::view('login', [...])`; lo skin non può pretendere una variabile in più dal nulla. Per dare un'altra variabile al template bisogna modificare il codice del nucleo — quindi **quando sovrascrivi un template, usa le variabili originali così come sono**, non aggiungerne di tue.

Un esempio concreto (variabili di `templates/login.php`):

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

Quando cambi l'impaginazione, conserva tutte queste variabili e tocca solo la struttura HTML e le classi.

## Guscio della pagina e gerarchia del contenuto

Il layout (`layouts/`) si occupa del guscio, il template (`templates/`) del contenuto. Sono due cose separate:

- Cambiare solo intestazione e piè di pagina → tocca il layout
- Cambiare solo l'interno di una pagina → tocca il template
- Cambiare i colori → tocca le variabili CSS (vedi [Risorse statiche](assets.nomen))

Puoi anche copiare tutto l'HTML della pagina nel template e lasciare nel layout solo `$content`, e funziona; ma allora, quando il nucleo aggiorna il layout (per esempio aggiunge un nuovo meta), resti indietro. **Se puoi limitarti a modificare il layout, non copiare il template.**

## Le tre modalità della pagina iniziale

La pagina iniziale non è un template fisso; dipende da come è configurata «Pagina iniziale» nel pannello di amministrazione:

| Modalità | Resa |
| --- | --- |
| Predefinita | `templates/home.php` |
| Pagina Pages specificata | `templates/home-page.php` (il contenuto viene dal contenuto della pagina) |
| `config/home-*.php` | `templates/home-custom.php` (guscio; il contenuto lo restituisce quel file) |

Sovrascrivere `home.php` influisce solo sulla prima modalità. Se l'amministratore del sito cambia modalità, la tua sovrascrittura non vale più — è un comportamento previsto, non un bug.

## I partial propri dello skin

Lo skin può avere i suoi `partials/` e usarli nel layout direttamente con `require`:

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**I partial che non intendi sovrascrivere non hanno problemi a essere scritti così**; ma se vuoi che anche questo partial possa essere sostituito da un altro skin (per esempio se hai creato una famiglia di skin), mettilo in `templates/` e recuperalo con `Skins::template()`:

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

I due partial pubblici del nucleo (`_lang_picker`, `_mobile_menu`) usano esattamente questo metodo; gli skin possono sovrascriverli e i plugin possono riutilizzarli.

## Non modificare i file del nucleo

`templates/` e `public/css/` sono del nucleo; se li modifichi nello skin, verranno sovrascritti al prossimo aggiornamento. Tutte le modifiche vanno nella cartella dello skin:

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## Elenco di controllo

- [ ] Nei template sovrascritti non manca nessuna variabile
- [ ] `method` / `action` dei moduli, nomi dei campi e campo CSRF sono intatti
- [ ] Le tre modalità della pagina iniziale sono state provate una volta ciascuna
- [ ] Tornando allo skin predefinito, il sito funziona ancora normalmente (significa che la sovrascrittura non ha contaminato il nucleo)
