<h1>Proxy reverso e CDN</h1>

Colocar o site atrás de nginx + Cloudflare é a implantação mais comum. Esta página trata de "os pontos que precisam ser combinados obrigatoriamente" e "onde procurar quando algo estranho acontece".

## root apontando para public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root deve ser `public/`**, não a raiz do projeto. Na raiz do projeto ficam `config/`, `docs/`, `data/`; se apontar errado, as senhas e a configuração do site inteiro podem ser baixadas.

## Pretty URL

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- Sem `try_files`: só a página inicial abre; `/login` retorna 404 em tudo.
- Sem `$uri/`: endereços do tipo diretório (`/w/`) retornam 404.
- 宝塔：Configurações do site → Pretty URL, cole este trecho aqui.

Sites que não usam Pretty URL definem `app.pretty_urls` em `config/installed.php` como `false` e usam `index.php?page=`.

## Dois caminhos que precisam ser liberados

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: o vhost de muitos painéis já vem com `location ~ .*\.(js|css)?$`, que procura no disco antes do PHP `/plugin-assets/xxx/portal.css`; se não achar, retorna 404. O sintoma é "a página abre, mas os estilos e scripts do plugin somem todos". O prefixo `^~` tem prioridade sobre regex, garantindo que a requisição chegue ao PHP.

**`/.well-known/`**: é o documento de discovery do OIDC. Se não liberar, o sintoma é "documento de discovery 404, demais endpoints OAuth normais" — quem está integrando trava já no primeiro passo, e parece que o OIDC não foi implementado.

## IP real

Sessões, limite de requisições (rate limit) e proteção de login são todos calculados por IP. Com um CDN na frente, o PHP só vê o IP do CDN, ou seja, o site inteiro compartilha um único bucket de rate limit.

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

Depois de configurar, confira uma entrada no log para confirmar que o IP do visitante está registrado. **Não confie no primeiro segmento de `X-Forwarded-For`**; ele pode ser escrito livremente pelo cliente, o Cloudflare coloca o IP real em `CF-Connecting-IP`.

Pegadinha de rate limit: `login_ip_hard_limit` é 20 vezes por minuto. Se o CDN não repassar o IP real, basta um escritório inteiro logar ao mesmo tempo para disparar.

## Cache

| Conteúdo | Deve cachear? |
| --- | --- |
| Páginas HTML | Não (dinâmicas, com estado de sessão) |
| `/css/*` `/js/*` `/assets/*` | Sim, troca de versão via `?v=` |
| `/plugin-assets/*` | Sim, a versão é a data de modificação do arquivo |
| `/.well-known/*` | Basta cache curto (5 minutos) |
| `/oauth/*` `/api/*` | Nunca |

Por padrão, o Cloudflare cacheia respostas cuja extensão parece de asset estático. **Para saber se um endereço está em cache ou vai ao origin**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` não é erro; significa que desta vez não passou pelo cache e foi ao origin; `DYNAMIC` é conteúdo dinâmico, não cacheado.

**404 também é cacheado** (quando o origin responde 404 com `Cache-Control`). Se depois de corrigir o endereço antigo ainda retornar 404, veja primeiro `cf-cache-status`. A saída é trocar o `?v=` para mudar a URL.

Quando assets estáticos trazem `Set-Cookie` (alguns WAFs adicionam), o CF não cacheia — isso é comportamento do WAF do painel, não problema do Nomen.

## HTTPS

- Site inteiro em HTTPS, HTTP redirecionado com 301. `base_url` preenchido com `https://`.
- `webauthn_origin` deve ser igual à barra de endereço do navegador; caso contrário, o registro biométrico falha (`SecurityError`).
- `redirect_uri` do OAuth também precisa ser https (exceto `localhost`).

## Implantação em subcaminho

**Não recomendado**, mas funciona:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

É preciso também alterar `base_url` em `config/brand.php` para incluir `/nomen`; senão, os links gerados, canonical e callbacks OAuth apontarão todos para a raiz. Muitos lugares montam caminho absoluto, então em subcaminho é fácil escapar um; se puder usar subdomínio, use subdomínio.

## Permissões de arquivo

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Diretórios que precisam de escrita: `data/`, `public/assets/{avatars,recovery,develops}/`, `public/assets/skins/`. Arquivos extraídos do pacote de release costumam estar 666; antes de subir, padronize tudo para 644.

## Bloqueios comuns do painel

- **`.user.ini` bloqueado com `chattr +i`**: `rsync --delete` reporta o erro 23; exclua-o na implantação.
- **Regras de arquivos sensíveis bloqueiam pela terminação**: endereços como `/license`, `/w/changelog` podem cair na regra; a página tem conteúdo, mas o código de status é 404. A liberação fica escrita no extension conf do site.
- **O painel reescreve o vhost**: depois de mudar as configurações do site no painel, faça um `grep` para conferir se os blocos acima ainda existem.

## Lista de verificação

- [ ] root aponta para `public/`
- [ ] `try_files` inclui `$uri/`
- [ ] `/plugin-assets/` e `/.well-known/` liberados
- [ ] CDN repassa o IP real
- [ ] HTML sem cache, assets estáticos com `?v=`
- [ ] `base_url` / `webauthn_origin` iguais ao endereço real
- [ ] dono dos arquivos `www:www`, arquivos 644, diretórios 755
