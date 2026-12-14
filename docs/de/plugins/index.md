<h1>Offizielle Plugins</h1>

Sechs sind im Release-Paket enthalten: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` und `api-code`. Die anderen beiden (`quick-central-login` und `site-notice`) sind nicht im Paket; installieren Sie sie bei Bedarf selbst.

Jedes Plugin ist **ein eigenes Repository, Apache-2.0**, in einem eigenen Release-Rhythmus unabhängig vom Kern. Aktivieren funktioniert für alle auf die gleiche Weise: Verzeichnis in `plugins/` legen und den Namen zu `enabled` in `config/plugins.php` hinzufügen.

| Plugin | Standardmäßig aktiviert | Funktion | Zusätzliche Voraussetzungen |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Ja | On-Site-Dokumentation: Markdown-Seiten innerhalb der Site schreiben | Keine |
| [open-platform](open-platform.nomen) | Ja | Entwicklerportal: anderen erlauben, OAuth-Apps selbst anzulegen | Keine |
| [geoip](geoip.nomen) | Ja | Land / Ort per IP nachschlagen | **geoip2 und die mmdb selbst installieren** |
| [totp-qr](totp-qr.nomen) | Ja | Den QR-Code für die Zwei-Schritte-Verifizierung im Browser zeichnen | Keine |
| [search](search.nomen) | **Nein** | Site-Suche | Optionale externe Engine |
| [api-code](../api-code.nomen) | **Nein** | Identifikator-Bindung + codebasierte Anmeldung über einen HTTP-Endpunkt | Ein HTTP-Endpunkt, der Codes senden kann |
| [quick-central-login](quick-central-login.nomen) | Nicht im Paket | Anmeldung ohne Zustimmung für First-Party-Apps | Kern ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | Nicht im Paket | Hinweisleiste auf der Anmeldeseite | Kern ≥ 1.5.0 |

## Ein Plugin installieren, das nicht im Paket ist

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Dann zu `enabled` hinzufügen und ausführen:

```bash
php bin/nomen plugins list      # bestätigen, dass es „aktiviert“ ist, nicht „aktiviert, aber Laden fehlgeschlagen“
```

## Drei allgemeine Fehlersuche-Schritte

1. `php bin/nomen plugins list` — wurde es geladen, und welche Bedingung hat es übersprungen (Version / PHP-Erweiterung).
1. `error_log` prüfen; ein fehlgeschlagenes Plugin-Laden schreibt eine Zeile mit dem Grund.
1. Die Seiten des Plugins prüfen: die `mounts`-Pfade und `specialPages`-Slugs in seinem Manifest.

Der häufigste Überspring-Grund ist, dass `requires.Nomen` nicht erfüllt ist. Wenn ein Plugin nach einem Kern-Upgrade plötzlich „nicht mehr reagiert“, prüfen Sie zuerst das.
