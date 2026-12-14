<h1>日常メンテナンス</h1>

頻度順にまとめている。各項目は1つのコマンドで確認でき、記憶に頼る必要はない。

## 毎日（またはアラート発動時）

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## 毎週

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

バックアップの判定基準は「復元できること」であり、「ファイルが存在すること」ではない。少なくとも月1回は演習する（ [バックアップと復元](../integrate/backup-restore.nomen) 参照）。

## 毎月

| 項目 | 確認方法 |
| --- | --- |
| 証明書の有効期限 | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| GeoIP データベースの更新 | mmdb を再ダウンロード（GeoLite2 は毎週更新。更新しないと都市レベルの位置情報がずれる） |
| 活動ログの増加 | `SELECT COUNT(*) FROM activity_logs;` — 大きすぎる場合は期間でアーカイブ |
| 依存関係のセキュリティ | `composer audit`（composer がある場合） |
| スロークエリ | `slow_query_log` に新しいものが出ていないか確認 |

## 四半期ごと

- **復元演習**：テスト環境でバックアップから1回復元し、ログインできて初めて合格。
- **権限の見直し**：`SELECT id, unid, username, role FROM users WHERE role='admin';` 剥奪すべきものは剥奪する。
- **トークンの整理**：期限切れの `oauth_access_tokens` / `oauth_refresh_tokens` は削除してよい。
- **プラグインの更新**：`php bin/nomen plugins list` でバージョン要件によりスキップされたものがないか確認。

## ログローテーション

ローテーションを設定しないと、いずれログでディスクを埋め尽くす。

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

PHP-FPM のエラーログと nginx のログの両方をカバーする。**変更後は `logrotate -d` でドライランを実行**し、ファイルがマッチすることを確認する。

## 監視すべき項目

| 指標 | 正常 | アラート閾値 |
| --- | --- | --- |
| HTTP ステータスコード | 2xx/3xx | 5xx が連続して出現 |
| 応答時間 | \< 500ms | \> 2s が 1 分間継続 |
| メモリ負荷 `full avg300` | \< 5 | \> 10 |
| IO 負荷 `full avg300` | \< 10 | \> 20 |
| ディスク使用率 | \< 80% | \> 90% |
| データベース接続数 | 安定 | 上限に近い |

外部プローブは**実際に PHP をレンダリングする URL**（例：`/special/version`）を打つのがおすすめ。静的なトップページより実際の状態を反映できる。

## プログラムの更新

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

完全な手順と除外事項は [インストール / アップグレード](../install.nomen) と [互換性とアップグレード](../internals/compatibility.nomen) を参照。

## 季節ごとのこと

- 新学期 / イベントの前に容量を確認し、イベント当日に拡張しないこと。
- ドメインと証明書の有効期限をカレンダーに記録する。
- 運用を引き継ぐ前（3か月後の自分自身の記憶も含む）に、「どのマシン、どのディレクトリ、バックアップがどこにあるか」を書き残す。
