# config/passwords.php

> Questa pagina è generata da `code-scripts/docgen.php`; dopo una modifica al codice rigenerala e basta — le modifiche manuali vengono sovrascritte.
>
> Fonte: `config/passwords.php`

Hash delle password. Per impostazione predefinita Argon2id viene scelto automaticamente in base alle capacità dell'host; quando PHP non ha Argon2 o `memory_limit` non basta, viene usato automaticamente bcrypt. La modifica incide solo sugli hash nuovi scritti in seguito; gli hash esistenti vengono riscritti automaticamente al prossimo accesso dell'utente secondo `upgrade`.

3 elementi in totale.

## Elementi di configurazione

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | array vuoto | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
