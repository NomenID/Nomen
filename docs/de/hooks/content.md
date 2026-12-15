# Hooks: Inhalts- und Site-API

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Änderungen am Code einfach neu generieren. Manuelle Änderungen werden überschrieben.
>
> Quellen: `docs-internal/docmeta/hooks.json` und die Aufrufstellen von `Hooks::filter` / `Hooks::emit` im Code

## Hooks dieser Gruppe

| Hook | Typ | Parameter | Zeitpunkt |
|---|---|---|---|
| `activity.levels` | filter | levels | Vor dem Schreiben / Anzeigen des Aktivitätslogs; Plugins ergänzen eigene Farben mit „Aktionsname => white\|blue\|amber\|red" |
| `api.request` | filter | params | Nach dem Zusammenführen und Typfiltern der `/nomen-api`-Parameter (`$_GET` + `$_POST`), vor der Prüfung von format / action; Parameter können geändert oder nach action verteilt werden |
| `api.response` | filter | data | Bevor die normale `/nomen-api`-Antwort als JSON codiert wird; Fehlerantworten (`api.error`) laufen hier nicht durch |
| `api.siteinfo` | filter | info, siprops, params | Wenn das siteinfo von `/nomen-api` zusammengesetzt ist |
| `app.shell.props` | filter | props, userId, page | Nachdem die SPA-Shell des Anwendungsbereichs die vollständigen Props (viewer / brand / footerHtml / csrf / locales / page) zusammengestellt hat; `/api/app/*` und der erste Bildschirm nutzen sie gemeinsam, `page` ist das page-/data-Array der aktuellen Seite. Rückgabe ungleich null ersetzt die gesamten Props |
| `asset.base_url` | filter | base, kind, config | wenn `Assets::url()` die Basis für einen Upload-Typ bestimmt; `base` ist das aus `config/assets.php` und `asset.kinds` berechnete Präfix (leerer String = site-relativer Pfad), `config` ist das geladene Konfigurationsarray. Nicht-null zurückgeben, um die Basis zu überschreiben |
| `asset.deleted` | run | kind, file, context | nachdem eine lokale alte Datei tatsächlich gelöscht wurde; wird derzeit beim Avatar-Wechsel ausgelöst, `context` enthält user_id |
| `asset.kinds` | filter | kinds | beim Lesen der Tabelle der Upload-Ressourcentypen; `kinds` ordnet Typ => Standard-Präfix der Site zu (standardmäßig avatars / develops / recovery); Plugins können Typen hinzufügen oder ihr Präfix ändern |
| `asset.stored` | run | kind, file, context | nachdem eine hochgeladene Datei geschrieben wurde; `file` ist relativ zu `/assets/<kind>/` (Wiederherstellungsanhänge nutzen `Anfrage-ID/Dateiname`), `context` enthält Quellinformationen (Avatare: user_id / previous; Wiederherstellungsanhänge: request_id / name) |
| `asset.url` | filter | url, kind, path, context | wenn eine Upload-Ressourcen-URL erzeugt wird (Avatare, App-Icons / Anmelde-Icons, Anhänge von Kontowiederherstellungen); `url` ist die bereits zusammengesetzte endgültige URL, `kind` ist `avatars` / `develops` / `recovery`, `path` ist relativ zu `/assets/<kind>/`, `context` enthält `base` (externes Präfix, leerer String = site-relativ). Nicht-null zurückgeben, um die endgültige URL zu ersetzen |
| `bot.action` | filter | actions | Wenn die Aktionsliste der BotKeys dieser Site zusammengesetzt ist; Plugins können Aktionen registrieren, ersetzen oder entfernen |
| `bot.action.approval` | filter | needs, action, key, input | Bevor entschieden wird, ob eine Aktion eine Freigabe benötigt; true erzwingt die Freigabe, false führt direkt aus (destructive-Aktionen werden ebenfalls direkt ausgeführt) |
| `bot.approval.decide` | run | approval, approved | Nachdem ein Benutzer eine BotKey-Freigabe genehmigt oder abgelehnt hat |
| `bot.approval.ttl` | filter | seconds, key, scope, action | Beim Erzeugen eines Freigabe-Ereignisses; Gültigkeitsdauer anpassen, der Kern begrenzt sie auf 60–3600 Sekunden |
| `bot.clients` | filter | clients | Beim Lesen der Zuordnung „OAuth-Client → ausstellbare Plattformen"; Plugins können eigene Clients ergänzen, ohne die Site-Konfiguration zu ändern |
| `bot.event` | run | event | Nachdem das BotKey-Ereignis geschrieben wurde; `event` ist das rohe Array (ohne den ursprünglichen Schlüssel) |
| `bot.key.create` | filter | plan, user, clientId | Bevor eine BotKey erstellt wird; `plan` enthält name / platforms / expires_at / full_access; Plugins können einschränken oder per Exception ablehnen; nach den Änderungen prüft der Kern erneut |
| `bot.key.created` | run | key, user | Nachdem die BotKey in die Datenbank geschrieben wurde; `key` ist die Datenbankzeile (ohne den ursprünglichen Schlüssel); Plugins können in diesem Schritt Benachrichtigungen senden oder synchronisieren |
| `bot.key.deleted` | run | key, userId | Nachdem eine widerrufene / abgelaufene BotKey gelöscht wurde; Aktivitätslog und Freigabe-Einträge bleiben erhalten |
| `bot.key.revoked` | run | key | Nachdem eine BotKey widerrufen wurde |
| `bot.key.updated` | run | key, before, userId | Nachdem Name / Plattform / Berechtigungen einer BotKey geändert wurden; `before` ist die publicRow vor der Änderung |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | Bei der Prüfung, ob ein Schlüssel eine Ressource verwenden darf; für Ressourcentypen außer sites (Projekte / Repositories / Kanäle) über diesen Hook erweitern |
| `bot.resources` | filter | items, audience, user, meta | Wenn die Ausstellungsseite die Ressourcenliste einer Plattform zusammensetzt; ein Array (auch leer) bedeutet, dass das Plugin übernimmt; nur bei null wird der provider der Site-Konfiguration verwendet |
| `bot.scopes` | filter | audiences | Wenn der audience-/scope-Katalog der BotKeys zusammengesetzt ist; Plugins können Scopes von Ökosystem-Sites ergänzen oder label / risk ändern |
| `bot.verify` | filter | result, key, client | Wenn die Antwort der Ressourcen-Site zur BotKey-Prüfung zusammengesetzt ist, vor der Rückgabe; Plugins können neu entscheiden (IP-Bereiche, Risikostufe) |
| `brand.data` | filter | data | Nachdem `Brand::all()` `config/brand.php` erstmals geladen hat; `data` ist das vollständige Marken-Konfigurationsarray, ein zurückgegebenes Array ersetzt es; wird nur einmal gefiltert und zwischengespeichert |
| `error.page` | filter | html, code, message, id | Nachdem die eigenständige Fehlerseite das HTML erzeugt hat und vor der Ausgabe (`ErrorPage::show()` / nicht abgefangene Ausnahme / Fatal Error); `id` gibt es nur bei 5xx im Nicht-Debug-Modus. Rückgabe eines Strings ersetzt das gesamte Seiten-HTML |
| `gate.check` | filter | allowed, ability, userId, context | Nachdem `Gate::userCan()` die Gruppenentscheidung berechnet hat; Plugins können neu entscheiden (nach IP-Bereich, nach Site-Schalter) und das Ergebnis mit einem booleschen Wert überschreiben |
| `gate.groups` | filter | groups, userId | Nachdem `Gate::userGroups()` die Datenbankgruppen gelesen hat und vor der Berechtigungsprüfung; `groups` ist eine Liste von Gruppennamen (anonym nur `*`), Plugins können anhand externer Quellen Gruppen hinzufügen oder entfernen (Unternehmens-SSO-Zuordnung, IP-Bereichsidentität usw.), ein zurückgegebenes Array ersetzt sie; ungültige Gruppennamen werden ignoriert |
| `http.headers` | filter | headers, kind | Vor der Ausgabe der Antwort; `kind` ist `view` / `json` / `redirect`. Ein `Name => Wert`-Array zurückgeben; wenn der Wert selbst ein Array ist, werden mehrere Header mit demselben Namen gesendet. Nur Header hinzufügen, den Statuscode nicht ändern |
| `login.methods` | filter | methods | Wenn die Login-Seite die Login-Methoden zusammenstellt; Plugins registrieren eigene Login-Methoden über zurückgegebene Einträge (id / label fertiger Text / url Einstieg / logo optional / by Anzeigename des Plugins); die Login-Seite rendert sie als eigene Option, die als Standardmethode gesetzt werden kann |
| `nomencode.cache.key` | filter | key, text, context | Vor dem Parsen von NomenCode; einen eigenen Cache-Schlüssel zurückgeben, standardmäßig aus der Direktionsliste und dem Text-Hash erzeugt |
| `nomencode.cache.ttl` | filter | ttl, context | Vor dem Parsen von NomenCode; Cache-Sekunden zurückgeben, 0 bedeutet diesmal nicht cachen. `context` ist der vom Aufrufer übergebene Kontext |
| `nomencode.directives` | filter | directives | Beim Zusammenstellen der NomenCode-Direktionsliste; `name => ['bare' => bool, 'strip' => bool]` oder eine Liste von Namen zurückgeben; nur registrierte Direktionen werden geparst |
| `nomencode.functions` | filter | functions | Beim Zusammenstellen der NomenCode-Funktionstabelle; `name => callable` zurückgeben; Plugins können native `{name:arg\|arg}`-Funktionen ergänzen |
| `nomencode.link` | filter | url, target, context | Beim Auflösen des nativen internen Links `{link:Ziel}`; einen URL-String zurückgeben, null bedeutet: nicht aufgelöst (wird als Rotlink gerendert) |
| `nomencode.link.cache.key` | filter | key, target, context | Cache-Schlüssel für die Auflösung interner Links; wenn der Kontext das Auflösungsergebnis beeinflusst, ihn in den Schlüssel aufnehmen |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | Cache für die Auflösung interner Links; Sekunden zurückgeben, 0 bedeutet diesmal nicht cachen |
| `nomencode.parse` | filter | parsed, context | Nachdem NomenCode geparst wurde oder ein Cache-Treffer erfolgte; gibt die `text` / `directives`-Struktur zurück, das Ergebnis kann umgeschrieben werden |
| `nomencode.render` | filter | html, context | Nachdem NomenCode zu HTML gerendert wurde, vor der Rückgabe; der gesamte Abschnitt kann geändert werden |
| `nomencode.render.cache.key` | filter | key, text, context | Cache-Schlüssel für das Rendern von NomenCode; wenn der Kontext die Ausgabe beeinflusst, ihn in den Schlüssel aufnehmen |
| `nomencode.render.cache.ttl` | filter | ttl, context | Cache für das Rendern von NomenCode; Sekunden zurückgeben, 0 bedeutet diesmal nicht cachen |
| `nomencode.tags` | filter | tags | Beim Zusammenstellen der NomenCode-Tag-Tabelle; `name => callable` zurückgeben; Plugins können native `{name}...{/name}`-Tags ergänzen |
| `nomencode.template` | filter | template, name, context | Beim Expandieren von `{{Name\|Parameter}}` wird der Template-Body geholt; die Parameter sind Template-Name und Kontext; ein String wird als Body-Quelle zurückgegeben, null bedeutet: dieses Template existiert nicht (Originaltext bleibt erhalten) |
| `nomencode.template.signature` | filter | signature | Lässt nach Änderungen am Template-Body alte Parse-/Render-Caches ungültig werden; einen String zurückgeben, der die aktuelle Template-Version repräsentiert |
| `pages.admin.editor.extras` | filter | html, page | Unterhalb des Markdown-Editors im Backend des Pages-Plugins; der Rückgabewert wird unverändert ausgegeben, um dem Editor zusätzliche Formularfragmente hinzuzufügen |
| `pages.content.before_save` | filter | data, existing, isNew | Vor dem Schreiben in die Datenbank durch das Pages-Plugin; Felder können geändert werden |
| `pages.content.deleted` | run | pageId, page, userId | Vor dem Löschen durch das Pages-Plugin |
| `pages.content.saved` | run | pageId, data, isNew, userId | Nach dem Speichern durch das Pages-Plugin |
| `permissions.changed` | run | event, context | Nachdem Änderungen an Berechtigungsregeln / Rollenzuweisungen / benutzerdefinierten Gruppen / Gruppenmitgliedschaften in die Datenbank geschrieben wurden; `event` ist `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, `context` enthält die jeweils passenden Felder group, ability, allowed, label, user_id, actor_id usw.; Plugins können daraufhin Caches leeren oder externe Systeme synchronisieren |
| `plugin.disabled` | run | slug, manifest | Nachdem das Plugin deaktiviert wurde und die enabled-Liste zurückgeschrieben ist; Daten und Einstellungen bleiben erhalten |
| `plugin.enabled` | run | slug, manifest, firstTime | Nachdem das Plugin aktiviert wurde und die enabled-Liste zurückgeschrieben ist; `firstTime` zeigt an, ob es die erste Installation ist |
| `plugin.installed` | run | slug, manifest | Nach der ersten Aktivierung des Plugins und dem Ablauf des install-Callbacks (`plugins enable`; nicht bei jeder Anfrage) |
| `plugin.settings.saved` | run | slug, changed, before | Nachdem die Plugin-Einstellungen erfolgreich geschrieben wurden; `changed` enthält nur die wirklich geänderten Schlüssel, `before` ist der vollständige Wert vor dem Speichern |
| `plugin.uninstalled` | run | slug, purge | Nach der Deinstallation des Plugins; `purge` = true bedeutet, dass die Konfigurationsdatei dieser Site gelöscht wurde |
| `plugin.upgraded` | run | slug, from, to, manifest | Nachdem sich die Plugin-Versionsnummer geändert hat und Migration sowie upgrade-Callback abgelaufen sind (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | Bevor ein Administrator bei der Prüfung eines Recovery-Tickets eine Aktion ausführt (freigeben / ablehnen / Link erneut senden); `context` enthält action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | Bevor ein Recovery-Antrag in die Datenbank geschrieben und eine Benachrichtigung gesendet wird; `context` enthält user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block führt zur Antragsseite zurück und behält die ausgefüllten Inhalte |
| `response.html` | filter | html, layout | Nachdem das Seitenlayout gerendert wurde und `Url::filterHtml` durchgelaufen ist, vor der Ausgabe; geeignet für Ganzseiten-Verarbeitung wie das Einfügen von Analyse-Skripten oder das Ändern von Site-weiten Links |
| `response.json` | filter | data, status, context | Vor der kodierten Ausgabe von `Response::json()`; alle JSON-Endpunkte über Response (einschließlich /api/app/*, Admin-Schnittstellen, Upload-Antworten, CAPTCHA) laufen hier durch. `context` ist method / path / ajax; Rückgabe ungleich null ersetzt die Antwortdaten, der Statuscode wird hier nicht geändert |
| `response.minify` | filter | enabled, layout | Vor der Ausgabe des Seiten-HTML; false zurückgeben überspringt die Komprimierung von Leerzeichen und Einrückungen zwischen Tags; Inhalte in `pre` / `textarea` / `script` / `style` bleiben unberührt |
| `response.redirect` | filter | url, status, context | Vor dem Senden des Location-Headers durch `Response::redirect()`; `url` wurde bereits durch `Url::to()` geleitet, `context` ist method / path / ajax. Rückgabe eines nicht leeren Strings ersetzt die endgültige Weiterleitungsadresse |
| `robots.txt` | filter | body | Vor der Ausgabe von `/robots.txt`; den vollständigen Text zurückgeben |
| `schedule.budget` | filter | budget | Beim Start von `schedule run`; die Sekunden zurückgeben, die dieser Heartbeat verwenden darf, Minimum 5 Sekunden |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | Nachdem `Schedule::soon()` die Aufgabe in die Warteschlangen-Tabelle geschrieben hat; `rowId` ist die id der Warteschlangenzeile |
| `schedule.handlers` | filter | handlers | Vor dem Ausführen einer einmaligen Warteschlangen-Aufgabe; `id => callable(payload)` zurückgeben; nur registrierte Aufgaben können mit `Schedule::soon()` für die nächste Minute eingeplant werden |
| `schedule.run.after` | run | lines | Beim Ende von `schedule run`; `lines` sind die diesmal zu druckenden Logzeilen |
| `schedule.run.before` | run | budget | Beim Start von `schedule run`, vor der Ausführung irgendeiner Aufgabe; `budget` ist das Zeitbudget dieses Laufs |
| `schedule.task.after` | run | id, source, status, error, seconds | Nach der Ausführung einer normalen oder Warteschlangen-Aufgabe; `status` ist `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | Vor der Ausführung einer normalen oder Warteschlangen-Aufgabe; `source` ist `task` / `queue`; false zurückgeben überspringt diese Aufgabe |
| `schedule.tasks` | filter | tasks | Beim Zusammenstellen der Liste geplanter Aufgaben (`schedule run`, Einstellungsseite im Backend); zurückgegebene Einträge registrieren eigene Aufgaben des Plugins, id mit `slug.name`, Intervall als `every` (Sekunden) oder `daily_at` (HH:MM), `run` ist der Callback |
| `site.settings.get` | filter | value, key, default | Wenn `Settings::get()` eine einzelne Site-Einstellung liest; `value` ist der Datenbankwert oder Standardwert, `key` ist der Einstellungsname, `default` ist der übergebene Standardwert; Rückgabe ungleich null ersetzt das Ergebnis |
| `sitemap.xml` | filter | xml | Vor der Ausgabe von `/sitemap.xml`; das vollständige XML zurückgeben |
| `sudo.commands` | filter | commands, actorId | Beim Zusammenstellen der sudo-Terminal-Befehlstabelle (Backend-Terminal, `php bin/nomen sudo`); mit „Befehlsname => Eintrag" eigene Befehle ergänzen; `run` des Eintrags ist `(Commander $shell, array $args, array $flags)`, `actorId` ist das aktuelle Konto |
| `update.completed` | run | from, to, info | Bei der ersten normalen Site-Anfrage nach einem erfolgreichen automatischen Update (die Plugins laufen bereits mit dem neuen Code); wird im Update-Prozess nicht getriggert, eine Aktualisierung triggert nur einmal |
| `update.preflight` | filter | reason, offer, current | Nachdem das automatische Update das Paket heruntergeladen und geprüft hat, aber bevor es Dateien überschreibt; ein nicht-leerer String bricht dieses Update ab (die Plugins laufen dann noch mit dem alten Code, Dateien und Datenbank sind vollständig, der Abbruch ist sicher) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Vor der Prüfung des tatsächlichen MIME-Typs beim Upload (Avatare kind=avatars, Anwendungs-/Anmeldesymbole kind=develops, Wiederherstellungsanhänge kind=recovery); ein Array erlaubter MIME-Typen zurückgeben; leere Arrays oder Nicht-Arrays werden wie der Standard behandelt |
| `upload.max_bytes` | filter | bytes, kind, context | Vor der Prüfung der maximalen Upload-Dateigröße; `bytes` ist die Standard-/Konfigurationsgrenze (Avatare und Symbole 2 MB, Wiederherstellungsanhänge aus `config/recovery.php`), eine zurückgegebene positive Ganzzahl überschreibt sie; 0 oder Nicht-Zahlen werden wie der Standard behandelt |
| `view.data` | filter | data, template, layout | Vor dem Rendern der Vorlage durch `Response::view()`; `data` ist das Array der Vorlagenvariablen und kann ergänzt, entfernt oder geändert werden; ist der Rückgabewert kein Array, wird mit den ursprünglichen Daten gerendert |

