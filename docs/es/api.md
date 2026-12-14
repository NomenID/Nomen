<h1>API del sitio</h1>

`/nomen-api` es una interfaz de solo lectura para que los programas lean datos; los parámetros siguen la convención de MediaWiki: `action=query` junto con `meta` / `list` / `titles`. La respuesta es siempre JSON con una forma fija `{...}`; no se negocia con las cabeceras de la solicitud.

## Uso básico

```bash
# 列出所有模块
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面内容
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'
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
| `meta=siteinfo` | query | Nombre del sitio, dirección, idioma, versión, skin, lista de plugins |
| `meta=version` | query | Versión del programa, versión de PHP, tipo de base de datos |
| `list=allpages` | query | Páginas Pages publicadas (requiere el plugin Pages) |
| `prop=info` | titles | Metainformación de la página |
| `prop=content` | titles | Contenido de la página (Markdown) |

`allpages` / `info` / `content` los registra el plugin Pages; sin Pages no existen estos tres.

## Límites de frecuencia y permisos

- **120 solicitudes por minuto por IP en todo el sitio**; al superarlo, 429 + `Retry-After`.
- Los módulos tienen dos niveles de permiso: `public` (anónimo) y `admin` (sesión de administrador, o token Bearer OAuth de un administrador).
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
| `badvalue` | Parámetro no válido (por ejemplo, `format=xml`) |
| `nosuchaction` | No existe esa action |
| `ratelimited` | Se ha alcanzado el límite de frecuencia |
| `api-disabled` | El interruptor general está apagado |
| `permissiondenied` | Se requiere un administrador |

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
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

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
