# config/assets.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer opnieuw na het wijzigen van de code — handmatige bewerkingen worden overschreven.
>
> Bron: `config/assets.php`

URL-prefixen voor uploadbestanden (avatars, app-pictogrammen, inlogpictogrammen, bijlagen bij accountherstel). Standaard worden site-relatieve paden /assets/... geretourneerd; met een geconfigureerd extern domein veranderen alleen de links die Nomen uitvoert — de bestanden blijven in public/assets/ op deze site en de sitebeheerder moet ze zelf naar dat domein synchroniseren of proxen. Typen in `buckets` slaan nieuwe uploads op in een hash-submap van twee tekens (momenteel avatars); bestaande bestanden blijven staan.

In totaal 3 items.

## Configuratie-items

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `base_url` | — | '' | Basis-URL voor alle uploadtypen, met behoud van het pad /assets/<type>/. Voorbeeld: https://static.example.com -> https://static.example.com/assets/avatars/a.png Leeg = relatieve URL's op deze site. |
| `types` | — | lege array | URL-prefixen per type; vervangt /assets/<type>/ voor dat type. Voorbeeld: 'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | Uploadtypen die in hash-submappen van twee tekens worden opgeslagen (momenteel avatars). Voorbeeld: ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png Leeg = platte /assets/<type>/-mappen; bestaande bestanden worden niet verplaatst. |
