<h1>Quick Central Login: first party zonder bevestiging</h1>

Autorisatieverzoeken van first-party-apps (`developer_id = 1`) geven de code direct af, zonder een bevestigingspagina te tonen; de callback-URL draagt een `spicallogin`-markering, op basis waarvan de integrerende partij «Snel aanmelden gelukt» toont.

**Wordt niet meegeleverd met het releasepakket**; clone het zelf als je het nodig hebt. Deze plugin is in wezen een implementatie van de «centrale aanmelding van CaelLabID»; hem op andere sites installeren heeft geen zin.

## Installatie

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Vereist core **≥ 1.10.2** (`oauth.authorize.quick` bestaat sinds 1.3.2; `oauth.authorize.quick.settings`, dat de plugin sinds 1.1.0 gebruikt, bestaat sinds 1.10.2).

## Wat het doet

1. Haakt in op `oauth.authorize.quick`: bepaalt of het verzoek van een first-party-app komt en de gebruiker snel aanmelden niet heeft uitgeschakeld.
1. Zo ja, geeft een markeerreeks terug en de core slaat het per-item machtigingsoverzicht over:
  - De app **is al geautoriseerd**: de code wordt direct afgegeven en de callback draagt `spicallogin=<标记>`;
  - **Nog niet geautoriseerd**: er verschijnt een tussenpagina (vinkanimatie + automatisch verzenden), de gebruiker komt direct terug na het bekijken, en de callback **draagt niet** `spicallogin`.
1. Haakt in op `oauth.authorize.quick.settings`: vertelt de tussenpagina dat de ingang voor «snel aanmelden uitzetten» `/special/quick-login` is.
1. Biedt de gebruiker een schakelpagina op `/special/quick-login`.

De voorkeur van de gebruiker staat in de eigen tabel van de plugin `quick_login_prefs`; **geen record = ingeschakeld** (standaard aan).

## Wat gebruikers zien

- Aan en app al geautoriseerd: aanmelden via de first-party-app brengt je direct terug, de pagina flikkert niet.
- Aan, eerste gebruik: je ziet eerst de vink-tussenpagina, die je na 1,2 seconden automatisch terugbrengt naar de app.
- Uit: de bevestigingspagina verschijnt zoals gewoonlijk.
- Gebruikers kunnen het wijzigen op `/special/quick-login`; ook de tussenpagina heeft een ingang.

## Wat de integrerende partij moet doen

Draagt de callback `spicallogin`, toon dan een melding «Snel aanmelden gelukt» — want op dit pad **is er misschien nooit een autorisatiepagina gerenderd**; de gebruiker komt ongemerkt terug en zonder melding denkt hij dat het niet heeft gewerkt.

```php
$quick = isset($_GET['spicallogin']);
```

**Controleer alleen of de parameter aanwezig is; vergelijk de waarde er nooit van**: de waarde is een productmarkering (`caellab-launch-plan-sister-project-quick-login`) die kan wijzigen en per instantie verschillend is.

## Valkuilen

- **`developer_id = 1` is de hardcoded first-party-controle**. Als de eigen app van de site geen id 1 is, corrigeer dan eerst de `developer_id` in het beheerspaneel; anders doorloopt hij altijd het bevestigingsproces.
- **De core heeft de ingebouwde snelle aanmelding verwijderd** (sinds 1.3.2). Oudere core-versies hadden deze mogelijkheid ingebouwd; zet ze niet samen met de plugin aan.
- **Via de bevestigingspagina gaan is de veilige standaard**. Installeer deze plugin niet op elke site alleen om het proces «vloeiender» te maken — de vooronderstelling is dat «deze app van deze site zelf is».
- **Nadat de gebruiker het uit heeft geset**, bevat `quick_login_prefs` een rij `0`; die rij verwijderen staat gelijk aan weer inschakelen.

## Checklist

- [ ] Core ≥ 1.3.2
- [ ] De `developer_id` van de first-party-app is 1
- [ ] `/special/quick-login` opent en de schakelaar wordt opgeslagen
- [ ] Aanmelden via de first-party-app: geen bevestigingspagina, de callback draagt `spicallogin`
- [ ] Na het uitzetten verschijnt de bevestigingspagina weer
