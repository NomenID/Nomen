<h1>メール（SMTP）</h1>

SMTP を設定していなくてもサイトは動きます。ただメールは送信されません。登録アクティベーション、パスワードの回復、通知メールはすべて静かにスキップされ、ページにエラーは表示されません。 **なので「登録してもメールが届かない」とき、最初に確認すべきは SMTP が設定されているかどうかです。**

## 設定

`config/email.php`（または `.env` の `SMTP_*`、またはインストーラが `config/installed.php` に書き込む `smtp` セクション）：

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

優先順位：`.env` → `installed.php` → ここに書かれたリテラル値。`host` が空ならメールは送信されません。

よくある組み合わせ：

| ポート | encryption | 説明 |
| --- | --- | --- |
| 587 | `tls` | 標準の送信ポート。最初は平文、その後 STARTTLS。**推奨** |
| 465 | `ssl` | 最初から TLS。古いプロバイダでよく使われる |
| 25 | 空 | サーバー間の配送用。多くのクラウドプロバイダは送信 25 をブロックしている |

`from_email` は `host` のドメインと一致させる必要があります。一致しないと相手側に拒否されます。`from_name` は表示名で、空にするとサイト名が使われます。

## 送信ドメインの 3 つの DNS レコード

SMTP を設定しても「送信できる」というだけで、受信トレイに届くかどうかはこの 3 つ次第です：

| レコード | 役割 |
| --- | --- |
| SPF | どのサーバーがあなたに代わってメールを送信できるかを宣言します。`v=spf1 include:... ~all` |
| DKIM | メールに署名して改ざんされていないことを証明します。プロバイダが TXT レコードをくれるので、追加するだけです |
| DMARC | SPF/DKIM が失敗したときどうするかを相手側に伝えます。`v=DMARC1; p=none; rua=mailto:...` |

まず `p=none` でしばらく様子を見てレポートを集め、それから `quarantine` / `reject` に引き締めます。**SPF をスキップしてそのまま送ると、Gmail はほぼ確実にスパムに入れます。**

## メールポリシー

`config/email-policy.php` は明らかにでっち上げられたアドレスをブロックします：

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- 予約済みドメインと予約済み TLD は RFC 2606 / 6761 / 7686 に由来します。これらのメールは決して配信されません。
- `blocked_domains` は、サイト管理者が嫌いなドメインを追加するためのものです。
- ブロックされたアドレスにはすべて **同じメッセージ**（`EmailPolicy::REJECT_MESSAGE`）が返ります。理由をドメインごとに分けないのは、分けて伝えると相手に 「あと一つドメインを変えれば通る」と言っているのと同じだからです。

## 通知メールのスロットリング

管理者への「新しいチケット」通知は `admin_notify_window` でまとめられます。ウィンドウの最初のチケットが届くと 1 通送信され、残りはデータベースに入るだけで 次のウィンドウでまとめて送信されます。デフォルトは 86400 秒（1 日最大 1 通）。

ユーザー側のカテゴリ別通知スイッチは `user_notification_settings` にあります。行がなければデフォルト（送信）です。

## テスト

一番早いのは「パスワードを忘れた場合」を試すことです：

1. **実際に受信できる**メールアドレスを入力します。
1. ページが成功と表示するか確認します（送信されたかどうかに関わらず、ページは常に成功と表示します。アドレスの存在を探られるのを防ぐためです）。
1. 受信トレイで受け取ります。届かなければエラーログを確認します。

ログには SMTP の接続結果とエラーのコードが含まれます。よくあるもの：

| エラー | 原因 |
| --- | --- |
| `Connection refused` | host / port が間違っている、または送信がブロックされている |
| `Authentication failed` | ユーザー名かパスワードが間違っている、またはログインパスワードではなく「認証コード」が必要 |
| `Sender address rejected` | `from_email` のドメインがこの SMTP アカウントで使用を許可されていない |
| `Certificate verify failed` | 対応していないサービスに `ssl` で接続した、またはサーバーの時計がずれている |

コマンドラインでのクイック確認（Nomen を経由しない）：

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## やってはいけないこと

- **ユーザーのメールを `from_email` に入れない**。偽造とみなされ、スパム行きになります。
- **同じメールを何度も再送しない**。アクティベーションメールにはスロットリングがあります（`email_verify_last_sent_at`）。迂回するとレート制限を受けることになります。
- **メール本文にトークン以外のプライベートデータを入れない**。メールは転送され、アーカイブされます。
- **SMTP パスワードをリポジトリにコミットしない**。`config/email.php` はパッケージに同梱されるファイルです。パスワードは `.env` か `installed.php` に入れてください。

## チェックリスト

- [ ] `host` が空でない
- [ ] ポートと encryption が合っている（587+tls / 465+ssl）
- [ ] `from_email` のドメインが SMTP アカウントと一致する
- [ ] SPF / DKIM / DMARC がすべて設定されている
- [ ] 実際のメールを一度受信した
- [ ] エラーログに認証失敗がない
