<h1>Sicherheitsrichtlinie</h1>

Diese Seite behandelt, welche Einstellungen ab Werk sicherheitsrelevant sind und nicht verändert werden sollten. Die Aspekte der Bereitstellung (nginx, Berechtigungen, Sicherungen) findest du unter [Reverse-Proxy](integrate/reverse-proxy.nomen) und [Sichern und Wiederherstellen](integrate/backup-restore.nomen).

## Passwort-Hashing

Algorithmus und Parameter stehen in `config/passwords.php`, Standard ist `auto`: Wenn der Host Argon2id besitzt und `memory_limit` ausreicht (PHP benötigt standardmäßig 64 MiB), wird Argon2id verwendet, andernfalls automatisch bcrypt.

- Hosts mit wenig Speicher müssen nicht direkt auf bcrypt umstellen: Es lohnt sich mehr, Argon2id auf die Mindestparameter von OWASP zu senken (`'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1`). Beachte: Das betrifft nur neue Hashes; bei der Verifizierung vorhandener Argon2id-Hashes wird weiterhin Speicher gemäß dem eigenen `memory_cost` benötigt.
- PHP ohne Argon2-Unterstützung fällt auf bcrypt zurück; im Protokoll steht dann `[SECURITY] Passwort-Hash-Konfiguration herabgestuft`; die Site-Gesundheit markiert es als `recommended`.
- Der Pepper im bcrypt-Pfad läuft über eine HMAC-SHA-384-Vorhaschung und stößt nicht an die 72-Byte-Grenze von bcrypt.
- Algorithmus oder Parameter zu wechseln** verhindert nicht, dass bestehende Benutzer sich anmelden können**: Verifiziert wird nach dem Algorithmus des jeweiligen Hash in der Datenbank.
- Alte Hashes werden bei erfolgreicher Anmeldung automatisch neu geschrieben (`upgrade => 'on_login'`); auch historische Hashes ohne Pepper laufen über diesen Weg. Auf `off` gestellt wartet man nur darauf, dass Benutzer ihr Passwort selbst ändern.
- **Rufe `password_hash` nicht direkt in Controllern auf**; nutze einheitlich `Nomen\Src\Password`, sonst bleiben beim Algorithmuswechsel Fälle aus.

## pepper

Der Pepper wird an den Klartext angehängt (Argon2id) oder als HMAC-Schlüssel verwendet (bcrypt); er wird nicht in der Datenbank gespeichert.

- Er steht in `APP_PEPPER` in `.env` (bzw. `pepper` in `installed.php`).
- **Sobald es Benutzer gibt, darf er nie geändert werden**: Jede Änderung würde alle Passwörter unprüfbar machen, und das ist nicht rückgängig zu machen.
- Ist er nicht gesetzt, schreibt das Protokoll beim Start `[SECURITY] APP_PEPPER nicht konfiguriert`.

## CSRF

Alle POST-Formulare tragen ein Token: `Csrf::field()` gibt es aus, `Csrf::verify()` prüft es.

- Die eigenen POST-Handler von Plugins müssen `Csrf::verify()` selbst aufrufen; die Routen-Schicht tut das nicht.
- Auch schreibende Module der Site-API müssen selbst prüfen (der Kern verwaltet nur Leserechte).
- Wird in Backend-Formularen `data-admin-ajax` verwendet, übernimmt die äußere Schicht das Token, aber** das Formular muss weiterhin `Csrf::field()` enthalten**.

## Anmeldeschutz

| Konfiguration | Standard | Funktion |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Captcha wird erst verlangt, wenn die Anmeldeversuche einer IP pro Minute diesen Wert überschreiten |
| `login_ip_hard_limit` | 20 | Harte Obergrenze pro IP und Minute; darüber wird direkt abgelehnt |
| `login_failed_method_ttl` | 900 | Wie lange der Hinweis „Diese Methode war gerade nicht erfolgreich" bleibt |
| `two_factor_pending_ttl` | 600 | Gültigkeit der Sitzungen mit ausstehender Zwei-Faktor-Prüfung |

Die Begrenzung wird nach **IP** berechnet. Steht ein CDN davor, muss die echte IP durchgereicht werden, sonst teilt sich ein ganzes Büro einen Begrenzungs-Bucket.

## Endpunkt-Begrenzung

| Endpunkt | Limit |
| --- | --- |
| `POST /oauth/token` | 30 pro Minute pro IP |
| `GET /api/userinfo` | 60 pro Minute pro IP |
| `GET /api/token-info` | 30 pro Minute pro IP |
| `GET /api/version` | 60 pro Minute pro IP |
| `GET /auth/<slug>/redirect` | 120 pro Minute pro IP |

