<h1>Branding und Erscheinungsbild</h1>

Seitenname, Logo, Copyright, rechtliche Links, Fußzeile und Startseite kommen alle aus zwei Quellen: den Standardwerten in `config/brand.php` und den tatsächlichen Werten unter „Einstellungen" im Admin-Bereich. **Verdrahten Sie diese Dinge nicht fest in Layouts und Vorlagen** – sonst müssen Sie für eine Änderung des Seitennamens einen ganzen Stapel Dateien anpassen.

## Alle brand.php-Schlüssel

| Schlüssel | Umgebungsvariable | Beschreibung |
| --- | --- | --- |
| `name` | `BRAND_NAME` | Seitenname; wird für Titel, Kopfzeile, Fußzeile und das Präfix des E-Mail-Betreffs verwendet |
| `base_url` | `APP_URL` | absolute Adresse (`https://example.com`, ohne abschließenden Schrägstrich) |
| `support_email` | `SUPPORT_EMAIL` | öffentliche Support-E-Mail, wird auf Seiten angezeigt |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | Empfänger für Admin-Ticket-Benachrichtigungen, getrennt von der obigen Adresse |
| `session_name` | `SESSION_NAME` | der Name des Session-Cookies |
| `logo` | `BRAND_LOGO` | Seitenlogo; wird von Kopfzeile / Favicon / Fußzeile verwendet; leer fällt es auf das mitgelieferte Icon zurück |
| `copyright` | `BRAND_COPYRIGHT` | Copyright-Zeile in der Fußzeile; leer versteckt sie |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | jeweils eigene Umgebungsvariable | Richtlinien-Seiten; leer versteckt sie |
| `policies` | — | höchstens drei Richtlinien; `role` nimmt `privacy` / `terms` / `other` |
| `additional_terms` | — | zusätzliche Bedingungen, unbegrenzt, als eigene Gruppe angezeigt |
| `legal_links` | — | Liste der Links zu rechtlichen Angaben auf den Authentifizierungsseiten |
| `support_name` | `BRAND_SUPPORT_NAME` | Name des Support-Teams; leer schreibt es „Support-Team" |
| `footer_links` | — | Array mit Fußzeilen-Links |
| `powered_by` | — | in der Fußzeile `Powered by Nomen`; `false` deaktiviert es |

## Die Copyright-Zeile kann einen Link enthalten

```php
'copyright' => '© 2026 [CaelLab](https://www.caellab.com)',
```

`[Text](Link)` wird zu einem `<a>` gerendert; der Rest wird maskiert. Nur diese eine Syntax wird unterstützt – kein HTML hineinpacken.

## Die drei Arten rechtlicher Links

| Schlüssel | Wo es erscheint | Anzahl |
| --- | --- | --- |
| `policies` | das Häkchenfeld bei der Registrierung, die Fußzeile | höchstens 3, `role` entscheidet über den Zweck |
| `additional_terms` | eigene Gruppe | unbegrenzt |
| `legal_links` | unten auf den Anmeldeseiten und Seiten für temporäre Schlüssel | unbegrenzt; leer fällt auf die drei `privacy_url`-Einträge zurück |

Wenn das `label` eines `policies`-Eintrags leer ist, verwenden `privacy` / `terms` Wörterbuchschlüssel (die übersetzt werden), und `other` muss sein eigenes Label schreiben.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**Was in der Verwaltung geändert wurde, hat Vorrang**; `brand.php` enthält nur Standardwerte.

## Logo

Zwei Wege:

1. Im Admin-Bereich unter „Einstellungen" hochladen (135×135, max. 2 MB, landet in `public/assets/develops/`).
1. Direkt eine Adresse angeben: `BRAND_LOGO=/assets/brand/icon.svg`.

Wenn dem Server GD fehlt oder das Verzeichnis nicht beschreibbar ist, wird aus dem Hochladen automatisch „Link eingeben". **Das Favicon verwendet dieselbe Datei**, daher ist ein quadratisches SVG oder PNG am besten.