## Auslösepunkte

### activity.levels

- Typ: filter
- Parameter: levels
- Zeitpunkt: Vor dem Schreiben / Anzeigen des Aktivitätslogs; Plugins ergänzen eigene Farben mit „Aktionsname => white|blue|amber|red"
- Auslösepunkt:
  - `src/ActivityLog.php` (filter)

### api.request

- Typ: filter
- Parameter: params
- Zeitpunkt: Nach dem Zusammenführen und Typfiltern der `/nomen-api`-Parameter (`$_GET` + `$_POST`), vor der Prüfung von format / action; Parameter können geändert oder nach action verteilt werden
- Auslösepunkt:
  - `src/Api.php` (filter)

### api.response

- Typ: filter
- Parameter: data
- Zeitpunkt: Bevor die normale `/nomen-api`-Antwort als JSON codiert wird; Fehlerantworten (`api.error`) laufen hier nicht durch
- Auslösepunkt:
  - `src/Api.php` (filter)

### api.siteinfo

- Typ: filter
- Parameter: info, siprops, params
- Zeitpunkt: Wenn das siteinfo von `/nomen-api` zusammengesetzt ist
- Auslösepunkt:
  - `src/Api/Core.php` (filter)

### app.shell.props

- Typ: filter
- Parameter: props, userId, page
- Zeitpunkt: Nachdem die SPA-Shell des Anwendungsbereichs die vollständigen Props (viewer / brand / footerHtml / csrf / locales / page) zusammengestellt hat; `/api/app/*` und der erste Bildschirm nutzen sie gemeinsam, `page` ist das page-/data-Array der aktuellen Seite. Rückgabe ungleich null ersetzt die gesamten Props
- Auslösepunkt:
  - `src/AppData.php` (filter)

