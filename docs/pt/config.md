<h1>Visão geral da configuração</h1>

A configuração tem três camadas, da maior para a menor prioridade:

```
.env  →  config/installed.php  →  valores literais em config/*.php
```

Arquivos como `config/app.php` leem primeiro `.env`, depois `installed.php`, e só usam os valores padrão escritos no arquivo se nenhum dos dois existir. O que a página «Configurações» do painel de administração altera vai para a tabela `site_settings` do banco de dados, com prioridade **maior** do que as três camadas acima (é uma substituição em tempo de execução).

## O que cada um dos três locais gerencia

| Local | Quem altera | Entra no git |
| --- | --- | --- |
| `.env` | operação (ops), manual | não (bloqueado por `.gitignore`) |
| `config/installed.php` | gerado pelo instalador, depois alterado manualmente | não (excluído na implantação) |
| `config/*.php` | desenvolvedores / administradores do site alteram os padrões | sim |
| `config/autoupdate.php` | o administrador configura fonte de atualizações / backups / agenda | o modelo sim; a versão alterada pelo site é mantida na atualização |
| `config/passwords.php` | algoritmo de hash de senhas / parâmetros / política de atualização | o modelo sim; a versão alterada pelo site é mantida na atualização |
| «Configurações» do painel de administração | administrador do site | no banco de dados |

**Exclua `config/installed.php` e `.env` na atualização**, senão é como reinstalar; sites que alteraram `config/autoupdate.php` também devem excluí-lo (a atualização automática não o sobrescreve por conta própria).

Arquivos de configuração opcionais (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **quando ausentes, usam os padrões internos** sem erro; `config/app.php` (incluindo a conexão com o banco) e `installed.php` continuam obrigatórios.

## Modificações locais do site: `config/NomenModification.php`

Quando não quiser escrever um plugin para uma mudança pequena, coloque o código neste arquivo. Ele é executado após o carregamento dos plugins e pode usar `Nomen\Src\Hooks::add()` e `Nomen\Src\Nav::add()` diretamente — hooks e navegação funcionam exatamente como nos plugins. As atualizações não o sobrescrevem (como em outros `config/*.php`, a versão do site é mantida).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

Os itens de navegação são registrados antes da navegação do núcleo; os que têm o mesmo nome de itens do núcleo são assumidos pelo núcleo. Para alterar o texto / a visibilidade de um item de navegação do núcleo, use o hook `nav.items`. Este arquivo é executado cedo na requisição; não coloque saídas, trabalho pesado ou lógica dependente do estado de login nele.

## Domínio externo para recursos enviados

Avatares, ícones de aplicativos e de login e anexos de recuperação de conta usam por padrão `/assets/...` deste site. Para que os navegadores carreguem esses arquivos de outro domínio, configure-o em `config/assets.php`:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` só troca o domínio e mantém o caminho `/assets/<type>/...`; `types` substitui todo o prefixo de um tipo (se não for definido, usa `base_url`). O Nomen só altera os links gerados; **os arquivos continuam neste site**: você precisa espelhar, colocar um proxy reverso ou sincronizar as pastas correspondentes em `public/assets/` para aquele domínio, incluindo novos uploads, senão darão 404. Recomenda-se HTTPS no domínio externo: o CSP padrão `img-src` só permite `https:`; um domínio http será bloqueado pelo navegador no modo enforce. Avatares que já são links `http(s)://` ficam como estão e não usam o domínio externo. Plugins podem reescrever URLs com os hooks `asset.*`; veja a referência de hooks.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 caracteres aleatórios>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<senha>
# Para SQLite use esta linha, com driver definido como sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<senha>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**Um `.env` com CRLF é aceitável** (é aparado durante a análise), mas não coloque espaços nos valores fora das aspas.

## installed.php

O que o instalador escreve, mais ou menos:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 caracteres aleatórios>',
    'secret' => '<aleatório>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

Algumas chaves fáceis de ignorar:

| Chave | Descrição |
| --- | --- |
| `app.base_url` | canonical, `redirect_uri` do OAuth e links de e-mail usam todos — **trocar de domínio exige alterá-lo aqui** |
| `app.pretty_urls` | `false` usa `index.php?page=`; ative-o quando URLs amigáveis não estiverem configuradas |
| `app.features` | os recursos opcionais `guardians` / `country`, desativados por padrão |
| `pepper` | participa do hash de senhas; **nunca o altere depois que houver usuários** |
| `redis.db` | quando vários programas compartilham um Redis, dê a cada site seu próprio banco |

## config/\*.php

A explicação detalhada de cada chave de cada arquivo tem páginas próprias em [referência de configuração](config/index.nomen). Aqui apenas como alterá-los:

```php
// config/brand.php: editar os padrões
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

Alterar os literais aqui afeta apenas o caso «nenhuma das duas primeiras camadas existe». Valores já definidos no painel de administração não são sobrescritos retroativamente.

## Configurações de administração

Administração → página «Configurações», gravada em `site_settings`:

| Chave | Descrição |
| --- | --- |
| `security.login_2fa` | política de verificação em duas etapas em todo o site |
| `cache.backend` | backend de cache |
| `api.nomen_api` | interruptor principal da API do site |
| `homepage.*` | modo da página inicial, título, botões, links |
| `login.method_*` | interruptores dos cinco métodos de login |
| `security.2fa_method_*` | interruptores dos métodos de verificação em duas etapas (`oauth_<slug>` corresponde a provedores terceiros) |

As mudanças de administração valem **imediatamente** (a próxima requisição lê o banco); sem necessidade de recarregar o PHP.

## Quando as mudanças valem

| O que mudou | Como vale |
| --- | --- |
| `.env` / `config/*.php` | próxima requisição. Com opcache ativo e verificação de carimbo de tempo desativada, recarregue o PHP-FPM |
| Configurações de administração | próxima requisição |
| Frontend `frontend/` | reconstruir (`npm run build`); nada a fazer se implantado a partir de um pacote de versão |
| Skin / plugin | próxima requisição |
| nginx | primeiro `nginx -t`, depois `reload` |

## Verificar se a configuração valeu

```bash
# A versão realmente em execução neste site
curl -s https://your-site.example/api/version

# A fonte oficial de versões (plugin official; só o site oficial tem)
curl -s https://nomenid.org/official-api/releases/latest

# A página de versão mostra nome do site, skin e idioma
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

Quando uma configuração errada impede o site de iniciar, ative `APP_DEBUG=1` temporariamente (**desligue assim que terminar a verificação**) para ver exatamente qual arquivo e linha.

## Armadilhas

- **Alterei `config/app.php` mas não valeu**: há uma chave com o mesmo nome em `.env` ou `installed.php` (prioridade maior).
- **Troquei o domínio apenas no nginx**: `base_url` intacto, então callbacks de login e links de e-mail apontam todos para o domínio antigo.
- **`config('app.pepper')` não retorna nada**: os arquivos de configuração são incluídos por inteiro com `require`; leia as chaves com `$config['pepper']`.
- **`installed.php` sobrescrito por um pacote de atualização**: é uma reinstalação — o banco não conecta e o `pepper` mudou.

## Lista de verificação

- [ ] `.env` e `installed.php` estão ambos nos backups
- [ ] `base_url` corresponde ao endereço real (https incluído)
- [ ] `APP_PEPPER` guardado em um lugar seguro
- [ ] `APP_DEBUG` desativado em produção
- [ ] Após alterações de configuração, verificado com `/api/version`
