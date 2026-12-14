<h1>TOTP QR: menggambar kode QR secara lokal</h1>

Kode QR di halaman pengaturan verifikasi dua langkah digambar oleh plugin ini **di dalam browser**. Jika tidak dipasang, halaman pengaturan hanya menampilkan teks kunci dan pengguna memasukkannya manual.

Kenapa dibuat plugin terpisah: dulu alamat `otpauth://` dirangkai ke URL layanan QR pihak ketiga — artinya kunci verifikasi dikirim ke pihak itu. Sekarang kunci tidak keluar dari situs.

## Memasang

Disertakan dalam paket dan aktif secara bawaan; **tidak butuh konfigurasi apa pun**, juga tidak perlu membuat tabel.

## Cara kerjanya

Plugin menyediakan objek global:

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

Halaman pengaturan inti (komponen Vue `TotpSection`) menggambar `<svg>` saat menerima `{size, path}`; jika tidak, ia turun ke «gagal memuat kode QR, silakan masukkan kunci secara manual». Jadi:

- Plugin dinonaktifkan → fungsi turun tingkat, tidak ada error.
- Plugin gagal dimuat → sama seperti di atas.
- Ingin mengganti implementasi (misalnya pakai pustaka QR WebAssembly) → cukup pertahankan antarmuka ini.

Hanya terdaftar untuk dimuat di dua halaman `/settings` dan `/recovery/secure`; tidak dimuat di tempat lain.

## Catatan implementasi

Encoder-nya bawaan (`assets/qr.js`): mode byte, tingkat koreksi M, versi 1–10, pemilihan mask otomatis. Tidak ada dependensi eksternal, tidak meminta jaringan, dan tidak membaca apa pun di luar `window`.

## Jebakan

- **Jangan memuat `qr.js` manual di halaman lain**: ia mendaftarkan objek global; memuat berulang tidak ada gunanya.
- **Jangan menulis kunci ke `console.log`**: kesalahan paling gampang saat debug QR; konsol browser bisa di-screenshot dan dibaca plugin.
- **Tema gelap**: kode QR harus dipindai di atas latar putih; inti sudah menangani warna latar; saat mengubah gaya, jangan jadikan latar gelap.
- **Panjang kunci menentukan versi**: kunci yang sangat panjang (\>32 byte) memakai versi lebih tinggi; `qr.js` mendukung sampai versi 10; lebih panjang tidak tergambar.

## Daftar periksa

- [ ] Di `/settings` muncul kode QR
- [ ] Memindai dengan ponsel menambahkannya ke aplikasi autentikator
- [ ] Setelah plugin dinonaktifkan halaman tidak error (turun ke input manual)
- [ ] Kunci tidak dicetak ke konsol dari halaman
