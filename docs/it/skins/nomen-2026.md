<h1>nomen-2026 (tema predefinito)</h1>

Sfondo di cielo stellato + pagine di autenticazione in stile card. È il tema predefinito; un sito appena installato lo ha già pronto.

## Indice

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：页头导航、星野背景、页脚、移动端抽屉
│   ├── app.php            应用区：只出挂载点 + Vite 入口
│   └── admin-app.php      后台：同上，换 admin 入口
├── partials/footer.php
├── templates/landing.php  落地页模板（覆盖核心同名模板）
└── i18n/
```

## Caratteristiche

- **Sfondo di cielo stellato**: `require Skins::template('_site_sky')` include il frammento del nucleo e lo stende sullo strato inferiore della pagina. Se non lo vuoi, sovrascrivi `_site_sky` con un file vuoto — è anche l'esempio che "un tema può sovrascrivere i frammenti condivisi".
- **Chiaro/scuro**: `data-theme` sta sul tag `<html>`, con due set di variabili in `style.css`. Uno script inline al primo schermo evita il flash.
- **Pagine di autenticazione in stile card**: accesso / registrazione / verifica in due passaggi sono card centrate; gli stili vengono dal CSS del nucleo e il tema si occupa solo del layout.
- **Pannello laterale mobile**: il frammento `_mobile_menu`, con badge delle notifiche dopo l'accesso.

## Cosa vede l'utente

- Home: titolo + sottotitolo + due pulsanti + blocchi di contenuto (i blocchi arrivano dall'hook `homepage.sections`).
- Intestazione: logo, navigazione (`Nav::items()`), selettore lingua (quando il cambio è consentito), interruttore tema, icona notifiche.
- Piè di pagina: riga di copyright (supporta `[testo](link)`), link alle policy, `Powered by Nomen`.

## Suggerimenti di personalizzazione

| Cosa cambiare | Dove |
| --- | --- |
| Colori | Sovrascrivi le variabili CSS nei due punti `:root` e `[data-theme="light"]` |
| Testi / pulsanti della home | Admin "Home", senza toccare il tema |
| Rimuovere il cielo stellato | Sovrascrivi il template `_site_sky` |
| Piè di pagina | Copia `config/footer.example.php` in `config/footer.php` |
| Voci di navigazione dell'intestazione | L'hook `nav.items`, non modificare il layout |

## Insidie

- **Non confondere `landing.php` con `home.php`**: il primo è il template di landing proprio di questo tema, il secondo la home predefinita del nucleo. Quando l'amministrazione imposta la home su "modalità predefinita", usa `home.php`.
- **Non aggiungere header PHP a `app.php` / `admin-app.php`**: i componenti Vue disegnano la propria navigazione; aggiungendone uno si impilano due livelli.
- **Dopo le modifiche al CSS ricordati di cambiare `?v=`**: il numero di versione di `style.css` è fissato nel layout; se cambi il file senza cambiare versione, browser e CDN servono ancora la vecchia.

## Codice sorgente

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026)（Apache-2.0）
