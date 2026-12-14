<h1>TOTP QR: dibujar el código QR localmente</h1>

El código QR de la página de configuración de verificación en dos pasos lo dibuja este plugin **en el navegador**. Si no está instalado, la página de configuración solo muestra el texto de la clave y el usuario la introduce manualmente.

Por qué es un plugin aparte: antes se incrustaba la dirección `otpauth://` en la URL de un servicio de QR de terceros, es decir, la clave de verificación se enviaba a la otra parte. Ahora la clave no sale del sitio.

## Instalar

Viene en el paquete y está activado por defecto; **no necesita ninguna configuración** ni crear tablas.

## Cómo funciona

El plugin proporciona un objeto global:

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

La página de configuración del núcleo (componente Vue `TotpSection`) dibuja un `<svg>` cuando recibe `{size, path}`; si no lo recibe, degrada a «no se pudo cargar el código QR, introduce la clave manualmente». Así pues:

- Plugin desactivado → degradación de la función, sin error.
- El plugin no carga → igual que arriba.
- Quieres cambiar la implementación (p. ej. usar una librería QR de WebAssembly) → basta con mantener esta interfaz.

Se registra para cargar solo en las páginas `/settings` y `/recovery/secure`; en ningún otro sitio.

## Notas de implementación

El codificador está incluido (`assets/qr.js`): modo byte, nivel de corrección M, versiones 1–10, selección automática de máscara. Sin dependencias externas, sin peticiones de red, y no lee nada fuera de `window`.

## Trampas

- **No cargues `qr.js` manualmente en otras páginas**: registra un objeto global; cargarlo repetidamente no sirve de nada.
- **No escribas la clave en `console.log`**: es el error más fácil de cometer al depurar el QR; la consola del navegador puede ser capturada en pantalla y leída por plugins.
- **Tema oscuro**: el código QR debe escanearse sobre fondo blanco; el núcleo ya se ocupa del color de fondo; al tocar los estilos no oscurezcas el fondo.
- **La longitud de la clave decide la versión**: las claves muy largas (\>32 bytes) usan versiones superiores; `qr.js` llega hasta la versión 10; más largas no se pueden dibujar.

## Lista de comprobación

- [ ] En `/settings` aparece un código QR
- [ ] Escanear con el móvil lo añade a la app de autenticación
- [ ] Al desactivar el plugin la página no da error (degradación a entrada manual)
- [ ] La página no imprime la clave en la consola
