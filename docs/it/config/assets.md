# config/assets.php

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali vengono sovrascritte.
>
> Sorgente: `config/assets.php`

Prefissi URL per le risorse caricate (avatar, icone di app, icone di accesso, allegati di recupero account). Restituisce per impostazione predefinita percorsi relativi al sito /assets/...; con un dominio esterno configurato cambiano solo i link generati da Nomen: i file restano in public/assets/ su questo sito e l'amministratore deve sincronizzarli o metterli dietro proxy su quel dominio. I tipi in `buckets` salvano i nuovi caricamenti in una sottodirectory hash di due caratteri (attualmente avatars); i file esistenti restano dove sono.

3 elementi in totale.

## Voci di configurazione

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|---|
| `base_url` | — | '' | URL di base per tutti i tipi di caricamento, mantenendo il percorso /assets/<type>/. Esempio: https://static.example.com -> https://static.example.com/assets/avatars/a.png Vuoto = URL relativi su questo sito. |
| `types` | — | array vuoto | Prefissi URL per tipo; sostituisce /assets/<type>/ per quel tipo. Esempio: 'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | Tipi di caricamento salvati in sottodirectory hash di due caratteri (attualmente avatars). Esempio: ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png Vuoto = directory piatte /assets/<type>/; i file esistenti non vengono spostati. |
