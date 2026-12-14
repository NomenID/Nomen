<h1>Plantillas y recursos</h1>

El HTML de un plugin solo tiene dos salidas: archivos PHP en `templates/`, o cadenas construidas directamente en la función del manejador. **No construyas HTML de más de veinte líneas**, ponlo en una plantilla, y el skin podrá sobrescribirlo.

## Plantillas

```
plugins/example/
├── templates/
│   ├── status.php        面板正文
│   └── list.php          列表页
├── layouts/
│   └── wide.php          插件自带的布局（可选）
└── assets/
    └── example.css
```

Renderizado:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // 套站点默认布局
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // 套插件自己的布局
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // 只要片段，不要布局
```

Tras `@` viene el slug del plugin. Las variables disponibles en la plantilla son las claves del array del segundo parámetro (pasa por `extract()`), así que:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

El comentario `@var` al principio del archivo es para las personas; no es obligatorio, pero los editores de PHP lo usan para el autocompletado, así que vale la pena escribirlo.

**Toda salida debe escaparse.** Las plantillas son PHP puro, sin capa de escape automático; `<?= $row['title'] ?>` es XSS.

### Los skins pueden sobrescribir

Orden de búsqueda (`Skins::template()`):

1. Skin actual `skins/<skin>/templates/@example/list.php`
1. Skin predeterminado `skins/<skin>/templates/@example/list.php`
1. El propio plugin `plugins/example/templates/list.php`

Lo mismo vale para los layouts propios del plugin; el skin los coloca en `skins/<skin>/layouts/@example/wide.php`. Así el plugin gestiona el contenido y el skin la apariencia; cuando el administrador del sitio cambia de skin, las páginas del plugin cambian con él.

### No copies tú los fragmentos comunes

Para los fragmentos que ya existen en el sitio, usa los que proporciona el núcleo; no copies uno en el plugin:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // 语言选择器
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // 移动端抽屉
```

`Skins::template()` devuelve una ruta; haz `require` de ella y las variables se toman del ámbito actual. Los skins también pueden sobrescribir estos fragmentos.

## Recursos estáticos

Colócalos en `plugins/example/assets/`; se sirven a través de la ruta ya registrada `/plugin-assets/<slug>/<路径>`.

Prefiere declararlos en el manifiesto: el layout los emite automáticamente y puedes indicar dependencias y en qué páginas cargarlos:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` es un comodín de rutas; vacío significa todo el sitio. Detalles de los campos: ver [campos del manifiesto](manifest.md#assets).

Si necesitas decidir qué cargar según valores en tiempo de ejecución, regístralos en `boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

Ambas formas se combinan y deduplican; las declaradas en el manifiesto van primero.

Obtener la URL de un recurso (para cuando escribes `<img>` a mano en una plantilla):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` genera `/plugin-assets/example/icon.svg?v=<内容哈希前 8 位>`: la URL cambia cuando cambia el archivo, no hay que actualizar `?v=` a mano.

### Qué se puede servir

| Tipo | Extensión |
| --- | --- |
| Estilos | css |
| Scripts | js |
| Imágenes | svg png jpg jpeg gif webp ico |
| Fuentes | woff woff2 ttf |
| Datos | json |

Cualquier otro tipo devuelve 404. `.php`, `.sql`, `.env` y similares nunca se sirven, y las rutas no pueden salir de `assets/`.

Las respuestas de recursos llevan `Cache-Control: public, max-age=604800` (7 días). **Si cambias un archivo pero el número de versión no cambia**, el CDN y el navegador pueden seguir sirviendo el antiguo; el número de versión basado en mtime de `assetUrl()` lo resuelve; si escribes la URL a mano, añade tú mismo `?v=<8 位随机>`.

### Usa las variables del sitio en el CSS

Los estilos del plugin deben seguir el tema claro/oscuro del sitio; no fijes colores:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

El segundo parámetro de `var()` es el valor de reserva; se usa cuando el skin no define la variable. La lista completa de variables está en [Recursos estáticos de los skins](../skin-dev/assets.nomen). Los colores de marca solo como acentos, no en bloques enteros.

## Añadir cosas a otros componentes

Hay un caso en el que el plugin no muestra una página, sino que añade una capacidad a algún componente del núcleo. La convención es **objeto global + detección de capacidades**; si el núcleo no lo obtiene, degrada:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // 核心拿这两个字段画 <svg>
    }
};
```

En el lado del núcleo:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // 用插件给的能力
} else {
    // 降级：显示文字让用户手动输
}
```

El ejemplo existente es el plugin `totp-qr`: dibuja en el navegador el código QR de la verificación en dos pasos; la clave no sale del sitio; sin este plugin, la página de ajustes solo muestra el texto de la clave. Al escribir estos plugins, recuerda: **el núcleo debe poder funcionar sin saber que existes**; no dejes que un plugin ausente provoque una pantalla en blanco.

## Lista de comprobación

- [ ] Cada `<?=` de las plantillas tiene su `htmlspecialchars()`
- [ ] `@<slug>` coincide con el nombre del directorio
- [ ] Los recursos están registrados con `Plugins::style()` / `script()`; ningún `<link>` escrito a mano en las plantillas
- [ ] Los colores van por variables CSS; probado en claro y oscuro
- [ ] Visto en el móvil (las páginas de lista de los plugins son las que más fácilmente se desbordan horizontalmente)
