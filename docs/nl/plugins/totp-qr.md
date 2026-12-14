<h1>TOTP QR: QR-code lokaal tekenen</h1>

De QR-code op de pagina voor tweestapsverificatie wordt door deze plugin **in de browser** getekend. Zonder installatie toont de instellingenpagina alleen de sleuteltekst en moet de gebruiker deze handmatig invoeren.

Waarom een aparte plugin: vroeger werd het `otpauth://`-adres in de URL van een QR-dienst van een derde partij geplaatst — de verificatiesleutel werd dus naar die partij gestuurd. Nu verlaat de sleutel de site niet.

## Installeren

Bij het pakket inbegrepen en standaard ingeschakeld; **geen enkele configuratie nodig**, ook geen tabel.

## Hoe het werkt

De plugin biedt een globaal object:

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

De instellingenpagina van de kern (Vue-component `TotpSection`) tekent een `<svg>` wanneer ze `{size, path}` ontvangt; anders valt ze terug op 'QR-code kon niet worden geladen, voer de sleutel handmatig in'. Dus:

- Plugin uitgeschakeld → functie valt terug, geen fout.
- Plugin kon niet worden geladen → hetzelfde.
- Andere implementatie gewenst (bijv. een WebAssembly-QR-bibliotheek) → behoud alleen deze interface.

Hij wordt alleen voor het laden geregistreerd op de twee pagina's `/settings` en `/recovery/secure`; nergens anders.

## Implementatienotities

De encoder is ingebouwd (`assets/qr.js`): bytemodus, correctieniveau M, versies 1–10, automatische maskerkeuze. Geen externe afhankelijkheden, geen netwerkverzoeken, en leest niets buiten `window`.

## Valkuilen

- **Laad `qr.js` niet handmatig op andere pagina's**: het registreert een globaal object; herhaald laden is zinloos.
- **Schrijf de sleutel niet naar `console.log`**: de meest voorkomende fout bij het debuggen van QR-codes; de browserconsole kan worden vastgelegd en door plugins worden gelezen.
- **Donker thema**: de QR-code moet op een witte achtergrond worden gescand; de kern zorgt al voor de achtergrondkleur; maak bij eigen styling de ondergrond niet donker.
- **De sleutellengte bepaalt de versie**: zeer lange sleutels (\>32 bytes) gebruiken hogere versies; `qr.js` ondersteunt tot versie 10; langer kan niet worden getekend.

## Checklist

- [ ] Op `/settings` verschijnt een QR-code
- [ ] Scannen met de telefoon voegt hem toe aan de authenticator-app
- [ ] Na uitschakeling van de plugin geeft de pagina geen fout (terugval op handmatige invoer)
- [ ] De sleutel wordt vanaf de pagina niet naar de console geschreven
