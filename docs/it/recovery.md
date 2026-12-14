<h1>Recupero account</h1>

L'ultima via d'uscita quando password, email e verifica in due passaggi sono tutte perse. **È un processo di revisione manuale, non un reset automatico** — è una scelta deliberata: un reset automatico aprirebbe la porta all'ingegneria sociale.

## Flusso

```
用户填申诉  →  工单 pending  →  管理员审核
                                 ├─ 驳回 → rejected（用户看到统一回复，不透露原因）
                                 └─ 通过 → approved，发一次性恢复链接（7 天）
                                            ↓
                                     用户点链接 → 强制安全修复
                                            ↓
                                     completed（新密码 + 新二验）
```

## Lato utente

Accesso: `/recovery`.

1. Compila le informazioni dell'account (nome utente, eventuale email, data di nascita/sesso indicati in registrazione, ecc.).
1. Lascia un recapito.
1. Carica i materiali di prova (facoltativo, massimo 5 immagini, 1 MB ciascuna).
1. Invia.

Dopo l'invio si arriva a `/recovery/sent`; **viene mostrato lo stesso messaggio, che il ticket esista davvero o no** — per impedire di sondare gli account.

Interfacce correlate:

| Percorso | Funzione |
| --- | --- |
| `POST /recovery` | Inviare un ricorso |
| `POST /recovery/upload` | Caricare i materiali di prova (conservazione temporanea) |
| `GET /recovery/ticket` | Controllare lo stato del proprio ticket |
| `GET /recovery/secure` | La pagina di ripristino sicuro raggiungibile con il link monouso |
| `POST /recovery/secure/finish` | Inviare la nuova password / nuova verifica in due passaggi e terminare la modalità di recupero |

## Lato amministratore

La pagina «Recupero» nel pannello di amministrazione elenca i ticket e mostra:

- Le informazioni compilate dall'utente, insieme a **il risultato del confronto con il database** (se data di nascita/sesso corrispondono: `birth_date_match` / `gender_match`).
- I materiali di prova caricati.
- Quali fattori utilizzabili restano a questo account (c'è una password? un'email verificata? TOTP?) — la base per valutare l'affidabilità.

Le azioni di revisione passano da qualcosa come `POST /admin/recovery/{unid}/{approve,reject}`; i ticket sono individuati tramite UNID e l'id auto-incrementale non viene mai esposto.

Dopo l'approvazione il sistema invia un'email con un link monouso; il link contiene l'hash del token e **viene invalidato dopo un solo utilizzo**.

## Modalità di recupero

Quando l'utente apre il link, l'account entra in «modalità di recupero»:

- Tutte le **pagine GET** tranne quelle necessarie al ripristino vengono reindirizzate con 302 a `/recovery/secure`.
- POST / AJAX non viene bloccato (le stesse azioni di ripristino sono POST).
- Lista dei consentiti: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`.

Rilevare questo stato in un plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在强制修复，插件自己的接口要不要拒？
}
```

Una volta completato il ripristino diventa `completed` e la modalità di recupero viene rimossa.

## Dati

`account_recovery_requests`:

| Campo | Descrizione |
| --- | --- |
| `unid` | Numero esterno, usato dagli URL del pannello |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | Il risultato del confronto tra quanto compilato dall'utente e il database |
| `recovery_token_hash` | L'hash del token del link monouso |
| `recovery_token_expires_at` | 7 giorni |
| `recovery_token_used_at` | Il momento in cui è stato usato |
| `admin_note` / `reviewed_by` / `reviewed_at` | Registro della revisione |

I file dei materiali di prova finiscono in `public/assets/recovery/`; **accessibili solo agli amministratori**, non metterli in una directory pubblica.

## Limiti di frequenza

| Voce | Predefinito |
| --- | --- |
| Ricorsi per IP | 5 all'ora |
| Caricamenti per IP | 40 all'ora |
| Pulizia immagini temporanee | Eliminate se non inviate entro 2 ore |
| Link monouso | 7 giorni |

Tutto sta in `recovery_*` dentro `config/app.php`.

## Insidie

- **La directory dei materiali di prova deve essere scrivibile ma non eseguibile**: `public/assets/recovery/` non accetta `.php`.
- **Non mettere i dettagli del ticket nell'email**: le email vengono inoltrate. Invia solo il link.
- **I client di posta precaricano il link monouso**: alcune email aziendali precaricano i link e consumano il token. Mitigazione: far arrivare il link prima a una pagina di conferma, e consumare il token solo al clic sul pulsante.
- **La revisione dovrebbe essere fatta in due**: il rischio di ingegneria sociale con un solo revisore è alto; i siti piccoli possono accettarlo, ma bisogna conoscere questo compromesso.
- **Le sessioni vecchie non vengono pulite dopo il recupero**: l'utente potrebbe essere ancora connesso su altri browser; pulisci le altre sessioni a fine flusso di recupero.

## Lista di controllo

- [ ] La pagina del ricorso si invia e i materiali di prova si caricano
- [ ] Il ticket è visibile nel pannello e i risultati del confronto sono corretti
- [ ] Dopo l'approvazione arriva l'email e il link funziona una sola volta
- [ ] In modalità di recupero le pagine normali vengono davvero bloccate
- [ ] La modalità di recupero viene rimossa a ripristino completato
- [ ] La directory dei materiali di prova non è pubblica
