<h1>Famiglie e tutela</h1>

Progettato per gli account dei minorenni: un gruppo familiare, diversi tutori e gli account sotto tutela. **Disattivato per impostazione predefinita**; per usarlo, attiva prima `guardians` in `app.features` di `config/installed.php` (oppure `FEATURE_GUARDIANS=1`).

## Cosa si aggiunge dopo l'attivazione

| Funzionalità | Descrizione |
| --- | --- |
| Determinazione dell'età del consenso | Determina alla registrazione se si è minorenni in base al Paese (`config/consent-age.php`) |
| Consenso dei genitori | Un account di minorenne ha o un'e-mail verificata o la conferma di un genitore (`consent_at`) |
| E-mail del genitore | L'indirizzo di un genitore può ricevere le e-mail di conferma per conto del figlio |
| Pagina famiglia | `/family`, per gestire membri, inviti e scioglimento delle relazioni |

La tabella delle età è per Paese; i Paesi non elencati usano `default` (16). I valori sono politica di prodotto; la base legale è documentata in `config/consent-age-sources.php`.

## Dati

```
family_groups    家庭组（有 unid）
family_members   成员：谁是谁的监护人、邀请状态、关系是否已解除
```

Un account di minorenne appartiene a un gruppo familiare; un tutore può stare in più gruppi. **Sciogliere una relazione non è cancellare una riga**: si marca il momento, lasciando una traccia di audit.

## Pagine e interfacce

| Percorso | Funzione |
| --- | --- |
| `/family` | Pagina famiglia: elenco membri, inviti in sospeso |
| `POST /family/invite-parent` | Invitare un genitore |
| `POST /family/accept` | Accettare un invito |
| `POST /family/guardian/add` | Aggiungere un tutore |
| `POST /family/child/create` | Creare un account figlio |
| `POST /family/child/profile` | Il genitore modifica sesso / data di nascita del figlio |
| `POST /family/claim`、`/claim/send` | Rivendicare (collegare l'account del figlio alla famiglia attuale) |
| `POST /family/leave` | Lasciare il gruppo familiare |
| `POST /family/release` | Sciogliere la relazione di tutela |
| `POST /family/child/reset`、`/reset/send` | Ripristinare la password del figlio |
| `GET /family/child/status` | Stato dell'account figlio |

## Rapporto con il cancello di verifica

Il «cancello di verifica dell'e-mail» dopo l'accesso lascia passare due casi:

1. `users.email_verified = 1` (la propria e-mail è verificata);
1. `FamilyHelper::guardianConfirmed($userId)` è vero (un genitore ha confermato).

Quindi un account figlio può non avere alcuna e-mail e arrivare all'uso normale attraverso il percorso genitoriale. **Questo significa anche che gli account confermati da un genitore possono saltare la verifica dell'e-mail** —è voluto; altrimenti i minorenni non potrebbero usare il servizio.

## Verificare la tutela nei plugin

Non scrivere SQL personalizzato:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper` contiene anche `childMembership()`, `guardianConfirmed()` e `createUnclaimedGroup()`.

## Insidie

- **L'interruttore della funzionalità decide solo se è attiva o no, non cambia il risultato della valutazione**: dopo l'attivazione, l'età del consenso è ancora calcolata secondo `consent-age.php` e non si allenta solo perché la funzionalità è attiva.
- **Il fatto che un account figlio «non abbia un'e-mail» è uno stato normale**: nei plugin non dare per scontato che ogni account abbia un'e-mail.
- **L'e-mail del genitore e l'account del genitore non sono la stessa cosa**: un genitore può non avere un account, solo un indirizzo per ricevere posta.
- **Lo scioglimento della tutela ha effetto immediato**: dopo lo scioglimento, l'account figlio torna allo stato «deve verificare la propria e-mail» e può essere reindirizzato alla pagina di attivazione.
- **La tabella dell'età del consenso va mantenuta**: aggiornala quando cambiano le leggi e riavvia dopo la modifica (il PHP rilegge i file di configurazione).

## Lista di controllo

- [ ] `features.guardians` è attivo
- [ ] `consent-age.php` contiene le età dei Paesi target
- [ ] I genitori possono ricevere le e-mail di invito (SMTP funziona)
- [ ] Un genitore può confermare l'account figlio, che poi funziona normalmente
- [ ] Il comportamento dopo lo scioglimento della tutela è conforme alle aspettative
