<h1>Atualização automática</h1>

A atualização automática vem ativada por padrão: a fonte de atualização aponta para a fonte de lançamentos oficial, o interruptor geral da administração vem ligado por padrão e, depois que o agendador da administração roda, verifica a cada 12 horas. Por padrão, só a última parte (patch) é instalada automaticamente; a segunda/primeira parte apenas avisa. `config/autoupdate.php` pertence ao próprio site; nem a atualização automática nem o pacote de atualização sobrescrevem uma versão já existente.

> ⚠️ **Com requisitos especiais, desligue a atualização automática primeiro.** Por exemplo, se o site tiver diretórios personalizados, banco de dados fora do padrão, diretórios de upload adicionais ou requisitos especiais de backup: primeiro desligue o interruptor geral na administração, ajuste `config/autoupdate.php`, execute `php bin/nomen update check` para confirmar que a fonte de lançamentos é legível e só então decida se deve religar, ou mude o fluxo de atualização. Não altere a configuração enquanto a atualização automática está rodando.

## Fonte de atualização

Deixe `feed` vazio para usar a fonte de lançamentos oficial; preencha `'off'` apenas para não verificar atualização alguma:

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

Sites antigos cujo arquivo ainda contém `'feed' => ''` antes de atualizar também passam a verificar pela fonte oficial depois da atualização, sem precisar de ajuste manual.

Também é possível sobrescrever com variáveis de ambiente:

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` apenas informa a versão que este site realmente está executando. As informações oficiais de lançamento são fornecidas pelo plugin `official` no site oficial, que disponibiliza `/official-api/releases/latest` e lê o `data/releases.json` do site oficial; sites comuns não têm essa interface por padrão — basta apontar `feed` para o endereço oficial (também dá para apontar para qualquer JSON estático no mesmo formato). O site oficial precisa instalar e habilitar o plugin `official`; sites comuns não precisam. Este plugin **não é distribuído junto com o pacote de lançamento do núcleo**; a interface e o arquivo retornado são escritos à mão no `config/plugins/official.json` do próprio site oficial:

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

Ao publicar uma versão, mexa apenas em `data/releases.json`; o plugin em si não precisa ser tocado.

## Escopo permitido para atualização automática

`scope` é `patch` por padrão: **só a última parte pode mudar** (`1.7.0 → 1.7.1`).

| Valor | Instalação automática permitida |
| --- | --- |
| `patch` (padrão) | apenas `x.y.z → x.y.z+1` |
| `minor` | a segunda parte também pode (`1.7 → 1.8`) |
| `major` | a primeira parte também pode (`1.x → 2.0`) |

Mudanças na segunda/primeira parte apenas avisam por padrão, não instalam sozinhas; para liberar, altere explicitamente `scope` na configuração, ou defina a variável de ambiente `NOMEN_UPDATE_SCOPE`. É a mesma ideia do WordPress — «segurança / versões menores automáticas por padrão, versões maiores opt-in» — só que, por padrão, mais conservador.

## Prioridade

A fonte de lançamentos dá a cada lançamento um `priority`:

| Prioridade | Significado | Comportamento |
| --- | --- | --- |
| `security` | Correção de segurança | Ignora a janela de manutenção, instala na hora |
| `critical` | Problema grave | Ignora a janela de manutenção, instala na hora |
| `normal` (padrão) | Correção rotineira | Instala dentro da janela de manutenção |
| `feature` | Atualização de funcionalidades | Por padrão, só avisa; só instala sozinho se `min_priority` for `feature` |

`min_priority` é `normal` por padrão, então `feature` não instala sozinho.

## Plano próprio de cada site

Tudo fica em `config/autoupdate.php`:

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

Com `window` vazio, nenhum dos dois modos restringe o horário de instalação (por padrão, pode instalar a qualquer momento). `window_mode` é `allow` por padrão; para usar ao contrário, escreva `deny` — por exemplo, `window => '09:00-18:00', window_mode => 'deny'` significa não instalar no horário de trabalho.

Os horários são calculados conforme o fuso horário do PHP (`date_default_timezone_get()`). `security` / `critical` não estão sujeitos à janela.

O agendador chama `update.check` uma vez por hora e decide se desta vez vale realmente consultar; sem cron configurado, nada roda sozinho e a administração avisa.

## Backup: se o backup falhar, não atualiza

Antes de atualizar, são feitas duas cópias de backup; se qualquer uma falhar, o processo é interrompido na hora, sem tocar nos arquivos do site:

- **Banco de dados**: usa a lógica de `php bin/nomen backup` (`VACUUM INTO` para SQLite, `mysqldump` para MySQL); o arquivo cai em `data/backups/` com permissão `0600`. Um timeout (300 segundos por padrão) também interrompe.
- **Arquivos**: `data/updates/backup-<旧版本>-<时间>.zip`, contendo no mínimo:
  - os arquivos do programa que serão sobrescritos / removidos;
  - todo o `config/` (incluindo `installed.php`, `plugins.php`, `skins.php`, `autoupdate.php`);
  - `.env`, `public/.user.ini`, `public/assets/brand/`;
  - `plugins/`, `skins/`, `templates/`;
  - avatares / documentos comprobatórios / ícones de desenvolvedor (pode desligar em `backup.uploads`);
  - `data/oidc-key.json`, `data/build.json` e outros.
- O pacote de backup é reaberto para conferência de integridade: número de entradas e lista de arquivos precisam bater; se o tamanho passar de `backup.max_mb` (512 MB por padrão), interrompe, para não encher o disco.
- Arquivos extras próprios do site entram com `backup.extra` e saem com `backup.exclude`.

### Protegendo os arquivos próprios do site: `protect`

A atualização só conhece dois tipos de arquivo: **arquivos do programa** acompanham a versão, e **arquivos privados do site** nunca são tocados. Estes últimos são definidos em `src/PackageRules.php` e incluem `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, o diretório de upload e `public/.user.ini`. A atualização automática e o `bin/nomen deploy` usam exatamente a mesma regra.

