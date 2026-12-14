# config/sudo.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw na een wijziging in de code — handmatige aanpassingen worden overschreven.
>
> Bron: `config/sudo.php`

Sudo-modus: geldigheidsduur van de sessie bij inactiviteit, beperking van verificatiepogingen en hoe vaak de klassieke waarschuwing wordt getoond. De webterminal verifieert opnieuw via een verificatielink (TOTP of wachtwoord); de CLI blijft het wachtwoord accepteren.

Totaal 4 items.

## Configuratie-items

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `ttl` | — | 900 | Na hoeveel inactiviteit de sudo-sessie verloopt (seconden), standaard 900 = 15 minuten. Elke sudo-opdracht schuift het venster naar voren; de interface toont geen aftelling. |
| `max_attempts` | — | 5 | Toegestane mislukte wachtwoord-/codepogingen binnen `window` seconden, standaard 5. |
| `window` | — | 600 | Beperkingsvenster (seconden), standaard 600. |
| `lecture` | — | until_success | Hoe vaak de klassieke sudo-waarschuwing wordt getoond: `until_success` toont hem elke keer tot de eerste succesvolle verificatie (standaard), `once` alleen de eerste keer dat elk account sudo uitvoert, `always` elke keer, `off` nooit. |
