<h1>性能と容量</h1>

1つのリクエストのコストは主に4つに分かれる：PHPの起動とフレームワークの読み込み、データベースクエリ、テンプレートとフック、外部サービス（Redis / 検索 / SMTP）。この順番で最適化すると、効果は大きい順になる。

## まず測定する

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

データベースのスロークエリログ（MySQL）：

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHPはリクエストのたびにすべてのファイルを解析する。opcache はコンパイル結果をメモリに保持する。**これは費用対効果が最も高い項目である**。

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` は、ファイルを変更してから最大2秒で反映されることを意味する。**デプロイ時に reload は不要**。これを無効にすると（`=0`）性能はやや向上するが、コードを変更するたびに PHP-FPM を reload しなければならない——忘れると「変更したのに反映されない」。

```bash
php -i | grep opcache
```

## Redis

セッションもキャッシュも Redis に置ける。Redis が落ちるとファイルにフォールバックするが、ファイルキャッシュの並行書き込みは互いにロックを待つため、高並行時には差がはっきり出る。

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

ヒット率が長期間 80% を下回るなら、キャッシュキーの設計に問題がある（TTL が短すぎる、キーが細かすぎる）。キャッシュを増やしても意味がない。

Redis インスタンスを共有する場合は `maxmemory-policy` を `volatile-lru` にする。`noeviction` はメモリが満杯になると書き込みを直接拒否する：キャッシュが書き込めないのは単なる未ヒットだが、**セッションが書き込めなければログアウトされる**。サイトごとに異なる `REDIS_DB` を使い、同じデータベースに詰め込まないこと。

## Database

| 問題 | 症状 | 対処 |
| --- | --- | --- |
| インデックス不足 | 一覧ページを進めるほど遅くなる | `WHERE` / `ORDER BY` に合わせてインデックスを作る |
| `LIKE '%語%'` | 検索が遅い（検索プラグインのデフォルトエンジン） | ページが万を超えたら Meilisearch に替える |
| 大テーブルの `COUNT(*)` | ページネーションの総数が遅い | 総数をキャッシュするか、「もっと見る」方式に変える |
| N+1 クエリ | 一覧ページで数百回のクエリ | 一回の `IN (...)` でまとめて取得する |

インデックスが実際に使われているか確認する：

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

`type` が `ALL` なら全テーブルスキャン。

## ディスク：ランダム読み取りとシーケンシャル読み書きは別物

同じマシン上の2つのディスクは、シーケンシャル書き込みはどちらも速いかもしれないが、**ランダム読み取りは数十倍の差が出ることがある**：

| 用途 | 置き場所 |
| --- | --- |
| ログ、バックアップ、アーカイブ | 遅いディスクでも問題ない（シーケンシャル書き込み） |
| データベース、検索インデックス | 必ず速いディスク（ランダム読み取りが集中） |

実測データ：Meilisearch のインデックスを遅いディスクに置くと、同じクエリが **60ms から 9645ms になった**。速いディスクに戻すとすぐに 46ms に戻った。

ディスクの実速度を測るには（**`iflag=direct` が必須**。ないとページキャッシュを読むだけになり、両方のディスクが高速に見える）：

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

`/sys/block/*/queue/rotational` を信じないこと：仮想マシンではこの値が逆になっていることがよくある。

## メモリ

**`free` の `used` や `ps` の RSS 合計で判断しないこと**：共有ライブラリと opcache が重複カウントされ、実際より2〜3倍高く見える。

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` が 10 を超えて初めて本当の圧迫。swap の使用率が高いのに `vmstat` の `so` が 0 なら、それは過去のピークで残ったコールドページにすぎない。**`swapoff -a` で掃除しないこと**——空きメモリがそのページを収容できないと、いきなり OOM になる。

## 並行性

PHP-FPM の `pm.max_children` が並行上限を決める。経験値：

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

プロセス1つあたりの実使用量は Pss で計算する（RSS ではない）。大きすぎる → メモリ枯渇；小さすぎる → リクエストが待ち行列になる（502 / 504）。

## フロントエンド成果物

`public/assets/dist/` はビルド済みの JS/CSS。リリースパッケージに同梱されており、現地でのビルドは不要。

- `frontend/` のソースを変更したら `npm run build` が必要。
- 静的リソースには `?v=` が付く。変更したらバージョン番号を変えること。
- `dist/` を「再ビルドできるから管理不要」とバックアップ対象から外さないこと——サーバーに node が入っていないので再ビルドできない。

## 容量の目安

| 規模 | 推奨 |
| --- | --- |
| 数百ユーザー、数千ページ | 2C4G 1台 + SQLite または MySQL、ファイルキャッシュで十分 |
| 数万ユーザー、10万ページ | 4C8G + MySQL + Redis、検索は Meilisearch（速いディスクに） |
| さらに上 | データベースと検索を別マシンに分け、前面に CDN |

**まず測定してから拡張する**。メモリ追加や高速ディスクへの交換は、アーキテクチャ変更より効果的なことが多い。この規模で「マイクロサービス化」に利益はない。
