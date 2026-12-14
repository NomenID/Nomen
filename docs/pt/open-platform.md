<h1>Plataforma aberta</h1>

Uma entrada de autoatendimento para aplicativos de terceiros: desenvolvedores se registram, criam aplicativos OAuth, alteram o endereço de callback e os escopos. **Aplicativos podem ser criados no painel mesmo sem instalá-lo**;  o `OAuthClients` do núcleo não depende de plugins.

## Onde ativa

`config/plugins/open-platform.json`:

```json
{"base_path": "/open"}
```

Alterável na página «Ponto de acesso» do painel. Endereço padrão `/open`.

## O que os desenvolvedores podem fazer

| Endereço | Função |
| --- | --- |
| `/open` | Página inicial do portal |
| `/open/dashboard` | Meus aplicativos |
| `/open/apps/create` | Criar aplicativo |
| `/open/apps/{clientId}` | Detalhes, alterar configuração, redefinir secret, excluir |
| `/open/settings` | Perfil de desenvolvedor |

Os administradores veem todos os aplicativos na página «Aplicativos» do painel e podem ativar ou desativar contas de desenvolvedores na página «Desenvolvedores».

## Depois da desativação

Os aplicativos continuam existindo e podem continuar autorizando; só que os desenvolvedores não veem mais a interface de gestão. Os fluxos de autorização e token do núcleo não são afetados em nada.

## Detalhes

Tabelas de dados, lista de rotas, armadilhas: veja [Plugin oficial / Open Platform](plugins/open-platform.nomen). Como os integradores usam esses aplicativos para obter identidade: veja [OpenID Connect](oidc.nomen).