### asset.base_url

- Typ: filter
- Parameter: base, kind, config
- Zeitpunkt: wenn `Assets::url()` die Basis für einen Upload-Typ bestimmt; `base` ist das aus `config/assets.php` und `asset.kinds` berechnete Präfix (leerer String = site-relativer Pfad), `config` ist das geladene Konfigurationsarray. Nicht-null zurückgeben, um die Basis zu überschreiben
- Auslösepunkt:
  - `src/Assets.php` (filter)

### asset.deleted

- Typ: run
- Parameter: kind, file, context
- Zeitpunkt: nachdem eine lokale alte Datei tatsächlich gelöscht wurde; wird derzeit beim Avatar-Wechsel ausgelöst, `context` enthält user_id
- Auslösepunkt:
  - `src/Assets.php` (run)

### asset.kinds

- Typ: filter
- Parameter: kinds
- Zeitpunkt: beim Lesen der Tabelle der Upload-Ressourcentypen; `kinds` ordnet Typ => Standard-Präfix der Site zu (standardmäßig avatars / develops / recovery); Plugins können Typen hinzufügen oder ihr Präfix ändern
- Auslösepunkt:
  - `src/Assets.php` (filter)

### asset.stored

- Typ: run
- Parameter: kind, file, context
- Zeitpunkt: nachdem eine hochgeladene Datei geschrieben wurde; `file` ist relativ zu `/assets/<kind>/` (Wiederherstellungsanhänge nutzen `Anfrage-ID/Dateiname`), `context` enthält Quellinformationen (Avatare: user_id / previous; Wiederherstellungsanhänge: request_id / name)
- Auslösepunkt:
  - `src/Assets.php` (run)

