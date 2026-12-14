<h1>Abilitare, disabilitare, disinstallare, aggiornare</h1>

Mettere una directory di plugin in `plugins/` significa solo «installato». Quando viene eseguita la logica di installazione e quando viene ripulita la configurazione lo decidono i quattro comandi seguenti:

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` modifica l'array `enabled` di `config/plugins.php`; prima della modifica conserva una copia `config/plugins.php.bak`. I commenti e il resto della configurazione nel file restano invariati. Anche modificare il file a mano può abilitare, ma saltano le migrazioni e i callback del ciclo di vita.

## enable 做了什么

1. Controlla `requires`: la versione di Nomen, le estensioni PHP e le dipendenze in `requires.plugins` devono essere già abilitate.
1. Esegue `plugins/<slug>/database/migrations/*.sql`.
1. Alla prima abilitazione chiama `lifecycle.install` del manifest, poi `lifecycle.enable`.
1. Scrive lo slug in `config/plugins.php`.
1. Registra la versione installata e l'orario in `config/plugins/state.json`.

Se un qualsiasi passaggio fallisce, l'operazione si interrompe e `enabled` non viene scritto. Se una migrazione fallisce, l'errore SQL viene stampato così com'è; correggi prima l'SQL e poi riprova.

## disable 做了什么

Chiama `lifecycle.disable` e poi rimuove lo slug da `enabled`. **Dati e impostazioni restano**; un `enable` successivo non riesegue `install` (il numero di versione è ancora in `state.json`).

## uninstall 做了什么

Bisogna prima aver eseguito `disable`, altrimenti l'operazione viene rifiutata. Chiama `lifecycle.uninstall($purge)`. Il comando **non elimina la directory del plugin**; la directory del codice la elimini tu (o viene ripulita dal flusso di deploy/packaging):

- Di default viene eliminato solo il codice del plugin; `config/plugins/<slug>.json` e `<slug>.settings.json` restano.
- Solo con `--purge` vengono eliminati questi due file di configurazione del sito e le voci rimosse da `state.json`.
- **Le tabelle dati non vengono mai eliminate automaticamente.** Un'esecuzione per errore non deve portarsi via anni di dati; per svuotare le tabelle scrivi tu l'SQL.

## upgrade 做了什么

Confronta una a una la versione registrata in `state.json` con la `version` di `plugin.json`:

1. Viene elaborato solo se la versione è più alta; downgrade e versioni uguali vengono saltati.
1. Esegue le migrazioni appena aggiunte.
1. Chiama `lifecycle.upgrade($from, $to)`.
1. Aggiorna `state.json` e attiva `plugin.upgraded`.

Senza slug vengono aggiornati tutti i plugin abilitati. L'aggiornamento automatico del core esegue le migrazioni dei plugin per strada, ma non chiama il callback `lifecycle.upgrade`; se un plugin deve spostare dati tra le proprie versioni, dopo l'aggiornamento esegui una volta `php bin/nomen plugins upgrade`.

## 状态文件

`config/plugins/state.json`:

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

Segue il sito, non sta nella directory del plugin; non va perso né se il plugin viene sovrascritto né se viene reinstallato. Eliminare questo file equivale a «dimenticare cosa era installato»; al prossimo `enable` verrà rieseguito `install`.

## 生命周期钩子

Anche azioni come abilitare/disabilitare sono eventi verso l'esterno; altri plugin possono agganciarsi:

| Hook | Momento | Parametri |
| --- | --- | --- |
| `plugin.installed` | Alla prima abilitazione, dopo il callback `install` | `slug, manifest` |
| `plugin.enabled` | A abilitazione completata, `enabled` già scritto | `slug, manifest, firstTime` |
| `plugin.disabled` | A disabilitazione completata | `slug, manifest` |
| `plugin.uninstalled` | Dopo la disinstallazione | `slug, purge` |
| `plugin.upgraded` | A upgrade di versione completato | `slug, from, to, manifest` |

Attenzione quando scrivi i callback: questi hook vengono attivati solo da riga di comando (o dalle operazioni in background che verranno agganciate in futuro); non dare per scontato che esista un utente con sessione avviata.

## 回滚

- Abilitazione rotta: esegui `php bin/nomen plugins disable <slug>` oppure ripristina `plugins.php.bak` sopra.
- Migrazione rotta: il file di migrazione è già registrato nella tabella `plugin_migrations`; modificare l'SQL non lo riesegue. Prima riporta indietro a mano la struttura delle tabelle, poi elimina la riga corrispondente in `plugin_migrations` e riesegui `enable`.
- Upgrade rotto: torna alla directory del plugin della versione precedente, riporta `installed_version` in `state.json` al vecchio numero di versione ed esegui una volta `plugins upgrade` (se la versione vecchia non ha una migrazione corrispondente, viene semplicemente saltata).