Bei Überschreitung kommt 429 mit `Retry-After`.

## Sitzungen

| Element | Wert |
| --- | --- |
| Nicht angemeldete Besucher | `session_lifetime` (2 Stunden) |
| Gleitende Gültigkeit nach der Anmeldung | `login_ttl` (30 Tage, verlängert sich bei jedem Besuch) |
| Harte Obergrenze nach der Anmeldung | `login_max_ttl` (90 Tage ab dem Anmeldezeitpunkt) |
| Öffentliche Geräte | Browser-Sitzungs-Cookie, erlischt beim Schließen des Browsers |

`gc_maxlifetime` von PHP wird auf 90 Tage angehoben (PHP erlaubt nur eine globale Einstellung), daher bleiben auch die serverseitigen Daten anonymer Sitzungen 90 Tage.

## Tokens

- Access-/Refresh-Tokens werden **nur als Hash gespeichert**; der Klartext wird nur bei der Ausstellung einmal zurückgegeben.
- Autorisierungscode 10 Minuten, Access 1 Stunde, Refresh 180 Tage.
- Einmal verwendet, verfällt der alte Refresh sofort (Rotation).
- `sub` wird pro Anwendung erzeugt; zwischen Anwendungen kann es keine Identitätsvermischung geben.

## Antwort-Header

Global gesetzt in `public/index.php`:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS fügt nginx einheitlich hinzu; im Code wird es nicht wiederholt. **Ziehe die CSP nicht so eng an, dass Inline-Skripte verboten sind** – das Layout enthält Inline-Skripte gegen Aufblitzen, sonst gibt es einen weißen Bildschirm.

## Uploads

- Avatare 135×135, max. 2 MB, abgelegt unter `public/assets/avatars/`.
- Belegmaterial unter `public/assets/recovery/`, einzeln 1 MB, höchstens 5 Stück.
- Plugin-Statikressourcen werden nur für Whitelist-Typen ausgeliefert (css/js/Bilder/Schriften/json); Pfade dürfen `assets/` nicht verlassen.
- **Upload-Verzeichnisse dürfen kein PHP ausführen**: `.php` unter `public/assets/*` sollte nginx ablehnen auszuführen.

## Debug-Schalter

`APP_DEBUG` in `.env`: Ist er an, tragen 500-Seiten den Ausnahmetyp, die Dateizeile und den Aufrufstapel.

**In Produktion immer aus.** Prüfung vor der Auslieferung:

```bash
grep -i '^APP_DEBUG' .env
```

## Plugins und Skins

Plugins laufen als PHP mit vollen Rechten; auch Skin-Templates werden direkt per `require` eingebunden. **Eine Drittanbieter-Erweiterung zu installieren heißt, ihr die Code-Rechte der Site zu geben**; installiere nur Vertrauenswürdiges. Die Kern-Invarianten (Passwörter, Zwei-Faktor-Schutz, Wiederherstellungsprüfung) **werden nicht zu Hooks gemacht, die das Ergebnis verändern können**.

## Passwortrichtlinie

Es gibt keine erzwungenen Komplexitätsregeln (Länge, Zeichenarten) – solche Regeln bringen wenig echten Nutzen und erzeugen eher `Password1!`. Was wirklich wirkt:

- Argon2id (bcrypt, wenn der Host es nicht unterstützt) + Pepper;
- Anmeldebegrenzung + Captcha;
- optionale Zwei-Faktor-Prüfung;
- die Kontowiederherstellung erfordert manuelle Prüfung.

Um eigene Regeln zu ergänzen, füge die Prüfung in `handleRegister` hinzu; das Hashing läuft einheitlich über `Nomen\Src\Password` – rufe `password_hash` nicht direkt in Controllern auf.

## Selbstprüf-Liste

- [ ] `APP_PEPPER` ist zufällig, gesichert und wurde nie geändert
- [ ] `APP_DEBUG` in Produktion aus
- [ ] CDN reicht die echte IP durch (sonst ist die Begrenzung sinnlos)
- [ ] Upload-Verzeichnisse führen kein PHP aus
- [ ] Alle installierten Plugins/Skins sind vertrauenswürdig
- [ ] Zwei-Faktor-Prüfung bei Bedarf aktiv und SMTP verfügbar
- [ ] Sicherungsdateien liegen außerhalb des Web-Roots
