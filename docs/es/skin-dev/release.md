<h1>Publicar un skin</h1>

Un skin es un proyecto independiente: su propio repositorio, su propio número de versión y su propia licencia; no depende del ritmo de publicación del núcleo.

## Número de versión

`major.minor.patch`, en el campo `version` de `skin.json`:

| Parte | Cuándo se cambia |
| --- | --- |
| `patch` | Cambiar colores, corregir el maquetado, modificar textos |
| `minor` | Añadir cosas: nuevas sobrescrituras de plantillas, nuevas opciones de configuración, nuevos parciales |
| `major` | Cambió la estructura del diseño o ya no se admite un diseño de versiones antiguas del núcleo |

## Manifiesto

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` es el **texto original en inglés**; al renderizar pasa por `t()` y la traducción va en `i18n/<idioma>.json`.
- `license` se escribe como identificador SPDX y debe coincidir con el texto completo de `LICENSE` del directorio.
- `slug` es simplemente el nombre del directorio; no hace falta escribirlo en el manifiesto.

## Reglas de activación

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` es el skin predeterminado del sitio; la variable de entorno `DEFAULT_SKIN` tiene prioridad.
- `enabled` es la lista de skins permitidos; la página de ajustes del usuario solo muestra estos. Si la clave no está escrita, no hay restricción.
- **Cuando `default` apunta a un skin inexistente, se cae automáticamente al primero disponible de la lista**; el sitio no se queda en blanco.
- La elección del usuario tiene prioridad: ajustes de la cuenta → cookie → predeterminado del sitio. Así que si el administrador cambia el skin predeterminado, los usuarios veteranos siguen viendo el suyo.

## Instalación

Descarga el zip desde Release, descomprímelo en `skins/` del sitio y comprueba que `skins/example/skin.json` exista; luego escribe `example` en `enabled`.

El CSS / JS va en la carpeta `assets/` propia del skin; el núcleo lo sirve desde `/skin-assets/example/`, no hace falta copiarlo a `public/`. En el diseño se genera la dirección con `Skins::assetUrl($self, 'file.css')`.

## Antes de publicar

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

Luego repasa a mano esta lista una vez:

- [ ] Página de inicio (una vez en cada uno de los tres modos)
- [ ] `/login` `/register` (los formularios pueden enviarse)
- [ ] `/special/version` `/special/lang`
- [ ] `/dashboard` `/settings` tras iniciar sesión (diseño `app`)
- [ ] `/admin` (diseño `admin-app`)
- [ ] Ver el modo claro / oscuro una vez cada uno
- [ ] Ver el árabe una vez para RTL
- [ ] Ver una vez el ancho de móvil

## Commit y publicación

```bash
git tag v1.0.0
git push origin main --tags
```

En las notas de Release describe claramente los **cambios visibles** («la página de inicio de sesión ahora tiene dos columnas y se apila en pantallas estrechas»); no pongas títulos de commits. Un skin no necesita una página de descargas aparte; `git clone` es la forma de instalarlo.

## Distribución con el paquete del núcleo

De los skins oficiales, actualmente solo `nomen-2026` se distribuye con el paquete de publicación (`nomen-ssr` pasó a instalación manual desde el 2026-11-25). Para que un skin de terceros entre en el paquete hay que modificar `$bundledSkins` en `code-scripts/build-dist.php` del núcleo y aceptar que «cada sitio nuevo lo llevará». Por lo general no se recomienda: el skin es una elección de apariencia; es mejor que el administrador haga clone.

## Revisar tras una actualización del núcleo

Cuando el núcleo añade nuevas variables de diseño, nuevos hooks o nuevas plantillas, es posible que el skin deba adaptarse. Tras la actualización, repasa la lista de arriba y presta atención a:

- Si el meta del encabezado de la página sigue ahí (si el hook `layout.head` fue modificado)
- Si las páginas de plugins se siguen mostrando bien (si cambió la cadena de búsqueda de plantillas de plugins)
- Si el panel de administración sigue accesible (ruta de assets del diseño `admin-app`)

**Un skin roto suele notarse de forma alarmante** (un 500 en todo el sitio o que se pierdan todos los estilos), así que el skin oficial debe probarse junto con la actualización del núcleo.
