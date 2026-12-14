# config/report.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw na een codewijziging — handmatige wijzigingen worden overschreven.
>
> Bron: `config/report.php`

Uitgaande rapportage. Eenmaal na voltooiing van de installatie en eenmaal na elke upgrade worden de hostnaam van de site, de Nomen-versie en het gebeurtenistype (`install` / `upgrade`) gerapporteerd; localhost-, privé- en gereserveerde adressen worden niet verzonden. `enabled` is aan wanneer het wordt weggelaten en uit wanneer het `false` is; een leeg `endpoint` schakelt het ook uit.

In totaal 1 item.

## Configuratie-items

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | Het adres dat de rapporten ontvangt. Leeg of een ongeldig adres = niet verzonden; de standaard is `/official-api/install` van de officiële site. |
