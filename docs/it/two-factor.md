<h1>Verifica in due passaggi</h1>

Due livelli: la politica del sito (admin) e la politica dell'utente (pagina delle impostazioni).**Si applicano entrambe, vince la più severa**.

## Politica del sito

Admin → "Impostazioni" → "Verifica in due passaggi all'accesso", memorizzata in `security.login_2fa` dentro `site_settings`:

| Valore | Comportamento |
| --- | --- |
| `off` (predefinito) | Nessun passaggio con secondo fattore |
| `new_device` | Il secondo fattore è richiesto solo quando il dispositivo corrente non è affidabile |
| `every_login` | Richiesto a ogni accesso |

**Verifica prima di attivarla**: il sito ha SMTP configurato, gli utenti hanno già impostato TOTP, oppure hanno collegato account di terze parti. Altrimenti gli utenti potrebbero non avere alcun secondo fattore utilizzabile — in quel caso il sistema li fa passare (vedi "Degradazione" sotto), il che lo rende inutile.

## Politica dell'utente

La pagina delle impostazioni offre "Solo nuovi dispositivi" o "Verifica a ogni accesso" (`POST /settings/two-factor/policy`).

Scegliendo "Verifica a ogni accesso", l'account deve avere almeno un secondo fattore utilizzabile; altrimenti il **backend rifiuta di salvare** — per evitare di chiudersi fuori.

Quando la politica del sito è `off`, la politica dell'utente non ha effetto.

## Secondi fattori

Con Admin → "Metodi di accesso" → "Metodi di verifica in due passaggi" è possibile disattivare una categoria a livello di sito; per impostazione predefinita tutto è attivo. Un fattore appare solo se l'account lo possiede davvero. I codici di recupero non sono influenzati dagli interruttori e restano sempre il fallback.

Un tipo già usato come primo fattore non riappare (chi accede con la password non riceverà una richiesta di password nel secondo passaggio; chi accede con GitHub non vedrà più GitHub).

| Fattore | Condizione | Dove si trova |
| --- | --- | --- |
| Codice email | SMTP disponibile + l'account ha un'e-mail verificata | Nessuno (i codici temporanei passano dalla sessione) |
| App authenticator (TOTP) | Attivata dall'utente nella pagina delle impostazioni | `user_totp_secrets` |
| Codici di recupero | Generati e con codici ancora inutilizzati | `user_recovery_codes` |
| Password | Disponibile solo quando il primo fattore non è la password | `users.password_hash` |
| Account di terze parti | Provider attivo + account collegato + non disattivato nell'admin | `user_identities` |

### Account di terze parti come secondo fattore

Dopo aver scelto questa opzione, l'utente viene reindirizzato all'autorizzazione del provider; al ritorno vengono accettate solo le identità **già collegate all'account corrente**; non viene creato alcun account e nulla viene collegato automaticamente. La forza di sicurezza del provider determina la forza di questo passaggio.

### Degradazione: lascia passare quando non c'è alcun fattore utilizzabile

È una **scelta voluta**, non un bug: se il sito ha `every_login` attivo ma l'utente non ha TOTP, né e-mail, né codici di recupero, né un account di terze parti collegato, bloccare sarebbe chiudere la persona fuori. Quindi in questo caso si lascia semplicemente passare.

Il costo: **attivare la verifica in due passaggi a livello di sito non significa che tutti siano protetti**. Per una protezione reale, usa TOTP o imponi la verifica dell'e-mail.

## Configurare TOTP

Pagina delle impostazioni → "Verifica in due passaggi" → "App authenticator":

1. Il server genera un segreto e un link `otpauth://` (`/2fa/totp/setup`).
1. La pagina mostra un codice QR (disegnato nel browser se il plugin `totp-qr` è installato) e il segreto per l'inserimento manuale.
1. L'utente inserisce un codice a 6 cifre; dopo che `/2fa/totp/verify` lo valida e imposta `verified = 1`, TOTP è ufficialmente attivo.
1. Anche la disattivazione (`/2fa/totp/disable`) richiede la conferma dell'identità.

Per account viene conservata una sola voce. Il segreto sta in `user_totp_secrets`; **eliminare quella riga equivale a disattivare la verifica in due passaggi**.

## Codici di recupero

```bash
# 生成（需要密码确认）
curl -X POST https://你的站点/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- 8 alla volta, 12 cifre ciascuno, **mostrati una sola volta**.
- La generazione di un nuovo lotto elimina quello vecchio.
- Ogni codice è utilizzabile una sola volta; a uso avvenuto viene scritto `used_at`.
- Sia la generazione sia l'eliminazione richiedono l'inserimento della password; in modalità recupero account viene saltato (la vecchia password è proprio il problema).

I codici di recupero sono **solo un secondo fattore per l'accesso**, non il recupero dell'account. Quando un account è del tutto irraggiungibile, si usa [Recupero dell'account](recovery.nomen).

## Sessioni in attesa

Quando il primo fattore passa e serve un secondo fattore, viene scritta una sessione `2fa_pending`, valida per `two_factor_pending_ttl` (predefinito 600 secondi). Il timeout o il cambio di browser richiedono un nuovo accesso.

La sessione trasporta anche uno snapshot dell'account: cliccando su "impossibile verificare" nella pagina di verifica in due passaggi, lo snapshot entra nel flusso di ricorso e l'utente non deve reinserire nome utente ed e-mail.

## La catena completa dell'accesso

```
POST /login
  ├─ 密码正确、站点策略 off        → 建会话，完成
  ├─ 需要第二因素
  │    ├─ 有 TOTP        → /2fa/verify（输码）
  │    ├─ 有邮箱         → /2fa/verify（发码）
  │    ├─ 有第三方账号   → 跳提供方确认后回来完成
  │    ├─ 有恢复码       → /2fa/verify（输恢复码）
  │    └─ 一个都没有     → 放行
  └─ 密码错误            → 记一次失败，超阈值要验证码
```

## Insidie

- **Il sito ha `every_login` attivo ma nessuno ha configurato TOTP**: è come se fosse spento.
- **L'admin ha disattivato una categoria e l'account non ha altri fattori utilizzabili**: si passa dalla degradazione descritta sopra.
- **SMTP è giù e il percorso del codice email è interrotto**: all'utente restano solo TOTP, i codici di recupero o un account di terze parti collegato.
- **I codici di recupero sono mostrati una sola volta**: se l'utente non li salva, può solo rigenerarli, e rigenerare richiede l'accesso — un blocco totale.
- **`two_factor_pending_ttl` troppo breve**: un utente un po' lento a inserire il codice va in timeout, e il sintomo è «il codice era giusto ma ti rimanda alla pagina di accesso».

## Lista di controllo

- [ ] Prima di attivare la politica del sito, verifica che SMTP funzioni o che un utente abbia configurato TOTP
- [ ] Almeno un account amministratore ha configurato TOTP e salvato i codici di recupero
- [ ] La pagina `/2fa/verify` mostra correttamente il codice QR
- [ ] Salva subito i codici di recupero dopo la generazione (mostrati una sola volta)
- [ ] Disattivare la verifica in due passaggi richiede la conferma dell'identità
