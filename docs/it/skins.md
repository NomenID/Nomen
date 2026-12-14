<h1>Skin</h1>

Una skin decide l'aspetto del sito; non tocca il routing né i dati. Una skin è una directory `skins/<slug>/` più un `skin.json`.

## Attivare e scegliere

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: ciò che vedono i visitatori non autenticati; la variabile d'ambiente `DEFAULT_SKIN` ha priorità.
- `enabled`: ciò che gli utenti possono scegliere nella pagina delle impostazioni. Omettere l'intera chiave significa nessuna restrizione.
- Quando `default` punta a una skin inesistente, si ripiega automaticamente sulla prima skin utilizzabile della lista.
- La scelta dell'utente vince: impostazioni dell'account → cookie `nomen_skin` → default del sito.

## Tutti e tre i layout devono esistere

| Layout | Usato per |
| --- | --- |
| `default` | Tutte le pagine renderizzate direttamente |
| `app` | L'area applicativa dopo l'accesso (shell Vue) |
| `admin-app` | L'area di amministrazione (shell Vue) |

**Il nucleo non ha layout di riserva**: un layout mancante ripiega solo sul layout omonimo della skin predefinita; se questa skin è essa stessa quella predefinita, quella pagina restituisce direttamente 500.

## Skin ufficiali

| Skin | Posizionamento | Installazione |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | Default: sfondo a cielo stellato, pagine di autenticazione a scheda | Inclusa |
| [nomen-ssr](skins/nomen-ssr.nomen) | Leggera: senza cielo stellato, testo prima, colonna stretta | Installazione manuale |

Dal 2026-11-25, `nomen-ssr` non è più distribuita con il pacchetto di release; se serve, clonala manualmente in `skins/nomen-ssr/`.

Entrambe usano il `public/css/style.css` del nucleo; le skin non portano un foglio di stile proprio — i colori si cambiano tramite variabili CSS.

## Scriverne una tua

Parti dallo scheletro: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Argomento | Documentazione |
| --- | --- |
| Directory, installazione, prime modifiche | [Scrivere una skin](skin-dev/index.nomen) |
| Responsabilità dei layout e chiamate richieste | [Layout](skin-dev/layouts.nomen) |
| Ordine di ricerca per sovrascrivere i template | [Override dei template](skin-dev/templates.nomen) |
| Variabili CSS, chiaro/scuro, RTL, `?v=` | [Risorse statiche](skin-dev/assets.nomen) |
| Regole di release e attivazione | [Pubblicare una skin](skin-dev/release.nomen) |
