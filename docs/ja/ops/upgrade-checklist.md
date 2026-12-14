<h1>アップグレード・リリースチェックリスト</h1>

コードが書き終わり、パッケージもできた。本当に事故が起きやすいのは「デプロイ」の段階だ。このチェックリストを順番にこなせば、ほとんどの事故を防げる。

## 1. リリース前

- [ ] `git status` がクリーンで、見慣れない一時ファイルがない（`.tmp_*`、デバッグスクリプト）
- [ ] バージョン番号は1か所だけ変更した：`config/app.php` の `version`
- [ ] `php code-scripts/docgen.php --check` が通る
- [ ] `php docs-internal/i18n/extract.php --check` が通る
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` に構文エラーがない
- [ ] フロントエンドを変えたならビルド済み（`npm run build`）、成果物は `public/assets/dist/` にある
- [ ] パッケージング：`php code-scripts/build-dist.php --priority=normal --min-supported=<最小サポートバージョン>`（フロントエンドを変えていない場合は `--skip-frontend` を付けられる）
- [ ] `dist/release.json` を公式サイトの `data/releases.json` に置いた（自動更新のフィードはこれを読む）
- [ ] パッケージに `vendor/` と `public/assets/dist/` が入っている（欠けるとパッケージがかなり小さくなり、一目で分かる）
- [ ] パッケージに `.nomen-package.json` が入っている（自動更新はこれでファイルのマニフェストを照合する）
- [ ] パッケージのサイズが前バージョンとほぼ同じ（差が大きすぎるのは何か漏れている）

## 2. アップロード

### 推奨：プログラムにインストールさせる（おすすめ）

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

自動更新と同じ `UpdatePackage` を通る：同じ「触ってはいけないファイル」のルール、同じドライラン、同じバックアップとロールバック。 `--dry-run` が表示する「スキップ」リストはサイト自身のもの（`config/`、`vendor/`、アップロードディレクトリ……）だけで、1バイトも触らない。この経路なら**除外リストを覚える必要はない**。

`--sha256=<値>` を付けるとパッケージの出所も検証できる；付けなければローカルで実測した値を使い、パッケージの完全性だけを保証する。

### 代替：rsync（細かい制御が必要なときだけ）

手動 rsync の唯一の落とし穴は、`--delete` が「パッケージにもサイトにもあるがバージョンが違う」ものと「サイトにあるがパッケージにない」ものをまとめて処理してしまうこと。 除外リストは**手で写さない**こと。コマンドで生成する：

```bash
php bin/nomen deploy:exclude
```

出力に、そのまま使える rsync 引数が1行ある。ルールは `src/PackageRules.php` 由来で、自動更新と共通なので、 ずれることはない。核は1つだけ：`config/` を丸ごと除外し、`config/app.php` だけ通す（バージョン番号と新しい設定キーはこれで配られる）。

どちらの経路でも、アップロード前に：

- [ ] 本番をバックアップ：DB + ファイル。**バックアップは `/tmp` に置き、web root には置かない**
- [ ] サイトで自動更新を有効にしているなら、まず `data/updates/` に実行中の更新がないか確認し（`update.lock` / `maintenance.json`）、 なければ一時的に総スイッチを切って、手動デプロイと自動更新が衝突しないようにする
- [ ] 本番ファイルの md5 を突き合わせて、ほかの人が変更していないことを確認する（並行変更はよくある）

## 3. アップロードの順序

1. **まずリソース、次にテンプレート**。CSS/JS を全部アップロードし、最後に新しい `?v=` を参照するテンプレートをアップロードする。逆だと「テンプレートは新バージョンを参照しているのに リソースはまだ古い」となり、訪問者には古いバイトが届く。
1. パッケージから展開したファイルは 666 なので、アップロード後にまとめて変更する：

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. アップロード後、1ファイルずつ md5 を検証する。rsync の終了コードだけを信じない。

## 4. デプロイ後

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` が新しいバージョン番号
- [ ] ホーム / ログイン / ドキュメント / バージョンページ がすべて 200
- [ ] プラグインのリソースが 200（`/plugin-assets/<slug>/...`）
- [ ] エラーログに新しい `[nomen]` / `[Plugins]` がない
- [ ] 一度ログインする（実際に入れること）。ページが開くのを見るだけではダメ
- [ ] 管理画面に入れて、ダッシュボードのデータが正常

## 5. CDN

- [ ] 静的リソースの `?v=` が変わり、`cf-cache-status` が古い `HIT` ではない
- [ ] HTML ページが `DYNAMIC`（キャッシュされない）
- [ ] 同名ファイル（例：`nomen-x.y.z.zip`）を上書きした後、公開された sha256 がオリジンと一致する；一致しない場合はユーザーに CF パネルでその URL を消してもらう

## 6. ロールバック

触る前に考えておく：

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **マイグレーションは必ずしもロールバックできない**（カラム追加は我慢できるが、削除はできない）。だから破壊的なマイグレーションは別バージョンにし、まず「追加のみ・削除なし」の回を出す。
- ロールバック後、`php bin/nomen upgrade` を実行してバージョン記録を揃える。しないと `/api/version` が誤った番号を返す。

## 7. リリースノート

ユーザー向けの変更ログは「追加 / 改善 / 修正」でグループ化し、各項目は **ユーザーが実感できる変化**を一文の平易な言葉で書く。 commit タイトルも内部モジュール名も書かない。

最後に成果物の事実を添える：ファイル名、サイズ、SHA-256、ダウンロード先。

## よくある事故と予防

| 事故 | 予防 |
| --- | --- |
| サイトのプライベートファイルが削除された（`config/home-*.php`、`vendor/` に手動インストールした依存） | まず `php bin/nomen deploy --dry-run` で確認；`rsync --delete` を手書きリストと組み合わせない |
| アップロードディレクトリが `--delete` で削除された | どうしても rsync を使うなら：`php bin/nomen deploy:exclude` で引数を生成し、`--dry-run` で先に would delete を確認 |
| `config/installed.php` / `config/plugins.php` が上書きされた | この2つは `PackageRules::PROTECTED_FILES` にあり、パッケージインストールは絶対に触らない |
| デプロイ後にスタイルが全部消えた | リソースを先に、テンプレートを後に；`/plugin-assets/` の通過を確認 |
| マイグレーションが途中で失敗した | 先にバックアップ；マイグレーションは再入可能に書く |
| 自分のブラウザでだけ新しく見える | CDN と `?v=` を確認 |
| マイグレーションを実行し忘れた | `bin/nomen deploy` なら自動で実行される；手動アップロードなら必ず付け加え、最後に curl でバージョン番号を確認 |
