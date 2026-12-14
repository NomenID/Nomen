<h1>Pubblicare i plugin</h1>

Il numero di versione, il README, la licenza e il processo di rilascio di un plugin sono cose indipendenti dal core. Un aggiornamento del core non dovrebbe costringere il plugin ad aggiornarsi insieme, e un plugin non dovrebbe presumere di essere sempre rilasciato in sincronia con il core.

## Numero di versione

`major.minor.patch`, scritto in `version` del `plugin.json`:

| Posizione | Quando cambiarla |
| --- | --- |
| `patch` | solo correzioni di bug, modifiche ai testi, cambio di licenza |
| `minor` | aggiunta di capacità (nuovi hook, nuove pagine, nuovi comandi) |
| `major` | modifiche incompatibili: chiavi di configurazione rimosse, struttura delle tabelle cambiata, richiesta di una versione superiore del core |

`requires.Nomen` segue: se usi un'interfaccia che esiste solo in un core recente, alza il limite minimo. **Tenere il limite un po' più basso non fa male**; alzarlo troppo equivale a escludere vecchi siti che funzionano ancora.

## Prima del rilascio

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

Il punto 4 è facile da dimenticare: per quanto corretto sia `.mysql.sql`, la versione SQLite può avere una differenza di sintassi; se non provi in locale, dovrai aspettare le segnalazioni degli utenti.

## Cosa deve contenere il pacchetto

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

La prima sezione del `LICENSE` scrive la dichiarazione dell'autore, poi una riga vuota e quindi il testo completo della licenza; `license` nel `plugin.json` scrive l'identificatore SPDX, e i due devono coincidere. Anche le intestazioni dei file sorgente seguono lo stesso schema (l'abitudine di questo repository è di sette righe: copyright, licenza, rinvio a LICENSE, Source, Project).

## Cosa il README deve chiarire

- Cosa fa il plugin, dove viene installato (`enabled` in `config/plugins.php`)
- Quali indirizzi apre: pagine speciali, punti di mount, pagine di amministrazione, route
- Se crea tabelle, quali migrazioni ha eseguito
- Quali comandi registra
- Quali estensioni PHP richiede, requisiti sulla versione del core
- Licenza

**Non lasciare che il prossimo manutentore tiri a indovinare.** È l'unico punto del contratto dei plugin che non può essere verificato automaticamente, ma è quello che incide di più sulla manutenzione a lungo termine.

## Pubblicazione

```bash
git tag v1.2.0
git push origin main --tags
```

In GitHub Release scrivi cosa è cambiato in questa versione (cambiamenti che gli utenti percepiscono, non titoli di commit) e allega lo zip o il pacchetto dei sorgenti. I plugin generalmente non hanno bisogno di un sito di download separato: `git clone` è il metodo di installazione.

## Distribuzione con il pacchetto del core

Se il plugin deve essere distribuito con il pacchetto di rilascio del core (attualmente sei: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), ci sono tre cose da fare:

1. Aggiungere lo slug a `$bundledPlugins` in `code-scripts/build-dist.php` del repository del core;
1. L'elenco predefinito di `enabled` in `config/plugins.php` decide se il plugin è attivo per impostazione predefinita dopo l'installazione — **fai attenzione**, l'attivazione predefinita significa che ogni nuovo sito riceve un'ulteriore superficie d'attacco e un carico di manutenzione; `search` è un esempio di plugin incluso ma disattivato per impostazione predefinita;
1. Aggiungere una riga alla tabella ufficiale dei plugin in `docs/plugins/index.md`.

La macchina di impacchettamento clona questi plugin in `plugins/` prima di impacchettare; se ne manca uno, lo script esce direttamente con un errore.

## Non distribuito con il pacchetto

Un plugin può comunque essere pubblicato solo nel proprio repository; gli utenti lo clonano in `plugins/<slug>` e poi lo attivano. Così il pacchetto del core non cresce a causa del plugin. Il plugin ufficiale `quick-central-login` è di questo tipo.

## Non perdere i dati degli utenti durante l'aggiornamento

- Le migrazioni aggiungono solo in avanti; i file già pubblicati non vengono modificati.
- Rinominare una chiave di configurazione deve leggere anche la vecchia chiave (`Plugins::config()` unisce il file sui valori predefiniti, la vecchia chiave resta leggibile), ed eliminarla nella prossima versione major.
- Disinstallare un plugin **non è** eliminare le tabelle. Che i dati restino nel database dopo che l'utente ha eliminato la directory è una buona cosa; se vuoi davvero fare pulizia, fornisci un comando `example:uninstall` e lascia decidere all'utente.
