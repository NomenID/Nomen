<h1>前端插槽</h1>

核心的登入 / 註冊 / 兩步驗證頁留了幾個空插槽。外掛把 HTML 掛進去就行，不用改核心 Vue 頁面，也不用 維護一個前端分支。

## 可用插槽

| 名稱 | 位置 |
| --- | --- |
| `auth.login.before_submit` | 登入頁主按鈕上方（密碼 / 信箱驗證碼 / 生物辨識三個面板共用） |
| `auth.register.before_submit` | 註冊表單最後一步「完成註冊」上方（只有最後一步會渲染） |
| `auth.2fa.before_submit` | 兩步驗證主按鈕上方 |

## 契約

核心在頁面上渲染一個空容器：

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

掛載和卸載時，在 `document` 上派發兩個事件：

| 事件 | `detail` | 什麼時候 |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | 插槽進入 DOM 之後 |
| `nomen:slot-unmount` | `{ name, element }` | 插槽移除之前 |

外掛腳本用 `Plugins::script('<slug>', 'js/your-slot.js')` 載入。腳本裡：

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

## 注意

- **登入頁同一個名字有三個元素**（密碼 / 信箱驗證碼 / 生物辨識三個面板），但同時只會掛載目前的面板。 切換面板會先派發 `nomen:slot-unmount`，再給新面板派發 `nomen:slot`；一定要在 unmount 裡清理。
- **腳本可能比核心晚載入**：比較晚載入時先 `querySelectorAll('[data-nomen-slot="..."]')` 掃一遍已有的插槽。
- **插槽預設是空的**：不要假設外掛一定存在，核心不會因為插槽空著就報錯。
- 插槽外層是 `display: contents`，外掛內容直接參與父層佈局；不要依賴它是個區塊盒子。
- 只掛自己的 UI，不要替換 / 刪除核心的表單和按鈕。

新增插槽會寫進這張表；外掛不要靠猜 `data-*` 名字。
