# config/identity-providers.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; janakan semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `config/identity-providers.php`

Preset untuk log masuk pihak ketiga. Setiap medan boleh ditimpa dalam bahagian admin "Kaedah log masuk"; jadual ini hanya memegang nilai awal apabila pembekal dibuat. Nama medan sepadan dengan kekunci JSON yang dipulangkan oleh userinfo setiap pembekal.

Jumlah 56 item.

## github

| Kekunci | Pemboleh ubah persekitaran | Lalai | Penerangan |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | URL ikon pada butang; jika kosong, gugur kepada huruf pertama |
| `github.name` | — | GitHub | Nama paparan |
| `github.type` | — | oauth2 | Jenis protokol; pada masa ini hanya `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | URL halaman kebenaran; tempat pelayar dialihkan |
| `github.token_url` | — | https://github.com/login/oauth/access_token | URL untuk menukar token |
| `github.userinfo_url` | — | https://api.github.com/user | URL untuk mengambil maklumat pengguna |
| `github.emails_url` | — | https://api.github.com/user/emails | URL untuk mengambil senarai e-mel; kosong = tidak disemak |
| `github.scopes` | — | read:user user:email | Skop yang diminta, dipisahkan dengan ruang |
| `github.subject_field` | — | id | Medan dalam maklumat pengguna yang digunakan sebagai ID unik |
| `github.email_field` | — | email | Medan e-mel |
| `github.name_field` | — | name | Medan nama paparan |
| `github.avatar_field` | — | avatar_url | Medan avatar |
| `github.email_verified_field` | — | '' | Medan "adakah e-mel telah disahkan"; kosong = mempercayai e-mel yang dipulangkan oleh pembekal |
| `github.token_auth` | — | post | Tempat meletakkan kelayakan semasa menukar token: `post` dalam badan borang, `basic` dalam pengepala Authorization |

## google

| Kekunci | Pemboleh ubah persekitaran | Lalai | Penerangan |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | URL ikon pada butang; jika kosong, gugur kepada huruf pertama |
| `google.name` | — | Google | Nama paparan |
| `google.type` | — | oidc | Jenis protokol; pada masa ini hanya `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | URL halaman kebenaran; tempat pelayar dialihkan |
| `google.token_url` | — | https://oauth2.googleapis.com/token | URL untuk menukar token |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | URL untuk mengambil maklumat pengguna |
| `google.emails_url` | — | '' | URL untuk mengambil senarai e-mel; kosong = tidak disemak |
| `google.scopes` | — | openid profile email | Skop yang diminta, dipisahkan dengan ruang |
| `google.subject_field` | — | sub | Medan dalam maklumat pengguna yang digunakan sebagai ID unik |
| `google.email_field` | — | email | Medan e-mel |
| `google.name_field` | — | name | Medan nama paparan |
| `google.avatar_field` | — | picture | Medan avatar |
| `google.email_verified_field` | — | email_verified | Medan "adakah e-mel telah disahkan"; kosong = mempercayai e-mel yang dipulangkan oleh pembekal |
| `google.token_auth` | — | post | Tempat meletakkan kelayakan semasa menukar token: `post` dalam badan borang, `basic` dalam pengepala Authorization |

## microsoft

| Kekunci | Pemboleh ubah persekitaran | Lalai | Penerangan |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | URL ikon pada butang; jika kosong, gugur kepada huruf pertama |
| `microsoft.name` | — | Microsoft | Nama paparan |
| `microsoft.type` | — | oidc | Jenis protokol; pada masa ini hanya `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | URL halaman kebenaran; tempat pelayar dialihkan |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | URL untuk menukar token |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | URL untuk mengambil maklumat pengguna |
| `microsoft.emails_url` | — | '' | URL untuk mengambil senarai e-mel; kosong = tidak disemak |
| `microsoft.scopes` | — | openid profile email | Skop yang diminta, dipisahkan dengan ruang |
| `microsoft.subject_field` | — | sub | Medan dalam maklumat pengguna yang digunakan sebagai ID unik |
| `microsoft.email_field` | — | email | Medan e-mel |
| `microsoft.name_field` | — | name | Medan nama paparan |
| `microsoft.avatar_field` | — | picture | Medan avatar |
| `microsoft.email_verified_field` | — | '' | Medan "adakah e-mel telah disahkan"; kosong = mempercayai e-mel yang dipulangkan oleh pembekal |
| `microsoft.token_auth` | — | post | Tempat meletakkan kelayakan semasa menukar token: `post` dalam badan borang, `basic` dalam pengepala Authorization |

## caellabid

| Kekunci | Pemboleh ubah persekitaran | Lalai | Penerangan |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | URL ikon pada butang; jika kosong, gugur kepada huruf pertama |
| `caellabid.name` | — | CaelLabID | Nama paparan |
| `caellabid.type` | — | oidc | Jenis protokol; pada masa ini hanya `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | URL halaman kebenaran; tempat pelayar dialihkan |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | URL untuk menukar token |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | URL untuk mengambil maklumat pengguna |
| `caellabid.emails_url` | — | '' | URL untuk mengambil senarai e-mel; kosong = tidak disemak |
| `caellabid.scopes` | — | openid profile | Skop yang diminta, dipisahkan dengan ruang |
| `caellabid.subject_field` | — | sub | Medan dalam maklumat pengguna yang digunakan sebagai ID unik |
| `caellabid.email_field` | — | email | Medan e-mel |
| `caellabid.name_field` | — | display_name | Medan nama paparan |
| `caellabid.avatar_field` | — | avatar | Medan avatar |
| `caellabid.email_verified_field` | — | '' | Medan "adakah e-mel telah disahkan"; kosong = mempercayai e-mel yang dipulangkan oleh pembekal |
| `caellabid.token_auth` | — | post | Tempat meletakkan kelayakan semasa menukar token: `post` dalam badan borang, `basic` dalam pengepala Authorization |