Fora isso, se você colocou no site coisas que o programa não conhece — um template de página inicial personalizado `config/home-<slug>.php`, dependências PHP instaladas à mão, páginas estáticas escritas por você — **escreva-as em `protect` dentro de `config/autoupdate.php`**:

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Apontar para um diretório protege a subárvore inteira. Os caminhos em `protect` não são sobrescritos nem removidos na atualização.

`vendor/`, `composer.json`, `composer.lock`, os demais arquivos sob `config/` e `public/assets/brand/` são «se já existe, conserva» — só o que falta é reposto; por isso, dependências instaladas à mão não sumem por causa de uma atualização. O único que segue a nova versão é `config/app.php` (é por ele que o número da versão e as novas chaves de configuração são distribuídos).

**Essas regras são para a lógica de instalação de pacotes.** Se você contornar o `bin/nomen deploy` e usar `rsync --delete`, ele não conhece `protect` e os arquivos privados do site são removidos do mesmo jeito. Ou use `bin/nomen deploy`, ou gere os argumentos do rsync com `php bin/nomen deploy:exclude`.

**O rollback restaura apenas arquivos do programa.** As migrações de banco são incrementais e não voltam sozinhas; se uma migração falhar, recupere a partir do backup do banco feito antes da atualização em `data/backups/`. Os backups podem conter hashes de senha e chaves: não os coloque na web root nem os repasse adiante. Os backups do banco não são limpos sozinhos; limpe `data/backups/` manualmente de tempos em tempos.

## O que uma atualização faz

