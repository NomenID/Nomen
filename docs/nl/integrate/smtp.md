<h1>E-mail (SMTP)</h1>

De site draait prima zonder SMTP-configuratie; hij verstuurt alleen geen e-mail: registratie-activering, wachtwoordherstel en notificatie-e-mails worden allemaal stil overgeslagen en er verschijnen geen fouten op de pagina. **Dus het eerste dat je moet controleren als er "na het registreren geen e-mail binnenkomt", is of SMTP is geconfigureerd.**

## Configuratie

`config/email.php` (of de `SMTP_*`-items in `.env`, of het `smtp`-gedeelte dat de installer in `config/installed.php` schrijft):

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

Prioriteit: `.env` → `installed.php` → de letterlijke waarden hier. Een lege `host` betekent dat er geen e-mail wordt verzonden.

Veelvoorkomende combinaties:

| Poort | encryption | Omschrijving |
| --- | --- | --- |
| 587 | `tls` | Standaard verzendpoort; eerst plaintext, dan STARTTLS. **Aanbevolen** |
| 465 | `ssl` | Direct TLS; gebruikelijk bij oudere providers |
| 25 | leeg | Levering tussen servers; veel cloudproviders blokkeren uitgaand 25 |

`from_email` moet overeenkomen met het domein van `host`, anders wijst de andere kant het af. `from_name` is de weergavenaam; als die leeg is, wordt de sitenaam gebruikt.

## De drie DNS-records van het verzenddomein

Een geconfigureerde SMTP betekent alleen "er kan worden verzonden"; of het in de inbox terechtkomt, hangt af van deze drie dingen:

| Record | Doel |
| --- | --- |
| SPF | Verklaart welke servers namens jou e-mail mogen versturen. `v=spf1 include:... ~all` |
| DKIM | Ondertekent de e-mail om te bewijzen dat hij niet is gewijzigd. De provider geeft je een TXT-record; voeg het gewoon toe |
| DMARC | Vertelt de andere kant wat te doen als SPF/DKIM falen. `v=DMARC1; p=none; rua=mailto:...` |

Begin met `p=none`, kijk een tijdje en verzamel rapporten, en draai daarna aan naar `quarantine` / `reject`. **Als je SPF overslaat en gewoon verstuurt, gooit Gmail het vrijwel zeker regelrecht in de spam.**

## E-mailbeleid

`config/email-policy.php` blokkeert adressen die duidelijk verzonnen zijn:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- De gereserveerde domeinen en gereserveerde TLD's komen uit RFC 2606 / 6761 / 7686; e-mail daarnaartoe kan nooit worden bezorgd.
- `blocked_domains` is voor de sitebeheerder om domeinen toe te voegen die hij niet wil.
- Geblokkeerde adressen krijgen allemaal **dezelfde melding** (`EmailPolicy::REJECT_MESSAGE`); de redenen worden niet per domein gesplitst — ze apart geven is hetzelfde als tegen de beller zeggen "je zit nog één domein verwijderd van doorkomen".

## Notificatie-e-mails beperken

De melding "nieuw ticket" voor de beheerder wordt gebundeld via `admin_notify_window`: wanneer het eerste ticket van een venster binnenkomt, wordt één e-mail verzonden, de rest gaat alleen de database in en wordt samen verzonden bij het volgende venster. Standaard 86400 seconden (maximaal één per dag).

De categorie-schakelaars voor notificaties aan gebruikerszijde staan in `user_notification_settings`; geen rij betekent de standaard (verzenden).

## Testen

De snelste manier is om "Wachtwoord vergeten" te doorlopen:

1. Voer een e-mailadres in dat **daadwerkelijk post kan ontvangen**.
1. Controleer of de pagina succes meldt (of het nu is verzonden of niet, de pagina meldt altijd succes — om te voorkomen dat wordt nagegaan of een adres bestaat).
1. Haal het op in de inbox; als het niet aankomt, controleer het foutenlogboek.

Het logboek bevat SMTP-verbindingsresultaten en foutcodes. Veelvoorkomende:

| Fout | Oorzaak |
| --- | --- |
| `Connection refused` | Verkeerde host / poort, of uitgaand verkeer is geblokkeerd |
| `Authentication failed` | Verkeerde gebruikersnaam of wachtwoord, of er is een "autorisatiecode" nodig in plaats van het inlogwachtwoord |
| `Sender address rejected` | Het domein van `from_email` is niet een dat dit SMTP-account mag gebruiken |
| `Certificate verify failed` | Verbonden met `ssl` naar een dienst die het niet ondersteunt, of de serverklok staat verkeerd |

Snelle controle op de commandoregel (zonder via Nomen te gaan):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## Wat je niet moet doen

- **Zet geen e-mailadres van een gebruiker in `from_email`**. Het wordt als vervalst behandeld en gaat regelrecht naar de spam.
- **Stuur dezelfde e-mail niet herhaaldelijk opnieuw**. Activeringsmail heeft een beperking (`email_verify_last_sent_at`); het omzeilen ervan is vragen om rate limits.
- **Zet geen privégegevens behalve de token in de e-mailtekst**. E-mails worden doorgestuurd en gearchiveerd.
- **Commit het SMTP-wachtwoord niet naar de repository**. `config/email.php` is een bestand dat met het pakket wordt verspreid; zet het wachtwoord in `.env` of `installed.php`.

## Checklist

- [ ] `host` is niet leeg
- [ ] Poort en encryption passen bij elkaar (587+tls / 465+ssl)
- [ ] Het domein van `from_email` komt overeen met het SMTP-account
- [ ] SPF / DKIM / DMARC zijn allemaal geconfigureerd
- [ ] Een keer een echte e-mail ontvangen
- [ ] Geen authenticatiefouten in het foutenlogboek
