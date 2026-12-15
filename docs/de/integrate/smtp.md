<h1>E-Mail (SMTP)</h1>

Auch ohne SMTP-Konfiguration läuft die Site, nur verschickt sie keine E-Mails: Aktivierungsmails nach der Registrierung, Passwort-Wiederherstellung und Benachrichtigungsmails werden alle still übersprungen; auf der Seite erscheint kein Fehler. **Wenn also nach der Registrierung keine E-Mail ankommt, prüfe zuerst, ob SMTP konfiguriert ist.**

## Konfiguration

`config/email.php` (oder die `SMTP_*`-Einträge in `.env` oder der `smtp`-Abschnitt, den der Installer in `config/installed.php` schreibt):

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

Priorität: `.env` → `installed.php` → die hier stehenden Literale. Ein leerer `host` bedeutet: keine E-Mails werden verschickt.

Häufige Kombinationen:

| Port | encryption | Beschreibung |
| --- | --- | --- |
| 587 | `tls` | Standard-Submission-Port, zuerst Klartext, dann STARTTLS. **Empfohlen** |
| 465 | `ssl` | Von Anfang an TLS; bei älteren Anbietern üblich |
| 25 | leer | Zustellung zwischen Servern; viele Cloud-Anbieter blockieren ausgehenden Port 25 |

`from_email` muss zur Domain von `host` passen, sonst wird es vom Empfänger abgelehnt. `from_name` ist der Anzeigename; leer lassen, um den Sitenamen zu verwenden.

## Die drei DNS-Einträge der Absender-Domain

SMTP zu konfigurieren bedeutet nur „versenden können" – ob die Mail im Posteingang landet, hängt von diesen drei Punkten ab:

| Eintrag | Zweck |
| --- | --- |
| SPF | Legt fest, welche Server Mails in deinem Namen versenden dürfen. `v=spf1 include:... ~all` |
| DKIM | Signiert die Mails und belegt, dass sie nicht verändert wurden. Der Anbieter liefert einen TXT-Eintrag; einfach übernehmen |
| DMARC | Sagt dem Empfänger, was zu tun ist, wenn SPF/DKIM fehlschlagen. `v=DMARC1; p=none; rua=mailto:...` |

Beginne mit `p=none`, beobachte eine Weile und sammle Berichte, dann verschärfe auf `quarantine` / `reject`. **Wer SPF überspringt und trotzdem versendet, landet bei Gmail praktisch direkt im Spam-Ordner.**

## E-Mail-Richtlinie

`config/email-policy.php` blockiert Adressen, die offensichtlich erfunden sind:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- Reservierte Domains und reservierte Endungen stammen aus RFC 2606 / 6761 / 7686; unter diesen kann im DNS niemals eine Mail ankommen.
- `blocked_domains` ist dafür da, dass der Site-Betreiber Domains aufnimmt, die er nicht mag.
- Geblockte Adressen erhalten alle **dieselbe Antwort** (`EmailPolicy::REJECT_MESSAGE`); die Gründe werden nicht je Domain unterschieden – eine Einzelbegründung würde dem Absender verraten, dass „nur noch eine Domain fehlt".

## Drosselung der Benachrichtigungsmails

Die „Neues Ticket"-Warnung für Admins wird über `admin_notify_window` gebündelt: Beim ersten Ticket im Fenster wird eine Mail versendet, die übrigen werden nur gespeichert und mit dem nächsten Fenster zusammen verschickt. Standard 86400 Sekunden (höchstens eine pro Tag).

Die Kategorie-Schalter für Benachrichtigungen auf Nutzerseite stehen in `user_notification_settings`; ohne Eintrag gilt der Standard (senden).

## Test

Am schnellsten geht es über den Ablauf „Passwort vergessen":

1. Eine Adresse angeben, die **wirklich Post empfangen kann**.
1. Prüfen, ob die Seite Erfolg meldet (ob versendet oder nicht, die Seite meldet immer Erfolg – so lässt sich nicht abfragen, ob eine Adresse existiert).
1. Im Postfach nachsehen; kam nichts an, den Fehler-Log ansehen.

Der Log enthält Verbindungsergebnis und Fehlercodes von SMTP. Häufig:

| Fehler | Ursache |
| --- | --- |
| `Connection refused` | host / port falsch oder ausgehende Verbindungen blockiert |
| `Authentication failed` | Benutzername oder Passwort falsch, oder es ist ein „Autorisierungscode" statt des Login-Passworts nötig |
| `Sender address rejected` | Die Domain von `from_email` ist für dieses SMTP-Konto nicht freigegeben |
| `Certificate verify failed` | Mit `ssl` mit einem Dienst verbunden, der es nicht unterstützt, oder die Serverzeit ist falsch |

Schneller Check per Kommandozeile (ohne Nomen):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<Benutzername>" --auth-password "<Passwort>" --tls
```

## Was man nicht tun sollte

- **Nicht die E-Mail-Adresse des Nutzers in `from_email` eintragen.** Sie wird als Fälschung behandelt und landet direkt im Spam.
- **Dieselbe Mail nicht häufig erneut versenden.** Aktivierungsmails sind gedrosselt (`email_verify_last_sent_at`); daran vorbeizukommen holt sich nur Rate-Limits.
- **Keine privaten Daten außer dem Token in den Mailtext.** Mails werden weitergeleitet und archiviert.
- **Das SMTP-Passwort nicht ins Repository schreiben.** `config/email.php` wird mit dem Paket ausgeliefert; das Passwort gehört in `.env` oder `installed.php`.

## Checkliste

- [ ] `host` ist nicht leer
- [ ] Port und encryption passen zusammen (587+tls / 465+ssl)
- [ ] Die Domain von `from_email` stimmt mit dem SMTP-Konto überein
- [ ] SPF / DKIM / DMARC sind alle eingerichtet
- [ ] Mindestens einmal mit einer echten Mailbox empfangen
- [ ] Im Fehler-Log ist kein Authentifizierungsfehler
