<h1>GeoIP</h1>

Consulta o país e a localização pelo IP, usado em dois pontos: pré-preenchimento do país na página de registo (requer a funcionalidade `country`) e apresentação da localização do início de sessão no registo de atividade.

**A dependência e a base de dados não estão no pacote de versão** — tens de as instalar tu. Sem elas, a funcionalidade degrada-se silenciosamente; as páginas funcionam normalmente.

## Três passos

```bash
# 1. 装库（别装 2.x，names 为 null 时会 fatal）
composer require geoip2/geoip2:^3.4

# 2. 下 mmdb（要 MaxMind 账号，GeoLite2 免费）
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

# 3. 看状态
# 管理员打开 /special/geoip
```

O plugin está ativado em `enabled` por predefinição. Coloca o mmdb em `data/`, **não em `public/`**.

## Comportamento de degradação

| Situação | Comportamento |
| --- | --- |
| Plugin não ativado | sem pré-preenchimento; o registo mostra «localização desconhecida» |
| `geoip2` não instalado | igual; `/special/geoip` mostra a biblioteca em falta |
| mmdb em falta / corrompido | igual; há `[GeoIP]` no registo |
| Intranet / IP local | «local» ou «localização desconhecida» |

**O registo e o início de sessão não são afetados**; é apenas menos uma funcionalidade de conveniência.

## Detalhes

Versões das dependências, atualizações do mmdb, IPs reais atrás de um CDN, notas de privacidade: ver [plugin oficial / GeoIP](plugins/geoip.nomen).
