<h1>TOTP QR: melukis kod QR secara tempatan</h1>

Kod QR di halaman tetapan pengesahan dua langkah dilukis oleh pemalam ini **dalam pelayar**. Jika tidak dipasang, halaman tetapan hanya memaparkan teks kunci dan pengguna memasukkannya secara manual.

Mengapa dijadikan pemalam berasingan: dahulu alamat `otpauth://` digabungkan ke URL perkhidmatan QR pihak ketiga — bermakna kunci pengesahan dihantar kepada pihak lain. Kini kunci tidak keluar dari situs.

## Memasang

Disertakan dalam pakej dan diaktifkan secara lalai; **tidak memerlukan sebarang konfigurasi**, juga tidak perlu mencipta jadual.

## Cara ia berfungsi

Pemalam menyediakan objek global:

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

Halaman tetapan teras (komponen Vue `TotpSection`) melukis `<svg>` apabila menerima `{size, path}`; jika tidak, ia turun kepada «tidak dapat memuatkan kod QR, sila masukkan kunci secara manual». Jadi:

- Pemalam dinyahtifkan → fungsi turun tahap, tiada ralat.
- Pemalam gagal dimuatkan → sama seperti di atas.
- Ingin menukar pelaksanaan (mis. pustaka QR WebAssembly) → kekalkan antara muka ini sahaja.

Ia didaftarkan untuk dimuatkan hanya di dua halaman `/settings` dan `/recovery/secure`; tidak dimuatkan di tempat lain.

## Nota pelaksanaan

Pengekod adalah bawaan (`assets/qr.js`): mod bait, tahap pembetulan M, versi 1–10, pemilihan topeng automatik. Tiada kebergantungan luaran, tiada permintaan rangkaian, dan tidak membaca apa-apa di luar `window`.

## Perangkap

- **Jangan muatkan `qr.js` secara manual di halaman lain**: ia mendaftarkan objek global; memuatkan berulang kali tidak bermakna.
- **Jangan tulis kunci ke dalam `console.log`**: kesilapan paling mudah berlaku semasa menyahpepijat QR; konsol pelayar boleh ditangkap skrin dan dibaca oleh pemalam.
- **Tema gelap**: kod QR perlu diimbas pada latar putih; teras telah mengendalikan warna latar; apabila mengubah gaya, jangan jadikan latar gelap.
- **Panjang kunci menentukan versi**: kunci yang sangat panjang (\>32 bait) menggunakan versi lebih tinggi; `qr.js` menyokong sehingga versi 10; lebih panjang tidak dapat dilukis.

## Senarai semak

- [ ] Di `/settings` muncul kod QR
- [ ] Mengimbas dengan telefon menambahnya ke aplikasi pengesah
- [ ] Selepas pemalam dinyahtifkan halaman tidak memberi ralat (turun ke input manual)
- [ ] Kunci tidak dicetak ke konsol dari halaman
