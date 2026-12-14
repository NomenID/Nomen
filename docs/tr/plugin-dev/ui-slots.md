<h1>Ön uç yuvaları</h1>

Çekirdeğin giriş / kayıt / iki adımlı doğrulama sayfalarında birkaç boş yuva bırakılmıştır. Eklenti HTML'i bu yuvalara takmakla yetinir; çekirdek Vue sayfalarını değiştirmeye gerek yoktur, ayrıca bir ön uç çatalı bakımı yapmaya da gerek yoktur.

## Kullanılabilir yuvalar

| Ad | Konum |
| --- | --- |
| `auth.login.before_submit` | Giriş sayfasındaki ana düğmenin üstü (parola / e-posta doğrulama kodu / biyometrik olmak üzere üç panelde ortak) |
| `auth.register.before_submit` | Kayıt formunun son adımı olan "Kaydı tamamla" düğmesinin üstü (yalnızca son adımda gösterilir) |
| `auth.2fa.before_submit` | İki adımlı doğrulamanın ana düğmesinin üstü |

## Sözleşme

Çekirdek, sayfada boş bir kapsayıcı (container) işler:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Mount ve unmount sırasında `document` üzerinde iki olay yayınlanır:

| Olay | `detail` | Ne zaman |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Yuva DOM'a girdikten sonra |
| `nomen:slot-unmount` | `{ name, element }` | Yuva kaldırılmadan önce |

Eklenti betiği `Plugins::script('<slug>', 'js/your-slot.js')` ile yüklenir. Betiğin içinde:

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

## Notlar

- **Giriş sayfasında aynı adı taşıyan üç öğe vardır** (parola / e-posta doğrulama kodu / biyometrik üç panel), ancak yalnızca o anki panel mount edilir Panel değişiminde önce `nomen:slot-unmount` gönderilir, ardından yeni panele `nomen:slot` gönderilir; mutlaka unmount içinde temizlik yapın.
- **Betik çekirdekten daha geç yüklenebilir**: geç yüklendiğinde önce `querySelectorAll('[data-nomen-slot="..."]')` ile mevcut yuvaları tarayın.
- **Yuvalar varsayılan olarak boştur**: eklentinin kesin var olduğunu varsaymayın; çekirdek, yuva boş diye hata vermez.
- Yuvanın dış katmanı `display: contents` olduğundan eklenti içeriği doğrudan üst öğenin yerleşimine katılır; onun blok düzeyinde bir kutu olduğuna güvenmeyin.
- Yalnızca kendi UI'nızı takın; çekirdeğin formlarını ve düğmelerini değiştirmeyin / silmeyin.

Yeni eklenen yuvalar bu tabloya yazılır; eklentiler `data-*` adlarını tahmin etmeye çalışmasın.
