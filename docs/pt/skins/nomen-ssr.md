<h1>nomen-ssr (skin leve)</h1>

Sem céu estrelado, sem pilhas de cartões — texto em primeiro lugar, leitura em coluna estreita. A página inicial e a documentação são geradas diretamente pelo PHP.

> **Desde 2026-11-25 não é mais distribuído com o pacote de lançamento.** Instale manualmente quando precisar: `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`, depois adicione `nomen-ssr` a `enabled` em `config/skins.php`. Se o site foi atualizado a partir de um pacote antigo, a atualização excluirá a cópia antiga que veio no pacote; se ainda quiser usá-lo, instale-o primeiro e adicione `skins/nomen-ssr` a `protect` em `config/autoupdate.php`.

## Diretório

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：极简页头、窄栏正文、朴素页脚
│   ├── app.php            应用区（仍然要 Vue 外壳）
│   └── admin-app.php      后台
├── partials/footer.php
├── templates/home.php     覆盖核心首页，改成文字优先的版式
└── i18n/
```

## Características

- **`templates/home.php`** sobrescreve a página inicial padrão do núcleo: um título, um parágrafo de descrição e alguns links — sem cartões de capacidades nem grupos de botões.
- **Sem céu estrelado**: não faz `require` de `_site_sky`, então o fundo da página é simplesmente `--color-bg`.
- **Coluna estreita**: `max-width` é reduzido e o espaçamento entre linhas é ampliado, adequado para textos longos.
- **Continua usando o CSS do núcleo**: não escreve uma folha de estilos separada; mudar para ele só altera o layout e a aparência da página inicial.

## Quando escolher

- O site serve principalmente para escrever documentação (junto com o plugin Pages) e os visitantes vêm para ler.
- O servidor é fraco e você quer carregar menos (o layout dele não tem enfeites supérfluos).
- Você não gosta da aparência do céu estrelado escuro.

## Diferenças do skin padrão

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Fundo estrelado | Sim | Não |
| Página inicial | Página inicial padrão do núcleo (título + botões + seções) | Sobrescrita com um layout que prioriza o texto |
| Páginas de autenticação | Cartões centralizados | Mesmos estilos do núcleo, coluna estreita |
| Rodapé | Copyright + links + Powered by | As mesmas três coisas, mais sóbrio |
| Artefatos de front-end | Necessários | **Necessários** (a área do aplicativo e o admin são Vue; essa parte não pode ser economizada) |

**Não é um skin “sem JS”**: `/dashboard`, `/settings` e `/admin` continuam sendo aplicativos Vue de página única. O que ele economiza é a decoração da primeira tela, não o framework de front-end.

## Armadilhas

- **Sobrescreve `home.php`**: quando o administrador troca a página inicial para “Página do Pages” ou “Modelo personalizado” na área de admin, essa sobrescrita deixa de valer.
- **Coluna estreita + tabelas largas**: tabelas grandes na documentação transbordam horizontalmente; os estilos do Pages já lidam com isso, mas lembre-se de `overflow-x: auto` ao escrever seus próprios modelos.
- **Não exclua `app.php`**: alguém achou que “skin SSR não precisa de Vue” e o excluiu, e `/dashboard` passou a retornar 500 direto.

## Fonte

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr) (Apache-2.0)