### asset.url

- Typ: filter
- Parameter: url, kind, path, context
- Zeitpunkt: wenn eine Upload-Ressourcen-URL erzeugt wird (Avatare, App-Icons / Anmelde-Icons, Anhänge von Kontowiederherstellungen); `url` ist die bereits zusammengesetzte endgültige URL, `kind` ist `avatars` / `develops` / `recovery`, `path` ist relativ zu `/assets/<kind>/`, `context` enthält `base` (externes Präfix, leerer String = site-relativ). Nicht-null zurückgeben, um die endgültige URL zu ersetzen
- Auslösepunkt:
  - `src/Assets.php` (filter)

### bot.action

- Typ: filter
- Parameter: actions
- Zeitpunkt: Wenn die Aktionsliste der BotKeys dieser Site zusammengesetzt ist; Plugins können Aktionen registrieren, ersetzen oder entfernen
- Auslösepunkt:
  - `src/BotActions.php` (filter)

### bot.action.approval

- Typ: filter
- Parameter: needs, action, key, input
- Zeitpunkt: Bevor entschieden wird, ob eine Aktion eine Freigabe benötigt; true erzwingt die Freigabe, false führt direkt aus (destructive-Aktionen werden ebenfalls direkt ausgeführt)
- Auslösepunkt:
  - `src/BotActions.php` (filter, 2 Stellen)

