# config/activity.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw na het wijzigen van de code — handmatige bewerkingen worden overschreven.
>
> Bron: `config/activity.php`

Volgen van laatste activiteit en de online-lijst: throttle van schrijfbewerkingen, de schakelaar van de kaart „Online gebruikers“ in het beheerderspaneel en het venster voor online-bepaling (seconden). De tabel `user_activity` slaat alleen de laatste actieve tijd en het IP op; ze wijzigt de timestamp in gebruikersprofielen niet.

In totaal 3 items.

## Configuratie-items

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Seconden tussen schrijfbewerkingen van laatste activiteit voor ingelogde gebruikers. 0 = elk verzoek; standaard 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Toon de kaart „Online gebruikers“ op het beheerdersdashboard. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Seconden waarbinnen een heartbeat als online telt; standaard 900 = 15 minuten. |
