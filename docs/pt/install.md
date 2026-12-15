<h1>Instalação</h1>

Há duas formas de instalar: o assistente web (recomendado) e a linha de comando. Depois de instalar, há algumas coisas que precisam ser feitas; pular essas etapas deixa riscos para trás.

## Requisitos do ambiente

| Item | Requisito | Comando de verificação |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Extensões | `openssl`, `mbstring`, `pdo_mysql` ou `pdo_sqlite` | `php -m` |
| Extensões opcionais | `gd`, `fileinfo`, `curl`, `redis` | O mesmo acima |
| Banco de dados | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Servidor web | nginx (Apache também serve; os exemplos usam nginx) | — |

A falta de uma extensão opcional causa **degradação** sem erro: sem `gd`, o upload de avatar vira um campo para colar um link; sem `fileinfo`, a detecção é feita pela extensão do arquivo; sem `redis`, sessões e cache voltam a usar arquivos. `php bin/nomen doctor` lista as capacidades atuais.

Argon2 também é opcional: se o PHP não foi compilado com Argon2, as senhas passam automaticamente a usar bcrypt e o log ganha uma linha `[SECURITY] 密码哈希配置已降级`. Em servidores com pouca memória, você pode ajustar `memory_cost` para 19456 (19 MiB) em `config/passwords.php` e continuar usando Argon2id.

## 1. Colocar os arquivos

```bash
cd /www/wwwroot
unzip nomen-<版本>.zip -d nomenid
```

**O web root deve apontar para `public/`, não para a raiz do projeto.** Se apontar errado, `config/` e `data/` poderão ser baixados.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Sem `try_files`, só a página inicial abre; sem `/plugin-assets/`, os estilos dos plugins somem todos; sem `/.well-known/`, o documento de descoberta OIDC dá 404.

## 2. Permissões

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

Os arquivos extraídos do pacote de lançamento costumam vir com 666; **é obrigatório mudar para 644**, senão o painel e os scripts não conseguirão alterá-los, e eles podem ser tratados como executáveis.

## 3. Executar o assistente de instalação

Abra a raiz do site no navegador; você será redirecionado (302) para `/nomen-install/`. Etapas:

1. **Verificação do ambiente**: extensões, permissões de escrita dos diretórios, versão do PHP. Corrija primeiro o que estiver marcado em vermelho.
1. **Banco de dados**: informe host, nome do banco, usuário e senha. **Use uma conta dedicada desse banco, não o root**.
1. **Informações do site**: nome do site, endereço (começando com `https://`, sem barra no final), idioma padrão e se a troca de idioma é permitida. Nesta etapa há também o interruptor de "endereços curtos" — desligue-o se o servidor não tiver reescrita (pseudo-estática) configurada.
1. **Administrador**: usuário, e-mail, senha.
1. **Extensões**: marque os plugins que deseja habilitar.
1. **E-mail**: SMTP. Pode ficar vazio; dá para preencher depois no painel.
1. **Confirmação**: revise tudo e clique em instalar.

Depois de instalar, remova ou renomeie `public/nomen-install/` (opcional, mas em sites públicos recomenda-se remover).

## 4. Obrigatório após a instalação

### 1. Definir o pepper

```env
APP_PEPPER=<64 位随机字符串>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**Depois que houver usuários, o pepper não pode mais ser alterado**: ele participa de todos os hashes de senha; se mudar, ninguém consegue entrar e não há como reverter. O instalador gera um, mas **em sites antigos migrados de outro programa é preciso conferir a configuração**. Sem ele configurado, o log de erros mostra `[SECURITY] APP_PEPPER 未配置`.

### 2. Desligar o debug

```env
APP_DEBUG=0
```

### 3. Configurar SMTP

Funciona sem configurar, só não envia e-mails (ativação de cadastro, recuperação de senha e notificações são puladas em silêncio).

### 4. Revisar tudo

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://你的站点/api/version
```

O `doctor` informa a conexão com o banco, permissões de diretório, pepper e extensões opcionais.

Plugins como GeoIP e busca exigem dependências extras (geoip2 / mmdb, mecanismo de busca externo); sem elas, funcionam mas ficam ociosos; a forma de instalar está em [Plugins oficiais](plugins/index.nomen).

## 5. Instalação por linha de comando

Se você não quiser usar o assistente web:

```bash
php bin/nomen install
```

Ele faz as mesmas perguntas de forma interativa. Serve para deploy via script; depois de instalar, vale o mesmo: as quatro coisas acima.

## 6. Atualização

Desde a 1.9.1, recomenda-se usar `bin/nomen deploy`; ele segue as mesmas regras da atualização automática: primeiro uma simulação, depois de confirmar faz backup automático, ignora arquivos privados do site e roda as migrações.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Para substituição manual:

```bash
# 1. 备份
mysqldump --single-transaction -u<用户> -p <库> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. 替换文件，排除这些
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini（被 chattr +i 锁着）
#    config/autoupdate.php（改过更新源 / 备份 / 计划的话）
#
#    plugins.php 和 skins.php 里的 enabled 列表是站点配置，不是发行包模板——
#    被包覆盖会把你启用的插件 / 皮肤重置回默认。

# 3. 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. 验证
curl -s https://你的站点/api/version
```

O site também pode usar a [atualização automática](ops/auto-update.nomen); ela primeiro faz backup do banco e dos arquivos e depois sobrescreve, migra e retorna.

Detalhes de atualização e "o que conta como mudança destrutiva" estão em [Compatibilidade e atualização](internals/compatibility.nomen).

## 7. Rodar localmente

Dá para rodar sem nginx; o servidor embutido do PHP basta:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

O `router.php` simula o `try_files` do nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// PHP 内置服务器对带扩展名的地址会把 SCRIPT_NAME 设成请求路径本身，
// 真实 nginx 下是 /index.php。不修正的话 /plugin-assets/*.css、/sitemap.xml 会 404。
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Solução de problemas

| Sintoma | Causa |
| --- | --- |
| Todas as páginas dão 404, só a inicial abre | Falta `try_files` |
| Endereços de diretório (`/w/`) dão 404 | Falta `$uri/` no `try_files` |
| Estilos dos plugins sumiram, mas as páginas abrem | No vhost há um `location ~ .*\.(js\|css)?$` interceptando antes do PHP; adicione `^~ /plugin-assets/` |
| 500 e no log aparece `[nomen] [xxxxxxxx]` | Use esse número para dar grep no log de erros |
| Fica redirecionando (302) para `/nomen-install/` | `config/installed.php` não foi gerado; a instalação não foi concluída |
| Ninguém consegue entrar | O pepper mudou, ou o banco e o `installed.php` não são do mesmo conjunto |
| Caracteres chineses viram interrogações | A conexão com o banco não usa utf8mb4 |

## Lista de verificação

- [ ] root aponta para `public/`
- [ ] `try_files` inclui `$uri/`; `/plugin-assets/` e `/.well-known/` liberados
- [ ] Dono dos arquivos `www:www`, 644; diretórios graváveis 775
- [ ] `APP_PEPPER` é um valor aleatório guardado em um lugar seguro
- [ ] `APP_DEBUG` desligado
- [ ] SMTP configurado (ou você decidiu explicitamente não enviar e-mails)
- [ ] `/api/version` responde
- [ ] Script de backup agendado
