<h1>Platform terbuka</h1>

Pintu layan diri untuk aplikasi pihak ketiga: pemaju mendaftar, mencipta aplikasi OAuth, menukar alamat callback dan skop. **Aplikasi boleh dicipta dalam panel pentadbiran walaupun tanpa memasangnya**;  `OAuthClients` teras tidak bergantung pada pemalam.

## Di mana ia diaktifkan

`config/plugins/open-platform.json`:

```json
{"base_path": "/open"}
```

Boleh diubah dari halaman «Titik akses» dalam panel pentadbiran. Alamat lalai `/open`.

## Apa yang pemaju boleh buat

| Alamat | Fungsi |
| --- | --- |
| `/open` | Laman utama portal |
| `/open/dashboard` | Aplikasi saya |
| `/open/apps/create` | Cipta aplikasi |
| `/open/apps/{clientId}` | Butiran, ubah konfigurasi, tetapkan semula secret, padam |
| `/open/settings` | Profil pemaju |

Pentadbir melihat semua aplikasi dalam halaman «Aplikasi» panel pentadbiran, dan boleh mengaktifkan/menyahaktifkan akaun pemaju dalam halaman «Pemaju».

## Selepas penyahaktifan

Aplikasi kekal dan masih boleh memberi kebenaran; cuma pemaju tidak melihat antara muka pengurusan lagi. Aliran kebenaran dan token teras tidak terjejas langsung.

## Butiran lanjut

Jadual data, senarai laluan, perangkap: lihat [Pemalam rasmi / Open Platform](plugins/open-platform.nomen). Cara pihak yang bersambung menggunakan aplikasi ini untuk mendapatkan identiti: lihat [OpenID Connect](oidc.nomen).