1. Lê `config/autoupdate.php` e a fonte de lançamentos; compara versão, escopo e prioridade.
1. Busca uma política de atualização (`policy_url`, o site oficial por padrão) para confirmar se esta versão exige assinatura e em quais chaves públicas confiar.
1. Baixa o pacote de lançamento para `data/updates/` e valida o SHA-256; sem hash disponível, recusa. Se a assinatura for exigida, em seguida pega o `.sig` do mesmo diretório e verifica; não passou, para neste passo.
1. Desempacota com segurança (recusa `..`, caminhos absolutos, barras invertidas, links simbólicos e pacotes grandes demais) e confere a versão dentro do pacote.
1. Faz o backup de arquivos e exporta o banco; qualquer falha para aqui.
1. Entra no modo de manutenção, visitantes veem 503; sobrescreve arquivos, roda as migrações do núcleo e dos plugins e limpa caches.
1. Sai do modo de manutenção e consulta `/api/version` de novo para confirmar que a nova versão entrou em vigor.
1. Sucesso: escreve o manifesto da atualização, registra no log de atividades e envia e-mail de sucesso; falha: restaura os arquivos automaticamente e envia e-mail de falha.

Na sobrescrita, o que é do próprio site é pulado. A lista completa está em `src/PackageRules.php`; aqui vai só um contorno — copiar tudo de novo na documentação só criaria mais um lugar sujeito a divergir:

- **Nunca sobrescreve, nunca remove**: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, diretórios de avatares / documentos comprobatórios / ícones de desenvolvedor
- **Se já existe, conserva**: `vendor/`, `composer.json`, `composer.lock`, os demais arquivos sob `config/` exceto `app.php`, `public/assets/brand/`
- **Segue a nova versão**: `config/app.php` e os demais arquivos do programa fora do que foi listado acima

## Assinatura do pacote de lançamento

Ao lado do pacote de lançamento pode haver um `<包名>.sig` com uma assinatura Ed25519:

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

A assinatura cobre o resumo SHA-256 do pacote, não o zip inteiro. Os chaves públicas têm duas origens: a chave pública oficial embutida no núcleo e `trusted_keys` de `config/autoupdate.php` (chaves públicas de 32 bytes em `key_id => base64`).

O oficial embute duas: `nomen-2026` (principal, impressão digital `9e806c401ddbb82a`) e `nomen-2027` (reserva, impressão digital `a03b4a1b6818728c`); a impressão digital são os 16 primeiros caracteres do SHA-256 da chave pública. A chave reserva não é usada no dia a dia; se a principal vazar, entra a próxima seção «Trocar chave / revogar».

- Sem nenhuma chave pública configurada, a verificação de assinatura é pulada e só fica uma linha no log — um fonte própria não fica travada.
- Com chaves públicas configuradas, mas sem `.sig` fornecido pela fonte de atualização (ou se não passar), esta atualização é interrompida, sem tocar nos arquivos do site.
- Para desligar de vez: defina `verify_signature` como `false` (ou a variável de ambiente `NOMEN_UPDATE_VERIFY_SIGNATURE=0`). Depois disso, só resta o SHA-256 — a confiança fica toda com a fonte de atualização.
- Quais versões devem vir assinadas e quais chaves públicas valem ainda podem ser ajustadas pela «política de atualização» da próxima seção (a política também é assinada; o que não dá para mudar, não muda).

Quem publica assina de dois jeitos:

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

Quando `build-dist.php` não recebe `NOMEN_SIGNING_KEY`, ele avisa «não assinado» e segue empacotando; um pacote assim, uma vez publicado, faz sites com chaves configuradas recusarem a atualização.

A chave privada vem do arquivo apontado por `NOMEN_SIGNING_KEY` (chave privada de 64 bytes em base64); não a coloque no repositório nem no CI. Para gerar um par novo:

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

A chave pública vai para `trusted_keys` (ou embutida no núcleo), e a privada fica no arquivo apontado por `NOMEN_SIGNING_KEY`.

## Política de atualização: exigir assinatura ou não, confiar em quais chaves

