<h1>Lista de verificación para la actualización y la publicación</h1>

El código está listo, el paquete está construido — lo que realmente puede salir mal es el paso del «despliegue». Si sigue esta lista en orden, evitará la gran mayoría de los incidentes.

## 1. Antes de publicar

- [ ] `git status` está limpio, sin archivos temporales desconocidos (`.tmp_*`, scripts de depuración)
- [ ] El número de versión solo se cambió en un lugar: `version` en `config/app.php`
- [ ] `php code-scripts/docgen.php --check` pasa
- [ ] `php docs-internal/i18n/extract.php --check` pasa
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` no da errores de sintaxis
- [ ] Si el front-end cambió, se construyó (`npm run build`) y los artefactos están en `public/assets/dist/`
- [ ] Empaquetado: `php code-scripts/build-dist.php --priority=normal --min-supported=<versión mínima soportada>` (si el front-end no cambió, se puede añadir `--skip-frontend`)
- [ ] `dist/release.json` se colocó como `data/releases.json` en el sitio oficial (la fuente de publicación de la actualización automática lo lee)
- [ ] El paquete contiene `vendor/` y `public/assets/dist/` (si faltan, el paquete es mucho más pequeño, se ve de un vistazo)
- [ ] El paquete contiene `.nomen-package.json` (la actualización automática lo usa para comprobar la lista de archivos)
- [ ] El tamaño del paquete es parecido al de la versión anterior (una diferencia grande significa que falta algo)

## 2. Subida

### Preferido: dejar que el programa lo instale (recomendado)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

Usa la misma `UpdatePackage` que la actualización automática: las mismas reglas sobre qué archivos no se pueden tocar, la misma simulación, la misma copia de seguridad y el mismo rollback. La lista «omitidos» que imprime `--dry-run` es exactamente lo que pertenece al sitio (`config/`, `vendor/`, directorios de subida…) — no se toca ni un byte. Este camino **no requiere que memorice una lista de exclusiones**.

Añadir `--sha256=<valor>` permite además verificar el origen del paquete; sin él se usa el valor calculado localmente y solo se garantiza la integridad.

### Alternativa: rsync (solo cuando se necesita un control fino)

La única trampa del rsync manual: `--delete` trata por igual «presente en el paquete pero en versión distinta en el sitio» y «presente en el sitio pero ausente del paquete». **No copie la lista de exclusiones a mano** — genérela con un comando:

```bash
php bin/nomen deploy:exclude
```

La salida contiene una línea de argumentos de rsync listos para usar. Las reglas provienen de `src/PackageRules.php` y se comparten con la actualización automática, así que no pueden desviarse. El núcleo es una sola regla: excluir `config/` por completo, dejando pasar solo `config/app.php` (por ahí se entregan el número de versión y las nuevas claves de configuración).

Sea cual sea el camino, antes de subir:

- [ ] Hacer copia de seguridad del sitio en producción: base de datos + archivos, **la copia en `/tmp`, no en la raíz web**
- [ ] Si el sitio tiene la actualización automática activada, primero confirmar que en `data/updates/` no hay una actualización en curso (`update.lock` / `maintenance.json`), o apagar temporalmente el interruptor general, para que el despliegue manual y la actualización automática no colisionen
- [ ] Comparar los md5 de los archivos en producción para confirmar que nadie más está editando (los cambios en paralelo son comunes)

## 3. Orden de subida

1. **Primero los recursos, luego las plantillas**. Subir todo el CSS/JS y solo al final las plantillas que referencian el nuevo `?v=`. Al revés aparece «la plantilla referencia la versión nueva, los recursos siguen siendo viejos» — los visitantes reciben los bytes antiguos.
1. Los archivos extraídos del paquete son 666; después de subirlos, uniformarlos:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. Tras subir, verificar los md5 uno a uno — no mirar solo el código de salida de rsync.

## 4. Después del despliegue

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` muestra el número de versión nuevo
- [ ] Inicio / inicio de sesión / documentación / página de versión responden 200
- [ ] Los recursos de plugins responden 200 (`/plugin-assets/<slug>/...`)
- [ ] El registro de errores no tiene `[nomen]` / `[Plugins]` nuevos
- [ ] Iniciar sesión una vez (entrar de verdad), no solo ver que la página se abre
- [ ] El panel de administración entra, los datos de la página de resumen son normales

## 5. CDN

- [ ] El `?v=` de los recursos estáticos cambió y `cf-cache-status` no es un `HIT` antiguo
- [ ] Las páginas HTML son `DYNAMIC` (no se cachean)
- [ ] Tras sobrescribir un archivo del mismo nombre (p. ej. `nomen-x.y.z.zip`), la sha256 pública coincide con el origen; si no coincide, pedir al usuario que purgue esa URL en el panel de CF

## 6. Rollback

Pensarlo bien antes de actuar:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **Las migraciones no siempre se pueden revertir** (añadir una columna se aguanta, borrarla no). Por eso las migraciones destructivas van en una versión aparte — primero una tanda de «solo añadir, nada de borrar».
- Después del rollback, ejecutar `php bin/nomen upgrade` para realinear el registro de versión; si no, `/api/version` reportará un número equivocado.

## 7. Notas de la publicación

El registro de cambios para los usuarios se agrupa por «Añadido / Mejorado / Corregido», cada entrada una frase sencilla que describe **un cambio perceptible** — sin títulos de commit, sin nombres de módulos internos.

Al final, los datos del artefacto: nombre del archivo, tamaño, SHA-256, dirección de descarga.

## Incidentes frecuentes y prevención

| Incidente | Prevención |
| --- | --- |
| Archivos privados del sitio eliminados (`config/home-*.php`, dependencias instaladas a mano en `vendor/`) | Mirar primero con `php bin/nomen deploy --dry-run`; no usar `rsync --delete` con una lista copiada a mano |
| Directorios de subida borrados por `--delete` | Si hay que usar rsync: generar los argumentos con `php bin/nomen deploy:exclude`, revisar «would delete» en `--dry-run` primero |
| `config/installed.php` / `config/plugins.php` sobrescritos | Estos dos están en `PackageRules::PROTECTED_FILES`; al instalar el paquete nunca se tocan |
| Estilos perdidos tras el despliegue | Primero recursos, luego plantillas; comprobar que `/plugin-assets/` pasa |
| Una migración falla a mitad | Copia de seguridad primero; escribir las migraciones reentrantes |
| Solo en tu propio navegador se ve nuevo | Revisar el CDN y `?v=` |
| Olvidar ejecutar las migraciones | `bin/nomen deploy` las ejecuta automáticamente; en subidas manuales, siempre añadirlas y al terminar hacer curl al número de versión |
