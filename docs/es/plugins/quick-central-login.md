<h1>Quick Central Login: primera parte sin confirmación</h1>

Las solicitudes de autorización de las aplicaciones de primera parte (`developer_id = 1`) emiten el código directamente, sin mostrar una página de confirmación; la URL de devolución de llamada lleva una marca `spicallogin`, con la que la parte integradora muestra «Inicio de sesión rápido exitoso».

**No se distribuye con el paquete de lanzamiento**; clónalo tú mismo si lo necesitas. Este plugin es esencialmente una implementación del «inicio de sesión central de CaelLabID»; instalarlo en otros sitios no tiene sentido.

## Instalación

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Requiere el núcleo **≥ 1.10.2** (`oauth.authorize.quick` existe desde 1.3.2; el `oauth.authorize.quick.settings` que el plugin usa desde 1.1.0 existe desde 1.10.2).

## Qué hace

1. Se engancha a `oauth.authorize.quick`: decide si la solicitud proviene de una aplicación de primera parte y si el usuario no ha desactivado el inicio de sesión rápido.
1. Si es así, devuelve una cadena de marca y el núcleo se salta la lista de permisos uno a uno:
  - La aplicación **ya fue autorizada**: emite el código directamente y la devolución de llamada lleva `spicallogin=<标记>`;
  - **Todavía no autorizada**: muestra una página intermedia (animación de marca + envío automático), el usuario vuelve directamente tras verla, y la devolución de llamada **no lleva** `spicallogin`.
1. Se engancha a `oauth.authorize.quick.settings`: informa a la página intermedia de que la entrada para «desactivar el inicio de sesión rápido» es `/special/quick-login`.
1. Ofrece al usuario una página de interruptor en `/special/quick-login`.

La preferencia del usuario se guarda en la tabla propia del plugin `quick_login_prefs`; **sin registro = activado** (activado por defecto).

## Qué ve el usuario

- Activado y aplicación ya autorizada: al iniciar sesión desde la aplicación de primera parte vuelves directamente, sin que la página parpadee.
- Activado, primer uso: primero ves la página intermedia con la marca y vuelves a la aplicación automáticamente después de 1,2 segundos.
- Desactivado: la página de confirmación aparece con normalidad.
- El usuario puede cambiarlo en `/special/quick-login`; la página intermedia también tiene una entrada.

## Qué debe hacer la parte integradora

Cuando la devolución de llamada lleve `spicallogin`, muestra un mensaje «Inicio de sesión rápido exitoso» — porque en este camino **quizá nunca se haya renderizado una página de autorización**; el usuario vuelve sin darse cuenta y, sin el aviso, creerá que no funcionó.

```php
$quick = isset($_GET['spicallogin']);
```

**Solo comprueba si el parámetro está presente; nunca compares su valor**: el valor es una marca de producto (`caellab-launch-plan-sister-project-quick-login`) que cambia y difiere entre instancias.

## Errores comunes

- **`developer_id = 1` es la comprobación de primera parte fijada en el código**. Si la aplicación propia del sitio no es id 1, corrige su `developer_id` primero en el panel de administración; de lo contrario, siempre pasará por el flujo de confirmación.
- **El núcleo eliminó el inicio de sesión rápido integrado** (desde 1.3.2). Las versiones antiguas del núcleo traían esta capacidad integrada; no los actives a la vez.
- **Ir a la página de confirmación es el valor seguro por defecto**. No instales este plugin en todos los sitios solo para que el flujo sea «más fluido»: presupone que «esta aplicación es del propio sitio».
- **Después de que el usuario lo desactive**, `quick_login_prefs` tendrá una fila `0`; borrar esa fila equivale a volver a activarlo.

## Lista de verificación

- [ ] Núcleo ≥ 1.3.2
- [ ] El `developer_id` de la aplicación de primera parte es 1
- [ ] `/special/quick-login` se abre y el interruptor se guarda
- [ ] Iniciar sesión desde la aplicación de primera parte: sin página de confirmación, la devolución de llamada lleva `spicallogin`
- [ ] Después de desactivarlo, vuelve a aparecer la página de confirmación
