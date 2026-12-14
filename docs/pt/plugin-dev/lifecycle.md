<h1>Ativar, desativar, desinstalar, atualizar</h1>

Colocar o diretório do plugin em `plugins/` significa apenas "instalado". Quando a lógica de instalação roda e quando a configuração é limpa é decidido pelos quatro comandos abaixo:

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` altera a matriz `enabled` em `config/plugins.php` e, antes de alterar, deixa uma cópia `config/plugins.php.bak`. Comentários e outras configurações no arquivo são preservados como estão. Editar esse arquivo manualmente também ativa o plugin, mas pula as migrações e os callbacks de ciclo de vida.

## O que enable faz

1. Verifica `requires`: a versão do Nomen, as extensões PHP e as dependências em `requires.plugins` precisam já estar ativadas.
1. Executa `plugins/<slug>/database/migrations/*.sql`.
1. Na primeira ativação, chama `lifecycle.install` do manifesto e depois chama `lifecycle.enable`.
1. Escreve o slug em `config/plugins.php`.
1. Registra a versão instalada e a hora em `config/plugins/state.json`.

Qualquer falha interrompe o processo e `enabled` não é gravado. Se a migração falhar, o erro SQL é impresso como está; corrija o SQL primeiro e tente novamente.

## O que disable faz

Chama `lifecycle.disable` e depois remove o slug de `enabled`. **Dados e configurações são mantidos**; um novo `enable` não roda `install` de novo (o número da versão ainda está em `state.json`).

## O que uninstall faz

É preciso `disable` primeiro; caso contrário, a execução é recusada. Chama `lifecycle.uninstall($purge)`. O comando **não remove o diretório do plugin**; o diretório do código você remove você mesmo (ou ele é limpo pelo processo de deploy/empacotamento):

- Por padrão, apenas o código do plugin é removido; `config/plugins/<slug>.json` e `<slug>.settings.json` são ambos mantidos.
- Somente com `--purge` esses dois arquivos de configuração do site são removidos e o registro é tirado de `state.json`.
- **Tabelas de dados nunca são removidas automaticamente.** Uma execução por engano não deve levar anos de dados embora; para limpar tabelas, escreva SQL você mesmo.

## O que upgrade faz

Compara uma a uma a versão registrada em `state.json` com `version` em `plugin.json`:

1. Só versões mais altas são processadas; downgrades e versões iguais são ignorados.
1. Executa as migrações recém-adicionadas.
1. Chama `lifecycle.upgrade($from, $to)`.
1. Atualiza `state.json` e dispara `plugin.upgraded`.

Sem slug, todos os plugins ativados são atualizados. A atualização automática do núcleo também roda as migrações dos plugins, mas não chama o callback `lifecycle.upgrade`; quando o plugin precisar mover dados entre suas próprias versões, execute um `php bin/nomen plugins upgrade` extra depois da atualização.

## Arquivo de estado

`config/plugins/state.json`:

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

Ele acompanha o site, não fica no diretório do plugin; não se perde quando o plugin é sobrescrito ou reinstalado. Apagar esse arquivo equivale a "esquecer o que foi instalado"; o próximo `enable` rodará `install` de novo.

## Ganchos de ciclo de vida

Ações como ativar/desativar também são eventos para o mundo externo; outros plugins podem agir junto:

| Gancho | Momento | Parâmetros |
| --- | --- | --- |
| `plugin.installed` | Depois da primeira ativação, depois do callback `install` | `slug, manifest` |
| `plugin.enabled` | Ativação concluída, `enabled` gravado de volta | `slug, manifest, firstTime` |
| `plugin.disabled` | Desativação concluída | `slug, manifest` |
| `plugin.uninstalled` | Depois da desinstalação | `slug, purge` |
| `plugin.upgraded` | Atualização de versão concluída | `slug, from, to, manifest` |

Atenção ao escrever callbacks: esses ganchos só são acionados na linha de comando (ou em operações em segundo plano conectadas depois); não presuma que há um usuário logado.

## Reversão

- Ativação quebrou algo: execute `php bin/nomen plugins disable <slug>`, ou restaure `plugins.php.bak` por cima.
- Migração quebrou algo: o arquivo de migração já foi registrado na tabela `plugin_migrations`; mudar o SQL não o roda de novo. Primeiro reverta manualmente a estrutura da tabela, depois apague a linha correspondente em `plugin_migrations` e execute `enable` de novo.
- Atualização quebrou algo: troque de volta para o diretório do plugin da versão antiga, mude `installed_version` em `state.json` de volta para o número da versão antiga e execute `plugins upgrade` de novo (se a versão antiga não tiver migração correspondente, será ignorada direto).
