# Referência de configuração

Uma página para cada arquivo de configuração. A prioridade de leitura da configuração é **`.env` → `config/installed.php` → os valores literais no arquivo**; o «valor padrão» na tabela refere-se a esse último nível; se a coluna «Variável de ambiente» tem um valor, significa que `.env` pode sobrescrevê-lo.

| Arquivo | Itens |
|---|---|
| [activity.php](activity.md) | 3 |
| [app.php](app.md) | 59 |
| [assets.php](assets.md) | 2 |
| [autoupdate.php](autoupdate.md) | 25 |
| [brand.php](brand.md) | 18 |
| [consent-age.php](consent-age.md) | 46 |
| [csp.php](csp.md) | 2 |
| [email-policy.php](email-policy.md) | 11 |
| [email.php](email.md) | 7 |
| [identity-providers.php](identity-providers.md) | 56 |
| [nomencode.php](nomencode.md) | 9 |
| [passwords.php](passwords.md) | 3 |
| [permissions.php](permissions.md) | 17 |
| [plugins.php](plugins.md) | 1 |
| [profile.php](profile.md) | 2 |
| [recovery.php](recovery.md) | 3 |
| [report.php](report.md) | 1 |
| [skins.php](skins.md) | 2 |
| [sudo.php](sudo.md) | 4 |
| [time.php](time.md) | 4 |

Os arquivos do tipo dados (`countries.php` / `genders.php` / `consent-age-sources.php`) são constantes de lista, não itens ajustáveis — veja diretamente em `config/`; `home-nomenid.php` é só para o site oficial e não entra nos pacotes de publicação.
