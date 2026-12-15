<h1>Quick Central Login: Erstanbieter ohne Bestätigung</h1>

Autorisierungsanfragen von Erstanbieter-Apps (`developer_id = 1`) geben den Code direkt aus, ohne eine Bestätigungsseite anzuzeigen; die Callback-URL trägt eine `spicallogin`-Markierung, anhand derer die integrierende Seite «Schnellanmeldung erfolgreich» anzeigt.

**Wird nicht mit dem Release-Paket verteilt**; bei Bedarf selbst klonen. Dieses Plugin ist im Kern eine Umsetzung der «zentralen Anmeldung von CaelLabID»; es auf anderen Sites zu installieren ist sinnlos.

## Installation

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Benötigt Core **≥ 1.10.2** (`oauth.authorize.quick` gibt es seit 1.3.2; `oauth.authorize.quick.settings`, das das Plugin seit 1.1.0 verwendet, gibt es seit 1.10.2).

## Was es tut

1. Hängt `oauth.authorize.quick` an: prüft, ob die Anfrage von einer Erstanbieter-App stammt und der Nutzer die Schnellanmeldung nicht deaktiviert hat.
1. Wenn ja, wird eine Marker-Zeichenkette zurückgegeben und der Core überspringt die Einzelabfrage der Berechtigungen:
  - Die App **wurde bereits autorisiert**: der Code wird direkt ausgegeben, der Callback trägt `spicallogin=<Kennzeichen>`;
  - **Noch nicht autorisiert**: eine Zwischenseite wird angezeigt (Check-Animation + automatisches Absenden), der Nutzer kommt direkt zurück, und der Callback **trägt nicht** `spicallogin`.
1. Hängt `oauth.authorize.quick.settings` an: teilt der Zwischenseite mit, dass der Einstieg «Schnellanmeldung deaktivieren» unter `/special/quick-login` liegt.
1. Bietet dem Nutzer unter `/special/quick-login` eine Umschaltseite.

Die Nutzerpräferenz liegt in der eigenen Tabelle des Plugins `quick_login_prefs`; **kein Eintrag = aktiviert** (standardmäßig an).

## Was Nutzer sehen

- An und App bereits autorisiert: beim Anmelden über die Erstanbieter-App kommt man direkt zurück, die Seite blinkt nicht.
- An, erste Nutzung: zuerst erscheint die Check-Zwischenseite, nach 1,2 Sekunden kehrt man automatisch zur App zurück.
- Aus: die Bestätigungsseite erscheint normal.
- Nutzer können es unter `/special/quick-login` ändern; auch die Zwischenseite hat einen Einstieg.

## Was die integrierende Seite tun muss

Trägt der Callback `spicallogin`, zeigt eine Meldung «Schnellanmeldung erfolgreich» — denn auf diesem Weg **wurde womöglich nie eine Autorisierungsseite gerendert**; der Nutzer kommt unbemerkt zurück, und ohne Hinweis denkt er, es habe nicht funktioniert.

```php
$quick = isset($_GET['spicallogin']);
```

**Nur prüfen, ob der Parameter vorhanden ist; den Wert niemals vergleichen**: der Wert ist eine Produktmarkierung (`caellab-launch-plan-sister-project-quick-login`), die sich ändert und von Instanz zu Instanz verschieden ist.

## Fallstricke

- **`developer_id = 1` ist die fest verdrahtete Erstanbieter-Prüfung**. Ist die eigene App der Site nicht id 1, korrigiere `developer_id` zuerst im Admin-Bereich, sonst läuft sie immer durch den Bestätigungsablauf.
- **Der Core hat die eingebaute Schnellanmeldung entfernt** (seit 1.3.2). Ältere Core-Versionen haben diese Fähigkeit eingebaut; Plugin und sie nicht gleichzeitig aktivieren.
- **Der Weg über die Bestätigungsseite ist die sichere Voreinstellung**. Installiere dieses Plugin nicht auf jeder Site, nur damit der Ablauf «flüssiger» wirkt — es setzt voraus, dass «diese App dieser Site selbst gehört».
- **Nachdem der Nutzer es deaktiviert hat**, steht in `quick_login_prefs` ein `0`-Eintrag; diesen Eintrag zu löschen aktiviert es wieder.

## Checkliste

- [ ] Core ≥ 1.3.2
- [ ] Der `developer_id` der Erstanbieter-App ist 1
- [ ] `/special/quick-login` lässt sich öffnen, der Schalter wird gespeichert
- [ ] Anmeldung über die Erstanbieter-App: keine Bestätigungsseite, Callback trägt `spicallogin`
- [ ] Nach dem Deaktivieren erscheint die Bestätigungsseite wieder