### bot.approval.decide

- Typ: run
- Parameter: approval, approved
- Zeitpunkt: Nachdem ein Benutzer eine BotKey-Freigabe genehmigt oder abgelehnt hat
- Auslösepunkt:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- Typ: filter
- Parameter: seconds, key, scope, action
- Zeitpunkt: Beim Erzeugen eines Freigabe-Ereignisses; Gültigkeitsdauer anpassen, der Kern begrenzt sie auf 60–3600 Sekunden
- Auslösepunkt:
  - `src/BotApprovals.php` (filter)

### bot.clients

- Typ: filter
- Parameter: clients
- Zeitpunkt: Beim Lesen der Zuordnung „OAuth-Client → ausstellbare Plattformen"; Plugins können eigene Clients ergänzen, ohne die Site-Konfiguration zu ändern
- Auslösepunkt:
  - `src/BotScopes.php` (filter)

### bot.event

- Typ: run
- Parameter: event
- Zeitpunkt: Nachdem das BotKey-Ereignis geschrieben wurde; `event` ist das rohe Array (ohne den ursprünglichen Schlüssel)
- Auslösepunkt:
  - `src/BotEvents.php` (run)

### bot.key.create

- Typ: filter
- Parameter: plan, user, clientId
- Zeitpunkt: Bevor eine BotKey erstellt wird; `plan` enthält name / platforms / expires_at / full_access; Plugins können einschränken oder per Exception ablehnen; nach den Änderungen prüft der Kern erneut
- Auslösepunkt:
  - `src/BotKeys.php` (filter)

### bot.key.created

- Typ: run
- Parameter: key, user
- Zeitpunkt: Nachdem die BotKey in die Datenbank geschrieben wurde; `key` ist die Datenbankzeile (ohne den ursprünglichen Schlüssel); Plugins können in diesem Schritt Benachrichtigungen senden oder synchronisieren
- Auslösepunkt:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- Typ: run
- Parameter: key, userId
- Zeitpunkt: Nachdem eine widerrufene / abgelaufene BotKey gelöscht wurde; Aktivitätslog und Freigabe-Einträge bleiben erhalten
- Auslösepunkt:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- Typ: run
- Parameter: key
- Zeitpunkt: Nachdem eine BotKey widerrufen wurde
- Auslösepunkt:
  - `src/BotKeys.php` (run)

### bot.key.updated

- Typ: run
- Parameter: key, before, userId
- Zeitpunkt: Nachdem Name / Plattform / Berechtigungen einer BotKey geändert wurden; `before` ist die publicRow vor der Änderung
- Auslösepunkt:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- Typ: filter
- Parameter: allowed, key, resource, audience
- Zeitpunkt: Bei der Prüfung, ob ein Schlüssel eine Ressource verwenden darf; für Ressourcentypen außer sites (Projekte / Repositories / Kanäle) über diesen Hook erweitern
- Auslösepunkt:
  - `src/BotScopes.php` (filter)

### bot.resources

- Typ: filter
- Parameter: items, audience, user, meta
- Zeitpunkt: Wenn die Ausstellungsseite die Ressourcenliste einer Plattform zusammensetzt; ein Array (auch leer) bedeutet, dass das Plugin übernimmt; nur bei null wird der provider der Site-Konfiguration verwendet
- Auslösepunkt:
  - `src/BotScopes.php` (filter)

### bot.scopes

- Typ: filter
- Parameter: audiences
- Zeitpunkt: Wenn der audience-/scope-Katalog der BotKeys zusammengesetzt ist; Plugins können Scopes von Ökosystem-Sites ergänzen oder label / risk ändern
- Auslösepunkt:
  - `src/BotScopes.php` (filter)

### bot.verify

- Typ: filter
- Parameter: result, key, client
- Zeitpunkt: Wenn die Antwort der Ressourcen-Site zur BotKey-Prüfung zusammengesetzt ist, vor der Rückgabe; Plugins können neu entscheiden (IP-Bereiche, Risikostufe)
- Auslösepunkt:
  - `controllers/BotApiController.php` (filter)

### brand.data

- Typ: filter
- Parameter: data
- Zeitpunkt: Nachdem `Brand::all()` `config/brand.php` erstmals geladen hat; `data` ist das vollständige Marken-Konfigurationsarray, ein zurückgegebenes Array ersetzt es; wird nur einmal gefiltert und zwischengespeichert
- Auslösepunkt:
  - `src/Brand.php` (filter)

### error.page

- Typ: filter
- Parameter: html, code, message, id
- Zeitpunkt: Nachdem die eigenständige Fehlerseite das HTML erzeugt hat und vor der Ausgabe (`ErrorPage::show()` / nicht abgefangene Ausnahme / Fatal Error); `id` gibt es nur bei 5xx im Nicht-Debug-Modus. Rückgabe eines Strings ersetzt das gesamte Seiten-HTML
- Auslösepunkt:
  - `src/ErrorPage.php` (filter)