Algumas coisas não deveriam esperar o usuário atualizar para mudar: uma versão pode querer ser relaxada para «não exige assinatura», ou uma chave privada vazou e precisa ser desativada na hora. Por isso, antes de atualizar, busca-se uma política bem pequena e **também assinada**:

```
GET https://nomenid.org/api/update-policy
```

O que volta é justamente esse arquivo assinado, com `Cache-Control: public, max-age=1800` e ETag; se o site nunca assinou uma política, retorna 404 e o cliente segue o padrão local. Para trocar de endereço, mude `policy_url` em `config/autoupdate.php` (vazio ou `off` = não busca).

### O que tem na política

`php bin/nomen policy:sign` lê `data/update-policy.source.json` e escreve `data/update-policy.json`:

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| Campo | Função |
| --- | --- |
| `signed_from` | Esta versão e as posteriores precisam vir com `.sig`; versões antigas mais baixas não são cobradas |
| `unsigned` | Exceção: versões explicitamente liberadas sem assinatura (por exemplo, uma snapshot que não deu tempo de assinar) |
| `revoked_keys` | `key_id`s revogados; pacotes e políticas assinados por eles não são mais aceitos |
| `add_keys` | Chaves públicas novas `key_id => base64`; dá para adicionar sem lançar versão nova |
| `expires_at` | Data de validade; sem ela, vale um ano por padrão; depois de expirar, decide pelo padrão local |

A assinatura cobre o `payload` (um JSON canônico em base64), envolto em `{"payload": "...", "sig": {...}}`. Na verificação, entram apenas **chaves embutidas + `trusted_keys`**, não as chaves que a própria política adicionou — confiança não se concede a si mesma.

### Como o site usa

- Buscou, verificou e não expirou: decide por `signed_from` / `unsigned` se esta versão precisa de assinatura; chaves entram e saem por `add_keys` / `revoked_keys`.
- Não buscou, não verificou ou expirou: volta ao padrão local (com chaves configuradas, exige assinatura) e deixa uma linha no log. **Não é porque a interface caiu que a verificação vai ser desligada.**
- Cache local por 6 horas (`data/updates/policy.json`); não conecta no site oficial a cada verificação.

### Trocar chave / revogar

1. Gere uma chave nova (veja a seção anterior), escreva a chave pública nova em `add_keys` e assine uma política nova com **a chave antiga ainda não revogada**.
1. Depois que o site buscar, a chave nova entra na lista de confiança; o próximo pacote pode ser assinado com ela.
1. Se a chave antiga vazar, assine outra com a chave nova e ponha o `key_id` antigo em `revoked_keys`. Pacotes e políticas assinados pela chave antiga deixam de valer.

A ordem não pode ser invertida: primeiro adicionar a chave nova, depois publicar pacotes assinados com ela e, por último, revogar a antiga. Invertida, sites ainda na política antiga não passariam na verificação dos pacotes novos.

### Fonte própria

Um espelho próprio que usa pacotes oficiais verifica com a chave embutida, sem mudar nada. Se você empacota e publica tudo por conta própria, há dois caminhos:

- Assinar sua própria política: `policy_url` aponta para o seu site, `trusted_keys` recebe suas chaves públicas, assina com `php bin/nomen policy:sign`;
- Ou simplesmente não buscar: `policy_url` como `off`, de volta ao julgamento local «tem chave, exige assinatura».

## Log e estado

Tudo em `data/updates/`:

| Arquivo | Conteúdo |
| --- | --- |
| `state.json` | Última verificação, versão aguardando instalação, registros de falha, avisos de fim de suporte, últimos 10 resultados |
| `update.log` | Log de uma linha JSON por passo; acima de 2 MB, rotaciona para `.1` |
| `manifest.json` | Quais arquivos a última atualização automática instalou (a próxima usa isso para limpar os antigos) |
| `backup-*.zip` | Backups de arquivos; por padrão, guarda os últimos 5 |
| `update.lock` | Só um processo de atualização por vez |

