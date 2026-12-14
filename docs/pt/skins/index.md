<h1>Skins oficiais</h1>

Todos são repositórios independentes sob licença Apache-2.0. `nomen-2026` é distribuído com o pacote; `nomen-ssr` passou a instalação manual em 2026-11-25:

| Skin | Função | Instalação |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Skin padrão: fundo estrelado, páginas de autenticação em estilo cartão | Incluído no pacote |
| [nomen-ssr](nomen-ssr.nomen) | Leve: sem céu estrelado, saída PHP pura, leitura em coluna estreita | Instalação manual |

Instalação do `nomen-ssr`: clone em `skins/nomen-ssr/` e adicione `nomen-ssr` a `enabled` em `config/skins.php`.

## Ativação e alternância

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: o skin visto por visitantes não autenticados; a variável de ambiente `DEFAULT_SKIN` tem prioridade.
- `enabled`: os que os usuários podem escolher na página de configurações. Omitir a chave inteira significa sem restrições.
- Quando `default` aponta para um skin inexistente, ele automaticamente volta ao primeiro disponível na lista.

A escolha do usuário tem prioridade sobre o padrão do site: configurações da conta → cookie `nomen_skin` → padrão do site. Portanto, alterar o skin padrão **não afeta os usuários existentes**.

## Estrutura comum

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

Todos os estilos reutilizam o `public/css/style.css` do núcleo; o skin não traz arquivos CSS próprios — as cores mudam por meio de variáveis CSS, não sobrescrevendo folhas de estilo.

## Criar o seu

Consulte [Escrever um skin](../skin-dev/index.nomen) e o repositório esqueleto [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
