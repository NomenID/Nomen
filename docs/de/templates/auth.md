# Vorlage: Login- und Registrierungsseite

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen einfach neu generieren, manuelle Bearbeitungen werden überschrieben.
>
> Quelle: `Response::view()`-Aufrufstellen im Code und `docs-internal/docmeta/templates.json`

### login

Loginseite. Passwort, E-Mail-Verifizierungscode, temporärer Schlüssel, biometrische Authentifizierung und Drittanbieter-Login – fünf Methoden wechseln auf einer Seite; welche angezeigt werden, bestimmt der Schalter „Login-Methoden" des Administrators.

- Datei: `templates/login.php`
- Variablen: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Hinweis: Die Insel `LoginApp` wird eingebunden und übernimmt die gesamte Seite; ohne JavaScript wird nur ein englischer Hinweis angezeigt, kein reines HTML-Loginformular.

### register

Registrierungsseite. Ist die Passwortregistrierung deaktiviert, bleibt nur der Drittanbieter-Login-Button; diese Entscheidung liegt in der `passwordRegistration`-Eigenschaft von `RegisterApp`.

- Datei: `templates/register.php`
- Variablen: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Hinweisseite „Gehe zur E-Mail und klicke den Aktivierungslink" nach abgeschlossener Registrierung.

- Datei: `templates/register-verify.php`
- Variablen: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Landingpage für den Aktivierungslink. Erfolg, Fehlschlag und bereits aktiviert – alle drei Ergebnisse nutzen diese Seite und werden über Variablen unterschieden.

- Datei: `templates/activate.php`
- Variablen: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Eingabeseite für die Zwei-Faktor-Verifizierung. Nach bestandener Login-Prüfung wird hier angehalten; erst mit korrektem TOTP oder Wiederherstellungscode wird wirklich eine Sitzung erstellt.

- Datei: `templates/2fa-verify.php`
- Variablen: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Bestätigungsseite für die OAuth-Autorisierung. Listet App-Namen, angeforderte Scopes und das aktuell eingeloggte Konto; bei `prompt=none` oder bereits erteilter Autorisierung wird diese Seite nicht gerendert.

- Datei: `templates/authorize.php`
- Variablen: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Hinweis: Ohne JavaScript wird nur ein englischer Hinweis angezeigt, kein Autorisierungsformular gerendert.

### fast-pass

Seite für temporäre Schlüssel (Fast Pass). Erzeugt Einmal-Anmeldedaten für Situationen, in denen die Passworteingabe unpraktisch ist.

- Datei: `templates/fast-pass.php`
- Variablen: `error`, `success`, `redirect_to`
- Hinweis: Die Insel `FastPassApp` wird eingebunden; ohne JavaScript wird nur ein englischer Hinweis angezeigt, kein reines HTML-Formular.
