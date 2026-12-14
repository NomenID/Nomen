<h1>Officiële plugins</h1>

Zes zitten in het releasepakket: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` en `api-code`. De andere twee (`quick-central-login` en `site-notice`) zitten niet in het pakket; installeer ze zelf indien nodig.

Elke plugin is **een eigen repository, Apache-2.0**, in een eigen releaseritme onafhankelijk van de kern. Activeren werkt voor allemaal hetzelfde: zet de map in `plugins/` en voeg de naam toe aan `enabled` in `config/plugins.php`.

| Plugin | Standaard ingeschakeld | Wat het doet | Extra vereisten |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Ja | Documentatie in de site: Markdown-pagina's binnen de site schrijven | Geen |
| [open-platform](open-platform.nomen) | Ja | Ontwikkelaarsportaal: anderen zelf OAuth-apps laten maken | Geen |
| [geoip](geoip.nomen) | Ja | Land / locatie opzoeken op IP | **Je moet geoip2 en het mmdb zelf installeren** |
| [totp-qr](totp-qr.nomen) | Ja | De QR-code voor verificatie in twee stappen in de browser tekenen | Geen |
| [search](search.nomen) | **Nee** | Sitezoekopdracht | Optionele externe engine |
| [api-code](../api-code.nomen) | **Nee** | Identificatorbinding + codegebaseerde aanmelding via een HTTP-endpoint | Een HTTP-endpoint dat codes kan versturen |
| [quick-central-login](quick-central-login.nomen) | Niet in het pakket | Aanmelding zonder toestemming voor first-party apps | Kern ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | Niet in het pakket | Meldingenbalk op de aanmeldpagina | Kern ≥ 1.5.0 |

## Een plugin installeren die niet in het pakket zit

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Voeg hem dan toe aan `enabled` en voer uit:

```bash
php bin/nomen plugins list      # bevestig dat het 'ingeschakeld' is, niet 'ingeschakeld maar laden mislukt'
```

## Drie algemene probleemoplossingsstappen

1. `php bin/nomen plugins list` — is het geladen en welke voorwaarde sloeg het over (versie / PHP-extensie).
1. Bekijk `error_log`; een mislukte pluginlading schrijft een regel met de reden.
1. Bekijk de pagina's van de plugin: de `mounts`-paden en `specialPages`-slugs in het manifest.

De meest voorkomende overslagreden is dat `requires.Nomen` niet is voldaan. Als een plugin na een kernupgrade plotseling 'niet meer reageert', controleer dit dan eerst.
