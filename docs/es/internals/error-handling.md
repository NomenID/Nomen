<h1>Gestión de errores</h1>

Solo hay un principio: **el paso que informa del error no debe volver a explotar**. Por eso la página de error no lee el paquete de idioma, ni el skin, ni consulta la base de datos — si cualquiera de esas tres cosas se rompe, sigues viendo una frase legible en lugar de una pantalla en blanco.

## La página de error

`src/ErrorPage.php` se encarga de todas las salidas:

| Entrada | Disparador |
| --- | --- |
| `Response::error($code, $message)` | El controlador informa de un error por su cuenta |
| `set_exception_handler` | Excepción no capturada |
| `register_shutdown_function` | Error fatal real (memoria agotada, error de análisis) |

Primero descarta todo el HTML a medio renderizar que quede en el búfer y luego renderiza, así que no habrá «página renderizada a medias + bloque de texto rojo debajo».

`Response::error()` admite estos códigos: `400` `403` `404` `405` `429` `500` `503`. Basta con llamarlo directamente desde los plugins:

```php
Response::error(404);                                  // 最常用：不告诉对方这条存不存在
Response::error(403, 'You cannot edit this page.');    // 明确拒绝
```

**Acceso no autorizado: siempre 404, nunca 403**: un 403 equivale a confirmar «este registro existe», y puede usarse para sondear.

## El número del 500

A partir de 500 se genera un número hexadecimal de 8 dígitos, que se escribe tanto en el registro de errores como en la página:

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Pide al usuario que te comunique ese número; `grep 3f9a1c7e` localiza esa ocasión. Los 4xx no generan número (son rechazos normales, no fallos).

## APP\_DEBUG

Con `APP_DEBUG=1` en `.env`, la página 500 incluye el tipo de excepción, el mensaje, la línea del archivo y la traza de llamadas; desactivado, solo muestra el número.

**Nunca lo actives en producción.** Expone rutas de archivos y la estructura interna. Es cómodo para depurar en local; revisa una vez antes de entregar:

```bash
grep -i '^APP_DEBUG' .env    # 线上应该没有这一行，或者 =0
```

## Registros

Todo pasa por `error_log()` hacia el registro de errores de PHP-FPM (en BaoTa: `/www/wwwlogs/<dominio>.error.log`). Con prefijo entre corchetes para facilitar el grep:

| Prefijo | Origen |
| --- | --- |
| `[nomen]` | Errores del núcleo |
| `[Plugins]` | Carga de plugins, registro de hooks |
| `[SECURITY]` | Problemas de configuración como pepper sin definir |
| `[Session]` / `[redis]` | Repliegue del backend de sesión |

Para depurar dentro de un plugin, escribe igual:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**No escribas datos de usuario en los registros**: ni correos, ni privacidad más allá de la IP, ni tokens, ni hashes de contraseñas. Los registros los ven los operadores, se respaldan y se difunden.

## Códigos de error habituales

| Código | Cuándo usarlo |
| --- | --- |
| 400 | Parámetros no válidos (no es un CSRF ausente — eso sigue la semántica 419/403 que decidas) |
| 403 | Sabemos claramente quién pide, pero no tiene permiso |
| 404 | El recurso no existe, o no quieres revelar si existe |
| 405 | Método incorrecto (un endpoint GET atacado con POST) |
| 429 | Límite de peticiones (la cabecera de respuesta lleva `Retry-After`) |
| 500 | Problema de código / configuración |
| 503 | Mantenimiento, dependencia no disponible |

## Pantalla blanca / página a medias

| Síntoma | Qué mirar primero |
| --- | --- |
| Blanco puro, sin ninguna salida | El error fatal de PHP lo capturó el shutdown, pero en el registro debería haber un `[nomen] [xxxx]` |
| Página a medias + corte después | La plantilla hace `require` de un archivo inexistente, o `exit` salió antes de tiempo |
| 500 pero sin `[nomen]` en el registro | Puede ser un error de la capa nginx / php-fpm (502, conexión rechazada), no PHP |
| Los caracteres chinos se vuelven signos de interrogación | La conexión a la base no está en utf8mb4, o el archivo en sí no es UTF-8 |

`php -l` solo comprueba la sintaxis; los errores en tiempo de ejecución (llamar a un método inexistente, tipos incompatibles) dependen del registro. PHP 8 es estricto con los tipos, así que respaldos como `$x ?? ''` deben estar donde hagan falta.

## Personalizar la página de error

El estilo y los textos de `ErrorPage` están integrados y **no pasan por el skin** (se muestran aunque el skin esté roto). Para cambiarlos solo puedes editar `src/ErrorPage.php` — no recomendable en un proyecto publicado públicamente, porque las actualizaciones lo sobrescriben. Si de verdad quieres darle tu marca, cambia las cadenas estáticas que hay allí; no conectes una base de datos.

## Lista de verificación

- [ ] `APP_DEBUG` desactivado en producción
- [ ] Los nuevos `Response::error()` usan un código adecuado (no todo 500)
- [ ] El acceso no autorizado devuelve 404
- [ ] El número del 500 se puede buscar en el registro
- [ ] Sin contraseñas, tokens ni claves privadas en los registros
