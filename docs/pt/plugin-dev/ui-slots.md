<h1>Slots de front-end</h1>

As páginas de login, registro e verificação em duas etapas do núcleo deixam alguns slots vazios. Um plugin só precisa inserir HTML neles — sem páginas Vue do núcleo para editar, sem fork de front-end para manter.

## Slots disponíveis

| Nome | Local |
| --- | --- |
| `auth.login.before_submit` | Acima do botão principal da página de login (compartilhado pelos três painéis: senha, código de e-mail e biometria) |
| `auth.register.before_submit` | Acima de «Concluir registro» na última etapa do formulário de registro (renderizado apenas nessa etapa) |
| `auth.2fa.before_submit` | Acima do botão principal da página de verificação em duas etapas |

## O contrato

O núcleo renderiza um contêiner vazio na página:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Ao montar e desmontar, dois eventos são despachados em `document`:

| Evento | `detail` | Quando |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Depois que o slot entra no DOM |
| `nomen:slot-unmount` | `{ name, element }` | Antes de o slot ser removido |

O script do plugin é carregado com `Plugins::script('<slug>', 'js/your-slot.js')`. Dentro do script:

```js
(function () {
  'use strict';

  var mounted = new WeakMap();

  function mount(element) {
    if (mounted.has(element)) {
      return;
    }
    var box = document.createElement('div');
    box.textContent = '...';
    element.appendChild(box);
    mounted.set(element, function () {
      box.remove();
    });
  }

  function unmount(element) {
    var cleanup = mounted.get(element);
    if (cleanup) {
      cleanup();
      mounted.delete(element);
    }
  }

  function scan() {
    document.querySelectorAll('[data-nomen-slot="auth.login.before_submit"]').forEach(mount);
  }

  document.addEventListener('nomen:slot', function (event) {
    if (event.detail.name === 'auth.login.before_submit') {
      mount(event.detail.element);
    }
  });
  document.addEventListener('nomen:slot-unmount', function (event) {
    if (event.detail.name === 'auth.login.before_submit') {
      unmount(event.detail.element);
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scan);
  } else {
    scan();
  }
})();
```

## Notas

- **A página de login tem três elementos com o mesmo nome** (os painéis de senha, código de e-mail e biometria), mas apenas o painel atual é montado por vez. Ao trocar de painel, `nomen:slot-unmount` é despachado primeiro e depois `nomen:slot` para o novo painel — sempre faça a limpeza em unmount.
- **O script pode carregar depois do núcleo**: quando isso acontecer, escaneie primeiro os slots existentes com `querySelectorAll('[data-nomen-slot="..."]')`.
- **Os slots são vazios por padrão**: não presuma que um plugin exista; o núcleo não acusa erro por um slot vazio.
- O invólucro do slot é `display: contents`, então o conteúdo do plugin participa diretamente do layout do elemento pai; não confie em ele ser uma caixa em nível de bloco.
- Monte apenas a sua própria interface; não substitua nem remova os formulários e botões do núcleo.

Novos slots são adicionados a essa tabela; plugins não devem adivinhar nomes `data-*`.
