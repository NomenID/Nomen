<h1>Brand e aspetto</h1>

Nome del sito, logo, copyright, link legali, footer e home provengono tutti da due punti: i valori predefiniti in `config/brand.php` e i valori effettivi nelle "Impostazioni" dell'amministrazione. **Non fissare questi valori nei layout e nei template** — altrimenti cambiare il nome del sito significa modificare un mucchio di file.

## Tutte le chiavi di brand.php

| Chiave | Variabile d'ambiente | Descrizione |
| --- | --- | --- |
| `name` | `BRAND_NAME` | nome del sito; usato per titolo, intestazione, footer e prefisso dell'oggetto email |
| `base_url` | `APP_URL` | indirizzo assoluto (`https://example.com`, senza barra finale) |
| `support_email` | `SUPPORT_EMAIL` | email di supporto pubblica, mostrata nelle pagine |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | destinatario delle notifiche dei ticket amministrativi, separato dal precedente |
| `session_name` | `SESSION_NAME` | nome del cookie di sessione |
| `logo` | `BRAND_LOGO` | logo del sito, usato da intestazione / favicon / footer; vuoto ripiega sull'icona inclusa nel pacchetto |
| `copyright` | `BRAND_COPYRIGHT` | riga di copyright nel footer; vuota non viene mostrata |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | le rispettive variabili d'ambiente | pagine delle policy; vuote non vengono mostrate |
| `policies` | — | al massimo tre policy; `role` assume `privacy` / `terms` / `other` |
| `additional_terms` | — | termini aggiuntivi, senza limite di numero, mostrati come gruppo a parte |
| `legal_links` | — | elenco dei link alle dichiarazioni legali nelle pagine di autenticazione |
| `support_name` | `BRAND_SUPPORT_NAME` | nome del team di supporto; vuoto scrive "team di supporto" |
| `footer_links` | — | array dei link del footer |
| `powered_by` | — | `Powered by Nomen` nel footer; `false` lo disattiva |

## La riga di copyright può contenere un link

```php
'copyright' => '© 2026 [虚舟实验室](https://www.caellab.com)',
```

`[testo](link)` viene reso come `<a>`; il resto viene escapato. È supportata solo questa sintassi — non infilarci HTML.

## La differenza tra i tre tipi di link legali

| Chiave | Dove compare | Numero |
| --- | --- | --- |
| `policies` | casella di spunta della pagina di registrazione, footer | al massimo 3, `role` decide l'uso |
| `additional_terms` | gruppo a parte | senza limite |
| `legal_links` | fondo delle pagine di accesso / chiave temporanea | senza limite; vuoto ripiega sui tre di `privacy_url` |

Quando il `label` di una voce `policies` è vuoto, `privacy` / `terms` usano le chiavi del dizionario (che vengono tradotte), mentre `other` deve avere un label scritto a mano.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**Quello che modifichi nell'amministrazione ha la precedenza**; `brand.php` contiene solo i valori predefiniti.

## Logo

Due strade:

1. Caricalo nelle "Impostazioni" dell'amministrazione (135×135, limite 2 MB, finisce in `public/assets/develops/`).
1. Fornisci direttamente un indirizzo: `BRAND_LOGO=/assets/brand/icon.svg`.

Se al server manca GD o la directory non è scrivibile, il caricamento degrada automaticamente in "inserisci un link". **La favicon usa questo stesso file**, quindi è meglio che sia un SVG o PNG quadrato.

## Le tre modalità della home

Si sceglie nelle "Home" dell'amministrazione:

| Modalità | Resa | Quando usarla |
| --- | --- | --- |
| Predefinita | `templates/home.php` | la maggior parte dei siti |
| Una pagina Pages | `templates/home-page.php` | quando la home è un documento |
| Template personalizzato | `templates/home-custom.php` + `config/home-*.php` | per un layout completamente personalizzato |

Esempio di template personalizzato (`config/home-example.php`):

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => '一段话说明这是干什么的',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

Nell'array restituito dal file del template, `sections` è un array di frammenti HTML. **Questo HTML non viene escapato**, quindi scrivi solo stringhe che controlli tu.

## Titolo / sottotitolo / pulsanti della home

Nella home predefinita questi elementi si leggono dall'amministrazione; se vuoti ripiegano sui valori predefiniti del dizionario:

| Impostazione | Se vuota |
| --- | --- |
| Titolo | il nome del sito |
| Sottotitolo | "Una galassia di account liberi" (tradotto per lingua) |
| Pulsante principale | "Scarica", che punta a `/w/download` |
| Pulsante secondario | "Demo", che punta a `/login` |

La riga di link in fondo (documentazione / info versione / GitHub) si può nascondere singolarmente e si possono aggiungere link personalizzati.

## Footer

Tutto passa da `Footer::render()`: cerca prima `config/footer.php` e, se non c'è, ripiega sul `partials/footer.php` della skin corrente.

```bash
cp config/footer.example.php config/footer.php
```

Il frammento può usare `$brand` / `$links` / `$layout`. I plugin aggiungono link con `footer.links` e modificano l'HTML finale con `footer.html`.

`config/footer.php` **non va in git** (contiene cose specifiche del sito) e non viene sovrascritto durante gli aggiornamenti.

## Altri punti che usano il brand

I valori di `Brand` sono usati anche da:

- il prefisso dell'oggetto email (`EmailTemplate::subjectPrefix()`)
- l'issuer TOTP (il nome mostrato nelle app autenticatrici)
- il nome RP di WebAuthn (il nome nella finestra biometrica)
- il prefisso del titolo delle notifiche interne al sito

Dopo un cambio di nome del sito tutti questi seguono automaticamente; non serve modificarli uno a uno.

## Insidie

- **`base_url` con la barra finale**: i link composti diventano `//login` e anche i callback OAuth non corrispondono più.
- **Nome del sito cambiato nell'amministrazione ma le email mostrano ancora il vecchio nome**: il prefisso email legge la stessa configurazione del brand — controlla `app.name` in `installed.php`.
- **HTML nella riga di copyright**: è supportato solo `[testo](link)`; cose come `<br>` vengono mostrate letteralmente come testo.
- **Dopo aver disattivato `powered_by`**: il footer non ha più l'accesso alla pagina della versione, quindi l'HTML puro non ha un link verso `/special/version`.

## Lista di controllo

- [ ] Nome del sito, `base_url` ed email di supporto sono compilati
- [ ] Il logo è quadrato e la favicon viene resa correttamente
- [ ] I link legali aprono tutti pagine reali
- [ ] Ognuna delle tre modalità della home è stata provata una volta
- [ ] La riga di copyright e i link del footer sono giusti
- [ ] Aperto sul telefono
