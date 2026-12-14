<h1>トラブルシューティング</h1>

症状から調べる。各項目には「最初に見るもの」と「確認方法」を書いてある。いきなり再起動しないこと。

## サイトが開けない

まず**ネットワーク層**か**アプリケーション層**かを切り分ける。

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| 結果 | 判断 |
| --- | --- |
| TCP がどちらも通らない | マシンまたはネットワークの問題。Nomen ではない |
| TCP は通るが HTTP が応答しない | アプリケーション層が詰まっている：PHP-FPM が飽和、DB に接続できない |
| HTTP は応答するが 5xx | エラーログを見る。下の「500」を参照 |

**TCP は通るが SSH 認証で固まる**：マシンが飽和している可能性がある（CPU を取れず sshd 自身も応答できない）。再試行はやめて、1〜2 分おきに確認し、同時にパネル / コンソールから入る準備をする。

## 500

1. ページに 8 桁の番号（`[3f9a1c7e]`）が出るので、それを `grep` する。
1. ログには例外の種類、ファイル、行番号がある。

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

よくある原因：

| ログに出るもの | 原因 |
| --- | --- |
| `SQLSTATE` | DB に接続できない / DB が存在しない / 権限 |
| `Class "..." not found` | プラグインの autoload プレフィックスと namespace が一致していない |
| `Undefined variable` / `null` に対してメソッド呼び出し | テンプレート変数が不足（スキンのオーバーライドで最も起こりやすい） |
| `Allowed memory size exhausted` | メモリ不足。何かのクエリが大量に読み込んでいないか確認 |

一時的に詳細エラーを出すには：`.env` の `APP_DEBUG=1`。**確認したらすぐ 0 に戻す**こと。

## 404

| 症状 | 原因 |
| --- | --- |
| トップページだけ開けて他は全部 404 | nginx に `try_files` がない |
| ディレクトリのアドレス（`/w/`）が 404 | `try_files` に `$uri/` がない |
| プラグインのページが 404 | プラグインが有効でない、またはルートが登録されていない（`plugins list` で状態を確認） |
| `/special/*` が 404 | slug の打ち間違い、またはプラグインが読み込まれていない |
| ページに内容があるのにステータスが 404 | パネルの機密ファイル規則が拡張子でブロックしている。nginx のブロック規則を確認 |
| 生きているのに 404 と判定される | `curl -I`（HEAD）で試した：ルートは GET しか登録していないので HEAD は必ず 404。確認は `curl -s -o /dev/null -w '%{http_code}'` で。静的リソースのキャッシュヘッダーだけ `-I` が使える |

## プラグインのスタイル / スクリプトが全部消える

症状：ページは開くが、プラグインの CSS、JS がどちらも読み込まれない（アイコンがずれる、操作が効かない）。

原因：vhost に `location ~ .*\.(js|css)?$` のような正規表現ブロックがあり、PHP より先にディスクから `/plugin-assets/xxx.css` を探して、 見つからなければ 404 になる。

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

`^~` のプレフィックス一致は正規表現より優先される。追加したら `nginx -t` してから `reload`。

## /activate へずっと 302 される

アカウントに検証済みのメールアドレスが一つもない。

- 自分で登録した場合：アクティベーションメールを受け取るか、再送する。
- メールを変更したが未検証：`user_emails` の該当行が `verified = 0`。
- 子どものアカウント：親の確認（`consent_at`）も通過扱いになる。`family_members` を確認。

## /recovery/secure へずっと 302 される

アカウントが「復旧モード」（セキュリティ修復が完了していない）。

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

復旧フローを最後まで完了（`status = completed`）すれば解除される。固まっている場合は、トークンが使われたのに最後まで進んでいない可能性を確認する。

## ログインできない

| 症状 | 原因 |
| --- | --- |
| パスワードは正しいのにエラー | pepper が変わった（DB と `installed.php` が同じ組み合わせではない） |
| パスワードは正しいのにログインページへ戻される | cookie が消えた、`session_name` が変わった、クロスドメイン |
| 二要素認証を正しく入れても戻される | `two_factor_pending_ttl` が短すぎる、またはセッションストレージが書き込めない |
| 管理者が管理画面に入れない | `users.role` が `admin` ではない；`php bin/nomen user:promote <ユーザー名>` |
| 5 つの方式が全部オフ | `php bin/nomen auth:reset` |

## メールが届かない

1. `smtp.host` が空ではないか（空 = 送信しない。しかも**ページは成功と表示する**）。
1. エラーログで `SMTP` を検索。
1. コマンドラインで単独テスト：`swaks ...`（[SMTP](../integrate/smtp.nomen) を参照）。
1. 受信側のスパムフォルダ：SPF / DKIM / DMARC を確認。

## 内容を変えたのにページが古いまま

この順で切り分ける：

1. **PHP 層**：opcache が有効でタイムスタンプ検証がオフ → PHP-FPM を reload。
1. **キャッシュ**：`data/cache/` または Redis（バージョンページ 60 秒、更新チェック 30 分）。
1. **CDN**：`curl -skI -A 'Mozilla/5.0' <url>` で `cf-cache-status` を確認。`HIT` ならキャッシュ。意味のない `?v=1` を付けて 迂回して確認する。
1. **ブラウザ**：強制リロード（Ctrl+F5）。

静的リソース（CSS/JS）を変えたら `?v=` を変えること。変えないとブラウザも CDN も新しいものを取りに来ない。

## アップロード失敗

| 症状 | 原因 |
| --- | --- |
| 成功と出るのにファイルが変わらない | `public/assets/...` が書き込み不可（所有者が `www` ではない） |
| 413 | nginx の `client_max_body_size` が小さすぎる |
| アバターだけ失敗 | GD / fileinfo が無い；アップロードは自動で「リンクを入力」に切り替わる |
| 証明資料のアップロード失敗 | 上限：1 枚 1MB、最大 5 枚 |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## 突然すごく遅い

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| 指標 | 正常 | 注意 |
| --- | --- | --- |
| `pressure/memory` の `full avg300` | \< 5 | \> 10 |
| `pressure/io` の `full avg300` | \< 10 | \> 20 |
| swap の `si` / `so` | 0 | 継続的に非 0 |

**`free` の used や RSS 合計でメモリを判断しない**：共有ページが重複カウントされる。実際の使用量は `/proc/*/smaps_rollup` の `Pss` を合計する。

## ディスクが満杯

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

先に分類してから削除する：使い捨てのゴミ（古いログ、古いバックアップ）、増え続けるキャッシュ（ログ、一時ファイル）、本当のデータ。 **GB 級のファイルに全量チェックをかけない**。遅いディスクでは非常に遅くなる。

ログローテーションが設定されていないのが「ディスクが徐々に満杯になる」原因として最も多い。

## 調査の基本順序

1. **読み取りのみ**：ログ、ステータスコード、`df`/`free`/`uptime`。
1. **確認**：再現できるか、全員に起きているか。
1. **最小の変更**：まず reload を試し、再起動はそのあと。
1. **ロールバックの備え**：手を動かす前に戻し方を考えておく。

「このまま落ちそう」は自分で手を動かす理由にはならない——サービス停止、設定変更、データ移動は、何を、なぜ、どう戻すかを先に説明する。
