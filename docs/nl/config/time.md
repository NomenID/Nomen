# config/time.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw nadat je de code hebt gewijzigd — handmatige bewerkingen worden overschreven.
>
> Bron: `config/time.php`

Tijd en tijdzone: de sitezone (IANA-naam of vaste offset), of gebruikers hun eigen tijdzone mogen kiezen, de bronzone die wordt gebruikt bij het omzetten van oude gegevens naar UTC, en een `resolver`-callback voor speciale regels. De database slaat altijd UTC op.

4 items in totaal.

## Configuratie-items

| Sleutel | Omgevingsvariabele | Standaard | Beschrijving |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | Bij een upgrade worden oude gegevens eenmalig met deze zone naar UTC omgezet. Stel dit vóór de upgrade van een bestaande site in op de zone die de oude gegevens daadwerkelijk gebruikten; nieuwe installaties behoeven geen aandacht. Leeg = eerst `timezone` gebruiken; als dat nog steeds de standaard-UTC is, wordt de standaardzone vóór de start van PHP als terugval gebruikt. Wanneer de zone van de MySQL-server en PHP verschillen, moet dit expliciet worden geschreven. Vóór de omzetting wordt de database automatisch geback-upt en wordt in `app_meta` een markering opgeslagen; het wordt maar één keer uitgevoerd. |
| `resolver` | — | null | Aangepaste tijdzoneregels: neemt het huidige UTC-moment en retourneert een `DateTimeZone` of een zonenaam / offset-tekenreeks. Geschikt voor logica op basis van historische datums of ongebruikelijke zomertijd; bij retournering van null / een ongeldige waarde valt het terug op `timezone`. |

