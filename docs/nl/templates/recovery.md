# Sjablonen: Pagina's voor accountherstel

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw nadat je de code hebt gewijzigd — handmatige bewerkingen worden overschreven.
>
> Bron: `Response::view()`-aanroepplaatsen in de code en `docs-internal/docmeta/templates.json`

### recovery

De ingang voor herstelverzoeken. Vul accountgegevens, contactgegevens en bewijsstukken in; na het indienen wordt een ticket gegenereerd.

- Bestand: `templates/recovery.php`
- Variabelen: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

De herstelpagina voor familiegroepen. Wordt gebruikt bij het traject via de voogd, apart van een normaal verzoek.

- Bestand: `templates/recovery-family.php`
- Variabelen: `username`, `maskedGuardian`, `error`

### recovery-secure

De pagina voor het instellen en weergeven van herstelreferenties. Herstelcodes en nieuwe twee-stapsverificatiekoppelingen worden hier voltooid; de QR-code van `TotpSection` wordt lokaal getekend door de totp-qr-plugin.

- Bestand: `templates/recovery-secure.php`
- Variabelen: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

De meldingspagina na een succesvol ingediend verzoek. Verklapt niet of er een ticket bestaat, zodat deze niet kan worden gebruikt om accounts te verkennen.

- Bestand: `templates/recovery-sent.php`
- Variabelen: `title`, `contact`

