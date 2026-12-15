<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

Uma galáxia livre de contas.

Nomen é um software livre que fornece o sistema de contas para os seus sites: registro, login e autorização — ele cuida de tudo. Implante uma instância e vários dos seus sites podem compartilhar as mesmas contas; o usuário guarda uma única identidade e nunca precisa se registrar de novo em cada site.

Os dados das contas ficam no seu próprio servidor, sem passar por terceiros. O código é publicado sob GPL-3.0-only, então você pode implantá-lo, modificá-lo e redistribuí-lo você mesmo.

A pilha de tecnologia é PHP + MySQL / MariaDB / SQLite.

## Instâncias oficiais

- [nomenid.org](https://nomenid.org/): o site oficial, com documentação interna (`/w`), downloads e informações de versão
- [id.caellab.com](https://id.caellab.com/)

As duas instâncias usam o mesmo núcleo.

## Como funciona

Nomen cuida apenas de contas e identidades; cada site conectado toca o próprio negócio. Quando o usuário faz login no site A, ele é redirecionado ao Nomen para concluir a autenticação e volta ao site A com o resultado; ao visitar o site B, a identidade com a qual já fez login funciona direto.

Os sites se conectam ao Nomen via OAuth 2.0. Um cliente OIDC padrão também pode se integrar diretamente, lendo o documento de descoberta (`/.well-known/openid-configuration`).

```
            Nomen
        （账号 / 身份）
             │
     ┌───────┼───────┐
   站点 A   站点 B   应用 C
```

Usar o Nomen ou não, e compartilhar contas com outros sites ou não, é decisão do próprio administrador de cada site.

## Início rápido

1. Baixe a versão correspondente no [pacote de lançamento](https://dl.caellab.com/file/nomen/) e extraia-a no diretório do site
1. Aponte o Web Root para `public/`
1. Acesse o site e conclua o assistente de instalação

Também é possível instalar pela linha de comando: `php bin/nomen install`.

Ao concluir a instalação e após cada atualização, o nome do host, a versão e o tipo de evento (instalação / atualização) são enviados uma vez para nomenid.org; sites instalados em uma máquina local ou em uma rede privada não enviam. Se preferir não enviar, defina `enabled` como `false` em `config/report.php` — antes de instalar ou antes de atualizar, tanto faz.

O Nginx precisa de uma regra de reescrita; o ambiente do servidor, as tarefas agendadas e as atualizações estão em [Implantação](#implantacao) abaixo. Os demais detalhes estão em [INSTALL.nomen](INSTALL.nomen).

## Recursos

**Contas**

- Um nome de usuário pode ser vinculado a até 5 endereços de e-mail, um deles definido como preferencial
- Seis métodos de login: senha, código por e-mail, chave temporária, Passkey (WebAuthn), login por terceiros e login por QR code
- O login por terceiros suporta GitHub, Google, Microsoft e CaelLabID, além de qualquer provedor OAuth 2.0 padrão
- A sessão de login dura 30 dias por padrão, renovada a cada uso, até no máximo 90 dias. Com "Este é um dispositivo público" marcado, ela vale apenas para a sessão do navegador
- Dá para ver os dispositivos ativos e encerrar uma sessão individual
- Avatar, idioma, preferência de skin, gerenciamento de e-mails, alteração de senha e exclusão de conta

**Segurança**

- Login sem senha com Passkey; a autenticação de dois fatores pode usar TOTP, código por e-mail, senha da conta ou login de terceiros habilitado; códigos de recuperação sempre disponíveis
- Os métodos de login e de autenticação de dois fatores podem ser ativados e desativados um a um no painel; também dá para definir um método de login padrão para o site, e plugins podem registrar novos métodos
- Quando as credenciais são esquecidas, há um fluxo de solicitação: o usuário envia, o administrador analisa e, se aprovada, é enviado um link de recuperação de uso único
- CAPTCHA aritmética, limitação de taxa no login e nas APIs, cabeçalhos de segurança como CSP

**Identidade e APIs para o exterior**

- Fluxo de código de autorização OAuth 2.0, com PKCE restrito a S256
- OpenID Connect: `/oidc/jwks.json`, id\_token com nonce
- `/api/userinfo` retorna `sub`, nome de usuário, apelido, avatar e e-mail conforme o scope
- Desenvolvedores podem criar seus próprios aplicativos na plataforma aberta e configurar o endereço de callback e os scopes
- API do site somente leitura: `/nomen-api`
- Bot keys (opcional): emite chaves restritas para scripts, CI e sites conectados, autorizadas por plataforma e scope, com lista de permissões de sites e validade configuráveis; podem ser revogadas a qualquer momento

**Família e proteção de menores (opcional)**

- Mecanismo de consentimento dos pais, que exige o e-mail deles
- Os pais podem redefinir a senha da criança e bloquear a conta temporariamente, mas não veem os outros dados pessoais dela
- As regras locais de idade de consentimento são aplicadas conforme o país ou a região escolhidos no registro

**Documentação e busca**

- Páginas de documentação integradas: o conteúdo pode ser escrito em Markdown ou NomenCode; há sumário, árvore de páginas na barra lateral e navegação anterior/próxima; cada alteração guarda um snapshot, com comparação linha a linha. Documentos podem ser importados e o sitemap é gerado automaticamente
- A busca interna consulta o banco de dados por padrão, mas também pode usar Meilisearch, OpenSearch ou Elasticsearch
- Notificações internas

**Administração e operações**

- Painel de administração em página única com Vue: usuários, aplicativos, pontos de integração, solicitações de recuperação, permissões, logs, terminal, configurações do site e páginas de plugins
- As permissões do painel são atribuídas por grupo: na página "Permissões", configure as capacidades de cada grupo e, nos detalhes do usuário, marque os grupos; menus e APIs passam a valer juntos
- Instalar atualizações, executar tarefas agendadas, limpar logs, excluir qualquer conta e abrir o terminal não podem ser concedidos pelo curinga `*` — é preciso marcá-los separadamente para cada grupo; o grupo `superadmin` tem todos, e o administrador criado na instalação está nele
- Administradores com permissão de terminal digitam `sudo` na página "Terminal" do painel para entrar no Nomen Sudo Mode: abra o link de verificação — Passkey, TOTP, código por e-mail ou senha, tanto faz. No servidor, `php bin/nomen sudo` entra no mesmo conjunto de comandos
- O painel pode criar contas e redefinir senhas diretamente, além de desativar a autenticação de dois fatores de uma conta; contas criadas por você com menos de 3 dias podem ser excluídas, e as demais são excluídas no Nomen Sudo Mode
- O log de atividades é dividido em quatro níveis de gravidade; dá para filtrar por nível, tipo, executor e alvo, ver a comparação dos campos antes e depois e exportar CSV
- Verificação de saúde do site: PHP e extensões, banco de dados, permissões de diretório, cron, e-mail, cache, atualizações, disco etc.; plugins podem adicionar itens de verificação
- Os cartões de atividade / notícias da página de visão geral podem ser reordenados para cima e para baixo, e a ordem é salva por administrador
- As tarefas agendadas precisam apenas de uma entrada de cron. Não configurar cron não afeta o uso — as tarefas apenas não rodam no horário
- Atualização automática no painel: ativada por padrão e instala apenas versões de patch; antes da atualização, o banco de dados e os arquivos são copiados, em caso de falha há rollback automático, e os pacotes oficiais passam por verificação de assinatura
- O cache suporta Redis, arquivos e banco de dados; se o Redis ficar inacessível, há degradação automática
- Título, botões e modelos da página inicial podem ser editados no painel; também dá para designar qualquer página interna como página inicial

**Interface e extensões**

- 25 idiomas de interface; o idioma padrão e a permissão para os usuários trocarem são decididos pelo administrador do site
- As skins são substituíveis — o pacote traz duas e você pode escrever as suas; os usuários escolhem qual usar nas configurações
- As funcionalidades são estendidas por meio de plugins
- Nome do site, ícone, copyright, rodapé e links legais são todos configuráveis

Algumas funcionalidades ficam desativadas por padrão; você pode escolhê-las na instalação ou alterar `config/installed.php` depois.

---

## Implantação

### Ambiente

| Componente | Requisito |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Banco de dados | MySQL 8+, MariaDB 10.6+ ou SQLite 3.35+ — escolha um |
| Composer | Necessário apenas ao implantar a partir do código-fonte; o pacote de lançamento já inclui `vendor/` |
| Redis | Opcional, para limitação de taxa, cache e encerramento de sessões em outros dispositivos |
| Node.js | 20.19+ ou 22.12+, necessário apenas ao trabalhar no front-end |

### Nginx

É necessário adicionar uma regra de reescrita de URL:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Sem essa regra, normalmente só a página inicial abre. Se o servidor não puder fazer reescrita, você pode desativar as "URLs curtas" no assistente de instalação e usar endereços no formato `index.php?page=…`.

Preparação do banco de dados, permissões de diretório, e-mail, GeoIP e solução de problemas estão em [INSTALL.nomen](INSTALL.nomen).

### Tarefas agendadas

Sem cron também funciona, mas a pré-geração do sitemap do Pages, as tarefas agendadas dos plugins e a verificação de atualizações automáticas dependem dele. Basta uma linha:

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

No painel BaoTa, adicione-a em "Tarefas planejadas → Shell script" e escolha o período de 1 minuto.

Sem cron, o sitemap é calculado na hora da solicitação, e as tarefas dos plugins podem ser executadas manualmente no painel.

### Atualização

Desde a 1.9.1, é recomendado instalar pacotes locais com `bin/nomen deploy`: ele faz uma prévia primeiro e, após a confirmação, cria o backup automaticamente, ignora os arquivos privados do site e executa as migrações.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

A substituição manual também funciona — lembre-se de preservar estes itens:

- `config/installed.php`
- `.env`
- `data/`
- O diretório de uploads

Para implantação via Git, basta `git pull`. Depois de atualizar o código, execute:

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

A implantação a partir do código-fonte exige ainda `composer install --no-dev` uma vez. O `upgrade` executa as migrações de banco de dados do núcleo e dos plugins; os requisitos de backup antes da atualização estão na [documentação de atualização](INSTALL.nomen#atualizacao).

Em sites com atualização automática ativada, o painel conclui esses passos sozinho.

### Suporte a versões

Desde a 1.20, cada versão secundária (x.y) tem um ciclo de suporte fixo, contado a partir do dia do lançamento da x.y.0:

| Fase | O que recebe | Duração |
| --- | --- | --- |
| Suporte de funcionalidades | Correções, pequenas funcionalidades, correções de segurança | 1 mês |
| Suporte de segurança | Apenas correções de segurança | Até 6 meses após o lançamento |

As datas são fixadas no lançamento e só podem ser adiadas, nunca antecipadas. Sai aproximadamente uma versão secundária por mês.

O suporte de funcionalidades da 1.11 à 1.17 já terminou; o suporte de segurança dura até 6 meses após cada lançamento. Versões anteriores à 1.11 estão totalmente sem suporte. As datas de cada linha estão em [ciclo de suporte de versões](docs/ops/version-lifecycle.nomen).

Ficar numa versão sem suporte significa não receber correções de segurança. O item "Suporte do Nomen" em "Saúde do site" no painel mostra o status da versão atual.

---

## Operação

`bin/nomen` é a entrada de linha de comando e não depende do ambiente Web. A referência completa está em [docs/cli.nomen](docs/cli.nomen); abaixo estão os comandos mais usados:

| Comando | Função |
| --- | --- |
| `install` | Instalação interativa: cria o banco, importa as tabelas, cria o administrador e escreve `config/installed.php` |
| `upgrade` | Execute após substituir os arquivos por uma nova versão: migrações do núcleo + migrações dos plugins |
| `plugins enable <插件>` | Ativa o plugin: executa as migrações, chama o callback de instalação e escreve `config/plugins.php` |
| `deploy <包.zip> [--dry-run]` | Instala um pacote de lançamento local: prévia, backup, ignora arquivos privados do site, executa migrações |
| `doctor` | Autoverificação: extensões, diretórios graváveis, configuração, conexão com o banco, migrações pendentes |
| `backup [目录]` | Faz backup do banco de dados; por padrão, em `data/backups/` |
| `restore <文件>` | Restaura a partir do backup; antes, o banco atual é copiado mais uma vez |
| `user:passwd <账号>` | Altera a senha diretamente e, de quebra, revoga os tokens do usuário |
| `auth:reset` | Quando todos os métodos de login estão desativados e você não consegue entrar no painel, use-o para restaurar o padrão |
| `sudo [--as <账号>]` | Entra no terminal de linha de comando do Nomen Sudo Mode; usa o mesmo conjunto de comandos do terminal do painel |
| `schedule run` / `schedule list` | Executa as tarefas vencidas / lista as tarefas e os próximos horários de execução |
| `hooks [事件]` | Mostra quem assina os hooks e quais hooks um plugin declara |
| `update status` / `check` / `run` / `reset` | Atualizações automáticas: ver o status, procurar novas versões, instalar agora, limpar registros de falha |

Há também `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list` etc. — veja a documentação de linha de comando.

Exporte o banco de dados com `php bin/nomen backup`; para os arquivos, basta copiar o diretório do site — cache e arquivos temporários podem ser excluídos; o procedimento completo está em [backup e restauração](docs/integrate/backup-restore.nomen).

A verificação de saúde está na página "Saúde do site" do painel e também pode ser solicitada em `GET /api/admin/site-health`. A localização dos logs e os endereços dos probes estão em [operação diária](docs/ops/maintenance.nomen) e [logs e monitoramento](docs/ops/logs.nomen).

---

## Desenvolvimento e extensões

Para adicionar funcionalidades, escreva um plugin; para mudar a interface, escreva uma skin — nenhum dos dois exige tocar no código do núcleo.

### Plugins

Os plugins ficam em `plugins/<slug>/` e são descritos por `plugin.json`. Depois de colocar o diretório no lugar, execute `php bin/nomen plugins enable <slug>`: ele executa as migrações, chama o callback de instalação e escreve em `config/plugins.php`; `plugins list`, `plugins disable` e `plugins uninstall` funcionam da mesma forma.

Os plugins se integram ao núcleo por meio de hooks; o manifesto pode declarar permissões, configurações, recursos estáticos, tarefas agendadas e callbacks de ciclo de vida; `php bin/nomen hooks` mostra as assinaturas atuais.

O pacote de lançamento traz sete:

| Plugin | Marcado por padrão na instalação | Uso |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Sim | Documentação interna |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Sim | Plataforma aberta para desenvolvedores |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Sim | Login por QR code: use a conta já conectada no celular para escanear o QR code do computador |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Sim, exceto na instalação por linha de comando | Gera localmente o QR code da autenticação de dois fatores |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | Não | Consulta o país e o local pelo IP (exige instalar o geoip2 e um mmdb você mesmo) |
| [`search`](https://github.com/NomenID/plugin-search) | Não | Busca interna |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | Não | Vincula identificadores e faz login por código enviado por uma API HTTP |

Há ainda três que não acompanham o pacote — instale você mesmo se precisar: `attribution` (registra a origem do registro), `quick-central-login` (login sem confirmação para aplicativos próprios) e `site-notice` (faixa de aviso nas páginas de login / registro).

Documentação de desenvolvimento: [desenvolvimento de plugins](docs/plugin-dev/index.nomen)

### Skins

As skins ficam em `skins/<slug>/` e são descritas por `skin.json`; elas podem substituir qualquer template, então toda a aparência do sistema de contas pode mudar. As skins oficiais têm lançamentos próprios; o pacote de lançamento traz duas:

| Skin | Descrição |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Skin padrão (inclusa no pacote) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Inclusa no pacote; dá para escolher nas configurações logo após instalar; claro / escuro segue o sistema, com fundo estrelado |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Skin leve (exige instalação manual) |

Documentação de desenvolvimento: [desenvolvimento de skins](docs/skin-dev/index.nomen)

### Front-end e testes

O front-end usa Vue 3 + Vite; o código-fonte fica em `frontend/` e o resultado do build vai para `public/assets/dist/`. Se você implantar a partir do pacote de lançamento, não precisa compilar você mesmo.

```bash
cd frontend
npm install
npm run build
```

Os testes não exigem instalar dependências do Composer e cobrem a lógica central de TOTP, UNID, códigos de verificação, OIDC etc.:

```bash
php tests/run.php
```

### Estrutura de diretórios

| Caminho | Conteúdo |
| --- | --- |
| `src/` | Classes centrais: rotas, sessões, banco de dados, e-mail, i18n, cache, log de atividades |
| `controllers/` `templates/` | Tratamento de solicitações e templates PHP |
| `frontend/` | Código-fonte do front-end Vue + Vite |
| `public/` | Diretório raiz da Web |
| `bin/nomen` | Ferramenta de linha de comando |
| `database/` | Esquemas de tabelas, migrações, dados de semente |
| `config/` | Configurações do aplicativo, marca, e-mail, plataforma aberta etc. |
| `locales/` | As mensagens em 25 idiomas do núcleo (as de plugins e skins ficam nos respectivos `i18n/`) |
| `plugins/` `skins/` | Plugins e skins |
| `docs/` | Documentação do pacote |
| `tests/` | Testes |
| `code-scripts/` | Scripts de build e geração de documentação (não vão no pacote de lançamento) |
| `scripts/` | Scripts de fundo: fila de e-mails de notificação, preenchimento retroativo do índice de sessões |

---

## Documentação

- [Documentação interna](https://nomenid.org/w): instalação, configuração, desenvolvimento de extensões e operação
- [docs/README.nomen](docs/README.nomen): índice e ordem de leitura da documentação do pacote
- [INSTALL.nomen](INSTALL.nomen): instalação, implantação e atualizações
- [Bot keys](docs/ops/bot-keys.nomen): emissão de chaves restritas para scripts e sites externos
- O [registro de alterações](https://nomenid.org/w/changelog) e o [GitHub Releases](https://github.com/NomenID/Nomen/releases): o que mudou em cada versão e onde baixar
- [SECURITY.nomen](SECURITY.nomen): reporte de vulnerabilidades de segurança

Os arquivos-fonte da documentação são escritos em NomenCode (`README.nomen` e `docs/**/*.nomen`); os `.md` do repositório são gerados por `php code-scripts/docs-build.php`.

## Feedback e participação

Problemas, sugestões e correções na documentação podem ser enviados diretamente como Issue, ou você pode entrar em contato conosco por [esta página](https://caellab.org/who-we-are/contact/).

Se for um problema de segurança, leia primeiro [SECURITY.nomen](SECURITY.nomen) e não divulgue publicamente.

---

## Licença

| Escopo | Licença |
| --- | --- |
| Código, templates, configuração e mensagens de idioma (repositório central e pacotes de lançamento) | [GPL-3.0-only](LICENSE) |
| Documentação e textos de ajuda (`docs/`, `README.md`, `INSTALL.md` etc.) | [CZS v1](LICENSES/CZS-v1.txt) |
| Conteúdo das páginas do site oficial [nomenid.org](https://nomenid.org/) (salvo indicação em contrário) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

O software usa GPL-3.0-only — apenas a versão 3, sem a cláusula "ou qualquer versão posterior". A documentação e os textos de ajuda usam a CaelLab Zero Subject License, Version 1 (CZS v1); a documentação interna do site oficial (`/w`) também é licenciada por ela.

Código, plugins, skins, documentação e mensagens de idioma são trabalho conjunto do NomenID Team e de outros colaboradores. A linha de copyright indica o detentor dos direitos, não a lista completa de autores.

### Sobre o NOTICE

[NOTICE](NOTICE) não é uma licença e não impõe condições — são apenas algumas recomendações:

- Mantenha os avisos de copyright, as declarações de licença e a atribuição de autoria. Ao distribuir, o GPLv3 já exige isso; na implantação própria, é apenas uma recomendação.
- Mantenha a página de versão `/special/version`: ela lista a atribuição do programa, do PHP, do banco de dados, das bibliotecas de dependência, dos plugins e das skins. As licenças de plugins e skins podem exigir a exibição de avisos — confira isso você mesmo.
- Um Nomen não modificado pode continuar se chamando Nomen; para forks que alteram o código, é recomendável escolher outro nome. O nome e o logotipo não estão cobertos pela concessão do GPLv3 — isto é um pedido, não uma licença de marca.
- Ao distribuir, todas as exigências do GPLv3 voltam a valer: fornecer o código-fonte, manter os avisos de copyright e de licença e indicar as modificações. Renomear não é distribuir e não isenta dessas obrigações.

O aviso "Powered by Nomen" nas páginas pode ser desativado em `config/brand.php` — fica a seu critério.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
