<h1>GeoIP: consultar a origem de um IP</h1>

A página de registro preenche o país a partir do IP e o registro de atividade mostra o local de entrada. É usado o banco de dados GeoLite2 da MaxMind; **tanto o banco quanto a dependência do PHP precisam ser instalados por você** — eles não vêm no pacote da versão.

## Instalação

Vem incluído no pacote e está habilitado por padrão, mas **sem a dependência ele gira em falso**:

- `class_exists(\GeoIp2\Database\Reader::class)` é false → mostra apenas «banco não instalado», sem erro.
- O arquivo mmdb não existe → igual acima.

Então «instalei mas nada acontece» é comportamento normal, não um defeito.

## Instalar a dependência

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **Não instale a 2.x**: na 2.x, quando `names` é null, ele lança um `TypeError` e morre direto.
- Com um mirror local fica muito mais rápido: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **Sites sem composer**: baixe os três pacotes `geoip2/geoip2`, `maxmind-db/reader` e `maxmind/web-service-common` do GitHub e coloque-os manualmente em `vendor/`, ou simplesmente não instale este plugin — ele não é obrigatório.

Depois baixe o banco de dados (é preciso conta MaxMind; GeoLite2 é gratuito):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**Coloque em `data/`** (é o local padrão), não em `public/` — são dados pagos, não deveriam poder ser baixados publicamente.

## Ver o estado

Os administradores visitam `/special/geoip`: ele lista se a biblioteca PHP está presente, o caminho do mmdb, o tamanho do arquivo, a versão do banco e a data de copyright.

## O que ele muda de fato

| Comportamento | Descrição |
| --- | --- |
| Preencher o país no registro | Só afeta sites com o recurso opcional `country` (`features.country`) |
| Mostrar localização no registro de atividade | Adiciona uma coluna país / cidade aos registros de entrada |
| Não bloqueia o acesso | Se a consulta falhar, fica vazio; um banco quebrado não tranca ninguém para fora |

**Ele não muda o campo de país da conta** — os usuários ainda podem alterá-lo manualmente; o preenchimento automático é só conveniência.

## Armadilhas

- **Mantenha o banco atualizado**. O GeoLite2 é atualizado toda semana; se ficar parado, a localização em nível de cidade começa a desviar depois de seis meses. Escreva um cron que o baixe todo mês.
- **Quando o IP passa por uma CDN, todos os endereços são da CDN**. Se houver Cloudflare na frente, é preciso configurar `real_ip_header CF-Connecting-IP`, senão todos os visitantes aparecerão como a localização do datacenter da Cloudflare.
- **IPv6**: o mmdb suporta, mas a coluna `ip_address` da tabela de registros é `varchar(45)` — não mude para 15.
- **Privacidade**: a localização por IP é considerada dado pessoal em algumas jurisdições; mencione isso na política de privacidade.

## Lista de verificação

- [ ] `composer require geoip2/geoip2:^3.4` executado
- [ ] `data/GeoLite2-City.mmdb` existe e não tem 0 bytes
- [ ] `/special/geoip` mostra «Pronto»
- [ ] A CDN repassa o IP real
- [ ] Há uma forma de atualizar o banco regularmente
