<h1>Checklist de atualização e publicação</h1>

Depois que o código está pronto e o pacote foi criado, o passo que realmente costuma dar problema é a «implantação». Seguir esta lista em ordem impede a grande maioria dos incidentes.

## 1. Antes da publicação

- [ ] `git status` limpo, sem arquivos temporários estranhos (`.tmp_*`, scripts de depuração)
- [ ] O número de versão foi alterado em apenas um lugar: `version` em `config/app.php`
- [ ] `php code-scripts/docgen.php --check` passa
- [ ] `php docs-internal/i18n/extract.php --check` passa
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` sem erros de sintaxe
- [ ] Se o frontend foi alterado, execute o build (`npm run build`); o resultado fica em `public/assets/dist/`
- [ ] Empacotar: `php code-scripts/build-dist.php --priority=normal --min-supported=<最低支持版本>` (se o frontend não mudou, pode adicionar `--skip-frontend`)
- [ ] `dist/release.json` foi enviado para `data/releases.json` no site oficial (a fonte de versões da atualização automática lê desse arquivo)
- [ ] O pacote contém `vendor/` e `public/assets/dist/` (se faltarem, o pacote fica bem menor — dá para perceber de olho)
- [ ] O pacote contém `.nomen-package.json` (a atualização automática usa para conferir a lista de arquivos)
- [ ] O tamanho do pacote é parecido com o da versão anterior (se a diferença for grande, algo foi esquecido)

## 2. Envio

### Primeira opção: deixe o programa instalar (recomendado)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

Ele usa o mesmo `UpdatePackage` da atualização automática: as mesmas regras de «quais arquivos não podem ser tocados», a mesma prévia, o mesmo backup e rollback. `--dry-run` imprime a lista «skip» — que é justamente o que pertence ao próprio site (`config/`, `vendor/`, diretórios de upload…), nenhum byte é tocado. Nesse caminho, **você não precisa decorar a lista de exclusões**.

Adicionar `--sha256=<值>` também valida a origem do pacote; sem ele, usa-se o valor calculado localmente, que só garante a integridade do pacote.

### Alternativa: rsync (use apenas quando precisar de controle fino)

A única armadilha do rsync manual é que `--delete` elimina tanto «está no pacote e no site, mas com versões diferentes» quanto «está no site, mas não no pacote». **Não copie a lista de exclusões à mão** — gere com o comando:

```bash
php bin/nomen deploy:exclude
```

A saída traz uma linha de parâmetros rsync pronta para usar. As regras vêm de `src/PackageRules.php` — as mesmas da atualização automática, não divergem. O essencial é um ponto só: `config/` é excluído por inteiro, liberando apenas `config/app.php` (é por ele que o número de versão e as novas chaves de configuração são entregues).

Não importa o caminho escolhido, antes de enviar:

- [ ] Faça backup do site: banco + arquivos; **coloque o backup em `/tmp`, não no web root**
- [ ] Se o site tem atualização automática ativada, confirme antes que não há atualização em andamento em `data/updates/` (`update.lock` / `maintenance.json`), ou desligue temporariamente o interruptor geral, para a implantação manual e a atualização automática não colidirem
- [ ] Compare o md5 dos arquivos do site e confirme que ninguém mais está alterando (alterações paralelas são comuns)

## 3. Ordem do envio

1. **Primeiro os recursos, depois os templates**. Transfira todo o CSS/JS e só por último os templates que referenciam o novo `?v=`. Do contrário acontece «o template referencia a nova versão, mas o recurso ainda é o antigo», e os visitantes recebem os bytes antigos.
1. Os arquivos descompactados ficam com permissão 666; depois do envio, normalize:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. Depois do envio, confira o md5 de cada arquivo — não confie só no código de saída do rsync.

## 4. Após a implantação

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` mostra o novo número de versão
- [ ] Página inicial / login / documentação / página de versão retornam 200
- [ ] Recursos de plugins retornam 200 (`/plugin-assets/<slug>/...`)
- [ ] O log de erros não tem novos `[nomen]` / `[Plugins]`
- [ ] Faça login uma vez (entre de verdade), não basta só a página abrir
- [ ] O painel abre e os dados da página de visão geral estão normais

## 5. CDN

- [ ] O `?v=` dos recursos estáticos mudou e `cf-cache-status` não é mais o antigo `HIT`
- [ ] As páginas HTML estão `DYNAMIC` (sem cache)
- [ ] Após sobrescrever um arquivo de mesmo nome (ex.: `nomen-x.y.z.zip`), o sha256 público deve bater com o da origem; se não bater, peça ao usuário para limpar esse URL no painel da CF

## 6. Rollback

Pense nisso antes de começar:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **A migração nem sempre é reversível** (adicionar colunas é tolerável; remover colunas não). Por isso, migrações destrutivas devem ficar em uma versão própria — publique primeiro uma rodada «só adiciona, não remove».
- Após o rollback, rode `php bin/nomen upgrade` para realinhar o registro de versão; senão o `/api/version` vai mostrar um número errado.

## 7. Notas de publicação

O changelog para os usuários é agrupado em «Novos / Melhorias / Correções»; cada item é uma frase simples que deixe claro **a mudança que dá para sentir**, sem títulos de commit nem nomes de módulos internos.

No final, inclua os fatos do artefato: nome do arquivo, tamanho, SHA-256 e endereço de download.

## Acidentes comuns e prevenção

| Incidente | Prevenção |
| --- | --- |
| Arquivos privados do site apagados (`config/home-*.php`, dependências instaladas à mão em `vendor/`) | Use `php bin/nomen deploy --dry-run` antes; não use `rsync --delete` com lista copiada à mão |
| Diretório de upload apagado pelo `--delete` | Se precisar mesmo de rsync: gere os parâmetros com `php bin/nomen deploy:exclude` e veja antes o "would delete" no `--dry-run` |
| `config/installed.php` / `config/plugins.php` sobrescritos | Os dois estão em `PackageRules::PROTECTED_FILES`; a instalação do pacote nunca os toca |
| Estilos sumiram após a implantação | Primeiro os recursos, depois os templates; confira a liberação de `/plugin-assets/` |
| Migração falhou no meio do caminho | Faça backup antes; escreva a migração de forma reentrante |
| Só parece novo no seu próprio navegador | Confira o CDN e o `?v=` |
| Esqueceu de rodar a migração | `bin/nomen deploy` roda automaticamente; em envio manual, inclua sempre e, ao final, confira o número de versão com curl |
