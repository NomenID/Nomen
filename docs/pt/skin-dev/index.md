<h1>Criar uma aparência</h1>

Uma aparência define o visual do site; ela não toca nas rotas nem nos dados. Uma aparência é um diretório `skins/<slug>/` com um `skin.json` dentro.

Este artigo começa pelo esqueleto. Os próximos falam, respectivamente, de leiautes, sobrescrita de templates, recursos estáticos e publicação de versões.

## 1. Obter o esqueleto

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

O esqueleto traz os três leiautes, além do fragmento de rodapé e dos dois arquivos de idioma:

```
example/
├── skin.json
├── layouts/
│   ├── default.php     普通页面（首页、登录、文档、特殊页）
│   ├── app.php         登录后的应用区（Vue 单页外壳）
│   └── admin-app.php   后台（Vue 单页外壳）
├── partials/footer.php
├── i18n/               25 份词条
└── LICENSE
```

Ativação:

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

Para torná-la o visual padrão de um novo site, mude também `default` para `example`. A escolha pessoal do usuário fica em `users.skin`, e visitantes não autenticados usam `default`.

## 2. Os três leiautes são obrigatórios

| Leiaute | Quem usa |
| --- | --- |
| `default` | Todas as páginas renderizadas diretamente: inicial, entrar, cadastrar, documentação, páginas especiais e páginas de plugins |
| `app` | A área do aplicativo após o login (painel, configurações, mensagens); o conteúdo é o ponto de montagem do single-page Vue |
| `admin-app` | O painel administrativo, também single-page em Vue |

**Um leiaute ausente não cai de volta para o núcleo** (o núcleo não tem leiautes), mas sim para o leiaute de mesmo nome da **aparência padrão**. Se esta aparência for a própria padrão, essa página retorna 500 na hora. Então escreva os três, mesmo que `app` / `admin-app` sejam só cópias do esqueleto.

## 3. O que uma aparência pode tocar

| Pode | Não pode |
| --- | --- |
| Mudar leiautes, cores e tipografia | Mudar rotas e a lógica de processamento de POST |
| Sobrescrever qualquer template do núcleo | Contornar o CSRF |
| Sobrescrever templates de plugins para que sigam o visual do site | Supor que o plugin está instalado com certeza |
| Adicionar CSS / JS próprios | Calcular dados de negócio dentro do template |

Os templates de aparência são PHP carregados diretamente com `require` — **equivalem a permissões sobre o código do site**. Instalar uma aparência de terceiros exige o mesmo cuidado que instalar um plugin de terceiros.

## 4. Primeira alteração

Altere a seção `<header>` em `layouts/default.php` e o efeito aparece na hora; basta salvar e atualizar a página, sem limpar a memória cache.

As cores se ajustam pelas variáveis CSS, não cor por cor:

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

Os nomes das variáveis seguem os do núcleo em `public/css/style.css` (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary` etc.; a lista completa está em [Recursos estáticos](assets.nomen)). **Não mexa nos arquivos CSS do núcleo** — eles são compartilhados por todas as aparências.

## 5. Verificação

- Abra uma vez cada uma destas páginas: a inicial, `/login`, `/register`, `/w/*` (só se Pages estiver instalado) e `/special/version`.
- Depois de entrar, vá em `/dashboard` e `/settings` — usam o leiaute `app`.
- Vá em `/admin` — usa o leiaute `admin-app`.
- Abra uma vez no celular; navegação e tabelas são o que mais quebra.
- Mude uma vez para o árabe e veja se o RTL não inverte algo errado.

## 6. Antes de começar, leia estes três artigos

| O que você quer ver | Onde |
| --- | --- |
| Quais ganchos ajustar no leiaute e quais variáveis existem | [Leiautes](layouts.nomen) |
| A ordem de busca ao sobrescrever templates | [Sobrescrita de templates](templates.nomen) |
| Onde colocar CSS / JS e como os endereços de recursos são gerados | [Recursos estáticos](assets.nomen) |
| As regras de publicação de versões e ativação | [Publicação](release.nomen) |
