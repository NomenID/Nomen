<h1>Páginas do site (Pages)</h1>

Escreva páginas Markdown no próprio site, sem montar um site de documentação à parte. Por padrão, ficam em `/w`.

## Ativação

Incluso no pacote e ativado por padrão. Ponto de montagem:

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

O ponto de montagem pode ser alterado no painel de administração. `history` pode ser `public`, `editors` ou `admin`; com `admin`, apenas administradores podem ver o histórico de páginas, e visitantes comuns (inclusive quem pode editar) recebem um 404 ao abrir o endereço do histórico. `html` está ativado por padrão; o HTML no corpo da página passa por um filtro de lista de permissões; com `false`, tudo é escapado como texto. `sitemap` está ativado por padrão, e `sitemap_interval` é o intervalo de regeneração (segundos, 60–86400, padrão 3600); assim que uma página muda, a chave de cache muda e a próxima solicitação regenera imediatamente.

## Criar páginas

Painel de administração → «Conteúdo» → Novo, ou importe um diretório:

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- As páginas podem ser escritas em Markdown ou NomenCode, e o Pages detecta o formato pelo conteúdo: `@nomencode` sozinho em uma linha é uma declaração e renderiza a página inteira com NomenCode. Sem declaração, decide o primeiro recurso que aparece — de Markdown (título `#`, lista, link) ou de NomenCode (título `::`, tag em linha); se nenhum aparecer, usa-se Markdown. Títulos e índice à direita continuam sendo gerados normalmente.
- No corpo, pode-se escrever HTML diretamente: elementos de bloco (`<div>`, `<table>`, `<details>`, etc.) terminam ao encontrar uma linha vazia, e tags inline (`<b>`, `<span>`, `<a>`, etc.) se misturam normalmente ao texto. Tags e atributos passam por uma lista de permissões; scripts, atributos de evento e endereços `javascript:` são descartados.
- Páginas `@nomencode` e modelos de `templates/` também podem usar HTML; após a expansão dos parâmetros do modelo, o conteúdo passa pelo filtro novamente.
- `--prefix` determina o caminho interno do site (`local-docs/install`).
- `--update` sobrescreve páginas existentes; sem ele, apenas as ausentes são adicionadas.
- O diretório é lido **recursivamente**; não coloque notas internas no diretório importado.
- Links relativos `.md` são reescritos como endereços internos do site; referências entre diretórios devem usar endereços absolutos.

Adicione `?view=nomenpagesraw` ao endereço de uma página para ver o corpo não renderizado; a saída é `text/plain`. Rascunhos estão disponíveis apenas para quem pode editar.

## Histórico

Cada salvamento deixa uma versão; o botão «Histórico» no canto superior direito da página permite comparar e restaurar. Na página de histórico, administradores podem excluir versões individuais e também limpar todo o histórico da página; o corpo da página não é afetado. Excluir versões fica registrado no registro de atividade.

## Barra lateral

`page_menus` tem dois modos:

- `manual`: entradas escritas à mão no painel (padrão em sites antigos).
- `auto`: gerado a partir da árvore de slugs; subdiretórios formam um grupo, e o grupo da página atual é expandido. Páginas novas aparecem automaticamente.

## Dados

Duas tabelas criadas pelo próprio plugin (`CREATE TABLE IF NOT EXISTS`, sem precisar rodar migrações): `pages`, `page_menus`. Após uma atualização, um site antigo adiciona automaticamente as novas colunas de `page_menus` na primeira visita.

## Notas detalhadas

A lista de endereços, detalhes de importação, a fronteira entre modelos e skins e as limitações das capacidades de Markdown: veja [Plugin oficial / Pages](plugins/pages.nomen).
