<h1>Skin ufficiali</h1>

Sono tutti repository indipendenti con licenza Apache-2.0. `nomen-2026` è incluso nel pacchetto; `nomen-ssr` è passato all'installazione manuale dal 2026-11-25:

| Skin | Ruolo | Installazione |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Skin predefinito: sfondo stellato, pagine di autenticazione a schede | Incluso nel pacchetto |
| [nomen-ssr](nomen-ssr.nomen) | Leggero: senza cielo stellato, output PHP puro, lettura a colonna stretta | Installazione manuale |

Installazione di `nomen-ssr`: clonare in `skins/nomen-ssr/`, quindi aggiungere `nomen-ssr` a `enabled` in `config/skins.php`.

## Abilitazione e cambio

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: lo skin visto dai visitatori non connessi; la variabile d'ambiente `DEFAULT_SKIN` ha la precedenza.
- `enabled`: quelli che gli utenti possono scegliere nella pagina delle impostazioni. Omettere l'intera chiave significa nessuna restrizione.
- Quando `default` punta a uno skin inesistente, si ripiega automaticamente sul primo disponibile nell'elenco.

La scelta dell'utente ha la precedenza sul predefinito del sito: impostazioni dell'account → cookie `nomen_skin` → predefinito del sito. Quindi cambiare lo skin predefinito **non influisce sugli utenti esistenti**.

## Struttura comune

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

Tutti gli stili riutilizzano il `public/css/style.css` del nucleo; lo skin non include file CSS propri — i colori si cambiano tramite le variabili CSS, non sovrascrivendo i fogli di stile.

## Scrivere il proprio

Consulta [Scrivere uno skin](../skin-dev/index.nomen) e il repository scheletro [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
