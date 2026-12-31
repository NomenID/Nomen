# config/csp.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer deze opnieuw na het wijzigen van code — handmatige bewerkingen worden overschreven.
>
> Bron: `config/csp.php`

Content Security Policy: standaard alleen rapportage (Content-Security-Policy-Report-Only); schakel over naar enforce nadat de sitebeheerder de logs van `/csp-report` heeft bekeken. enforce blokkeert inline scripts en `onclick`-attributen zonder nonce in skins / plug-ins.

In totaal 4 items.

## Configuratie-items

| Sleutel | Omgevingsvariabele | Standaard | Beschrijving |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL voor overtredingsrapporten. Leeg = geen report-uri. |
| `script_src` | — | lege array | Extra bronnen toegevoegd aan `script-src`, bijv. `['https://verify.example.com']`. Leeg = alleen deze site en inline scripts met de request-nonce. |
| `connect_src` | — | lege array | Extra bronnen toegevoegd aan `connect-src`, bijv. `['https://api.example.com']`. Leeg = alleen same-origin verzoeken. |
