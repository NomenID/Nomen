<h1>Scrivere uno skin</h1>

Lo skin decide l'aspetto del sito; non tocca il routing né i dati. Uno skin è una directory `skins/<slug>/` che contiene un `skin.json`.

Questo articolo parte dallo scheletro. I prossimi articoli trattano i layout, l'override dei template, le risorse statiche e il rilascio.

## 1. Ottenere lo scheletro

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

Lo scheletro contiene tutti e tre i layout, il frammento del footer e due voci:

```
example/
├── skin.json
├── layouts/
│   ├── default.php     普通页面（首页、登录、文档、特殊页）
│   ├── app.php         登录后的应用区（Vue 单页外壳）
│   └── admin-app.php   后台（Vue 单页外壳）
├── partials/footer.php
├── i18n/               25 份词条
└── LICENSE
```

Attivazione:

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

Per renderlo l'aspetto predefinito di un nuovo sito, cambia anche `default` in `example`. La scelta personale dell'utente è salvata in `users.skin`; i visitatori non autenticati usano `default`.

## 2. Servono tutti e tre i layout

| Layout | Chi lo usa |
| --- | --- |
| `default` | Tutte le pagine "renderizzate direttamente": home, login, registrazione, documentazione, pagine speciali, pagine dei plugin |
| `app` | L'area applicativa dopo il login (dashboard, impostazioni, messaggi); il contenuto è il punto di mount della SPA Vue |
| `admin-app` | Il pannello di amministrazione, anch'esso una SPA Vue |

**Se ne manca uno non si ripiega sul core** (il core non ha layout): si ripiega solo sul layout omonimo dello **skin predefinito**. Se questo skin è a sua volta quello predefinito, la pagina restituisce direttamente 500. Quindi scrivili tutti e tre, anche se `app` / `admin-app` copiano solo lo scheletro.

## 3. Cosa può toccare uno skin

| Può | Non può |
| --- | --- |
| Cambiare layout, colori e tipografia | Cambiare il routing o la logica di gestione dei POST |
| Sovrascrivere qualsiasi template del core | Bypassare il CSRF |
| Sovrascrivere i template dei plugin per farli seguire l'aspetto del sito | Dare per scontato che un plugin sia installato |
| Aggiungere il proprio CSS / JS | Fare calcoli di dati di business dentro i template |

I template degli skin sono PHP `require` direttamente: **equivalgono a permessi di codice del sito**. Installare skin di terze parti richiede la stessa prudenza dei plugin di terze parti.

## 4. La prima modifica

Modifica il blocco `<header>` in `layouts/default.php` e vedrai l'effetto: basta salvare e ricaricare, senza pulire la cache.

I colori si sistemano dalle variabili CSS, non uno alla volta:

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

I nomi delle variabili seguono quelli del core in `public/css/style.css` (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary`, ecc.; l'elenco completo è in [Risorse statiche](assets.nomen)). **Non modificare i file CSS del core**: sono condivisi da tutti gli skin.

## 5. Verifica

- Aprire una volta ciascuna: home, `/login`, `/register`, `/w/*` (solo se Pages è installato), `/special/version`.
- Dopo il login, entrare in `/dashboard` e `/settings` — usano il layout `app`.
- Entrare in `/admin` — usa il layout `admin-app`.
- Aprirlo una volta su mobile; navigazione e tabelle sono ciò che si rompe più facilmente.
- Passare una volta all'arabo e controllare se l'RTL si specchia male.

## 6. Prima di iniziare, leggi questi tre articoli

| Cosa vuoi vedere | Dove |
| --- | --- |
| Quali hook regolare nei layout, quali variabili esistono | [Layout](layouts.nomen) |
| L'ordine di ricerca per gli override dei template | [Override dei template](templates.nomen) |
| Dove vanno CSS / JS, come si generano gli URL delle risorse | [Risorse statiche](assets.nomen) |
| Le regole di rilascio e attivazione | [Rilascio](release.nomen) |
