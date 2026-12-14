<h1>TOTP QR: rysowanie kodu QR lokalnie</h1>

Kod QR na stronie ustawień weryfikacji dwuetapowej rysuje ta wtyczka **w przeglądarce**. Bez instalacji strona ustawień pokazuje tylko tekst klucza i użytkownik wprowadza go ręcznie.

Dlaczego osobna wtyczka: kiedyś adres `otpauth://` był wstawiany do adresu URL usługi QR strony trzeciej — czyli klucz weryfikacyjny był wysyłany drugiej stronie. Teraz klucz nie opuszcza witryny.

## Instalacja

Dołączona do pakietu i domyślnie włączona; **nie wymaga żadnej konfiguracji** ani tworzenia tabel.

## Jak działa

Wtyczka udostępnia obiekt globalny:

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

Strona ustawień rdzenia (komponent Vue `TotpSection`) rysuje `<svg>`, gdy otrzyma `{size, path}`; w przeciwnym razie przechodzi do «nie udało się załadować kodu QR, wprowadź klucz ręcznie». Czyli:

- Wtyczka wyłączona → degradacja funkcji, bez błędu.
- Wtyczka nie ładuje się → jak wyżej.
- Chcesz zmienić implementację (np. bibliotekę QR opartą na WebAssembly) → wystarczy zachować ten interfejs.

Jest zarejestrowana do ładowania tylko na dwóch stronach: `/settings` i `/recovery/secure`; nigdzie indziej.

## Uwagi o implementacji

Koder jest wbudowany (`assets/qr.js`): tryb bajtowy, poziom korekcji M, wersje 1–10, automatyczny wybór maski. Zero zależności zewnętrznych, zero żądań sieciowych, nie czyta niczego poza `window`.

## Pułapki

- **Nie ładuj `qr.js` ręcznie na innych stronach**: rejestruje obiekt globalny; wielokrotne ładowanie nie ma sensu.
- **Nie zapisuj klucza w `console.log`**: najczęstszy błąd przy debugowaniu QR; konsola przeglądarki może być zrzucona do obrazu i odczytana przez wtyczki.
- **Ciemny motyw**: kod QR musi być skanowany na białym tle; rdzeń już zajmuje się kolorem tła; przy własnych stylach nie ściemniaj tła.
- **Długość klucza określa wersję**: bardzo długie klucze (\>32 bajty) używają wyższych wersji; `qr.js` obsługuje do wersji 10; dłuższe nie dadzą się narysować.

## Lista kontrolna

- [ ] W `/settings` pojawia się kod QR
- [ ] Zeskanowanie telefonem dodaje go do aplikacji uwierzytelniającej
- [ ] Po wyłączeniu wtyczki strona nie zgłasza błędu (przejście na ręczne wprowadzanie)
- [ ] Klucz nie jest wypisywany do konsoli ze strony
