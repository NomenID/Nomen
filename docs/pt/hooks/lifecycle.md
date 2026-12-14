# Hooks: pedidos e encaminhamento

> Esta página é gerada por `code-scripts/docgen.php`; volte a gerá-la depois de alterar o código — as edições manuais serão substituídas.
>
> Fonte: `docs-internal/docmeta/hooks.json` e os pontos de chamada de `Hooks::filter` / `Hooks::emit` no código

## Hooks neste grupo

| Hook | Tipo | Argumentos | Quando |
|---|---|---|---|
| `request.before` | run | method, path | antes da correspondência de rotas (o caminho base já foi removido, os padrões `?page=` também foram normalizados); devolver `false` significa que o plugin já emitiu uma resposta e a correspondência para. Adequado para páginas de manutenção, bloqueio de IP e redirecionamentos de todo o site |
| `route.not_found` | run | method, path | antes do 404 unificado quando nenhuma rota corresponde; devolver `false` significa que o plugin tratou disso (ligações permanentes personalizadas, redirecionamentos de endereços antigos e afins) |

## Pontos de chamada

### request.before

- Tipo: run
- Argumentos: method, path
- Quando: antes da correspondência de rotas (o caminho base já foi removido, os padrões `?page=` também foram normalizados); devolver `false` significa que o plugin já emitiu uma resposta e a correspondência para. Adequado para páginas de manutenção, bloqueio de IP e redirecionamentos de todo o site
- Pontos de chamada:
  - `src/Router.php` (run)

### route.not_found

- Tipo: run
- Argumentos: method, path
- Quando: antes do 404 unificado quando nenhuma rota corresponde; devolver `false` significa que o plugin tratou disso (ligações permanentes personalizadas, redirecionamentos de endereços antigos e afins)
- Pontos de chamada:
  - `src/Router.php` (run)