### gate.check

- Typ: filter
- Parameter: allowed, ability, userId, context
- Zeitpunkt: Nachdem `Gate::userCan()` die Gruppenentscheidung berechnet hat; Plugins können neu entscheiden (nach IP-Bereich, nach Site-Schalter) und das Ergebnis mit einem booleschen Wert überschreiben
- Auslösepunkt:
  - `src/Gate.php` (filter)

### gate.groups

- Typ: filter
- Parameter: groups, userId
- Zeitpunkt: Nachdem `Gate::userGroups()` die Datenbankgruppen gelesen hat und vor der Berechtigungsprüfung; `groups` ist eine Liste von Gruppennamen (anonym nur `*`), Plugins können anhand externer Quellen Gruppen hinzufügen oder entfernen (Unternehmens-SSO-Zuordnung, IP-Bereichsidentität usw.), ein zurückgegebenes Array ersetzt sie; ungültige Gruppennamen werden ignoriert
- Auslösepunkt:
  - `src/Gate.php` (filter)

### http.headers

- Typ: filter
- Parameter: headers, kind
- Zeitpunkt: Vor der Ausgabe der Antwort; `kind` ist `view` / `json` / `redirect`. Ein `Name => Wert`-Array zurückgeben; wenn der Wert selbst ein Array ist, werden mehrere Header mit demselben Namen gesendet. Nur Header hinzufügen, den Statuscode nicht ändern
- Auslösepunkt:
  - `src/Response.php` (filter)

### login.methods

- Typ: filter
- Parameter: methods
- Zeitpunkt: Wenn die Login-Seite die Login-Methoden zusammenstellt; Plugins registrieren eigene Login-Methoden über zurückgegebene Einträge (id / label fertiger Text / url Einstieg / logo optional / by Anzeigename des Plugins); die Login-Seite rendert sie als eigene Option, die als Standardmethode gesetzt werden kann
- Auslösepunkt:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- Typ: filter
- Parameter: key, text, context
- Zeitpunkt: Vor dem Parsen von NomenCode; einen eigenen Cache-Schlüssel zurückgeben, standardmäßig aus der Direktionsliste und dem Text-Hash erzeugt
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- Typ: filter
- Parameter: ttl, context
- Zeitpunkt: Vor dem Parsen von NomenCode; Cache-Sekunden zurückgeben, 0 bedeutet diesmal nicht cachen. `context` ist der vom Aufrufer übergebene Kontext
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- Typ: filter
- Parameter: directives
- Zeitpunkt: Beim Zusammenstellen der NomenCode-Direktionsliste; `name => ['bare' => bool, 'strip' => bool]` oder eine Liste von Namen zurückgeben; nur registrierte Direktionen werden geparst
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- Typ: filter
- Parameter: functions
- Zeitpunkt: Beim Zusammenstellen der NomenCode-Funktionstabelle; `name => callable` zurückgeben; Plugins können native `{name:arg|arg}`-Funktionen ergänzen
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.link

- Typ: filter
- Parameter: url, target, context
- Zeitpunkt: Beim Auflösen des nativen internen Links `{link:Ziel}`; einen URL-String zurückgeben, null bedeutet: nicht aufgelöst (wird als Rotlink gerendert)
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- Typ: filter
- Parameter: key, target, context
- Zeitpunkt: Cache-Schlüssel für die Auflösung interner Links; wenn der Kontext das Auflösungsergebnis beeinflusst, ihn in den Schlüssel aufnehmen
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- Typ: filter
- Parameter: ttl, target, context
- Zeitpunkt: Cache für die Auflösung interner Links; Sekunden zurückgeben, 0 bedeutet diesmal nicht cachen
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- Typ: filter
- Parameter: parsed, context
- Zeitpunkt: Nachdem NomenCode geparst wurde oder ein Cache-Treffer erfolgte; gibt die `text` / `directives`-Struktur zurück, das Ergebnis kann umgeschrieben werden
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.render

- Typ: filter
- Parameter: html, context
- Zeitpunkt: Nachdem NomenCode zu HTML gerendert wurde, vor der Rückgabe; der gesamte Abschnitt kann geändert werden
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- Typ: filter
- Parameter: key, text, context
- Zeitpunkt: Cache-Schlüssel für das Rendern von NomenCode; wenn der Kontext die Ausgabe beeinflusst, ihn in den Schlüssel aufnehmen
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- Typ: filter
- Parameter: ttl, context
- Zeitpunkt: Cache für das Rendern von NomenCode; Sekunden zurückgeben, 0 bedeutet diesmal nicht cachen
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- Typ: filter
- Parameter: tags
- Zeitpunkt: Beim Zusammenstellen der NomenCode-Tag-Tabelle; `name => callable` zurückgeben; Plugins können native `{name}...{/name}`-Tags ergänzen
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### nomencode.template

- Typ: filter
- Parameter: template, name, context
- Zeitpunkt: Beim Expandieren von `{{Name|Parameter}}` wird der Template-Body geholt; die Parameter sind Template-Name und Kontext; ein String wird als Body-Quelle zurückgegeben, null bedeutet: dieses Template existiert nicht (Originaltext bleibt erhalten)
- Auslösepunkt:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- Typ: filter
- Parameter: signature
- Zeitpunkt: Lässt nach Änderungen am Template-Body alte Parse-/Render-Caches ungültig werden; einen String zurückgeben, der die aktuelle Template-Version repräsentiert
- Auslösepunkt:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- Typ: filter
- Parameter: html, page
- Zeitpunkt: Unterhalb des Markdown-Editors im Backend des Pages-Plugins; der Rückgabewert wird unverändert ausgegeben, um dem Editor zusätzliche Formularfragmente hinzuzufügen
- Hinweis: Eigener Hook des Pages-Plugins, der Kern triggert ihn nicht; ohne aktiviertes Pages gibt es diesen Hook nicht.
- Auslösepunkt: wird vom Pages-Plugin ausgelöst, der Quellcode liegt in dessen eigenem Repository

