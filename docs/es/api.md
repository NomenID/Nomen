<h1>API del sitio</h1>

`/nomen-api` es una interfaz de solo lectura para que los programas lean datos; los parámetros siguen la convención de MediaWiki: `action=query` junto con `meta` / `list` / `titles`. La respuesta es siempre JSON con una forma fija `{...}`; no se negocia con las cabeceras de la solicitud. Todas las descripciones de la ayuda, las descripciones de módulos y los mensajes de error están siempre en inglés, sea cual sea el idioma del sitio.

## Uso básico

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| Parámetro | Descripción |
| --- | --- |
| `action` | `query` / `help` / actions registradas por plugins; si no se envía, equivale a `help` |
| `format` | Solo se admite `json` (otros valores dan 400) |
| `meta` | Módulo de información a nivel de sitio |
| `list` | Módulo de listas; admite `limit` / `offset` |
| `titles` / `prop` | Obtiene campos por título; varios valores separados por `\|` |

**Los parámetros de tipo array se descartan** (como `?x[]=1`); todos los valores se tratan como cadenas.

## Módulos principales

| Módulo | Forma | Contenido |
| --- | --- | --- |
| `meta=siteinfo` | query | nombre del sitio, dirección, idioma, versión, logotipo |
| `meta=version` | query | versión del programa (`product` / `version` / `url`) |
| `list=allpages` | query | Páginas Pages publicadas (requiere el plugin Pages) |
| `list=search` | query | buscar páginas publicadas (requiere el plugin Search) |
| `prop=info` | titles | Metainformación de la página |
| `prop=content` | titles | cuerpo de la página con `contentmodel` (`markdown` o `nomencode`) |
| `prop=revisions` | titles | historial de la página (requiere el plugin Pages) |

`allpages` / `info` / `content` / `revisions` los registra el plugin Pages, `search` el plugin Search; sin el plugin, sus módulos no existen. `meta=siteinfo` acepta en `siprop`: `general` / `extensions` / `skins` / `rights`; `rights` también devuelve `groups`.

Las entradas de `allpages` e `info` contienen `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` y `updated_at`. `prop=revisions` devuelve las revisiones de la más reciente a la más antigua; `content=1` añade cuerpo y formato de cada revisión. La visibilidad del historial sigue el ajuste `history` de Pages.

## Límites de frecuencia y permisos

- **120 solicitudes por minuto por IP en todo el sitio**; al superarlo, 429 + `Retry-After`.
- El acceso puede ser `public` (todos), `admin` (sesión de administrador o token OAuth Bearer de administrador) o el nombre de una capacidad como `users.manage` (la cuenta de la sesión o del token OAuth debe tenerla).
- Un módulo de plugin con un nombre de permiso mal escrito devuelve **directamente 500**; no se deja pasar por defecto.

## Interruptor general

`api.nomen_api` está en los Ajustes del panel de administración, activado por defecto. Al desactivarlo, todo `/nomen-api` responde 404, incluidos los módulos registrados por plugins.

Si el sitio usa programas externos para conectarse a esta interfaz, confírmalo antes de desactivarla.

## Errores

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Significado |
| --- | --- |
| `badvalue` | parámetro no válido (por ejemplo `format=xml`) |
| `missingparam` | falta un parámetro obligatorio |
| `nosuchaction` | no existe esa action |
| `unknownmodule` | no existe ese módulo meta / list / prop |
| `toomanyvalues` | demasiados títulos en una solicitud |
| `ratelimited` | se alcanzó el límite de peticiones |
| `api-disabled` | interruptor maestro apagado |
| `permissiondenied` | permisos insuficientes |
| `internalerror` | un plugin escribió un nombre de permiso o un nivel de acceso incorrecto |

## Añadir módulos propios

Consulta [Desarrollo de plugins / API del sitio](plugin-dev/api.nomen).

## En sitios sin reescritura de URLs

La dirección pasa a ser:

```
/index.php?page=nomen-api&action=query&list=allpages
```

La parte `page=nomen-api` es la ruta; los parámetros siguientes funcionan igual que en el modo normal.

## Versión y fuente de lanzamientos

Estas dos son interfaces pequeñas, independientes de `/nomen-api`:

| Endpoint | Descripción |
| --- | --- |
| `GET /api/version` | La versión que este sitio ejecuta realmente (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | Fuente oficial de lanzamientos, provista por el plugin `official` del sitio oficial; los sitios normales no la tienen por defecto |

La fuente de lanzamientos devuelve:

```json
{
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` está ordenado de más reciente a más antiguo; `support` por versión menor.

`priority` es `security` / `critical` / `normal` / `feature`. Las reglas de la actualización automática están en [Actualización automática](ops/auto-update.nomen).

## Escollos

- **`formatversion`**: la forma de la respuesta está fijada al estilo de `formatversion=2` (array de objetos); no reconoce el parámetro `formatversion`.
- **`continue`**: si la lista no cabe completa, se incluye `continue`; el cliente pagina con él, no calcules el offset por tu cuenta.
- **Demasiados títulos de una vez en `titles`**: unas decenas no es problema; más de mil da timeout — haz lotes.
- **Módulos `admin` con token OAuth**: el token debe haber sido emitido por una cuenta de administrador; el token de un usuario normal también da 403.

## Lista de verificación

- [ ] `action=help` puede listar los módulos
- [ ] Los programas externos usan `/nomen-api` en lugar de leer directamente la base de datos
- [ ] El límite de frecuencia es suficiente (120 solicitudes/minuto/IP)
- [ ] Se ha acordado antes de desactivar el interruptor general
- [ ] Los módulos con datos privados están marcados como `admin`
