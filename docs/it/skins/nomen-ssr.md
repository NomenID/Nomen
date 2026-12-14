<h1>nomen-ssr (skin leggero)</h1>

Niente cielo stellato, niente carte impilate: prima il testo, lettura su colonna stretta. La home e la documentazione sono generate direttamente da PHP.

> **Dal 2026-11-25 non è più distribuito con il pacchetto di rilascio.** Installalo manualmente quando serve: `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`, poi aggiungi `nomen-ssr` a `enabled` in `config/skins.php`. Se il sito è stato aggiornato da un pacchetto vecchio, l'aggiornamento eliminerà la vecchia copia inclusa nel pacchetto; se vuoi ancora usarlo, installalo prima e aggiungi `skins/nomen-ssr` a `protect` in `config/autoupdate.php`.

## Struttura

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：极简页头、窄栏正文、朴素页脚
│   ├── app.php            应用区（仍然要 Vue 外壳）
│   └── admin-app.php      后台
├── partials/footer.php
├── templates/home.php     覆盖核心首页，改成文字优先的版式
└── i18n/
```

## Caratteristiche

- **`templates/home.php`** sostituisce la home predefinita del nucleo: un titolo, un paragrafo di descrizione e pochi link — niente card delle capacità o gruppi di pulsanti.
- **Niente cielo stellato**: non fa `require` di `_site_sky`, quindi lo sfondo della pagina è semplicemente `--color-bg`.
- **Colonna stretta**: `max-width` viene ridotto e l'interlinea allentata, adatto ai testi lunghi.
- **Usa ancora il CSS del nucleo**: non scrive un foglio di stile separato; passare a esso cambia solo il layout e l'aspetto della home.

## Quando sceglierlo

- Il sito serve soprattutto a scrivere documentazione (insieme al plugin Pages) e i visitatori vengono per leggere.
- Il server è debole e vuoi caricare meno (il suo layout non ha decorazioni superflue).
- Non ti piace l'aspetto del cielo stellato scuro.

## Differenze dallo skin predefinito

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Sfondo stellato | Sì | No |
| Home | Home predefinita del nucleo (titolo + pulsanti + sezioni) | Sostituita con un layout che privilegia il testo |
| Pagine di autenticazione | Card centrate | Stessi stili del nucleo, colonna stretta |
| Footer | Copyright + link + Powered by | Le stesse tre cose, più sobrio |
| Artefatti front-end | Necessari | **Necessari** (l'area applicazione e l'admin sono Vue; quella parte non si può risparmiare) |

**Non è uno skin «senza JS»**: `/dashboard`, `/settings` e `/admin` sono ancora app Vue a pagina singola. Ciò che risparmia è la decorazione della prima schermata, non il framework front-end.

## Insidie

- **Sostituisce `home.php`**: quando l'amministratore cambia la home in «Pagina Pages» o «Template personalizzato» dall'area admin, questa sostituzione smette di avere effetto.
- **Colonna stretta + tabelle larghe**: le tabelle grandi nella documentazione traboccano in orizzontale; gli stili di Pages lo gestiscono già, ma tieni presente `overflow-x: auto` quando scrivi i tuoi template.
- **Non eliminare `app.php`**: qualcuno ha pensato che «uno skin SSR non ha bisogno di Vue» e l'ha eliminato, e `/dashboard` ha risposto direttamente 500.

## Sorgente

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr) (Apache-2.0)