## Die drei Startseiten-Modi

Wird unter „Startseite" im Admin-Bereich gewählt:

| Modus | Rendert | Wann verwenden |
| --- | --- | --- |
| Standard | `templates/home.php` | die meisten Sites |
| eine Pages-Seite | `templates/home-page.php` | wenn die Startseite ein Dokument ist |
| Benutzerdefinierte Vorlage | `templates/home-custom.php` + `config/home-*.php` | komplett eigenes Layout |

Beispiel einer benutzerdefinierten Vorlage (`config/home-example.php`):

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => 'Ein Absatz, der erklärt, wozu das gut ist',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

In dem Array, das die Vorlagendatei zurückgibt, ist `sections` ein Array aus HTML-Fragmenten. **Dieses HTML wird nicht maskiert**, schreiben Sie also nur Strings, die Sie selbst kontrollieren.

## Titel / Untertitel / Buttons der Startseite

Diese Werte der Standard-Startseite werden aus dem Admin-Bereich gelesen; bei Leerwert greifen die Wörterbuch-Standardwerte:

| Einstellung | Bei Leerwert |
| --- | --- |
| Titel | der Seitenname |
| Untertitel | „Eine Galaxie freier Konten" (übersetzt je nach Sprache) |
| Primär-Button | „Herunterladen", zeigt auf `/w/download` |
| Sekundär-Button | „Demo", zeigt auf `/login` |

Die untere Link-Reihe (Dokumente / Versionsinfo / GitHub) lässt sich einzeln verstecken, und eigene Links lassen sich ergänzen.

## Fußzeile

Alles läuft über `Footer::render()`: zuerst wird `config/footer.php` gesucht, sonst das `partials/footer.php` des aktuellen Skins verwendet.

```bash
cp config/footer.example.php config/footer.php
```

Im Fragment stehen `$brand` / `$links` / `$layout` zur Verfügung. Plugins ergänzen Links über `footer.links` und ändern das finale HTML über `footer.html`.

`config/footer.php` ist **nicht in git** (es enthält Seiten-Eigenes) und wird bei Updates nicht überschrieben.

## Andere Stellen, die die Marke verwenden

Die Werte von `Brand` werden außerdem verwendet für:

- das Präfix des E-Mail-Betreffs (`EmailTemplate::subjectPrefix()`)
- den TOTP-Aussteller (der Name, der in Authenticator-Apps angezeigt wird)
- den WebAuthn-RP-Namen (der Name im Biometrie-Dialog)
- das Präfix des Titels für In-Site-Benachrichtigungen

Nach einer Änderung des Seitennamens ändern sich alle diese Stellen automatisch mit; es ist nicht nötig, jede einzeln anzupassen.

## Stolperfallen

- **`base_url` mit abschließendem Schrägstrich**: zusammengesetzte Links werden zu `//login`, und OAuth-Rückrufe passen ebenfalls nicht mehr.
- **Seitenname in der Verwaltung geändert, aber E-Mails zeigen noch den alten Namen**: das E-Mail-Präfix liest dieselbe Markenkonfiguration – prüfen Sie `app.name` in `installed.php`.
- **HTML in der Copyright-Zeile**: nur `[Text](Link)` wird unterstützt; Dinge wie `<br>` erscheinen wörtlich als Text.
- **Wenn `powered_by` deaktiviert ist**: Die Fußzeile hat dann keinen Eintrag für die Versionsseite mehr, und reines HTML enthält keinen Link zu `/special/version`.

## Checkliste

- [ ] Seitenname, `base_url` und Support-E-Mail sind alle ausgefüllt
- [ ] Das Logo ist quadratisch und das Favicon wird korrekt angezeigt
- [ ] Die rechtlichen Links öffnen alle echte Seiten
- [ ] Jeder der drei Startseiten-Modi wurde einmal ausprobiert
- [ ] Copyright-Zeile und Links in der Fußzeile sind korrekt
- [ ] Auf einem Telefon geöffnet und angesehen