### pages.content.before_save

- Typ: filter
- Parameter: data, existing, isNew
- Zeitpunkt: Vor dem Schreiben in die Datenbank durch das Pages-Plugin; Felder können geändert werden
- Auslösepunkt: wird vom Pages-Plugin ausgelöst, der Quellcode liegt in dessen eigenem Repository

### pages.content.deleted

- Typ: run
- Parameter: pageId, page, userId
- Zeitpunkt: Vor dem Löschen durch das Pages-Plugin
- Auslösepunkt: wird vom Pages-Plugin ausgelöst, der Quellcode liegt in dessen eigenem Repository

### pages.content.saved

- Typ: run
- Parameter: pageId, data, isNew, userId
- Zeitpunkt: Nach dem Speichern durch das Pages-Plugin
- Auslösepunkt: wird vom Pages-Plugin ausgelöst, der Quellcode liegt in dessen eigenem Repository

### permissions.changed

- Typ: run
- Parameter: event, context
- Zeitpunkt: Nachdem Änderungen an Berechtigungsregeln / Rollenzuweisungen / benutzerdefinierten Gruppen / Gruppenmitgliedschaften in die Datenbank geschrieben wurden; `event` ist `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, `context` enthält die jeweils passenden Felder group, ability, allowed, label, user_id, actor_id usw.; Plugins können daraufhin Caches leeren oder externe Systeme synchronisieren
- Auslösepunkt:
  - `src/Permissions.php` (run, 8 Stellen)

### plugin.disabled

- Typ: run
- Parameter: slug, manifest
- Zeitpunkt: Nachdem das Plugin deaktiviert wurde und die enabled-Liste zurückgeschrieben ist; Daten und Einstellungen bleiben erhalten
- Auslösepunkt:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- Typ: run
- Parameter: slug, manifest, firstTime
- Zeitpunkt: Nachdem das Plugin aktiviert wurde und die enabled-Liste zurückgeschrieben ist; `firstTime` zeigt an, ob es die erste Installation ist
- Auslösepunkt:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- Typ: run
- Parameter: slug, manifest
- Zeitpunkt: Nach der ersten Aktivierung des Plugins und dem Ablauf des install-Callbacks (`plugins enable`; nicht bei jeder Anfrage)
- Auslösepunkt:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- Typ: run
- Parameter: slug, changed, before
- Zeitpunkt: Nachdem die Plugin-Einstellungen erfolgreich geschrieben wurden; `changed` enthält nur die wirklich geänderten Schlüssel, `before` ist der vollständige Wert vor dem Speichern
- Auslösepunkt:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- Typ: run
- Parameter: slug, purge
- Zeitpunkt: Nach der Deinstallation des Plugins; `purge` = true bedeutet, dass die Konfigurationsdatei dieser Site gelöscht wurde
- Auslösepunkt:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- Typ: run
- Parameter: slug, from, to, manifest
- Zeitpunkt: Nachdem sich die Plugin-Versionsnummer geändert hat und Migration sowie upgrade-Callback abgelaufen sind (`plugins upgrade`)
- Auslösepunkt:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- Typ: filter
- Parameter: screen, context
- Zeitpunkt: Bevor ein Administrator bei der Prüfung eines Recovery-Tickets eine Aktion ausführt (freigeben / ablehnen / Link erneut senden); `context` enthält action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Auslösepunkt:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- Typ: filter
- Parameter: screen, context
- Zeitpunkt: Bevor ein Recovery-Antrag in die Datenbank geschrieben und eine Benachrichtigung gesendet wird; `context` enthält user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block führt zur Antragsseite zurück und behält die ausgefüllten Inhalte
- Auslösepunkt:
  - `controllers/RecoveryController.php` (filter)

### response.html

- Typ: filter
- Parameter: html, layout
- Zeitpunkt: Nachdem das Seitenlayout gerendert wurde und `Url::filterHtml` durchgelaufen ist, vor der Ausgabe; geeignet für Ganzseiten-Verarbeitung wie das Einfügen von Analyse-Skripten oder das Ändern von Site-weiten Links
- Auslösepunkt:
  - `src/Response.php` (filter)

### response.json

- Typ: filter
- Parameter: data, status, context
- Zeitpunkt: Vor der kodierten Ausgabe von `Response::json()`; alle JSON-Endpunkte über Response (einschließlich /api/app/*, Admin-Schnittstellen, Upload-Antworten, CAPTCHA) laufen hier durch. `context` ist method / path / ajax; Rückgabe ungleich null ersetzt die Antwortdaten, der Statuscode wird hier nicht geändert
- Auslösepunkt:
  - `src/Response.php` (filter)

### response.minify

- Typ: filter
- Parameter: enabled, layout
- Zeitpunkt: Vor der Ausgabe des Seiten-HTML; false zurückgeben überspringt die Komprimierung von Leerzeichen und Einrückungen zwischen Tags; Inhalte in `pre` / `textarea` / `script` / `style` bleiben unberührt
- Auslösepunkt:
  - `src/Response.php` (filter)

### response.redirect

- Typ: filter
- Parameter: url, status, context
- Zeitpunkt: Vor dem Senden des Location-Headers durch `Response::redirect()`; `url` wurde bereits durch `Url::to()` geleitet, `context` ist method / path / ajax. Rückgabe eines nicht leeren Strings ersetzt die endgültige Weiterleitungsadresse
- Auslösepunkt:
  - `src/Response.php` (filter)

### robots.txt

- Typ: filter
- Parameter: body
- Zeitpunkt: Vor der Ausgabe von `/robots.txt`; den vollständigen Text zurückgeben
- Auslösepunkt:
  - `public/index.php` (filter)

### schedule.budget

- Typ: filter
- Parameter: budget
- Zeitpunkt: Beim Start von `schedule run`; die Sekunden zurückgeben, die dieser Heartbeat verwenden darf, Minimum 5 Sekunden
- Auslösepunkt:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- Typ: run
- Parameter: id, payload, dueAt, rowId
- Zeitpunkt: Nachdem `Schedule::soon()` die Aufgabe in die Warteschlangen-Tabelle geschrieben hat; `rowId` ist die id der Warteschlangenzeile
- Auslösepunkt:
  - `src/Schedule.php` (run)

### schedule.handlers

- Typ: filter
- Parameter: handlers
- Zeitpunkt: Vor dem Ausführen einer einmaligen Warteschlangen-Aufgabe; `id => callable(payload)` zurückgeben; nur registrierte Aufgaben können mit `Schedule::soon()` für die nächste Minute eingeplant werden
- Auslösepunkt:
  - `src/Schedule.php` (filter)

### schedule.run.after

- Typ: run
- Parameter: lines
- Zeitpunkt: Beim Ende von `schedule run`; `lines` sind die diesmal zu druckenden Logzeilen
- Auslösepunkt:
  - `src/Schedule.php` (run)

### schedule.run.before

- Typ: run
- Parameter: budget
- Zeitpunkt: Beim Start von `schedule run`, vor der Ausführung irgendeiner Aufgabe; `budget` ist das Zeitbudget dieses Laufs
- Auslösepunkt:
  - `src/Schedule.php` (run)

### schedule.task.after

- Typ: run
- Parameter: id, source, status, error, seconds
- Zeitpunkt: Nach der Ausführung einer normalen oder Warteschlangen-Aufgabe; `status` ist `ok` / `skipped` / `error`
- Auslösepunkt:
  - `src/Schedule.php` (run, 2 Stellen)

### schedule.task.before

- Typ: run
- Parameter: id, source, payload
- Zeitpunkt: Vor der Ausführung einer normalen oder Warteschlangen-Aufgabe; `source` ist `task` / `queue`; false zurückgeben überspringt diese Aufgabe
- Auslösepunkt:
  - `src/Schedule.php` (run, 2 Stellen)

### schedule.tasks

- Typ: filter
- Parameter: tasks
- Zeitpunkt: Beim Zusammenstellen der Liste geplanter Aufgaben (`schedule run`, Einstellungsseite im Backend); zurückgegebene Einträge registrieren eigene Aufgaben des Plugins, id mit `slug.name`, Intervall als `every` (Sekunden) oder `daily_at` (HH:MM), `run` ist der Callback
- Auslösepunkt:
  - `src/Schedule.php` (filter)

### site.settings.get

- Typ: filter
- Parameter: value, key, default
- Zeitpunkt: Wenn `Settings::get()` eine einzelne Site-Einstellung liest; `value` ist der Datenbankwert oder Standardwert, `key` ist der Einstellungsname, `default` ist der übergebene Standardwert; Rückgabe ungleich null ersetzt das Ergebnis
- Auslösepunkt:
  - `src/Settings.php` (filter)

### sitemap.xml

- Typ: filter
- Parameter: xml
- Zeitpunkt: Vor der Ausgabe von `/sitemap.xml`; das vollständige XML zurückgeben
- Auslösepunkt:
  - `public/index.php` (filter)

### sudo.commands

- Typ: filter
- Parameter: commands, actorId
- Zeitpunkt: Beim Zusammenstellen der sudo-Terminal-Befehlstabelle (Backend-Terminal, `php bin/nomen sudo`); mit „Befehlsname => Eintrag" eigene Befehle ergänzen; `run` des Eintrags ist `(Commander $shell, array $args, array $flags)`, `actorId` ist das aktuelle Konto
- Auslösepunkt:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- Typ: run
- Parameter: from, to, info
- Zeitpunkt: Bei der ersten normalen Site-Anfrage nach einem erfolgreichen automatischen Update (die Plugins laufen bereits mit dem neuen Code); wird im Update-Prozess nicht getriggert, eine Aktualisierung triggert nur einmal
- Auslösepunkt:
  - `src/AutoUpdate.php` (run)

### update.preflight

- Typ: filter
- Parameter: reason, offer, current
- Zeitpunkt: Nachdem das automatische Update das Paket heruntergeladen und geprüft hat, aber bevor es Dateien überschreibt; ein nicht-leerer String bricht dieses Update ab (die Plugins laufen dann noch mit dem alten Code, Dateien und Datenbank sind vollständig, der Abbruch ist sicher)
- Auslösepunkt:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- Typ: filter
- Parameter: mimes, kind, context
- Zeitpunkt: Vor der Prüfung des tatsächlichen MIME-Typs beim Upload (Avatare kind=avatars, Anwendungs-/Anmeldesymbole kind=develops, Wiederherstellungsanhänge kind=recovery); ein Array erlaubter MIME-Typen zurückgeben; leere Arrays oder Nicht-Arrays werden wie der Standard behandelt
- Auslösepunkt:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- Typ: filter
- Parameter: bytes, kind, context
- Zeitpunkt: Vor der Prüfung der maximalen Upload-Dateigröße; `bytes` ist die Standard-/Konfigurationsgrenze (Avatare und Symbole 2 MB, Wiederherstellungsanhänge aus `config/recovery.php`), eine zurückgegebene positive Ganzzahl überschreibt sie; 0 oder Nicht-Zahlen werden wie der Standard behandelt
- Auslösepunkt:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- Typ: filter
- Parameter: data, template, layout
- Zeitpunkt: Vor dem Rendern der Vorlage durch `Response::view()`; `data` ist das Array der Vorlagenvariablen und kann ergänzt, entfernt oder geändert werden; ist der Rückgabewert kein Array, wird mit den ursprünglichen Daten gerendert
- Auslösepunkt:
  - `src/Response.php` (filter)
