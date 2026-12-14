<h1>フロントエンドのスロット</h1>

コアのログイン / 登録 / 二段階認証ページには空のスロットがいくつか用意されています。プラグインはそこに HTML を挿入するだけでよく、コアの Vue ページを変更したり、フロントエンドをフォークして管理したりする必要はありません。

## 利用可能なスロット

| 名前 | 位置 |
| --- | --- |
| `auth.login.before_submit` | ログインページのメインボタンの上（パスワード / メール認証コード / 生体認証の3つのパネルで共通） |
| `auth.register.before_submit` | 登録フォームの最終ステップの「登録を完了」の上（最終ステップでのみ描画） |
| `auth.2fa.before_submit` | 二段階認証のメインボタンの上 |

## 契約

コアはページ上に空のコンテナを描画します：

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

マウントとアンマウントの際に、`document` 上で2つのイベントが発行されます：

| イベント | `detail` | タイミング |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | スロットが DOM に入った後 |
| `nomen:slot-unmount` | `{ name, element }` | スロットが削除される前 |

プラグインのスクリプトは `Plugins::script('<slug>', 'js/your-slot.js')` で読み込みます。スクリプト内では：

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

- **ログインページには同じ名前の要素が3つあります**（パスワード / メール認証コード / 生体認証の3つのパネル）が、同時にマウントされるのは現在のパネルだけです。パネルを切り替えると、まず `nomen:slot-unmount` が発行され、次に新しいパネルへ `nomen:slot` が発行されます。必ず unmount で後片付けしてください。
- **スクリプトはコアより遅く読み込まれることがあります**：遅れて読み込まれた場合は、まず `querySelectorAll('[data-nomen-slot="..."]')` で既存のスロットを走査してください。
- **スロットはデフォルトでは空です**：プラグインが必ず存在するとは仮定しないでください。コアはスロットが空でもエラーにしません。
- スロットの外側は `display: contents` なので、プラグインの内容は親のレイアウトに直接参加します。ブロックレベルボックスであることは期待しないでください。
- 自分の UI だけをマウントし、コアのフォームやボタンを置き換えたり削除したりしないでください。

新しいスロットはこの表に追記されます。プラグインは `data-*` の名前を推測してはいけません。
