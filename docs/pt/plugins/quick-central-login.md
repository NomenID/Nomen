<h1>Quick Central Login: sem confirmação para primeira parte</h1>

Requisições de autorização de apps de primeira parte (`developer_id = 1`) já emitem o código direto, sem página de confirmação; o endereço de callback leva um marcador `spicallogin`, e o integrador mostra «login rápido bem-sucedido» com base nele.

**Não acompanha o pacote de lançamento**; clone você mesmo se precisar. Este plugin é, na prática, a implementação do «login central» do CaelLabID, instalá-lo em outros sites não faz sentido.

## Instalar

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Requer núcleo **≥ 1.10.2** (`oauth.authorize.quick` existe desde 1.3.2; `oauth.authorize.quick.settings`, usado a partir do plugin 1.1.0, existe desde 1.10.2).

## O que ele faz

1. Engancha em `oauth.authorize.quick`: decide se a requisição é de um app de primeira parte + se o usuário não desligou o login rápido.
1. Se sim, retorna uma string-marcador, e o núcleo pula as caixas de permissão uma a uma:
  - App **já autorizado**: emite o código direto, o callback leva `spicallogin=<marcador>`;
  - **Ainda não autorizado**: mostra uma página intermediária (animação de visto + envio automático), o usuário volta direto depois de ver, e o callback **não leva** `spicallogin`.
1. Engancha em `oauth.authorize.quick.settings`: diz à página intermediária que a entrada para «desligar o login rápido» é `/special/quick-login`.
1. Dá ao usuário uma página de interruptor em `/special/quick-login`.

A preferência do usuário fica na tabela própria do plugin `quick_login_prefs`; **sem registro = ligado** (ligado por padrão).

## O que o usuário vê

- Ligado e app autorizado: clicar em entrar pelo app de primeira parte volta direto, a página não pisca.
- Ligado e primeira vez: vê primeiro a página intermediária com o visto, e volta ao app automaticamente após 1,2 segundo.
- Desligado: mostra a página de confirmação normalmente.
- O usuário pode mudar em `/special/quick-login`, e a página intermediária também tem a entrada.

## O que o integrador deve fazer

Ao ver `spicallogin` no callback, mostre «login rápido bem-sucedido» — porque nesse caminho **pode nem ter sido renderizada a página de autorização**, o usuário volta sem perceber, e sem aviso ele acha que não funcionou.

```php
$quick = isset($_GET['spicallogin']);
```

**Só verifique se o parâmetro existe, nunca compare o valor**: o valor é um marcador de produto (`caellab-launch-plan-sister-project-quick-login`), muda, e difere entre instâncias.

## Armadilhas

- **`developer_id = 1` é a verificação de primeira parte embutida no código**. Se o app próprio do site não for id 1, primeiro acerte o `developer_id` no painel administrativo, senão vai sempre pelo fluxo de confirmação.
- **O núcleo removeu o login rápido embutido** (desde 1.3.2). Núcleos antigos têm essa capacidade embutida; não ligue o plugin e ele ao mesmo tempo.
- **Ir para a página de confirmação é o padrão seguro**. Não instale este plugin em todos os sites só para o fluxo ficar «liso» — a premissa dele é «este app é do próprio site».
- **Depois que o usuário desliga**, `quick_login_prefs` fica com uma linha `0`; apagar essa linha equivale a religar.

## Lista de verificação

- [ ] Núcleo ≥ 1.3.2
- [ ] O `developer_id` do app de primeira parte é 1
- [ ] `/special/quick-login` abre e o interruptor salva
- [ ] Entrar pelo app de primeira parte: sem página de confirmação, o callback leva `spicallogin`
- [ ] Depois de desligar, a página de confirmação aparece
