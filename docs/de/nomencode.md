<h1>NomenCode 3.7</h1>

Die PHP-Implementierung von NomenCode wird mit dem Kern ausgeliefert und kann nicht separat installiert werden; der C-Parser ist ein optionaler Daemon oder ein Programm (ausführbare Datei). Der Kern versteht nur die nativen Schreibweisen `{}` / `::`; die Markdown-Kompatibilität übernimmt das Pages-Plugin, und HTML kann direkt geschrieben werden, nachdem es den Whitelist-Filter durchlaufen hat. 2.0 fügte Template-Expansion und native Tabellen hinzu; 3.0 fügte sicheres HTML hinzu. Standardmäßig übernimmt PHP das Parsen; Site-Betreiber können außerdem den NomenCode-Daemon oder das Programm installieren, um auf den schnelleren C-Parser umzusteigen. 3.7: Unaufgelöste Links behalten das Ziel als href mit der Markierung `?nc-redlink=1`, `@redirect` ist standardmäßig 301, und unbekannte Tags und Funktionen geben eine Warnung aus; die Sprachschichten stehen in <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a>, die vollständigen Unterschiede in <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>.

## Inline

| Schreibweise | Ergebnis |
| --- | --- |
| `{b}fett{/b}` | **fett** |
| `{i}kursiv{/i}` | *kursiv* |
| `{u}unterstrichen{/u}` | <u>unterstrichen</u> |
| `{s}durchgestrichen{/s}` | ~~durchgestrichen~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | tiefgestellt / hochgestellt |
| `{mark}hervorgehoben{/mark}` | <mark>hervorgehoben</mark> |
| `{small}kleiner Text{/small}` | <small>kleiner Text</small> |
| `{link:/w/start\|Start}` | [Start](/w/start) |
| `{url:https://example.com\|Website}` | [Website](https://example.com) |
| `{img:https://example.com/a.png\|Abbildung}` | ![Abbildung](https://example.com/a.png) |
| `{br}` | Zeilenumbruch |

- Tags können verschachtelt werden: `{b}fett mit {i}kursiv{/i}{/b}`. - Nicht registrierte `{...}` werden unverändert angezeigt; sie verursachen keinen Fehler und werden nicht ausgeführt. - Um ein wörtliches `{b}` anzuzeigen, setze einen Backslash vor die geschweiften Klammern; Inhalte in `::code`-Blöcken werden nicht geparst. - Als Link-Ziele sind `plugin:slug`, `/Pfad`, `#Anker` und `?Abfrage` möglich; andere Ziele löst der `nomencode.link`-Hook auf, nicht aufgelöste Ziele werden als rote Links angezeigt.

## Blöcke

Native Blockelemente beginnen alle mit `::`:

```text
:: Überschrift Ebene 2
::: Überschrift Ebene 3

::* Aufzählungspunkt
::** Verschachtelter Eintrag
::# Nummerierter Eintrag

::> Zitat

::---
```

- Die Verschachtelungstiefe einer Liste richtet sich nach der Anzahl der `*` / `#`. - Ein Codeblock besteht aus drei Teilen: `::code php`, Inhalt und `::end`; NomenCode-Tags im Inhalt werden nicht geparst.

## Tabellen

Eine Tabelle wird mit `::table` und `::end` umschlossen, Zeilen werden durch `|` getrennt. Die erste Zeile ist die Kopfzeile; die zweite Zeile kann eine Ausrichtungszeile sein: `:---` richtet links aus, `---:` richtet rechts aus, `:---:` zentriert. Ausrichtungszeilen werden auf der Seite nicht angezeigt.

| Schlüssel | Beschreibung |
| :--- | ---: |
| `engine` | Parser-Implementierung |
| `html` | Ob HTML erlaubt ist (`::html` und nackte Tags) |

- Ein `{link:...|...}` in einer Zelle oder ein `|` in einem Code-Tag teilt die Spalte nicht. - Für eine wörtliche Pipe setzt du einen Backslash davor; der Tabellenparser stellt sie wieder als Pipe her. - Tabellenzeilen müssen innerhalb eines `::table`-Blocks stehen; eine Zeile, die außerhalb eines solchen Blocks mit `|` beginnt, ist weiterhin ein gewöhnlicher Absatz.

## Sicheres HTML

HTML kann direkt im Inhalt geschrieben werden; vor der Ausgabe durchläuft es die Whitelist. Ein Block-Tag auf einer eigenen Zeile gilt als HTML-Block:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

Inline-Tags werden wie gewohnt in den Text eingefügt; das gilt auch für Template-Inhalte:

```text
Temperatur <b>26°C</b>, gut zum Rausgehen.
```

Du kannst eine Struktur auch explizit mit `::html` und `::end` umschließen – das eignet sich, wenn darin Leerzeilen vorkommen oder du es explizit halten möchtest:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;Häufig verwendete Struktur-Tags und Attribute bleiben erhalten.&lt;/p&gt;
&lt;/div&gt;</code></pre>

- Zu den erhaltenen Tags gehören Absätze, Überschriften, Listen, Tabellen, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd` und `time`. - `script`, `style`, `iframe`, `object`, Formularelemente, SVG und MathML werden entfernt; Ereignisattribute (wie `onclick`) und `javascript:`- / `data:`-Adressen werden ebenfalls nicht behalten. - Inline-Stile lassen nur Eigenschaften wie Farbe, Rahmen, Abstände, Breite/Höhe und Ausrichtung zu; Werte mit `url()` oder `expression` werden entfernt. - Ein nackter HTML-Block läuft bis zu einer Leerzeile; `pre` läuft bis `</pre>` und Kommentare bis `-->`. Ihr Inhalt wird unverändert an die Whitelist übergeben und nicht mehr als Markdown oder NomenCode geparst. - Eine Site kann HTML abschalten, indem sie `html` in `config/nomencode.php` auf `false` setzt; im ausgeschalteten Zustand werden `::html` und nackte Tags als Code angezeigt. - Die vollständige Liste der Tags, Attribute, Werte und Beispiele steht in [der NomenCode-HTML-Dokumentation](https://nomenid.org/w/nomencode/html). - Der C-Parser für die Kommandozeile wendet denselben Whitelist-Filter an; füge `--allow-html` hinzu, wenn du selbst geschriebene lokale Dateien verarbeitest, um `::html`-Inhalte unverändert auszugeben. Wenn Nomen die C-Engine verwendet, werden Inhalte mit HTML weiterhin von PHP gefiltert, damit die Ausgabe mit Pages-Seiten konsistent bleibt.

## Direktiven

Steuerzeilen sind weiterhin ein nativer Teil von NomenCode:

```text
@redirect|target=/w/start
```

`@redirect` ist eine integrierte Direktive des Kerns. Auf einer eigenen Zeile entscheidet sie, wie diese Adresse ausgeliefert wird, ohne eine Spur im Inhalt zu hinterlassen. Das Ziel kann als `target=` oder als erstes Positionsargument geschrieben werden; der Statuscode akzeptiert diese Schreibweisen:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

Wenn kein Statuscode angegeben ist, wird `redirect_status` aus `config/nomencode.php` verwendet; Standard ist 301. Pages-Seiten nutzen `NomenCode::redirect()`, um das normalisierte Ziel und den Status zu erhalten; ein ungültiges Ziel wird behandelt, als wäre es nicht angegeben, und `way=temporary` aus älteren Seiten wird weiterhin erkannt.

Direktiven, die mit Text verwechselt werden könnten, müssen `@` tragen. Eindeutige Direktiven können mit aktivierter nackter Schreibweise registriert werden:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

Die nackte Schreibweise gilt nur für explizit registrierte Namen; Direktiven wie `redirect` behalten das `@`.

## Vorlagen

Vorlagen werden mit doppelten geschweiften Klammern aufgerufen; Argumente werden durch `|` getrennt und können als `Schlüssel=Wert` oder Positionsargumente geschrieben werden:

```text
{{Notice|type=warning|Inhalt}}
```

Im Vorlageninhalt liest `{{{name}}}` das Aufrufargument, und `{{{name|Standardwert}}}` verwendet den Standardwert, wenn keiner übergeben wird:

```text
:: {{{title}}}

{{{body|Noch kein Inhalt.}}}
```

- Den Vorlageninhalt liefert der `nomencode.template`-Hook; der Kern selbst liest keine Dateien und führt nichts aus. - Das Pages-Plugin behandelt veröffentlichte Seiten unter `templates/` als Vorlagen: `{{Notice}}` liest die Seite `templates/notice`. - Vorlagen können andere Vorlagen aufrufen; die Tiefe liegt bei 1–32 (Standard 16), Eingabe und Ausgabe bei 1 MiB, höchstens 512 Expansionen, das Gesamtbudget bei 4 MiB; darüber hinaus bleibt der Originaltext erhalten und ein Logeintrag wird geschrieben. - Vorlagenargumente werden bei der Expansion ausgewertet; Direktiven wie `@redirect`, die in einer Vorlage stehen, werden ebenfalls erst erzeugt und danach geparst. - `{{{name}}}` hat nur innerhalb eines Vorlageninhalts eine Bedeutung; in normalem Text bleibt es wörtlich.

## Eine ganze Seite in Pages verwenden

Seiten lassen sich in Markdown oder NomenCode schreiben; Pages erkennt das Format am Text. Steht `@nomencode` allein auf einer Zeile, ist das eine Deklaration und die ganze Seite wird mit NomenCode gerendert; Überschriften erhalten automatisch Anker, und das Inhaltsverzeichnis auf der rechten Seite folgt entsprechend. Ohne Deklaration entscheidet das erste Markdown- oder NomenCode-Merkmal im Text. Vorlagen werden weiterhin aus `templates/` genommen.

## Parser

Standardmäßig übernimmt PHP das Parsen; das funktioniert direkt nach der Installation. **Es wird empfohlen, zusätzlich einen C-Parser zu installieren**: bei derselben Syntax sind Parsing und Rendering deutlich schneller, am deutlichsten auf Dokumentationsseiten, deren Seiten komplett aus NomenCode bestehen; wenn C nicht verfügbar ist oder einen Fehler meldet, fällt der Kern für diesen Aufruf auf PHP zurück, ohne die Seitenausgabe zu beeinträchtigen.

Am schnellsten lässt du `nomencode daemon` dauerhaft laufen: bei laufendem Prozess und bereits eingelesener Konfiguration ist ein Rendering nur noch ein einzelner lokaler Durchlauf. Übergib ihn einem Service-Manager wie systemd und lass Nomen sich mit einem Unix-Socket verbinden:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Ohne Daemon kannst du auch jedes Mal einen `nomencode`-Unterprozess starten:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Unter Windows oder wenn der Daemon auf einem anderen Rechner läuft, verwende `endpoint` mit `host:port`; `socket` hat Vorrang. Wenn `engine` gleich `auto` ist, aktiviert das Vorhandensein von `socket` / `endpoint` / `binary` C.

- Die Versionsseite zeigt die aktuelle Implementierung: Die PHP-Version meldet die Sprachversion, z. B. `3.7 (PHP Edition)`; die C-Version liest die Version direkt aus Daemon oder Programm, z. B. `3.7 (C Edition)`, und folgt Änderungen; das Ergebnis wird einen Tag lang gecacht. - Wenn der Daemon nicht erreichbar ist oder Status 1 zurückgibt (ein Parse-Fehler im Inhalt), wechselt dieser Aufruf auf `binary`; schlägt auch das fehl, fällt er auf PHP zurück. - Auf Hosts wie BaoTa-Panels, die `open_basedir` auf das Site-Verzeichnis einschränken, nimm das Verzeichnis des Sockets oder das Programmverzeichnis in die erlaubte Liste auf; sonst sieht der Kern die Dateien nicht und behandelt alles als PHP. - Der C-Prozess dient nur zum Parsen und Rendern; Vorlagen, Link-Auflösung und Caching bleiben Aufgabe von PHP. - Registriert ein Plugin Tags oder Funktionen, verwendet Nomen automatisch PHP, weil der C-Prozess keine PHP-Callbacks ausführen kann. - Nacktes HTML und `::html`-Blöcke werden immer von PHP verarbeitet, sodass der Whitelist-Filter greift. - Sowohl Daemon als auch Unterprozesse laufen mit `--safe`: Es wird keine Site-Konfiguration gelesen, keine Datei-Vorlagen werden expandiert und keine Module ausgeführt. - Der Kern stellt keine Module bereit. Sites, die Module benötigen, nutzen selbst die NomenCode-Kommandozeile und schreiben `"modules_enabled": true` in ihre Konfiguration oder fügen zur Laufzeit `--allow-modules` hinzu; Module starten nicht, wenn keines von beiden vorhanden ist.

## Plugin-Erweiterungen

### Deklaration im Manifest

Ein Plugin kann sich direkt in `plugin.json` registrieren, ohne den Kern zu ändern:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

Nachdem das Plugin aktiviert und sein Autoloader angebunden ist, registriert der Kern diese Einträge. Tag-Callbacks sind `($inner, $context)`, Funktions-Callbacks sind `($args, $context)`; eine Funktion ohne Argumente kann als `{references}` oder `{references:}` geschrieben werden. Feldbeschreibungen stehen in [den Manifest-Feldern](/w/local-docs/plugin-dev/manifest#nomencode).

### Ein Cite-Beispiel

```php
final class Refs
{
    /** @var array<string, array<int, string>> */
    private static array $items = [];

    public static function tag(string $inner, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        self::$items[$page][] = $inner;

        return ['html' => '<sup class="cite">' . count(self::$items[$page]) . '</sup>'];
    }

    public static function list(array $args, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        $html = '<ol class="cite-list">';
        foreach (self::$items[$page] ?? [] as $item) {
            $html .= '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
        }

        return ['html' => $html . '</ol>'];
    }
}
```

Schreibe `{ref}Quelle 1{/ref}` in den Inhalt und `{references}` ans Ende. Zustandsbehaftete Tags sollten `0` von `nomencode.render.cache.ttl` zurückgeben oder die Seite / den Request in `context` und den Cache-Key aufnehmen; sonst trifft das zweite Rendering direkt den Cache und die Referenzliste wird nie aktualisiert.

### Tags registrieren

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Verwendung: `{badge}Neu{/badge}`.

- Rückgabe einer Zeichenkette: wird nach dem Escaping als Klartext ausgegeben. - Rückgabe von `['html' => '...']`: wird unverändert ausgegeben; das Plugin ist für das Escaping verantwortlich. - Tag-Namen dürfen nur Kleinbuchstaben, Ziffern und Bindestriche enthalten.

### Funktionen registrieren

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Verwendung: `{upper:abc}`. Argumente werden durch `|` geteilt, umgebender Leerraum wird entfernt.

### Hooks

| Hook | Zweck |
| --- | --- |
| `nomencode.link` | Löst ein internes Link-Ziel in eine URL auf; die Rückgabe von `null` bedeutet: nicht aufgelöst |
| `nomencode.template` | Liefert den Vorlageninhalt; Argumente sind Vorlagenname und Kontext, die Rückgabe von `null` bedeutet: Die Vorlage existiert nicht |
| `nomencode.template.signature` | Vorlagen-Inhaltsversion; wenn sie sich ändert, verlieren alte Parse-/Render-Caches ihre Gültigkeit |
| `nomencode.tags` | Ergänzt die Tag-Tabelle; Rückgabe `name => callable` |
| `nomencode.functions` | Ergänzt die Funktionstabelle; Rückgabe `name => callable` |
| `nomencode.render` | Ändert das Ergebnis, bevor das gesamte HTML ausgegeben wird |
| `nomencode.render.cache.ttl` / `.key` | Render-Cache; die Rückgabe von `0` deaktiviert ihn, der Key muss den Kontext enthalten, der die Ausgabe beeinflusst |
| `nomencode.link.cache.ttl` / `.key` | Cache für die Link-Auflösung, gleiche Regeln wie oben |
| `nomencode.parse` | Schreibt das Parse-Ergebnis der Direktive um, nachdem es erzeugt wurde |
| `nomencode.directives` | Ergänzt die `@`-Direktivtabelle |

## Sicherheit

- Ausgaben von nativen Tags, Funktionen und Links werden standardmäßig escaped; nur wenn ein Plugin explizit `['html' => ...]` zurückgibt, wird unverändert ausgegeben. - Externe Links erlauben nur `http` / `https` / `mailto` und site-relative Adressen; `javascript:` und `data:` werden niemals zu Links. - Nicht registrierte `{...}` und HTML-Tags werden als Text behandelt; HTML gelangt nur über `::html` herein und durchläuft die Whitelist.

## Caching

- Ergebnisse von Direktiv-Parsing und Vorlagen-Expansion werden anhand des Inhalts-Hashs gecacht, standardmäßig eine Stunde; die Vorlagenversion fließt in den Cache-Key ein. - Render-Ergebnisse und Link-Auflösung werden getrennt gecacht, standardmäßig eine Stunde; der Kontext fließt in den Cache-Key ein. - Wenn deine Tags je Benutzer / Anfrage unterschiedliche Inhalte zurückgeben, gib `0` von `nomencode.render.cache.ttl` zurück oder füge deinen eigenen Kontext zu `nomencode.render.cache.key` hinzu.
