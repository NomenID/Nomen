# config/brand.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; na een codewijziging volstaat opnieuw genereren — handmatige aanpassingen worden overschreven.
>
> Bron: `config/brand.php`

Fallbackwaarden voor de branding: sitenaam, adres, support-e-mail, pictogram, copyright in de voettekst, juridische links. De installatiewizard en de instellingen van het beheerspaneel schrijven naar `installed.php` en de database; de letterlijke waarden hier zijn alleen beginwaarden. Wijzigingen in het beheerspaneel worden hier niet teruggeschreven.

In totaal 18 items.

## Configuratie-items

| Sleutel | Omgevingsvariabele | Standaard | Beschrijving |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Site-pictogram: gebruikt in de kop, het favicon en de voettekst. Leeg = het meegeleverde Nomen-pictogram. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Sociale previewafbeelding (og:image). Veel platforms wijzen SVG af, dus dit staat los van het site-pictogram. Standaard: de meegeleverde 1200x630-cover; stel je eigen afbeelding in, of laat leeg om og:image weg te laten. |
| `loading_logo` | — | false | Gebruik het site-pictogram als laadmarkering bij de eerste weergave. Standaard false: altijd het meegeleverde Nomen-merk gebruiken, zodat de laadanimatie herkenbaar blijft nadat het site-pictogram is vervangen. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Copyrightregel in de voettekst, ingevuld door de eigenaar van de site. Leeg = verborgen. Links gebruiken [text](https://example.com). |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Openbare beleidspagina's en richtlijnen voor ontwikkelaars; lege waarden verbergen de bijbehorende links. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | lege array | Sitebeleid, maximaal drie. role is privacy / terms / other en bepaalt hoe het item wordt gebruikt in het aanmeldingsvakje en de beleidslinks; label mag leeg zijn voor privacy / terms (er worden woordenboek-sleutels gebruikt) maar is verplicht voor other; een lege url verbergt het item. Zodra de instellingenpagina van de beheerder is gebruikt, wint de database; dit zijn standaardwaarden. |
| `additional_terms` | — | lege array | Aanvullende voorwaarden: een willekeurig aantal items, weergegeven als een aparte groep zonder de drie beleidssleuven te gebruiken. Elk item: ['label' => ..., 'url' => ...] |
| `legal_links` | — | lege array | Juridische links op authenticatiepagina's (aanmelden / tijdelijke sleutel), elk ['label' => ..., 'url' => ...]. Labels worden getoond zoals geschreven; woordenboek-sleutels zoals 'Privacy Policy' worden vertaald. Leeg = terugvallen op privacy_url / terms_url / developer_guidelines_url in die volgorde. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Naam van het supportteam die wordt gebruikt op aanmeld- en herstelpagina's; leeg = "Support team". |
| `footer_links` | — | lege array | Links in de voettekst, voeg naar behoefte toe: ['label' => 'Privacy', 'url' => '/privacy'] Wanneer de Pages-plugin is ingeschakeld, voegt Brand::footerLinks() ook een documentatie-item toe. |
| `powered_by` | — | true | Naamsvermelding in de voettekst. Optioneel: uitschakelen heeft geen invloed op enige licentie (NOTICE is informatief). Wanneer ingeschakeld linkt het naar /special/version; zonder JS wijst de href direct naar de versiepagina. |
