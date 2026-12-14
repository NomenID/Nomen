<h1>TOTP QR: QR-Code lokal zeichnen</h1>

Der QR-Code auf der Seite für die Zwei-Faktor-Einrichtung wird von diesem Plugin **im Browser** gezeichnet. Ohne Installation zeigt die Einstellungsseite nur den Schlüsseltext an und der Nutzer gibt ihn manuell ein.

Warum als eigenes Plugin: Früher wurde die `otpauth://`-Adresse in die URL eines Drittanbieter-QR-Dienstes eingebaut — der Zwei-Faktor-Schlüssel wurde also an den Anbieter übergeben. Jetzt verlässt der Schlüssel die Site nicht.

## Installieren

Im Paket enthalten und standardmäßig aktiviert; **keinerlei Konfiguration nötig**, auch keine Tabelle.

## Wie es funktioniert

Das Plugin stellt ein globales Objekt bereit:

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

Die Einstellungsseite des Kerns (Vue-Komponente `TotpSection`) zeichnet bei `{size, path}` ein `<svg>`; ohne diese Daten fällt sie auf „QR-Code konnte nicht geladen werden, bitte Schlüssel manuell eingeben“ zurück. Also:

- Plugin deaktiviert → Funktionsrückfall, kein Fehler.
- Plugin konnte nicht geladen werden → wie oben.
- Andere Implementierung gewünscht (z. B. eine WebAssembly-QR-Bibliothek) → nur diese Schnittstelle beibehalten.

Wird nur auf den beiden Seiten `/settings` und `/recovery/secure` zum Laden registriert, sonst nirgends.

## Implementierungshinweise

Der Encoder ist integriert (`assets/qr.js`): Byte-Modus, Korrekturstufe M, Versionen 1–10, automatische Maskenauswahl. Keine externen Abhängigkeiten, keine Netzwerkanfragen, liest nichts außer `window`.

## Stolperfallen

- **`qr.js` nicht auf anderen Seiten manuell laden**: es registriert ein globales Objekt, mehrfaches Laden bringt nichts.
- **Den Schlüssel nicht in `console.log` schreiben**: der häufigste Fehler beim Debuggen von QR-Codes; die Browser-Konsole kann gescreenshottet und von Plugins gelesen werden.
- **Dunkles Theme**: der QR-Code muss auf weißem Grund gescannt werden; der Kern behandelt die Hintergrundfarbe bereits. Beim eigenen Styling den Grund nicht dunkel machen.
- **Die Schlüssellänge bestimmt die Version**: sehr lange Schlüssel (\>32 Bytes) verwenden höhere Versionen; `qr.js` unterstützt bis Version 10; noch längere lassen sich nicht mehr zeichnen.

## Checkliste

- [ ] Auf `/settings` erscheint ein QR-Code
- [ ] Mit dem Handy scannen und zum Authenticator hinzufügen
- [ ] Nach Deaktivierung des Plugins keine Fehler auf der Seite (Rückfall auf manuelle Eingabe)
- [ ] Der Schlüssel wird von der Seite nicht in die Konsole geschrieben
