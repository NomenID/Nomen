<h1>ログと監視</h1>

問題が起きたとき、最も価値があるのはログです。Nomen のログは nginx、PHP-FPM、アプリケーションの 3 層に分かれます。

## どこにあるか

| ログ | 場所（BT パネル） | 内容 |
| --- | --- | --- |
| nginx アクセス | `/www/wwwlogs/<ドメイン>.log` | リクエストごと：IP、UA、ステータスコード、所要時間 |
| nginx エラー | `/www/wwwlogs/<ドメイン>.error.log` | 上流のタイムアウト、PHP のクラッシュ |
| PHP-FPM | 同じ（`error_log` がそこを指す） | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| アプリケーション | 同じ | `error_log()` の出力 |

BT パネルを使っていない場合：`php.ini` の `error_log` と、nginx の `access_log` / `error_log` ディレクティブを確認します。

## プレフィックスの規約

| プレフィックス | 出所 | 対応すべきか |
| --- | --- | --- |
| `[nomen]` | コアのエラー。500 には 8 桁の番号が付く | 見るべき |
| `[Plugins]` | プラグインの読み込み / フック登録の失敗 | 見るべき |
| `[SECURITY]` | pepper 未設定など | **必ず見る** |
| `[Session]` / `[redis]` / `[cache]` | バックエンドのフォールバック | たまに |
| `[GeoIP]` | ライブラリ欠落 / 解析失敗 | 無視 |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## ユーザーが報告するエラーの調べ方

ユーザーから 8 桁の番号（ページに表示されているもの）をもらったら：

```bash
grep '3f9a1c7e' <域名>.error.log
```

番号は 500 より上のエラーにだけ付きます。4xx では生成されません（それは正常な拒否です）。

番号がない場合は、時刻とページのアドレスをもらいます：

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## アクセスログでわかること

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**nginx の log\_format に注意**：デフォルトのフォーマットには所要時間がありません。vhost に自分で `$request_time` を追加してください。

## ログに期待してはいけないこと

- **PHP のエラーログが無効のことがある**：`display_errors=Off` かつ `log_errors=Off` だと何も書き込まれません。確認は `php -i | grep log_errors` で行います。
- **CLI と FPM のログは別の場所**：`php bin/nomen` のエラーは stderr に出て、nginx のログには入りません。
- **`error_log()` が書き込むのは PHP の error\_log** であり、アプリケーション自身のファイルではありません。分離したい場合は `error_log($msg, 3, '/path')` を使います。

## 監視

外部プローブで足りるなら、エージェントを大量に導入しないでください。最低限の推奨：

1. **HTTP プローブ**：実際に PHP をレンダリングするアドレス（`/special/version`）に 1 分に 1 回叩き、3 回連続で失敗したらアラート。
1. **ディスク**：85% 超でアラート。
1. **証明書**：期限切れの 14 日前にアラート。
1. **バックアップ**：ファイルが 26 時間以上更新されていない場合にアラート。

Uptime Kuma を自前で立てている場合、ハートビートのデータは MySQL にあります（SQLite ではありません）。直近の状態を確認するクエリ：

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

落ちているときは、まず **タイムライン**（何時、どのサイト、何が原因）を見てください。自分で何度もサンプリングするより正確です。

## 保持とプライバシー

- アクセスログには IP と UA が含まれ、個人情報にあたるため、保持期間をプライバシーポリシーに明記します。
- **ログにトークン、パスワード、メール認証コードを書かない**。デバッグが終わったら `error_log` の行を削除するのを忘れずに。
- ログは圧縮して 14 日残せば最近の問題の特定には十分です。長期的な傾向はログではなく監視で見ます。

## チェックリスト

- [ ] `log_errors` が有効で、エラーの書き込み先がある
- [ ] ログローテーションが設定され、`logrotate -d` のドライランを実行した
- [ ] 500 の番号がログで検索できる
- [ ] HTTP プローブがあり、動的ページを叩いている
- [ ] ログに機密な値がない
