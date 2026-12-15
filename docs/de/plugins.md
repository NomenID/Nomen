<h1>Plugins</h1>

Ein Plugin besteht aus einem Verzeichnis `plugins/<slug>/` und einer `plugin.json`. Die Installation eines Plugins ändert keinen Core-Code: Das Verzeichnis wird in `plugins/` abgelegt, und der Name wird in `enabled` in `config/plugins.php` eingetragen.

```bash
php bin/nomen plugins list          # Anzeigen, welche installiert sind und ob sie erfolgreich geladen wurden
```

## Drei Status

| Status | Bedeutung |
| --- | --- |
| Aktiviert | Wird normal geladen |
| Nicht aktiviert | In `plugins/`, aber nicht in `enabled` |
| Aktiviert, aber Laden fehlgeschlagen | In `enabled`, aber übersprungen; die Zeile darüber nennt den Grund (Version nicht erfüllt / PHP-Erweiterung fehlt / Klasse nicht aufrufbar) |

Ein Ladefehler** lässt die Site nicht abstürzen**, es wird nur eine Zeile in `error_log` geschrieben. Wenn ein Plugin „plötzlich nicht mehr reagiert", prüfe zuerst diesen Status.

## Gebündelt und eigenständig

- Sechs sind gebündelt: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code` (`search` und `api-code` sind nach der Installation standardmäßig deaktiviert).
- Nicht gebündelt: `quick-central-login`, `site-notice` – selbst klonen.
- Jedes ist ein eigenes Repository unter Apache-2.0 und folgt nicht dem Release-Rhythmus des Core.

Die Liste findest du unter [offizielle Plugins](plugins/index.nomen).

## Der Core bleibt allgemein

Der Nomen-Core enthält nur, was alle Sites brauchen. Sitespezifische Abläufe, Seiten, Login-Methoden und Verifizierungskomponenten sollten als Plugin umgesetzt werden, nicht durch Änderungen am Core – sonst muss die Site bei jedem Upgrade einen Fork pflegen. Auch First-Party-Sites halten sich daran: Der Core ist eine Upstream-Abhängigkeit, die Anpassungen der Site liegen in `plugins/`. Die Frontend-Erweiterungspunkte für die Login-, Registrierungs- und Zwei-Faktor-Seiten findest du unter [Frontend-Slots](plugin-dev/ui-slots.nomen).

## Wo die Konfigurationsdatei liegt

Die Plugin-Konfiguration liegt in `config/plugins/<slug>.json`, nicht im Plugin-Verzeichnis. Ein Plugin-Upgrade überschreibt die Einstellungen des Site-Administrators nicht.

```json
{"base_path": "/w"}
```

Beim Lesen wird sie über die Standardwerte gelegt; fehlt die Datei, gelten die Standardwerte. In diese Datei schreibt der Eintrag „Zugangspunkt" im Admin-Bereich, wenn dort der Pfad geändert wird.

## Selbst schreiben

Beginne mit dem Gerüst: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Thema | Dokumentation |
| --- | --- |
| Verzeichnis, Manifest, erste Änderung | [Ein Plugin schreiben](plugin-dev/index.nomen) |
| Jedes Manifest-Feld | [Manifest-Felder](plugin-dev/manifest.nomen) |
| Hooks | [Hooks](plugin-dev/hooks.nomen) |
| Seiten und Routen | [Seiten und Routen](plugin-dev/pages-and-routes.nomen) |
| Admin-Seiten | [Admin-Seiten](plugin-dev/admin-pages.nomen) |
| Vorlagen und Ressourcen | [Vorlagen und Ressourcen](plugin-dev/templates-and-assets.nomen) |
| Tabellen und Befehle | [Migrationen und Befehle](plugin-dev/migrations.nomen) |
| Site-API | [Site-API](plugin-dev/api.nomen) |
| Mehrsprachigkeit | [Mehrsprachigkeit](plugin-dev/i18n.nomen) |
| Veröffentlichung | [Ein Plugin veröffentlichen](plugin-dev/release.nomen) |

Die vollständige Liste der Hooks steht in [der Hooks-Referenz](hooks/index.nomen) (diese wird generiert; die CI meldet einen Fehler, wenn ein Hook aus dem Code entfernt wird und die Doku nicht mitzieht).

## Was du nicht tun solltest

- **Verändere keine Core-Tabellen mit ALTER**. Die Tabellenstruktur des Core ist keine Plugin-API und ändert sich bei Upgrades.
- **Packe `vendor/` nicht in das Plugin-Verzeichnis**. Abhängigkeiten gehören in das Projektverzeichnis.
- **Schreibe keine Schlüssel oder Tokens in das Aktivitätsprotokoll oder in Benachrichtigungstexte**.
- **Plugins laufen mit vollberechtigtem PHP**. Installiere nur, was du vertrauenswürdig findest.
