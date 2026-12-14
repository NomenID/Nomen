<h1>Plugins oficiais</h1>

Seis acompanham o pacote de versão: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` e `api-code`. Os outros dois (`quick-central-login` e `site-notice`) não estão no pacote; instale-os você mesmo conforme a necessidade.

Cada plugin é **um repositório próprio, Apache-2.0**, com seu próprio ritmo de versões independente do núcleo. Ativar funciona igual para todos: coloque o diretório em `plugins/` e adicione o nome a `enabled` em `config/plugins.php`.

| Plugin | Ativado por padrão | O que faz | Requisitos extras |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Sim | Documentação no site: escrever páginas Markdown dentro do site | Nenhum |
| [open-platform](open-platform.nomen) | Sim | Portal de desenvolvedores: deixar outros criarem apps OAuth por conta própria | Nenhum |
| [geoip](geoip.nomen) | Sim | Consultar país / localização por IP | **Você precisa instalar geoip2 e o mmdb por conta própria** |
| [totp-qr](totp-qr.nomen) | Sim | Desenhar o QR code de verificação em duas etapas no navegador | Nenhum |
| [search](search.nomen) | **Não** | Busca no site | Mecanismo externo opcional |
| [api-code](../api-code.nomen) | **Não** | Vinculação de identificador + login com código via endpoint HTTP | Um endpoint HTTP capaz de enviar códigos |
| [quick-central-login](quick-central-login.nomen) | Não está no pacote | Login sem consentimento para apps de primeira parte | Núcleo ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | Não está no pacote | Barra de aviso na página de login | Núcleo ≥ 1.5.0 |

## Instalar um que não está no pacote

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Depois adicione-o a `enabled` e execute:

```bash
php bin/nomen plugins list      # confirme que está «ativado», não «ativado mas falhou ao carregar»
```

## Três etapas gerais de solução de problemas

1. `php bin/nomen plugins list` — carregou e qual condição o pulou (versão / extensão PHP).
1. Veja `error_log`; uma carga de plugin com falha escreve uma linha com o motivo.
1. Veja as páginas do plugin: os caminhos de `mounts` e os slugs de `specialPages` no manifesto.

O motivo mais comum de ser pulado é `requires.Nomen` não ser atendido. Se um plugin de repente «não responde» após uma atualização do núcleo, verifique isto primeiro.
