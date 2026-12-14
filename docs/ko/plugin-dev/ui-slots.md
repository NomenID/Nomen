<h1>프론트엔드 슬롯</h1>

코어의 로그인 / 회원가입 / 2단계 인증 페이지에는 빈 슬롯이 몇 개 남아 있습니다. 플러그인은 HTML을 거기에 넣기만 하면 되고, 코어 Vue 페이지를 고치거나 프론트엔드 포크를 유지할 필요가 없습니다.

## 사용 가능한 슬롯

| 이름 | 위치 |
| --- | --- |
| `auth.login.before_submit` | 로그인 페이지 기본 버튼 위(비밀번호 / 이메일 인증 코드 / 생체 인식 세 패널 공용) |
| `auth.register.before_submit` | 회원가입 폼 마지막 단계의 「회원가입 완료」 위(마지막 단계에서만 렌더링됨) |
| `auth.2fa.before_submit` | 2단계 인증 기본 버튼 위 |

## 계약

코어는 페이지에 빈 컨테이너를 렌더링합니다:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

마운트 및 언마운트 시 `document`에서 두 이벤트가 발송됩니다:

| 이벤트 | `detail` | 시점 |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | 슬롯이 DOM에 들어간 후 |
| `nomen:slot-unmount` | `{ name, element }` | 슬롯이 제거되기 전 |

플러그인 스크립트는 `Plugins::script('<slug>', 'js/your-slot.js')`로 불러옵니다. 스크립트 안에서:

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

## 주의

- **로그인 페이지에는 같은 이름의 요소가 세 개 있습니다**(비밀번호 / 이메일 인증 코드 / 생체 인식 세 패널). 하지만 동시에 마운트되는 것은 현재 패널뿐입니다. 패널을 전환하면 먼저 `nomen:slot-unmount`가 발송되고, 새 패널에는 `nomen:slot`가 발송됩니다. 반드시 unmount에서 정리하세요.
- **스크립트는 코어보다 늦게 로드될 수 있습니다**: 늦게 로드된 경우 먼저 `querySelectorAll('[data-nomen-slot="..."]')`로 기존 슬롯을 스캔하세요.
- **슬롯은 기본적으로 비어 있습니다**: 플러그인이 반드시 존재한다고 가정하지 마세요. 코어는 슬롯이 비어 있어도 오류를 내지 않습니다.
- 슬롯의 바깥쪽은 `display: contents`이므로 플러그인 내용은 부모 레이아웃에 직접 참여합니다. 블록 레벨 박스라고 가정하지 마세요.
- 자신의 UI만 마운트하고, 코어의 폼과 버튼을 대체하거나 삭제하지 마세요.

새 슬롯은 이 표에 추가됩니다. 플러그인은 `data-*` 이름을 추측하지 마세요.
