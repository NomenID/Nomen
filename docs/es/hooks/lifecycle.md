# Hooks: Solicitudes y enrutamiento

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla después de cambiar el código: las ediciones manuales se sobrescribirán.
>
> Fuente: `docs-internal/docmeta/hooks.json` y los puntos de invocación de `Hooks::filter` / `Hooks::emit` en el código

## Hooks de este grupo

| Hook | Tipo | Argumentos | Cuándo |
|---|---|---|---|
| `request.before` | run | method, path | antes del enrutamiento (la ruta base ya se ha eliminado y los patrones `?page=` también se han normalizado); devolver `false` significa que el plugin ya ha emitido una respuesta y la coincidencia se detiene. Adecuado para páginas de mantenimiento, bloqueo de IP y redirecciones de todo el sitio |
| `route.not_found` | run | method, path | antes del 404 unificado cuando ninguna ruta coincide; devolver `false` significa que el plugin lo ha gestionado (enlaces permanentes personalizados, redirecciones de direcciones antiguas, etc.) |

## Puntos de invocación

### request.before

- Tipo: run
- Argumentos: method, path
- Cuándo: antes del enrutamiento (la ruta base ya se ha eliminado y los patrones `?page=` también se han normalizado); devolver `false` significa que el plugin ya ha emitido una respuesta y la coincidencia se detiene. Adecuado para páginas de mantenimiento, bloqueo de IP y redirecciones de todo el sitio
- Puntos de invocación:
  - `src/Router.php` (run)

### route.not_found

- Tipo: run
- Argumentos: method, path
- Cuándo: antes del 404 unificado cuando ninguna ruta coincide; devolver `false` significa que el plugin lo ha gestionado (enlaces permanentes personalizados, redirecciones de direcciones antiguas, etc.)
- Puntos de invocación:
  - `src/Router.php` (run)
