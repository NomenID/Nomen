# Gancho: página de inicio

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla al cambiar código; las ediciones manuales se sobrescribirán.
>
> Fuente: `docs-internal/docmeta/hooks.json` y los puntos de llamada a `Hooks::filter` / `Hooks::emit` en el código

## Ganchos de este grupo

| Gancho | Tipo | Argumentos | Cuándo |
|---|---|---|---|
| `homepage.links` | filter | links | el grupo de enlaces del pie de la página de inicio; si una entrada añadida lleva `by` (el nombre visible del plugin), el editor «Página de inicio» de la administración la marca como «alojada por X» |
| `homepage.sections` | filter | sections, home | los bloques de contenido predeterminados de la página de inicio; los plugins devuelven un array de fragmentos HTML |

## Puntos de disparo

### homepage.links

- Tipo: filter
- Argumentos: links
- Cuándo: el grupo de enlaces del pie de la página de inicio; si una entrada añadida lleva `by` (el nombre visible del plugin), el editor «Página de inicio» de la administración la marca como «alojada por X»
- Puntos de disparo:
  - `src/Homepage.php` (filter)

### homepage.sections

- Tipo: filter
- Argumentos: sections, home
- Cuándo: los bloques de contenido predeterminados de la página de inicio; los plugins devuelven un array de fragmentos HTML
- Puntos de disparo:
  - `templates/home.php` (filter)