Na administração, «Configurações → Update log» é um cartão à parte: filtra por ERROR / WARNING / INFO (com contagens nas etiquetas), busca por palavra-chave (procura ao mesmo tempo no nome do passo e no conteúdo), 100 por página, mais novas primeiro; «Download» entrega o `update.log` original (incluindo o `.1` rotacionado) — quando os filtros da página não dão conta, é só grep nele. Enquanto uma atualização roda, o painel se atualiza sozinho; se o log fica dois minutos sem nada novo, ele para, sem ficar girando à toa.

No CLI, `php bin/nomen update status` mostra as últimas 10.

## Aviso de fim de suporte

A fonte de lançamentos pode trazer `min_supported` (piso global), `support` (por ramo) e `active_until` / `security_until` (datas-limite do suporte de funcionalidades e de segurança). Se a versão atual está abaixo de `min_supported`, ou o ramo em que ela está chegou ao `eol`, tanto o cartão de configurações quanto a «Site Health» avisam. Um ramo em período de suporte de segurança aparece amarelo no item «Suporte do Nomen» da «Site Health», com a data-limite; o período de suporte de funcionalidades é verde; quando a fonte de atualização está inacessível, a versão é própria ou o administrador desligou a fonte, exibe «Não é possível determinar», sem marcar vermelho.

Um ramo com suporte encerrado não é jogado direto na versão mais nova:

- Se o ramo atual ainda tem versão mais alta (geralmente o último patch) → instale essa primeiro; só na verificação seguinte, depois de instalada, é que aparece a sugestão de trocar de ramo.
- Upgrade entre ramos **nunca instala sozinho**; a administração mostra um caminho sugerido, como `1.7.3 → 1.8.5`, e o administrador clica em «Update now» ou roda `php bin/nomen update run`.

## Falhas e novas tentativas

- **Falha de download, hash errado, falha ao desempacotar, disco cheio**: falha instantânea — o primeiro e-mail não sai, tenta de novo sozinho depois de uma hora; só depois de duas falhas seguidas é que sai e-mail de falha.
- **Falha de backup / backup grande demais / falha ao exportar o banco**: interrompe na hora, não toca nos arquivos.
- **Falha ao sobrescrever, falha de migração, ou a reconferência descobre que o site não subiu**: restaura automaticamente a partir do backup e envia e-mail de falha.
- **Se até o rollback falhar**: envia e-mail urgente, a administração guarda o registro de falha e pausa a nova tentativa automática da mesma versão.
- Depois de resolvido, dá para clicar em «Limpar registros de falha» na administração, ou rodar `php bin/nomen update reset`.

## Operação manual

Quando «Configurações → Automatic updates» da administração encontra uma versão nova, mostra «Update now to x.y.z». Clicar só **coloca na fila**: o agendador executa no minuto seguinte (tarefa do núcleo `update.manual`) e a página faz polling do progresso. A instalação manual do administrador ignora o interruptor automático, `scope`, `min_priority` e a janela de manutenção, mas ainda passa pelo preflight, pelos backups de arquivos / banco e pela memória de falhas; a versão que falhou da última vez precisa primeiro de «Limpar registros de falha». Um pedido enfileirado que o agendador não pega em 10 minutos é descartado.

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP sem CA / servidor não alcança a fonte de atualização

Alguns ambientes PHP não têm certificado CA instalado, e o próprio servidor falha ao pedir à fonte de lançamentos (`update.log` registra `更新源不可达`). «Check in the browser» em «Configurações → Automatic updates» da administração deixa o navegador ler a fonte de atualização direto: só manda um GET e mostra o número da versão na página. **O resultado fica apenas na memória da página: nada é escrito de volta no site, e «Update now» não é habilitado** — instalar ainda exige que o servidor alcance a fonte de atualização. Para resolver na raiz, conserte o CA do PHP: atualize os `ca-certificates` do sistema, ou configure `openssl.cafile` / `curl.cainfo` no `php.ini`.

