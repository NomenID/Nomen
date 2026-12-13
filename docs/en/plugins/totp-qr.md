<h1>TOTP QR: drawing the QR code locally</h1>

The QR code on the two-step verification settings page is drawn **in the browser** by this plugin. Without it, the settings page only shows the key text and users enter it manually.

Why a separate plugin: before, the `otpauth://` address was concatenated into a third-party QR service's URL, which handed the two-step secret to someone else. Now the secret never leaves your site.

## Installing

Ships with the package and is enabled by default; **needs no configuration** and no tables.

## How it works

The plugin provides a global object:

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

The core's settings page (Vue component `TotpSection`) draws a `<svg>` when it gets `{size, path}`; without it, it degrades to "cannot load the QR code; enter the key manually". Hence:

- Plugin disabled → the feature degrades, no error.
- Plugin failed to load → same.
- Want to swap the implementation (say, a WebAssembly QR library) → just keep this interface.

It's registered to load only on `/settings` and `/recovery/secure`; nowhere else.

## Implementation notes

The encoder is bundled (`assets/qr.js`): byte mode, error correction level M, versions 1–10, automatic mask selection. No external dependencies, no network requests, and it reads nothing outside `window`.

## Pitfalls

- **Don't load `qr.js` manually on other pages**: it registers a global object, and loading it again is pointless.
- **Don't log the key into `console.log`**: it's the easiest mistake when debugging QR codes, and the browser console can be screenshotted and read by browser extensions.
- **Dark theme**: QR codes are scanned on a white background, and the core already handles the background color; when styling it yourself, don't make the background dark.
- **The key length determines the version**: oversized keys (\>32 bytes) use higher versions; `qr.js` supports up to version 10; anything longer can't be drawn.

## Checklist

- [ ] `/settings` shows a QR code
- [ ] Scanning with a phone adds it to an authenticator
- [ ] No error after disabling the plugin (it degrades to manual entry)
- [ ] Nothing on the page prints the key to the console
