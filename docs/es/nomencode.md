<h1>NomenCode 3.7</h1>

La implementación en PHP de NomenCode se distribuye con el núcleo y no se puede instalar por separado; el analizador C es un daemon o ejecutable opcional. El núcleo solo entiende las formas nativas `{}` / `::`; la compatibilidad con Markdown la gestiona el plugin Pages, y el HTML se puede escribir directamente tras pasar por el filtro de lista blanca. La 2.0 añadió la expansión de plantillas y las tablas nativas; la 3.0 añadió el HTML seguro. El análisis lo realiza PHP por defecto, y los administradores del sitio también pueden instalar el daemon o ejecutable de NomenCode para cambiar al analizador C más rápido. 3.7: los enlaces sin resolver conservan el destino como href con la marca `?nc-redlink=1`, `@redirect` usa 301 por defecto y las etiquetas y funciones desconocidas emiten una advertencia; las capas del lenguaje están en <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a> y las diferencias completas en <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>.

## En línea

| Sintaxis | Resultado |
| --- | --- |
| `{b}negrita{/b}` | **negrita** |
| `{i}cursiva{/i}` | *cursiva* |
| `{u}subrayado{/u}` | <u>subrayado</u> |
| `{s}tachado{/s}` | ~~tachado~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | subíndice / superíndice |
| `{mark}resaltado{/mark}` | <mark>resaltado</mark> |
| `{small}texto pequeño{/small}` | <small>texto pequeño</small> |
| `{link:/w/start\|Inicio}` | [Inicio](/w/start) |
| `{url:https://example.com\|Sitio web}` | [Sitio web](https://example.com) |
| `{img:https://example.com/a.png\|Ilustración}` | ![Ilustración](https://example.com/a.png) |
| `{br}` | Salto de línea |

- Las etiquetas se pueden anidar: `{b}negrita con {i}cursiva{/i}{/b}`. - Las `{...}` no registradas se muestran tal cual; no producen error ni se ejecutan. - Para mostrar un `{b}` literal, pon una barra invertida delante de las llaves para escaparlas; el contenido dentro de los bloques `::code` no se analiza. - Como destinos de enlace se admiten `plugin:slug`, `/ruta`, `#ancla` y `?consulta`; otros destinos los resuelve el hook `nomencode.link`, y los no resueltos se muestran como enlaces rojos.

## Bloques

Las construcciones nativas a nivel de bloque empiezan todas con `::`:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- El nivel de anidamiento de la lista depende del número de `*` / `#`. - Un bloque de código se escribe en tres partes: `::code php`, el cuerpo y `::end`; las etiquetas NomenCode dentro del cuerpo no se analizan.

## Tablas

Una tabla se envuelve con `::table` y `::end`, y las filas se separan con `|`. La primera fila es la cabecera; la segunda fila puede ser una fila de alineación: `:---` alinea a la izquierda, `---:` alinea a la derecha, `:---:` centra. Las filas de alineación no se muestran en la página.

| Clave | Descripción |
| :--- | ---: |
| `engine` | Implementación del analizador |
| `html` | Si se permite el HTML (`::html` y etiquetas desnudas) |

- Un `{link:...|...}` dentro de una celda, o un `|` dentro de una etiqueta de código, no divide la columna. - Para una barra vertical literal, escápala con una barra invertida delante; el analizador de tablas la restaura como barra vertical. - Las filas de tabla deben escribirse dentro de un bloque `::table`; una línea que empiece con `|` fuera de ese bloque sigue siendo un párrafo normal.

## HTML seguro

El HTML se puede escribir directamente en el cuerpo; pasa por la lista blanca antes de la salida. Una etiqueta de bloque en su propia línea cuenta como un bloque HTML:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

Las etiquetas en línea se incrustan en el texto como siempre; lo mismo ocurre con los cuerpos de las plantillas:

```text
温度 <b>26°C</b>，适合出门。
```

También puedes envolver una estructura explícitamente con `::html` y `::end`, lo que conviene cuando hay líneas en blanco dentro o quieres ser explícito:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- Las etiquetas conservadas incluyen párrafos, encabezados, listas, tablas, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd` y `time`. - Los `script`, `style`, `iframe`, `object`, los controles de formulario, SVG y MathML se descartan; los atributos de eventos (como `onclick`) y las direcciones `javascript:` / `data:` tampoco se conservan. - Los estilos en línea solo permiten propiedades como color, borde, espaciado, ancho/alto y alineación; los valores con `url()` o `expression` se descartan. - Un bloque HTML desnudo llega hasta una línea en blanco; `pre` llega hasta `</pre>` y los comentarios hasta `-->`. Su contenido se entrega a la lista blanca tal cual y ya no se analiza como Markdown ni NomenCode. - Un sitio puede desactivar el HTML poniendo `html` a `false` en `config/nomencode.php`; al desactivarlo, los `::html` y las etiquetas desnudas se muestran como código. - La lista completa de etiquetas, atributos, valores y ejemplos está en [la documentación HTML de NomenCode](https://nomenid.org/w/nomencode/html). - El analizador C de línea de comandos aplica el mismo filtro de lista blanca; añade `--allow-html` al procesar archivos locales que hayas escrito tú para generar el contenido de `::html` tal cual. Cuando Nomen usa el motor C, los cuerpos con HTML siguen filtrándose con PHP, manteniendo la salida coherente con las páginas de Pages.

## Directivas

Las líneas de control siguen siendo parte nativa de NomenCode:

```text
@redirect|target=/w/start
```

`@redirect` es una directiva integrada del núcleo. Escrita en su propia línea, decide cómo se sirve esta dirección sin dejar rastro en el cuerpo. El destino puede escribirse como `target=` o como primer argumento posicional; el código de estado acepta estas formas:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

Cuando no se escribe ningún código de estado, se usa `redirect_status` de `config/nomencode.php`, cuyo valor por defecto es 301. Las páginas de Pages usan `NomenCode::redirect()` para obtener el destino y el estado normalizados; un destino no válido se trata como si no estuviera, y `way=temporary` de páginas anteriores sigue reconociéndose.

Las directivas que podrían confundirse con texto deben llevar `@`. Las directivas sin ambigüedad pueden registrarse con la escritura desnuda activada:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

La escritura desnuda solo se aplica a nombres registrados explícitamente; directivas como `redirect` conservan el `@`.

## Plantillas

Las plantillas se invocan con llaves dobles; los argumentos se separan con `|` y pueden escribirse como `键=值` o argumentos posicionales:

```text
{{Notice|type=warning|正文}}
```

En el cuerpo de la plantilla, `{{{name}}}` lee el argumento de la llamada, y `{{{name|默认值}}}` usa el valor por defecto cuando no se pasa ninguno:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- El cuerpo de la plantilla lo proporciona el hook `nomencode.template`; el núcleo en sí no lee archivos ni ejecuta nada. - El plugin Pages trata las páginas publicadas bajo `templates/` como plantillas: `{{Notice}}` lee la página `templates/notice`. - Las plantillas pueden llamar a otras plantillas; la profundidad es de 1–32 (16 por defecto), la entrada y la salida están limitadas a 1 MiB, se permiten como máximo 512 expansiones y el presupuesto total de expansión es de 4 MiB; más allá de eso, se conserva el texto original y se escribe una entrada de registro. - Los argumentos de plantilla se evalúan durante la expansión; las directivas como `@redirect` escritas en una plantilla también se generan primero y se analizan después. - `{{{name}}}` solo tiene sentido dentro del cuerpo de una plantilla; en el texto normal permanece literal.

## Uso de una página completa en Pages

Las páginas se pueden escribir en Markdown o NomenCode, y Pages detecta el formato por el contenido. `@nomencode` solo en una línea es una declaración y renderiza toda la página con NomenCode; los encabezados reciben anclas automáticamente y el índice de la derecha lo sigue. Sin declaración decide la primera característica de Markdown o NomenCode que aparezca en el texto. Las plantillas se siguen tomando de `templates/`.

## Analizador

El análisis usa PHP por defecto y funciona justo después de la instalación. **Se recomienda instalar también un analizador C**: con la misma sintaxis, el análisis y el renderizado son mucho más rápidos, sobre todo en sitios de documentación donde páginas enteras son NomenCode; cuando C no está disponible o da error, el núcleo recurre a PHP para esa llamada, sin afectar a la salida de la página.

La forma más rápida es mantener `nomencode daemon` residente: con el proceso vivo y su configuración ya leída, un renderizado es solo un único viaje local. Entrégalo a un gestor de servicios como systemd y haz que Nomen se conecte a un socket Unix:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Sin daemon, también puedes lanzar un subproceso `nomencode` cada vez:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

En Windows, o cuando el daemon se ejecuta en otra máquina, usa `endpoint` con `host:port`; `socket` tiene prioridad. Cuando `engine` es `auto`, tener cualquiera de `socket` / `endpoint` / `binary` activa C.

- La página de versiones muestra la implementación actual: la edición PHP informa de la versión del lenguaje, p. ej. `3.7 (PHP Edition)`; la edición C lee la versión directamente del daemon o del binario, p. ej. `3.7 (C Edition)`, siguiendo los cambios, y el resultado se almacena en caché durante un día. - Si no se puede conectar con el daemon, o devuelve el estado 1 (un error de análisis en el cuerpo), esa llamada pasa a `binary`; si eso también falla, recurre a PHP. - En hosts como los paneles BaoTa que restringen `open_basedir` al directorio del sitio, añade el directorio del socket o el directorio del binario a la lista permitida; de lo contrario, el núcleo no ve los archivos y lo trata todo como PHP. - El proceso C solo se usa para el análisis y el renderizado; las plantillas, la resolución de enlaces y el caché siguen siendo responsabilidad de PHP. - Cuando un plugin registra etiquetas o funciones, Nomen usa automáticamente PHP, porque el proceso C no puede ejecutar callbacks de PHP. - El HTML desnudo y los bloques `::html` siempre los gestiona PHP, garantizando que se aplique el filtro de lista blanca. - Tanto el daemon como los subprocesos se ejecutan con `--safe`: no se lee la configuración del sitio, no se expanden plantillas de archivos y no se ejecutan Modules. - El núcleo no proporciona Modules. Los sitios que necesitan Modules usan ellos mismos la línea de comandos de NomenCode y escriben `"modules_enabled": true` en su configuración, o añaden `--allow-modules` en tiempo de ejecución; los Modules no se inician cuando no está presente ninguno de los dos.

## Extensiones de plugin

### Declaración en el manifest

Un plugin puede registrarse directamente en `plugin.json` sin cambiar el núcleo:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

Una vez activado el plugin y conectado su autoloader, el núcleo los registra. Los callbacks de etiquetas son `($inner, $context)` y los callbacks de funciones son `($args, $context)`; una función sin argumentos puede escribirse como `{references}` o `{references:}`. Las descripciones de campos están en [los campos del manifest](/w/local-docs/plugin-dev/manifest#nomencode).

### Un ejemplo de Cite

```php
final class Refs
{
    /** @var array<string, array<int, string>> */
    private static array $items = [];

    public static function tag(string $inner, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        self::$items[$page][] = $inner;

        return ['html' => '<sup class="cite">' . count(self::$items[$page]) . '</sup>'];
    }

    public static function list(array $args, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        $html = '<ol class="cite-list">';
        foreach (self::$items[$page] ?? [] as $item) {
            $html .= '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
        }

        return ['html' => $html . '</ol>'];
    }
}
```

Escribe `{ref}来源一{/ref}` en el cuerpo y `{references}` al final. Las etiquetas con estado deberían devolver `0` de `nomencode.render.cache.ttl`, o poner la página / la petición en `context` y en la clave de caché; de lo contrario, el segundo renderizado simplemente acierta la caché y la lista de referencias nunca se actualiza.

### Registro de etiquetas

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Uso: `{badge}新{/badge}`.

- Devolver una cadena: se genera tras escaparla como texto plano. - Devolver `['html' => '...']`: se genera tal cual; el plugin es responsable del escape. - Los nombres de etiqueta solo pueden contener letras minúsculas, dígitos y guiones.

### Registro de funciones

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Uso: `{upper:abc}`. Los argumentos se dividen por `|` y se recorta el espacio en blanco circundante.

### Hooks

| Hook | Propósito |
| --- | --- |
| `nomencode.link` | Resuelve un destino de enlace interno en una URL; devolver `null` significa que no se resolvió |
| `nomencode.template` | Proporciona el cuerpo de la plantilla; los argumentos son el nombre de la plantilla y el contexto, devolver `null` significa que la plantilla no existe |
| `nomencode.template.signature` | Versión del contenido de la plantilla; cuando cambia, las cachés antiguas de análisis / renderizado se invalidan |
| `nomencode.tags` | Añade a la tabla de etiquetas, devolviendo `name => callable` |
| `nomencode.functions` | Añade a la tabla de funciones, devolviendo `name => callable` |
| `nomencode.render` | Modifica el resultado antes de generar todo el HTML |
| `nomencode.render.cache.ttl` / `.key` | Caché de renderizado; devolver `0` la desactiva, y la clave debe incluir el contexto que afecta a la salida |
| `nomencode.link.cache.ttl` / `.key` | Caché de resolución de enlaces, mismas reglas que arriba |
| `nomencode.parse` | Reescribe el resultado del análisis de la directiva una vez producido |
| `nomencode.directives` | Añade a la tabla de directivas `@` |

## Seguridad

- La salida de etiquetas, funciones y enlaces nativos se escapa por defecto; solo cuando un plugin devuelve explícitamente `['html' => ...]` se genera tal cual. - Los enlaces externos solo permiten `http` / `https` / `mailto` y direcciones relativas al sitio; `javascript:` y `data:` nunca se convierten en enlaces. - Los `{...}` no registrados y las etiquetas HTML se tratan como texto; el HTML solo entra a través de `::html` y pasa por la lista blanca.

## Almacenamiento en caché

- Los resultados del análisis de directivas y de la expansión de plantillas se cachean por hash del cuerpo, una hora por defecto; la versión de la plantilla entra en la clave de caché. - Los resultados del renderizado y la resolución de enlaces se cachean por separado, una hora por defecto; el contexto entra en la clave de caché. - Si tus etiquetas devuelven contenido distinto por usuario / petición, devuelve `0` de `nomencode.render.cache.ttl`, o añade tu propio contexto a `nomencode.render.cache.key`.
