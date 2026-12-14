<h1>Open Platform: portal do desenvolvedor</h1>

Um ponto de entrada de autoatendimento para aplicações de terceiros: registre-se como desenvolvedor, crie aplicações OAuth, veja suas aplicações, altere a URL de retorno (callback) e os scopes. Mesmo sem ativar este plugin, os administradores ainda podem criar aplicações na página «Aplicações» do painel de administração — o núcleo `OAuthClients` não depende do plugin.

## Instalação

Vem incluído no pacote e fica ativado por padrão. Se não quiser, remova-o de `enabled` — `/open` desaparece imediatamente, e as aplicações existentes continuam autorizando normalmente.

## Configuração

`config/plugins/open-platform.json`:

```json
{
    "base_path": "/open"
}
```

Pode ser alterado pela página «Pontos de acesso» do painel de administração.

## Quais endereços ele abre

| Endereço | Para quem | Para que serve |
| --- | --- | --- |
| `GET /open` | Público | Página inicial do portal, apresenta o que dá para fazer |
| `GET /open/dashboard` | Conectado | Lista das minhas aplicações |
| `GET /open/settings` | Conectado | Perfil do desenvolvedor |
| `POST /open/register` | Conectado | Registrar-se como desenvolvedor |
| `POST /open/profile` | Conectado | Alterar o perfil do desenvolvedor |
| `GET/POST /open/apps/create` | Conectado | Criar uma aplicação nova |
| `GET /open/apps/{clientId}` | Conectado | Detalhes da aplicação |
| `POST /open/apps/{clientId}/update` | Conectado | Alterar URL de retorno, scopes e nome |
| `POST /open/apps/{clientId}/reset-secret` | Conectado | Redefinir o secret (o antigo perde a validade na hora) |
| `POST /open/apps/{clientId}/delete` | Conectado | Excluir a aplicação |

Há também a página «Desenvolvedores» (`/admin/developers`) no painel de administração, onde o administrador pode ver todos os desenvolvedores e ativar ou desativar qualquer conta.

## Dados

| Tabela | O que guarda |
| --- | --- |
| `developers` | Perfis de desenvolvedor: conta proprietária, nome, ícone, hash do token de API, status |
| `oauth_clients` | A própria aplicação (tabela do núcleo); `developer_id` aponta para o desenvolvedor |

Os desenvolvedores só veem aplicações cujo `developer_id` seja deles. **Essa verificação de propriedade fica no plugin**, o núcleo não interfere.

## Divisão de tarefas com o núcleo

| Tarefa | Quem faz |
| --- | --- |
| Criar / alterar / excluir aplicações | O plugin (também pelo painel de administração) |
| Página de autorização, emitir código, trocar por token | Núcleo `OAuthController` |
| Registros de autorização do usuário | Núcleo `user_authorizations` |
| Coluna «Desenvolvedor» na lista de aplicações | O plugin adiciona via hook `admin.apps.list` |

Então, ao desativar o plugin, as aplicações continuam existindo e podem autorizar; só os desenvolvedores não veem mais a interface de administração.

## Armadilhas

- **O secret só é exibido uma vez**. Após redefinir, o secret antigo perde a validade na hora e o integrador perde a conexão — avise o usuário antes de redefinir.
- **A URL de retorno precisa coincidir byte a byte**. Depois de alterar no portal, avise o integrador para alterar também; caso contrário, `invalid_grant`.
- **Desenvolvedor ≠ administrador**. Desenvolvedores podem criar aplicações, mas não entram no painel de administração; o administrador pode alterar a configuração de qualquer aplicação.
- **Excluir uma aplicação não revoga tokens já emitidos**. Mesmo depois de excluir, os access\_token já obtidos pelos usuários continuam válidos até expirarem.

## Lista de verificação

- [ ] `base_path` não conflita com outras rotas
- [ ] A página inicial do portal abre
- [ ] Com uma conta comum, percorrer «Registrar-se como desenvolvedor → Criar aplicação → Obter o secret»
- [ ] A página de autorização da nova aplicação confirma normalmente
