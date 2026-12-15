<h1>Familien und Vormundschaft</h1>

Für minderjährige Konten entwickelt: eine Familiengruppe, mehrere Vormünder, die beaufsichtigten Konten. **Standardmäßig deaktiviert**; zum Verwenden zuerst in `config/installed.php` unter `app.features` `guardians` aktivieren (oder `FEATURE_GUARDIANS=1`).

## Was nach dem Aktivieren dazukommt

| Fähigkeit | Beschreibung |
| --- | --- |
| Bestimmung des Einwilligungsalters | Prüft bei der Registrierung länderspezifisch, ob jemand minderjährig ist (`config/consent-age.php`) |
| Einwilligung der Eltern | Ein minderjähriges Konto hat entweder eine verifizierte E-Mail oder die Bestätigung eines Elternteils (`consent_at`) |
| E-Mail der Eltern | Die Adresse eines Elternteils kann Bestätigungsmails für das Kind empfangen |
| Familienseite | `/family`, zum Verwalten von Mitgliedern, Einladungen und Auflösung von Beziehungen |

Die Altersliste ist länderspezifisch; nicht gelistete Länder verwenden `default` (16). Die Werte sind Produktpolitik; die rechtliche Grundlage steht in `config/consent-age-sources.php`.

## Daten

```
family_groups    Familiengruppen (mit unid)
family_members   Mitglieder: wer wessen Erziehungsberechtigter ist, Einladungsstatus, ob die Beziehung aufgelöst wurde
```

Ein minderjähriges Konto gehört zu einer Familiengruppe; ein Vormund kann in mehreren Gruppen sein. **Eine Beziehung aufzulösen ist kein Löschen einer Zeile**, sondern das Markieren eines Zeitpunkts, das einen Prüfpfad hinterlässt.

## Seiten und Schnittstellen

| Pfad | Zweck |
| --- | --- |
| `/family` | Familienseite: Mitgliederliste, ausstehende Einladungen |
| `POST /family/invite-parent` | Elternteil einladen |
| `POST /family/accept` | Einladung annehmen |
| `POST /family/guardian/add` | Vormund hinzufügen |
| `POST /family/child/create` | Kinderkonto erstellen |
| `POST /family/child/profile` | Elternteil ändert Geschlecht / Geburtsdatum des Kindes |
| `POST /family/claim`、`/claim/send` | Beanspruchen (Kinderkonto an die aktuelle Familie binden) |
| `POST /family/leave` | Familiengruppe verlassen |
| `POST /family/release` | Vormundschaftsbeziehung auflösen |
| `POST /family/child/reset`、`/reset/send` | Passwort des Kindes zurücksetzen |
| `GET /family/child/status` | Status des Kinderkontos |

## Verhältnis zum Verifizierungs-Gate

Das „E-Mail-Verifizierungs-Gate" nach dem Anmelden lässt zwei Fälle durch:

1. `users.email_verified = 1` (die eigene E-Mail wurde verifiziert);
1. `FamilyHelper::guardianConfirmed($userId)` ist wahr (ein Elternteil hat bestätigt).

Ein Kinderkonto kann also ganz ohne E-Mail auskommen und über den Weg der Eltern zur normalen Nutzung gelangen. **Das bedeutet auch, dass von einem Elternteil bestätigte Konten die E-Mail-Verifizierung überspringen können** — das ist beabsichtigt, sonst könnten Minderjährige das Angebot nicht nutzen.

## Vormundschaft in Plugins prüfen

Schreiben Sie kein eigenes SQL:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // Erziehungsberechtigten erlauben, bestimmte Daten des Kindes zu sehen
}
```

`FamilyHelper` bietet außerdem `childMembership()`, `guardianConfirmed()` und `createUnclaimedGroup()`.

## Stolperfallen

- **Der Funktionsschalter entscheidet nur über An/Aus, nicht über das Ergebnis**: Nach dem Aktivieren wird das Einwilligungsalter weiterhin nach `consent-age.php` berechnet und nicht allein deshalb entschärft, weil die Funktion aktiviert ist.
- **Ein Kinderkonto ohne E-Mail ist ein normaler Zustand**: Gehen Sie in Plugins nicht davon aus, dass jedes Konto eine E-Mail hat.
- **Die E-Mail der Eltern und das Konto der Eltern sind nicht dasselbe**: Ein Elternteil hat möglicherweise kein Konto, sondern nur eine Empfangsadresse.
- **Die Auflösung der Vormundschaft wirkt sofort**: Danach ist das Kinderkonto wieder im Zustand „E-Mail selbst verifizieren müssen" und kann zur Aktivierungsseite weitergeleitet werden.
- **Die Einwilligungsalters-Liste muss gepflegt werden**: Bei Rechtsänderungen anpassen und nach der Änderung neu starten (PHP liest die Konfigurationsdateien erneut).

## Checkliste

- [ ] `features.guardians` ist aktiviert
- [ ] `consent-age.php` enthält die Altersangaben für die Zielländer
- [ ] Eltern können Einladungsmails empfangen (SMTP funktioniert)
- [ ] Ein Elternteil kann das Kinderkonto bestätigen; danach funktioniert es normal
- [ ] Das Verhalten nach Auflösung der Vormundschaft entspricht den Erwartungen
