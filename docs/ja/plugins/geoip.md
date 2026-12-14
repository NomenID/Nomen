<h1>GeoIP：IP から所在地を調べる</h1>

登録ページは IP から国を自動入力し、アクティビティログにログイン地点を表示します。使うのは MaxMind の GeoLite2 データベースで、**データベースも PHP の依存も自分でインストールする必要があります**—— どちらもリリースパッケージには入っていません。

## インストール

パッケージに同梱され、デフォルトで有効ですが、**依存がなければ何もせず空回りします**：

- `class_exists(\GeoIp2\Database\Reader::class)` が false → 「データベース未インストール」と表示するだけで、エラーにはなりません。
- mmdb ファイルが存在しない → 同上。

なので「インストールしたのに何も起きない」のは正常な動作であり、故障ではありません。

## 依存のインストール

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **2.x は入れないでください**：2.x では `names` が null のときに `TypeError` が投げられ、そのまま fatal になります。
- 国内ミラーを使うとかなり速くなります：`composer config repos.packagist composer https://mirrors.tencent.com/composer/`。
- **composer がないサイト**：GitHub から `geoip2/geoip2`・`maxmind-db/reader`・`maxmind/web-service-common` の 3 パッケージをダウンロードして 手動で `vendor/` に入れるか、あるいはこのプラグインを入れないでください——必須ではありません。

次にデータベースをダウンロードします（MaxMind アカウントが必要です。GeoLite2 は無料）：

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**`data/` に入れます**（デフォルトの場所はここです）。`public/` には入れないでください——有料データなので、公開ダウンロードできる場所にあってはいけません。

## 状態を確認する

管理者が `/special/geoip` にアクセスします：PHP ライブラリがあるか、mmdb のパス、ファイルサイズ、データベースのバージョンと著作権日付が一覧表示されます。

## 具体的に何を変えるか

| 動作 | 説明 |
| --- | --- |
| 登録ページで国を自動入力 | `country` オプション機能があるサイトだけに影響します（`features.country`） |
| アクティビティログに地点を表示 | ログイン記録に国 / 都市の列を追加します |
| ログインを妨げない | 見つからなければ空のまま。データベースが壊れてもログインできなくなることはありません |

**アカウントの国フィールドは変更しません**——ユーザーは手動で変更できます。自動入力は手間を省くだけです。

## 落とし穴

- **データベースは定期的に更新してください**。GeoLite2 は毎週更新されます。放置すると半年後には都市レベルの位置情報がずれ始めます。月に 1 回取得する cron を書いてください。
- **IP が CDN を通ると、全部 CDN のアドレスになります**。前に Cloudflare がある場合は `real_ip_header CF-Connecting-IP` の設定が必須です。 設定しないと、すべての訪問者が Cloudflare のデータセンターの位置として表示されます。
- **IPv6**：mmdb は対応していますが、ログテーブルの `ip_address` カラムは `varchar(45)` なので、15 には変更しないでください。
- **プライバシー**：IP による位置特定は一部の法域では個人情報とみなされます。プライバシーポリシーに一言書いておきましょう。

## チェックリスト

- [ ] `composer require geoip2/geoip2:^3.4` を実行した
- [ ] `data/GeoLite2-City.mmdb` が存在し、0 バイトではない
- [ ] `/special/geoip` に「準備完了」と表示される
- [ ] CDN が実際の IP を透過している
- [ ] データベースを定期的に更新する手段がある
