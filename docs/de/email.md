<h1>E-Mail und Benachrichtigungen</h1>

E-Mail dient zwei Zwecken: **Kontoangelegenheiten** (Aktivierung, Wiederherstellung, Code für die Zwei-Schritt-Verifizierung) und **E-Mail-Kopien von Benachrichtigungen der Site**. Ist SMTP nicht konfiguriert, werden beide still übersprungen – die Funktion ist nicht kaputt, nur der Nutzer bekommt nichts.

Wie man SMTP konfiguriert und SPF/DKIM einrichtet, steht unter [E-Mail (SMTP)](integrate/smtp.nomen). Diese Seite behandelt die internen E-Mail- und Benachrichtigungsmechanismen der Site.

## E-Mail-Vorlagen

| E-Mail | Auslöser | Vorlage |
| --- | --- | --- |
| Aktivierung | Nach der Registrierung | Eingebaut, Button zeigt auf `/activate` |
| Bestätigung der E-Mail-Änderung | Nutzer fügt eine E-Mail hinzu oder ändert sie | Eingebaut |
| Passwort zurücksetzen | Auf Wunsch des Nutzers | Eingebaut |
| Zwei-Schritt-Verifizierungscode | Login benötigt einen zweiten Faktor und E-Mail ist gewählt | Eingebaut (Kurztext) |
| Wiederherstellungsanfrage genehmigt | Freigabe durch einen Admin | Eingebaut, Button zeigt auf einen Einmal-Link |
| Benachrichtigung des Admins über neue Anfrage | Eine neue Anfrage ist eingegangen | Eingebaut, nach Fenster zusammengefasst |
| Benachrichtigungs-E-Mail | Nachdem die Benachrichtigung der Site gespeichert wurde | Je nach Benachrichtigungsinhalt |

Alle E-Mails laufen über `EmailTemplate`: einheitlicher Kopf (Site-Name, Logo), Button-Stil und Fußzeile (Marke + Support-E-Mail). **Site-Name, Logo und Adresse kommen alle aus der Markenkonfiguration** – nicht fest in der Vorlage verdrahten.

Das Subjekt-Präfix ist `EmailTemplate::subjectPrefix()`, der Inhalt hat die Form `[Seitenname] Betreff`.

## Was Nutzer steuern können

| Einstellung | Wo sie liegt |
| --- | --- |
| Schalter für Benachrichtigungskategorien | `user_notification_settings` |
| E-Mail-Adresse | `user_emails` (die Haupt-E-Mail bestimmt die Empfangsadresse) |

Kein Eintrag bedeutet Standardverhalten (senden). Nutzer ändern das unter `/settings/notifications`.

## Benachrichtigungskategorien

Benachrichtigungen der Site gibt es in drei Kategorien (`NotificationHelper::CATEGORY_LABELS`):

| Typ | Beschreibung |
| --- | --- |
| Wichtige Systembenachrichtigungen | Sicherheitsrelevant, **nicht durch Nutzerschalter beeinflussbar** |
| Allgemeine Systembenachrichtigungen | Ankündigungen der Site |
| System-Interaktionen | Jemand erwähnt dich, etwas von dir wurde bearbeitet, so etwas |

Wichtige Benachrichtigungen kann man nicht abschalten – Abschalten hieße, dass Leute Nachrichten wie „dein Passwort wurde geändert“ verpassen.

## Versand-Drosselung

| Szenario | Drosselung |
| --- | --- |
| Erneutes Senden der Aktivierungs-E-Mail | `email_verify_last_sent_at`, pro Adresse in kurzer Zeit nur einmal |
| Benachrichtigung des Admins über neue Anfrage | `admin_notify_window` (Standard 86400 Sekunden = höchstens eine pro Tag) |

Regel für Anfrage-Benachrichtigungen: Bei der **ersten** Anfrage im Fenster wird sofort eine Zusammenfassung gesendet; spätere Anfragen im Fenster werden nur gespeichert, nicht versendet, und wenn das nächste Fenster beginnt, werden sie zusammen mitgesendet.

## Abgelehnte Adressen

`config/email-policy.php` blockt reservierte Domains und reservierte TLDs (wie `example.com`, `.test`, `.invalid`). Geblockte Antworten erhalten alle **denselben Text**, ohne nach Domain unterschiedliche Gründe.

Um Domains hinzuzufügen, von denen du keine E-Mails empfangen möchtest:

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Fehlersuche bei nicht zugestellten E-Mails

1. Ist `smtp.host` in `.env` / `installed.php` leer?
1. Suche im Fehlerprotokoll nach `SMTP` oder `mail` und prüfe Verbindungsergebnis und Fehlercodes.
1. Teste einmal separat von der Kommandozeile mit `swaks` (der Befehl steht in [SMTP](integrate/smtp.nomen)).
1. Landet die E-Mail im Spam-Ordner? Prüfe SPF / DKIM / DMARC.

**Die Seite zeigt immer „Gesendet“**, ob tatsächlich gesendet wurde oder nicht – das verhindert, dass über Erfolg oder Misserfolg des Versands die Existenz einer E-Mail-Adresse ermittelt wird. Man kann also nur über die Protokolle urteilen.

## E-Mail-Vorlagen ändern

Die Kernvorlagen liegen in `src/EmailTemplate.php` (Struktur) und in den E-Mail-Texten der Controller. Texte ändert man über `t()`-Schlüssel, nicht direkt die Strings: E-Mails müssen der Sprache folgen.

```php
$subject = t('Your password was changed');
```

## Stolperfallen

- **`from_email` passt nicht zum SMTP-Konto**: vom Empfänger abgelehnt.
- **Relative Links in E-Mails**: Nutzer öffnen `http://localhost/...`. Baue Links immer mit `base_url` zu absoluten Adressen.
- **Große Anhänge**: Beweisdokumente nicht in die E-Mail packen, nur Links senden.
- **Sensible Informationen in Benachrichtigungs-E-Mails**: E-Mails können weitergeleitet werden – im Text nur „was passiert ist“ schreiben, keine Details.

## Checkliste

- [ ] SMTP konfiguriert und eine E-Mail auf einer echten Adresse empfangen
- [ ] Das Subjekt-Präfix zeigt den Site-Namen, nicht einen Standardwert
- [ ] Links in E-Mails sind absolute Adressen und lassen sich öffnen
- [ ] Wichtige Benachrichtigungen wurden nicht durch Nutzerschalter deaktiviert
- [ ] Abgelehnte Domains nach Bedarf hinzugefügt
- [ ] Keine SMTP-Authentifizierungsfehler im Fehlerprotokoll