A fonte de lançamentos (o plugin `official` do site oficial) responde a esse GET com `Access-Control-Allow-Origin: *`; fontes de atualização de terceiros também precisam liberar cross-origin para o navegador conseguir ler.

## Formato da fonte de lançamentos

Os dois formatos são reconhecidos; o cliente olha se `support` existe para escolher qual conjunto de regras usar.

**Única** (formato antigo, só uma «última versão»):

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**Listada por ramo** (para manter vários ramos ao mesmo tempo):

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` tem só três valores: `active` (lançamentos normais), `maintenance` (só correções de segurança) e `eol` (suporte encerrado, pode trazer `last` apontando para a última versão). A partir da 1.18, um ramo pode conter apenas `active_until` / `security_until` (`YYYY-MM-DD`); o cliente calcula a fase pela data: passou da segurança, é `eol`; passou das funcionalidades, é `maintenance`; no próprio dia do vencimento, ainda conta como suportado. Escrever `status: eol` explicitamente pode encerrar antes; `status` só é usado quando não há datas. `until` equivale a `security_until`, deixado para clientes antigos. Ramos não listados são tratados como `eol`.

Como o cliente escolhe:

| Situação atual | O que instala | Instala sozinho? |
| --- | --- | --- |
| O ramo atual tem versão mais alta | A mais alta do ramo atual | Decide por `scope` (padrão: só a última parte) |
| Ramo `active` / `maintenance`, sem versão mais alta | Nada | — |
| Ramo `eol` ou fora de `support` | O ramo suportado de nível imediatamente superior mais próximo, com caminho de upgrade | **Não**, só avisa |
| Sem tabela `support` (formato antigo) | Versão mais alta global | Decide por `scope` |

Ao publicar, use `build-dist.php --feed=<现有 releases.json>`: ele mescla essa entrada em `releases`, preserva `support` e põe `min_supported` em cada lançamento. Passada a data, não precisa mexer no arquivo: o cliente rebaixa pela data; para encerrar um ramo antes do tempo, escreva `status: eol` à mão.

Clientes antigos (1.9.0 e anteriores) pegam só a entrada de versão mais alta ao ler a lista; o comportamento é igual ao formato único, o formato novo não os derruba.

## Dois pontos de ambiente

- **O cron pode rodar como root**: os arquivos sobrescritos voltam automaticamente ao dono de `public/index.php`, não viram do root.
- **Com o opcache sem validação de timestamps** (`opcache.validate_timestamps=0`), depois que os arquivos são atualizados o FPM continua rodando o código antigo, a reconferência vê a versão antiga e dispara o rollback. Ou ligue a validação de timestamps (recomendado), ou recarregue o PHP-FPM à mão depois da atualização.

## Solução de problemas

- **A administração avisa que a verificação de atualização está desligada**: `feed` em `config/autoupdate.php` foi definido como `'off'`, ou o endereço preenchido não é http(s). Basta voltar para o endereço oficial (ou remover a entrada `feed`).
- **Sempre «já está atualizado» mas o oficial já publicou**: confira se o feed está acessível, ou rode `update check` para ver o erro específico.
- **O servidor diz «fonte de atualização inacessível» mas o navegador abre**: falta CA no PHP; conserte o CA primeiro; temporariamente dá para ver a versão com «Check in the browser» da administração, mas ele só informa, não instala.
- **Não chega e-mail**: o status de e-mail em «Configurações» mostra se está configurado; `update.log` também tem um passo `email`.
- **Site 503 depois da atualização**: primeiro veja se `data/maintenance.json` ainda existe (uma atualização normal o apaga ao terminar; no máximo expira sozinho em 15 minutos); depois veja o log de erros do PHP e `data/updates/update.log`.
- **Quer desligar de vez**: desligue o interruptor geral na administração, ou defina `feed` como `'off'`; a versão já instalada não volta atrás.
