<h1>サイトヘルス</h1>

管理画面の「サイトヘルス」（`/admin/site-health`）には、PHP、拡張機能、データベース、マイグレーション、ディレクトリの権限、スケジュールタスク、メール、 サイトのアドレス、キャッシュ、自動更新、Nomen サポート、Opcache、ディスク、パスワードのハッシュ、プラグインの依存関係が一つのチェックリストにまとめられます。PHP バージョンの項目は同時に PHP2Shell （CVE-2026-109618 / CVE-2026-109619）も検査し、影響を受ける場合はアップグレードまたはサイト停止の注意と参考リンクを表示します。 「パスワードのハッシュ」は実際にハッシュを計算して検証し、ついでにまだ古いアルゴリズムを使っているアカウントの数を数えます。ホストに Argon2 がない場合や メモリ不足で自動的に bcrypt に切り替わった場合は、その旨のヒントを表示します。 各結果は次の3段階に分かれます:

| 状態 | 意味 |
| --- | --- |
| `critical` | すでに利用に影響しているので、先に対処する |
| `recommended` | 稼働には影響しないが、変更を推奨 |
| `good` | 正常 |

ページではいつでも「再チェック」をクリックできます。概要ページにもサマリーカードがあります。各チェックは既定で折りたたまれており、展開すると完全な説明、 参考リンク、「この項目を無視」が表示されます。

## チェック項目を無視する

無視されたチェックは全体のステータスに反映されず、グループ別の一覧にも表示されません。ページ下部の「無視したチェック」に残るだけで、いつでも復元できます。 無視のルールは `site_settings` の `health.ignored`（JSON 配列）に保存されます。プラグインを無効化するとそのチェックは実行できなくなりますが、 無視リストには残るため、復元しやすくなっています。

無視は通知を止めるだけで、何も変えません。PHP バージョンやデータベースマイグレーションのようなチェックは、無視しても問題自体は残ります。

## プラグインでチェック項目を追加する

`admin.site_health.tests` フィルターで追加します。形式は次の通りです:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` は小文字で始まり、`a-z0-9._-` のみで構成、最大64文字です。`status` が3段階のいずれでもない場合は `good` として扱われます。 `label` / `description` は最終的な文言をそのまま指定し、翻訳はプラグイン側で行います。`links` は展開後の項目に表示されます。

## 概要ページのカード

概要ページの「サイトヘルス」「Redis」「プラグイン」「ニュース」「アクティビティ」のカードは上下に移動でき、順序は管理者ごとに保存されます （`users.dashboard_order`）。上部の数字の統計は固定されたままです。プラグインはニュースカードに項目を追加できます:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
