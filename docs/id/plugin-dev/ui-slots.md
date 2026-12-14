<h1>Slot antarmuka</h1>

Halaman masuk, pendaftaran, dan verifikasi dua langkah pada inti menyisakan beberapa slot kosong. Plugin cukup menyelipkan HTML ke dalamnya — tidak perlu mengubah halaman Vue inti, tidak perlu memelihara fork front-end.

## Slot yang tersedia

| Nama | Lokasi |
| --- | --- |
| `auth.login.before_submit` | Di atas tombol utama halaman masuk (dipakai bersama oleh tiga panel: kata sandi, kode email, dan biometrik) |
| `auth.register.before_submit` | Di atas «Selesaikan pendaftaran» pada langkah terakhir formulir pendaftaran (hanya dirender pada langkah terakhir itu) |
| `auth.2fa.before_submit` | Di atas tombol utama halaman verifikasi dua langkah |

## Kontrak

Inti merender kontainer kosong pada halaman:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Saat di-mount dan di-unmount, dua peristiwa dikirim pada `document`:

| Peristiwa | `detail` | Kapan |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Setelah slot masuk ke DOM |
| `nomen:slot-unmount` | `{ name, element }` | Sebelum slot dihapus |

Skrip plugin dimuat dengan `Plugins::script('<slug>', 'js/your-slot.js')`. Di dalam skrip:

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

## Catatan

- **Halaman masuk memiliki tiga elemen dengan nama yang sama** (panel kata sandi, kode email, dan biometrik), tetapi hanya panel saat ini yang di-mount pada satu waktu. Mengganti panel akan mengirim `nomen:slot-unmount` terlebih dahulu, lalu `nomen:slot` untuk panel baru — selalu bersihkan di unmount.
- **Skrip dapat dimuat lebih lambat dari inti**: jika demikian, pindai dulu slot yang ada dengan `querySelectorAll('[data-nomen-slot="..."]')`.
- **Slot kosong secara default**: jangan berasumsi plugin pasti ada; inti tidak melaporkan kesalahan karena slot kosong.
- Pembungkus slot adalah `display: contents`, jadi konten plugin ikut langsung dalam tata letak induk; jangan mengandalkan slot sebagai kotak level blok.
- Mount hanya UI milikmu sendiri; jangan mengganti atau menghapus formulir dan tombol inti.

Slot baru akan ditambahkan ke tabel ini; plugin tidak boleh menebak nama `data-*`.
