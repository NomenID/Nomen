# config/nomencode.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; regenereer gewoon na het wijzigen van de code; handmatige aanpassingen worden overschreven.
>
> Bron: `config/nomencode.php`

Instellingen van de NomenCode-parser: PHP gebruiken of een residente daemon / de lokale C-executable, wel of geen bestandssjablonen uitvouwen, de HTML-whitelist-schakelaar en de standaardwaarde die wordt gebruikt wanneer `@redirect` geen statuscode opgeeft.

Totaal 9 items.

## Configuratie-items

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `engine` | — | php | Parser: `php` gebruikt de implementatie die in de kern is opgenomen (standaard), `c` gebruikt de residente daemon of het NomenCode-uitvoerbare bestand waar `binary` naar verwijst, en `auto` gebruikt C als een van beide beschikbaar is. |
| `socket` | — | '' | Unix-socketpad van `nomencode daemon --socket`, bijvoorbeeld `/run/nomencode/render.sock`. Als dit is ingesteld, wordt eerst het residente proces gebruikt; één enkele rendering kost maar één lokale round trip; bij verbindingsfouten wordt automatisch teruggevallen op `binary` en PHP. |
| `endpoint` | — | '' | `host:port` van de daemon, voor Windows of een andere machine; `socket` heeft voorrang. |
| `binary` | — | '' | Absoluut pad van de C-parser; wordt gebruikt om een subproces te starten wanneer er geen daemon is. Leeg laten betekent C niet gebruiken. Op BaoTa-hosts moet deze map aan `open_basedir` worden toegevoegd. |
| `templates` | — | true | Of `{{Name\|arg}}` wordt uitgevouwen via de hook `nomencode.template`. De kern leest zelf geen bestanden; de sjablonen worden door Pages geleverd. |
| `template_depth` | — | 16 | Maximale nestdiepte van sjablonen; bij overschrijding blijft de originele tekst behouden en wordt er een log geschreven. |
| `html` | — | true | Of onbewerkte HTML en `::html`-blokken zijn toegestaan. Bij uitgeschakeld worden beide vormen als code weergegeven en wordt alle inhoud geëscaped. |
| `timeout` | — | 1 | Hoeveel seconden een enkele C-rendering (daemon of subproces) maximaal mag wachten; bij overschrijding valt die rendering terug op PHP. |
| `redirect_status` | — | 301 | Statuscode die wordt gebruikt wanneer `@redirect` geen `code=` / `status=` / `permanent` / `temporary` opgeeft; alleen 301 of 302 zijn mogelijk. Pages gebruikt standaard 301; schrijf 302 om overeen te komen met de C-commandoregelversie. |
