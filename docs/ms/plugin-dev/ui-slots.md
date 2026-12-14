<h1>Slot antara muka</h1>

Halaman log masuk, pendaftaran dan pengesahan dua langkah teras menyediakan beberapa slot kosong. Pemalam hanya perlu meletakkan HTML ke dalamnya — tiada halaman Vue teras yang perlu diubah, tiada fork bahagian hadapan yang perlu diselenggara.

## Slot tersedia

| Nama | Lokasi |
| --- | --- |
| `auth.login.before_submit` | Di atas butang utama halaman log masuk (dikongsi oleh tiga panel: kata laluan, kod e-mel dan biometrik) |
| `auth.register.before_submit` | Di atas «Selesaikan pendaftaran» pada langkah terakhir borang pendaftaran (hanya dirender pada langkah terakhir itu) |
| `auth.2fa.before_submit` | Di atas butang utama halaman pengesahan dua langkah |

## Kontrak

Teras merender kontena kosong pada halaman:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Apabila dipasang dan dicabut, dua peristiwa dihantar pada `document`:

| Peristiwa | `detail` | Bila |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Selepas slot masuk ke DOM |
| `nomen:slot-unmount` | `{ name, element }` | Sebelum slot dialih keluar |

Skrip pemalam dimuatkan dengan `Plugins::script('<slug>', 'js/your-slot.js')`. Dalam skrip:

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

## Nota

- **Halaman log masuk mempunyai tiga elemen dengan nama yang sama** (panel kata laluan, kod e-mel dan biometrik), tetapi hanya panel semasa yang dipasang pada satu masa. Menukar panel akan menghantar `nomen:slot-unmount` dahulu, kemudian `nomen:slot` untuk panel baharu — sentiasa bersihkan dalam unmount.
- **Skrip mungkin dimuatkan lewat daripada teras**: jika begitu, imbas dahulu slot sedia ada dengan `querySelectorAll('[data-nomen-slot="..."]')`.
- **Slot kosong secara lalai**: jangan andaikan pemalam semestinya wujud; teras tidak melaporkan ralat untuk slot yang kosong.
- Lapisan luar slot ialah `display: contents`, jadi kandungan pemalam turut serta terus dalam susun atur induk; jangan harap ia kotak peringkat blok.
- Pasang hanya UI anda sendiri; jangan ganti atau padam borang dan butang teras.

Slot baharu akan ditulis dalam jadual ini; pemalam tidak sepatutnya meneka nama `data-*`.
