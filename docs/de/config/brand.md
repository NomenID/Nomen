# config/brand.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen einfach neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/brand.php`

Markenbezogene Fallback-Werte: Seitenname, Adresse, Support-E-Mail, Symbol, Fußzeilen-Copyright, rechtliche Links. Der Installationsassistent und die „Einstellungen" im Adminbereich schreiben in `installed.php` und die Datenbank; die Literale hier sind nur Anfangswerte. Im Adminbereich geänderte Werte überschreiben diese hier nicht rückwirkend.

Insgesamt 18 Einträge.

## Konfigurationseinträge

| Schlüssel | Umgebungsvariable | Standard | Beschreibung |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Seiten-Symbol: wird in Kopfzeile, Favicon und Fußzeile verwendet. Leer = das mitgelieferte Nomen-Symbol. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Soziales Vorschaubild (og:image). Viele Plattformen lehnen SVG ab, daher ist dies vom Seiten-Symbol getrennt. Standard ist das mitgelieferte 1200x630-Cover; eigenes Bild setzen oder leer lassen, um og:image wegzulassen. |
| `loading_logo` | — | false | Seiten-Symbol als Lademarkierung beim ersten Rendern verwenden. Standard false: immer das mitgelieferte Nomen-Zeichen verwenden, damit die Ladeanimation nach dem Austausch des Seiten-Symbols erkennbar bleibt. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Copyright-Zeile in der Fußzeile, vom Seitenbetreiber ausgefüllt. Leer = ausgeblendet. Links verwenden [text](https://example.com). |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Öffentliche Richtlinienseiten und Entwicklerrichtlinien; leere Werte blenden die entsprechenden Links aus. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | leeres Array | Seitenrichtlinien, bis zu drei. role ist privacy / terms / other und bestimmt, wie der Eintrag beim Anmelde-Kontrollkästchen und bei den Richtlinien-Links verwendet wird; label darf bei privacy / terms leer sein (Wörterbuchschlüssel werden verwendet), ist aber bei other erforderlich; eine leere url blendet den Eintrag aus. Sobald die Admin-Einstellungsseite verwendet wurde, gewinnt die Datenbank; dies sind Standardwerte. |
| `additional_terms` | — | leeres Array | Zusätzliche Bedingungen: beliebig viele Einträge, die als separate Gruppe ohne die drei Richtlinien-Plätze gerendert werden. Jeder Eintrag: ['label' => ..., 'url' => ...] |
| `legal_links` | — | leeres Array | Rechtliche Links auf Authentifizierungsseiten (Anmeldung / temporärer Schlüssel), jeweils ['label' => ..., 'url' => ...]. Beschriftungen werden wie geschrieben angezeigt; Wörterbuchschlüssel wie 'Privacy Policy' werden übersetzt. Leer = zurückfallen auf privacy_url / terms_url / developer_guidelines_url in dieser Reihenfolge. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Name des Support-Teams auf Anmelde- und Wiederherstellungsseiten; leer = "Support team". |
| `footer_links` | — | leeres Array | Fußzeilen-Links, nach Bedarf hinzufügen: ['label' => 'Privacy', 'url' => '/privacy'] Wenn das Pages-Plugin aktiviert ist, fügt Brand::footerLinks() zusätzlich einen Doku-Eintrag hinzu. |
| `powered_by` | — | true | Fußzeilen-Urhebernennung. Optional: Deaktivieren betrifft keine Lizenz (NOTICE ist unverbindlich). Wenn aktiviert, verlinkt es auf /special/version; ohne JS zeigt das href direkt auf die Versionsseite. |
