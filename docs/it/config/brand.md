# config/brand.php

> Questa pagina è generata da `code-scripts/docgen.php`; dopo aver modificato il codice basta rigenerarla — le modifiche manuali vengono sovrascritte.
>
> Sorgente: `config/brand.php`

Valori di fallback relativi al brand: nome del sito, indirizzo, email di supporto, icona, copyright del piè di pagina, collegamenti legali. La procedura guidata di installazione e le "Impostazioni" del pannello di amministrazione scrivono in `installed.php` e nel database; i letterali qui sono solo valori iniziali. Le modifiche fatte nel pannello di amministrazione non sovrascrivono questi valori.

18 elementi in totale.

## Elementi di configurazione

| Chiave | Variabile d'ambiente | Predefinito | Descrizione |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Icona del sito: usata nell'intestazione, nel favicon e nel piè di pagina. Vuoto = l'icona Nomen inclusa. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Immagine di anteprima social (og:image). Molte piattaforme rifiutano SVG, quindi è separata dall'icona del sito. Predefinito: la copertina inclusa 1200x630; imposta la tua immagine oppure lascia vuoto per omettere og:image. |
| `loading_logo` | — | false | Usa l'icona del sito come segno di caricamento al primo render. Predefinito false: usa sempre il marchio Nomen incluso, così l'animazione di caricamento resta riconoscibile dopo la sostituzione dell'icona del sito. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Riga di copyright del piè di pagina, compilata dal proprietario del sito. Vuoto = nascosta. I collegamenti usano [text](https://example.com). |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Pagine delle policy pubbliche e linee guida per sviluppatori; i valori vuoti nascondono i collegamenti corrispondenti. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | array vuoto | Policy del sito, fino a tre. role è privacy / terms / other e decide come l'elemento viene usato nella casella di registrazione e nei collegamenti alle policy; label può essere vuoto per privacy / terms (si usano chiavi di dizionario) ma è obbligatorio per other; un url vuoto nasconde l'elemento. Una volta usata la pagina delle impostazioni di amministrazione, vince il database; questi sono valori predefiniti. |
| `additional_terms` | — | array vuoto | Termini aggiuntivi: un numero qualsiasi di elementi, mostrati come gruppo separato senza usare i tre slot delle policy. Ogni elemento: ['label' => ..., 'url' => ...] |
| `legal_links` | — | array vuoto | Collegamenti legali nelle pagine di autenticazione (accesso / chiave temporanea), ciascuno ['label' => ..., 'url' => ...]. Le etichette sono mostrate come scritte; le chiavi di dizionario come 'Privacy Policy' vengono tradotte. Vuoto = ripiega su privacy_url / terms_url / developer_guidelines_url in quest'ordine. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Nome del team di supporto usato nelle pagine di accesso e recupero; vuoto = "Support team". |
| `footer_links` | — | array vuoto | Collegamenti del piè di pagina, aggiungili come serve: ['label' => 'Privacy', 'url' => '/privacy'] Quando il plugin Pages è attivo, Brand::footerLinks() aggiunge anche una voce di documentazione. |
| `powered_by` | — | true | Attribuzione nel piè di pagina. Opzionale: disattivarla non incide su alcuna licenza (NOTICE è solo informativo). Quando è attivo, collega a /special/version; senza JS, href punta direttamente alla pagina della versione. |
