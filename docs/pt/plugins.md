<h1>Plugins</h1>

Um plugin é um diretório `plugins/<slug>/` mais um arquivo `plugin.json`. Instalar um plugin não altera o código do núcleo: o diretório vai para `plugins/`, e o nome entra no `enabled` de `config/plugins.php`.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## Três estados

| Estado | Significado |
| --- | --- |
| Ativado | Carregado normalmente |
| Não ativado | Está em `plugins/` mas não está em `enabled` |
| Ativado, mas falhou ao carregar | Está em `enabled` mas foi ignorado; o motivo está na linha acima (versão não atendida / extensão PHP ausente / classe não invocável) |

Uma falha de carregamento **não causa erro no site**; apenas registra uma linha em `error_log`. Se um plugin "de repente parou de responder", verifique este estado primeiro.

## Inclusos no pacote e independentes

- Seis vêm com o pacote: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code` (`search` e `api-code` vêm desativados por padrão após a instalação).
- Não vêm com o pacote: `quick-central-login`, `site-notice` — clone você mesmo.
- Cada um é um repositório independente, Apache-2.0, sem relação com o ritmo de versões do núcleo.

A lista está em [Plugins oficiais](plugins/index.nomen).

## O núcleo permanece genérico

O núcleo do Nomen contém apenas o que todos os sites usam. Fluxos, páginas, métodos de login e componentes de verificação específicos de um site devem ser feitos como plugins, em vez de alterar o núcleo — caso contrário, esse site precisaria manter um fork a cada atualização. Os sites próprios seguem a mesma regra: o núcleo é uma dependência a montante, e a personalização do site fica em `plugins/`. Os pontos de extensão no front-end das páginas de login / registro / verificação em duas etapas estão em [Slots do front-end](plugin-dev/ui-slots.nomen).

## Onde ficam os arquivos de configuração

A configuração do plugin fica em `config/plugins/<slug>.json`, não no diretório do plugin. Atualizar o plugin não sobrescreve as configurações do administrador do site.

```json
{"base_path": "/w"}
```

Na leitura, ela é mesclada aos valores padrão; se o arquivo não existir, os padrões são usados. Quando o caminho do "ponto de montagem" é alterado no painel administrativo, é este arquivo que é gravado.

## Escrever o seu próprio

Comece pelo esqueleto: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Tema | Documentação |
| --- | --- |
| Diretório, manifesto e primeira alteração | [Escrever um plugin](plugin-dev/index.nomen) |
| Cada campo do manifesto | [Campos do manifesto](plugin-dev/manifest.nomen) |
| Ganchos | [Ganchos](plugin-dev/hooks.nomen) |
| Páginas e rotas | [Páginas e rotas](plugin-dev/pages-and-routes.nomen) |
| Páginas do painel administrativo | [Páginas administrativas](plugin-dev/admin-pages.nomen) |
| Modelos e recursos | [Modelos e recursos](plugin-dev/templates-and-assets.nomen) |
| Criação de tabelas e comandos | [Migrações e comandos](plugin-dev/migrations.nomen) |
| API do site | [API do site](plugin-dev/api.nomen) |
| Multilíngue | [Multilíngue](plugin-dev/i18n.nomen) |
| Lançamento | [Publicar um plugin](plugin-dev/release.nomen) |

A lista completa de ganchos está em [Referência de ganchos](hooks/index.nomen) (esse documento é gerado; se um gancho for removido do código e a documentação não acompanhar, o CI reportará um erro).

## O que não fazer

- **Não faça ALTER em tabelas do núcleo**. A estrutura das tabelas do núcleo não é uma API de plugin; ela muda nas atualizações.
- **Não coloque `vendor/` dentro do diretório do plugin**. Instale as dependências na raiz do projeto.
- **Não escreva chaves ou tokens no registro de atividades nem no corpo das notificações**.
- **Plugins rodam com PHP de privilégios totais**. Instale apenas os em que você confia.
